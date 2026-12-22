#!/usr/bin/env python3
"""Convierte el borrador verificado de un curso (Markdown con citas) al archivo que importa el campus.

Uso:
    python herramientas/convertir_curso.py <carpeta borrador> <carpeta del curso en este repositorio> <salida> [<salida> …]

- <carpeta borrador>: archivos M01-L01-….md y _modulos.md (los que escribe la skill actualizar-curso).
- <carpeta del curso>: curso.json, con los datos de la ficha, las fotos y las evaluaciones.

- <salida>: un .json para el plugin de WordPress y, si se quiere, un .mjs para el prototipo de Netlify. Mismo contenido.

Lo marcado [SIN FUENTE] no se publica, salvo en las secciones listadas en «conservar» de curso.json.
Solo usa la biblioteca estándar de Python 3.9 o superior.
"""
import html
import json
import re
import sys
from pathlib import Path

CITA = re.compile(r"\s*\[((?:F\d+(?:,\s*pp?\.\s*[\d\s,\-–]+)?)(?:;\s*F\d+(?:,\s*pp?\.\s*[\d\s,\-–]+)?)*)\](?:\s*«[^»]*»)?")
SIN = "[SIN FUENTE]"


def en_linea(t, fuentes):
    """Negrita, cursiva y citas de una línea. La cita textual entre «» solo sirve para verificar: no se publica."""
    t = html.escape(t.strip(), quote=False)

    def cita(m):
        partes = []
        for p in m.group(1).split(";"):
            f, _, pag = p.strip().partition(",")
            if f not in fuentes:
                raise SystemExit(f"Cita a una fuente que no está en curso.json: {f}")
            partes.append(fuentes[f]["corto"] + ("," + pag.replace("-", "–") if pag else ""))
        return " <small>(" + "; ".join(partes) + ")</small>"

    t = CITA.sub(cita, t)
    t = re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", t)
    return re.sub(r"(?<!\*)\*([^*]+)\*(?!\*)", r"<em>\1</em>", t)


def bloques(lineas):
    """Agrupa las líneas en bloques: (tipo, [líneas])."""
    out = []
    for ln in lineas:
        s = ln.strip()
        if not s:
            out.append(("vacio", []))
            continue
        tipo = ("h" if s.startswith("#") else "tabla" if s.startswith("|") else "cita" if s.startswith(">")
                else "ul" if s.startswith("- ") else "ol" if re.match(r"\d+\. ", s) else "p")
        if out and out[-1][0] == tipo and tipo != "h":
            out[-1][1].append(s)
        else:
            out.append((tipo, [s]))
    return [b for b in out if b[0] != "vacio"]


def convertir(texto, clave, conf, avisos):
    fuentes = conf["fuentes"]
    for a, b in conf.get("reemplazos", {}).get(clave, []):
        if a not in texto:
            raise SystemExit(f"{clave}: no se encontró el texto por reemplazar: {a[:60]}")
        texto = texto.replace(a, b)
    conservar = conf.get("conservar", {}).get(clave, [])
    titulo, seccion, partes = "", "", []
    for tipo, ls in bloques(re.sub(r"<!--.*?-->", "", texto, flags=re.S).splitlines()):
        if tipo == "h":
            n, t = re.match(r"(#+)\s*(.*)", ls[0]).groups()
            if len(n) == 1:
                titulo = t
            else:
                seccion = t
                partes.append(("h", f"<h{len(n) + 1}>{en_linea(t, fuentes)}</h{len(n) + 1}>"))
            continue
        antes = len(ls)
        if seccion in conservar:
            ls = [x.replace(SIN, "").rstrip() for x in ls]
        else:
            avisos += [f"{clave}: {x[:90]}" for x in ls if SIN in x]
            ls = [x for x in ls if SIN not in x]
        if not ls:
            # Lista que quedó vacía: también sobra la frase que la presentaba («…: »).
            if antes and tipo in ("ul", "ol", "tabla") and partes and partes[-1][0] == "p" and partes[-1][1].endswith(":</p>"):
                partes.pop()
            continue
        if tipo == "tabla":
            filas = [[c.strip() for c in f.strip("|").split("|")] for f in ls]
            cab, cuerpo = filas[0], filas[2:]
            h = "<table><thead><tr>" + "".join(f"<th>{en_linea(c, fuentes)}</th>" for c in cab) + "</tr></thead><tbody>"
            h += "".join("<tr>" + "".join(f"<td>{en_linea(c, fuentes)}</td>" for c in f) + "</tr>" for f in cuerpo)
            partes.append((tipo, h + "</tbody></table>"))
        elif tipo == "cita":
            partes.append((tipo, '<div class="callout green"><p>' + en_linea(" ".join(x.lstrip("> ") for x in ls), fuentes) + "</p></div>"))
        elif tipo in ("ul", "ol"):
            partes.append((tipo, f"<{tipo}>" + "".join("<li>" + en_linea(re.sub(r"^(- |\d+\. )", "", x), fuentes) + "</li>" for x in ls) + f"</{tipo}>"))
        else:
            partes += [("p", f"<p>{en_linea(x, fuentes)}</p>") for x in ls]
    # Un título seguido de otro título (o al final) se quedó sin contenido.
    limpio = [p for i, p in enumerate(partes) if p[0] != "h" or (i + 1 < len(partes) and partes[i + 1][0] != "h")]
    cuerpo = "\n".join(x for _, x in limpio)
    foto = conf.get("fotos", {}).get(clave)
    if foto:
        fig = f'<figure class="figure"><img src="{{{{ASSETS}}}}{foto["archivo"]}" alt="{html.escape(foto["alt"])}" loading="lazy"></figure>'
        cuerpo = cuerpo.replace("</p>\n", "</p>\n" + fig + "\n", 1)
    if SIN in cuerpo or re.search(r"\[F\d", cuerpo):
        raise SystemExit(f"{clave}: quedó una marca sin convertir")
    return titulo, cuerpo


