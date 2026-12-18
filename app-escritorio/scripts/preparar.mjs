// Copia la interfaz de la app del administrador (la misma de la app Android) para empaquetarla en el escritorio.
// Así las dos apps son iguales: mismas pantallas, mismo certificado y misma conexión con la plataforma.
import { cpSync, rmSync, existsSync } from "node:fs";
const origen = new URL("../../app-administrador/www/", import.meta.url);
const destino = new URL("../www/", import.meta.url);
if (!existsSync(origen)) { console.error("No se encontró app-administrador/www"); process.exit(1); }
rmSync(destino, { recursive: true, force: true });
cpSync(origen, destino, { recursive: true });
// Estilos propios del computador (menú lateral, listas más anchas). No cambian la app Android.
cpSync(new URL("../estilos/escritorio.css", import.meta.url), new URL("../www/css/escritorio.css", import.meta.url));
console.log("✓ Interfaz copiada en app-escritorio/www");
