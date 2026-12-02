# Herramientas del diploma SAR

Sirven para regenerar los archivos del plugin `sar-diplomas` cuando cambie la plantilla oficial del diploma
(firmas, logos o textos fijos). Requieren Python 3 con `pymupdf`, `openpyxl` y `pillow`, Node 18+ y Microsoft Word (para exportar a PDF).

1. `python crear_plantilla.py PLANTILLA_OFICIAL.docx ../sar-diplomas/assets/plantilla-diploma.docx fondo.docx`
   crea la plantilla con marcadores `{{CAMPO}}` y `fondo.docx` (la plantilla sin datos).
   Si cambian los párrafos, actualice la lista `CAMPOS` (paraId y texto de ejemplo de cada campo).
2. Abra `fondo.docx` en Word, guárdelo como PDF y conviértalo a JPEG de 200 ppp en `../sar-diplomas/assets/fondo-diploma.jpg`.
3. Si cambian posiciones o tamaños, ajuste las medidas de `../sar-diplomas/assets/diploma.js`:
   `medir.py` saca la posición de cada campo en el PDF de Word y `comparar.py` compara el PDF del plugin contra el de Word.
4. `python plantilla_excel.py ../sar-diplomas/plantilla-carga-diplomas.xlsx` regenera la plantilla de Excel.
5. Pruebas: `node prueba_pdf.js salida.pdf` (un diploma) y `node prueba_admin.js archivo.xlsx carpeta` (carga masiva completa con servidor simulado).

No suba al repositorio la plantilla original con datos de estudiantes reales.

## Migración desde la plataforma antigua (hseqsar)

1. En la plataforma antigua: Certificados › exportar CSV (solo lectura).
2. `python convertir_antigua.py certificados.csv ../sar-diplomas/plantilla-carga-diplomas.xlsx carga_migracion.xlsx`
   separa curso, código (4272) y horas, deduce el programa, conserva el código de verificación anterior
   (los repetidos con punto final quedan como `-2`) y marca `origen = migracion`. La hoja «Revisar» lista lo que no se carga.
3. En WordPress › Diplomas › Carga masiva: subir el archivo, desmarcar PDF y Word y pulsar «Guardar y generar» (solo guarda).
   Los diplomas se descargan después, uno a uno, desde Registro.
