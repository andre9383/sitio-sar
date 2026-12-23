/* Netlify Function: la misma API que el plugin de WordPress (/wp-json/sar/v1/…) pero sobre los datos del prototipo.
   Sirve para probar la app Android del administrador escribiendo la dirección del prototipo de Netlify.
   Usa las mismas reglas del campus (core.mjs): validación, radicados, códigos y sesiones. */
import crypto from "node:crypto";
import { crearAlmacen, esVistaPrevia } from "../sar/almacen.mjs";
import { manejar } from "../sar/core.mjs";
import { tipoPorTexto, nombreDepto, deptoCodigo, municipioCodigo } from "../sar/radicados.mjs";
import COLOMBIA from "../sar/colombia.mjs";

const CAB = {
  "content-type": "application/json; charset=utf-8", "cache-control": "no-store", "x-content-type-options": "nosniff",
  "access-control-allow-origin": "*", "access-control-allow-headers": "Content-Type, X-SAR-Token, Authorization", "access-control-allow-methods": "GET, POST, OPTIONS"
};
const resp = (cuerpo, status = 200) => new Response(JSON.stringify(cuerpo), { status, headers: CAB });
class ErrApi extends Error { constructor(m, s = 422, c = "sar_error") { super(m); this.status = s; this.code = c; } }

// La app usa números como identificadores; el prototipo, textos (c12, k3f9a…). Se convierten en ambos sentidos.
const num = id => { const t = String(id || "").replace(/^[a-z]+/, ""); return /^\d+$/.test(t) && t.length < 9 ? parseInt(t, 10) : parseInt(t.slice(0, 12), 16) || 0; };
const buscarId = (lista, n) => lista.find(x => num(x.id) === Number(n));
const nomMun = (dep, mun) => { const d = COLOMBIA.find(x => x.c === String(dep)); const m = d && d.m.find(x => x[0] === String(mun)); return m ? m[1] : ""; };
const sin = s => String(s || "").toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");

async function core(almacen, accion, datos, token) {
  const r = await manejar({ accion, datos, token }, almacen);
  if (r.status !== 200) throw new ErrApi(r.body.error || "Error", r.status === 401 ? 401 : r.status === 403 ? 403 : r.status === 404 ? 404 : 422);
  return r.body;
}

function certApp(k, base) {
  return { ...k, id: num(k.id), departamento_nombre: nombreDepto(k.departamento), municipio_nombre: nomMun(k.departamento, k.municipio), verificar: base + "/certificados/?codigo=" + encodeURIComponent(k.codigo) };
}
function cursoApp(c) {
  return { id: num(c.id), titulo: c.titulo, nombre_cert: String(c.titulo || "").toUpperCase(), codigo: c.codigo_curso || "", horas: String(c.horas || ""), programa: c.programa || "", vigencia: c.vigencia || 12, tipo_formacion: c.tipo_formacion || tipoPorTexto((c.programa || "") + " " + (c.titulo || "")), area: c.area || "Otros cursos" };
}
// Resoluciones con los cursos en números (como los ve la app) y de vuelta a los IDs del prototipo.
function radApp(R) {
  return { ...R, cursos: R.cursos.map(c => ({ ...c, id: num(c.id) })), resoluciones: R.resoluciones.map(r => ({ ...r, cursos: r.cursos.map(num) })) };
}
function resDesdeApp(c, D) {
  const d = {};
  for (const k of ["nombre", "radicado", "sede", "programa", "tipo", "deptos", "areas", "activa"]) if (c[k] !== undefined) d[k] = c[k];
  if (Array.isArray(c.cursos)) d.cursos = c.cursos.map(n => (buscarId(D.cursos, n) || {}).id).filter(Boolean);
  return d;
}
function empresaApp(e) { return { id: num(e.id), nombre: e.nombre, nit: e.nit || "", arl: e.arl || "", sector: e.sector || "", departamento: e.departamento || "", municipio: e.municipio || "" }; }
function estudianteApp(D, u) {
  const emp = D.empresas.find(e => e.nit && e.nit === u.nit) || D.empresas.find(e => e.nombre && sin(e.nombre) === sin(u.empresa));
  const cs = D.cursos.find(c => c.id === u.curso_solicitado);
  return {
    id: num(u.id), nombre: u.nombre, tipo_doc: u.tipo_doc || "CC", documento: u.documento, correo: u.correo || "", telefono: u.telefono || "", estado: u.estado,
    empresa_id: emp ? num(emp.id) : 0, empresa: u.empresa || "", nit: u.nit || "", departamento: u.departamento || "", municipio: u.municipio || "",
    lugar: [nomMun(u.departamento, u.municipio), nombreDepto(u.departamento)].filter(Boolean).join(", "),
    curso_solicitado: cs ? num(cs.id) : 0, curso_solicitado_nombre: cs ? cs.titulo : "",
    matriculas: D.matriculas.filter(m => m.uid === u.id).map(m => { const c = D.cursos.find(x => x.id === m.curso); return { curso_id: c ? num(c.id) : 0, curso: c ? c.titulo : "", progreso: m.progreso || 0, nota: m.nota }; })
  };
}
const paginar = (items, p) => { const por = 20, pagina = Math.max(1, parseInt(p.pagina, 10) || 1); return { total: items.length, pagina, paginas: Math.max(1, Math.ceil(items.length / por)), items: items.slice((pagina - 1) * por, pagina * por) }; };

