import sys, datetime as dt
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.worksheet.datavalidation import DataValidation
from openpyxl.comments import Comment
COLS = [("nombre_completo",34,"Obligatorio. Nombres y apellidos tal como deben salir en el diploma."),
 ("tipo_documento",10,"CC, TI, CE, PPT, PEP, PA o RC. Si se deja vacío: CC."),
 ("numero_documento",16,"Obligatorio. Solo números (o letras para pasaporte), sin puntos."),
 ("programa",24,"Programa de formación. Ej.: TRABAJO EN ALTURAS."),
 ("curso",34,"Obligatorio. Ej.: REENTRENAMIENTO ALTURAS."),
 ("codigo_curso",12,"Número o código del curso que va junto al nombre (ej. 4272)."),
 ("intensidad_horas",10,"Número de horas. Ej.: 8"),
 ("fecha_expedicion",14,"Obligatorio. Fecha de activación (DD/MM/AAAA)."),
 ("fecha_vencimiento",14,"Fecha de vencimiento. Si se deja vacía se calcula con la vigencia de los Ajustes (12 meses)."),
 ("ciudad",18,"Ej.: Yopal Casanare"),
 ("empresa",30,"Empresa del trabajador (opcional)."),
 ("nit_empresa",14,"NIT de la empresa."),
 ("arl",14,"ARL del trabajador."),
 ("sector",22,"Ej.: MINERO Y ENERGETICO"),
 ("correo",26,"Correo del estudiante (opcional)."),
 ("codigo",18,"Déjelo vacío: el sistema crea el código de verificación. Solo se llena para conservar códigos de la plataforma anterior.")]
wb = Workbook(); ws = wb.active; ws.title = "Diplomas"
head = Font(bold=True, color="FFFFFF", name="Arial"); fill = PatternFill("solid", fgColor="055048")
oblig = PatternFill("solid", fgColor="0B7A3E")
thin = Side(style="thin", color="BFBFBF")
for i,(c,w,note) in enumerate(COLS,1):
    cell = ws.cell(row=1, column=i, value=c); cell.font = head
    cell.fill = oblig if c in ("nombre_completo","numero_documento","curso","fecha_expedicion") else fill
    cell.alignment = Alignment(horizontal="center", vertical="center"); cell.comment = Comment(note, "SAR")
    ws.column_dimensions[cell.column_letter].width = w
ej = ["Nombre Apellido Ejemplo","CC","1000000000","TRABAJO EN ALTURAS","REENTRENAMIENTO ALTURAS","4272",8,
      dt.date(2026,11,25),dt.date(2027,11,25),"Yopal Casanare","EMPRESA EJEMPLO SAS","900000000","COLPATRIA","MINERO Y ENERGETICO","",""]
for i,v in enumerate(ej,1): ws.cell(row=2,column=i,value=v)
for r in range(2,2001):
    ws.cell(row=r,column=3).number_format="@"; ws.cell(row=r,column=6).number_format="@"; ws.cell(row=r,column=12).number_format="@"
    ws.cell(row=r,column=8).number_format="DD/MM/YYYY"; ws.cell(row=r,column=9).number_format="DD/MM/YYYY"
    for c in range(1,len(COLS)+1): ws.cell(row=r,column=c).font=Font(name="Arial")
dv = DataValidation(type="list", formula1='"CC,TI,CE,PPT,PEP,PA,RC"', allow_blank=True); ws.add_data_validation(dv); dv.add("B2:B2000")
dd = DataValidation(type="date", operator="greaterThan", formula1="DATE(1990,1,1)", allow_blank=True, showErrorMessage=True,
                    error="Escriba una fecha válida (DD/MM/AAAA).", errorTitle="Fecha"); ws.add_data_validation(dd); dd.add("H2:I2000")
ws.freeze_panes = "B2"; ws.auto_filter.ref = f"A1:{ws.cell(row=1,column=len(COLS)).column_letter}1"
ins = wb.create_sheet("Instrucciones"); ins.column_dimensions["A"].width = 110
txt = ["Cómo llenar la plantilla de diplomas SAR", "",
 "1. Una fila por diploma. No cambie los nombres de las columnas de la fila 1 (las verdes oscuras son obligatorias).",
 "2. Obligatorios: nombre_completo, numero_documento, curso y fecha_expedicion.",
 "3. numero_documento: sin puntos ni espacios. La columna está en formato texto para no perder ceros.",
 "4. Fechas en formato DD/MM/AAAA. Si no hay fecha_vencimiento, se calcula sumando la vigencia de los Ajustes.",
 "5. El renglón grande del diploma se arma así: CURSO  codigo_curso -  HORAS HORAS (ej.: REENTRENAMIENTO ALTURAS  4272 -  08 HORAS).",
 "6. Borre la fila de ejemplo antes de cargar sus datos.",
 "7. Puede cargar el archivo cuantas veces quiera: un diploma ya registrado (mismo documento, curso, código y fecha) no se duplica.",
 "8. Guarde como .xlsx y súbalo en WordPress › Diplomas › Carga masiva."]
for i,t in enumerate(txt,1):
    c=ins.cell(row=i,column=1,value=t); c.font=Font(name="Arial",bold=(i==1),size=14 if i==1 else 11); c.alignment=Alignment(wrap_text=True)
wb.save(sys.argv[1]); print("ok")
