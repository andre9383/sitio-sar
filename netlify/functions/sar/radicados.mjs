/* Radicados MinTrabajo por tipo de formación y departamento (igual que inc/resoluciones.php del plugin). */
import COLOMBIA from "./colombia.mjs";

const impreso = r => { const g = String(r).trim().split(/\s+/); const u = g.pop(); return "-" + g.join("") + "-" + u; };
export const TIPOS = { alturas: "Trabajo en alturas", mineria_subterranea: "Minería subterránea", mineria_cielo_abierto: "Minería a cielo abierto", otro: "Otro curso (sin radicado especial)" };
export const RESOLUCIONES = [
  { id: "alturas_yopal", nombre: "Trabajo en alturas · sede Yopal (Casanare)", tipo: "alturas", radicado: "08SE 2025 220000 0000 11365", sede: "Yopal Casanare", programa: "TRABAJO EN ALTURAS", deptos: [] },
  { id: "subterranea_ubate", nombre: "Minería subterránea · sede Ubaté (solo Cundinamarca)", tipo: "mineria_subterranea", radicado: "08SE 2024 220000 00000 2343", sede: "Ubaté Cundinamarca", programa: "MINERÍA SUBTERRÁNEA", deptos: ["25"] },
  { id: "subterranea_socota", nombre: "Minería subterránea · sede Socotá (todo Boyacá)", tipo: "mineria_subterranea", radicado: "08SE 2024 220000 00000 8846", sede: "Socotá Boyacá", programa: "MINERÍA SUBTERRÁNEA", deptos: ["15"] },
  { id: "cielo_abierto_paipa", nombre: "Minería a cielo abierto · sede Paipa (solo Boyacá)", tipo: "mineria_cielo_abierto", radicado: "08SE 2025 220000 0000 11351", sede: "Paipa Boyacá", programa: "MINERÍA A CIELO ABIERTO", deptos: ["15"] }
].map(r => ({ ...r, impreso: impreso(r.radicado) }));

const sin = s => String(s == null ? "" : s).normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().replace(/\s+/g, " ").trim();
export const nombreDepto = c => (COLOMBIA.find(d => d.c === String(c)) || {}).d || "";
export function deptoCodigo(v) {
  v = String(v == null ? "" : v).trim(); if (!v) return "";
  if (/^\d{1,2}$/.test(v)) { v = v.padStart(2, "0"); return nombreDepto(v) ? v : ""; }
  const n = sin(v); const x = COLOMBIA.find(d => { const k = sin(d.d); return k === n || (n === "bogota" && k.startsWith("bogota")) || (n.includes("san andres") && k.startsWith("san andres")); });
  return x ? x.c : "";
}
export function municipioCodigo(dep, v) {
  v = String(v == null ? "" : v).trim(); if (!v) return "";
  const x = COLOMBIA.find(d => d.c === String(dep)); if (!x) return "";
  const n = sin(v); const m = x.m.find(m => m[0] === v || sin(m[1]) === n || sin(m[1]).startsWith(n + " ("));
  return m ? m[0] : "";
}
export function tipoPorTexto(t) {
  t = sin(t).toUpperCase();
  if (t.includes("CIELO ABIERTO")) return "mineria_cielo_abierto";
  if (t.includes("SUBTERR")) return "mineria_subterranea";
  if (t.includes("ALTURA")) return "alturas";
  return "otro";
}
/** Completa tipo_formacion, departamento, municipio, resolucion, mintrabajo y ciudad. Devuelve un texto de error o "". */
export function aplicarRadicado(r, ajustes) {
  r.departamento = deptoCodigo(r.departamento); r.municipio = r.departamento ? municipioCodigo(r.departamento, r.municipio) : "";
  if (!TIPOS[r.tipo_formacion]) r.tipo_formacion = tipoPorTexto((r.programa || "") + " " + (r.curso || ""));
  if (r.tipo_formacion === "otro") { r.resolucion = ""; r.mintrabajo = r.mintrabajo || ajustes.mintrabajo; r.ciudad = r.ciudad || ajustes.ciudad; return ""; }
  const cand = RESOLUCIONES.filter(x => x.tipo === r.tipo_formacion);
  const res = cand.find(x => !x.deptos.length || (r.departamento && x.deptos.includes(r.departamento)));
  if (!res) {
    const donde = [...new Set(cand.flatMap(x => x.deptos.map(nombreDepto)))].join(" y "), nom = TIPOS[r.tipo_formacion].toLowerCase();
    return r.departamento ? `El Instituto no tiene radicado de ${nom} para ${nombreDepto(r.departamento)}. Solo aplica en ${donde}` : `Elija el departamento: ${nom} solo tiene radicado en ${donde}`;
  }
  r.resolucion = res.id; r.mintrabajo = res.impreso; r.ciudad = res.sede;
  return "";
}