// Ajusta directamente datos que el campus no guarda por sí mismo (lugar de estudiantes y empresas).
async function parchear(almacen, fn) {
  for (let i = 0; ; i++) {
    const s = await almacen.get("estado"); if (!s) return;
    fn(s);
    try { return await almacen.set("estado", s); } catch (e) { if (!e.conflicto || i >= 5) throw e; }
  }
}

export async function atender(metodo, ruta, c, p, token, almacen, base) {
  if (ruta === "/estado") return { ok: true, plataforma: "SAR Plataforma", version: "prototipo", sitio: "Instituto SAR (prototipo en Netlify)", institucion: "Ingeniería & Servicios SAR", api_activa: true, https: true };
  if (ruta === "/ingresar" && metodo === "POST") {
    const r = await core(almacen, "ingreso", { usuario: c.usuario, clave: c.clave });
    if (r.usuario.rol !== "admin") { await core(almacen, "salir", {}, r.token).catch(() => {}); throw new ErrApi("Esta app es solo para el administrador del campus.", 403, "sar_sin_permiso"); }
    const exp = new Date(Date.now() + 86400e3).toISOString().slice(0, 10);
    return { token: r.token, expira: exp, usuario: { id: num(r.usuario.id), nombre: r.usuario.nombre, usuario: r.usuario.usuario, correo: r.usuario.correo || "" } };
  }
  if (!token) throw new ErrApi("Ingrese con su usuario y contraseña.", 401, "sar_sin_sesion");
  if (ruta === "/salir") { await core(almacen, "salir", {}, token); return { ok: true }; }
  const D = await core(almacen, "admin_estado", {}, token);
  const A = D.ajustes;

  if (ruta === "/config") {
    const yo = (await core(almacen, "yo", {}, token)).usuario;
    return {
      usuario: { id: num(yo.id), nombre: yo.nombre }, ajustes: { inst: A.inst, pref: A.pref, programa: "", vigencia: A.vigencia, mintrabajo: "", ciudad: "" },
      radicados: radApp(D.radicados),
      tipos_documento: { CC: "cédula de ciudadanía", CE: "cédula de extranjería", TI: "tarjeta de identidad", PPT: "permiso por protección temporal", PEP: "permiso especial de permanencia", PA: "pasaporte" },
      verificar: base + "/certificados/", cursos: D.cursos.map(cursoApp), empresas: D.empresas.map(empresaApp)
    };
  }
  if (ruta === "/resumen") {
    const n = e => D.certificados.filter(x => x.estado === e).length, u = e => D.usuarios.filter(x => x.rol !== "admin" && x.estado === e).length;
    return { cert_pendientes: n("pendiente"), cert_aprobados: n("aprobado"), cert_anulados: n("anulado"), est_pendientes: u("pendiente"), est_aprobados: u("aprobado"), cursos: D.cursos.length, ultimos: D.certificados.slice(-5).reverse().map(k => certApp(k, base)) };
  }
  if (ruta === "/codigo-nuevo") {
    const pref = A.pref || "SAR", re = new RegExp("^" + pref + "(\\d+)$");
    return { codigo: pref + (Math.max(9999, ...D.certificados.map(k => { const m = String(k.codigo).match(re); return m ? +m[1] : 0; })) + 1) };
  }
  let m;
  if (ruta === "/certificados" && metodo === "GET") {
    const q = sin(p.q);
    const items = D.certificados.filter(k => (!p.estado || k.estado === p.estado) && (!q || sin([k.codigo, k.numero_documento, k.nombre_completo, k.empresa, k.curso].join(" ")).includes(q)))
      .reverse().sort((a, b) => (b.estado === "pendiente") - (a.estado === "pendiente"));
    const r = paginar(items, p); r.items = r.items.map(k => certApp(k, base)); return r;
  }
  if ((m = ruta.match(/^\/certificados(?:\/(\d+))?$/))) {
    const ant = m[1] ? buscarId(D.certificados, m[1]) : null;
    if (m[1] && !ant) throw new ErrApi("El certificado no existe.", 404);
    if (metodo === "GET") return certApp(ant, base);
    const dec = c.decision || "guardar";
    const datos = { ...(ant || {}) };
    for (const k of Object.keys(c)) if (k !== "decision" && k !== "id") datos[k] = c[k];
    const estado = dec === "anular" ? "anulado" : dec === "aprobar" ? "aprobado" : ant ? ant.estado : "pendiente";
    const r = await core(almacen, "cert_guardar", { id: ant ? ant.id : "", estado, datos: dec === "anular" ? ant : datos }, token);
    const D2 = await core(almacen, "admin_estado", {}, token);
    const k = D2.certificados.find(x => x.codigo === r.codigo);
    return { ok: true, msg: dec === "anular" ? "Certificado anulado." : dec === "aprobar" ? "Certificado aprobado: el estudiante ya puede descargarlo." : "Certificado guardado.", certificado: certApp(k, base) };
  }
  if (ruta === "/estudiantes" && metodo === "GET") {
    const q = sin(p.q);
    const items = D.usuarios.filter(u => u.rol !== "admin" && (!p.estado || u.estado === p.estado) && (!q || sin([u.nombre, u.documento, u.correo].join(" ")).includes(q))).reverse();
    const r = paginar(items, p); r.items = r.items.map(u => estudianteApp(D, u)); return r;
  }
  if (ruta === "/estudiantes" && metodo === "POST") {
    const emp = c.empresa ? buscarId(D.empresas, c.empresa) : null, curso = c.curso ? buscarId(D.cursos, c.curso) : null;
    const r = await core(almacen, "usuario_guardar", { nombre: String(c.nombre || "").toUpperCase(), documento: c.documento, tipo_doc: c.tipo_doc, correo: c.correo, telefono: c.telefono, empresa: emp ? emp.nombre : "", nit: emp ? emp.nit : "", estado: "aprobado", clave: crypto.randomBytes(9).toString("base64url") }, token);
    if (curso) await core(almacen, "matricular", { uid: r.id, curso: curso.id, empresa: emp ? emp.id : "" }, token);
    const dep = deptoCodigo(c.departamento), mun = dep ? municipioCodigo(dep, c.municipio) : "";
    await parchear(almacen, s => { const u = s.usuarios.find(x => x.id === r.id); if (u) { u.departamento = dep; u.municipio = mun; } });
    const D2 = await core(almacen, "admin_estado", {}, token);
    return { ok: true, msg: "Estudiante creado y aprobado.", estudiante: estudianteApp(D2, D2.usuarios.find(x => x.id === r.id)) };
  }
  if ((m = ruta.match(/^\/estudiantes\/(\d+)\/estado$/))) {
    const u = buscarId(D.usuarios.filter(x => x.rol !== "admin"), m[1]); if (!u) throw new ErrApi("Estudiante no válido.", 404);
    if (!["aprobado", "rechazado", "suspendido", "pendiente"].includes(c.estado)) throw new ErrApi("Estado no válido.");
    const emp = c.empresa ? buscarId(D.empresas, c.empresa) : null, curso = c.curso ? buscarId(D.cursos, c.curso) : null;
    await core(almacen, "usuario_guardar", { id: u.id, estado: c.estado, ...(emp ? { empresa: emp.nombre, nit: emp.nit } : {}) }, token);
    if (c.estado === "aprobado" && curso) await core(almacen, "matricular", { uid: u.id, curso: curso.id, empresa: emp ? emp.id : "" }, token);
    const D2 = await core(almacen, "admin_estado", {}, token);
    const nom = { aprobado: "Aprobado", rechazado: "Rechazado", suspendido: "Suspendido", pendiente: "Pendiente de aprobación" };
    return { ok: true, msg: "Estado actualizado: " + nom[c.estado] + ".", estudiante: estudianteApp(D2, D2.usuarios.find(x => x.id === u.id)) };
  }
  if (ruta === "/resoluciones" && metodo === "GET") return radApp(D.radicados);
  if ((m = ruta.match(/^\/resoluciones(?:\/([a-z0-9_]{1,36}))?(\/borrar)?$/)) && metodo === "POST") {
    if (m[2]) { const r = await core(almacen, "res_borrar", { id: m[1] }, token); return { ok: true, msg: "Resolución borrada.", radicados: radApp(r.radicados) }; }
    const r = await core(almacen, "res_guardar", { ...resDesdeApp(c, D), id: m[1] || "" }, token);
    return { ok: true, msg: "Resolución guardada.", resolucion: radApp({ cursos: [], resoluciones: [r.resolucion] }).resoluciones[0], radicados: radApp(r.radicados) };
  }
  if (ruta === "/empresas" && metodo === "POST") {
    const r = await core(almacen, "empresa_guardar", { nombre: c.nombre, nit: c.nit, arl: c.arl, sector: c.sector }, token);
    const dep = deptoCodigo(c.departamento), mun = dep ? municipioCodigo(dep, c.municipio) : "";
    let e = null; await parchear(almacen, s => { e = s.empresas.find(x => x.id === r.id); if (e) { e.departamento = dep; e.municipio = mun; } });
    return { ok: true, msg: "Empresa guardada.", empresa: empresaApp(e || { id: r.id, nombre: c.nombre }) };
  }
  throw new ErrApi("Ruta no disponible.", 404, "rest_no_route");
}

