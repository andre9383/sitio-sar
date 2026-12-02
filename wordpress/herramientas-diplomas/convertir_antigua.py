"""Convierte la exportación CSV de la plataforma antigua (hseqsar) al Excel de carga masiva de SAR Diplomas."""
import csv, re, sys, collections, datetime as dt
from openpyxl import load_workbook
from openpyxl.styles import Font, PatternFill

CERT, PLANTILLA, SALIDA = sys.argv[1:4]
rows = list(csv.DictReader(open(CERT, encoding='utf-8-sig')))
def fecha(s):
    s = (s or '').strip()
    for f in ('%d-%m-%y', '%d-%m-%Y', '%d/%m/%Y', '%Y-%m-%d'):
        try: return dt.datetime.strptime(s, f).date()
        except ValueError: pass
    return None
def programa(curso):
    c = curso.upper()
    for clave, prog in [('ALTURA', 'TRABAJO EN ALTURAS'), ('CONFINADO', 'ESPACIOS CONFINADOS'), ('MINER', 'MINERÍA'),
                        ('MERCANCIAS PELIGROSAS', 'TRANSPORTE DE MERCANCÍAS PELIGROSAS'), ('PRIMEROS AUXILIOS', 'PRIMEROS AUXILIOS'),
                        ('EXTINTOR', 'PREVENCIÓN Y CONTROL DE INCENDIOS'), ('INCENDIO', 'PREVENCIÓN Y CONTROL DE INCENDIOS'),
                        ('MANEJO DEFENSIVO', 'SEGURIDAD VIAL'), ('IZAJE', 'IZAJE DE CARGAS'), ('APAREJO', 'IZAJE DE CARGAS'),
                        ('RIGGER', 'IZAJE DE CARGAS'), ('SOLDADURA', 'TRABAJO EN CALIENTE'), ('CALIENTE', 'TRABAJO EN CALIENTE'),
                        ('ELECTRIC', 'RIESGO ELÉCTRICO')]:
        if clave in c: return prog
    return ''
def partir_curso(txt):
    t = re.sub(r'\s+', ' ', txt).strip()
    horas = ''
    m = re.search(r'[-–]?\s*(\d{1,3})\s*HORAS?\b(.*)$', t, re.I)
    if m:
        horas = str(int(m.group(1))); resto = m.group(2).strip()
        t = (t[:m.start()].rstrip(' -–') + (' ' + resto if resto else '')).strip()
    cod = ''
    m = re.search(r'\b(\d{4})\b', t)
    if m:
        cod = m.group(1); t = (t[:m.start()] + t[m.end():]).strip(' -–'); t = re.sub(r'\s+', ' ', t)
    return t, cod, horas

wb = load_workbook(PLANTILLA); ws = wb['Diplomas']
ws.delete_rows(2, ws.max_row)
cols = [c.value for c in ws[1]]
problemas = []; n = 0; vistos = collections.Counter(); usados = collections.Counter()
for r in rows:
    rid = r.get('ID') or r.get('"ID"') or ''
    doc = re.sub(r'[^0-9A-Za-z]', '', r['CEDULA'] or '')
    nombre = re.sub(r'\s+', ' ', f"{r['NOMBRES']} {r['APELLIDOS']}").strip()
    curso, cod, horas = partir_curso(r['ID_CURSO'] or '')
    fa, fv = fecha(r['ACTIVO']), fecha(r['VENCE'])
    obs = []
    if not doc: obs.append('sin documento')
    elif not re.fullmatch(r'[0-9A-Za-z]{4,15}', doc): obs.append(f'documento inválido ({r["CEDULA"]}): no se carga')
    if not nombre: obs.append('sin nombre')
    if not fa: obs.append(f'fecha activación inválida ({r["ACTIVO"]})')
    if r['VENCE'] and not fv: obs.append(f'fecha vence inválida ({r["VENCE"]})')
    if fa and fv and fv < fa: obs.append('vence antes de activarse: no se carga')
    if fa and fv and fv == fa: obs.append('vence el mismo día que se activa')
    vistos[(doc, r['ID_CURSO'], r['ACTIVO'])] += 1
    if obs: problemas.append((rid, r['CODIGO'], nombre, doc, r['ID_CURSO'], r['ACTIVO'], r['VENCE'], '; '.join(obs)))
    fila = {'nombre_completo': nombre, 'tipo_documento': 'CC', 'numero_documento': doc, 'programa': programa(curso) or curso,
            'curso': curso, 'codigo_curso': cod, 'intensidad_horas': horas, 'fecha_expedicion': fa, 'fecha_vencimiento': fv,
            'codigo': ''}
    # La plataforma antigua diferenciaba códigos con un punto o espacio final ("SAR9532."); el plugin solo
    # admite letras, números y guion, así que el segundo código igual recibe el sufijo -2, -3...
    base = re.sub(r'[^A-Z0-9\-]', '', (r['CODIGO'] or '').upper())
    usados[base] += 1
    fila['codigo'] = base if usados[base] == 1 else f"{base}-{usados[base]}"
    if usados[base] > 1:
        problemas.append((rid, r['CODIGO'], nombre, doc, r['ID_CURSO'], r['ACTIVO'], r['VENCE'], f"código repetido en la plataforma antigua: queda como {fila['codigo']}"))
    n += 1
    for j, c in enumerate(cols, 1):
        v = fila.get(c, '')
        cell = ws.cell(row=n + 1, column=j, value=v if v != '' else None)
        if c in ('fecha_expedicion', 'fecha_vencimiento'): cell.number_format = 'DD/MM/YYYY'
        if c in ('numero_documento', 'codigo_curso'): cell.number_format = '@'
# Columna extra para que el plugin marque el origen.
oc = len(cols) + 1
ws.cell(row=1, column=oc, value='origen').font = Font(bold=True, color='FFFFFF'); ws.cell(row=1, column=oc).fill = PatternFill('solid', fgColor='055048')
for i in range(2, n + 2): ws.cell(row=i, column=oc, value='migracion')
rp = wb.create_sheet('Revisar')
rp.append(['ID antiguo', 'Código', 'Nombre', 'Documento', 'Curso', 'Activo', 'Vence', 'Observación'])
for p in problemas: rp.append(list(p))
dup = [(k, v) for k, v in vistos.items() if v > 1]
rp.append([]); rp.append([f'Mismo documento, curso y fecha repetidos: {len(dup)} combinaciones (se cargan igual porque tienen códigos distintos)'])
wb.save(SALIDA)
print('filas', n, '| a revisar', len(problemas), '| repetidos', len(dup))
print(collections.Counter(p[-1].split(' (')[0] for p in problemas).most_common(8))
print('sin programa:', sum(1 for r in rows if not programa(partir_curso(r['ID_CURSO'] or '')[0])))
