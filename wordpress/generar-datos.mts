// Genera los datos iniciales del tema de WordPress a partir de los mismos archivos que usa la versión Next.js,
// para que ambas versiones tengan exactamente el mismo contenido.
// Uso (desde proyectos/instituto-sar): node --experimental-strip-types wordpress/generar-datos.mts
import { writeFileSync } from "node:fs";
import * as sitio from "../src/data/sitio.ts";
import * as fotos from "../src/data/fotos.ts";
import { curvasDeNivel } from "../src/components/sar/curvas.ts";

const php = (v: unknown): string => {
  if (v === null || v === undefined) return "null";
  if (typeof v === "boolean") return v ? "true" : "false";
  if (typeof v === "number") return String(v);
  if (typeof v === "string") return "'" + v.replace(/\\/g, "\\\\").replace(/'/g, "\\'") + "'";
  if (Array.isArray(v)) return "[\n" + v.map((x) => "  " + php(x).replace(/\n/g, "\n  ")).join(",\n") + ",\n]";
  return "[\n" + Object.entries(v as object).map(([k, x]) => "  " + php(k) + " => " + php(x).replace(/\n/g, "\n  ")).join(",\n") + ",\n]";
};

const nombreFoto = (src?: string) => (src ? src.replace("/fotos/", "") : "");

const datos = {
  contacto: sitio.contacto,
  resoluciones: sitio.resoluciones,
  areas: sitio.areas.map((a, i) => ({ ...a, orden: i, foto: nombreFoto(fotos.fotosArea[a.id]?.src) })),
  programas: sitio.programas.map((p, i) => ({ ...p, orden: i })),
  cursosVirtuales: sitio.cursosVirtuales,
  sedes: sitio.sedes,
  pasos: sitio.pasos,
  preguntas: sitio.preguntas,
  fotos: Object.fromEntries(
    [...fotos.fotosPortada, ...Object.values(fotos.fotosArea)]
      .filter(Boolean)
      .map((f) => [nombreFoto(f!.src), { ancho: f!.ancho, alt: f!.alt, autor: f!.autor, licencia: f!.licencia, fuente: f!.fuente }]),
  ),
  portada: fotos.fotosPortada.filter(fotos.esAltaResolucion).map((f) => nombreFoto(f.src)),
};

const cabecera = "<?php\n// ARCHIVO GENERADO por wordpress/generar-datos.mts a partir de src/data/. No editar a mano.\ndefined('ABSPATH') || exit;\n\n";

writeFileSync(
  new URL("./sar-moderno/inc/datos-iniciales.php", import.meta.url),
  cabecera + "return " + php(datos) + ";\n",
);
writeFileSync(
  new URL("./sar-moderno/inc/curvas.php", import.meta.url),
  cabecera +
    "return " +
    php({
      portada: curvasDeNivel(),
      mosaico: curvasDeNivel({ cx: 520, cy: 260, niveles: 9, paso: 40 }),
    }) +
    ";\n",
);
console.log(`Datos generados: ${datos.areas.length} áreas, ${datos.programas.length} programas, ${Object.keys(datos.fotos).length} fotos.`);