export default async (req, context) => {
  if (req.method === "OPTIONS") return new Response(null, { status: 204, headers: CAB });
  const u = new URL(req.url);
  const ruta = u.pathname.replace(/^\/wp-json\/sar\/v1/, "").replace(/\/+$/, "") || "/";
  const almacen = crearAlmacen(context);
  // El QR y los enlaces de verificación llevan siempre la dirección fija del sitio, no la de una versión.
  const base = esVistaPrevia(context) ? u.origin : process.env.URL || u.origin;
  let cuerpo = {};
  if (req.method === "POST") {
    if (Number(req.headers.get("content-length") || 0) > 200_000) return resp({ code: "sar_grande", message: "Solicitud demasiado grande" }, 413);
    try { cuerpo = await req.json(); } catch { cuerpo = {}; }
  }
  const token = req.headers.get("x-sar-token") || (req.headers.get("authorization") || "").replace(/^Bearer\s+/i, "");
  try {
    return resp(await atender(req.method, ruta, cuerpo || {}, Object.fromEntries(u.searchParams), token, almacen, base));
  } catch (e) {
    if (e instanceof ErrApi) return resp({ code: e.code, message: e.message, data: { status: e.status } }, e.status);
    console.error(e);
    return resp({ code: "sar_interno", message: "Error interno: " + e.message }, 500);
  }
};

export const config = { path: ["/wp-json/sar/v1", "/wp-json/sar/v1/*"] };
