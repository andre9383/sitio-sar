#!/usr/bin/env python3
"""Convierte los PowerPoint originales en paquetes en borrador para el campus SAR.

Uso:
  python herramientas/pptx_a_campus.py "<carpeta con los .pptx>" "<carpeta con los PDF>" [números de curso]

Los PDF (01.pdf, 02.pdf…) son los mismos PowerPoint exportados; de ahí salen las imágenes de las diapositivas.
La organización en módulos y lecciones está en contenido/cursos/powerpoint/: mapa.txt, imagenes.txt y NN-texto.txt
(el texto de las diapositivas que lo traen dentro de una imagen, copiado a mano).

Reglas:
  - El texto es el del PowerPoint. No agrega contenido, horas, evaluaciones ni fuentes.
  - Cada paquete lleva «sin_fuentes»: no se puede publicar sin confirmar que alguien de SAR lo revisó.
  - Lo que cita una norma, una entidad, un año o un porcentaje queda en un bloque «sar-revision», que el estudiante nunca recibe.
  - Quita las diapositivas con datos del facilitador y las fotos de documentos de identidad.
"""
import html
import io
import json
import re
import sys
from pathlib import Path

import pymupdf
from PIL import Image

from curso_a_campus import PALABRAS_POR_MINUTO, RAIZ, SALIDA, ErrorCurso, escribir_prototipo
from leer_pptx import leer

DATOS = RAIZ / "contenido/cursos/powerpoint"
FOTOS = [RAIZ / "wordpress/sar-plataforma/assets/cursos/diapositivas", RAIZ / "public/campus-virtual/cursos/diapositivas"]
CATALOGO = RAIZ / "wordpress/sar-plataforma/datos/catalogo-campus-moodle.json"
PERSONA = re.compile(r"JAVIER\s+FAJARDO|Lic\.?\s*0959", re.I)
NORMA = re.compile(
    r"\b(ley(es)?|decretos?|resoluci[oó]n(es)?|circular|convenio|art[ií]culos?|acuerdo)\b[^.;]{0,45}?\d|\b(res|dec|art)\b\.?\s*\d"
    r"|\b(NTC|OHSAS|GTC|ANSI|NIOSH|OSHA|NFPA|CNT|RETIE)\b|\bISO\s*-?\s*\d|c[oó]digo\s+(nacional|penal|civil|sustantivo|sanitario|[uú]nico|de\s+tr[aá]nsito)"
    r"|constituci[oó]n\s+(nacional|pol[ií]tica)|\d\s?%"
    r"|\bministerio\b|\bOIT\b|\bpor ley\b|\beste decreto\b|\b(19|20)\d\d\b", re.I)
SIGLAS = {"sgsst": "SGSST", "sg-sst": "SG-SST", "sst": "SST", "epi": "EPI", "epis": "EPI", "epi´s": "EPI´s", "epi's": "EPI's", "epp": "EPP", "copasst": "COPASST", "copaso": "COPASO",
          "cmi": "CMI", "soat": "SOAT", "pesv": "PESV", "arl": "ARL", "eps": "EPS", "afp": "AFP", "acpm": "ACPM", "phva": "PHVA", "omi": "OMI", "cee": "CEE", "msds": "MSDS",
          "nfpa": "NFPA", "ntc": "NTC", "iso": "ISO", "ilci": "ILCI", "cnt": "CNT", "ptasst": "PTASST", "sgrl": "SGRL", "rl": "RL", "cn": "CN", "pas": "PAS", "5w": "5W", "2h": "2H", "tar": "TAR", "iper": "IPER",
          "colombia": "Colombia", "colombiana": "colombiana", "latinoamérica": "Latinoamérica", "naciones": "Naciones", "unidas": "Unidas", "ley": "Ley", "decreto": "Decreto", "resolución": "Resolución",
          "seiri": "Seiri", "seiton": "Seiton", "seiso": "Seiso", "seiketsu": "Seiketsu", "shitsuke": "Shitsuke", "p-epi´s": "P-EPI´s", "ii": "II", "iii": "III", "xxi": "XXI", "s": "S"}


def titular(t):
    """Los títulos del PowerPoint mezclan mayúsculas al azar; se dejan como una frase, sin cambiar las palabras."""
    t = re.sub(r"\s+", " ", t).strip(" .:")
    t = re.sub(r"\?{2,}", "?", t)
    if not t:
        return ""
    baja = re.sub(r"[^\s()“”\"/,?¿:]+", lambda m: SIGLAS.get(m.group(0).lower(), m.group(0).lower()), t)
    i = next((k for k, c in enumerate(baja) if c.isalpha()), 0)
    return baja[:i] + baja[i].upper() + baja[i + 1:]


