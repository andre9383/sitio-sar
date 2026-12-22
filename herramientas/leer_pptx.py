#!/usr/bin/env python3
"""Lee un PowerPoint y devuelve el texto de cada diapositiva, en orden de lectura y sin cambiarlo.

Uso:  python herramientas/leer_pptx.py "<archivo.pptx>" salida.json

Incluye el texto de grupos, tablas y SmartArt. No lee el texto que está dentro de fotos: esas diapositivas quedan con
«solo_imagen» para revisarlas a mano.
"""
import json
import re
import sys
from pathlib import Path

from lxml import etree
from pptx import Presentation

A = "{http://schemas.openxmlformats.org/drawingml/2006/main}"
D = "{http://schemas.openxmlformats.org/drawingml/2006/diagram}"
R = "{http://schemas.openxmlformats.org/officeDocument/2006/relationships}"
TITULOS = {1, 3, 4}  # título, título centrado y subtítulo


def limpio(t):
    t = re.sub(r"[\u200b-\u200d\ufeff\xad]", "", t.replace("\xa0", " "))
    return re.sub(r"[ \t]+", " ", t).strip()


def parrafos(txbody):
    """Lista de [texto, nivel, viñeta]. El salto de línea manual separa párrafos."""
    out = []
    for p in txbody.iter(A + "p"):
        ppr = p.find(A + "pPr")
        nivel = int(ppr.get("lvl", 0)) if ppr is not None else 0
        vineta = ""
        if ppr is not None:
            if ppr.find(A + "buAutoNum") is not None:
                vineta = "num"
            elif ppr.find(A + "buChar") is not None or ppr.find(A + "buBlip") is not None or ppr.find(A + "buFont") is not None and ppr.find(A + "buNone") is None:
                vineta = "punto"
        partes = [""]
        for n in p:
            if n.tag == A + "br":
                partes.append("")
            elif n.tag in (A + "r", A + "fld"):
                t = n.find(A + "t")
                partes[-1] += (t.text or "") if t is not None else ""
        for x in partes:
            for y in re.split(r"[\v\n]", x):
                if limpio(y):
                    out.append([limpio(y), nivel, vineta])
    return out


def smartart(forma, parte):
    ids = forma._element.find(f".//{D}relIds")
    if ids is None:
        return []
    raiz = etree.fromstring(parte.related_part(ids.get(R + "dm")).blob)
    out = []
    for pt in raiz.iter(D + "pt"):
        if pt.get("type", "node") == "node" and pt.find(D + "t") is not None:
            t = " ".join(x[0] for x in parrafos(pt.find(D + "t")))
            if t:
                out.append([t, 0, "punto"])
    return out


def largo(c):
    return sum(len(p[0].split()) for p in c["ps"]) if "ps" in c else 99


def columnas(cs):
    """Separa las cajas en columnas si hay un corte vertical limpio (se tolera un pequeño solape de los bordes)."""
    grupos, fin = [], None
    for c in sorted(cs, key=lambda c: c["izq"]):
        if fin is None or c["izq"] + c["w"] * .12 >= fin:
            grupos.append([])
        grupos[-1].append(c)
        fin = max(fin or 0, c["izq"] + c["w"] * .88)
    return grupos


def ordenar(cs):
    """Orden de lectura: de arriba abajo; pero si cada columna tiene un rótulo corto sobre un texto más largo, se lee
    columna por columna, para que el rótulo no quede sobre el texto de al lado."""
    if len(cs) < 2:
        return cs
    cs = sorted(cs, key=lambda c: (round(c["arriba"] / 600000), c["izq"]))
    for i in range(len(cs) - 3):
        resto = cs[i:]
        cols = [sorted(g, key=lambda c: c["arriba"]) for g in columnas(resto)]
        if len(cols) > 1 and all(len(g) > 1 and largo(g[0]) <= 7 and largo(g[1]) > max(3, largo(g[0])) for g in cols):
            return cs[:i] + [c for g in cols for c in g]
    return cs


