"""Convierte la plantilla oficial .docx en plantilla con marcadores {{CAMPO}}.
Solo reemplaza el texto variable dentro de las corridas (runs) originales: el resto
del documento (formato, espaciado, imágenes, firmas) queda byte a byte igual."""
import re, sys, zipfile, html

SRC, DST = sys.argv[1], sys.argv[2]
z = zipfile.ZipFile(SRC)
xml = z.read('word/document.xml').decode('utf8')

CAMPOS = [  # (paraId, texto de ejemplo en la plantilla, marcador)
 ('752325CC', 'INGRI PAOLA PINZON APONTE', 'NOMBRE'),
 ('606E05DC', 'cedula de ciudadanía', 'TIPO_DOC_TEXTO'),
 ('606E05DC', '1024471379', 'DOCUMENTO'),
 ('77E3A169', 'TRABAJO EN ALTURAS', 'PROGRAMA'),
 ('72B426D6', 'REENTRENAMIENTO ALTURAS  4272 -  08 HORAS', 'LINEA_CURSO'),
 ('0442DCF4', '25-11-2026', 'FECHA_ACTIVACION'),
 ('0442DCF4', '25-11-2027', 'FECHA_VENCE'),
 ('0442DCF4', 'Yopal Casanare', 'CIUDAD'),
 ('6FC732CC', 'GLOBAL ENERGY & PRODUTION COMPANY SAS', 'EMPRESA'),
 ('5B61C1FC', '9004276338', 'NIT'),
 ('22CC9B8E', 'COLPATRIA', 'ARL'),
 ('608F9666', 'MINERO Y ENERGETICO', 'SECTOR'),
]
RUN = re.compile(r'(<w:r(?: [^>]*)?>)(.*?)(</w:r>)', re.S)
T = re.compile(r'(<w:t(?: [^>]*)?>)([^<]*)(</w:t>)')


def reemplazar2(par, ejemplo, marcador):
    runs = list(RUN.finditer(par))
    textos = [html.unescape(''.join(t.group(2) for t in T.finditer(r.group(2)))) for r in runs]
    full = ''.join(textos); s = full.find(ejemplo); assert s >= 0, (marcador, full)
    e = s + len(ejemplo); pos = 0; puesto = False; partes = []; last = 0
    for r, txt in zip(runs, textos):
        partes.append(par[last:r.start()]); last = r.end()
        a, b = pos, pos + len(txt); pos = b
        if b <= s or a >= e or not txt:
            partes.append(r.group(0)); continue
        antes = txt[:max(0, s - a)]; despues = txt[e - a:] if b > e else ''
        nuevo = antes + ('' if (puesto or marcador is None) else '{{%s}}' % marcador) + despues; puesto = True
        if not nuevo: continue
        rpr = re.search(r'<w:rPr>.*?</w:rPr>', r.group(2), re.S)
        partes.append(r.group(1) + (rpr.group(0) if rpr else '') + '<w:t xml:space="preserve">' + html.escape(nuevo, quote=False) + '</w:t>' + r.group(3))
    partes.append(par[last:])
    return ''.join(partes)

# Los marcadores de Word conservaban nombres de estudiantes: se renombran.
import itertools
_n = itertools.count(1)
xml = re.sub(r'(<w:bookmarkStart [^>]*w:name=")[^"]*(")', lambda m: m.group(1) + 'campo_%d' % next(_n) + m.group(2), xml)
for pid, ejemplo, marcador in CAMPOS:
    m = re.search(r'<w:p [^>]*w14:paraId="%s".*?</w:p>' % pid, xml, re.S)
    xml = xml[:m.start()] + reemplazar2(m.group(0), ejemplo, marcador) + xml[m.end():]

def guardar(xml, dst):
    out = zipfile.ZipFile(dst, 'w', zipfile.ZIP_DEFLATED)
    for it in z.infolist():
        data = xml.encode('utf8') if it.filename == 'word/document.xml' else z.read(it.filename)
        if it.filename == 'docProps/core.xml':
            core = data.decode('utf8')
            core = re.sub(r'<dc:title>.*?</dc:title>', '<dc:title>Diploma SAR</dc:title>', core)
            core = re.sub(r'<dc:creator>.*?</dc:creator>', '<dc:creator>Ingeniería &amp; Servicios SAR</dc:creator>', core)
            core = re.sub(r'<cp:lastModifiedBy>.*?</cp:lastModifiedBy>', '<cp:lastModifiedBy>Ingeniería &amp; Servicios SAR</cp:lastModifiedBy>', core)
            data = core.encode('utf8')
        out.writestr(it.filename, data)
    out.close()
guardar(xml, DST)
# Fondo para el PDF: en cada párrafo variable se borra desde el primer marcador hasta el final.
if len(sys.argv) > 3:
    f = xml
    for pid in dict.fromkeys(p for p, _, _ in CAMPOS):
        m = re.search(r'<w:p [^>]*w14:paraId="%s".*?</w:p>' % pid, f, re.S)
        par = m.group(0)
        full = ''.join(html.unescape(''.join(t.group(2) for t in T.finditer(r.group(2)))) for r in RUN.finditer(par))
        # El bloque de empresa se dibuja completo (rótulos incluidos) porque su alto depende del texto.
        resto = full if pid in ('6FC732CC', '5B61C1FC', '22CC9B8E', '608F9666') else full[full.find('{{'):]
        f = f[:m.start()] + reemplazar2(par, resto, None) + f[m.end():]
    guardar(f, sys.argv[3])
print('ok', DST, sorted(set(re.findall(r'\{\{([A-Z_]+)\}\}', xml))))
