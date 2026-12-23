// Copia a la app los archivos que comparte con el plugin de WordPress (mismo certificado, mismos
// departamentos/municipios y misma lógica de radicados), para que la app y la plataforma nunca difieran.
import { copyFileSync, existsSync } from "node:fs";
const origen = new URL("../../wordpress/sar-plataforma/assets/", import.meta.url);
const destino = new URL("../www/", import.meta.url);
const archivos = [
  ["certificado.js", "js/certificado.js"], ["carga.js", "js/carga.js"], ["vendor/xlsx.full.min.js", "vendor/xlsx.full.min.js"], ["ubicacion.js", "js/ubicacion.js"], ["colombia-datos.js", "js/colombia-datos.js"],
  ["vendor/jspdf.umd.min.js", "vendor/jspdf.umd.min.js"], ["vendor/qrcode.min.js", "vendor/qrcode.min.js"], ["fondo-certificado.jpg", "img/fondo-certificado.jpg"]
];
if (!existsSync(origen)) { console.log("No está la carpeta del plugin: se usan las copias que ya tiene la app."); process.exit(0); }
for (const [a, b] of archivos) { copyFileSync(new URL(a, origen), new URL(b, destino)); console.log("✓", b); }
