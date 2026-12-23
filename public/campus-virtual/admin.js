/* Prototipo del Campus SAR · panel del administrador (equivale al menú «Campus SAR» del plugin en WordPress). */
(function () {
  "use strict";
  const S = window.SAR, { api, esc, dmy, ic, toast, cargando, listo, leerForm } = S;
  const $app = document.getElementById("app");
  const CAMPOS = [
    ["mintrabajo", "Código MINTRABAJO"], ["nombre_completo", "Nombre del estudiante"], ["tipo_documento", "Tipo de documento"], ["numero_documento", "Número de documento"],
    ["programa", "Programa (va después de «PROGRAMA DE FORMACION :»)"], ["curso", "Curso"], ["codigo_curso", "Código del curso"], ["intensidad_horas", "Horas"],
    ["fecha_expedicion", "Fecha de activación"], ["fecha_vencimiento", "Vence"], ["ciudad", "Ciudad"], ["empresa", "Empresa"], ["nit_empresa", "NIT"], ["arl", "ARL"], ["sector", "Sector"],
    ["codigo", "Código del certificado (QR)"]
  ];
  const EST_CERT = { en_curso: "En curso", pendiente: "Pendiente", aprobado: "Aprobado", anulado: "Anulado" };
  const EST_USR = { pendiente: "Pendiente de aprobación", aprobado: "Aprobado", rechazado: "Rechazado", suspendido: "Suspendido" };
  let D = null; // datos del panel

  async function cargar() { D = await api("admin_estado"); S.ADM = D; if (D.radicados) window.SARP_RES = D.radicados; return D; }
  const usr = id => D.usuarios.find(u => u.id === id) || {};
  const curso = id => D.cursos.find(c => c.id === id) || {};
  const leccionesDe = c => (c.modulos || []).flatMap(m => m.lecciones.map(l => ({ ...l, modulo: m.titulo })));
  const chip = (t, cls) => `<span class="adm-chip adm-chip--${cls}">${esc(t)}</span>`;
  const chipUsr = e => chip(EST_USR[e] || e, { aprobado: "ok", pendiente: "aviso", rechazado: "mal", suspendido: "mal" }[e]);
  const chipCert = e => chip(EST_CERT[e] || e, { aprobado: "ok", pendiente: "aviso", anulado: "mal", en_curso: "info" }[e]);
  // Campos que salen de la inscripción y deben estar diligenciados (se marcan si faltan; nunca se inventan).
  const CLAVE_CERT = { nombre_completo: "Nombre", numero_documento: "Documento", curso: "Curso", empresa: "Empresa", nit_empresa: "NIT", arl: "ARL", sector: "Sector" };
  const faltan = k => Object.entries(CLAVE_CERT).filter(([c]) => !String(k[c] ?? "").trim());

  function marco(actual, html) {
    const pend = D.usuarios.filter(u => u.estado === "pendiente").length, cp = D.certificados.filter(k => k.estado === "pendiente").length, tp = D.talleres.filter(t => t.estado === "enviado").length;
    const b = n => n ? ` <span class="adm-burbuja">${n}</span>` : "";
    const items = [["", "Resumen"], ["estudiantes", "Estudiantes" + b(pend)], ["empresas", "Empresas"], ["cursos", "Cursos y lecciones"], ["talleres", "Talleres por revisar" + b(tp)], ["certificados", "Certificados" + b(cp)], ["carga", "Carga masiva (Excel)"], ["resoluciones", "Resoluciones"], ["copias", "Copias de seguridad"], ["ajustes", "Ajustes"]];
    S.pintar(`${barraAdmin()}<div class="adm"><nav class="adm-menu" aria-label="Panel"><p class="adm-menu__t">Campus SAR</p>${items.map(([k, t]) => `<a href="#/admin/${k}" class="${k === actual ? "is-actual" : ""}">${t}</a>`).join("")}
      <a href="#/" class="adm-menu__campus">Ver el campus como estudiante →</a></nav><section class="adm-cuerpo">${html}</section></div>`);
  }
  function barraAdmin() {
    return `<nav class="sarc-barra" aria-label="Campus"><a class="sarc-barra__marca" href="#/admin"><span>Panel</span> Campus SAR</a><div class="sarc-barra__links"><a href="#/">Campus</a><a href="/certificados/" target="_blank">Verificador público</a><a href="#/perfil">${ic("usuario")} ${esc(S.YO.usuario.nombre)}</a><a class="sarc-salir" href="javascript:void(0)" data-salir>${ic("salir")} Salir</a></div></nav>`;
  }
  const titulo = (t, extra = "") => `<header class="adm-titulo"><h1>${t}</h1><div class="adm-acciones">${extra}</div></header>`;

  window.SARAdmin = async function (vista = "", id = "") {
    await cargar();
    copiaDelDia();
    switch (vista) {
      case "estudiantes": return id ? vEstudiante(id) : vEstudiantes();
      case "empresas": return vEmpresas();
      case "cursos": return id ? vEditorCurso(id) : vCursos();
      case "talleres": return vTalleres();
      case "certificados": return vCertificados();
      case "certificado": return vCertForm(id);
      case "carga": return vCarga();
      case "resoluciones": return id ? vResolucion(id) : vResoluciones();
      case "copias": return vCopias();
      case "ajustes": return vAjustes();
      default: return vResumen();
    }
  };
  const recargar = () => window.SARAdmin(...location.hash.replace(/^#\/admin\/?/, "").split("/"));

  /* ---------- Resumen ---------- */
  function vResumen() {
    const n = (a, f) => a.filter(f).length;
    const tarj = (num, t, href, cls = "") => `<a class="adm-kpi ${cls}" href="${href}"><b>${num}</b><span>${t}</span></a>`;
    marco("", titulo("Resumen", `<a class="sarc-btn sarc-btn--primario sarc-btn--peq" href="#/">Abrir el campus</a>`) + `
      <div class="adm-kpis">${tarj(n(D.usuarios, u => u.estado === "pendiente"), "cuentas por aprobar", "#/admin/estudiantes", n(D.usuarios, u => u.estado === "pendiente") ? "is-aviso" : "")}
      ${tarj(n(D.certificados, k => k.estado === "pendiente"), "certificados por aprobar", "#/admin/certificados", n(D.certificados, k => k.estado === "pendiente") ? "is-aviso" : "")}
      ${tarj(n(D.talleres, t => t.estado === "enviado"), "talleres por revisar", "#/admin/talleres")}
      ${tarj(n(D.usuarios, u => u.rol === "estudiante"), "estudiantes", "#/admin/estudiantes")}
      ${tarj(D.cursos.length, "cursos (" + n(D.cursos, c => leccionesDe(c).length) + " con contenido)", "#/admin/cursos")}
      ${tarj(n(D.certificados, k => k.estado === "aprobado"), "certificados aprobados", "#/admin/certificados")}</div>
      <div class="adm-dos"><div class="adm-caja"><h2>Hacer diplomas</h2><ol class="adm-pasos">
        <li><b>Uno solo:</b> abra <a href="#/admin/certificado/nuevo">Nuevo certificado</a>, llene los datos y pulse «Guardar y aprobar». Lo que deje vacío sale en blanco.</li>
        <li><b>Varios a la vez:</b> en <a href="#/admin/carga">Carga masiva</a> descargue la plantilla, llene una fila por persona y súbala. Se descarga un ZIP con los PDF.</li>
        <li><b>Volver a descargar o corregir:</b> en <a href="#/admin/certificados">Certificados</a> busque a la persona y use «PDF» o «Editar».</li></ol></div>
      <div class="adm-caja"><h2>Copia de seguridad</h2><p>Todos los días a las 11:55 p. m. se guarda una copia completa. Además, la primera vez que abre el panel cada día se descarga un Excel a su computador.</p>
        <a class="sarc-btn sarc-btn--suave sarc-btn--peq" href="#/admin/copias">Ver las copias de seguridad</a></div></div>
      ${S.YO.vista_previa ? '<p><button class="adm-btn adm-btn--mal" id="restablecer">Restablecer los datos de prueba (solo en la vista previa)</button></p>' : ""}`);
    const br = document.getElementById("restablecer");
    if (br) br.onclick = async e => {
      if (!confirm("Se borran todos los cambios de la vista previa y vuelven los datos de ejemplo. ¿Continuar?")) return;
      cargando(e.target); try { await api("restablecer"); localStorage.removeItem("sar_token"); sessionStorage.removeItem("sar_token"); location.hash = "#/ingresar"; location.reload(); } catch (err) { listo(e.target); toast(err.message, "error"); }
    };
  }

  /* ---------- Copias de seguridad ----------
     El Excel usa las columnas de la carga masiva del plugin de WordPress. La primera hoja trae solo los aprobados
     (la carga los guarda como aprobados) con origen «migracion», para que allá conserve código, radicado y casillas vacías. */
  const COL_COPIA = ["codigo", "nombre_completo", "tipo_documento", "numero_documento", "programa", "curso", "codigo_curso", "intensidad_horas", "fecha_expedicion", "fecha_vencimiento", "ciudad", "empresa", "nit_empresa", "arl", "sector", "correo", "mintrabajo", "tipo_formacion", "departamento", "municipio", "resolucion", "origen"];
  const RES_BASE = { alturas_yopal: "-08SE20252200000000-11365", subterranea_ubate: "-08SE202422000000000-2343", subterranea_socota: "-08SE202422000000000-8846", cielo_abierto_paipa: "-08SE20252200000000-11351" };
  function filaCopia(k) {
    const res = String(k.resolucion || "").replace(/^m:/, ""), base = RES_BASE[res] && RES_BASE[res] === k.mintrabajo;
    // Una resolución creada o cambiada aquí no existe en el sitio nuevo: va el radicado escrito, sin que se recalcule.
    return { ...k, resolucion: base ? res : "", tipo_formacion: base || k.tipo_formacion === "otro" ? k.tipo_formacion : "otro", origen: "migracion" };
  }
  async function descargarCopia(x, nombre) {
    await cargarScript("vendor/xlsx.full.min.js");
    const wb = XLSX.utils.book_new();
    const hoja = (n, cols, filas) => { const ws = XLSX.utils.aoa_to_sheet([cols, ...filas.map(f => cols.map(c => String(f[c] ?? "")))]); ws["!cols"] = cols.map(c => ({ wch: Math.max(12, c.length + 2) })); XLSX.utils.book_append_sheet(wb, ws, n); };
    const reales = x.certificados.filter(k => k.origen !== "ejemplo"); // el certificado de muestra no se traslada
    const ap = reales.filter(k => k.estado === "aprobado"), otros = reales.filter(k => k.estado !== "aprobado");
    const titulos = Object.fromEntries(x.cursos.map(c => [c.id, c.titulo])), usuarios = x.usuarios.filter(u => u.rol !== "admin");
    hoja("Certificados", COL_COPIA, ap.map(filaCopia));
    hoja("Sin aprobar o anulados", ["estado", ...COL_COPIA.slice(0, -2), "origen"], otros);
    hoja("Estudiantes", ["nombre", "tipo_doc", "documento", "correo", "telefono", "empresa", "nit", "departamento", "municipio", "estado"], usuarios);
    hoja("Empresas", ["nombre", "nit", "arl", "sector"], x.empresas);
    hoja("Inscripciones", ["documento", "nombre", "curso", "estado", "progreso", "nota"], x.matriculas.map(m => { const u = x.usuarios.find(u => u.id === m.uid) || {}; return { ...m, documento: u.documento, nombre: u.nombre, curso: titulos[m.curso] }; }));
    hoja("Resoluciones", ["nombre", "radicado", "sede", "programa", "tipo"], (x.resoluciones || []));
    XLSX.writeFile(wb, nombre);
    return ap.length;
  }
  const actual = () => ({ ...D, resoluciones: D.radicados.resoluciones });
  const nombreCopia = c => `Copia-SAR-${c}.xlsx`;
  async function copiaDelDia() {
    if (S.YO.vista_previa || localStorage.getItem("sar_copia_auto") === "no" || localStorage.getItem("sar_copia_dia") === S.hoy()) return;
    localStorage.setItem("sar_copia_dia", S.hoy());
    try { await descargarCopia(actual(), nombreCopia(S.hoy())); toast("Se descargó la copia de seguridad de hoy en este computador."); }
    catch (e) { localStorage.removeItem("sar_copia_dia"); toast("No se pudo descargar la copia de hoy: " + e.message, "error"); }
  }
  const nomCopia = c => { const [, f, r] = c.match(/^(\d{4}-\d{2}-\d{2})-?(.*)$/); return `${dmy(f)} · ${r === "inicio" ? "como estaba antes del primer cambio del día" : r ? "hecha a mano a las " + r.slice(0, 2) + ":" + r.slice(2) : "cierre del día"}`; };
  async function vCopias() {
    const { copias } = await api("respaldos");
    marco("copias", titulo("Copias de seguridad", '<button class="sarc-btn sarc-btn--primario sarc-btn--peq" id="copia-ya">Descargar copia de ahora (Excel)</button><button class="sarc-btn sarc-btn--suave sarc-btn--peq" id="copia-nube">Guardar una copia en línea</button>') + `
      <div class="adm-caja"><p>Todos los días a las <b>11:55 p. m.</b> se guarda sola una copia completa, y otra antes del primer cambio de cada día.</p>
        <p><b>Para pasar los certificados a la plataforma nueva:</b> descargue la copia más reciente y súbala en «Carga masiva» del sitio nuevo, antes de crear certificados allá. Conserva los mismos códigos. Solo se cargan los aprobados; los pendientes y anulados quedan en otra hoja del archivo.</p>
        <p>El archivo tiene datos personales de los estudiantes: guárdelo en un lugar privado.</p>
        <label class="sarc-check"><input type="checkbox" id="copia-auto" ${localStorage.getItem("sar_copia_auto") === "no" ? "" : "checked"}> Descargar sola una copia en este computador la primera vez que abro el panel cada día</label></div>
      <div class="adm-tabla-envoltura"><table class="adm-tabla"><thead><tr><th>Copia en línea</th><th></th></tr></thead><tbody>${copias.map(c => `<tr><td>${esc(nomCopia(c))}</td><td><button class="adm-btn" data-copia="${esc(c)}">Descargar Excel</button></td></tr>`).join("") || '<tr><td colspan="2">Todavía no hay copias en línea. La primera se crea esta noche o con el primer cambio.</td></tr>'}</tbody></table></div>`);
    const con = (b, fn) => async () => { cargando(b); try { await fn(); } catch (e) { toast(e.message, "error"); } listo(b); };
    const by = document.getElementById("copia-ya"), bn = document.getElementById("copia-nube");
    by.onclick = con(by, async () => { const n = await descargarCopia(actual(), nombreCopia(S.hoy())); toast(`Copia descargada: ${n} certificados aprobados.`); });
    bn.onclick = con(bn, async () => { await api("respaldo_crear"); toast("Copia guardada."); await vCopias(); });
    document.getElementById("copia-auto").onchange = e => localStorage.setItem("sar_copia_auto", e.target.checked ? "si" : "no");
    $app.querySelectorAll("[data-copia]").forEach(b => b.onclick = con(b, async () => { await descargarCopia(await api("respaldo", { copia: b.dataset.copia }), nombreCopia(b.dataset.copia)); }));
  }

  /* ---------- Estudiantes ---------- */
  function vEstudiantes() {
    const f = new URLSearchParams(location.search).get("e") || vEstudiantes.filtro || "";
    const lista = D.usuarios.filter(u => u.rol === "estudiante" && (!f || u.estado === f)).sort((a, b) => (a.estado === "pendiente" ? -1 : 0) - (b.estado === "pendiente" ? -1 : 0) || b.creado.localeCompare(a.creado));
    marco("estudiantes", titulo("Estudiantes", `<button class="sarc-btn sarc-btn--primario sarc-btn--peq" id="nuevo-est">Crear estudiante</button>`) + `
      <div class="adm-filtros">${[["", "Todos"], ["pendiente", "Pendientes"], ["aprobado", "Aprobados"], ["rechazado", "Rechazados"]].map(([k, t]) => `<button class="adm-filtro ${k === f ? "is-actual" : ""}" data-f="${k}">${t} (${D.usuarios.filter(u => u.rol === "estudiante" && (!k || u.estado === k)).length})</button>`).join("")}
      <input type="search" id="buscar" placeholder="Buscar por nombre, documento, correo o empresa" class="adm-buscar"></div>
      <div id="form-nuevo"></div>
      <div class="adm-tabla-envoltura"><table class="adm-tabla" id="tabla-est"><thead><tr><th>Nombre</th><th>Documento</th><th>Empresa</th><th>Curso solicitado</th><th>Cursos</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
      ${lista.map(u => { const ms = D.matriculas.filter(m => m.uid === u.id); return `<tr data-txt="${esc((u.nombre + " " + u.documento + " " + u.correo + " " + u.empresa).toLowerCase())}">
        <td><a href="#/admin/estudiantes/${u.id}"><b>${esc(u.nombre)}</b></a><br><small>${esc(u.correo)}</small></td><td>${esc(u.tipo_doc + " " + u.documento)}</td><td>${esc(u.empresa || "—")}</td>
        <td>${u.curso_solicitado ? esc(curso(u.curso_solicitado).titulo || "") : "—"}</td><td>${ms.length ? ms.map(m => `${esc(curso(m.curso).titulo)} <small>(${m.progreso} %)</small>`).join("<br>") : "—"}</td><td>${chipUsr(u.estado)}</td>
        <td class="adm-nowrap">${u.estado !== "aprobado" ? `<button class="adm-btn adm-btn--ok" data-aprobar="${u.id}">Aprobar</button>` : ""}${u.estado === "pendiente" ? `<button class="adm-btn adm-btn--mal" data-rechazar="${u.id}">Rechazar</button>` : ""}<a class="adm-btn" href="#/admin/estudiantes/${u.id}">Abrir</a></td></tr>`; }).join("") || '<tr><td colspan="7">No hay estudiantes con ese filtro.</td></tr>'}
      </tbody></table></div>`);
    $app.querySelectorAll("[data-f]").forEach(b => b.onclick = () => { vEstudiantes.filtro = b.dataset.f; vEstudiantes(); });
    document.getElementById("buscar").oninput = e => { const q = e.target.value.toLowerCase().trim(); $app.querySelectorAll("#tabla-est tbody tr[data-txt]").forEach(tr => tr.hidden = q && !tr.dataset.txt.includes(q)); };
    const cambiar = async (id, estado, b) => { cargando(b); try { await api("usuario_guardar", { id, estado }); toast(estado === "aprobado" ? "Cuenta aprobada. El estudiante ya puede ingresar." : "Solicitud rechazada."); await cargar(); vEstudiantes(); } catch (e) { listo(b); toast(e.message, "error"); } };
    $app.querySelectorAll("[data-aprobar]").forEach(b => b.onclick = () => cambiar(b.dataset.aprobar, "aprobado", b));
    $app.querySelectorAll("[data-rechazar]").forEach(b => b.onclick = () => cambiar(b.dataset.rechazar, "rechazado", b));
    document.getElementById("nuevo-est").onclick = () => {
      document.getElementById("form-nuevo").innerHTML = `<form class="adm-caja adm-form adm-grid" id="f-nuevo"><h2 class="adm-col2">Crear estudiante (queda aprobado)</h2>${camposUsuario({})}
        <div><label>Contraseña inicial *</label><input name="clave" required minlength="8" value="${esc(sugerirClave())}"><small>Entréguela al estudiante; puede cambiarla en «Mi cuenta».</small></div>
        <div><label>Matricular en</label><select name="curso"><option value="">— Ninguno —</option>${opcionesCursos()}</select></div>
        <div class="adm-col2"><button class="sarc-btn sarc-btn--primario sarc-btn--peq">Crear</button></div></form>`;
      const f = document.getElementById("f-nuevo");
      f.onsubmit = async e => { e.preventDefault(); const b = f.querySelector("button"); cargando(b); const d = leerForm(f);
        try { const r = await api("usuario_guardar", { ...d, estado: "aprobado" }); if (d.curso) await api("matricular", { uid: r.id, curso: d.curso }); toast("Estudiante creado."); await cargar(); vEstudiantes(); } catch (err) { listo(b); toast(err.message, "error"); } };
    };
  }
  const sugerirClave = () => "Sar" + Math.random().toString(36).slice(2, 7) + (10 + Math.floor(Math.random() * 89));
  const opcionesCursos = (sel = "") => { const a = {}; D.cursos.forEach(c => (a[c.area] = a[c.area] || []).push(c)); return Object.entries(a).map(([k, l]) => `<optgroup label="${esc(k)}">${l.map(c => `<option value="${c.id}" ${c.id === sel ? "selected" : ""}>${esc(c.titulo)}${leccionesDe(c).length ? "" : " (sin contenido)"}</option>`).join("")}</optgroup>`).join(""); };
  const camposUsuario = u => `<div class="adm-col2"><label>Nombres y apellidos *</label><input name="nombre" required value="${esc(u.nombre || "")}"></div>
    <div><label>Tipo de documento</label><select name="tipo_doc">${Object.keys(S.TIPOS_DOC).map(k => `<option ${k === (u.tipo_doc || "CC") ? "selected" : ""}>${k}</option>`).join("")}</select></div>
    <div><label>Número de documento * <small>(usuario)</small></label><input name="documento" required pattern="[A-Za-z0-9]{5,20}" value="${esc(u.documento || "")}"></div>
    <div><label>Correo</label><input type="email" name="correo" value="${esc(u.correo || "")}"></div><div><label>Celular</label><input name="telefono" value="${esc(u.telefono || "")}"></div>
    <div><label>Empresa</label><input name="empresa" list="lista-emp" value="${esc(u.empresa || "")}"><datalist id="lista-emp">${D.empresas.map(e => `<option value="${esc(e.nombre)}">`).join("")}</datalist></div><div><label>NIT</label><input name="nit" value="${esc(u.nit || "")}"></div>`;

  function vEstudiante(id) {
    const u = usr(id); if (!u.id) return marco("estudiantes", titulo("Estudiante no encontrado"));
    const ms = D.matriculas.filter(m => m.uid === u.id);
    marco("estudiantes", titulo(esc(u.nombre), `<a class="sarc-btn sarc-btn--suave sarc-btn--peq" href="#/admin/estudiantes">← Estudiantes</a>`) + `
      <div class="adm-dos"><form class="adm-caja adm-form adm-grid" id="f-usr"><h2 class="adm-col2">Datos y estado ${chipUsr(u.estado)}</h2>${camposUsuario(u)}
        <div><label>Estado de la cuenta</label><select name="estado">${Object.entries(EST_USR).map(([k, t]) => `<option value="${k}" ${k === u.estado ? "selected" : ""}>${t}</option>`).join("")}</select></div>
        <div><label>Nueva contraseña <small>(dejar vacío para no cambiar)</small></label><input name="clave" minlength="8" autocomplete="off"></div>
        <div class="adm-col2"><button class="sarc-btn sarc-btn--primario sarc-btn--peq">Guardar</button> <button type="button" class="adm-btn adm-btn--mal" id="borrar-usr">Eliminar estudiante</button></div></form>
      <div class="adm-caja"><h2>Matrículas</h2>${ms.length ? `<table class="adm-tabla"><thead><tr><th>Curso</th><th>Avance</th><th>Nota</th><th>Estado</th><th></th></tr></thead><tbody>${ms.map(m => `<tr><td>${esc(curso(m.curso).titulo)}</td><td>${m.progreso} %</td><td>${m.nota ?? "—"}</td><td>${esc(m.estado)}</td>
        <td class="adm-nowrap">${m.estado === "suspendida" ? `<button class="adm-btn" data-m="${m.id}" data-e="activa">Reactivar</button>` : `<button class="adm-btn" data-m="${m.id}" data-e="suspendida">Suspender</button>`}<button class="adm-btn" data-m="${m.id}" data-e="reiniciar">Reiniciar avance</button><button class="adm-btn adm-btn--mal" data-m="${m.id}" data-e="borrar">Quitar</button></td></tr>`).join("")}</tbody></table>` : "<p>Sin matrículas.</p>"}
        <form class="adm-form adm-linea" id="f-mat"><select name="curso" required><option value="">Matricular en un curso…</option>${opcionesCursos(u.curso_solicitado)}</select><button class="sarc-btn sarc-btn--primario sarc-btn--peq">Matricular</button></form>
        ${u.curso_solicitado ? `<p class="sarc-mini">Curso que pidió al registrarse: <b>${esc(curso(u.curso_solicitado).titulo)}</b></p>` : ""}
        <p class="sarc-mini">Registrado: ${new Date(u.creado).toLocaleString("es-CO")}</p></div></div>`);
    const f = document.getElementById("f-usr");
    f.onsubmit = async e => { e.preventDefault(); const b = f.querySelector("button"); cargando(b); try { await api("usuario_guardar", { id, ...leerForm(f) }); toast("Guardado."); await cargar(); vEstudiante(id); } catch (err) { listo(b); toast(err.message, "error"); } };
    document.getElementById("borrar-usr").onclick = async () => { if (!confirm("¿Eliminar a " + u.nombre + " con sus matrículas y avance? Los certificados se conservan.")) return; try { await api("usuario_borrar", { id }); toast("Eliminado."); S.ir("#/admin/estudiantes"); } catch (e) { toast(e.message, "error"); } };
    const fm = document.getElementById("f-mat");
    fm.onsubmit = async e => { e.preventDefault(); try { await api("matricular", { uid: id, curso: fm.curso.value }); toast("Matriculado."); await cargar(); vEstudiante(id); } catch (err) { toast(err.message, "error"); } };
    $app.querySelectorAll("[data-m]").forEach(b => b.onclick = async () => {
      if (["borrar", "reiniciar"].includes(b.dataset.e) && !confirm(b.dataset.e === "borrar" ? "¿Quitar la matrícula? Se pierde el acceso al curso." : "¿Borrar todo el avance y las notas de este curso?")) return;
      try { await api("matricula_estado", { id: b.dataset.m, estado: b.dataset.e }); await cargar(); vEstudiante(id); } catch (e) { toast(e.message, "error"); }
    });
  }

  /* ---------- Empresas ---------- */
  function vEmpresas() {
    marco("empresas", titulo("Empresas") + `<div class="adm-dos"><div class="adm-caja"><h2>Empresas registradas</h2><table class="adm-tabla"><thead><tr><th>Empresa</th><th>NIT</th><th>ARL</th><th>Sector</th><th>Trabajadores</th><th></th></tr></thead><tbody>
      ${D.empresas.map(e => `<tr><td><b>${esc(e.nombre)}</b></td><td>${esc(e.nit)}</td><td>${esc(e.arl)}</td><td>${esc(e.sector)}</td><td>${D.usuarios.filter(u => u.nit && u.nit === e.nit).length}</td><td class="adm-nowrap"><button class="adm-btn" data-ed="${e.id}">Editar</button><button class="adm-btn adm-btn--mal" data-del="${e.id}">Eliminar</button></td></tr>`).join("") || '<tr><td colspan="6">Sin empresas.</td></tr>'}</tbody></table>
      <form class="adm-form adm-grid" id="f-emp" style="margin-top:1rem"><input type="hidden" name="id"><h3 class="adm-col2">Agregar / editar empresa</h3><div><label>Nombre *</label><input name="nombre" required></div><div><label>NIT</label><input name="nit"></div><div><label>ARL</label><input name="arl"></div><div><label>Sector</label><input name="sector"></div><div class="adm-col2"><button class="sarc-btn sarc-btn--primario sarc-btn--peq">Guardar empresa</button></div></form>
      <p class="sarc-mini">La empresa, el NIT, la ARL y el sector se copian al certificado de cada trabajador desde que se inscribe; si los cambia aquí, se actualizan en los certificados que aún no están aprobados.</p></div>
      <form class="adm-caja adm-form" id="f-lote"><h2>Inscribir trabajadores de una empresa</h2><label>Empresa</label><select name="empresa" required>${D.empresas.map(e => `<option value="${e.id}">${esc(e.nombre)}</option>`).join("")}</select>
        <label>Curso</label><select name="curso" required>${opcionesCursos()}</select><label>Trabajadores (estudiantes aprobados)</label>
        <div class="adm-checks">${D.usuarios.filter(u => u.rol === "estudiante" && u.estado === "aprobado").map(u => `<label class="sarc-check"><input type="checkbox" name="u" value="${u.id}"> ${esc(u.nombre)} <small>${esc(u.empresa || "")}</small></label>`).join("") || "<p>No hay estudiantes aprobados.</p>"}</div>
        <button class="sarc-btn sarc-btn--primario sarc-btn--peq">Inscribir seleccionados</button></form></div>`);
    const f = document.getElementById("f-emp");
    f.onsubmit = async e => { e.preventDefault(); try { await api("empresa_guardar", leerForm(f)); toast("Empresa guardada."); await cargar(); vEmpresas(); } catch (err) { toast(err.message, "error"); } };
    $app.querySelectorAll("[data-ed]").forEach(b => b.onclick = () => { const e = D.empresas.find(x => x.id === b.dataset.ed); for (const k of ["id", "nombre", "nit", "arl", "sector"]) f[k].value = e[k] || ""; f.nombre.focus(); });
    $app.querySelectorAll("[data-del]").forEach(b => b.onclick = async () => { if (!confirm("¿Eliminar la empresa?")) return; await api("empresa_borrar", { id: b.dataset.del }); await cargar(); vEmpresas(); });
    const fl = document.getElementById("f-lote");
    fl.onsubmit = async e => { e.preventDefault(); const uids = [...fl.querySelectorAll("input[name=u]:checked")].map(i => i.value); if (!uids.length) return toast("Seleccione al menos un trabajador.", "error");
      try { const r = await api("matricular", { uids, curso: fl.curso.value, empresa: fl.empresa.value }); toast(`${r.nuevas} matrículas nuevas.`); await cargar(); vEmpresas(); } catch (err) { toast(err.message, "error"); } };
  }

  /* ---------- Cursos ---------- */
  function vCursos() {
    marco("cursos", titulo("Cursos y lecciones", `<a class="sarc-btn sarc-btn--primario sarc-btn--peq" href="#/admin/cursos/nuevo">Nuevo curso</a>`) + `
      <input type="search" id="buscar-c" class="adm-buscar" placeholder="Buscar curso…">
      <div class="adm-tabla-envoltura"><table class="adm-tabla" id="tabla-c"><thead><tr><th></th><th>Curso</th><th>Área</th><th>Lecciones</th><th>Estudiantes</th><th>Estado</th><th></th></tr></thead><tbody>
      ${D.cursos.map(c => { const ls = leccionesDe(c); const t = {}; ls.forEach(l => t[l.tipo] = (t[l.tipo] || 0) + 1);
        return `<tr data-txt="${esc((c.titulo + " " + c.area).toLowerCase())}"><td><img class="adm-mini-img" src="${esc(c.portada)}" alt=""></td><td><a href="#/admin/cursos/${c.id}"><b>${esc(c.titulo)}</b></a>${c.codigo_curso ? `<br><small>Código ${esc(c.codigo_curso)}</small>` : ""}</td><td><small>${esc(c.area)}</small></td>
        <td>${ls.length ? `${ls.length} <small>(${Object.entries(t).map(([k, n]) => n + " " + k).join(", ")})</small>` : '<small>Contenido en preparación</small>'}</td><td>${D.matriculas.filter(m => m.curso === c.id).length}</td><td>${c.publicado ? chip("Publicado", "ok") : chip("Borrador", "aviso")}</td>
        <td class="adm-nowrap"><a class="adm-btn" href="#/admin/cursos/${c.id}">Editar</a><a class="adm-btn" href="#/curso/${c.id}">Ver</a></td></tr>`; }).join("")}</tbody></table></div>`);
    document.getElementById("buscar-c").oninput = e => { const q = e.target.value.toLowerCase().trim(); $app.querySelectorAll("#tabla-c tbody tr").forEach(tr => tr.hidden = q && !tr.dataset.txt.includes(q)); };
  }

  // Editor de curso: módulos, lecciones (lectura, video, evaluación, taller) y constructor de preguntas.
  let ED = null, edCambios = false;
  const FOTOS = ["admin", "aislamiento", "bodega", "caida", "cisterna", "confinamiento", "corte", "cortina", "derrame", "eleccion", "epp", "guarda", "limpieza", "medicion", "montacargas", "office", "pared", "pinch", "portada-generica", "senales", "soldadura", "tubos", "ventilacion"];
  function vEditorCurso(id) {
    if (!ED || ED._id !== id) {
      const base = id === "nuevo" ? { titulo: "", area: "", nivel: "Principiante", horas: "", resumen: "", descripcion: "", aprenderas: [], portada: "/campus-virtual/cursos/portada-generica.jpg", codigo_curso: "", programa: "", vigencia: "", publicado: true, inscripcion: "abierta", modulos: [{ titulo: "Módulo 1", lecciones: [] }] } : curso(id);
      if (!base.titulo && id !== "nuevo") return marco("cursos", titulo("Curso no encontrado"));
      ED = JSON.parse(JSON.stringify(base)); ED._id = id; ED._abierta = null; edCambios = false;
    }
    pintarEditor();
  }
  const areas = () => [...new Set(D.cursos.map(c => c.area))];
  function pintarEditor() {
    const c = ED, y = window.scrollY;
    marco("cursos", titulo(c._id === "nuevo" ? "Nuevo curso" : "Editar curso", `<a class="sarc-btn sarc-btn--suave sarc-btn--peq" href="#/admin/cursos" id="volver-c">← Cursos</a>${c._id !== "nuevo" ? `<a class="sarc-btn sarc-btn--suave sarc-btn--peq" href="#/curso/${c._id}">Ver en el campus</a>` : ""}<button class="sarc-btn sarc-btn--primario sarc-btn--peq" data-guardar>Guardar curso</button>`) + `
      <div class="adm-caja adm-form adm-grid" id="ed-curso">
        <div class="adm-col2"><label>Título *</label><input data-k="titulo" value="${esc(c.titulo)}" required></div>
        <div><label>Área</label><input data-k="area" list="areas" value="${esc(c.area)}"><datalist id="areas">${areas().map(a => `<option value="${esc(a)}">`).join("")}</datalist></div>
        <div><label>Nivel</label><input data-k="nivel" value="${esc(c.nivel)}"></div>
        <div><label>Intensidad (horas)</label><input data-k="horas" inputmode="numeric" value="${esc(c.horas)}"></div>
        <div><label>Código del curso <small>(sale en el certificado)</small></label><input data-k="codigo_curso" value="${esc(c.codigo_curso)}"></div>
        <div><label>Programa <small>(certificado; vacío = el de la resolución, si tiene)</small></label><input data-k="programa" value="${esc(c.programa)}"></div>
        <div><label>Vigencia del certificado (meses) <small>(vacío = Ajustes)</small></label><input data-k="vigencia" inputmode="numeric" value="${esc(c.vigencia)}"></div>
        <div class="adm-col2"><label>Resumen</label><textarea data-k="resumen" rows="2">${esc(c.resumen)}</textarea></div>
        <div class="adm-col2"><label>Lo que aprenderá <small>(una idea por línea)</small></label><textarea data-k="aprenderas" rows="3">${esc((c.aprenderas || []).join("\n"))}</textarea></div>
        <div class="adm-col2"><label>Foto de portada</label><div class="adm-fotos">${FOTOS.map(f => { const u = "/campus-virtual/cursos/" + f + ".jpg"; return `<button type="button" class="adm-foto ${c.portada === u ? "is-actual" : ""}" data-foto="${u}" style="background-image:url('${u}')" title="${f}"></button>`; }).join("")}</div>
          <input data-k="portada" value="${esc(c.portada)}" placeholder="o pegue la dirección https:// de una imagen"></div>
        <div><label class="sarc-check"><input type="checkbox" data-k="publicado" ${c.publicado ? "checked" : ""}> Publicado (visible en el catálogo)</label></div>
        <div><label class="sarc-check"><input type="checkbox" data-k="inscripcion" ${c.inscripcion !== "cerrada" ? "checked" : ""}> Acepta inscripciones</label></div>
      </div>
      <h2 class="adm-h2">Módulos y lecciones</h2>
      <div id="ed-modulos">${c.modulos.map((m, i) => `<div class="adm-modulo"><div class="adm-modulo__cab"><span class="adm-num">${i + 1}</span><input data-k="modulos.${i}.titulo" value="${esc(m.titulo)}" aria-label="Título del módulo">
        <button type="button" class="adm-btn" data-mod="subir" data-i="${i}" ${i ? "" : "disabled"} title="Subir">↑</button><button type="button" class="adm-btn" data-mod="bajar" data-i="${i}" ${i < c.modulos.length - 1 ? "" : "disabled"} title="Bajar">↓</button><button type="button" class="adm-btn adm-btn--mal" data-mod="borrar" data-i="${i}">Eliminar módulo</button></div>
        <ol class="adm-lecciones">${m.lecciones.map((l, j) => leccionEditor(l, i, j, m.lecciones.length)).join("")}</ol>
        <div class="adm-agregar">Agregar: ${Object.entries(S.TIPOS).map(([k, t]) => `<button type="button" class="adm-btn" data-nueva="${k}" data-i="${i}">${S.ic(k)} ${t.split(" (")[0]}</button>`).join("")}</div></div>`).join("")}</div>
      <p><button type="button" class="sarc-btn sarc-btn--suave sarc-btn--peq" data-mod="nuevo">+ Agregar módulo</button></p>
      <div class="adm-barra-guardar"><span id="ed-estado">${edCambios ? "Hay cambios sin guardar" : ""}</span>${c._id !== "nuevo" ? '<button type="button" class="adm-btn adm-btn--mal" id="borrar-curso">Eliminar curso</button>' : ""}<button class="sarc-btn sarc-btn--primario" data-guardar>Guardar curso</button></div>`);
    window.scrollTo(0, y);
    enlazarEditor();
  }
  function leccionEditor(l, i, j, n) {
    const abierta = ED._abierta === l.id || (!l.id && ED._abierta === `${i}.${j}`);
    const p = `modulos.${i}.lecciones.${j}`;
    let cuerpo = "";
    if (abierta) {
      cuerpo = `<div class="adm-leccion__cuerpo adm-form adm-grid">
        <div><label>Tipo</label><select data-k="${p}.tipo" data-rehacer>${Object.entries(S.TIPOS).map(([k, t]) => `<option value="${k}" ${k === l.tipo ? "selected" : ""}>${t}</option>`).join("")}</select></div>
        <div><label>Duración (minutos)</label><input data-k="${p}.minutos" inputmode="numeric" value="${esc(l.minutos || "")}"></div>
        ${l.tipo === "video" ? `<div class="adm-col2"><label>Enlace del video (YouTube, Vimeo o archivo .mp4)</label><input data-k="${p}.video" value="${esc(l.video || "")}" placeholder="https://www.youtube.com/watch?v=…" data-prevideo><div class="adm-prevideo">${l.video ? S.videoHtml(l.video) : ""}</div></div>` : ""}
        <div class="adm-col2"><label>${l.tipo === "evaluacion" ? "Instrucciones" : l.tipo === "taller" ? "Enunciado del taller" : "Contenido"} <small>(texto con formato HTML)</small></label>
          <div class="adm-herr" data-para="${p}.contenido"><button type="button" data-tag="b">Negrita</button><button type="button" data-tag="h3">Subtítulo</button><button type="button" data-tag="p">Párrafo</button><button type="button" data-tag="ul">Lista</button><button type="button" data-tag="a">Enlace</button><button type="button" data-tag="img">Imagen</button><button type="button" data-tag="callout">Recuadro</button><button type="button" data-vista>Vista previa</button></div>
          <textarea data-k="${p}.contenido" rows="${l.tipo === "lectura" ? 12 : 5}" class="adm-codigo">${esc(l.contenido || "")}</textarea><div class="adm-vista sarc-contenido" hidden></div></div>
        ${l.tipo === "taller" ? `<div class="adm-col2"><label class="sarc-check"><input type="checkbox" data-k="${p}.archivo" ${l.archivo ? "checked" : ""}> Permitir adjuntar archivo (PDF, Word, Excel, imagen)</label></div>` : ""}
        ${l.tipo === "evaluacion" ? `<div><label>Nota mínima para aprobar (%) <small>(vacío = Ajustes)</small></label><input data-k="${p}.nota_minima" inputmode="numeric" value="${esc(l.nota_minima || "")}"></div>
          <div><label>Intentos permitidos <small>(0 = sin límite)</small></label><input data-k="${p}.intentos" inputmode="numeric" value="${esc(l.intentos || 0)}"></div>
          <div class="adm-col2"><label class="sarc-check"><input type="checkbox" data-k="${p}.final" ${l.final ? "checked" : ""}> Es la evaluación final (su nota es la nota del curso)</label></div>
          <div class="adm-col2"><h4>Preguntas (${(l.preguntas || []).length})</h4>${(l.preguntas || []).map((q, k) => `<fieldset class="adm-pregunta"><legend>Pregunta ${k + 1} <button type="button" class="adm-btn adm-btn--mal" data-q="borrar" data-p="${p}" data-k2="${k}">Quitar</button></legend>
            <textarea data-k="${p}.preguntas.${k}.pregunta" rows="2" placeholder="Escriba la pregunta">${esc(q.pregunta)}</textarea>
            <p class="sarc-mini">Marque la opción correcta:</p>${q.opciones.map((o, z) => `<div class="adm-opcion"><input type="radio" name="c-${p}-${k}" data-correcta="${p}.preguntas.${k}" value="${z}" ${q.correcta === z ? "checked" : ""} aria-label="Correcta"><input data-k="${p}.preguntas.${k}.opciones.${z}" value="${esc(o)}" placeholder="Opción ${z + 1}"><button type="button" class="adm-btn" data-q="quitar-op" data-p="${p}" data-k2="${k}" data-z="${z}" ${q.opciones.length > 2 ? "" : "disabled"}>✕</button></div>`).join("")}
            <button type="button" class="adm-btn" data-q="op" data-p="${p}" data-k2="${k}" ${q.opciones.length < 8 ? "" : "disabled"}>+ Opción</button>
            <label>Explicación (se muestra al estudiante si falla)</label><input data-k="${p}.preguntas.${k}.explicacion" value="${esc(q.explicacion || "")}"></fieldset>`).join("")}
            <button type="button" class="sarc-btn sarc-btn--suave sarc-btn--peq" data-q="nueva" data-p="${p}">+ Agregar pregunta</button></div>` : ""}
      </div>`;
    }
    return `<li class="adm-leccion ${abierta ? "is-abierta" : ""}"><div class="adm-leccion__cab"><button type="button" class="adm-leccion__abrir" data-abrir="${l.id || i + "." + j}">${S.ic(l.tipo)} <span>${esc(l.titulo || "(sin título)")}</span><small>${S.TIPOS[l.tipo].split(" (")[0]}${l.tipo === "evaluacion" ? " · " + (l.preguntas || []).length + " preguntas" + (l.final ? " · final" : "") : ""}</small></button>
      <input data-k="${p}.titulo" value="${esc(l.titulo)}" aria-label="Título de la lección" class="adm-leccion__titulo">
      <button type="button" class="adm-btn" data-lec="subir" data-i="${i}" data-j="${j}" title="Subir" ${j || i ? "" : "disabled"}>↑</button><button type="button" class="adm-btn" data-lec="bajar" data-i="${i}" data-j="${j}" title="Bajar" ${j < n - 1 || i < ED.modulos.length - 1 ? "" : "disabled"}>↓</button><button type="button" class="adm-btn adm-btn--mal" data-lec="borrar" data-i="${i}" data-j="${j}" title="Eliminar">✕</button></div>${cuerpo}</li>`;
  }
  const obtener = (o, ruta) => ruta.split(".").reduce((a, k) => a && a[k], o);
  function fijar(o, ruta, v) { const ks = ruta.split("."), u = ks.pop(); const p = ks.reduce((a, k) => a[k], o); p[u] = v; }
  function enlazarEditor() {
    const raiz = $app.querySelector(".adm-cuerpo");
    const marcar = () => { edCambios = true; const e = document.getElementById("ed-estado"); if (e) e.textContent = "Hay cambios sin guardar"; };
    raiz.addEventListener("input", e => {
      const k = e.target.dataset.k; if (!k) return;
      let v = e.target.type === "checkbox" ? e.target.checked : e.target.value;
      if (k === "aprenderas") v = v.split("\n").map(x => x.trim()).filter(Boolean);
      if (k === "inscripcion") v = v ? "abierta" : "cerrada";
      fijar(ED, k, v); marcar();
      if (e.target.matches("[data-prevideo]")) { clearTimeout(enlazarEditor.t); enlazarEditor.t = setTimeout(() => { e.target.nextElementSibling.innerHTML = v ? S.videoHtml(v) : ""; }, 600); }
    });
    raiz.addEventListener("change", e => {
      if (e.target.dataset.correcta) { obtener(ED, e.target.dataset.correcta).correcta = +e.target.value; marcar(); }
      if (e.target.dataset.k && e.target.type === "checkbox") { /* ya se fijó en input */ }
      if (e.target.matches("[data-rehacer]")) { const l = obtener(ED, e.target.dataset.k.replace(/\.tipo$/, "")); if (l.tipo === "evaluacion" && !l.preguntas) l.preguntas = []; pintarEditor(); }
    });
    raiz.addEventListener("click", e => {
      const t = e.target.closest("button,[data-foto]"); if (!t) return;
      if (t.dataset.foto) { ED.portada = t.dataset.foto; marcar(); return pintarEditor(); }
      if (t.matches("[data-guardar]")) return guardarCurso(t);
      if (t.id === "borrar-curso") return borrarCurso();
      if (t.dataset.abrir) { ED._abierta = ED._abierta === t.dataset.abrir ? null : t.dataset.abrir; return pintarEditor(); }
      if (t.dataset.mod) {
        const i = +t.dataset.i, M = ED.modulos;
        if (t.dataset.mod === "nuevo") M.push({ titulo: "Módulo " + (M.length + 1), lecciones: [] });
        else if (t.dataset.mod === "borrar") { if (M[i].lecciones.length && !confirm("¿Eliminar el módulo con sus " + M[i].lecciones.length + " lecciones?")) return; M.splice(i, 1); }
        else { const k = t.dataset.mod === "subir" ? i - 1 : i + 1; [M[i], M[k]] = [M[k], M[i]]; }
        marcar(); return pintarEditor();
      }
      if (t.dataset.nueva) {
        const tipo = t.dataset.nueva, ls = ED.modulos[+t.dataset.i].lecciones;
        const l = { id: "", tipo, titulo: { lectura: "Nueva lectura", video: "Nuevo video", evaluacion: "Nueva evaluación", taller: "Nuevo taller" }[tipo], minutos: 10, contenido: "" };
        if (tipo === "evaluacion") { l.preguntas = [{ pregunta: "", opciones: ["", "", "", ""], correcta: 0, explicacion: "" }]; l.intentos = 0; }
        if (tipo === "video") l.video = "";
        ls.push(l); ED._abierta = t.dataset.i + "." + (ls.length - 1); marcar(); return pintarEditor();
      }
      if (t.dataset.lec) {
        const i = +t.dataset.i, j = +t.dataset.j, M = ED.modulos, ls = M[i].lecciones;
        if (t.dataset.lec === "borrar") { if (!confirm("¿Eliminar la lección «" + (ls[j].titulo || "") + "»?")) return; ls.splice(j, 1); }
        else if (t.dataset.lec === "subir") { if (j) [ls[j - 1], ls[j]] = [ls[j], ls[j - 1]]; else M[i - 1].lecciones.push(ls.shift()); }
        else { if (j < ls.length - 1) [ls[j + 1], ls[j]] = [ls[j], ls[j + 1]]; else M[i + 1].lecciones.unshift(ls.pop()); }
        marcar(); return pintarEditor();
      }
      if (t.dataset.q) {
        const l = obtener(ED, t.dataset.p); l.preguntas = l.preguntas || [];
        const k = +t.dataset.k2;
        if (t.dataset.q === "nueva") l.preguntas.push({ pregunta: "", opciones: ["", "", "", ""], correcta: 0, explicacion: "" });
        if (t.dataset.q === "borrar") l.preguntas.splice(k, 1);
        if (t.dataset.q === "op") l.preguntas[k].opciones.push("");
        if (t.dataset.q === "quitar-op") { const q = l.preguntas[k], z = +t.dataset.z; q.opciones.splice(z, 1); if (q.correcta >= q.opciones.length) q.correcta = 0; else if (q.correcta > z) q.correcta--; }
        marcar(); return pintarEditor();
      }
      const herr = t.closest(".adm-herr");
      if (herr) {
        const ta = herr.parentElement.querySelector("textarea"), vista = herr.parentElement.querySelector(".adm-vista");
        if (t.hasAttribute("data-vista")) { vista.hidden = !vista.hidden; vista.innerHTML = ta.value; t.textContent = vista.hidden ? "Vista previa" : "Ocultar vista previa"; return; }
        const sel = ta.value.slice(ta.selectionStart, ta.selectionEnd) || "texto";
        let ins = { b: `<b>${sel}</b>`, h3: `<h3>${sel}</h3>`, p: `<p>${sel}</p>`, ul: `<ul>\n  <li>${sel}</li>\n  <li></li>\n</ul>`, callout: `<div class="callout green">${sel}</div>` }[t.dataset.tag];
        if (t.dataset.tag === "a") { const u = prompt("Dirección del enlace (https://…)"); if (!u) return; ins = `<a href="${esc(u)}" target="_blank" rel="noopener">${sel}</a>`; }
        if (t.dataset.tag === "img") { const u = prompt("Dirección de la imagen (https://… o /campus-virtual/cursos/epp.jpg)"); if (!u) return; ins = `<figure class="figure"><img src="${esc(u)}" alt="${sel === "texto" ? "" : esc(sel)}"><figcaption></figcaption></figure>`; }
        ta.setRangeText(ins, ta.selectionStart, ta.selectionEnd, "end"); ta.dispatchEvent(new Event("input", { bubbles: true })); ta.focus();
      }
    });
  }
  async function guardarCurso(b) {
    const c = { ...ED }; delete c._abierta; const nuevo = c._id === "nuevo"; delete c._id;
    if (!c.titulo.trim()) return toast("El curso necesita un título.", "error");
    const vacias = leccionesDe(c).filter(l => l.tipo === "evaluacion" && (l.preguntas || []).some(q => !q.pregunta.trim() || q.opciones.filter(o => o.trim()).length < 2));
    if (vacias.length && !confirm(`Hay preguntas sin texto o con menos de 2 opciones en «${vacias[0].titulo}». Esas preguntas no se guardan. ¿Continuar?`)) return;
    cargando(b);
    try { const r = await api("curso_guardar", { curso: c }); edCambios = false; toast("Curso guardado."); await cargar(); ED = null; if (nuevo) S.ir("#/admin/cursos/" + r.curso.id); else vEditorCurso(r.curso.id); }
    catch (e) { listo(b); toast(e.message, "error"); }
  }
  async function borrarCurso() {
    if (!confirm("¿Eliminar el curso «" + ED.titulo + "» y todas sus lecciones?")) return;
    try { await api("curso_borrar", { id: ED._id }); ED = null; toast("Curso eliminado."); S.ir("#/admin/cursos"); } catch (e) { toast(e.message, "error"); }
  }
  window.addEventListener("beforeunload", e => { if (edCambios) { e.preventDefault(); e.returnValue = ""; } });
  window.addEventListener("hashchange", () => { if (ED && !location.hash.startsWith("#/admin/cursos/" + ED._id)) { if (edCambios) toast("Se descartaron cambios sin guardar del curso.", "info"); ED = null; edCambios = false; } });

  /* ---------- Talleres ---------- */
  function vTalleres() {
    const todos = vTalleres.todos;
    const lid2 = {}; D.cursos.forEach(c => leccionesDe(c).forEach(l => lid2[l.id] = { c, l }));
    const lista = D.talleres.filter(t => lid2[t.lid] && lid2[t.lid].l.tipo === "taller" && (todos || t.estado === "enviado")).sort((a, b) => b.actualizado.localeCompare(a.actualizado));
    marco("talleres", titulo("Talleres por revisar", `<button class="sarc-btn sarc-btn--suave sarc-btn--peq" id="t-todos">${todos ? "Ver solo pendientes" : "Ver todos"}</button>`) +
      (lista.length ? lista.map((t, i) => `<div class="adm-caja adm-taller"><div class="adm-taller__cab"><div><b>${esc(usr(t.uid).nombre || "?")}</b> · ${esc(lid2[t.lid].c.titulo)} › ${esc(lid2[t.lid].l.titulo)}<br><small>${new Date(t.actualizado).toLocaleString("es-CO")}</small></div>${chip({ enviado: "Por revisar", aprobado: "Aprobado", reprobado: "Devuelto" }[t.estado], { enviado: "aviso", aprobado: "ok", reprobado: "mal" }[t.estado])}</div>
        <div class="adm-respuesta">${esc(t.respuesta || "(sin texto)").replace(/\n/g, "<br>")}</div>${t.archivo ? `<p><button class="adm-btn" data-arch="${i}">Descargar adjunto: ${esc(t.archivo.nombre)}</button></p>` : ""}
        <form class="adm-form adm-linea" data-rev="${i}"><input name="comentario" placeholder="Comentario para el estudiante" value="${esc(t.comentario || "")}"><button class="adm-btn adm-btn--ok" name="e" value="aprobado">Aprobar</button><button class="adm-btn adm-btn--mal" name="e" value="reprobado">Devolver para corregir</button></form></div>`).join("")
        : `<div class="adm-caja"><p>No hay talleres ${todos ? "entregados" : "pendientes de revisión"}.</p></div>`));
    document.getElementById("t-todos").onclick = () => { vTalleres.todos = !todos; vTalleres(); };
    $app.querySelectorAll("[data-rev]").forEach(f => f.onsubmit = async e => { e.preventDefault(); const t = lista[+f.dataset.rev];
      try { await api("taller_revisar", { uid: t.uid, lid: t.lid, estado: e.submitter.value, comentario: f.comentario.value }); toast("Revisión guardada."); await cargar(); vTalleres(); } catch (err) { toast(err.message, "error"); } });
    $app.querySelectorAll("[data-arch]").forEach(b => b.onclick = async () => { const t = lista[+b.dataset.arch];
      try { const a = await api("archivo", { uid: t.uid, lid: t.lid }); const bytes = Uint8Array.from(atob(a.datos), c => c.charCodeAt(0)); guardarBlob(new Blob([bytes], { type: a.tipo || "application/octet-stream" }), a.nombre); } catch (e) { toast(e.message, "error"); } });
  }
  function guardarBlob(blob, nombre) { const a = document.createElement("a"); a.href = URL.createObjectURL(blob); a.download = nombre; document.body.appendChild(a); a.click(); setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 4000); }

  /* ---------- Certificados ---------- */
  const SIN_APROBAR = "El PDF se descarga cuando el certificado está aprobado: antes, el QR no lo encuentra.";
  function vCertificados() {
    const f = vCertificados.filtro || "";
    const lista = D.certificados.filter(k => !f || k.estado === f).sort((a, b) => (a.estado === "pendiente" ? -1 : 0) - (b.estado === "pendiente" ? -1 : 0) || String(b.creado).localeCompare(String(a.creado)));
    marco("certificados", titulo("Certificados", `<a class="sarc-btn sarc-btn--primario sarc-btn--peq" href="#/admin/certificado/nuevo">Nuevo certificado</a><a class="sarc-btn sarc-btn--suave sarc-btn--peq" href="#/admin/carga">Carga masiva (Excel)</a><button class="sarc-btn sarc-btn--suave sarc-btn--peq" id="exportar">Exportar a Excel (CSV)</button>`) + `
      <div class="adm-filtros">${[["", "Todos"], ["en_curso", "En curso"], ["pendiente", "Pendientes"], ["aprobado", "Aprobados"], ["anulado", "Anulados"]].map(([k, t]) => `<button class="adm-filtro ${k === f ? "is-actual" : ""}" data-f="${k}">${t} (${D.certificados.filter(x => !k || x.estado === k).length})</button>`).join("")}
      <input type="search" id="buscar-k" class="adm-buscar" placeholder="Buscar por código, documento, nombre o empresa"></div>
      <div class="adm-tabla-envoltura"><table class="adm-tabla" id="tabla-k"><thead><tr><th>Código</th><th>Nombre</th><th>Documento</th><th>Curso</th><th>Activación</th><th>Vence</th><th>Origen</th><th>Estado</th><th></th></tr></thead><tbody>
      ${lista.map(k => `<tr data-txt="${esc((k.codigo + " " + k.numero_documento + " " + k.nombre_completo + " " + k.empresa).toLowerCase())}"><td><b>${esc(k.codigo)}</b></td><td>${esc(k.nombre_completo)}</td><td>${esc(k.tipo_documento + " " + k.numero_documento)}</td><td>${esc(k.curso)} ${esc(k.codigo_curso || "")}</td><td>${dmy(k.fecha_expedicion)}</td><td>${dmy(k.fecha_vencimiento) || "—"}</td><td><small>${esc(k.origen || "")}</small></td><td>${chipCert(k.estado)}${k.estado !== "anulado" && faltan(k).length ? `<br><small class="adm-falta__txt">Falta: ${faltan(k).map(x => x[1]).join(", ")}</small>` : ""}</td>
        <td class="adm-nowrap"><a class="adm-btn ${k.estado === "pendiente" ? "adm-btn--ok" : ""}" href="#/admin/certificado/${k.id}">${k.estado === "pendiente" ? "Revisar y aprobar" : "Editar"}</a><button class="adm-btn" data-pdf="${k.id}">PDF</button></td></tr>`).join("") || '<tr><td colspan="9">Sin certificados.</td></tr>'}</tbody></table></div>`);
    $app.querySelectorAll("[data-f]").forEach(b => b.onclick = () => { vCertificados.filtro = b.dataset.f; vCertificados(); });
    document.getElementById("buscar-k").oninput = e => { const q = e.target.value.toLowerCase().trim(); $app.querySelectorAll("#tabla-k tbody tr[data-txt]").forEach(tr => tr.hidden = q && !tr.dataset.txt.includes(q)); };
    $app.querySelectorAll("[data-pdf]").forEach(b => b.onclick = async () => { const k = D.certificados.find(k => k.id === b.dataset.pdf); if (k.estado !== "aprobado") return toast(SIN_APROBAR, "error"); cargando(b); try { await window.SARCert.descargar(k); } catch (e) { toast(e.message, "error"); } listo(b); });
    document.getElementById("exportar").onclick = () => {
      const cols = ["codigo", "estado", ...CAMPOS.map(c => c[0]).filter(c => c !== "codigo"), "correo", "origen"];
      const csv = "﻿" + cols.join(";") + "\n" + D.certificados.map(k => cols.map(c => `"${String(k[c] ?? "").replace(/"/g, '""')}"`).join(";")).join("\n");
      guardarBlob(new Blob([csv], { type: "text/csv;charset=utf-8" }), "certificados_" + S.hoy() + ".csv");
    };
  }

  function vCertForm(id) {
    const nuevo = id === "nuevo";
    const k = nuevo ? { estado: "aprobado", origen: "manual", tipo_formacion: "otro" } : D.certificados.find(x => x.id === id);
    const L = window.SARLugar;
    if (k && !k.tipo_formacion) k.tipo_formacion = L.tipoPorTexto((k.programa || "") + " " + (k.curso || ""));
    if (!k) return marco("certificados", titulo("Certificado no encontrado"));
    const est = k.uid ? usr(k.uid) : null, vigencia = parseInt(D.ajustes.vigencia, 10) || 0;
    const campo = ([c, t]) => {
      let input;
      if (c === "tipo_documento") input = `<select data-campo="${c}" name="${c}"><option value="">— Sin dato —</option>${Object.entries(S.TIPOS_DOC).map(([x, n]) => `<option value="${x}" ${x === k[c] ? "selected" : ""}>${x} · ${n}</option>`).join("")}</select>`;
      else if (c.startsWith("fecha")) input = `<input type="date" data-campo="${c}" name="${c}" value="${esc(k[c] || "")}">` + (c === "fecha_vencimiento" && vigencia ? `<button type="button" class="adm-btn" id="c-vence">Calcular: ${vigencia} meses</button>` : "");
      else input = `<input data-campo="${c}" name="${c}" value="${esc(k[c] || "")}" ${c === "codigo" && nuevo ? 'placeholder="Automático (siguiente consecutivo)"' : ""}>`;
      const vacio = !nuevo && k.estado !== "anulado" && CLAVE_CERT[c] && !String(k[c] ?? "").trim();
      return `<div class="adm-amarillo ${["nombre_completo", "curso", "empresa", "mintrabajo", "programa", "ciudad"].includes(c) ? "adm-col2" : ""} ${vacio ? "adm-falta" : ""}"><label>${t}${vacio ? ' <span class="adm-falta__txt">· en blanco</span>' : ""}</label>${input}</div>`;
    };
    marco("certificados", titulo(nuevo ? "Nuevo certificado" : "Certificado " + esc(k.codigo) + " " + chipCert(k.estado), `<a class="sarc-btn sarc-btn--suave sarc-btn--peq" href="#/admin/certificados">← Certificados</a>`) + `
      ${!nuevo && k.estado !== "anulado" && faltan(k).length ? `<div class="sarc-aviso sarc-aviso--error"><b>Casillas en blanco:</b> ${faltan(k).map(x => x[1]).join(", ")}. Si tiene el dato, complételo; si no, saldrá en blanco en el diploma.</div>` : ""}
      ${k.estado === "en_curso" ? `<div class="sarc-aviso sarc-aviso--info">Certificado creado automáticamente al inscribir al estudiante, con los datos de su inscripción. Pasará a «pendiente» cuando termine el curso; puede corregir los datos desde ya.</div>` : ""}
      ${k.uid && k.curso_id && ["en_curso", "pendiente"].includes(k.estado) ? `<p class="sarc-mini adm-auto">Los datos se toman de la inscripción y se actualizan si cambian la cuenta del estudiante o su empresa. Lo que usted edite aquí se conserva${(k.editados || []).length ? ` (editado a mano: <b>${(k.editados || []).map(c => esc((CAMPOS.find(x => x[0] === c) || [c, c])[1])).join(", ")}</b>)` : ""}.</p>` : ""}
      ${k.estado === "pendiente" ? `<div class="sarc-aviso sarc-aviso--info">Solicitud creada automáticamente al completar el curso${k.nota != null ? " con nota " + k.nota + " %" : ""}. Revise los datos (empresa, NIT, ARL, sector, código del curso, horas) y apruebe para habilitar la descarga y la verificación por QR.</div>` : ""}
      <div class="adm-cert"><form class="adm-caja adm-form adm-grid" id="f-cert"><p class="adm-col2 sarc-mini">Los campos corresponden a los <b>recuadros amarillos</b> del formato institucional. El diseño del certificado no cambia.</p>
        <div class="adm-col2 adm-amarillo"><label>Tipo de formación (define el radicado MinTrabajo)</label><select data-campo="tipo_formacion" name="tipo_formacion">${Object.entries(window.SARP_RES.tipos).map(([x, n]) => `<option value="${x}" ${x === k.tipo_formacion ? "selected" : ""}>${esc(n)}</option>`).join("")}</select></div>
        <div class="adm-col2 adm-amarillo"><label>Departamento y municipio del estudiante</label><div class="sar-lugar"><select data-campo="departamento" name="departamento" data-sar-depto aria-label="Departamento"><option value="">— Departamento —</option>${L.deptos().map(d => `<option value="${d.codigo}" ${d.codigo === k.departamento ? "selected" : ""}>${esc(d.nombre)}</option>`).join("")}</select><select data-campo="municipio" name="municipio" data-sar-municipio data-valor="${esc(k.municipio || "")}" aria-label="Municipio"></select></div></div>
        <div class="adm-col2 adm-amarillo"><label>Resolución MinTrabajo</label><select data-campo="resolucion" name="resolucion">${L.opcionesResolucion(window.SARP_RES, String(k.resolucion || "").startsWith("m:") ? k.resolucion.slice(2) : "")}</select><small>Déjela en «Automática» (se elige por el curso, el área o el tipo) o elija una a mano. Se administran en <a href="#/admin/resoluciones">Resoluciones</a>.</small></div>
        <div class="adm-col2"><div id="c-radicado"></div></div>
        ${CAMPOS.map(campo).join("")}
        ${est && est.id ? `<p class="adm-col2 sarc-mini">Estudiante del campus: <a href="#/admin/estudiantes/${est.id}">${esc(est.nombre)}</a> · ${esc(est.correo || "")}</p>` : ""}
        <div class="adm-col2 adm-botones">${k.estado !== "aprobado" ? '<button class="sarc-btn sarc-btn--primario sarc-btn--peq" name="estado" value="aprobado">Guardar y aprobar</button>' : '<button class="sarc-btn sarc-btn--primario sarc-btn--peq" name="estado" value="aprobado">Guardar</button>'}
          ${!nuevo && ["en_curso", "pendiente"].includes(k.estado) ? `<button class="adm-btn" name="estado" value="${k.estado}">Guardar sin aprobar</button>` : ""}
          ${!nuevo && k.uid && k.curso_id && ["en_curso", "pendiente"].includes(k.estado) && (k.editados || []).length ? '<button class="adm-btn" name="estado" value="resincronizar">Volver a tomar los datos de la inscripción</button>' : ""}
          ${!nuevo && k.estado === "aprobado" ? '<button class="adm-btn" name="estado" value="pendiente">Volver a pendiente</button>' : ""}${nuevo ? '<button class="adm-btn" name="estado" value="pendiente">Guardar como pendiente</button>' : ""}
          ${!nuevo && k.estado !== "anulado" ? '<button class="adm-btn adm-btn--mal" name="estado" value="anulado">Anular</button>' : ""}
          <button type="button" class="adm-btn" id="c-pdf">Descargar PDF</button>${!nuevo ? '<button type="button" class="adm-btn adm-btn--mal" id="c-borrar">Eliminar</button>' : ""}</div></form>
      <div class="adm-caja adm-prev"><h2>Vista previa <small>(se actualiza al escribir)</small></h2><iframe id="c-prev" title="Vista previa del certificado"></iframe><p class="sarc-mini"><a href="#" id="c-abrir">Abrir la vista previa en otra pestaña</a> · El QR abre <code>${esc(window.SARP_CERT.verificar)}?codigo=…</code></p></div></div>`);
    const f = document.getElementById("f-cert"), marcoPrev = document.getElementById("c-prev");
    L.enlazar(f);
    const rad = L.enlazarCertificado(f, document.getElementById("c-radicado"), { bloquear: false });
    const faltaDepto = () => !!(rad && rad.error() && !f.departamento.value);
    const leer = () => { const r = {}; f.querySelectorAll("[data-campo]").forEach(i => r[i.dataset.campo] = i.value); if (!r.codigo) r.codigo = nuevo ? siguienteCodigo() : k.codigo; if (faltaDepto()) r.mintrabajo = r.ciudad = ""; return r; };
    let sucio = nuevo;
    let url = null, tm = null;
    const pintarPrev = async () => { try { const blob = window.SARCert.pdf(leer(), await window.SARCert.cargarFondo()).output("blob"); if (url) URL.revokeObjectURL(url); url = URL.createObjectURL(blob); verPdf(marcoPrev, url); } catch (e) { console.error(e); } };
    // El tipo de formación sigue al nombre del curso mientras no se elija a mano.
    let tipoAMano = !nuevo;
    f.tipo_formacion.addEventListener("change", e => {
      if (e.isTrusted) tipoAMano = true;
      // El programa que puso otra resolución no se queda si ya no corresponde.
      const { res } = L.resolucionPara(window.SARP_RES, f.tipo_formacion.value, f.departamento.value, { curso: f.curso.value, resolucion: f.resolucion.value });
      if (!res && window.SARP_RES.resoluciones.some(r => r.programa && r.programa === f.programa.value)) f.programa.value = "";
    });
    f.curso.addEventListener("input", () => {
      const t = L.tipoPorTexto(f.curso.value); if (tipoAMano || t === f.tipo_formacion.value) return;
      f.tipo_formacion.value = t; f.tipo_formacion.dispatchEvent(new Event("change"));
    });
    const bv = document.getElementById("c-vence");
    if (bv) bv.onclick = () => { if (!f.fecha_expedicion.value) return toast("Escriba primero la fecha de activación.", "error"); f.fecha_vencimiento.value = sumarMeses(f.fecha_expedicion.value, vigencia); f.dispatchEvent(new Event("input")); };
    f.addEventListener("input", () => { sucio = true; clearTimeout(tm); tm = setTimeout(pintarPrev, 450); });
    pintarPrev();
    document.getElementById("c-abrir").onclick = e => { e.preventDefault(); if (url) window.open(url, "_blank"); };
    document.getElementById("c-pdf").onclick = () => { if (sucio) return toast("Guarde primero: así el PDF y lo que muestra el QR son iguales.", "error"); if (k.estado !== "aprobado") return toast(SIN_APROBAR, "error"); window.SARCert.descargar(k).catch(e => toast(e.message, "error")); };
    const bb = document.getElementById("c-borrar");
    if (bb) bb.onclick = async () => { if (!confirm("¿Eliminar el certificado " + k.codigo + "? Ya no se podrá verificar.")) return; await api("cert_borrar", { id }); toast("Eliminado."); S.ir("#/admin/certificados"); };
    f.onsubmit = async e => {
      e.preventDefault(); const b = e.submitter; const estado = b.value;
      if (estado !== "anulado" && rad && rad.error()) {
        if (!faltaDepto()) return toast(rad.error(), "error");
        if (!confirm(rad.error() + "\n\n¿Guardar con el código MINTRABAJO y la ciudad en blanco?")) return;
      }
      if (estado === "anulado" && !confirm("El certificado anulado aparece como ANULADO al verificar el QR. ¿Continuar?")) return;
      if (estado === "resincronizar") {
        if (!confirm("¿Descartar lo editado a mano y volver a tomar los datos de la inscripción?")) return;
        cargando(b); try { await api("cert_guardar", { id, estado }); toast("Se volvieron a tomar los datos de la inscripción."); await cargar(); vCertForm(id); } catch (err) { listo(b); toast(err.message, "error"); }
        return;
      }
      cargando(b); const datos = leer(); if (nuevo && !f.codigo.value) datos.codigo = "";
      datos.resolucion_elegida = datos.resolucion || ""; delete datos.resolucion;
      try { const r = await api("cert_guardar", { id: nuevo ? "" : id, estado, datos }); toast(`Certificado ${r.codigo} guardado (${(EST_CERT[estado] || estado).toLowerCase()}).`); await cargar(); S.ir("#/admin/certificados"); }
      catch (err) { listo(b); toast(err.message, "error"); }
    };
  }
  function sumarMeses(ymd, n) { const [y, m, d] = ymd.split("-").map(Number), u = new Date(Date.UTC(y, m + n, 0)).getUTCDate(); return new Date(Date.UTC(y, m - 1 + n, Math.min(d, u))).toISOString().slice(0, 10); }
  // Muestra el PDF en el marco; si el navegador no muestra PDF dentro de la página (celulares), ofrece abrirlo.
  function verPdf(marco, url) {
    if (navigator.pdfViewerEnabled === false) {
      marco.hidden = true;
      let a = marco.parentElement.querySelector(".adm-abrir-pdf");
      if (!a) { a = document.createElement("a"); a.className = "sarc-btn sarc-btn--suave adm-abrir-pdf"; a.target = "_blank"; a.textContent = "Abrir la vista previa del certificado (PDF)"; marco.after(a); }
      a.href = url; return;
    }
    marco.src = url + "#toolbar=0&view=Fit";
  }
  function siguienteCodigo() { const p = D.ajustes.pref || "SAR", re = new RegExp("^" + p + "(\\d+)$"); return p + (Math.max(9999, ...D.certificados.map(k => { const m = String(k.codigo).match(re); return m ? +m[1] : 0; })) + 1); }

  /* ---------- Carga masiva desde Excel (misma lógica que carga.js del plugin) ---------- */
  const cargarScript = src => new Promise((ok, no) => { if (document.querySelector(`script[src="${src}"]`)) return ok(); const s = document.createElement("script"); s.src = src; s.onload = ok; s.onerror = () => no(new Error("No se pudo cargar " + src)); document.body.appendChild(s); });
  async function vCarga() {
    marco("carga", titulo("Carga masiva de certificados", `<a class="sarc-btn sarc-btn--suave sarc-btn--peq" href="plantilla-carga-certificados.xlsx" download>Descargar plantilla de Excel</a>`) + `
      <div class="adm-caja adm-form"><ol class="adm-pasos"><li>Descargue la plantilla y llene una fila por certificado (también sirve el archivo exportado de la plataforma anterior).</li><li>Suba el archivo: se revisa fila por fila antes de guardar.</li><li>Genere: se guardan los certificados (verificables por QR) y, si quiere, se descarga un ZIP con los PDF.</li></ol>
        <label for="sar-xls"><b>Archivo de Excel (.xlsx, .xls o .csv)</b></label><input type="file" id="sar-xls" accept=".xlsx,.xls,.csv">
        <div class="adm-opciones"><label class="sarc-check"><input type="checkbox" id="sar-aprobar" checked> Aprobar de una vez (quedan verificables por QR)</label>
        <label class="sarc-check"><input type="checkbox" id="sar-upd"> Actualizar los que ya existen (mismo código)</label>
        <label class="sarc-check"><input type="checkbox" id="sar-vence"> Calcular el vencimiento cuando venga vacío (${esc(D.ajustes.vigencia)} meses)</label>
        <label class="sarc-check"><input type="checkbox" id="sar-pdf" checked> Descargar ZIP con los PDF</label></div>
        <p id="sar-summary" class="adm-resumen"></p><p><button class="sarc-btn sarc-btn--primario" id="sar-gen" disabled>Guardar y generar certificados</button> <span id="sar-status" class="sarc-mini"></span></p></div>
      <div class="adm-apilado"><div class="adm-caja adm-tabla-envoltura"><h2>Revisión de filas</h2><table class="adm-tabla adm-tabla--peq" id="sar-tbl"><tbody><tr><td>Suba un archivo para ver la revisión.</td></tr></tbody></table></div>
      <div class="adm-caja adm-prev"><h2>Vista previa (primera fila válida)</h2><iframe id="sar-prev" title="Vista previa"></iframe></div></div>`);
    try { await Promise.all([cargarScript("vendor/xlsx.full.min.js"), cargarScript("vendor/jszip.min.js")]); } catch (e) { return toast(e.message, "error"); }
    iniciarCarga();
  }
  function iniciarCarga() {
    const AJ = D.ajustes, C = window.SARCert, $ = i => document.getElementById(i);
    const norm = s => String(s == null ? "" : s).normalize("NFC").replace(/\s+/g, " ").trim();
    const key = h => norm(h).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[^a-z0-9]+/g, "_").replace(/^_|_$/g, "");
    const pad = n => String(n).padStart(2, "0"), ymd = d => d ? `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}` : "";
    const status = t => { $("sar-status").textContent = t; };
    const REQ = ["nombre_completo", "numero_documento", "curso", "fecha_expedicion"];
    const COLS = ["codigo", "nombre_completo", "tipo_documento", "numero_documento", "programa", "curso", "codigo_curso", "intensidad_horas", "fecha_expedicion", "fecha_vencimiento", "ciudad", "empresa", "nit_empresa", "arl", "sector", "correo", "origen", "mintrabajo", "tipo_formacion", "departamento", "municipio"];
    const ALIAS = { nombre: "nombre_completo", nombres_y_apellidos: "nombre_completo", estudiante: "nombre_completo", nombre_estudiante: "nombre_completo", documento: "numero_documento", cedula: "numero_documento", identificacion: "numero_documento", numero_identificacion: "numero_documento", no_documento: "numero_documento", tipo_doc: "tipo_documento", tipo_identificacion: "tipo_documento", programa_de_formacion: "programa", nombre_curso: "curso", curso_aprobado: "curso", codigo_del_curso: "codigo_curso", consecutivo: "codigo_curso", horas: "intensidad_horas", intensidad: "intensidad_horas", fecha_activacion: "fecha_expedicion", fecha: "fecha_expedicion", fecha_certificacion: "fecha_expedicion", fecha_inicio: "fecha_expedicion", vence: "fecha_vencimiento", fecha_vence: "fecha_vencimiento", vencimiento: "fecha_vencimiento", nit: "nit_empresa", nit_de_la_empresa: "nit_empresa", razon_social: "empresa", email: "correo", codigo_verificacion: "codigo", certificado: "codigo", codigo_mintrabajo: "mintrabajo", mintrabajo_codigo: "mintrabajo", tipo: "tipo_formacion", tipo_de_formacion: "tipo_formacion", depto: "departamento", departamento_estudiante: "departamento", ciudad_municipio: "municipio", municipio_estudiante: "municipio" };
    let rows = [], missing = [];
    const mk = (y, mo, d) => { const x = new Date(y, mo - 1, d); return x.getFullYear() === y && x.getMonth() === mo - 1 && x.getDate() === d && y > 1990 && y < 2100 ? x : null; };
    function parseDate(v) {
      if (v instanceof Date && !isNaN(v)) return new Date(v.getFullYear(), v.getMonth(), v.getDate());
      if (typeof v === "number") { const d = XLSX.SSF.parse_date_code(v); return d ? new Date(d.y, d.m - 1, d.d) : null; }
      const s = norm(v); let m = s.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/); if (m) return mk(+m[3], +m[2], +m[1]);
      m = s.match(/^(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})/); return m ? mk(+m[1], +m[2], +m[3]) : null;
    }
    const masMeses = (d, n) => { const x = new Date(d.getFullYear(), d.getMonth() + n, d.getDate()); if (x.getDate() !== d.getDate()) x.setDate(0); return x; };
    $("sar-xls").addEventListener("change", async e => {
      const f = e.target.files[0]; if (!f) return;
      try {
        const wb = XLSX.read(await f.arrayBuffer(), { type: "array", cellDates: true, codepage: 65001 });
        const raw = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { defval: "", raw: true });
        const header = raw.length ? Object.keys(raw[0]).map(h => ALIAS[key(h)] || key(h)) : [];
        missing = REQ.filter(c => !header.includes(c));
        rows = raw.map((o, i) => { const r = { _fila: i + 2 }; for (const k in o) { const kk = ALIAS[key(k)] || key(k); if (r[kk] === undefined || r[kk] === "") r[kk] = o[k]; } return r; }).filter(r => COLS.some(c => norm(r[c]) !== ""));
        validar();
      } catch (err) { $("sar-summary").innerHTML = '<span class="adm-mal">No se pudo leer el archivo: ' + esc(err.message) + "</span>"; }
    });
    function validar() {
      const seen = new Map(), codigos = new Set(D.certificados.map(k => k.codigo)); let nOk = 0, nBad = 0, nWarn = 0; const vig = parseInt(AJ.vigencia, 10) || 0;
      rows.forEach(r => {
        r.err = []; r.warn = [];
        for (const c of ["nombre_completo", "programa", "curso", "codigo_curso", "ciudad", "empresa", "nit_empresa", "arl", "sector", "correo", "intensidad_horas", "mintrabajo"]) r[c] = norm(r[c]);
        r.tipo_documento = norm(r.tipo_documento).toUpperCase().replace(/[^A-Z]/g, "");
        r.numero_documento = String(r.numero_documento == null ? "" : r.numero_documento).replace(/[.\s,]/g, "").trim();
        r.codigo = norm(r.codigo).toUpperCase().replace(/[^A-Z0-9\-]/g, "");
        if (!r.nombre_completo) r.err.push("Falta el nombre");
        if (!r.curso) r.err.push("Falta el curso");
        if (!r.numero_documento) r.err.push("Falta el documento"); else if (!/^[0-9A-Za-z]{4,15}$/.test(r.numero_documento)) r.err.push("Documento con caracteres inválidos");
        if (r.tipo_documento && !C.TIPOS[r.tipo_documento]) r.err.push("Tipo de documento desconocido: " + r.tipo_documento);
        r.fecha = parseDate(r.fecha_expedicion); if (!r.fecha) r.err.push("Fecha de expedición inválida");
        const fv = r.fecha_vencimiento; r.vence = norm(fv) || fv instanceof Date || typeof fv === "number" ? parseDate(fv) : null;
        if (norm(fv) && !r.vence) r.err.push("Fecha de vencimiento inválida");
        if (!r.vence && r.fecha && vig && !norm(fv) && $("sar-vence").checked) { r.vence = masMeses(r.fecha, vig); r.warn.push(`Vence calculado (+${vig} meses)`); }
        const blanco = [["tipo_documento", "tipo de documento"], ["programa", "programa"], ["intensidad_horas", "horas"], ["empresa", "empresa"], ["nit_empresa", "NIT"], ["arl", "ARL"], ["sector", "sector"]].filter(([c]) => !r[c]).map(x => x[1]);
        if (!r.vence && !norm(fv)) blanco.push("vencimiento");
        const migr = norm(r.origen).toLowerCase() === "migracion";
        if (r.vence && r.fecha && r.vence < r.fecha) (migr ? r.warn : r.err).push("Vence antes de la expedición");
        if (/Ã|Â|�/.test(r.nombre_completo + r.curso + r.empresa)) r.err.push("Tildes dañadas (guarde como .xlsx o CSV UTF-8)");
        if (r.intensidad_horas && !/^\d{1,4}$/.test(r.intensidad_horas)) r.warn.push("Horas no numéricas");
        { const L = window.SARLugar, tt = L.deptoCodigo ? norm(r.tipo_formacion).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/\s+/g, "_") : "";
          r.tipo = window.SARP_RES.tipos[tt] ? tt : L.tipoPorTexto(norm(r.tipo_formacion) + " " + (r.programa || "") + " " + r.curso);
          r.dep = L.deptoCodigo(norm(r.departamento)); r.mun = r.dep ? L.municipioCodigo(r.dep, norm(r.municipio)) : "";
          if (norm(r.departamento) && !r.dep) r.err.push("Departamento desconocido: " + norm(r.departamento));
          if (norm(r.municipio) && r.dep && !r.mun) r.warn.push("Municipio no encontrado: " + norm(r.municipio));
          // Columna opcional «resolucion» (código, nombre o número); vacía = automática por curso, área o tipo.
          const rt = norm(r.resolucion), nn = t => String(t || "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().replace(/\s+/g, " ").trim();
          r.resElegida = ""; if (rt) { const z = window.SARP_RES.resoluciones.find(q => q.id === rt.toLowerCase() || nn(q.nombre) === nn(rt) || q.radicado.replace(/\s+/g, "") === rt.replace(/\s+/g, "")); if (z) r.resElegida = z.id; else r.err.push("No existe la resolución: " + rt); }
          const x = migr && !r.resElegida && !r.dep ? { res: null } : L.resolucionPara(window.SARP_RES, r.tipo, r.dep, { curso: r.curso, resolucion: r.resElegida }); r.res = x.res || null;
          if (x.error) (migr || !r.dep ? r.warn : r.err).push(x.error);
          if (!r.res && !r.mintrabajo) blanco.push("código MINTRABAJO"); if (!r.res && !r.ciudad) blanco.push("ciudad"); }
        if (blanco.length) r.warn.push("Quedan en blanco: " + blanco.join(", "));
        if (r.codigo && codigos.has(r.codigo)) r.warn.push($("sar-upd").checked ? "Ya existe: se actualizará" : "Ya existe: se omitirá");
        const k = r.codigo || r.numero_documento + "|" + r.curso.toLowerCase() + "|" + ymd(r.fecha);
        if (seen.has(k)) r.err.push("Duplicado con fila " + seen.get(k)); else seen.set(k, r._fila);
        r.err.length ? nBad++ : r.warn.length ? nWarn++ : nOk++;
      });
      $("sar-tbl").innerHTML = "<thead><tr><th>Fila</th><th>Estado</th><th>Nombre</th><th>Documento</th><th>Curso</th><th>Horas</th><th>Expedición</th><th>Vence</th><th>Empresa</th><th>Radicado</th><th>Observaciones</th></tr></thead><tbody>" + rows.map(r =>
        `<tr><td>${r._fila}</td><td>${r.err.length ? '<span class="adm-mal">Error</span>' : r.warn.length ? '<span class="adm-aviso">Revisar</span>' : '<span class="adm-ok">Listo</span>'}</td><td>${esc(r.nombre_completo)}</td><td>${esc(r.tipo_documento + " " + r.numero_documento)}</td><td>${esc(r.curso)} ${esc(r.codigo_curso)}</td><td>${esc(r.intensidad_horas)}</td><td>${r.fecha ? r.fecha.toLocaleDateString("es-CO") : "—"}</td><td>${r.vence ? r.vence.toLocaleDateString("es-CO") : "—"}</td><td>${esc(r.empresa)}</td><td>${r.res ? esc(r.res.sede) : "—"}</td><td>${esc([...r.err, ...r.warn].join("; "))}</td></tr>`).join("") + "</tbody>";
      $("sar-summary").innerHTML = missing.length ? `<span class="adm-mal">Faltan columnas obligatorias: ${missing.join(", ")}. Use la plantilla.</span>` : `${rows.length} filas: <span class="adm-ok">${nOk} listas</span>, <span class="adm-aviso">${nWarn} para revisar</span>, <span class="adm-mal">${nBad} con error</span>. Solo se procesan las que no tienen error.`;
      const ok = !missing.length && rows.some(r => !r.err.length); $("sar-gen").disabled = !ok;
      vista(ok ? rows.find(r => !r.err.length) : null);
    }
    for (const i of ["sar-upd", "sar-vence"]) $(i).addEventListener("change", () => rows.length && validar());
    // Asigna los códigos consecutivos que se guardarán, para que el PDF lleve el mismo código que verifica el QR.
    function asignarCodigos(good) {
      const p = AJ.pref || "SAR", re = new RegExp("^" + p + "(\\d+)$"); let n = Math.max(9999, ...D.certificados.map(k => { const m = String(k.codigo).match(re); return m ? +m[1] : 0; }), ...good.map(r => { const m = String(r.codigo).match(re); return m ? +m[1] : 0; }));
      for (const r of good) if (!r.codigo) r.codigo = p + (++n);
    }
    const registro = r => ({ codigo: r.codigo, tipo_documento: r.tipo_documento, numero_documento: r.numero_documento, nombre_completo: r.nombre_completo, programa: r.programa, curso: r.curso, codigo_curso: r.codigo_curso, intensidad_horas: r.intensidad_horas, fecha_expedicion: ymd(r.fecha), fecha_vencimiento: ymd(r.vence), ciudad: r.ciudad, empresa: r.empresa, nit_empresa: r.nit_empresa, arl: r.arl, sector: r.sector, correo: r.correo, origen: norm(r.origen) === "migracion" ? "migracion" : "excel", mintrabajo: r.res ? r.res.impreso : r.mintrabajo, tipo_formacion: r.tipo, departamento: r.dep, municipio: r.mun, resolucion: r.resElegida || "", ...(r.res ? { ciudad: r.res.sede } : {}) });
    let prevUrl = null;
    async function vista(r) { const f = $("sar-prev"); if (prevUrl) URL.revokeObjectURL(prevUrl); if (!r) return f.removeAttribute("src"); const x = registro(r); if (!x.codigo) x.codigo = "(se asigna al guardar)"; prevUrl = URL.createObjectURL(C.pdf(x, await C.cargarFondo()).output("blob")); verPdf(f, prevUrl); }
    $("sar-gen").addEventListener("click", async () => {
      const good = rows.filter(r => !r.err.length), pdf = $("sar-pdf").checked, b = $("sar-gen");
      if (pdf && good.length > 300 && !confirm(`Va a generar ${good.length} PDF en este navegador; puede tardar varios minutos. ¿Continuar?`)) return;
      cargando(b);
      try {
        asignarCodigos(good);
        const t = { nuevos: 0, existentes: 0, actualizados: 0, errores: [] };
        for (let i = 0; i < good.length; i += 200) {
          status(`Guardando ${Math.min(i + 200, good.length)} de ${good.length}…`);
          const r = await api("certs_lote", { aprobar: $("sar-aprobar").checked, actualizar: $("sar-upd").checked, filas: good.slice(i, i + 200).map(registro) });
          t.nuevos += r.nuevos; t.existentes += r.existentes; t.actualizados += r.actualizados; t.errores.push(...r.errores);
        }
        let msg = `Guardados: ${t.nuevos} nuevos, ${t.existentes} ya existían${t.actualizados ? `, ${t.actualizados} actualizados` : ""}${t.errores.length ? `, ${t.errores.length} rechazados (${t.errores.slice(0, 5).join(", ")})` : ""}. `;
        await cargar();
        // Los PDF salen de lo que quedó guardado y aprobado, no del Excel: así coinciden con lo que muestra el QR.
        const cods = new Set(good.map(r => r.codigo)), listos = D.certificados.filter(k => cods.has(k.codigo) && k.estado === "aprobado");
        if (pdf && listos.length) {
          const zip = new JSZip(), fondo = await C.cargarFondo();
          for (let i = 0; i < listos.length; i++) { const r = listos[i]; zip.file(C.nombreArchivo(r), C.pdf(r, fondo).output("arraybuffer")); if (i % 10 === 0) { status(`Generando PDF ${i + 1} de ${listos.length}…`); await new Promise(ok => setTimeout(ok)); } }
          const cols = ["codigo", "tipo_documento", "numero_documento", "nombre_completo", "programa", "curso", "codigo_curso", "intensidad_horas", "fecha_expedicion", "fecha_vencimiento", "empresa"];
          zip.file("registro_codigos.csv", "﻿" + cols.join(";") + "\n" + listos.map(x => { return cols.map(c => `"${String(x[c] ?? "").replace(/"/g, '""')}"`).join(";"); }).join("\n"));
          status("Comprimiendo…"); guardarBlob(await zip.generateAsync({ type: "blob" }), `certificados_${ymd(new Date())}.zip`);
          msg += `${listos.length} PDF generados.`;
        }
        if (pdf && !listos.length) msg += "Los PDF se descargan cuando los certificados estén aprobados.";
        status(msg); toast("Carga terminada.");
      } catch (e) { status("No se completó: " + e.message); toast(e.message, "error"); }
      listo(b);
    });
  }

  /* ---------- Resoluciones MinTrabajo ---------- */
  const TIPOS_RES = () => Object.entries(window.SARP_RES.tipos).filter(([k]) => k !== "otro");
  function alcance(r) {
    const R = window.SARP_RES, p = [];
    if (r.cursos.length) p.push("Cursos: " + r.cursos.map(id => (R.cursos.find(c => String(c.id) === String(id)) || {}).titulo).filter(Boolean).join(", "));
    if (r.areas.length) p.push("Áreas: " + r.areas.join(", "));
    if (r.tipo) p.push("Tipo: " + R.tipos[r.tipo]);
    return p.join(" · ") || "Solo cuando se elige a mano";
  }
  function vResoluciones() {
    const L = window.SARLugar, R = window.SARP_RES;
    marco("resoluciones", titulo("Resoluciones MinTrabajo", `<a class="sarc-btn sarc-btn--primario sarc-btn--peq" href="#/admin/resoluciones/nueva">+ Agregar resolución</a>`) + `
      <div class="adm-caja"><p>Cada certificado toma solo su radicado en este orden: <b>1)</b> la resolución elegida a mano en el certificado, <b>2)</b> la asignada al <b>curso</b>, <b>3)</b> la asignada al <b>área</b> del curso, <b>4)</b> la del <b>tipo de formación</b>. Siempre se respeta el departamento donde aplica.</p></div>
      <div class="adm-tabla-envoltura"><table class="adm-tabla"><thead><tr><th>Resolución</th><th>Radicado</th><th>Sede</th><th>Se aplica a</th><th>Departamentos</th><th>Estado</th><th></th></tr></thead><tbody>
      ${R.resoluciones.map(r => `<tr><td><b>${esc(r.nombre)}</b>${r.programa ? `<br><small>${esc(r.programa)}</small>` : ""}</td><td>${esc(r.radicado)}<br><small><code>${esc(r.impreso)}</code></small></td><td>${esc(r.sede)}</td><td><small>${esc(alcance(r))}</small></td>
        <td><small>${esc(r.deptos.length ? r.deptos.map(L.nombreDepto).join(", ") : "Todo el país")}</small></td><td>${r.activa ? chip("Activa", "ok") : chip("Inactiva", "mal")}</td><td><a class="adm-btn" href="#/admin/resoluciones/${esc(r.id)}">Editar</a></td></tr>`).join("") || '<tr><td colspan="7">No hay resoluciones.</td></tr>'}</tbody></table></div>`);
  }
  function vResolucion(id) {
    const L = window.SARLugar, R = window.SARP_RES, nueva = id === "nueva";
    const r = nueva ? { nombre: "", radicado: "", sede: "", programa: "", tipo: "", deptos: [], cursos: [], areas: [], activa: true } : R.resoluciones.find(x => x.id === id);
    if (!r) return marco("resoluciones", titulo("Resolución no encontrada"));
    const porArea = {}; R.cursos.forEach(c => (porArea[c.area] = porArea[c.area] || []).push(c));
    marco("resoluciones", titulo(nueva ? "Nueva resolución" : "Editar resolución", `<a class="sarc-btn sarc-btn--suave sarc-btn--peq" href="#/admin/resoluciones">← Resoluciones</a>`) + `
      <form class="adm-caja adm-form adm-grid" id="f-res">
        <div class="adm-col2"><label>Nombre *</label><input name="nombre" value="${esc(r.nombre)}" maxlength="120" required placeholder="Ejemplo: Espacios confinados · sede Yopal"></div>
        <div><label>Número del radicado * <small>(con espacios, como en el oficio)</small></label><input name="radicado" value="${esc(r.radicado)}" maxlength="60" required placeholder="08SE 2025 220000 0000 11365"><small>Se imprime: <code id="r-imp">${esc(r.impreso || "—")}</code></small></div>
        <div><label>Sede que se imprime *</label><input name="sede" value="${esc(r.sede)}" maxlength="80" required placeholder="Yopal Casanare"></div>
        <div class="adm-col2"><label>Programa de formación <small>(opcional)</small></label><input name="programa" value="${esc(r.programa)}" maxlength="150" style="text-transform:uppercase"></div>
        <h2 class="adm-col2">¿A qué se aplica?</h2><p class="adm-col2 sarc-mini">Marque cursos, áreas completas o un tipo de formación (puede combinar). Sin nada marcado, solo se usa cuando se elige a mano en un certificado.</p>
        <div class="adm-col2"><label>Cursos</label><input type="search" id="r-buscar" placeholder="Buscar curso…"><div class="adm-res-cursos">${Object.entries(porArea).map(([a, cs]) => `<fieldset><legend>${esc(a)}</legend>${cs.map(c => `<label class="sarc-check"><input type="checkbox" name="cursos" value="${esc(c.id)}" ${r.cursos.map(String).includes(String(c.id)) ? "checked" : ""}> ${esc(c.titulo)}</label>`).join("")}</fieldset>`).join("")}</div></div>
        <div class="adm-col2"><label>Áreas completas <small>(también los cursos que se creen después)</small></label><div class="adm-res-areas">${[...new Set([...R.areas, ...r.areas])].map(a => `<label class="sarc-check"><input type="checkbox" name="areas" value="${esc(a)}" ${r.areas.includes(a) ? "checked" : ""}> ${esc(a)}</label>`).join("")}</div></div>
        <div><label>Tipo de formación</label><select name="tipo"><option value="">— Ninguno —</option>${TIPOS_RES().map(([k, t]) => `<option value="${k}" ${k === r.tipo ? "selected" : ""}>${esc(t)}</option>`).join("")}</select></div>
        <div><label>Estado</label><label class="sarc-check"><input type="checkbox" name="activa" ${r.activa ? "checked" : ""}> Activa (se aplica en certificados nuevos)</label></div>
        <div class="adm-col2"><label>Departamentos donde aplica <small>(ninguno marcado = todo el país)</small></label><div class="adm-res-deptos">${L.deptos().map(d => `<label class="sarc-check"><input type="checkbox" name="deptos" value="${d.codigo}" ${r.deptos.includes(d.codigo) ? "checked" : ""}> ${esc(d.nombre)}</label>`).join("")}</div></div>
        <div class="adm-col2 adm-botones"><button class="sarc-btn sarc-btn--primario sarc-btn--peq">${nueva ? "Crear resolución" : "Guardar cambios"}</button>${nueva ? "" : '<button type="button" class="adm-btn adm-btn--mal" id="r-borrar">Borrar resolución</button>'}</div></form>`);
    const f = document.getElementById("f-res");
    f.radicado.addEventListener("input", () => { document.getElementById("r-imp").textContent = L.impreso(f.radicado.value) || "—"; });
    document.getElementById("r-buscar").addEventListener("input", e => { const t = e.target.value.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, ""); f.querySelectorAll(".adm-res-cursos label").forEach(l => { l.style.display = t && !l.textContent.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").includes(t) ? "none" : ""; }); });
    const marcados = n => [...f.querySelectorAll(`input[name="${n}"]:checked`)].map(i => i.value);
    f.onsubmit = async e => {
      e.preventDefault(); const b = e.submitter; cargando(b);
      const d = { id: nueva ? "" : r.id, nombre: f.nombre.value, radicado: f.radicado.value, sede: f.sede.value, programa: f.programa.value, tipo: f.tipo.value, activa: f.activa.checked, cursos: marcados("cursos"), areas: marcados("areas"), deptos: marcados("deptos") };
      try { await api("res_guardar", d); toast("Resolución guardada."); await cargar(); S.ir("#/admin/resoluciones"); } catch (err) { listo(b); toast(err.message, "error"); }
    };
    const bb = document.getElementById("r-borrar");
    if (bb) bb.onclick = async () => { if (!confirm("¿Borrar la resolución «" + r.nombre + "»? Los certificados ya emitidos no cambian.")) return; try { await api("res_borrar", { id: r.id }); toast("Resolución borrada."); await cargar(); S.ir("#/admin/resoluciones"); } catch (err) { toast(err.message, "error"); } };
  }

  /* ---------- Ajustes ---------- */
  function vAjustes() {
    const a = D.ajustes;
    marco("ajustes", titulo("Ajustes del campus") + `<form class="adm-caja adm-form adm-grid" id="f-aj">
      <div><label>Nombre de la institución</label><input name="inst" value="${esc(a.inst)}"></div><div><label>Prefijo de los códigos</label><input name="pref" value="${esc(a.pref)}"><small>Consecutivo: ${esc(a.pref)}10000, ${esc(a.pref)}10001…</small></div>
      <div><label>Vigencia del certificado (meses)</label><input name="vigencia" inputmode="numeric" value="${esc(a.vigencia)}"></div>
      <div><label>Nota mínima para aprobar (%)</label><input name="nota_minima" inputmode="numeric" value="${esc(a.nota_minima)}"></div><div><label>Tamaño máximo de archivos de talleres (MB, hasta 4 en el prototipo)</label><input name="max_archivo_mb" inputmode="numeric" value="${esc(a.max_archivo_mb)}"></div>
      <div class="adm-col2"><label class="sarc-check"><input type="checkbox" name="registro_abierto" ${a.registro_abierto ? "checked" : ""}> Permitir que los estudiantes soliciten cuenta desde el campus</label></div>
      <div class="adm-col2"><button class="sarc-btn sarc-btn--primario sarc-btn--peq">Guardar ajustes</button></div></form>`);
    const f = document.getElementById("f-aj");
    f.onsubmit = async e => { e.preventDefault(); const d = leerForm(f); d.registro_abierto = f.registro_abierto.checked; try { await api("ajustes_guardar", d); toast("Ajustes guardados."); await cargar(); vAjustes(); } catch (err) { toast(err.message, "error"); } };
  }
})();