def orden_dudoso(cs):
    """Esquemas con rótulos sueltos: el texto corrido no dice qué rótulo va con qué explicación."""
    rotulos = [c for c in cs if "ps" in c and largo(c) <= 6 and any(len(re.sub(r"\W", "", p[0])) > 3 for p in c["ps"])]
    if len(cs) < 4 or len(rotulos) < 2:
        return False
    pares = len(cs) % 2 == 0 and all(largo(cs[i]) <= 7 and largo(cs[i + 1]) > max(3, largo(cs[i])) for i in range(0, len(cs), 2))
    return not pares and (len(rotulos) < len(cs) or any(c.get("grupo") for c in cs))


def recorrer(formas, parte, en_grupo=False):
    for f in formas:
        base = {"arriba": f.top or 0, "izq": f.left or 0, "w": f.width or 0, "grupo": en_grupo}
        if f.shape_type == 6:
            hijos = sorted(recorrer(f.shapes, parte, True), key=lambda h: (h["arriba"], h["izq"]))
            for h in hijos:
                yield {**h, "arriba": base["arriba"], "izq": base["izq"], "w": base["w"], "grupo": True}
        elif getattr(f, "has_table", False) and f.has_table:
            filas = [[limpio(c.text) for c in fila.cells] for fila in f.table.rows]
            if any(any(x) for x in filas):
                yield {**base, "tabla": filas}
        elif f._element.find(f".//{D}relIds") is not None:
            ps = smartart(f, parte)
            if ps:
                yield {**base, "ps": ps, "smartart": True}
        elif f.has_text_frame:
            ps = parrafos(f.text_frame._txBody)
            if ps:
                tipo = int(f.placeholder_format.type or 0) if f.is_placeholder else 0
                yield {**base, "ps": ps, "titulo": tipo in TITULOS}
        elif f.shape_type == 13 or f._element.tag.endswith("}pic"):
            yield {**base, "imagen": round((f.width or 0) * (f.height or 0) / 1e10)}


def leer(ruta):
    pr = Presentation(ruta)
    area = pr.slide_width * pr.slide_height / 1e10
    ancho = pr.slide_width
    salida = []
    for n, d in enumerate(pr.slides, 1):
        cajas = list(recorrer(d.shapes, d.part))
        textos = [c for c in cajas if "imagen" not in c]
        # Un marcador de título con mucho texto es cuerpo, no título.
        for c in textos:
            if c.get("titulo") and (len(c["ps"]) > 3 or sum(len(p[0]) for p in c["ps"]) > 110):
                c["titulo"] = False
        titulos = sorted((c for c in textos if c.get("titulo")), key=lambda c: c["arriba"])
        cuerpo = [c for c in textos if not c.get("titulo")]
        cuerpo = ordenar(cuerpo)
        titulo = " ".join(p[0] for c in titulos[:2] for p in c["ps"]) if titulos else ""
        if not titulo and cuerpo and "ps" in cuerpo[0] and not cuerpo[0].get("grupo") and len(cuerpo) > 1:
            primero = " ".join(p[0] for p in cuerpo[0]["ps"])
            if len(primero) <= 90 and cuerpo[0]["arriba"] < 1600000:
                titulo = primero
                cuerpo = cuerpo[1:]
        cuerpo = [c for c in titulos[2:]] + cuerpo
        imagen = max([c["imagen"] for c in cajas if "imagen" in c], default=0) / area
        palabras = sum(len(p[0].split()) for c in cuerpo if "ps" in c for p in c["ps"]) + sum(len(x.split()) for c in cuerpo if "tabla" in c for f in c["tabla"] for x in f)
        salida.append({"n": n, "titulo": titulo, "cuerpo": cuerpo, "palabras": palabras, "imagen": round(imagen, 2),
                       "oculta": d._element.get("show") == "0",
                       "grafico": sum(1 for c in cuerpo if c.get("grupo") or c.get("smartart")),
                       "solo_imagen": palabras == 0, "orden_dudoso": orden_dudoso(cuerpo)})
    return salida


if __name__ == "__main__":
    datos = leer(sys.argv[1])
    Path(sys.argv[2]).write_text(json.dumps(datos, ensure_ascii=False, indent=1), encoding="utf-8")
    print(f"{len(datos)} diapositivas, {sum(d['palabras'] + len(d['titulo'].split()) for d in datos)} palabras")
