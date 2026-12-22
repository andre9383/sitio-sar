#!/usr/bin/env python3
"""Convierte un curso con fuentes verificadas en un paquete para el campus SAR.

Uso:
  python herramientas/curso_a_campus.py "<carpeta del curso>" contenido/cursos/<curso>

La carpeta del curso es la de trabajo (borrador/, fuentes.md, fuentes/_texto/). La segunda carpeta tiene
campus.json (datos del curso) y evaluacion.json (preguntas con su cita textual).

Genera:
  wordpress/sar-plataforma/datos/cursos/<curso>.json   lo que carga el plugin de WordPress
  netlify/functions/sar/paquetes.mjs                   los mismos cursos para el prototipo

Reglas:
  - No agrega contenido. Solo convierte el borrador.
  - Lo marcado [SIN FUENTE] queda dentro de un bloque «sar-revision»: lo ve el administrador, nunca el estudiante.
  - Solo acepta fuentes con estado «aprobada», y cada pregunta debe traer un texto que exista en la página citada.
"""
import html
import json
import re
import sys
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
SALIDA = RAIZ / "wordpress/sar-plataforma/datos/cursos"
PROTOTIPO = RAIZ / "netlify/functions/sar/paquetes.mjs"

SIN = "[SIN FUENTE]"
UNA = r"F\d+(?:, pp?\. \d+(?:-\d+)?)?"
RE_CITA = re.compile(rf"\[({UNA}(?:; {UNA})*)\](?: «([^»]+)»)?")
PALABRAS_POR_MINUTO = 150


class ErrorCurso(Exception):
    pass


def leer_fuentes(texto, etiquetas):
    fuentes = {}
    for linea in texto.splitlines():
        celdas = [c.strip() for c in linea.strip().strip("|").split("|")]
        if len(celdas) < 9 or not re.fullmatch(r"F\d+", celdas[0]):
            continue
        fid, titulo = celdas[0], celdas[2]
        corta = titulo.split(" — ")[0].replace("Resolución", "Res.").replace("Decreto", "Dec.")
        fuentes[fid] = {"titulo": titulo, "corta": etiquetas.get(fid, corta), "url": celdas[6], "estado": celdas[8]}
    if not fuentes:
        raise ErrorCurso("fuentes.md no tiene ninguna fuente")
    return fuentes


