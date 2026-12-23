/* Radicados MinTrabajo (resoluciones) editables por el administrador: por curso, área, tipo de formación y departamento.
   Igual que inc/resoluciones.php del plugin y resolucionPara() de ubicacion.js. */
import COLOMBIA from "./colombia.mjs";

export const impreso = r => { const g = String(r || "").trim().split(/\s+/).filter(Boolean); if (!g.length) return ""; if (g.length < 2) return "-" + g[0].replace(/^-+/, ""); const u = g.pop(); return "-" + g.join("").replace(/^-+/, "") + "-" + u; };
export const TIPOS = { alturas: "Trabajo en alturas", mineria_subterranea: "Minería subterránea", mineria_cielo_abierto: "Minería a cielo abierto", otro: "Otro curso (sin radicado especial)" };
export const RESOLUCIONES = [
  { id: "alturas_yopal", nombre: "Trabajo en alturas · sede Yopal (Casanare)", tipo: "alturas", radicado: "08SE 2025 220000 0000 11365", sede: "Yopal Casanare", programa: "TRABAJO EN ALTURAS", deptos: [] },
  { id: "subterranea_ubate", nombre: "Minería subterránea · sede Ubaté (solo Cundinamarca)", tipo: "mineria_subterranea", radicado: "08SE 2024 220000 00000 2343", sede: "Ubaté Cundinamarca", programa: "MINERÍA SUBTERRÁNEA", deptos: ["25"] },
  { id: "subterranea_socota", nombre: "Minería subterránea · sede Socotá (todo Boyacá)", tipo: "mineria_subterranea", radicado: "08SE 2024 220000 00000 8846", sede: "Socotá Boyacá", programa: "MINERÍA SUBTERRÁNEA", deptos: ["15"] },
  { id: "cielo_abierto_paipa", nombre: "Minería a cielo abierto · sede Paipa (solo Boyacá)", tipo: "mineria_cielo_abierto", radicado: "08SE 2025 220000 0000 11351", sede: "Paipa Boyacá", programa: "MINERÍA A CIELO ABIERTO", deptos: ["15"] }
].map(r => ({ ...r, cursos: [], areas: [], activa: true, impreso: impreso(r.radicado) }));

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
const txt = (v, n) => String(v == null ? "" : v).replace(/[\u0000-\u001f<>]/g, " ").replace(/\s+/g, " ").trim().slice(0, n);
/** Deja una resolución con todos sus campos correctos. */
export function normalRes(r) {
  r = r || {};
  const n = {
    id: String(r.id || "").toLowerCase().replace(/[^a-z0-9_]/g, "").slice(0, 36),
    nombre: txt(r.nombre, 120), tipo: TIPOS[r.tipo] && r.tipo !== "otro" ? r.tipo : "",
    radicado: txt(String(r.radicado || "").replace(/[^A-Za-z0-9 \-]/g, ""), 60), sede: txt(r.sede, 80), programa: txt(r.programa, 150).toUpperCase(),
    deptos: [...new Set((Array.isArray(r.deptos) ? r.deptos : []).map(deptoCodigo).filter(Boolean))],
    cursos: [...new Set((Array.isArray(r.cursos) ? r.cursos : []).map(c => txt(c, 40)).filter(Boolean))],
    areas: [...new Set((Array.isArray(r.areas) ? r.areas : []).map(a => txt(a, 120)).filter(Boolean))],
    activa: r.activa === undefined ? true : !!r.activa
  };
  n.impreso = impreso(n.radicado);
  return n;
}
/** Valida una resolución nueva o editada. Devuelve un texto de error o "". */
export function errorRes(r) {
  if (!r.nombre) return "Escriba un nombre para la resolución (por ejemplo: Espacios confinados · sede Yopal).";
  if (r.radicado.split(/\s+/).filter(Boolean).length < 2) return "Escriba el número del radicado con espacios, como aparece en el oficio (por ejemplo: 08SE 2025 220000 0000 11365).";
  if (!r.sede) return "Escriba la sede (ciudad) que se imprime en el certificado.";
  return "";
}
const cursosDe = s => (s.cursos || []).map(c => ({ id: c.id, titulo: c.titulo, nombre_cert: String(c.titulo || "").toUpperCase(), area: c.area || "Otros cursos" }));
/** Datos para formularios y para la app: tipos, resoluciones, cursos (id, título, área), áreas y valores por defecto. */
export function datosRadicados(s) {
  const cursos = cursosDe(s);
  return { tipos: TIPOS, resoluciones: (s.resoluciones || RESOLUCIONES).map(normalRes), cursos, areas: [...new Set(cursos.map(c => c.area))],
    defecto: { mintrabajo: "", ciudad: "", programa: "" } }; // nada por defecto: lo que falta queda en blanco
}
/** Igual que resolucionPara() de ubicacion.js: elegida a mano › curso › área › tipo, respetando el departamento. */
export function resolucionPara(R, tipo, dep, x = {}) {
  dep = String(dep || "");
  const todas = R.resoluciones || [], lista = todas.filter(r => r.activa !== false);
  const donde = c => [...new Set(c.flatMap(r => (r.deptos || []).map(nombreDepto)))].filter(Boolean).join(" y ");
  const cabe = r => !(r.deptos || []).length || (dep && r.deptos.includes(dep));
  if (x.resolucion && x.resolucion !== "auto") {
    const r = todas.find(r => r.id === x.resolucion);
    if (!r) return { error: "La resolución elegida ya no existe. Elija otra o deje «Automática»." };
    if (cabe(r)) return { res: r, por: "manual" };
    return { error: dep ? `La resolución «${r.nombre}» no aplica en ${nombreDepto(dep)}. Solo aplica en ${donde([r])}.` : `Elija el departamento: la resolución «${r.nombre}» solo aplica en ${donde([r])}.` };
  }
  const n = sin(x.curso);
  const curso = n ? ((R.cursos || []).find(c => String(c.id) === String(x.curso)) || (R.cursos || []).find(c => sin(c.nombre_cert) === n || sin(c.titulo) === n)) : null;
  const area = x.area || (curso && curso.area) || "";
  const niveles = [
    ["curso", curso ? lista.filter(r => (r.cursos || []).map(String).includes(String(curso.id))) : [], curso ? "para el curso «" + curso.titulo + "»" : ""],
    ["area", area ? lista.filter(r => (r.areas || []).some(a => sin(a) === sin(area))) : [], "para el área «" + area + "»"],
    ["tipo", tipo && tipo !== "otro" ? lista.filter(r => r.tipo === tipo) : [], "de " + String(TIPOS[tipo] || tipo || "").toLowerCase()]
  ];
  for (const [por, cand, que] of niveles) {
    if (!cand.length) continue;
    const r = cand.find(cabe); if (r) return { res: r, por };
    return { error: dep ? `El Instituto no tiene radicado ${que} en ${nombreDepto(dep)}. Solo aplica en ${donde(cand)}.` : `Elija el departamento: el radicado ${que} solo aplica en ${donde(cand)}.` };
  }
  return { res: null };
}
/**
 * Completa tipo_formacion, departamento, municipio, resolucion, mintrabajo y ciudad de un certificado según las
 * resoluciones del estado s. La elegida a mano llega en r.resolucion_elegida o queda guardada como «m:id».
 * No inventa datos: sin resolución aplicable, o si falta el departamento para saber cuál es, el radicado y la
 * ciudad quedan como venían (en blanco si no se escribieron). Devuelve un texto de error o "".
 */
