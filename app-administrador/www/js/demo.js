// Huella SHA-256: la clave de la demostración no queda escrita en el código.
async function huella(t) { const b = await crypto.subtle.digest("SHA-256", new TextEncoder().encode(t)); return Array.from(new Uint8Array(b), x => x.toString(16).padStart(2, "0")).join(""); }
/* SAR Administrador — modo demostración (dirección «demo»).
   Imita la API de la plataforma con datos de ejemplo guardados solo en este teléfono o navegador,
   para conocer la app antes de tener el hosting. */
(function (root) {
  "use strict";
  const CLAVE = "sar_demo_db";
  const L = () => root.SARLugar;
  const hoy = () => { const d = new Date(); return d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0") + "-" + String(d.getDate()).padStart(2, "0"); };
  const masMeses = (ymd, n) => { const [y, m, d] = ymd.split("-").map(Number); const x = new Date(y, m - 1 + n, d); if (x.getDate() !== d) x.setDate(0); return x.getFullYear() + "-" + String(x.getMonth() + 1).padStart(2, "0") + "-" + String(x.getDate()).padStart(2, "0"); };
  const impreso = r => { const g = r.trim().split(/\s+/); const u = g.pop(); return "-" + g.join("") + "-" + u; };

  const RADICADOS = {
    tipos: { alturas: "Trabajo en alturas", mineria_subterranea: "Minería subterránea", mineria_cielo_abierto: "Minería a cielo abierto", otro: "Otro curso (sin radicado especial)" },
    resoluciones: [
      { id: "alturas_yopal", nombre: "Trabajo en alturas · sede Yopal (Casanare)", tipo: "alturas", radicado: "08SE 2025 220000 0000 11365", sede: "Yopal Casanare", programa: "TRABAJO EN ALTURAS", deptos: [] },
      { id: "subterranea_ubate", nombre: "Minería subterránea · sede Ubaté (solo Cundinamarca)", tipo: "mineria_subterranea", radicado: "08SE 2024 220000 00000 2343", sede: "Ubaté Cundinamarca", programa: "MINERÍA SUBTERRÁNEA", deptos: ["25"] },
      { id: "subterranea_socota", nombre: "Minería subterránea · sede Socotá (todo Boyacá)", tipo: "mineria_subterranea", radicado: "08SE 2024 220000 00000 8846", sede: "Socotá Boyacá", programa: "MINERÍA SUBTERRÁNEA", deptos: ["15"] },
      { id: "cielo_abierto_paipa", nombre: "Minería a cielo abierto · sede Paipa (solo Boyacá)", tipo: "mineria_cielo_abierto", radicado: "08SE 2025 220000 0000 11351", sede: "Paipa Boyacá", programa: "MINERÍA A CIELO ABIERTO", deptos: ["15"] }
    ].map(r => Object.assign(r, { cursos: [], areas: [], activa: true, impreso: impreso(r.radicado) })),
    defecto: { mintrabajo: "-08SE20252200000000-11365", ciudad: "Yopal Casanare" }
  };
  const CURSOS = [
    { id: 1, titulo: "Reentrenamiento trabajo en alturas", nombre_cert: "REENTRENAMIENTO ALTURAS", codigo: "4272", horas: "8", programa: "TRABAJO EN ALTURAS", vigencia: 12, tipo_formacion: "alturas", area: "Trabajo en alturas" },
    { id: 2, titulo: "Trabajador autorizado en alturas", nombre_cert: "TRABAJADOR AUTORIZADO", codigo: "4270", horas: "40", programa: "TRABAJO EN ALTURAS", vigencia: 12, tipo_formacion: "alturas", area: "Trabajo en alturas" },
    { id: 3, titulo: "Seguridad en minería subterránea", nombre_cert: "SEGURIDAD EN MINERÍA SUBTERRÁNEA", codigo: "", horas: "40", programa: "MINERÍA SUBTERRÁNEA", vigencia: 12, tipo_formacion: "mineria_subterranea", area: "Minería" },
    { id: 4, titulo: "Operación minera a cielo abierto", nombre_cert: "OPERACIÓN MINERA A CIELO ABIERTO", codigo: "", horas: "40", programa: "MINERÍA A CIELO ABIERTO", vigencia: 12, tipo_formacion: "mineria_cielo_abierto", area: "Minería" },
    { id: 5, titulo: "Manejo defensivo", nombre_cert: "MANEJO DEFENSIVO", codigo: "", horas: "8", programa: "SEGURIDAD VIAL", vigencia: 12, tipo_formacion: "otro", area: "Seguridad vial" }
  ];
  function semilla() {
    const h = hoy();
    const db = {
      sec: 10003, idc: 3, idu: 4, ide: 2,
      empresas: [
        { id: 1, nombre: "CARBONES DE BOYACÁ SAS", nit: "900123456-1", arl: "POSITIVA", sector: "MINERO Y ENERGETICO", departamento: "15", municipio: "15755" },
        { id: 2, nombre: "CONSTRUCTORA CASANARE SAS", nit: "901555777-2", arl: "SURA", sector: "CONSTRUCCION", departamento: "85", municipio: "85001" }
      ],
      certificados: [
        cert(1, "SAR10000", "aprobado", { nombre_completo: "ANA MARÍA PRUEBA GÓMEZ", numero_documento: "1001001001", curso: "REENTRENAMIENTO ALTURAS", codigo_curso: "4272", intensidad_horas: "8", programa: "TRABAJO EN ALTURAS", tipo_formacion: "alturas", departamento: "85", municipio: "85001", empresa: "CONSTRUCTORA CASANARE SAS", nit_empresa: "901555777-2", arl: "SURA", sector: "CONSTRUCCION" }, h),
        cert(2, "SAR10001", "pendiente", { nombre_completo: "JOSÉ LUIS MINERO PÉREZ", numero_documento: "1052000111", curso: "SEGURIDAD EN MINERÍA SUBTERRÁNEA", intensidad_horas: "40", programa: "MINERÍA SUBTERRÁNEA", tipo_formacion: "mineria_subterranea", departamento: "15", municipio: "15755", empresa: "CARBONES DE BOYACÁ SAS", nit_empresa: "900123456-1", arl: "POSITIVA", sector: "MINERO Y ENERGETICO" }, h),
        cert(3, "SAR10002", "pendiente", { nombre_completo: "MARTHA CECILIA ROJAS", numero_documento: "1076333222", curso: "SEGURIDAD EN MINERÍA SUBTERRÁNEA", intensidad_horas: "40", programa: "MINERÍA SUBTERRÁNEA", tipo_formacion: "mineria_subterranea", departamento: "25", municipio: "25843" }, h)
      ],
      estudiantes: [
        est(1, "CARLOS ANDRÉS SOCHA", "1052444555", "pendiente", "15", "15516", 4, "Carbones de Boyacá"),
        est(2, "LUZ MARINA CUERVO", "1069777888", "pendiente", "25", "25843", 3, ""),
        est(3, "JEFFER ANDREY MANCILLA", "1118551543", "aprobado", "85", "85001", 1, "Constructora Casanare"),
        est(4, "PEDRO PABLO TUNJA", "7170111", "aprobado", "15", "15001", 2, "")
      ]
    };
    return db;
  }
  function cert(id, codigo, estado, x, fecha) {
    const r = Object.assign({ id, codigo, estado, tipo_documento: "CC", fecha_expedicion: fecha, fecha_vencimiento: masMeses(fecha, 12), codigo_curso: "", empresa: "", nit_empresa: "", arl: "", sector: "", correo: "", origen: "demo", creado: fecha + " 08:00:00" }, x);
    aplicar(r); return r;
  }
  function est(id, nombre, doc, estado, dep, mun, curso, empresa) {
    return { id, nombre, tipo_doc: "CC", documento: doc, correo: "", telefono: "", estado, empresa_id: 0, empresa, nit: "", departamento: dep, municipio: mun, curso_solicitado: curso, matriculas: estado === "aprobado" ? [{ curso_id: curso, progreso: 60, nota: null }] : [], registro: hoy() + " 09:30:00" };
  }
  // Resoluciones de la demostración (editables): se guardan con los demás datos de ejemplo.
  let RES_DB = null;
  const radicados = () => Object.assign({}, RADICADOS, {
    resoluciones: (RES_DB || RADICADOS.resoluciones).map(r => Object.assign({ cursos: [], areas: [], activa: true }, r, { impreso: L().impreso(r.radicado) })),
    cursos: CURSOS.map(c => ({ id: c.id, titulo: c.titulo, nombre_cert: c.nombre_cert, area: c.area })),
    areas: [...new Set(CURSOS.map(c => c.area))]
  });
  function aplicar(r) {
    r.departamento = L().deptoCodigo(r.departamento); r.municipio = r.departamento ? L().municipioCodigo(r.departamento, r.municipio) : "";
    if (!RADICADOS.tipos[r.tipo_formacion]) r.tipo_formacion = L().tipoPorTexto((r.programa || "") + " " + (r.curso || ""));
    const eleg = r.resolucion_elegida !== undefined ? String(r.resolucion_elegida || "") : (String(r.resolucion || "").startsWith("m:") ? r.resolucion.slice(2) : "");
    delete r.resolucion_elegida;
    const { res, error, por } = L().resolucionPara(radicados(), r.tipo_formacion, r.departamento, { curso: r.curso, resolucion: eleg });
    if (error) return error;
    if (res) { r.resolucion = (por === "manual" ? "m:" : "") + res.id; r.mintrabajo = res.impreso; r.ciudad = res.sede; }
    else { r.resolucion = ""; r.mintrabajo = r.mintrabajo || RADICADOS.defecto.mintrabajo; r.ciudad = r.ciudad || RADICADOS.defecto.ciudad; }
    return null;
  }
  const leer = () => {
    let d = null; try { d = JSON.parse(localStorage.getItem(CLAVE)); } catch (e) { /* nuevo */ }
    if (!d || !d.certificados) { d = semilla(); guardar(d); }
    if (!Array.isArray(d.resoluciones)) d.resoluciones = RADICADOS.resoluciones.map(r => Object.assign({}, r));
    RES_DB = d.resoluciones; return d;
  };
  const guardar = d => localStorage.setItem(CLAVE, JSON.stringify(d));
  const err = (msg, status) => { const e = new root.SARApi.ErrorApi(msg, status || 422); throw e; };
  const pausa = () => new Promise(ok => setTimeout(ok, 220));
  const conNombres = c => Object.assign({}, c, { departamento_nombre: L().nombreDepto(c.departamento), municipio_nombre: L().nombreMunicipio(c.municipio), verificar: "https://demo.institutosar/certificados/?codigo=" + c.codigo });
  const estFila = (db, u) => Object.assign({}, u, {
    lugar: [L().nombreMunicipio(u.municipio), L().nombreDepto(u.departamento)].filter(Boolean).join(", "),
    curso_solicitado_nombre: (CURSOS.find(c => c.id === u.curso_solicitado) || {}).titulo || "",
    matriculas: u.matriculas.map(m => Object.assign({ curso: (CURSOS.find(c => c.id === m.curso_id) || {}).titulo || "" }, m)),
    empresa: u.empresa_id ? (db.empresas.find(e => e.id === u.empresa_id) || {}).nombre : u.empresa
  });
  const buscarEn = (txt, q) => !q || txt.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").includes(q.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, ""));
  const CAMPOS = ["codigo", "resolucion_elegida", "tipo_formacion", "departamento", "municipio", "mintrabajo", "ciudad", "tipo_documento", "numero_documento", "nombre_completo", "programa", "curso", "codigo_curso", "intensidad_horas", "fecha_expedicion", "fecha_vencimiento", "empresa", "nit_empresa", "arl", "sector", "correo"];

  const Demo = {
    estado: () => ({ ok: true, plataforma: "SAR Plataforma", version: "demo", sitio: "Instituto SAR (demostración)", institucion: "Ingeniería & Servicios SAR", api_activa: true, https: true }),
    reiniciar() { localStorage.removeItem(CLAVE); },
    async llamar(metodo, ruta, c, p) {
      await pausa();
      const db = leer(); p = p || {}; c = c || {};
      let m;
      if (ruta === "/estado") return Demo.estado();
      if (ruta === "/ingresar") {
        if (await huella(String(c.usuario || "").trim().toLowerCase() + ":" + String(c.clave || "")) === "c1d8b90e2c02cd84434a1cdd4d4d6c40ba68244e75ffbb151381b9e5cfffd839") return { token: "demo", expira: masMeses(hoy(), 1), usuario: { id: 1, nombre: "Administrador (demo)", usuario: "admin", correo: "" } };
        err("Usuario o contraseña incorrectos.", 401);
      }
      if (ruta === "/salir") return { ok: true };
      if (ruta === "/cuenta/correo") return { ok: true, correo: c && c.correo, correo_ok: true };
      if (ruta === "/config") return { usuario: { id: 1, nombre: "Administrador (demo)" }, cuenta: { usuario: "admin", correo: "administrador@demo.local", correo_ok: true }, ajustes: { inst: "Ingeniería & Servicios SAR", pref: "SAR", programa: "TRABAJO EN ALTURAS", vigencia: 12, mintrabajo: RADICADOS.defecto.mintrabajo, ciudad: RADICADOS.defecto.ciudad }, radicados: radicados(), tipos_documento: { CC: "cedula de ciudadanía", CE: "cédula de extranjería", TI: "tarjeta de identidad", PPT: "permiso por protección temporal", PEP: "permiso especial de permanencia", PA: "pasaporte" }, verificar: "https://demo.institutosar/certificados/", cursos: CURSOS, empresas: db.empresas };
      if (ruta === "/resumen") {
        const n = e => db.certificados.filter(x => x.estado === e).length, u = e => db.estudiantes.filter(x => x.estado === e).length;
        return { cert_pendientes: n("pendiente"), cert_aprobados: n("aprobado"), cert_anulados: n("anulado"), est_pendientes: u("pendiente"), est_aprobados: u("aprobado"), cursos: CURSOS.length, ultimos: db.certificados.slice().reverse().slice(0, 5) };
      }
      if (ruta === "/codigo-nuevo") { let n = db.sec; while (db.certificados.some(x => x.codigo === "SAR" + n)) n++; return { codigo: "SAR" + n }; }
      if (ruta === "/certificados" && metodo === "GET") {
        const items = db.certificados.filter(x => (!p.estado || x.estado === p.estado) && (!p.q || buscarEn([x.codigo, x.numero_documento, x.nombre_completo, x.empresa, x.curso].join(" "), p.q)))
          .sort((a, b) => (b.estado === "pendiente") - (a.estado === "pendiente") || b.id - a.id);
        return { total: items.length, pagina: 1, paginas: 1, items: items.map(conNombres) };
      }
      if (ruta === "/certificados/carga") {
        const t = { nuevos: 0, existentes: 0, actualizados: 0, errores: [] };
        for (const f of c.rows) {
          if (db.certificados.some(x => x.codigo === f.codigo)) { t.existentes++; continue; }
          db.certificados.push(Object.assign({}, f, { id: db.idc = db.idc + 1, estado: c.aprobar ? "aprobado" : "pendiente", creado: hoy() })); t.nuevos++;
        }
        guardar(db); return t;
      }
      if ((m = ruta.match(/^\/certificados(?:\/(\d+))?$/))) {
        const id = m[1] ? +m[1] : 0, ant = id ? db.certificados.find(x => x.id === id) : null;
        if (id && !ant) err("El certificado no existe.", 404);
        if (metodo === "GET") return conNombres(ant);
        const dec = c.decision || "guardar";
        if (dec === "anular") { ant.estado = "anulado"; guardar(db); return { ok: true, msg: "Certificado anulado.", certificado: conNombres(ant) }; }
        const r = Object.assign({}, ant || {});
        CAMPOS.forEach(k => { if (c[k] !== undefined) r[k] = String(c[k] == null ? "" : c[k]).trim(); });
        r.numero_documento = (r.numero_documento || "").replace(/[^A-Za-z0-9]/g, "");
        r.codigo = (r.codigo || "").toUpperCase().replace(/[^A-Z0-9-]/g, "");
        if (!r.codigo) r.codigo = (await Demo.llamar("GET", "/codigo-nuevo")).codigo;
        if (!r.nombre_completo || !r.numero_documento || !r.curso || !r.fecha_expedicion) err("Faltan datos obligatorios: nombre, documento, curso, fecha de activación y código.");
        if (r.fecha_vencimiento && r.fecha_vencimiento < r.fecha_expedicion) err("La fecha de vencimiento es anterior a la de activación.");
        const e = aplicar(r); if (e) err(e);
        if (db.certificados.some(x => x.codigo === r.codigo && x.id !== id)) err("Ya existe otro certificado con el código " + r.codigo + ".");
        if (dec === "aprobar") r.estado = "aprobado"; else if (!ant) r.estado = "pendiente";
        if (ant) Object.assign(ant, r); else { r.id = db.idc = db.idc + 1; r.origen = "app"; r.creado = hoy(); db.certificados.push(r); }
        const num = parseInt(r.codigo.replace(/^SAR/, ""), 10); if (num >= db.sec) db.sec = num + 1;
        guardar(db);
        return { ok: true, msg: dec === "aprobar" ? "Certificado aprobado: el estudiante ya puede descargarlo." : "Certificado guardado.", certificado: conNombres(ant || r) };
      }
      if (ruta === "/estudiantes" && metodo === "GET") {
        const items = db.estudiantes.filter(u => (!p.estado || u.estado === p.estado) && (!p.q || buscarEn([u.nombre, u.documento, u.correo].join(" "), p.q))).slice().reverse();
        return { total: items.length, pagina: 1, paginas: 1, items: items.map(u => estFila(db, u)) };
      }
      if (ruta === "/estudiantes" && metodo === "POST") {
        const doc = String(c.documento || "").replace(/[^A-Za-z0-9]/g, "");
        if (doc.length < 5 || String(c.nombre || "").trim().length < 3) err("Nombre o documento no válido");
        if (db.estudiantes.some(u => u.documento === doc)) err("Ya existe un estudiante con el documento " + doc);
        const dep = L().deptoCodigo(c.departamento);
        const u = est(db.idu = db.idu + 1, String(c.nombre).trim().toUpperCase(), doc, "aprobado", dep, dep ? L().municipioCodigo(dep, c.municipio) : "", +c.curso || 0, "");
        u.empresa_id = +c.empresa || 0; u.correo = c.correo || ""; u.telefono = c.telefono || ""; u.tipo_doc = c.tipo_doc || "CC";
        if (!u.curso_solicitado) u.matriculas = [];
        db.estudiantes.push(u); guardar(db);
        return { ok: true, msg: "Estudiante creado y aprobado.", estudiante: estFila(db, u) };
      }
      if ((m = ruta.match(/^\/estudiantes\/(\d+)\/estado$/))) {
        const u = db.estudiantes.find(x => x.id === +m[1]); if (!u) err("Estudiante no válido.", 404);
        u.estado = c.estado; if (+c.empresa) u.empresa_id = +c.empresa;
        if (c.estado === "aprobado" && +c.curso && !u.matriculas.some(x => x.curso_id === +c.curso)) u.matriculas.push({ curso_id: +c.curso, progreso: 0, nota: null });
        guardar(db);
        const nom = { aprobado: "Aprobado", rechazado: "Rechazado", suspendido: "Suspendido", pendiente: "Pendiente de aprobación" };
        return { ok: true, msg: "Estado actualizado: " + nom[c.estado] + ".", estudiante: estFila(db, u) };
      }
      if (ruta === "/resoluciones" && metodo === "GET") return radicados();
      if ((m = ruta.match(/^\/resoluciones(?:\/([a-z0-9_]{1,36}))?(\/borrar)?$/)) && metodo === "POST") {
        const id = m[1] || "", ant = id ? db.resoluciones.find(x => x.id === id) : null;
        if (id && !ant) err("La resolución no existe.", 404);
        if (m[2]) { db.resoluciones = db.resoluciones.filter(x => x.id !== id); guardar(db); RES_DB = db.resoluciones; return { ok: true, msg: "Resolución borrada.", radicados: radicados() }; }
        const r = Object.assign({}, ant || {}, c);
        r.nombre = String(r.nombre || "").trim(); r.radicado = String(r.radicado || "").trim().replace(/\s+/g, " "); r.sede = String(r.sede || "").trim();
        if (!r.nombre) err("Escriba un nombre para la resolución.");
        if (r.radicado.split(" ").length < 2) err("Escriba el número del radicado con espacios, como aparece en el oficio.");
        if (!r.sede) err("Escriba la sede que se imprime en el certificado.");
        r.programa = String(r.programa || "").toUpperCase(); r.tipo = RADICADOS.tipos[r.tipo] && r.tipo !== "otro" ? r.tipo : "";
        r.deptos = (r.deptos || []).map(String); r.cursos = (r.cursos || []).map(Number).filter(Boolean); r.areas = r.areas || []; r.activa = r.activa !== false;
        delete r.impreso;
        if (ant) Object.assign(ant, r); else { r.id = "r" + Date.now().toString(36); db.resoluciones.push(r); }
        guardar(db); RES_DB = db.resoluciones;
        return { ok: true, msg: "Resolución guardada.", radicados: radicados() };
      }
      if (ruta === "/empresas") {
        if (!String(c.nombre || "").trim()) err("Escriba la razón social.");
        const dep = L().deptoCodigo(c.departamento);
        const e = { id: db.ide = db.ide + 1, nombre: String(c.nombre).trim(), nit: c.nit || "", arl: c.arl || "", sector: c.sector || "", departamento: dep, municipio: dep ? L().municipioCodigo(dep, c.municipio) : "" };
        db.empresas.push(e); guardar(db); return { ok: true, msg: "Empresa guardada.", empresa: e };
      }
      err("Ruta no disponible en la demostración.", 404);
    }
  };
  root.SARDemo = Demo;
})(window);