def leer_mapa():
    cursos, c = {}, None
    for l in (DATOS / "mapa.txt").read_text(encoding="utf-8").splitlines():
        if l.startswith("= "):
            n, slug, titulo = [x.strip() for x in l[2:].split("|")]
            c = cursos[n] = {"slug": f"{n}-{slug}", "titulo": titulo, "modulos": []}
        elif l.startswith("M "):
            c["modulos"].append({"titulo": l[2:].strip(), "lecciones": []})
        elif m := re.match(r"(\d+) (.+)", l):
            c["modulos"][-1]["lecciones"].append((int(m.group(1)), m.group(2).strip()))
    return cursos


def leer_imagenes():
    mostrar, privadas = {}, {}
    for l in (DATOS / "imagenes.txt").read_text(encoding="utf-8").splitlines():
        if m := re.match(r"(privadas )?(\d\d): (.+)", l):
            (privadas if m.group(1) else mostrar)[m.group(2)] = {int(x) for x in m.group(3).split()}
    return mostrar, privadas


def leer_texto(n):
    """NN-texto.txt → {diapositiva: (título, [bloques])}, con los mismos bloques que produce `bloques`."""
    ruta, out, actual = DATOS / f"{n}-texto.txt", {}, None
    if not ruta.exists():
        return out
    for l in ruta.read_text(encoding="utf-8").splitlines():
        if m := re.match(r"## (\d+) ?(.*)", l):
            actual = []
            out[int(m.group(1))] = (m.group(2), actual)
        elif actual is not None and l.strip():
            for marca, tipo in (("### ", "h"), ("- ", "li"), ("1. ", "ol"), ("> ", "cita")):
                if l.startswith(marca):
                    actual.append((tipo, l[len(marca):], 0))
                    break
            else:
                actual.append(("p", l, 0))
    return out


def bloques(d):
    """Cuerpo de una diapositiva → [(tipo, texto, nivel)]."""
    out, vistos = [], set()
    # Rótulo de una figura que repite el comienzo de un párrafo («CORRIENTE ALTERNA» y «CORRIENTE ALTERNA: La…»): sobra.
    vistos.update(re.sub(r"\W", "", p[0].split(":")[0]).lower() for c in d["cuerpo"] for p in c.get("ps", []) if re.match(r"[^:]{3,60}:\s*\S", p[0]))
    corto = lambda c: "ps" in c and sum(len(p[0].split()) for p in c["ps"]) <= 7
    for k, c in enumerate(d["cuerpo"]):
        # Un rótulo o un texto repetido se conserva si forma pareja con otro distinto (dos rótulos con la misma explicación).
        sigue = d["cuerpo"][k + 1] if k + 1 < len(d["cuerpo"]) else {}
        pareja = corto(c) and "ps" in sigue and not corto(sigue) or not corto(c) and k and corto(d["cuerpo"][k - 1])
        if "tabla" in c:
            out.append(("tabla", c["tabla"], 0))
            continue
        ps = []
        for t, nivel, vineta in c["ps"]:
            t = re.sub(r"^[•·\-–►✓\uf0a7\uf0d8\uf0fc]\s*", "", t).strip()
            clave = re.sub(r"\W", "", t).lower()
            if len(clave) < 2 or clave in vistos and not pareja:
                continue
            vistos.add(clave)
            ps.append((t, nivel, vineta))
        lista = c.get("grupo") or c.get("smartart")
        for i, (t, nivel, vineta) in enumerate(ps):
            if vineta == "num":
                tipo = "ol"
            elif t.endswith(":") and len(t) < 160:
                tipo = "p"
            elif vineta == "punto" or lista or (len(ps) > 2 and len(t) <= 170):
                tipo = "li"
            else:
                tipo = "p"
            out.append((tipo, t, nivel))
    # Una viñeta sola es un párrafo; un rótulo corto justo antes de un párrafo largo es un subtítulo.
    for i, (tipo, t, nivel) in enumerate(out):
        antes, sigue = out[i - 1][0] if i else "", out[i + 1] if i + 1 < len(out) else ("", "", 0)
        if tipo == "li" and antes != "li" and sigue[0] != "li" and len(t) > 60:
            out[i] = ("p", t, nivel)
        elif tipo == "p" and len(t.split()) <= 5 and t[-1].isalpha() and sigue[0] == "p" and len(sigue[1]) > 60:
            out[i] = ("h", t, nivel)
    return out


