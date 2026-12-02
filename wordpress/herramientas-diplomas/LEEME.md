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