def revisar_preguntas(ev):
    for q in ev["preguntas"]:
        if not (2 <= len(q["opciones"]) <= 8 and 0 <= q["correcta"] < len(q["opciones"]) and len(set(q["opciones"])) == len(q["opciones"])):
            raise SystemExit("Pregunta mal formada: " + q["pregunta"])
        if not q.get("explicacion"):
            raise SystemExit("Pregunta sin explicación: " + q["pregunta"])


def main():
    if len(sys.argv) < 4:
        raise SystemExit(__doc__)
    borrador, carpeta, *salidas = map(Path, sys.argv[1:])
    conf = json.loads((carpeta / "curso.json").read_text(encoding="utf-8"))
    nombres = dict(re.findall(r"^(M\d+):\s*(.+)$", (borrador / "_modulos.md").read_text(encoding="utf-8"), flags=re.M))
    avisos, modulos = [], []
    for m, nombre in sorted(nombres.items()):
        lecciones = []
        for f in sorted(borrador.glob(f"{m}-L*.md")):
            clave = f.name[:7]
            titulo, cuerpo = convertir(f.read_text(encoding="utf-8"), clave, conf, avisos)
            palabras = len(re.sub(r"<[^>]+>", " ", cuerpo).split())
            lecciones.append({"clave": clave, "tipo": "lectura", "titulo": titulo, "minutos": max(3, round(palabras / 150) + 2), "contenido": cuerpo})
        for ev in [e for e in conf["evaluaciones"] if e["modulo"] == m]:
            revisar_preguntas(ev)
            lecciones.append({"clave": ev["clave"], "tipo": "evaluacion", "titulo": ev["titulo"], "minutos": ev["minutos"], "contenido": f"<p>{html.escape(ev['texto'])}</p>",
                              "nota_minima": ev["nota_minima"], "intentos": ev["intentos"], "final": ev["final"], "preguntas": ev["preguntas"]})
        modulos.append({"titulo": nombre, "lecciones": lecciones})
    lista = "".join(f'<li><strong>{html.escape(f["corto"])}.</strong> {html.escape(f["titulo"])}. <a href="{html.escape(f["url"])}">Ver el documento</a></li>' for f in conf["fuentes"].values())
    # Las fuentes van antes de la evaluación final, que siempre cierra el curso.
    pos = next((i for i, x in enumerate(modulos[-1]["lecciones"]) if x.get("final")), len(modulos[-1]["lecciones"]))
    modulos[-1]["lecciones"].insert(pos, {"clave": "FUENTES", "tipo": "lectura", "titulo": "Fuentes del curso", "minutos": 2,
                                          "contenido": "<p>El contenido de este curso se apoya en estos documentos. Las páginas citadas en las lecciones son las del PDF consultado.</p>\n<ul>" + lista + "</ul>"})
    curso = {"formato": "sar-curso/1", **{k: conf[k] for k in ("slug", "titulo", "area", "nivel", "horas", "codigo_curso", "programa", "resumen", "aprenderas", "portada")}, "modulos": modulos}
    texto = json.dumps(curso, ensure_ascii=False, indent=1)
    for salida in salidas:
        salida.parent.mkdir(parents=True, exist_ok=True)
        salida.write_text(f"export default {texto};\n" if salida.suffix == ".mjs" else texto + "\n", encoding="utf-8")
    ls = [x for m in modulos for x in m["lecciones"]]
    print(f"{conf['titulo']}: {len(modulos)} módulos, {len(ls)} lecciones, {sum(len(x.get('preguntas', [])) for x in ls)} preguntas")
    print(f"No se publicaron {len(avisos)} afirmaciones sin fuente:")
    print("\n".join("  - " + a for a in avisos))


if __name__ == "__main__":
    main()