def a_html(bs, forzar=False):
    """Bloques → (HTML, textos por verificar). `forzar` marca toda la diapositiva (su título cita una norma)."""
    pend, items = [], []
    marca = '<strong class="sar-rev-etq">Por verificar</strong> '
    for tipo, t, _ in bs:
        if tipo == "tabla":
            texto = " ".join(x for f in t for x in f)
            filas = "".join("<tr>" + "".join(f"<td>{html.escape(x, quote=False)}</td>" for x in f) + "</tr>" for f in t)
            h = f"<table><tbody>{filas}</tbody></table>"
        else:
            texto, h = t, html.escape(t, quote=False)
        dudoso = forzar or bool(NORMA.search(texto))
        if dudoso:
            pend.append(texto)
            h = (f"<p>{marca}</p>" if tipo == "tabla" else marca) + h
        items.append((tipo, h, dudoso))
    out, i = [], 0
    while i < len(items):
        tipo, h, dudoso = items[i]
        if tipo in ("li", "ol"):
            grupo = []
            while i < len(items) and items[i][0] == tipo:
                grupo.append(items[i])
                i += 1
            todos = all(g[2] for g in grupo)
            lis = "".join(f'<li class="sar-revision">{g[1]}</li>' if g[2] and not todos else f"<li>{g[1]}</li>" for g in grupo)
            e = "ul" if tipo == "li" else "ol"
            x = f"<{e}>{lis}</{e}>"
            out.append(f'<div class="sar-revision">{x}</div>' if todos else x)
            continue
        x = {"p": f"<p>{h}</p>", "h": f"<h4>{h}</h4>", "cita": f"<blockquote><p>{h}</p></blockquote>", "tabla": h}[tipo]
        out.append(f'<div class="sar-revision">{x}</div>' if dudoso else x)
        i += 1
    return "\n".join(out), pend


# Zonas (fracciones del ancho y el alto) que se borran en las fotos de la calle: placa de un taxi y teléfonos de un aviso.
BORROSO = {("26", 105): [(.185, .80, .255, .895), (.645, .49, .70, .76)], ("27", 55): [(.30, .775, .37, .865), (.76, .41, .81, .74)]}


def imagen(pdf, n, num, ancho, nombre):
    pag = pdf[num - 1]
    z = ancho / pag.rect.width
    p = pag.get_pixmap(matrix=pymupdf.Matrix(z, z))
    buf = io.BytesIO()
    img = Image.frombytes("RGB", (p.width, p.height), p.samples)
    for x0, y0, x1, y1 in BORROSO.get((n, num), []):
        caja = tuple(round(v) for v in (x0 * p.width, y0 * p.height, x1 * p.width, y1 * p.height))
        img.paste(img.crop(caja).resize((4, 3), Image.BOX).resize((caja[2] - caja[0], caja[3] - caja[1])), caja)
    img.save(buf, "WEBP", quality=72, method=4)
    for carpeta in FOTOS:
        carpeta.mkdir(parents=True, exist_ok=True)
        (carpeta / nombre).write_bytes(buf.getvalue())
    return p.width, p.height