/** ID de una resolución a partir de su id, nombre o número de radicado (columna «resolucion» del Excel). */
export function resolucionPorTexto(s, v) {
  v = String(v || "").trim(); if (!v) return "";
  const l = (s.resoluciones || RESOLUCIONES), sinEsp = t => String(t).replace(/\s+/g, "");
  const r = l.find(r => r.id === v.toLowerCase() || sin(r.nombre) === sin(v) || sinEsp(r.radicado) === sinEsp(v));
  return r ? r.id : null;
}
export function aplicarRadicado(r, s) {
  const R = datosRadicados(s);
  r.departamento = deptoCodigo(r.departamento); r.municipio = r.departamento ? municipioCodigo(r.departamento, r.municipio) : "";
  if (!TIPOS[r.tipo_formacion]) r.tipo_formacion = tipoPorTexto((r.programa || "") + " " + (r.curso || ""));
  const eleg = r.resolucion_elegida !== undefined ? String(r.resolucion_elegida || "") : (String(r.resolucion || "").startsWith("m:") ? r.resolucion.slice(2) : "");
  delete r.resolucion_elegida;
  const { res, error, por } = resolucionPara(R, r.tipo_formacion, r.departamento, { curso: r.curso_id || r.curso, resolucion: eleg });
  // Un histórico sin resolución ni departamento no recibe el radicado actual: se conserva como se expidió.
  const historico = r.origen === "migracion" && !eleg && !r.departamento;
  if (error && r.departamento) return error.replace(/\.$/, "");
  if (error || !res || historico) { r.resolucion = ""; return ""; }
  r.resolucion = (por === "manual" ? "m:" : "") + res.id; r.mintrabajo = res.impreso; r.ciudad = res.sede;
  return "";
}
