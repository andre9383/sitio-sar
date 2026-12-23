/* Prototipo SAR · lógica del servidor (equivale a lo que hace el plugin sar-plataforma en PHP).
   Todo el estado vive en un solo documento JSON guardado en Netlify Blobs. Es un prototipo de pruebas:
   sirve para revisar flujos y detectar errores antes de instalar el plugin en el hosting WordPress. */
import crypto from "node:crypto";
import semilla from "./semilla.mjs";
import { aplicarRadicado, deptoCodigo, municipioCodigo, RESOLUCIONES, normalRes, errorRes, datosRadicados, resolucionPorTexto } from "./radicados.mjs";
import { PREFIJO, hoyBogota, horaBogota } from "./almacen.mjs";
import { correoAdmin, correoListo, enviarEnlace } from "./correo.mjs";

const VERSION = 5;
const LOGIN_MAX = 15; // intentos de contraseña antes de esperar
const RECUPERAR_MIN = 30; // minutos que sirve el enlace enviado al correo
const AJUSTES = {
  inst: "Ingeniería & Servicios SAR", pref: "SAR", mintrabajo: "-08SE20252200000000-11365", ciudad: "Yopal Casanare",
  programa: "TRABAJO EN ALTURAS", vigencia: 12, nota_minima: 80, registro_abierto: true, max_archivo_mb: 3,
  login_bloqueo: 15
};
// Cuentas de prueba: solo se guarda la huella (scrypt) de cada contraseña; las contraseñas se entregan aparte al administrador.
const CUENTAS = {
  admin: { sal: "a20dcee69bf21d76c025c2cd", hash: "9b07f8a4726c96073fdb8c6d59e274ef1d14bdef08a1c2701bd201d190f60b42" },
  estudiante: { sal: "c66bea158f51ec97b4fe31ca", hash: "1e693c759a7e28b121a671e19fa5f7f42cdaeb9bf7f0c2a3eb4a0db7bd012b8c" },
  pendiente: { sal: "6bd7e355230cc8624864a2fd", hash: "16b04073393b57570888cb0ac7b87e8cb5a10fa4d45f8864127bab40d7b512d6" }
};
const TIPOS_DOC = ["CC", "TI", "CE", "PPT", "PEP", "PA", "RC"];
const CAMPOS_CERT = ["codigo", "tipo_formacion", "departamento", "municipio", "resolucion", "mintrabajo", "nombre_completo", "tipo_documento", "numero_documento", "programa", "curso", "codigo_curso",
  "intensidad_horas", "fecha_expedicion", "fecha_vencimiento", "ciudad", "empresa", "nit_empresa", "arl", "sector", "correo", "origen"];