class Leccion:
    """Convierte el Markdown de una lección a HTML y separa lo que no tiene fuente."""

    def __init__(self, md, fuentes, extra=()):
        self.fuentes, self.extra = fuentes, extra
        self.usadas, self.pendientes = [], []
        self.titulo = ""
        self.html = self._convertir(md)

    # --- texto dentro de una línea ---
    def _cita(self, m):
        partes = []
        for c in m.group(1).split("; "):
            fid, _, pagina = c.partition(", ")
            f = self.fuentes.get(fid)
            if not f or f["estado"] != "aprobada":
                raise ErrorCurso(f"{self.titulo}: cita a {fid}, que no es una fuente aprobada")
            if fid not in self.usadas:
                self.usadas.append(fid)
            partes.append(f["corta"] + (", " + pagina if pagina else ""))
        ayuda = f' title="«{html.escape(m.group(2))}»"' if m.group(2) else ""
        return f'<cite class="sar-cita"{ayuda}>{html.escape("; ".join(partes))}</cite>'

    def _linea(self, t):
        t = re.sub(r"<!--.*?-->", "", t).replace(SIN, "").strip()
        citas = []

        def guardar(m):
            citas.append(self._cita(m))
            return f"\x00{len(citas) - 1}\x00"

        t = html.escape(RE_CITA.sub(guardar, t), quote=False)
        if re.search(r"\[F\d+", t):
            raise ErrorCurso(f"{self.titulo}: cita con formato desconocido en «{t[:80]}»")
        t = re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", t)
        t = re.sub(r"\*(.+?)\*", r"<em>\1</em>", t)
        return re.sub(r"\x00(\d+)\x00", lambda m: citas[int(m.group(1))], t)

    def _es_pendiente(self, crudo):
        return SIN in crudo or any(x in crudo for x in self.extra)

    def _item(self, crudo):
        """Devuelve (html, pendiente). Una afirmación pendiente queda con su etiqueta visible para el administrador."""
        h = self._linea(crudo)
        if not self._es_pendiente(crudo):
            return h, False
        self.pendientes.append(html.unescape(re.sub(r"<[^>]+>", "", h)))
        return f'<strong class="sar-rev-etq">Por verificar</strong> {h}', True

    # --- bloques ---
    def _bloques(self, md):
        """Cada bloque: (tipo, html, pendiente, crudo)."""
        lineas, i = md.splitlines(), 0
        while i < len(lineas):
            l = lineas[i]
            if not re.sub(r"<!--.*?-->", "", l).strip():
                i += 1
            elif m := re.match(r"(#{1,4}) (.+)", l):
                i += 1
                if len(m.group(1)) == 1:
                    self.titulo = m.group(2).strip()
                else:
                    n = len(m.group(1)) + 1
                    yield "titulo", f"<h{n}>{self._linea(m.group(2))}</h{n}>", False, l
            elif re.match(r"(- |\d+\. )", l):
                marca = r"- " if l.startswith("- ") else r"\d+\. "
                items = []
                while i < len(lineas) and re.match(marca, lineas[i]):
                    items.append(self._item(re.sub("^" + marca, "", lineas[i])))
                    i += 1
                todos = all(p for _, p in items)
                filas = "".join(f'<li class="sar-revision">{h}</li>' if p and not todos else f"<li>{h}</li>" for h, p in items)
                t = "ul" if marca == "- " else "ol"
                yield "lista", f"<{t}>{filas}</{t}>", todos, l
            elif l.startswith("|"):
                filas = []
                while i < len(lineas) and lineas[i].startswith("|"):
                    filas.append([c.strip() for c in lineas[i].strip().strip("|").split("|")])
                    i += 1
                if SIN in json.dumps(filas, ensure_ascii=False):
                    raise ErrorCurso(f"{self.titulo}: hay una tabla con {SIN}; sáquelo de la tabla")
                cab = "".join(f"<th>{self._linea(c)}</th>" for c in filas[0])
                cuerpo = "".join("<tr>" + "".join(f"<td>{self._linea(c)}</td>" for c in f) + "</tr>" for f in filas[2:])
                yield "tabla", f"<table><thead><tr>{cab}</tr></thead><tbody>{cuerpo}</tbody></table>", False, l
            elif l.startswith(">"):
                partes = []
                while i < len(lineas) and lineas[i].startswith(">"):
                    partes.append(lineas[i].lstrip("> "))
                    i += 1
                h, p = self._item(" ".join(partes))
                yield "nota", f"<blockquote><p>{h}</p></blockquote>", p, l
            else:
                partes = []
                while i < len(lineas) and lineas[i].strip() and not re.match(r"(#|- |\d+\. |\||>)", lineas[i]):
                    partes.append(lineas[i])
                    i += 1
                crudo = " ".join(partes)
                h, p = self._item(crudo)
                yield "parrafo", f"<p>{h}</p>", p, crudo

    def _convertir(self, md):
        b = [list(x) for x in self._bloques(md)]
        # La frase que solo presenta una lista pendiente («…estas responsabilidades:») también se oculta.
        for a, sig in zip(b, b[1:]):
            limpio = re.sub(r"<!--.*?-->", "", a[3]).strip()
            if a[0] == "parrafo" and limpio.endswith(":") and sig[0] == "lista" and sig[2]:
                a[2] = True
        # Un subtítulo cuyo contenido es todo pendiente se oculta con él.
        for i, x in enumerate(b):
            if x[0] == "titulo":
                hijos = []
                for y in b[i + 1:]:
                    if y[0] == "titulo":
                        break
                    hijos.append(y[2])
                x[2] = bool(hijos) and all(hijos)
        out, i = [], 0
        while i < len(b):
            if not b[i][2]:
                out.append(b[i][1])
                i += 1
                continue
            grupo = []
            while i < len(b) and b[i][2]:
                grupo.append(b[i][1])
                i += 1
            out.append('<div class="sar-revision">' + "\n".join(grupo) + "</div>")
        if self.usadas:
            lis = "".join(
                f'<li><a href="{html.escape(self.fuentes[f]["url"])}" target="_blank" rel="noopener">{html.escape(self.fuentes[f]["titulo"])}</a></li>'
                for f in sorted(self.usadas))
            out.append(f"<h3>Fuentes de esta lección</h3>\n<ul>{lis}</ul>")
        return "\n".join(out)


def normal(t):
    return re.sub(r"\s+", " ", t.replace("ﬁ", "fi").replace("ﬂ", "fl"))