def convertir(n, conf, pptx, ruta_pdf, mostrar, privadas, areas):
    diapos = {d["n"]: d for d in leer(pptx)}
    pdf = pymupdf.open(ruta_pdf)
    if len(pdf) != len(diapos):
        raise ErrorCurso(f"{n}: el PDF tiene {len(pdf)} páginas y el PowerPoint {len(diapos)} diapositivas")
    a_mano = leer_texto(n)
    inicios = [i for m in conf["modulos"] for i, _ in m["lecciones"]] + [len(diapos) + 1]
    if inicios != sorted(set(inicios)):
        raise ErrorCurso(f"{n}: las lecciones del mapa no están en orden")
    usadas, modulos, k = set(), [], 0
    for im, m in enumerate(conf["modulos"], 1):
        lecciones = []
        for il, (ini, titulo) in enumerate(m["lecciones"], 1):
            fin = inicios[k + 1] - 1
            k += 1
            partes, pend, anterior, palabras = [], [], None, 0
            for num in range(ini, fin + 1):
                d = diapos[num]
                crudo = d["titulo"] + " " + json.dumps(d["cuerpo"], ensure_ascii=False)
                if d["oculta"] or PERSONA.search(crudo):
                    continue
                t, bs = a_mano[num] if num in a_mano else (titular(d["titulo"]), bloques(d))
                foto, privada = num in mostrar or d["orden_dudoso"] and num not in privadas and num not in a_mano, num in privadas
                if not bs and not foto and not privada:
                    continue  # portada de sección: su título ya es el del módulo
                forzar = bool(NORMA.search(t))
                h, pp = a_html(bs, forzar)
                usadas.add(num)
                if t and t != anterior:
                    todo = forzar or (pp and "sar-revision" in h and not re.sub(r'<div class="sar-revision">.*?</div>', "", h, flags=re.S).strip() and not foto)
                    x = f"<h3>{html.escape(t, quote=False)}</h3>"
                    partes.append(f'<div class="sar-revision">{x}</div>' if todo else x)
                    anterior = t
                if h:
                    partes.append(h)
                if foto:
                    nombre = f"{n}-{num:03d}.webp"
                    w, al = imagen(pdf, n, num, 1200, nombre)
                    alt = html.escape(f"Diapositiva {num}: {t or titulo}")
                    fig = f'<figure class="sar-diapo"><img src="{{{{ASSETS}}}}diapositivas/{nombre}" alt="{alt}" width="{w}" height="{al}" loading="lazy"></figure>'
                    partes.append(f'<div class="sar-revision">{fig}</div>' if pp else fig)
                if privada:
                    partes.append('<div class="sar-revision"><p><strong class="sar-rev-etq">Por verificar</strong> '
                                  f"La diapositiva {num} mostraba fotos de documentos personales y no se incluyó. Reemplácela por un modelo sin datos.</p></div>")
                    pp = pp + [f"Diapositiva {num}: documento con datos personales"]
                pend += pp
                palabras += sum(len(str(b[1]).split()) for b in bs)
            if not partes:
                raise ErrorCurso(f"{n}: la lección «{titulo}» quedó vacía")
            aviso = ('<div class="sar-revision"><p><strong class="sar-rev-etq">Por verificar</strong> '
                     f"Texto tomado del PowerPoint {int(n)} (diapositivas {ini} a {fin}), sin fuentes registradas. Revíselo completo antes de publicar.</p></div>")
            lecciones.append({"clave": f"P{n}-M{im}-L{il}", "tipo": "lectura", "titulo": titulo, "minutos": max(3, round(palabras / PALABRAS_POR_MINUTO)),
                              "contenido": aviso + "\n" + "\n".join(partes), "pendientes": pend})
        modulos.append({"titulo": m["titulo"], "lecciones": lecciones})

    def objetivo(palabra):
        for d in diapos.values():
            if d["n"] <= 6:
                t, bs = a_mano[d["n"]] if d["n"] in a_mano else (d["titulo"], bloques(d))
                if re.search(r"objetivo", t, re.I) and re.search(palabra, t, re.I):
                    return [b[1] for b in bs if b[0] != "tabla" and not b[1].endswith(":") and not NORMA.search(b[1])]
        return []

    imagen(pdf, n, 1, 720, f"{n}-portada.webp")
    resumen = " ".join(objetivo("general"))[:590]
    sobran = [d["n"] for d in diapos.values() if d["n"] >= inicios[0] and d["n"] not in usadas and d["palabras"] > 0 and not PERSONA.search(json.dumps(d, ensure_ascii=False))]
    if sobran:
        raise ErrorCurso(f"{n}: diapositivas con texto que no quedaron en ninguna lección: {sobran}")
    return {"slug": conf["slug"], "titulo": conf["titulo"], "area": areas[conf["titulo"]], "nivel": "", "horas": 0,
            "horas_nota": "El PowerPoint no dice la intensidad horaria. La define Instituto SAR.", "sin_fuentes": True, "origen": f"PowerPoint {int(n)}",
            "resumen": resumen, "aprenderas": objetivo("espec"), "portada": f"diapositivas/{n}-portada.webp", "modulos": modulos}


def main():
    if len(sys.argv) < 3:
        sys.exit(__doc__)
    pptx, pdfs, pedidos = Path(sys.argv[1]), Path(sys.argv[2]), {x.zfill(2) for x in sys.argv[3:]}
    areas = {t: a for a, ts in json.loads(CATALOGO.read_text(encoding="utf-8")).items() for t in ts}
    mostrar, privadas = leer_imagenes()
    fallos = 0
    for n, conf in leer_mapa().items():
        if pedidos and n not in pedidos:
            continue
        try:
            if conf["titulo"] not in areas:
                raise ErrorCurso(f"{n}: «{conf['titulo']}» no está en el catálogo")
            archivo = next((p for p in pptx.glob("*.pptx") if re.match(rf"0?{int(n)}\.", p.name)), None)
            if not archivo:
                raise ErrorCurso(f"{n}: no está el PowerPoint")
            p = convertir(n, conf, archivo, pdfs / f"{n}.pdf", mostrar.get(n, set()), privadas.get(n, set()), areas)
        except ErrorCurso as e:
            print("ERROR", e)
            fallos = 1
            continue
        (SALIDA / f"{p['slug']}.json").write_text(json.dumps(p, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
        ls = [l for m in p["modulos"] for l in m["lecciones"]]
        print(f"{n} {len(p['modulos'])} módulos, {len(ls)} lecciones, {sum(len(l['pendientes']) for l in ls)} por verificar, {sum(l['minutos'] for l in ls)} min")
    escribir_prototipo()
    sys.exit(fallos)


if __name__ == "__main__":
    main()