/* ---------- utilidades ---------- */
const ahora = () => new Date().toISOString();
const txt = (v, max = 300) => String(v == null ? "" : v).normalize("NFC").replace(/[\u0000-\u001f]/g, " ").replace(/\s+/g, " ").trim().slice(0, max);
const ymdOk = v => /^\d{4}-\d{2}-\d{2}$/.test(String(v || "")) && !isNaN(new Date(v + "T00:00:00Z"));
const id = p => p + crypto.randomBytes(6).toString("hex");
function hash(clave, sal) { return crypto.scryptSync(String(clave), sal, 32).toString("hex"); }
function nuevaClave(u, clave) { u.sal = crypto.randomBytes(12).toString("hex"); u.hash = hash(clave, u.sal); }
function claveOk(u, clave) {
  if (!u.hash) return false;
  const a = Buffer.from(hash(clave, u.sal), "hex"), b = Buffer.from(u.hash, "hex");
  return a.length === b.length && crypto.timingSafeEqual(a, b);
}
function masMeses(ymd, n) {
  const [y, m, d] = ymd.split("-").map(Number);
  const x = new Date(Date.UTC(y, m - 1 + Number(n), 1));
  const ult = new Date(Date.UTC(x.getUTCFullYear(), x.getUTCMonth() + 1, 0)).getUTCDate();
  x.setUTCDate(Math.min(d, ult));
  return x.toISOString().slice(0, 10);
}
// Limpieza básica del HTML que escribe el administrador (lecciones): sin scripts, iframes ajenos ni eventos on*.
function limpiarHtml(h) {
  return String(h || "").slice(0, 200000)
    .replace(/<\s*(script|style|object|embed|form|meta|link|base)[^>]*>[\s\S]*?<\s*\/\s*\1\s*>/gi, "")
    .replace(/<\s*\/?\s*(script|style|object|embed|form|meta|link|base)[^>]*>/gi, "")
    .replace(/<iframe(?![^>]*src=["']https:\/\/(www\.youtube(-nocookie)?\.com|player\.vimeo\.com)\/)[^>]*>[\s\S]*?<\/iframe>/gi, "")
    .replace(/\son[a-z]+\s*=\s*("[^"]*"|'[^']*'|[^\s>]+)/gi, "")
    .replace(/(href|src)\s*=\s*(["'])\s*(javascript|data|vbscript):[^"']*\2/gi, '$1="#"');
}
// La contraseña con la que se entregó el prototipo es conocida: no sirve para ver datos de estudiantes.
const claveInicial = u => u.rol === "admin" && u.hash === CUENTAS.admin.hash;
const esClaveInicial = clave => hash(clave, CUENTAS.admin.sal) === CUENTAS.admin.hash;
const sha = t => crypto.createHash("sha256").update(String(t)).digest("hex");
/* Enlaces vigentes para cambiar la contraseña del administrador: los enviados por correo y, si existe, uno de emergencia
   puesto en la variable SAR_RECUPERAR como «sha256:vencimiento». Solo se guarda la huella y cada uno sirve una vez. */
function enlaceValido(s, token) {
  const h = sha(token), rec = s.recuperar || {};
  if ((rec.usados || []).includes(h)) return null;
  const [eh, ev] = String(process.env.SAR_RECUPERAR || "").split(":");
  const ok = (rec.enlaces || []).some(x => x.h === h && x.exp > Date.now()) || (eh === h && +ev > Date.now());
  return ok ? h : null;
}
const adminPrincipal = s => s.usuarios.find(u => u.rol === "admin" && u.usuario === "admin") || s.usuarios.find(u => u.rol === "admin");
class Err extends Error { constructor(msg, status = 400) { super(msg); this.status = status; } }

/* ---------- estado inicial (datos de demostración) ---------- */
export function estadoInicial() {
  const s = {
    v: VERSION, creado: ahora(), ajustes: { ...AJUSTES },
    usuarios: [], cursos: structuredClone(semilla.cursos), sigLeccion: semilla.siguiente_leccion, sigCurso: semilla.siguiente_curso,
    matriculas: [], progreso: {}, certificados: [], sesiones: {}, bloqueos: {}, empresas: [],
    resoluciones: structuredClone(RESOLUCIONES)
  };
  const mk = (o, cuenta) => { const u = { id: id("u"), creado: ahora(), telefono: "", empresa: "", nit: "", curso_solicitado: "", ...o, ...cuenta }; s.usuarios.push(u); return u; };
  mk({ rol: "admin", estado: "aprobado", usuario: "admin", documento: "", tipo_doc: "CC", nombre: "Administrador SAR", correo: "admin@prototipo.sar" }, CUENTAS.admin);
  const e = mk({ rol: "estudiante", estado: "aprobado", usuario: "1000000001", documento: "1000000001", tipo_doc: "CC", nombre: "María Fernanda Pérez Gómez", correo: "maria.perez@ejemplo.com", telefono: "3001234567", empresa: "Constructora Prueba SAS", nit: "900123456-7" }, CUENTAS.estudiante);
  mk({ rol: "estudiante", estado: "pendiente", usuario: "1000000002", documento: "1000000002", tipo_doc: "CC", nombre: "Carlos Andrés Rojas Díaz", correo: "carlos.rojas@ejemplo.com", empresa: "Transportes del Llano SAS", nit: "901555222-1", curso_solicitado: "c2" }, CUENTAS.pendiente);
  s.empresas.push({ id: "e1", nombre: "Constructora Prueba SAS", nit: "900123456-7", arl: "SURA", sector: "CONSTRUCCIÓN" });
  s.empresas.push({ id: "e2", nombre: "Transportes del Llano SAS", nit: "901555222-1", arl: "POSITIVA", sector: "TRANSPORTE" });
  for (const c of ["c1", "c2"]) s.matriculas.push({ id: id("m"), uid: e.id, curso: c, estado: "activa", progreso: 0, nota: null, inicio: ahora(), completada: null, empresa: "e1" });
  const hoy = hoyBogota();
  s.certificados.push({
    id: id("k"), codigo: "SAR10000", estado: "aprobado", uid: e.id, curso_id: "", nota: null, creado: ahora(), origen: "ejemplo",
    mintrabajo: AJUSTES.mintrabajo, nombre_completo: "María Fernanda Pérez Gómez", tipo_documento: "CC", numero_documento: "1000000001",
    programa: "TRABAJO EN ALTURAS", curso: "AVANZADO TRABAJO EN ALTURAS", codigo_curso: "4273", intensidad_horas: "40",
    fecha_expedicion: hoy, fecha_vencimiento: masMeses(hoy, 12), ciudad: AJUSTES.ciudad, empresa: "Constructora Prueba SAS",
    nit_empresa: "900123456-7", arl: "SURA", sector: "CONSTRUCCIÓN", correo: "maria.perez@ejemplo.com",
    tipo_formacion: "alturas", departamento: "85", municipio: "85001", resolucion: "alturas_yopal"
  });
  return s;
}

/* ---------- vistas de datos ---------- */
const pubUsuario = u => ({ id: u.id, rol: u.rol, estado: u.estado, usuario: u.usuario, documento: u.documento, tipo_doc: u.tipo_doc, nombre: u.nombre, correo: u.correo, telefono: u.telefono, empresa: u.empresa, nit: u.nit, curso_solicitado: u.curso_solicitado, creado: u.creado, departamento: u.departamento || "", municipio: u.municipio || "" });
const lecciones = c => c.modulos.flatMap(m => m.lecciones.map(l => ({ ...l, modulo: m.titulo })));
const resumenCurso = c => ({ id: c.id, titulo: c.titulo, area: c.area, nivel: c.nivel, horas: c.horas, resumen: c.resumen, portada: c.portada, publicado: c.publicado, inscripcion: c.inscripcion, n: lecciones(c).length });
// Para el estudiante: sin respuestas correctas ni explicaciones.
function cursoEstudiante(c) {
  return { ...c, modulos: c.modulos.map(m => ({ titulo: m.titulo, lecciones: m.lecciones.map(l => {
    const x = { ...l };
    if (x.preguntas) x.preguntas = x.preguntas.map(q => ({ pregunta: q.pregunta, opciones: q.opciones }));
    return x;
  }) })) };
}
const completa = (l, p) => !!p && (["evaluacion", "taller"].includes(l.tipo) ? p.estado === "aprobado" : true);

function recalcular(s, m) {
  const c = s.cursos.find(x => x.id === m.curso); if (!c) return;
  const ls = lecciones(c);
  let hechas = 0, notas = [], final = null;
  for (const l of ls) {
    const p = s.progreso[m.uid + ":" + l.id];
    if (completa(l, p)) hechas++;
    if (p && l.tipo === "evaluacion" && p.nota != null) { notas.push(p.nota); if (l.final) final = p.nota; }
  }
  m.progreso = ls.length ? Math.floor(100 * hechas / ls.length) : 0;
  m.nota = final != null ? final : notas.length ? Math.round(notas.reduce((a, b) => a + b, 0) / notas.length) : null;
  if (ls.length && m.progreso === 100 && m.estado === "activa") {
    m.estado = "completada"; m.completada = ahora();
    solicitarCertificado(s, m, c);
  }
}
function nuevoCodigo(s) {
  const pref = s.ajustes.pref || "SAR", re = new RegExp("^" + pref + "(\\d+)$");
  let n = Math.max(9999, ...s.certificados.map(k => { const x = String(k.codigo).match(re); return x ? +x[1] : 0; })) + 1;
  while (s.certificados.some(k => k.codigo === pref + n)) n++;
  return pref + n;
}
/* ---------- certificado automático desde la inscripción ---------- */
// Campos que salen de la inscripción y deben quedar diligenciados: si falta alguno se marca, nunca se inventa.
const CLAVE_CERT = { nombre_completo: "Nombre", numero_documento: "Documento", curso: "Curso", empresa: "Empresa", nit_empresa: "NIT", arl: "ARL", sector: "Sector" };
const AUTO_CERT = ["tipo_formacion", "departamento", "municipio", "tipo_documento", "numero_documento", "nombre_completo", "programa", "curso", "codigo_curso", "intensidad_horas", "empresa", "nit_empresa", "arl", "sector", "correo"];
const EDITABLES_CERT = [...AUTO_CERT.filter(c => c !== "correo"), "fecha_expedicion", "fecha_vencimiento"];
export const faltantesCert = k => Object.entries(CLAVE_CERT).filter(([c]) => !String(k[c] ?? "").trim()).map(([, t]) => t);
function datosInscripcion(s, u, c, empresaId) {
  const emp = s.empresas.find(e => e.id === empresaId) || s.empresas.find(e => e.nit && e.nit === u.nit) || null;
  return {
    tipo_formacion: c.tipo_formacion || "", departamento: u.departamento || "", municipio: u.municipio || "",
    tipo_documento: u.tipo_doc || "CC", numero_documento: u.documento || "", nombre_completo: String(u.nombre || "").toUpperCase(),
    programa: c.programa || "", curso: String(c.titulo || "").toUpperCase(), codigo_curso: c.codigo_curso || "", intensidad_horas: String(c.horas || ""),
    empresa: emp ? emp.nombre : (u.empresa || ""), nit_empresa: emp ? emp.nit : (u.nit || ""), arl: emp ? emp.arl || "" : "", sector: emp ? emp.sector || "" : "", correo: u.correo || ""
  };
}
/* Crea o actualiza el certificado de una inscripción: al matricular queda «en_curso»; con fin = { nota } pasa a «pendiente».
   Nunca duplica (uno por estudiante y curso), no toca los aprobados y respeta lo que el administrador editó a mano. */
function certDeInscripcion(s, uid, cursoId, empresaId, fin) {
  const u = s.usuarios.find(x => x.id === uid), c = s.cursos.find(x => x.id === cursoId);
  if (!u || !c) return null;
  let k = s.certificados.find(x => x.uid === uid && x.curso_id === cursoId && x.estado !== "anulado");
  if (k && !["en_curso", "pendiente"].includes(k.estado)) return k;
  const auto = datosInscripcion(s, u, c, empresaId), ed = k ? (k.editados || []) : [];
  const nuevo = !k;
  if (nuevo) { k = { id: id("k"), codigo: nuevoCodigo(s), estado: "en_curso", uid, curso_id: cursoId, nota: null, creado: ahora(), origen: "campus", editados: [] }; s.certificados.push(k); }
  for (const [c2, v] of Object.entries(auto)) if (!ed.includes(c2)) k[c2] = v;
  const hoy = hoyBogota(), vig = c.vigencia !== "" && c.vigencia != null ? +c.vigencia : +s.ajustes.vigencia;
  if (nuevo || (fin && !ed.includes("fecha_expedicion"))) k.fecha_expedicion = hoy;
  if (nuevo || (fin && !ed.includes("fecha_vencimiento"))) k.fecha_vencimiento = vig ? masMeses(k.fecha_expedicion, vig) : "";
  // Radicado según el curso y el lugar de trabajo (la resolución elegida a mano se conserva).
  const r = { ...k, resolucion_elegida: String(k.resolucion || "").startsWith("m:") ? k.resolucion.slice(2) : "" };
  if (aplicarRadicado(r, s)) k.resolucion = "";
  else { k.mintrabajo = r.mintrabajo; k.ciudad = r.ciudad; k.resolucion = r.resolucion; k.tipo_formacion = r.tipo_formacion;
    if (!k.programa && !ed.includes("programa")) k.programa = (s.resoluciones.find(x => x.id === r.resolucion.replace(/^m:/, "")) || {}).programa || ""; }
  if (fin) { k.estado = "pendiente"; k.nota = fin.nota ?? null; }
  k.actualizado = ahora();
  return k;
}
// Vuelve a tomar los datos de la inscripción en los certificados abiertos de un estudiante.
function sincronizarCertsUsuario(s, uid, empresaCuenta) {
  for (const k of s.certificados.filter(x => x.uid === uid && x.curso_id && ["en_curso", "pendiente"].includes(x.estado))) {
    const m = s.matriculas.find(x => x.uid === uid && x.curso === k.curso_id);
    const u = s.usuarios.find(x => x.id === uid);
    const empCuenta = empresaCuenta && u ? (s.empresas.find(e => e.nit && e.nit === u.nit) || {}).id : "";
    certDeInscripcion(s, uid, k.curso_id, empCuenta || (m && m.empresa) || "");
  }
}
function solicitarCertificado(s, m, c) { certDeInscripcion(s, m.uid, c.id, m.empresa, { nota: m.nota }); }
const certPublico = k => Object.fromEntries(CAMPOS_CERT.map(c => [c, k[c] ?? ""]));

/* ---------- validaciones ---------- */
function validarCert(d, s, idActual) {
  const r = {};
  for (const c of CAMPOS_CERT) r[c] = txt(d[c], c === "curso" || c === "nombre_completo" || c === "empresa" ? 200 : 80);
  r.codigo = r.codigo.toUpperCase().replace(/[^A-Z0-9-]/g, "");
  r.tipo_documento = r.tipo_documento.toUpperCase();
  r.numero_documento = r.numero_documento.replace(/[.\s,]/g, "");
  const err = [];
  // Certificados históricos de la plataforma antigua: se conservan tal como se expidieron.
  const migr = String(d.origen || "").toLowerCase() === "migracion";
  if (!r.nombre_completo) err.push("Falta el nombre");
  if (!r.numero_documento || !/^[0-9A-Za-z]{4,20}$/.test(r.numero_documento)) err.push("Documento inválido");
  if (!r.curso) err.push("Falta el curso");
  if (!ymdOk(r.fecha_expedicion)) err.push("Fecha de activación inválida");
  if (r.fecha_vencimiento && !ymdOk(r.fecha_vencimiento)) err.push("Fecha de vencimiento inválida");
  if (!migr && r.fecha_vencimiento && r.fecha_expedicion && r.fecha_vencimiento < r.fecha_expedicion) err.push("Vence antes de la activación");
  if (r.tipo_documento && !TIPOS_DOC.includes(r.tipo_documento)) err.push("Tipo de documento desconocido");
  if (r.codigo && s.certificados.some(k => k.codigo === r.codigo && k.id !== idActual)) err.push("El código " + r.codigo + " ya existe");
  // Resolución elegida a mano (formulario) o columna «resolucion» del Excel (id, nombre o número); vacía = automática.
  if (d.resolucion_elegida !== undefined) r.resolucion_elegida = txt(d.resolucion_elegida, 40);
  else if (r.resolucion && !r.resolucion.startsWith("m:")) {
    const x = resolucionPorTexto(s, r.resolucion);
    if (x === null) err.push("No existe la resolución «" + r.resolucion + "»"); else r.resolucion_elegida = x;
  }
  const e = aplicarRadicado(r, s);
  if (e && migr) r.resolucion = ""; else if (e) err.push(e);
  return { r, err };
}
function validarCurso(d, s) {
  const c = {
    titulo: txt(d.titulo, 200), area: txt(d.area, 120) || "Otros cursos", nivel: txt(d.nivel, 40), horas: txt(d.horas, 6).replace(/\D/g, ""),
    resumen: txt(d.resumen, 600), descripcion: limpiarHtml(d.descripcion), aprenderas: (Array.isArray(d.aprenderas) ? d.aprenderas : []).map(x => txt(x, 200)).filter(Boolean).slice(0, 20),
    portada: /^(\/campus-virtual\/|https:\/\/)/.test(d.portada || "") ? txt(d.portada, 500) : "/campus-virtual/cursos/portada-generica.jpg",
    codigo_curso: txt(d.codigo_curso, 30), programa: txt(d.programa, 150), vigencia: d.vigencia === "" || d.vigencia == null ? "" : Math.max(0, Math.min(120, parseInt(d.vigencia, 10) || 0)),
    publicado: !!d.publicado, inscripcion: d.inscripcion === "cerrada" ? "cerrada" : "abierta"
  };
  if (!c.titulo) throw new Err("El curso necesita un título");
  c.modulos = (Array.isArray(d.modulos) ? d.modulos : []).slice(0, 40).map(m => ({
    titulo: txt(m.titulo, 200) || "Módulo",
    lecciones: (Array.isArray(m.lecciones) ? m.lecciones : []).slice(0, 80).map(l => {
      const tipo = ["lectura", "video", "evaluacion", "taller"].includes(l.tipo) ? l.tipo : "lectura";
      const x = { id: /^l\d+$/.test(l.id || "") ? l.id : "l" + (s.sigLeccion++), tipo, titulo: txt(l.titulo, 200) || "Lección", minutos: Math.max(0, Math.min(600, parseInt(l.minutos, 10) || 0)), contenido: limpiarHtml(l.contenido) };
      if (tipo === "video") x.video = /^https:\/\//.test(l.video || "") ? txt(l.video, 500) : "";
      if (tipo === "taller") x.archivo = !!l.archivo;
      if (tipo === "evaluacion") {
        x.nota_minima = Math.max(0, Math.min(100, parseInt(l.nota_minima, 10) || 0)) || null;
        x.intentos = Math.max(0, Math.min(50, parseInt(l.intentos, 10) || 0));
        x.final = !!l.final;
        x.preguntas = (Array.isArray(l.preguntas) ? l.preguntas : []).slice(0, 100).map(q => {
          const op = (Array.isArray(q.opciones) ? q.opciones : []).map(o => txt(o, 300)).filter(Boolean).slice(0, 8);
          return { pregunta: txt(q.pregunta, 600), opciones: op, correcta: Math.max(0, Math.min(op.length - 1, parseInt(q.correcta, 10) || 0)), explicacion: txt(q.explicacion, 600) };
        }).filter(q => q.pregunta && q.opciones.length >= 2);
      }
      return x;
    })
  }));
  return c;
}

/* ---------- acciones ---------- */
const publicas = {
  async verificar(s, d) {
    const q = txt(d.codigo, 40).toUpperCase().replace(/[^A-Z0-9-]/g, "");
    if (!q) throw new Err("Escriba un código o documento");
    const ks = s.certificados.filter(k => !["pendiente", "en_curso"].includes(k.estado) && (k.codigo === q || k.numero_documento === q));
    const hoy = hoyBogota();
    return { resultados: ks.slice(0, 20).map(k => ({
      codigo: k.codigo, estado: k.estado, nombre: k.nombre_completo, documento: k.tipo_documento + " ••••" + String(k.numero_documento).slice(-4),
      curso: [k.curso, k.codigo_curso].filter(Boolean).join(" ") + (k.intensidad_horas ? " · " + k.intensidad_horas + " horas" : ""), programa: k.programa,
      activacion: k.fecha_expedicion, vence: k.fecha_vencimiento, vigente: k.estado === "aprobado" && (!k.fecha_vencimiento || k.fecha_vencimiento >= hoy), empresa: k.empresa
    })) };
  },
  async catalogo(s) {
    return { cursos: s.cursos.filter(c => c.publicado).map(resumenCurso), registro_abierto: s.ajustes.registro_abierto };
  },
  async registro(s, d) {
    if (!s.ajustes.registro_abierto) throw new Err("El registro está cerrado");
    if (d.web) throw new Err("Solicitud rechazada");
    const u = { nombre: txt(d.nombre, 150), tipo_doc: txt(d.tipo_doc, 5).toUpperCase(), documento: txt(d.documento, 20).replace(/[.\s,]/g, ""), correo: txt(d.correo, 150).toLowerCase(), telefono: txt(d.telefono, 20), empresa: txt(d.empresa, 150), nit: txt(d.nit, 30), curso_solicitado: txt(d.curso, 20) };
    u.departamento = deptoCodigo(d.departamento); u.municipio = u.departamento ? municipioCodigo(u.departamento, d.municipio) : "";
    if (!u.departamento || !u.municipio) throw new Err("Elija el departamento y el municipio donde trabaja");
    if (u.nombre.length < 5) throw new Err("Escriba nombres y apellidos completos");
    if (!TIPOS_DOC.includes(u.tipo_doc)) throw new Err("Tipo de documento inválido");
    if (!/^[0-9A-Za-z]{5,20}$/.test(u.documento)) throw new Err("Número de documento inválido (solo números o letras, 5 a 20)");
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(u.correo)) throw new Err("Correo inválido");
    if (String(d.clave || "").length < 8) throw new Err("La contraseña debe tener al menos 8 caracteres");
    if (d.clave !== d.clave2) throw new Err("Las contraseñas no coinciden");
    if (!d.acepto) throw new Err("Debe aceptar el tratamiento de datos personales");
    if (s.usuarios.some(x => x.documento === u.documento || x.usuario === u.documento)) throw new Err("Ya existe una cuenta con ese documento. Si no recuerda la contraseña, comuníquese con el Instituto.");
    if (s.usuarios.some(x => x.correo === u.correo)) throw new Err("Ya existe una cuenta con ese correo");
    const nu = { id: id("u"), rol: "estudiante", estado: "pendiente", usuario: u.documento, creado: ahora(), ...u };
    nuevaClave(nu, d.clave); s.usuarios.push(nu);
    return { ok: true, _guardar: true };
  },
  async ingreso(s, d, ctx) {
    const usuario = txt(d.usuario, 150).toLowerCase(), clave = String(d.clave || "");
    const llave = "u:" + usuario, b = s.bloqueos[llave];
    if (b && b.n >= LOGIN_MAX && b.hasta > Date.now()) throw new Err("Demasiados intentos fallidos. Espere " + Math.ceil((b.hasta - Date.now()) / 60000) + " minutos o use «¿Olvidó su contraseña?».", 429);
    const u = usuario && usuario === correoAdmin() ? adminPrincipal(s) : s.usuarios.find(x => x.usuario.toLowerCase() === usuario || (x.correo && x.correo.toLowerCase() === usuario));
    if (!u || !claveOk(u, clave)) {
      const n = (b && !(b.hasta && b.hasta < Date.now()) ? b.n : 0) + 1;
      s.bloqueos[llave] = { n, hasta: n >= LOGIN_MAX ? Date.now() + s.ajustes.login_bloqueo * 60000 : 0 };
      ctx.guardar = true;
      throw new Err("Usuario o contraseña incorrectos. " + (n >= LOGIN_MAX ? `Espere ${s.ajustes.login_bloqueo} minutos para volver a intentar.` : `Le quedan ${LOGIN_MAX - n} intentos.`), 401);
    }
    delete s.bloqueos[llave];
    if (u.estado === "pendiente") throw new Err("Su cuenta está pendiente de aprobación por el Instituto SAR.", 403);
    if (u.estado !== "aprobado") throw new Err("Su cuenta no está habilitada. Comuníquese con el Instituto SAR.", 403);
    // Sesiones vencidas fuera
    for (const [t, x] of Object.entries(s.sesiones)) if (x.exp < Date.now()) delete s.sesiones[t];
    const token = crypto.randomBytes(24).toString("base64url");
    s.sesiones[token] = { uid: u.id, exp: Date.now() + (d.recordar ? 14 : 1) * 86400e3 };
    return { token, usuario: pubUsuario(u), _guardar: true };
  },
  // Pide el enlace: siempre va al correo configurado, nunca al que se escriba, y la respuesta no revela si la cuenta existe.
  async recuperar(s, d, ctx) {
    const q = txt(d.usuario, 150).toLowerCase(), u = adminPrincipal(s);
    if (!q) throw new Err("Escriba su usuario o su correo");
    if (!correoListo()) throw new Err("El envío de correos todavía no está activado. Pida al Instituto SAR que le asigne una contraseña nueva.", 503);
    const res = { ok: true, msg: "Si los datos corresponden al administrador, en unos minutos llegará un enlace a su correo. Revise también la carpeta de spam. Si es estudiante, pida la contraseña nueva al Instituto SAR." };
    if (!u || ![u.usuario.toLowerCase(), correoAdmin()].includes(q)) return res;
    const rec = s.recuperar || (s.recuperar = {});
    if (rec.enviado > Date.now() - 2 * 60000) return res; // un correo cada 2 minutos
    const token = crypto.randomBytes(32).toString("base64url");
    rec.enlaces = [...(rec.enlaces || []).filter(x => x.exp > Date.now()), { h: sha(token), exp: Date.now() + RECUPERAR_MIN * 60000 }];
    rec.enviado = Date.now();
    ctx.despues = () => enviarEnlace(ctx.base + "/campus-virtual/#/recuperar/" + token, RECUPERAR_MIN);
    return { ...res, _guardar: true };
  },
  async recuperar_cambiar(s, d) {
    const h = enlaceValido(s, d.token || ""), u = adminPrincipal(s), nueva = String(d.nueva || "");
    if (!h || !u) throw new Err("El enlace ya se usó o venció. Pida uno nuevo.", 400);
    if (nueva.length < 8) throw new Err("La contraseña debe tener al menos 8 caracteres");
    if (esClaveInicial(nueva)) throw new Err("Esa es la contraseña inicial. Elija una distinta.");
    nuevaClave(u, nueva);
    s.recuperar = { usados: [...((s.recuperar || {}).usados || []), h].slice(-50), enlaces: [] };
    for (const [t, x] of Object.entries(s.sesiones)) if (x.uid === u.id) delete s.sesiones[t];
    for (const k of [u.usuario, u.correo, correoAdmin()]) if (k) delete s.bloqueos["u:" + k.toLowerCase()];
    return { ok: true, usuario: u.usuario, _guardar: true };
  }
};

const estudiante = {
  async yo(s, d, ctx) {
    const { u } = ctx;
    const mats = s.matriculas.filter(m => m.uid === u.id && m.estado !== "suspendida");
    const cursos = u.rol === "admin" ? s.cursos : s.cursos.filter(c => mats.some(m => m.curso === c.id));
    const prog = {};
    for (const [k, v] of Object.entries(s.progreso)) if (k.startsWith(u.id + ":")) prog[k.slice(u.id.length + 1)] = { ...v, archivo: v.archivo ? { nombre: v.archivo.nombre } : null };
    const certs = s.certificados.filter(k => k.uid === u.id || (u.documento && k.numero_documento === u.documento))
      .map(k => ({ id: k.id, estado: k.estado, codigo: k.estado === "aprobado" ? k.codigo : "", curso: k.curso, codigo_curso: k.codigo_curso, fecha_expedicion: k.fecha_expedicion, fecha_vencimiento: k.fecha_vencimiento, datos: k.estado === "aprobado" ? certPublico(k) : null }));
    return { usuario: { ...pubUsuario(u), clave_inicial: claveInicial(u) }, vista_previa: !!ctx.vistaPrevia, matriculas: mats, cursos: cursos.map(c => u.rol === "admin" ? c : cursoEstudiante(c)), progreso: prog, certificados: certs, ajustes: { nota_minima: s.ajustes.nota_minima, max_archivo_mb: s.ajustes.max_archivo_mb } };
  },
  async salir(s, d, { token }) { delete s.sesiones[token]; return { ok: true, _guardar: true }; },
  async perfil(s, d, { u, token }) {
    if (d.correo) { const c = txt(d.correo, 150).toLowerCase(); if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(c)) throw new Err("Correo inválido"); if (s.usuarios.some(x => x.correo === c && x.id !== u.id)) throw new Err("Ese correo ya está en uso"); u.correo = c; }
    if (d.telefono != null) u.telefono = txt(d.telefono, 20);
    if (d.nueva) {
      if (!claveOk(u, d.actual || "")) throw new Err("La contraseña actual no es correcta");
      if (String(d.nueva).length < 8) throw new Err("La nueva contraseña debe tener al menos 8 caracteres");
      if (d.nueva === d.actual) throw new Err("La nueva contraseña debe ser distinta de la actual");
      for (const [t, x] of Object.entries(s.sesiones)) if (x.uid === u.id && t !== token) delete s.sesiones[t]; // cierra las demás sesiones
      nuevaClave(u, d.nueva);
    }
    return { ok: true, _guardar: true };
  },
  async leccion(s, d, ctx) {
    const { c, l, m } = buscarLeccion(s, d, ctx.u);
    if (!m) return { ok: true }; // administrador: solo revisa
    if (["lectura", "video"].includes(l.tipo)) {
      const k = ctx.u.id + ":" + l.id;
      if (!s.progreso[k]) { s.progreso[k] = { estado: "visto", actualizado: ahora() }; recalcular(s, m); return { ok: true, _guardar: true }; }
    }
    return { ok: true, curso: c.id };
  },
  async evaluar(s, d, ctx) {
    const { l, m } = buscarLeccion(s, d, ctx.u);
    if (l.tipo !== "evaluacion") throw new Err("No es una evaluación");
    const preg = l.preguntas || []; if (!preg.length) throw new Err("La evaluación no tiene preguntas");
    const r = Array.isArray(d.respuestas) ? d.respuestas : [];
    if (r.length !== preg.length || r.some(x => x === null || x === undefined || x === "")) throw new Err("Responda todas las preguntas");
    let buenas = 0; const repaso = [];
    preg.forEach((q, i) => { if (+r[i] === q.correcta) buenas++; else repaso.push({ p: q.pregunta, e: q.explicacion }); });
    const nota = Math.round(100 * buenas / preg.length), min = l.nota_minima || s.ajustes.nota_minima;
    const res = { nota, buenas, total: preg.length, repaso, aprobado: nota >= min, minima: min };
    if (!m) return { resultado: res, prueba: true };
    const k = ctx.u.id + ":" + l.id, p = s.progreso[k] || { intentos: 0 };
    if (p.estado === "aprobado" && m.estado === "completada") throw new Err("Ya aprobó esta evaluación");
    if (l.intentos && p.intentos >= l.intentos && p.estado !== "aprobado") throw new Err("Usó todos los intentos permitidos. Comuníquese con su instructor.");
    p.intentos = (p.intentos || 0) + 1; p.nota = p.estado === "aprobado" ? Math.max(p.nota || 0, nota) : nota;
    p.estado = p.estado === "aprobado" || res.aprobado ? "aprobado" : "reprobado"; p.respuesta = res; p.actualizado = ahora();
    s.progreso[k] = p; recalcular(s, m);
    return { resultado: res, _guardar: true };
  },
  async taller(s, d, ctx, store) {
    const { l, m } = buscarLeccion(s, d, ctx.u);
    if (l.tipo !== "taller") throw new Err("No es un taller");
    if (!m) throw new Err("Como administrador puede ver el taller, pero no entregarlo");
    const k = ctx.u.id + ":" + l.id, p = s.progreso[k] || {};
    if (p.estado === "aprobado") throw new Err("El taller ya fue aprobado");
    const resp = String(d.respuesta || "").slice(0, 20000).trim();
    if (!resp && !d.archivo && !p.archivo) throw new Err("Escriba su respuesta o adjunte un archivo");
    if (d.archivo) {
      const a = d.archivo, okExt = /\.(pdf|docx?|xlsx?|jpe?g|png)$/i.test(a.nombre || "");
      if (!okExt) throw new Err("Tipo de archivo no permitido (PDF, Word, Excel, JPG o PNG)");
      const bytes = Math.floor(String(a.datos || "").length * 3 / 4);
      if (bytes > s.ajustes.max_archivo_mb * 1048576) throw new Err("El archivo supera " + s.ajustes.max_archivo_mb + " MB");
      const key = "archivos/" + id("f");
      await store.set(key, { nombre: txt(a.nombre, 120), tipo: txt(a.tipo, 100), datos: String(a.datos) });
      p.archivo = { nombre: txt(a.nombre, 120), key };
    }
    Object.assign(p, { estado: "enviado", respuesta: resp, comentario: "", actualizado: ahora() });
    s.progreso[k] = p; recalcular(s, m);
    return { ok: true, _guardar: true };
  }
};
function buscarLeccion(s, d, u) {
  const c = s.cursos.find(x => x.id === d.curso); if (!c) throw new Err("Curso no encontrado", 404);
  const l = lecciones(c).find(x => x.id === d.leccion); if (!l) throw new Err("Lección no encontrada", 404);
  const m = s.matriculas.find(x => x.uid === u.id && x.curso === c.id && x.estado !== "suspendida");
  if (!m && u.rol !== "admin") throw new Err("No está inscrito en este curso", 403);
  return { c, l, m };
}

const admin = {
  async admin_estado(s) {
    return {
      usuarios: s.usuarios.map(pubUsuario), cursos: s.cursos, matriculas: s.matriculas, empresas: s.empresas,
      certificados: s.certificados, ajustes: s.ajustes, creado: s.creado, radicados: datosRadicados(s),
      talleres: Object.entries(s.progreso).filter(([, p]) => p.estado && ["enviado", "aprobado", "reprobado"].includes(p.estado) && (p.archivo !== undefined || p.respuesta !== undefined) && typeof p.respuesta === "string")
        .map(([k, p]) => { const [uid, lid] = k.split(":"); return { uid, lid, ...p }; })
    };
  },
  async usuario_guardar(s, d) {
    let u = d.id ? s.usuarios.find(x => x.id === d.id) : null;
    if (d.id && !u) throw new Err("Usuario no encontrado", 404);
    const nuevo = !u;
    if (nuevo) u = { id: id("u"), rol: "estudiante", creado: ahora(), curso_solicitado: "" };
    for (const k of ["nombre", "correo", "telefono", "empresa", "nit"]) if (d[k] !== undefined) u[k] = txt(d[k], 150);
    if (d.correo !== undefined) u.correo = u.correo.toLowerCase();
    if (d.tipo_doc) u.tipo_doc = TIPOS_DOC.includes(d.tipo_doc) ? d.tipo_doc : "CC";
    if (d.documento !== undefined && u.rol !== "admin") { u.documento = txt(d.documento, 20).replace(/[.\s,]/g, ""); u.usuario = u.documento; }
    if (d.estado && ["pendiente", "aprobado", "rechazado", "suspendido"].includes(d.estado)) u.estado = d.estado;
    if (nuevo) u.estado = u.estado || "aprobado";
    if (u.rol !== "admin" && !/^[0-9A-Za-z]{5,20}$/.test(u.documento || "")) throw new Err("Documento inválido");
    if (!u.nombre) throw new Err("Falta el nombre");
    if (s.usuarios.some(x => x.id !== u.id && x.usuario === u.usuario)) throw new Err("Ya existe un usuario con ese documento");
    if (d.clave) { if (String(d.clave).length < 8) throw new Err("La contraseña debe tener al menos 8 caracteres"); nuevaClave(u, d.clave); }
    else if (nuevo) throw new Err("Asigne una contraseña inicial");
    if (nuevo) s.usuarios.push(u);
    // Al aprobar, matricula en el curso solicitado si no lo está.
    if (u.estado === "aprobado" && u.curso_solicitado && s.cursos.some(c => c.id === u.curso_solicitado) && !s.matriculas.some(m => m.uid === u.id && m.curso === u.curso_solicitado)) {
      const emp = (s.empresas.find(e => e.nit && e.nit === u.nit) || {}).id || "";
      s.matriculas.push({ id: id("m"), uid: u.id, curso: u.curso_solicitado, estado: "activa", progreso: 0, nota: null, inicio: ahora(), completada: null, empresa: emp });
      certDeInscripcion(s, u.id, u.curso_solicitado, emp);
    }
    // Los certificados en curso o pendientes toman los datos nuevos del estudiante.
    if (!nuevo && u.rol !== "admin") sincronizarCertsUsuario(s, u.id, d.nit !== undefined || d.empresa !== undefined);
    if (u.estado !== "aprobado") for (const [t, x] of Object.entries(s.sesiones)) if (x.uid === u.id) delete s.sesiones[t];
    return { id: u.id, _guardar: true };
  },
  async usuario_borrar(s, d, ctx) {
    if (d.id === ctx.u.id) throw new Err("No puede borrar su propia cuenta");
    s.usuarios = s.usuarios.filter(x => x.id !== d.id); s.matriculas = s.matriculas.filter(m => m.uid !== d.id);
    for (const k of Object.keys(s.progreso)) if (k.startsWith(d.id + ":")) delete s.progreso[k];
    for (const [t, x] of Object.entries(s.sesiones)) if (x.uid === d.id) delete s.sesiones[t];
    return { ok: true, _guardar: true };
  },
  async matricular(s, d) {
    const ids = Array.isArray(d.uids) ? d.uids : [d.uid];
    const c = s.cursos.find(x => x.id === d.curso); if (!c) throw new Err("Curso no encontrado");
    let n = 0;
    for (const uid of ids) {
      if (!s.usuarios.some(u => u.id === uid)) continue;
      const m = s.matriculas.find(x => x.uid === uid && x.curso === c.id);
      if (m) { if (m.estado === "suspendida") m.estado = "activa"; if (d.empresa) m.empresa = d.empresa; certDeInscripcion(s, uid, c.id, m.empresa); continue; }
      s.matriculas.push({ id: id("m"), uid, curso: c.id, estado: "activa", progreso: 0, nota: null, inicio: ahora(), completada: null, empresa: d.empresa || "" }); n++;
      // El certificado se crea con los datos de la inscripción, sin escribirlos a mano.
      certDeInscripcion(s, uid, c.id, d.empresa || "");
    }
    return { nuevas: n, _guardar: true };
  },
  async matricula_estado(s, d) {
    const m = s.matriculas.find(x => x.id === d.id); if (!m) throw new Err("Matrícula no encontrada");
    if (d.estado === "borrar") { s.matriculas = s.matriculas.filter(x => x !== m); }
    else if (d.estado === "reiniciar") {
      const c = s.cursos.find(x => x.id === m.curso);
      for (const l of c ? lecciones(c) : []) delete s.progreso[m.uid + ":" + l.id];
      Object.assign(m, { estado: "activa", progreso: 0, nota: null, completada: null });
    } else if (["activa", "suspendida"].includes(d.estado)) m.estado = d.estado;
    return { ok: true, _guardar: true };
  },
  async empresa_guardar(s, d) {
    let e = d.id ? s.empresas.find(x => x.id === d.id) : null;
    if (!e) { e = { id: id("e") }; s.empresas.push(e); }
    for (const k of ["nombre", "nit", "arl", "sector"]) e[k] = txt(d[k], 150);
    if (!e.nombre) { s.empresas = s.empresas.filter(x => x !== e); throw new Err("Falta el nombre de la empresa"); }
    // NIT, ARL y sector nuevos en los certificados aún no aprobados de sus trabajadores.
    const uids = new Set([...s.matriculas.filter(m => m.empresa === e.id).map(m => m.uid), ...s.usuarios.filter(u => e.nit && u.nit === e.nit).map(u => u.id)]);
    for (const uid of uids) sincronizarCertsUsuario(s, uid, false);
    return { id: e.id, _guardar: true };
  },
  async empresa_borrar(s, d) { s.empresas = s.empresas.filter(x => x.id !== d.id); return { ok: true, _guardar: true }; },
  async curso_guardar(s, d) {
    const c = validarCurso(d.curso || {}, s);
    let x = d.curso && d.curso.id ? s.cursos.find(y => y.id === d.curso.id) : null;
    if (x) Object.assign(x, c); else { x = { id: "c" + (s.sigCurso++), slug: "", ...c }; s.cursos.push(x); }
    for (const m of s.matriculas.filter(m => m.curso === x.id)) recalcular(s, m);
    return { curso: x, _guardar: true };
  },
  async curso_borrar(s, d) {
    if (s.matriculas.some(m => m.curso === d.id)) throw new Err("El curso tiene estudiantes inscritos. Quite las matrículas o despublíquelo.");
    s.cursos = s.cursos.filter(c => c.id !== d.id); return { ok: true, _guardar: true };
  },
  async taller_revisar(s, d) {
    const k = d.uid + ":" + d.lid, p = s.progreso[k]; if (!p) throw new Err("Entrega no encontrada");
    p.estado = d.estado === "aprobado" ? "aprobado" : "reprobado"; p.comentario = txt(d.comentario, 2000); p.actualizado = ahora();
    const c = s.cursos.find(c => lecciones(c).some(l => l.id === d.lid));
    const m = c && s.matriculas.find(m => m.uid === d.uid && m.curso === c.id); if (m) recalcular(s, m);
    return { ok: true, _guardar: true };
  },
  async archivo(s, d, ctx, store) {
    const p = s.progreso[d.uid + ":" + d.lid]; if (!p || !p.archivo) throw new Err("Sin archivo", 404);
    const a = await store.get(p.archivo.key); if (!a) throw new Err("Archivo no disponible", 404);
    return a;
  },
  async cert_guardar(s, d) {
    const x = d.id ? s.certificados.find(k => k.id === d.id) : null;
    if (d.id && !x) throw new Err("Certificado no encontrado", 404);
    if (d.estado === "resincronizar") {
      // Descarta lo editado a mano y vuelve a tomar los datos de la inscripción.
      if (!x || !x.uid || !x.curso_id || !["en_curso", "pendiente"].includes(x.estado)) throw new Err("Solo se pueden volver a tomar los datos de un certificado del campus que aún no está aprobado.");
      x.editados = [];
      const m = s.matriculas.find(y => y.uid === x.uid && y.curso === x.curso_id);
      certDeInscripcion(s, x.uid, x.curso_id, m ? m.empresa : "");
      return { ok: true, codigo: x.codigo, _guardar: true };
    }
    const { r, err } = validarCert(d.datos || {}, s, x && x.id);
    if (err.length) throw new Err(err.join(". "));
    if (!r.codigo) r.codigo = x ? x.codigo : nuevoCodigo(s);
    const estado = ["en_curso", "pendiente", "aprobado", "anulado"].includes(d.estado) ? d.estado : x ? x.estado : "aprobado";
    // Campos cambiados a mano: la sincronización con la inscripción ya no los sobrescribe.
    if (x) x.editados = [...new Set([...(x.editados || []), ...EDITABLES_CERT.filter(c => r[c] !== undefined && String(r[c] ?? "") !== String(x[c] ?? ""))])];
    if (x) Object.assign(x, r, { estado, actualizado: ahora() });
    else s.certificados.push({ id: id("k"), uid: (s.usuarios.find(u => u.documento === r.numero_documento) || {}).id || "", curso_id: "", nota: null, creado: ahora(), ...r, origen: r.origen || "manual", estado });
    return { ok: true, codigo: r.codigo, _guardar: true };
  },
  async res_guardar(s, d) {
    const lista = s.resoluciones;
    const ant = d.id ? lista.find(r => r.id === d.id) : null;
    if (d.id && !ant) throw new Err("La resolución no existe.", 404);
    const r = normalRes({ ...(ant || {}), ...d, id: ant ? ant.id : "r" + crypto.randomBytes(4).toString("hex") });
    const e = errorRes(r); if (e) throw new Err(e);
    delete r.impreso;
    if (ant) Object.assign(ant, r); else lista.push(r);
    return { ok: true, resolucion: normalRes(r), radicados: datosRadicados(s), _guardar: true };
  },
  async res_borrar(s, d) {
    if (!s.resoluciones.some(r => r.id === d.id)) throw new Err("La resolución no existe.", 404);
    s.resoluciones = s.resoluciones.filter(r => r.id !== d.id);
    return { ok: true, radicados: datosRadicados(s), _guardar: true };
  },
  async cert_borrar(s, d) { s.certificados = s.certificados.filter(k => k.id !== d.id); return { ok: true, _guardar: true }; },
  async certs_lote(s, d) {
    const filas = Array.isArray(d.filas) ? d.filas.slice(0, 2000) : [];
    const t = { nuevos: 0, existentes: 0, actualizados: 0, errores: [] };
    for (const f of filas) {
      const ya = f.codigo ? s.certificados.find(k => k.codigo === String(f.codigo).toUpperCase()) : null;
      if (ya && !d.actualizar) { t.existentes++; continue; }
      // Al actualizar, una casilla vacía del Excel no borra lo que ya estaba guardado.
      const lleno = Object.fromEntries(Object.entries(f).filter(([, v]) => String(v ?? "").trim() !== ""));
      const { r, err } = validarCert(ya ? { ...ya, resolucion: String(ya.resolucion || "").startsWith("m:") ? ya.resolucion.slice(2) : "", ...lleno, origen: ya.origen } : f, s, ya && ya.id);
      if (err.length) { t.errores.push((f.codigo || f.numero_documento || "?") + ": " + err[0]); continue; }
      if (!r.codigo) r.codigo = nuevoCodigo(s);
      if (ya) { Object.assign(ya, r, { estado: d.aprobar ? "aprobado" : ya.estado, actualizado: ahora() }); t.actualizados++; }
      else { s.certificados.push({ id: id("k"), uid: (s.usuarios.find(u => u.documento === r.numero_documento) || {}).id || "", curso_id: "", nota: null, creado: ahora(), ...r, origen: r.origen || "excel", estado: d.aprobar ? "aprobado" : "pendiente" }); t.nuevos++; }
    }
    return { ...t, _guardar: true };
  },
  /* Copias de seguridad (las crea cada noche respaldo-diario y, antes del primer cambio del día, almacen.mjs). */
  async respaldos(s, d, ctx, store) { return { copias: (await store.list(PREFIJO)).map(k => k.slice(PREFIJO.length)).sort().reverse() }; },
  async respaldo_crear(s, d, ctx, store) { const c = hoyBogota() + "-" + horaBogota(); await store.set(PREFIJO + c, s); return { copia: c }; },
  async respaldo(s, d, ctx, store) {
    if (!/^\d{4}-\d{2}-\d{2}(-inicio|-\d{4})?$/.test(d.copia || "")) throw new Err("Copia no válida");
    const x = await store.get(PREFIJO + d.copia); if (!x) throw new Err("La copia no existe", 404);
    return { copia: d.copia, certificados: x.certificados, usuarios: x.usuarios.map(pubUsuario), empresas: x.empresas, matriculas: x.matriculas, cursos: x.cursos.map(c => ({ id: c.id, titulo: c.titulo })), resoluciones: x.resoluciones || [] };
  },
  async ajustes_guardar(s, d) {
    const a = s.ajustes;
    for (const k of ["inst", "pref", "mintrabajo", "ciudad", "programa"]) if (d[k] !== undefined) a[k] = txt(d[k], 120);
    a.pref = (a.pref || "SAR").toUpperCase().replace(/[^A-Z0-9]/g, "") || "SAR";
    for (const k of ["vigencia", "nota_minima", "max_archivo_mb"]) if (d[k] !== undefined) a[k] = Math.max(0, Math.min(k === "max_archivo_mb" ? 4 : 120, parseInt(d[k], 10) || 0));
    if (d.registro_abierto !== undefined) a.registro_abierto = !!d.registro_abierto;
    return { ok: true, _guardar: true };
  },
  async restablecer(s, d, ctx) { if (!ctx.vistaPrevia) throw new Err("Aquí hay certificados reales: los datos no se pueden restablecer", 403); ctx.reemplazo = estadoInicial(); return { ok: true }; }
};

/* ---------- punto de entrada ---------- */
export async function manejar(pedido, store, opciones = {}) {
  for (let i = 0; ; i++) {
    try { return await atender(pedido, store, opciones); }
    catch (e) {
      if (e.conflicto && i < 5) continue; // otra persona guardó al mismo tiempo: se repite con los datos nuevos
      console.error(e);
      return { status: 503, body: { error: "No se pudo guardar. Intente de nuevo." } };
    }
  }
}
async function atender({ accion, datos = {}, token = "" }, store, { vistaPrevia = false, base = "" }) {
  let s = await store.get("estado");
  if (!s || s.v !== VERSION) { s = estadoInicial(); await store.set("estado", s); }
  if (!Array.isArray(s.resoluciones)) s.resoluciones = structuredClone(RESOLUCIONES); // datos guardados antes de las resoluciones editables
  // Matrículas activas sin certificado (de antes del certificado automático): se crea con los datos de la inscripción.
  if (!s.certAuto) {
    for (const m of s.matriculas.filter(m => m.estado === "activa")) if (!s.certificados.some(k => k.uid === m.uid && k.curso_id === m.curso)) certDeInscripcion(s, m.uid, m.curso, m.empresa);
    s.certAuto = 1; await store.set("estado", s);
  }
  const ctx = { token, vistaPrevia, base, guardar: false, reemplazo: null };
  try {
    let fn = publicas[accion], res;
    if (!fn) {
      const ses = s.sesiones[token];
      const u = ses && ses.exp > Date.now() && s.usuarios.find(x => x.id === ses.uid && x.estado === "aprobado");
      if (!u) throw new Err("Su sesión terminó. Ingrese de nuevo.", 401);
      ctx.u = u;
      if (admin[accion] && claveInicial(u)) throw new Err("Antes de usar el panel, cambie la contraseña inicial en «Mi cuenta».", 403);
      fn = estudiante[accion] || (u.rol === "admin" ? admin[accion] : null);
      if (!fn) throw new Err(admin[accion] ? "Solo para administradores" : "Acción desconocida", admin[accion] ? 403 : 404);
    }
    res = await fn(s, datos, ctx, store);
    if (ctx.reemplazo) await store.set("estado", ctx.reemplazo);
    else if (res && res._guardar) await store.set("estado", s);
    // El detalle del fallo va al registro, no a la respuesta: puede traer el correo del administrador.
    if (ctx.despues) await ctx.despues().catch(e => { console.error(e); throw new Err("No se pudo enviar el correo. Intente de nuevo en unos minutos.", 502); }); // después de guardar: si la escritura se repite, no se envía dos veces
    if (res) delete res._guardar;
    return { status: 200, body: res };
  } catch (e) {
    if (e.conflicto) throw e;
    if (ctx.guardar) await store.set("estado", s);
    if (e instanceof Err) return { status: e.status, body: { error: e.message } };
    console.error(e);
    return { status: 500, body: { error: "Error interno: " + e.message } };
  }
}