def leer_evaluacion(ruta, fuentes, textos):
    ev = json.loads(ruta.read_text(encoding="utf-8"))
    preguntas = []
    for n, q in enumerate(ev["preguntas"], 1):
        m = re.fullmatch(r"(F\d+)(?:, p\. (\d+))?", q["cita"])
        if not m or fuentes.get(m.group(1), {}).get("estado") != "aprobada":
            raise ErrorCurso(f"Pregunta {n}: «{q['cita']}» no es una fuente aprobada")
        ops = q["opciones"]
        if len(ops) < 2 or len(set(ops)) != len(ops) or not 0 <= q["correcta"] < len(ops):
            raise ErrorCurso(f"Pregunta {n}: revise las opciones y la respuesta correcta")
        fid, pag = m.group(1), m.group(2) or "1"
        paginas = re.split(r"^=== p\. (\d+) ===$", (textos / f"{fid}.txt").read_text(encoding="utf-8"), flags=re.M)
        texto = dict(zip(paginas[1::2], paginas[2::2])).get(pag, "")
        if normal(q["textual"]) not in normal(texto):
            raise ErrorCurso(f"Pregunta {n}: el texto citado no está en {q['cita']}")
        etiqueta = fuentes[fid]["corta"] + (f", p. {pag}" if m.group(2) else "")
        preguntas.append({"pregunta": q["pregunta"], "opciones": ops, "correcta": q["correcta"],
                          "explicacion": f"{q['explicacion']} ({etiqueta})"})
    return {"clave": "EVAL-FINAL", "tipo": "evaluacion", "titulo": ev["titulo"], "minutos": ev["minutos"], "contenido": "",
            "nota_minima": ev["nota_minima"], "final": True, "preguntas": preguntas, "pendientes": []}


def convertir(curso, datos):
    conf = json.loads((datos / "campus.json").read_text(encoding="utf-8"))
    fuentes = leer_fuentes((curso / "fuentes.md").read_text(encoding="utf-8"), conf.get("etiquetas", {}))
    nombres = dict(re.findall(r"^(M\d+): (.+)$", (curso / "borrador/_modulos.md").read_text(encoding="utf-8"), re.M))
    sin_usar = {r["buscar"] for r in conf.get("reemplazos", [])}
    extra = conf.get("pendientes_extra", [])
    modulos = {}
    for ruta in sorted((curso / "borrador").glob("M*-L*.md")):
        clave = re.match(r"M\d+-L\d+", ruta.name).group(0)
        md = ruta.read_text(encoding="utf-8")
        for r in conf.get("reemplazos", []):
            if r["buscar"] in md:
                md = md.replace(r["buscar"], r["poner"])
                sin_usar.discard(r["buscar"])
        l = Leccion(md, fuentes, extra)
        esperadas = sum(SIN in x or any(e in x for e in extra) for x in md.splitlines())
        if len(l.pendientes) != esperadas:
            raise ErrorCurso(f"{ruta.name}: {esperadas} afirmaciones sin fuente y se marcaron {len(l.pendientes)}")
        palabras = len(re.sub(r"<[^>]+>", " ", l.html).split())
        modulos.setdefault(clave[:3], []).append({
            "clave": clave, "tipo": "lectura", "titulo": l.titulo, "minutos": max(3, round(palabras / PALABRAS_POR_MINUTO)),
            "contenido": l.html, "pendientes": l.pendientes})
    if sin_usar:
        raise ErrorCurso(f"Reemplazos que ya no aplican: {sorted(sin_usar)}")
    if not modulos:
        raise ErrorCurso("No hay lecciones en borrador/")
    salida = {k: conf[k] for k in ("slug", "titulo", "area", "nivel", "horas", "horas_nota", "resumen", "aprenderas", "portada")}
    salida["modulos"] = [{"titulo": nombres[m], "lecciones": ls} for m, ls in modulos.items()]
    if (datos / "evaluacion.json").exists():
        ev = leer_evaluacion(datos / "evaluacion.json", fuentes, curso / "fuentes/_texto")
        salida["modulos"].append({"titulo": conf["modulo_evaluacion"], "lecciones": [ev]})
    return salida


def escribir_prototipo():
    """Junta todos los paquetes, uno por línea, en el módulo que carga el prototipo."""
    todos = [json.loads(p.read_text(encoding="utf-8")) for p in sorted(SALIDA.glob("*.json"))]
    PROTOTIPO.write_text("// Generado por herramientas/curso_a_campus.py. No editar a mano.\nexport default [\n"
                         + ",\n".join(json.dumps(p, ensure_ascii=False) for p in todos) + "\n];\n", encoding="utf-8")


def main():
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    curso, datos = Path(sys.argv[1]), Path(sys.argv[2])
    try:
        paquete = convertir(curso, datos)
    except ErrorCurso as e:
        sys.exit(f"ERROR: {e}")
    SALIDA.mkdir(parents=True, exist_ok=True)
    destino = SALIDA / f"{datos.resolve().name}.json"
    destino.write_text(json.dumps(paquete, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
    escribir_prototipo()
    ls = [l for m in paquete["modulos"] for l in m["lecciones"]]
    print(f"{destino.relative_to(RAIZ)}: {len(ls)} lecciones, {sum(len(l['pendientes']) for l in ls)} textos por verificar, "
          f"{sum(len(l.get('preguntas', [])) for l in ls)} preguntas, {sum(l['minutos'] for l in ls)} minutos estimados de lectura y evaluación")
    if not paquete["horas"]:
        print("AVISO: falta la intensidad horaria.", paquete["horas_nota"])


if __name__ == "__main__":
    main()
