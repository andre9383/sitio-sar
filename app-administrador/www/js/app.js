/* SAR Administrador — pantallas de la app. */
(function () {
  "use strict";
  const Api = window.SARApi, L = window.SARLugar, Cert = window.SARCert;
  const $ = (s, el) => (el || document).querySelector(s);
  const $$ = (s, el) => Array.from((el || document).querySelectorAll(s));
  const esc = s => String(s == null ? "" : s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const EQUIPO = window.sarEscritorio ? "este computador" : "este teléfono";
  const pad = n => String(n).padStart(2, "0");
  const hoy = () => { const d = new Date(); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; };
  const dmy = ymd => ymd ? ymd.slice(0, 10).split("-").reverse().join("/") : "—";
  const masMeses = (ymd, n) => { if (!ymd || !n) return ""; const [y, m, d] = ymd.split("-").map(Number); const x = new Date(y, m - 1 + n, d); if (x.getDate() !== d) x.setDate(0); return `${x.getFullYear()}-${pad(x.getMonth() + 1)}-${pad(x.getDate())}`; };
  const ESTADOS_C = { en_curso: "En curso", pendiente: "Pendiente", aprobado: "Aprobado", anulado: "Anulado" };
  const ESTADOS_U = { pendiente: "Pendiente", aprobado: "Aprobado", rechazado: "Rechazado", suspendido: "Suspendido" };
  const ICO = {
    alturas: '<svg viewBox="0 0 24 24"><path d="M4 21V9l8-6 8 6v12"/><path d="M9 21v-6h6v6"/><path d="M12 3v3"/></svg>',
    mineria_subterranea: '<svg viewBox="0 0 24 24"><path d="M3 20h18"/><path d="M5 20V12a7 7 0 0 1 14 0v8"/><path d="M12 9v3M9.5 14h5"/></svg>',
    mineria_cielo_abierto: '<svg viewBox="0 0 24 24"><path d="M2 20l6-9 4 5 3-4 7 8z"/><circle cx="17" cy="6" r="2"/></svg>',
    otro: '<svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 10h8M8 14h5"/></svg>',
    cert: '<svg viewBox="0 0 24 24"><path d="M5 3h14v14H5z"/><path d="M8 8h8M8 12h5"/><path d="M9 17v4l3-2 3 2v-4"/></svg>',
    est: '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4.4 4-6.5 8-6.5s7 2.1 8 6.5"/></svg>',
    qr: '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 20h2M20 14v2"/></svg>',
    llave: '<svg viewBox="0 0 24 24"><circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/></svg>',
    buscar: '<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>',
    empresa: '<svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14"/><path d="M9 21v-4h6v4M9 10h.01M15 10h.01M9 14h.01M15 14h.01"/></svg>',
    pdf: '<svg viewBox="0 0 24 24"><path d="M14 3H6v18h12V7z"/><path d="M14 3v4h4M9 13h6M9 17h4"/></svg>',
    compartir: '<svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>',
    ok: '<svg viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></svg>',
    mas: '<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>',
    sello: '<svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="6"/><path d="M9 14l-2 7 5-3 5 3-2-7"/><path d="M9.5 9l1.8 1.8L15 7.5"/></svg>',
    web: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg>',
    curso: '<svg viewBox="0 0 24 24"><path d="M12 6c-2-1.5-5-2-8-2v14c3 0 6 .5 8 2 2-1.5 5-2 8-2V4c-3 0-6 .5-8 2z"/><path d="M12 6v14"/></svg>',
    vacio: '<svg viewBox="0 0 24 24"><path d="M4 7h16v13H4z"/><path d="M4 7l3-4h10l3 4M9 12h6"/></svg>'
  };

  let config = null;      // datos de la plataforma (cursos, empresas, radicados…)
  let resumenCache = null;

  /* ---------- Utilidades de interfaz ---------- */
  function aviso(txt, tipo) {
    const a = $("#aviso"); a.textContent = txt; a.className = "aviso ver aviso--" + (tipo || "ok");
    clearTimeout(aviso.t); aviso.t = setTimeout(() => { a.className = "aviso"; }, tipo === "error" ? 5200 : 3000);
  }
  const cargando = on => { $("#cargando").hidden = !on; };
  async function ocupado(btn, fn) {
    const txt = btn ? btn.innerHTML : ""; if (btn) { btn.disabled = true; btn.innerHTML = '<span class="cargando__giro" style="width:20px;height:20px;border-width:3px"></span>'; }
    try { return await fn(); } finally { if (btn) { btn.disabled = false; btn.innerHTML = txt; } }
  }
  let editado = false; // hay cambios sin guardar en el formulario abierto
  /* Cada pantalla toma un turno al abrirse. Si una respuesta llega cuando la persona ya está en otra pantalla, se descarta. */
  let turno = 0;
  const entrar = () => { const n = ++turno; return () => n === turno; };
  const puedeSalir = () => !editado || confirm("¿Salir sin guardar los cambios?");
  /** La pantalla no se pudo abrir: se dice por qué y se ofrece reintentar. */
  function vError(e, titulo, menu) {
    if (e && e.status === 401) return; // ya se envió al ingreso
    const v = pantalla(`<div class="vacio">${ICO.vacio}<p>${esc(e && e.message ? e.message : "Ocurrió un error.")}</p><button class="btn btn--suave" id="reintentar">Reintentar</button></div>`, { titulo, atras: true, menu });
    $("#reintentar", v).addEventListener("click", enrutar);
  }
  /* Certificado a medio llenar: se guarda al ir a registrar una empresa o a ver los códigos de aprobación, y se recupera al volver. */
  let borrador = null;
  function pantalla(html, op) {
    op = op || {}; editado = false;
    const v = $("#vista");
    v.className = "vista" + (op.nav === false ? " vista--sin-nav" : "");
    v.innerHTML = html;
    $("#barra").hidden = !!op.sinBarra;
    $("#barra-titulo").textContent = op.titulo || "";
    $("#btn-atras").hidden = !op.atras;
    $("#barra-demo").hidden = !Api.esDemo;
    $("#nav").hidden = op.nav === false;
    $$("#nav [data-nav]").forEach(a => a.classList.toggle("activo", a.dataset.nav === op.menu));
    window.scrollTo(0, 0);
    v.focus({ preventScroll: true });
    L.enlazar(v);
    return v;
  }
  $("#btn-atras").addEventListener("click", () => { if (!puedeSalir()) return; editado = false; history.length > 1 ? history.back() : ir("inicio"); });
  $("#nav").addEventListener("click", e => { if (e.target.closest("a") && !puedeSalir()) e.preventDefault(); });
  // «Enter» o «Ir» del teclado del teléfono no envía los formularios largos: evita aprobar un certificado sin querer.
  $("#vista").addEventListener("keydown", e => {
    if (e.key !== "Enter" || !e.target.matches("#f-cert input, #f-est input, #f-nuevo input, #f-emp input, #f-res input")) return;
    e.preventDefault(); e.target.blur();
  });
  const ir = ruta => { if (location.hash === "#" + ruta) enrutar(); else location.hash = ruta; };
  const opciones = (obj, sel) => Object.entries(obj).map(([k, v]) => `<option value="${esc(k)}"${k === sel ? " selected" : ""}>${esc(v)}</option>`).join("");
  const estadoHtml = (e, mapa) => `<span class="estado estado--${esc(e)}">${esc((mapa || ESTADOS_C)[e] || e)}</span>`;
  const iniciales = n => String(n || "?").split(/\s+/).filter(Boolean).slice(0, 2).map(x => x[0]).join("").toUpperCase();
  const fallo = e => aviso(e && e.message ? e.message : "Ocurrió un error.", "error");

  async function cargarConfig(forzar) {
    if (!config || forzar) {
      config = await Api.get("/config");
      window.SARP_RES = config.radicados;
      window.SARP_CERT = { fondo: "img/fondo-certificado.jpg", verificar: config.verificar };
    }
    return config;
  }

  window.addEventListener("sar:sesion-vencida", e => { config = null; aviso(e.detail || "Su sesión venció. Ingrese de nuevo.", "error"); ir("ingreso"); });

  /* ---------- 1. Conexión con la plataforma ---------- */
  /* La dirección viene puesta en la app: la persona solo escribe usuario y contraseña. El formulario para cambiarla
     existe únicamente al probar la app en un equipo local (http://localhost). */
  const FIJA = location.protocol !== "http:";
  if (FIJA && Api.url && Api.url !== Api.PLATAFORMA) Api.olvidarPlataforma(); // versiones anteriores permitían otra dirección
  /** Primera vez: la app se enlaza sola a la plataforma del Instituto. Si no puede, dice el motivo y deja reintentar. */
  async function vEnlazar() {
    const vivo = entrar();
    pantalla(`
      <div class="decor"></div><div class="decor decor--2"></div>
      <section class="bienvenida">
        <div class="bienvenida__marca"><img src="img/logo-sar.png" alt="Ingeniería & Servicios SAR"><span class="ceja">App del administrador</span></div>
        <h1 class="h1">Enlazando con su plataforma…</h1>
        <div class="sitio-chip"><span class="punto"></span><span>${esc(Api.PLATAFORMA + CAMPUS)}</span></div>
      </section>`, { sinBarra: true, nav: false });
    let motivo = "";
    try { await Api.conectar(Api.PLATAFORMA); } catch (e) { motivo = e.message; }
    if (!vivo()) return;
    if (Api.conectado) return enrutar();
    if (!FIJA) return vConexion(false, motivo);
    const v = pantalla(`
      <div class="decor"></div><div class="decor decor--2"></div>
      <section class="bienvenida">
        <div class="bienvenida__marca"><img src="img/logo-sar.png" alt="Ingeniería & Servicios SAR"><span class="ceja">App del administrador</span></div>
        <h1 class="h1">Sin conexión con el campus</h1>
        <p class="bienvenida__intro">${esc(motivo)}</p>
        <button class="btn btn--primario btn--bloque" type="button" id="reintentar">Reintentar</button>
      </section>`, { sinBarra: true, nav: false });
    $("#reintentar", v).addEventListener("click", enrutar);
  }
  function vConexion(editar, motivo) {
    const actual = Api.esDemo ? "demo" : (Api.url || Api.PLATAFORMA) + CAMPUS;
    pantalla(`
      <div class="decor"></div><div class="decor decor--2"></div>
      <section class="bienvenida">
        <div class="bienvenida__marca"><img src="img/logo-sar.png" alt="Ingeniería & Servicios SAR"><span class="ceja">App del administrador</span></div>
        <h1 class="h1">${editar ? "Cambiar la plataforma" : "Conecte su plataforma"}</h1>
        <p class="bienvenida__intro">Escriba la dirección (link) de la página web donde instaló la plataforma SAR. Se guarda en ${EQUIPO} y la puede cambiar cuando quiera en <b>Ajustes</b>.</p>
        <form class="tarjeta" id="f-url" novalidate>
          <label class="campo"><span>Dirección de la plataforma</span>
            <input id="url" name="url" type="url" inputmode="url" autocomplete="url" autocapitalize="off" spellcheck="false" placeholder="https://www.institutosar.edu.co/campus-virtual/" value="${esc(actual)}" required></label>
          <p class="error-url" id="error-url" role="alert" ${motivo ? "" : "hidden"}>${esc(motivo || "")}</p>
          <button class="btn btn--primario btn--bloque" type="submit">${ICO.ok} Probar y guardar</button>
          <ul class="pasos-url">
            <li>Es la dirección de su campus virtual. La app completa el https:// si falta.</li>
            <li>En su WordPress debe estar activo el plugin «SAR Plataforma» 3.2 o superior.</li>
            <li>¿Aún no tiene hosting? Escriba <b>demo</b> para conocer la app con datos de ejemplo.</li>
          </ul>
        </form>
        ${editar ? '<button class="btn btn--borde btn--bloque" type="button" id="cancelar">Cancelar</button>' : ""}
      </section>`, { sinBarra: true, nav: false });
    $("#f-url").addEventListener("submit", async ev => {
      ev.preventDefault();
      const btn = ev.submitter || $("#f-url button"), err = $("#error-url");
      err.hidden = true;
      await ocupado(btn, async () => {
        try {
          const est = await Api.conectar($("#url").value);
          config = null;
          aviso("Conectado con " + (est.sitio || "la plataforma") + ".");
          ir(Api.sesion ? "inicio" : "ingreso");
        } catch (e) { err.textContent = e.message || "Ocurrió un error."; err.hidden = false; }
      });
    });
    const c = $("#cancelar"); if (c) c.addEventListener("click", () => history.back());
  }

  /* ---------- 2. Ingreso ---------- */
  function vIngreso() {
    pantalla(`
      <div class="decor"></div><div class="decor decor--2"></div>
      <section class="bienvenida">
        <div class="bienvenida__marca"><img src="img/logo-sar.png" alt="Ingeniería & Servicios SAR"><span class="ceja">App del administrador</span></div>
        <h1 class="h1">Bienvenido</h1>
        <p class="bienvenida__intro">Ingrese con su usuario de administrador de la plataforma.</p>
        ${FIJA ? "" : `<div class="sitio-chip"><span class="punto"></span><span>${esc(Api.esDemo ? "Modo demostración (sin internet)" : Api.url + CAMPUS)}</span><a href="#conexion/editar">Cambiar</a></div>`}
        <form class="tarjeta" id="f-ing">
          <label class="campo"><span>Usuario o correo</span><input name="usuario" autocomplete="username" autocapitalize="off" required value="${Api.esDemo ? "admin" : ""}"></label>
          <label class="campo"><span>Contraseña</span><input name="clave" type="password" autocomplete="current-password" required></label>
          <label class="interruptor" style="margin:-4px 0 14px"><input type="checkbox" id="ver-clave"> <span>Mostrar la contraseña</span></label>
          ${Api.esDemo ? '<p class="peq texto-gris">Modo demostración: use el usuario de prueba que le entregó el instituto.</p>' : ""}
          <button class="btn btn--primario btn--bloque" type="submit">Ingresar</button>
          <p class="peq texto-gris" style="margin:12px 0 0">La contraseña no se guarda en ${EQUIPO}: la app recibe una llave de sesión segura que vence sola.</p>
          ${Api.esDemo ? "" : `<p class="peq" style="margin:10px 0 0;text-align:center"><a href="${esc(Api.url + "/wp-login.php?action=lostpassword")}">¿Olvidó su contraseña?</a> Se abre la página de la plataforma y le llega un enlace al correo registrado.</p>`}
        </form>
        ${Api.esDemo ? "" : enWeb(CAMPUS, "btn btn--borde btn--bloque", ICO.web + " Abrir el campus virtual")}
      </section>`, { sinBarra: true, nav: false });
    $("#ver-clave").addEventListener("change", e => { $("#f-ing").clave.type = e.target.checked ? "text" : "password"; });
    $("#f-ing").addEventListener("submit", async ev => {
      ev.preventDefault();
      const f = ev.target;
      await ocupado(ev.submitter || $("button", f), async () => {
        try {
          const j = await Api.ingresar(f.usuario.value.trim(), f.clave.value);
          config = null;
          aviso("Hola, " + j.usuario.nombre);
          ir("inicio");
        } catch (e) { fallo(e); f.clave.value = ""; }
      });
    });
  }

  /* ---------- 3. Inicio ---------- */
  async function vInicio() {
    const vivo = entrar();
    const u = Api.usuario || {};
    const v = pantalla(`
      <section class="saludo"><span class="ceja">Panel del administrador</span><h1 class="h1">Hola, ${esc((u.nombre || "").split(" ")[0] || "administrador")}</h1><p>¿Qué desea hacer hoy?</p></section>
      <div id="aviso-correo"></div>
      <div class="metricas" id="metricas">${'<div class="esqueleto"></div>'.repeat(4)}</div>
      <div class="accesos">
        <a class="acceso acceso--principal" href="#cert/nuevo"><span class="ico">${ICO.cert}</span><span>Nuevo certificado<small>Diligenciar, generar el código y aprobar</small></span></a>
        <a class="acceso" href="#carga"><span class="ico">${ICO.pdf}</span>Cargar Excel<small>Muchos certificados a la vez</small></a>
        <a class="acceso" href="#certificados/pendiente"><span class="ico">${ICO.ok}</span>Aprobar certificados<small>Revisar los pendientes</small></a>
        <a class="acceso" href="#estudiantes/pendiente"><span class="ico">${ICO.est}</span>Aprobar estudiantes<small>Solicitudes de acceso</small></a>
        <a class="acceso" href="#codigo"><span class="ico">${ICO.llave}</span>Generar código<small>Código de verificación</small></a>
        <a class="acceso" href="#verificar"><span class="ico">${ICO.qr}</span>Verificar<small>Consultar un código</small></a>
        <a class="acceso" href="#resoluciones"><span class="ico">${ICO.sello}</span>Códigos de aprobación<small>Resoluciones y radicados</small></a>
      </div>
      ${bloqueWeb()}
      <h2 class="h2" style="margin:6px 0 10px">Últimos certificados</h2>
      <div class="lista" id="ultimos"><div class="esqueleto"></div></div>`, { titulo: "Inicio", menu: "inicio" });
    try {
      const [r] = await Promise.all([Api.get("/resumen"), cargarConfig()]);
      if (!vivo()) return;
      resumenCache = r;
      if (config && config.cuenta && config.cuenta.correo_ok === false) $("#aviso-correo", v).innerHTML = `<div class="alerta-correo"><b>Registre su correo para recuperar la contraseña</b><p>Su cuenta de administrador no tiene un correo real. Sin él no podrá recuperar el acceso si olvida la contraseña.</p><a class="btn btn--primario" href="#correo">Registrar mi correo</a></div>`;
      $("#metricas", v).innerHTML = `
        <a class="metrica ${r.cert_pendientes ? "metrica--alerta" : ""}" href="#certificados/pendiente"><b>${r.cert_pendientes}</b><span>Certificados por aprobar</span></a>
        <a class="metrica ${r.est_pendientes ? "metrica--alerta" : ""}" href="#estudiantes/pendiente"><b>${r.est_pendientes}</b><span>Estudiantes por aprobar</span></a>
        <a class="metrica" href="#certificados/aprobado"><b>${r.cert_aprobados}</b><span>Certificados aprobados</span></a>
        <a class="metrica" href="#estudiantes/aprobado"><b>${r.est_aprobados}</b><span>Estudiantes activos</span></a>`;
      $$(".metrica", v).forEach(a => { a.style.textDecoration = "none"; a.style.color = "inherit"; });
      $("#ultimos", v).innerHTML = r.ultimos.length ? r.ultimos.map(itemCert).join("") : `<div class="vacio">${ICO.vacio}<p>Aún no hay certificados.</p></div>`;
    } catch (e) { if (vivo() && e.status !== 401) { $("#metricas", v).innerHTML = ""; $("#ultimos", v).innerHTML = `<div class="vacio">${esc(e.message)}<br><br><button class="btn btn--suave" id="reintentar">Reintentar</button></div>`; $("#reintentar", v).addEventListener("click", enrutar); } }
  }

  /* ---------- Enlace directo a la plataforma ----------
     Lo que se hace mejor en la web (contenido de los cursos, eliminar) se abre en el navegador, en la misma
     plataforma conectada. target=_blank: Android lo abre en el navegador del teléfono, fuera de la app. */
  const enWeb = (ruta, clase, html) => `<a class="${clase}" href="${esc(Api.url + ruta)}" target="_blank" rel="noopener">${html}</a>`;
  const CAMPUS = "/campus-virtual/";
  function bloqueWeb() {
    if (Api.esDemo) return "";
    const it = (ruta, ico, t, d) => enWeb(ruta, "acceso", `<span class="ico">${ico}</span>${t}<small>${d}</small>`);
    return `<h2 class="h2" style="margin:6px 0 4px">En la plataforma</h2>
      <p class="peq texto-gris" style="margin:0 0 10px">Se abre en el navegador. La primera vez pide el mismo usuario y contraseña.</p>
      <div class="accesos">
        ${enWeb(CAMPUS, "acceso acceso--principal", `<span class="ico">${ICO.web}</span><span>Abrir el campus virtual<small>Enlace directo a la plataforma</small></span>`)}
        ${it("/wp-admin/edit.php?post_type=sar_curso", ICO.curso, "Cursos", "Crear, editar y publicar")}
        ${it("/wp-admin/edit.php?post_type=sar_leccion", ICO.otro, "Lecciones", "Contenido y evaluaciones")}
        ${it("/wp-admin/admin.php?page=sar-talleres", ICO.ok, "Talleres", "Calificar entregas")}
      </div>`;
  }

  const itemCert = c => `<a class="item" href="#cert/${c.id}"><span class="item__ico">${iniciales(c.nombre_completo)}</span><span class="item__txt"><b>${esc(c.nombre_completo)}</b><small>${esc(c.codigo)} · ${esc(c.curso)}</small></span>${estadoHtml(c.estado)}</a>`;

  /* ---------- 4. Certificados ---------- */
  async function vCertificados(estado) {
    const vivo = entrar(); let pedido = 0;
    estado = estado || "";
    const v = pantalla(`
      <div class="pestanas" id="tabs">${[["pendiente", "Por aprobar"], ["aprobado", "Aprobados"], ["anulado", "Anulados"], ["", "Todos"]].map(([k, t]) => `<button data-e="${k}" class="${k === estado ? "activo" : ""}">${t}</button>`).join("")}</div>
      <label class="buscar">${ICO.buscar}<input id="q" type="search" placeholder="Nombre, documento, código o empresa" autocomplete="off"></label>
      <div class="lista" id="lista"></div>
      <button class="btn btn--borde btn--bloque mas" id="mas" hidden>Ver más</button>`, { titulo: "Certificados", menu: "certificados" });
    let pagina = 1, t = null;
    const cargar = async (reset) => {
      const n = ++pedido, vigente = () => vivo() && n === pedido;
      if (reset) { pagina = 1; $("#lista", v).innerHTML = '<div class="esqueleto"></div><div class="esqueleto"></div>'; }
      try {
        const r = await Api.get("/certificados", { estado, q: $("#q", v).value.trim(), pagina });
        if (!vigente()) return;
        const html = r.items.map(itemCert).join("");
        if (reset) $("#lista", v).innerHTML = html || `<div class="vacio">${ICO.vacio}<p>No hay certificados con ese filtro.</p></div>`; else $("#lista", v).insertAdjacentHTML("beforeend", html);
        $("#mas", v).hidden = r.pagina >= r.paginas;
      } catch (e) { if (!vigente() || e.status === 401) return; if (!reset) { pagina--; return fallo(e); } $("#lista", v).innerHTML = `<div class="vacio">${esc(e.message)}</div>`; }
    };
    $("#tabs", v).addEventListener("click", e => { const b = e.target.closest("button"); if (!b) return; history.replaceState(null, "", "#certificados" + (b.dataset.e ? "/" + b.dataset.e : "")); estado = b.dataset.e; $$("#tabs button", v).forEach(x => x.classList.toggle("activo", x === b)); cargar(true); });
    $("#q", v).addEventListener("input", () => { clearTimeout(t); t = setTimeout(() => cargar(true), 350); });
    $("#mas", v).addEventListener("click", () => { pagina++; cargar(false); });
    cargar(true);
  }

  /* ---------- 5. Formulario del certificado ---------- */
  async function vCertificado(id) {
    const vivo = entrar(), ruta = location.hash;
    cargando(true);
    let c, cfg;
    try {
      cfg = await cargarConfig();
      if (id) c = await Api.get("/certificados/" + id);
    } catch (e) { cargando(false); if (vivo()) vError(e, "Certificado", "certificados"); return; }
    cargando(false);
    if (!vivo()) return;
    const s = cfg.ajustes;
    const pre = JSON.parse(sessionStorage.getItem("sar_prellenar") || "null"); sessionStorage.removeItem("sar_prellenar");
    if (!c) {
      const prog = s.programa || "";
      c = Object.assign({ id: 0, estado: "nuevo", codigo: "", tipo_formacion: L.tipoPorTexto(prog), departamento: "", municipio: "", mintrabajo: s.mintrabajo, ciudad: s.ciudad, tipo_documento: "CC", numero_documento: "", nombre_completo: "", programa: prog, curso: "", codigo_curso: "", intensidad_horas: "", fecha_expedicion: hoy(), fecha_vencimiento: masMeses(hoy(), +s.vigencia || 0), empresa: "", nit_empresa: "", arl: "", sector: "", correo: "" }, pre || {});
    }
    const nuevo = !c.id, recuperado = borrador && borrador.ruta === ruta ? borrador.datos : null;
    borrador = null;
    if (recuperado) { Object.assign(c, recuperado); c.resolucion = recuperado.resolucion_elegida ? "m:" + recuperado.resolucion_elegida : ""; }
    const tipos = cfg.radicados.tipos;
    const v = pantalla(`
      <form id="f-cert" novalidate>
        ${nuevo ? "" : `<div class="tarjeta tarjeta--plana" style="display:flex;align-items:center;gap:10px"><span class="item__ico">${iniciales(c.nombre_completo)}</span><div style="flex:1;min-width:0"><b>${esc(c.codigo)}</b><br><small class="texto-gris">${c.origen === "campus" ? "Solicitado desde el campus" : "Creado " + dmy(c.creado)}</small></div>${estadoHtml(c.estado)}</div>`}
        <section class="tarjeta">
          <div class="grupo-titulo"><span class="num">1</span><h2 class="h2">Radicado MinTrabajo y lugar</h2></div>
          <div class="tipos">${Object.entries(tipos).map(([k, t]) => `<div class="tipo"><input type="radio" name="tipo_formacion" id="t-${k}" value="${k}"${k === c.tipo_formacion ? " checked" : ""}><label for="t-${k}">${ICO[k] || ICO.otro}${esc(t.replace(" (sin radicado especial)", ""))}${k === "otro" ? "<small>Sin radicado especial</small>" : ""}</label></div>`).join("")}</div>
          <div class="campo"><span>Departamento y municipio donde se realiza la formación</span>
            <div class="ubicacion"><select name="departamento" data-sar-depto><option value="">— Departamento —</option>${L.deptos().map(d => `<option value="${d.codigo}"${d.codigo === c.departamento ? " selected" : ""}>${esc(d.nombre)}</option>`).join("")}</select>
            <select name="municipio" data-sar-municipio data-valor="${esc(c.municipio)}"><option value="">— Municipio —</option></select></div></div>
          <label class="campo"><span>Resolución MinTrabajo</span><select name="resolucion_elegida">${L.opcionesResolucion(cfg.radicados, String(c.resolucion || "").startsWith("m:") ? c.resolucion.slice(2) : "")}</select><small>Automática: se elige por el curso, el área o el tipo. <a href="#resoluciones">Administrar resoluciones</a></small></label>
          <div class="radicado" id="radicado"></div>
          <label class="campo"><span>MINTRABAJO (se imprime en el encabezado)</span><input name="mintrabajo" value="${esc(c.mintrabajo)}" maxlength="60"></label>
          <label class="campo"><span>Sede (se imprime después de las fechas)</span><input name="ciudad" value="${esc(c.ciudad)}" maxlength="80"></label>
        </section>
        <section class="tarjeta">
          <div class="grupo-titulo"><span class="num">2</span><h2 class="h2">Estudiante</h2></div>
          <button type="button" class="btn btn--suave btn--peq btn--bloque" id="elegir-est" style="margin-bottom:12px">${ICO.buscar} Elegir un estudiante del campus</button>
          <div id="buscador-est" hidden><label class="buscar">${ICO.buscar}<input id="q-est" type="search" placeholder="Nombre o documento"></label><div class="lista" id="res-est" style="margin-bottom:12px"></div></div>
          <label class="campo"><span>Nombre completo *</span><input name="nombre_completo" value="${esc(c.nombre_completo)}" maxlength="150" required style="text-transform:uppercase"></label>
          <div class="fila2">
            <label class="campo"><span>Tipo de documento</span><select name="tipo_documento">${opciones(cfg.tipos_documento ? Object.fromEntries(Object.keys(cfg.tipos_documento).map(k => [k, k])) : { CC: "CC" }, c.tipo_documento)}</select></label>
            <label class="campo"><span>Número *</span><input name="numero_documento" value="${esc(c.numero_documento)}" inputmode="numeric" maxlength="20" required></label>
          </div>
        </section>
        <section class="tarjeta">
          <div class="grupo-titulo"><span class="num">3</span><h2 class="h2">Curso</h2></div>
          <label class="campo"><span>Llenar desde un curso de la plataforma</span><select id="curso-cat"><option value="">— Elegir curso (opcional) —</option>${cfg.cursos.map(k => `<option value="${k.id}">${esc(k.titulo)}</option>`).join("")}</select></label>
          <label class="campo"><span>Programa de formación</span><input name="programa" value="${esc(c.programa)}" maxlength="150" style="text-transform:uppercase"></label>
          <label class="campo"><span>Curso (como sale en el certificado) *</span><input name="curso" value="${esc(c.curso)}" maxlength="200" required style="text-transform:uppercase"></label>
          <div class="fila2">
            <label class="campo"><span>Código del curso</span><input name="codigo_curso" value="${esc(c.codigo_curso)}" maxlength="30"></label>
            <label class="campo"><span>Horas</span><input name="intensidad_horas" value="${esc(c.intensidad_horas)}" inputmode="numeric" maxlength="10"></label>
          </div>
          <div class="fila2">
            <label class="campo"><span>Fecha de activación *</span><input type="date" name="fecha_expedicion" value="${esc(c.fecha_expedicion)}" required></label>
            <label class="campo"><span>Vence</span><input type="date" name="fecha_vencimiento" value="${esc(c.fecha_vencimiento)}"></label>
          </div>
        </section>
        <section class="tarjeta">
          <div class="grupo-titulo"><span class="num">4</span><h2 class="h2">Empresa</h2></div>
          <label class="campo"><span>Empresa registrada</span><select id="emp-cat"><option value="">— Elegir empresa (opcional) —</option>${cfg.empresas.map(e => `<option value="${e.id}">${esc(e.nombre)}</option>`).join("")}</select><small><a href="#empresa/nueva">+ Registrar una empresa nueva</a></small></label>
          <label class="campo"><span>Empresa</span><input name="empresa" value="${esc(c.empresa)}" maxlength="150" style="text-transform:uppercase"></label>
          <div class="fila2">
            <label class="campo"><span>NIT</span><input name="nit_empresa" value="${esc(c.nit_empresa)}" maxlength="30"></label>
            <label class="campo"><span>ARL</span><input name="arl" value="${esc(c.arl)}" maxlength="60" style="text-transform:uppercase"></label>
          </div>
          <label class="campo"><span>Sector</span><input name="sector" value="${esc(c.sector)}" maxlength="80" style="text-transform:uppercase"></label>
        </section>
        <section class="tarjeta">
          <div class="grupo-titulo"><span class="num">5</span><h2 class="h2">Código de verificación</h2></div>
          <div class="fila-codigo"><input name="codigo" value="${esc(c.codigo)}" maxlength="40" placeholder="SAR10000" autocapitalize="characters"><button type="button" class="btn btn--suave" id="gen-cod">${ICO.llave} Generar</button></div>
          <small class="texto-gris peq">Es el código del QR. Se genera solo con la numeración de la plataforma.</small>
        </section>
        <section class="tarjeta">
          <div class="grupo-titulo"><span class="num">6</span><h2 class="h2">Así queda el certificado</h2></div>
          <div class="vista-previa"><canvas id="lienzo" width="1584" height="1224"></canvas><span class="vista-previa__nota">Vista previa</span></div>
          <div class="acciones acciones--2" style="margin-top:12px"><button type="button" class="btn btn--borde btn--peq" id="pdf">${ICO.pdf} PDF</button><button type="button" class="btn btn--borde btn--peq" id="compartir" ${nuevo ? "disabled" : ""}>${ICO.compartir} Enlace QR</button></div>
        </section>
        <div class="acciones acciones-fijas">
          <button class="btn btn--primario btn--bloque" type="submit" value="aprobar">${ICO.ok} ${c.estado === "aprobado" ? "Guardar cambios" : "Guardar y aprobar"}</button>
          ${c.estado !== "aprobado" ? '<button class="btn btn--borde btn--bloque" type="submit" value="guardar">Guardar sin aprobar</button>' : ""}
          ${!nuevo && c.estado !== "anulado" ? '<button class="btn btn--peligro btn--bloque" type="button" id="anular">Anular certificado</button>' : ""}
        </div>
      </form>`, { titulo: nuevo ? "Nuevo certificado" : "Certificado " + c.codigo, atras: true, menu: "certificados" });

    const f = $("#f-cert", v);
    const val = n => (f.elements[n] ? f.elements[n].value : "");
    const tipoSel = () => (f.querySelector("input[name=tipo_formacion]:checked") || {}).value || "otro";
    const datos = () => {
      const d = {}; ["codigo", "departamento", "municipio", "mintrabajo", "ciudad", "tipo_documento", "numero_documento", "nombre_completo", "programa", "curso", "codigo_curso", "intensidad_horas", "fecha_expedicion", "fecha_vencimiento", "empresa", "nit_empresa", "arl", "sector"].forEach(k => { d[k] = val(k).trim(); });
      ["nombre_completo", "programa", "curso", "empresa", "arl", "sector"].forEach(k => { d[k] = d[k].toUpperCase(); });
      d.tipo_formacion = tipoSel(); d.resolucion_elegida = val("resolucion_elegida"); if (c.correo) d.correo = c.correo; return d;
    };

    // Radicado automático
    let manual = { mintrabajo: c.mintrabajo, ciudad: c.ciudad };
    const radicado = () => {
      const { res, error, por } = L.resolucionPara(cfg.radicados, tipoSel(), val("departamento"), { curso: val("curso"), resolucion: val("resolucion_elegida") });
      const caja = $("#radicado", v), mi = f.elements.mintrabajo, ci = f.elements.ciudad;
      if (error) { caja.className = "radicado radicado--error"; caja.textContent = "⚠ " + error; mi.readOnly = ci.readOnly = true; return error; }
      if (res) {
        mi.value = res.impreso; ci.value = res.sede; mi.readOnly = ci.readOnly = true;
        const pr = f.elements.programa, conocidos = cfg.radicados.resoluciones.map(r => r.programa).concat(cfg.ajustes.programa || "");
        if (res.programa && (!pr.value || conocidos.includes(pr.value))) pr.value = res.programa;
        caja.className = "radicado radicado--ok"; caja.innerHTML = `Radicado MinTrabajo aplicado<b>${esc(res.radicado)}</b><small>${esc(res.nombre)}${L.POR[por] ? " · " + esc(L.POR[por]) : ""}</small>`;
      } else {
        if (mi.readOnly) { mi.value = manual.mintrabajo || cfg.ajustes.mintrabajo; ci.value = manual.ciudad || cfg.ajustes.ciudad; }
        mi.readOnly = ci.readOnly = false;
        caja.className = "radicado radicado--info"; caja.textContent = "Este curso no lleva radicado especial: puede escribir el MINTRABAJO y la sede a mano.";
      }
      return null;
    };
    f.elements.mintrabajo.addEventListener("change", e => { if (!e.target.readOnly) manual.mintrabajo = e.target.value; });
    f.elements.ciudad.addEventListener("change", e => { if (!e.target.readOnly) manual.ciudad = e.target.value; });
    $$("input[name=tipo_formacion]", f).forEach(r => r.addEventListener("change", () => { radicado(); pintar(); }));
    f.elements.departamento.addEventListener("change", () => { radicado(); pintar(); });
    f.elements.resolucion_elegida.addEventListener("change", () => { radicado(); pintar(); });
    f.elements.curso.addEventListener("change", () => { radicado(); pintar(); });

    // Curso y empresa del catálogo
    const delCurso = cfg.cursos.find(x => x.nombre_cert === c.curso);
    let vigencia = delCurso ? +delCurso.vigencia || 0 : +s.vigencia || 0; // meses; 0 = no vence
    $("#curso-cat", v).addEventListener("change", e => {
      const k = cfg.cursos.find(x => String(x.id) === e.target.value); if (!k) return;
      f.elements.curso.value = k.nombre_cert; f.elements.codigo_curso.value = k.codigo || ""; f.elements.intensidad_horas.value = k.horas || "";
      f.elements.programa.value = k.programa || ""; const t = k.tipo_formacion || L.tipoPorTexto((k.programa || "") + " " + k.titulo); const r = t !== "otro" ? $("#t-" + t, f) : null; if (r) r.checked = true;
      vigencia = +k.vigencia || 0;
      if (f.elements.fecha_expedicion.value) f.elements.fecha_vencimiento.value = masMeses(f.elements.fecha_expedicion.value, vigencia);
      radicado(); pintar();
    });
    $("#emp-cat", v).addEventListener("change", e => {
      const k = cfg.empresas.find(x => String(x.id) === e.target.value); if (!k) return;
      f.elements.empresa.value = k.nombre; f.elements.nit_empresa.value = k.nit || ""; f.elements.arl.value = k.arl || ""; f.elements.sector.value = k.sector || "";
      if (!f.elements.departamento.value && k.departamento) { f.elements.departamento.value = k.departamento; L.llenarMunicipios(f.elements.departamento, f.elements.municipio, k.municipio); radicado(); }
      pintar();
    });
    f.elements.fecha_expedicion.addEventListener("change", e => { if (vigencia && e.target.value) f.elements.fecha_vencimiento.value = masMeses(e.target.value, vigencia); });

    // Elegir estudiante del campus
    $("#elegir-est", v).addEventListener("click", () => { const b = $("#buscador-est", v); b.hidden = !b.hidden; if (!b.hidden) $("#q-est", v).focus(); });
    let tq = null;
    $("#q-est", v).addEventListener("input", e => {
      clearTimeout(tq); const q = e.target.value.trim(); if (q.length < 2) { $("#res-est", v).innerHTML = ""; return; }
      tq = setTimeout(async () => {
        try {
          const r = await Api.get("/estudiantes", { q });
          if (!vivo() || $("#q-est", v).value.trim() !== q) return;
          $("#res-est", v).innerHTML = r.items.slice(0, 6).map(u => `<button type="button" class="item" data-u='${esc(JSON.stringify(u))}' style="text-align:left;width:100%"><span class="item__ico">${iniciales(u.nombre)}</span><span class="item__txt"><b>${esc(u.nombre)}</b><small>${esc(u.tipo_doc + " " + u.documento)} · ${esc(u.lugar || "sin lugar")}</small></span></button>`).join("") || '<p class="peq texto-gris">Sin resultados.</p>';
        } catch (err) { fallo(err); }
      }, 300);
    });
    $("#res-est", v).addEventListener("click", e => {
      const b = e.target.closest("[data-u]"); if (!b) return;
      const u = JSON.parse(b.dataset.u); c.correo = u.correo || ""; editado = true;
      llenarConEstudiante(f, u, cfg); $("#buscador-est", v).hidden = true; radicado(); pintar();
    });

    // Código
    $("#gen-cod", v).addEventListener("click", async e => {
      await ocupado(e.currentTarget, async () => { try { f.elements.codigo.value = (await Api.get("/codigo-nuevo")).codigo; aviso("Código generado: " + f.elements.codigo.value); pintar(); } catch (err) { fallo(err); } });
    });
    if (nuevo && !c.codigo) Api.get("/codigo-nuevo").then(r => { if (!f.elements.codigo.value) { f.elements.codigo.value = r.codigo; pintar(); } }).catch(() => {});

    // Vista previa en vivo (mismo dibujo que el PDF)
    const fondo = new Image(); fondo.src = "img/fondo-certificado.jpg";
    let tp = null;
    const pintar = () => { clearTimeout(tp); tp = setTimeout(() => dibujarVista($("#lienzo", v), datos(), fondo), 120); };
    fondo.onload = pintar;
    f.addEventListener("input", pintar);

    // PDF y enlace
    $("#pdf", v).addEventListener("click", async e => {
      if (radicado()) return aviso("Corrija el radicado antes de generar el PDF.", "error");
      await ocupado(e.currentTarget, () => compartirPdf(datos()).catch(fallo));
    });
    $("#compartir", v).addEventListener("click", () => compartirTexto("Verificación del certificado " + c.codigo, c.verificar));

    // Guardar / aprobar / anular
    f.addEventListener("submit", async ev => {
      ev.preventDefault();
      const dec = (ev.submitter && ev.submitter.value) || "aprobar";
      const err = radicado(); if (err) return aviso(err, "error");
      const d = datos();
      if (!d.nombre_completo || !d.numero_documento || !d.curso || !d.fecha_expedicion) return aviso("Faltan datos: nombre, documento, curso y fecha de activación.", "error");
      d.decision = dec;
      await ocupado(ev.submitter, async () => {
        try {
          const r = await Api.post(nuevo ? "/certificados" : "/certificados/" + c.id, d);
          aviso(r.msg); history.replaceState(null, "", "#cert/" + r.certificado.id); vCertificado(r.certificado.id);
        } catch (e) { fallo(e); }
      });
    });
    const an = $("#anular", v);
    if (an) an.addEventListener("click", async e => {
      if (!confirm("¿Anular este certificado? Dejará de ser descargable y la verificación por QR dirá que no es válido.")) return;
      await ocupado(e.currentTarget, async () => { try { const r = await Api.post("/certificados/" + c.id, { decision: "anular" }); aviso(r.msg); vCertificado(c.id); } catch (err) { fallo(err); } });
    });
    v.querySelectorAll('a[href="#empresa/nueva"], a[href="#resoluciones"]').forEach(a => a.addEventListener("click", () => { borrador = { ruta, datos: datos() }; }));
    radicado(); pintar();
    if (recuperado) editado = true;
  }

  function llenarConEstudiante(f, u, cfg) {
    f.elements.nombre_completo.value = (u.nombre || "").toUpperCase();
    f.elements.numero_documento.value = u.documento || "";
    if (u.tipo_doc) f.elements.tipo_documento.value = u.tipo_doc;
    if (u.departamento) { f.elements.departamento.value = u.departamento; L.llenarMunicipios(f.elements.departamento, f.elements.municipio, u.municipio); }
    const e = cfg.empresas.find(x => x.id === u.empresa_id);
    if (e) { f.elements.empresa.value = e.nombre; f.elements.nit_empresa.value = e.nit || ""; f.elements.arl.value = e.arl || ""; f.elements.sector.value = e.sector || ""; }
    else if (u.empresa) { f.elements.empresa.value = String(u.empresa).toUpperCase(); f.elements.nit_empresa.value = u.nit || ""; }
    const m = (u.matriculas && u.matriculas[0]) || null, k = m && cfg.cursos.find(x => x.id === m.curso_id);
    if (k && !f.elements.curso.value) { const s = $("#curso-cat"); s.value = String(k.id); s.dispatchEvent(new Event("change")); }
  }

  /* Dibuja el certificado en un lienzo usando el mismo código del PDF (certificado.js) con un adaptador. */
  function dibujarVista(canvas, r, fondo) {
    if (!canvas || !fondo.complete) return;
    const ctx = canvas.getContext("2d"), k = canvas.width / 792;
    ctx.setTransform(1, 0, 0, 1, 0, 0); ctx.clearRect(0, 0, canvas.width, canvas.height); ctx.scale(k, k);
    const st = { font: "normal", size: 12, color: "#000", fill: "#000", draw: "#000", lw: 1 };
    const rgb = a => `rgb(${a.join(",")})`;
    const d = {
      addImage: () => ctx.drawImage(fondo, 0, 0, 792, 612),
      setFont: (_, s) => { st.font = s; }, setFontSize: s => { st.size = s; },
      setTextColor: (...a) => { st.color = rgb(a); }, setFillColor: (...a) => { st.fill = rgb(a); }, setDrawColor: (...a) => { st.draw = rgb(a); },
      setLineWidth: w => { st.lw = w; },
      text: (t, x, y, o) => {
        ctx.save(); ctx.fillStyle = st.color;
        ctx.font = `${st.font.includes("italic") ? "italic " : ""}${st.font.includes("bold") ? "bold " : ""}${st.size}px Helvetica, Arial, Roboto, sans-serif`;
        const hs = (o && o.horizontalScale) || 1; ctx.translate(x, y); ctx.scale(hs, 1);
        if ("letterSpacing" in ctx) ctx.letterSpacing = ((o && o.charSpace) || 0) + "px";
        ctx.fillText(t, 0, 0); ctx.restore();
      },
      line: (x1, y1, x2, y2) => { ctx.save(); ctx.strokeStyle = st.draw; ctx.lineWidth = st.lw; ctx.beginPath(); ctx.moveTo(x1, y1); ctx.lineTo(x2, y2); ctx.stroke(); ctx.restore(); },
      rect: (x, y, w, h) => { ctx.fillStyle = st.fill; ctx.fillRect(x, y, w, h); },
      link: () => {}
    };
    try { Cert.dibujar(d, r, "x"); } catch (e) { console.error(e); }
  }

  /* ---------- Carga masiva desde Excel ----------
     El archivo se lee en el teléfono, se revisa y se envía por bloques. Usa el mismo código que el panel (carga.js). */
  let xlsx = null;
  const cargarXlsx = () => xlsx || (xlsx = new Promise((si, no) => {
    const s = document.createElement("script"); s.src = "vendor/xlsx.full.min.js"; s.onload = si;
    s.onerror = () => { xlsx = null; no(new Error("No se pudo abrir el lector de Excel.")); };
    document.head.appendChild(s);
  }));
  async function vCarga() {
    const vivo = entrar();
    cargando(true);
    let cfg; try { [cfg] = await Promise.all([cargarConfig(), cargarXlsx()]); } catch (e) { cargando(false); if (vivo()) vError(e, "Carga masiva", "certificados"); return; }
    cargando(false);
    if (!vivo()) return;
    pantalla(`
      <section class="tarjeta">
        <div class="grupo-titulo"><span class="num">1</span><h2 class="h2">Archivo de Excel</h2></div>
        <p class="peq texto-gris" style="margin-top:0">Elija el archivo guardado en ${EQUIPO}. Columnas obligatorias: nombre_completo, numero_documento, curso y fecha_expedicion.</p>
        <label class="btn btn--primario btn--bloque" for="sar-xls">${ICO.pdf} Elegir archivo</label>
        <input class="oculto" type="file" id="sar-xls" accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv,text/comma-separated-values">
        ${Api.esDemo ? "" : enWeb("/wp-content/plugins/sar-plataforma/datos/plantilla-carga-certificados.xlsx", "btn btn--borde btn--bloque", "Descargar la plantilla")}
      </section>
      <section class="tarjeta">
        <div class="grupo-titulo"><span class="num">2</span><h2 class="h2">Revisión</h2></div>
        <p id="sar-summary" class="carga-res">Aún no se ha cargado ningún archivo.</p>
        <div class="carga-tbl"><table id="sar-tbl"></table></div>
      </section>
      <section class="tarjeta">
        <div class="grupo-titulo"><span class="num">3</span><h2 class="h2">Guardar en la plataforma</h2></div>
        <label class="interruptor"><input type="checkbox" id="sar-aprobar" checked> <span>Guardar como aprobados</span></label>
        <label class="interruptor"><input type="checkbox" id="sar-upd"> <span>Actualizar los que ya existen (mismo código)</span></label>
        <button class="btn btn--primario btn--bloque" type="button" id="sar-gen" style="margin-top:14px" disabled>${ICO.ok} Guardar certificados</button>
        <p id="sar-status" class="peq" role="status"></p>
      </section>`, { titulo: "Carga masiva", atras: true, menu: "certificados" });
    window.SARP_CARGA = { ajustes: cfg.ajustes, lote: "A" + new Date().toISOString().replace(/\D/g, "").slice(0, 14), enviar: async d => {
      if (vivo()) editado = true; // pregunta antes de salir mientras se guarda
      try { return await Api.post("/certificados/carga", d, 90000); }
      catch (e) { if (e.status === 404) throw new Error("Falta actualizar el plugin SAR Plataforma a la versión 3.9.2 en la página."); throw e; }
    }, fin: txt => { if (vivo()) editado = false; else aviso("Carga de Excel. " + txt); } };
    window.SARCarga.iniciar();
  }

  /* PDF: en el teléfono se abre el menú de compartir (WhatsApp, correo, Drive, Archivos…); en un navegador se descarga. */
  async function compartirPdf(r) {
    const doc = Cert.pdf(r, await Cert.cargarFondo());
    const nombre = Cert.nombreArchivo(r);
    const P = window.Capacitor && window.Capacitor.isNativePlatform && window.Capacitor.isNativePlatform() ? window.Capacitor.Plugins : null;
    if (P && P.Filesystem && P.Share) {
      const base64 = doc.output("datauristring").split(",")[1];
      const w = await P.Filesystem.writeFile({ path: nombre, data: base64, directory: "CACHE" });
      await P.Share.share({ title: "Certificado " + r.nombre_completo, text: "Certificado del Instituto SAR · código " + r.codigo, url: w.uri, dialogTitle: "Enviar o guardar el certificado" });
      return;
    }
    const a = document.createElement("a"); a.href = URL.createObjectURL(doc.output("blob")); a.download = nombre; document.body.appendChild(a); a.click();
    setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 4000);
    aviso("PDF descargado.");
  }
  async function compartirTexto(titulo, url) {
    const P = window.Capacitor && window.Capacitor.isNativePlatform && window.Capacitor.isNativePlatform() ? window.Capacitor.Plugins : null;
    try {
      if (P && P.Share) return await P.Share.share({ title: titulo, text: titulo, url, dialogTitle: "Compartir" });
      if (navigator.share) return await navigator.share({ title: titulo, url });
      await navigator.clipboard.writeText(url); aviso("Enlace copiado.");
    } catch (e) { /* cancelado */ }
  }

  /* ---------- 6. Generar código rápido ---------- */
  async function vCodigo() {
    const vivo = entrar(); let codigo = "";
    const v = pantalla(`
      <section class="tarjeta" style="text-align:center">
        <span class="ceja">Código de verificación</span>
        <div id="cod" style="font:800 46px/1.1 'Barlow Condensed',Barlow;color:var(--verde-osc);margin:14px 0 6px;letter-spacing:.04em">…</div>
        <p class="texto-gris peq">Es el siguiente número libre de la plataforma. Queda reservado cuando guarde un certificado con él.</p>
        <div class="acciones"><button class="btn btn--primario btn--bloque" id="usar" disabled>${ICO.cert} Crear certificado con este código</button><button class="btn btn--borde btn--bloque" id="otro">${ICO.llave} Generar de nuevo</button></div>
      </section>`, { titulo: "Generar código", atras: true, menu: "inicio" });
    const gen = async () => { try { const r = await Api.get("/codigo-nuevo"); if (!vivo()) return; codigo = r.codigo; $("#cod", v).textContent = codigo; $("#usar", v).disabled = false; } catch (e) { if (vivo()) fallo(e); } };
    $("#otro", v).addEventListener("click", e => ocupado(e.currentTarget, gen));
    $("#usar", v).addEventListener("click", () => { sessionStorage.setItem("sar_prellenar", JSON.stringify({ codigo })); ir("cert/nuevo"); });
    gen();
  }

  /* ---------- 7. Estudiantes ---------- */
  const itemEst = u => `<a class="item" href="#est/${u.id}"><span class="item__ico">${iniciales(u.nombre)}</span><span class="item__txt"><b>${esc(u.nombre)}</b><small>${esc(u.tipo_doc + " " + u.documento)}${u.lugar ? " · " + esc(u.lugar) : ""}</small></span>${estadoHtml(u.estado, ESTADOS_U)}</a>`;
  let cacheEst = {};
  async function vEstudiantes(estado) {
    const vivo = entrar(); let pedido = 0;
    estado = estado || "";
    const v = pantalla(`
      <div class="pestanas" id="tabs">${[["pendiente", "Por aprobar"], ["aprobado", "Aprobados"], ["", "Todos"]].map(([k, t]) => `<button data-e="${k}" class="${k === estado ? "activo" : ""}">${t}</button>`).join("")}</div>
      <label class="buscar">${ICO.buscar}<input id="q" type="search" placeholder="Nombre, documento o correo" autocomplete="off"></label>
      <a class="btn btn--suave btn--bloque" href="#est/nuevo" style="margin-bottom:12px">+ Crear estudiante</a>
      <div class="lista" id="lista"></div>
      <button class="btn btn--borde btn--bloque mas" id="mas" hidden>Ver más</button>`, { titulo: "Estudiantes", menu: "estudiantes" });
    let pagina = 1, t = null;
    const cargar = async reset => {
      const n = ++pedido, vigente = () => vivo() && n === pedido;
      if (reset) { pagina = 1; $("#lista", v).innerHTML = '<div class="esqueleto"></div><div class="esqueleto"></div>'; }
      try {
        const r = await Api.get("/estudiantes", { estado, q: $("#q", v).value.trim(), pagina });
        if (!vigente()) return;
        r.items.forEach(u => { cacheEst[u.id] = u; });
        const html = r.items.map(itemEst).join("");
        if (reset) $("#lista", v).innerHTML = html || `<div class="vacio">${ICO.vacio}<p>No hay estudiantes con ese filtro.</p></div>`; else $("#lista", v).insertAdjacentHTML("beforeend", html);
        $("#mas", v).hidden = r.pagina >= r.paginas;
      } catch (e) { if (!vigente() || e.status === 401) return; if (!reset) { pagina--; return fallo(e); } $("#lista", v).innerHTML = `<div class="vacio">${esc(e.message)}</div>`; }
    };
    $("#tabs", v).addEventListener("click", e => { const b = e.target.closest("button"); if (!b) return; history.replaceState(null, "", "#estudiantes" + (b.dataset.e ? "/" + b.dataset.e : "")); estado = b.dataset.e; $$("#tabs button", v).forEach(x => x.classList.toggle("activo", x === b)); cargar(true); });
    $("#q", v).addEventListener("input", () => { clearTimeout(t); t = setTimeout(() => cargar(true), 350); });
    $("#mas", v).addEventListener("click", () => { pagina++; cargar(false); });
    cargar(true);
  }

  async function vEstudiante(id) {
    const vivo = entrar();
    let u = cacheEst[id], cfg;
    try { cfg = await cargarConfig(); if (!u) { const r = await Api.get("/estudiantes", { q: "" }); r.items.forEach(x => { cacheEst[x.id] = x; }); u = cacheEst[id]; } } catch (e) { if (vivo()) vError(e, "Estudiante", "estudiantes"); return; }
    if (!vivo()) return;
    if (!u) return vError(new Error("No se encontró el estudiante. Búsquelo en la lista."), "Estudiante", "estudiantes");
    const sug = cfg.empresas.find(e => u.empresa && !u.empresa_id && (e.nombre.toLowerCase().includes(String(u.empresa).toLowerCase()) || (u.nit && e.nit === u.nit)));
    const v = pantalla(`
      <section class="tarjeta" style="text-align:center">
        <span class="item__ico" style="margin:0 auto 10px;width:64px;height:64px;font-size:22px;border-radius:20px">${iniciales(u.nombre)}</span>
        <h1 class="h2">${esc(u.nombre)}</h1><p class="texto-gris" style="margin:4px 0 8px">${esc(u.tipo_doc + " " + u.documento)}</p>${estadoHtml(u.estado, ESTADOS_U)}
      </section>
      <section class="tarjeta"><dl class="datos">
        <dt>Correo</dt><dd>${esc(u.correo || "—")}</dd><dt>Celular</dt><dd>${esc(u.telefono || "—")}</dd>
        <dt>Lugar</dt><dd>${esc(u.lugar || "—")}</dd><dt>Empresa</dt><dd>${esc(u.empresa || "Individual")}</dd>
        <dt>Solicitó</dt><dd>${esc(u.curso_solicitado_nombre || "—")}</dd>
        <dt>Cursos</dt><dd>${u.matriculas.length ? u.matriculas.map(m => `<span class="chip">${esc(m.curso)} · ${m.progreso}%</span>`).join("") : "—"}</dd>
      </dl></section>
      <form class="tarjeta" id="f-est">
        <h2 class="h2">${u.estado === "aprobado" ? "Matricular en otro curso" : "Aprobar y matricular"}</h2>
        <label class="campo"><span>Curso</span><select name="curso"><option value="0">— Sin curso por ahora —</option>${cfg.cursos.map(k => `<option value="${k.id}"${k.id === u.curso_solicitado ? " selected" : ""}>${esc(k.titulo)}</option>`).join("")}</select></label>
        <label class="campo"><span>Empresa</span><select name="empresa"><option value="0">— Individual / sin cambio —</option>${cfg.empresas.map(e => `<option value="${e.id}"${(e.id === u.empresa_id || (sug && sug.id === e.id)) ? " selected" : ""}>${esc(e.nombre)}</option>`).join("")}</select></label>
        <div class="acciones">
          <button class="btn btn--primario btn--bloque" value="aprobado">${ICO.ok} ${u.estado === "aprobado" ? "Matricular" : "Aprobar y matricular"}</button>
          <a class="btn btn--suave btn--bloque" href="#" id="crear-cert">${ICO.cert} Crear su certificado</a>
          ${u.estado === "pendiente" ? '<button class="btn btn--peligro btn--bloque" value="rechazado">Rechazar solicitud</button>' : ""}
          ${u.estado === "aprobado" ? '<button class="btn btn--peligro btn--bloque" value="suspendido">Suspender cuenta</button>' : ""}
          ${["rechazado", "suspendido"].includes(u.estado) ? '<button class="btn btn--borde btn--bloque" value="aprobado">Reactivar cuenta</button>' : ""}
          ${Api.esDemo ? "" : enWeb("/wp-admin/admin.php?page=sar-estudiantes&ver=" + u.id, "btn btn--borde btn--bloque", ICO.web + " Eliminar o ver su avance en la plataforma")}
        </div>
      </form>`, { titulo: "Estudiante", atras: true, menu: "estudiantes" });
    $("#f-est", v).addEventListener("submit", async ev => {
      ev.preventDefault();
      const estado = ev.submitter.value, f = ev.target;
      if (u.estado === "aprobado" && estado === "aprobado" && !+f.curso.value && +f.empresa.value === (u.empresa_id || 0)) return aviso("Elija el curso en el que lo va a matricular.", "error");
      if (estado !== "aprobado" && !confirm(estado === "rechazado" ? "¿Rechazar esta solicitud?" : "¿Suspender la cuenta? El estudiante no podrá ingresar.")) return;
      await ocupado(ev.submitter, async () => {
        try { const r = await Api.post(`/estudiantes/${u.id}/estado`, { estado, curso: +f.curso.value, empresa: +f.empresa.value }); cacheEst[u.id] = r.estudiante; aviso(r.msg); vEstudiante(u.id); } catch (e) { fallo(e); }
      });
    });
    $("#crear-cert", v).addEventListener("click", e => {
      e.preventDefault();
      const emp = cfg.empresas.find(x => x.id === u.empresa_id);
      const k = cfg.cursos.find(x => x.id === ((u.matriculas[0] || {}).curso_id || u.curso_solicitado));
      const pre = { nombre_completo: u.nombre.toUpperCase(), tipo_documento: u.tipo_doc, numero_documento: u.documento, departamento: u.departamento, municipio: u.municipio, correo: u.correo };
      if (!emp && u.empresa) Object.assign(pre, { empresa: String(u.empresa).toUpperCase(), nit_empresa: u.nit || "" });
      if (emp) Object.assign(pre, { empresa: emp.nombre, nit_empresa: emp.nit, arl: emp.arl, sector: emp.sector });
      if (k) Object.assign(pre, { curso: k.nombre_cert, codigo_curso: k.codigo, intensidad_horas: k.horas, programa: k.programa, tipo_formacion: k.tipo_formacion || L.tipoPorTexto((k.programa || "") + " " + k.titulo), fecha_vencimiento: masMeses(hoy(), k.vigencia) });
      sessionStorage.setItem("sar_prellenar", JSON.stringify(pre)); ir("cert/nuevo");
    });
  }

  async function vEstudianteNuevo() {
    const vivo = entrar();
    let cfg; try { cfg = await cargarConfig(); } catch (e) { if (vivo()) vError(e, "Nuevo estudiante", "estudiantes"); return; }
    if (!vivo()) return;
    const v = pantalla(`
      <form class="tarjeta" id="f-nuevo">
        <h2 class="h2" style="margin-bottom:12px">Crear estudiante</h2>
        <label class="campo"><span>Nombres y apellidos *</span><input name="nombre" required maxlength="150"></label>
        <div class="fila2"><label class="campo"><span>Tipo</span><select name="tipo_doc">${opciones(Object.fromEntries(Object.keys(cfg.tipos_documento).map(k => [k, k])), "CC")}</select></label>
        <label class="campo"><span>Documento * (usuario)</span><input name="documento" required inputmode="numeric" maxlength="20"></label></div>
        <label class="campo"><span>Correo</span><input name="correo" type="email" maxlength="150"><small>Si tiene correo, le llega un enlace para crear su contraseña.</small></label>
        <label class="campo"><span>Celular</span><input name="telefono" inputmode="tel" maxlength="20"></label>
        <div class="campo"><span>Departamento y municipio donde trabaja</span><div class="ubicacion"><select name="departamento" data-sar-depto></select><select name="municipio" data-sar-municipio></select></div></div>
        <label class="campo"><span>Empresa</span><select name="empresa"><option value="0">— Individual —</option>${cfg.empresas.map(e => `<option value="${e.id}">${esc(e.nombre)}</option>`).join("")}</select></label>
        <label class="campo"><span>Matricular en</span><select name="curso"><option value="0">— Sin curso por ahora —</option>${cfg.cursos.map(k => `<option value="${k.id}">${esc(k.titulo)}</option>`).join("")}</select></label>
        <button class="btn btn--primario btn--bloque" type="submit">Crear y aprobar</button>
      </form>`, { titulo: "Nuevo estudiante", atras: true, menu: "estudiantes" });
    $("#f-nuevo", v).addEventListener("submit", async ev => {
      ev.preventDefault();
      const f = ev.target, d = Object.fromEntries(new FormData(f).entries());
      if (!d.nombre.trim() || d.documento.trim().length < 5) return aviso("Escriba el nombre y un documento válido.", "error");
      await ocupado(ev.submitter, async () => { try { const r = await Api.post("/estudiantes", d); cacheEst[r.estudiante.id] = r.estudiante; aviso(r.msg); history.replaceState(null, "", "#est/" + r.estudiante.id); vEstudiante(r.estudiante.id); } catch (e) { fallo(e); } });
    });
  }

  async function vEmpresaNueva() {
    const v = pantalla(`
      <form class="tarjeta" id="f-emp">
        <div class="grupo-titulo"><span class="num">${ICO.empresa}</span><h2 class="h2">Registrar empresa</h2></div>
        <label class="campo"><span>Razón social *</span><input name="nombre" required maxlength="150" style="text-transform:uppercase"></label>
        <div class="fila2"><label class="campo"><span>NIT</span><input name="nit" maxlength="30"></label><label class="campo"><span>ARL</span><input name="arl" maxlength="60" style="text-transform:uppercase"></label></div>
        <label class="campo"><span>Sector</span><input name="sector" maxlength="80" style="text-transform:uppercase" placeholder="MINERO Y ENERGETICO"></label>
        <div class="campo"><span>Departamento y municipio</span><div class="ubicacion"><select name="departamento" data-sar-depto></select><select name="municipio" data-sar-municipio></select></div></div>
        <button class="btn btn--primario btn--bloque" type="submit">Guardar empresa</button>
      </form>`, { titulo: "Nueva empresa", atras: true, menu: "certificados" });
    $("#f-emp", v).addEventListener("submit", async ev => {
      ev.preventDefault();
      const d = Object.fromEntries(new FormData(ev.target).entries());
      ["nombre", "arl", "sector"].forEach(k => { d[k] = d[k].toUpperCase(); });
      await ocupado(ev.submitter, async () => { try { const r = await Api.post("/empresas", d); await cargarConfig(true); const e = r.empresa; if (borrador && e) Object.assign(borrador.datos, { empresa: e.nombre, nit_empresa: e.nit || "", arl: e.arl || "", sector: e.sector || "" }); aviso(r.msg); editado = false; history.back(); } catch (e) { fallo(e); } });
    });
  }

  /* ---------- 8. Verificar ---------- */
  function vVerificar() {
    const vivo = entrar();
    const v = pantalla(`
      <form class="tarjeta" id="f-ver">
        <h2 class="h2" style="margin-bottom:10px">Verificar un certificado</h2>
        <label class="buscar">${ICO.qr}<input name="q" placeholder="Código (SAR10000) o documento" required autocapitalize="characters"></label>
        <button class="btn btn--primario btn--bloque" type="submit">Consultar</button>
      </form>
      <div class="lista" id="res"></div>`, { titulo: "Verificar", atras: true, menu: "inicio" });
    $("#f-ver", v).addEventListener("submit", async ev => {
      ev.preventDefault();
      const q = ev.target.q.value.trim(); if (!q) return;
      await ocupado(ev.submitter, async () => {
        try {
          const r = await Api.get("/certificados", { q });
          if (!vivo()) return;
          const hoyS = hoy();
          $("#res", v).innerHTML = r.items.length ? r.items.map(c => {
            const vigente = c.estado === "aprobado" && (!c.fecha_vencimiento || c.fecha_vencimiento >= hoyS);
            return `<a class="tarjeta" href="#cert/${c.id}" style="display:block;text-decoration:none;color:inherit;border-left:5px solid ${vigente ? "var(--verde)" : c.estado === "aprobado" ? "var(--ambar)" : "var(--rojo)"}">
              <span class="ceja" style="color:${vigente ? "var(--verde)" : c.estado === "aprobado" ? "var(--ambar)" : "var(--rojo)"}">${vigente ? "Válido y vigente" : c.estado === "aprobado" ? "Auténtico · vencido" : c.estado === "pendiente" ? "Pendiente de aprobación" : c.estado === "en_curso" ? "En curso: aún no aprobado" : "Anulado"}</span>
              <h3 class="h2" style="margin:4px 0 8px">${esc(c.nombre_completo)}</h3>
              <dl class="datos"><dt>Código</dt><dd>${esc(c.codigo)}</dd><dt>Curso</dt><dd>${esc(c.curso)}</dd><dt>Activación</dt><dd>${dmy(c.fecha_expedicion)}</dd><dt>Vence</dt><dd>${dmy(c.fecha_vencimiento)}</dd><dt>Radicado</dt><dd>${esc(c.mintrabajo)} · ${esc(c.ciudad)}</dd></dl></a>`;
          }).join("") : `<div class="vacio">${ICO.vacio}<p>No se encontró ningún certificado con «${esc(q)}».</p></div>`;
        } catch (e) { fallo(e); }
      });
    });
  }

  /* ---------- 8b. Resoluciones MinTrabajo ---------- */
  function alcanceRes(r, R) {
    const p = [];
    if ((r.cursos || []).length) p.push(r.cursos.length === 1 ? "Curso: " + ((R.cursos || []).find(c => String(c.id) === String(r.cursos[0])) || {}).titulo : r.cursos.length + " cursos");
    if ((r.areas || []).length) p.push("Área: " + r.areas.join(", "));
    if (r.tipo) p.push(R.tipos[r.tipo]);
    return p.join(" · ") || "Solo si se elige a mano";
  }
  async function vResoluciones() {
    const h = location.hash; cargando(true); let cfg;
    try { cfg = await cargarConfig(true); } catch (e) { cargando(false); if (location.hash === h) vError(e, "Códigos de aprobación", "ajustes"); return; }
    cargando(false);
    if (location.hash !== h) return; // la persona ya cambió de pantalla
    const R = cfg.radicados;
    pantalla(`
      <section class="tarjeta tarjeta--plana"><p class="peq" style="margin:0">El certificado toma el radicado en este orden: <b>1)</b> el elegido a mano, <b>2)</b> el del <b>curso</b>, <b>3)</b> el del <b>área</b>, <b>4)</b> el del <b>tipo de formación</b>. Siempre respeta el departamento.</p></section>
      <a class="btn btn--primario btn--bloque" href="#res/nueva" style="margin-bottom:14px">${ICO.mas} Agregar resolución</a>
      <div class="lista">${R.resoluciones.map(r => `<a class="item item--res" href="#res/${esc(r.id)}"><span class="item__ico">${ICO.sello}</span><span class="item__txt"><b>${esc(r.nombre)}</b><small>${esc(r.radicado)} · ${esc(r.sede)}</small><small>${esc(alcanceRes(r, R))} · ${esc(r.deptos.length ? r.deptos.map(L.nombreDepto).join(", ") : "Todo el país")}</small></span>${r.activa === false ? '<span class="estado estado--anulado">Inactiva</span>' : '<span class="estado estado--aprobado">Activa</span>'}</a>`).join("") || `<div class="vacio">${ICO.vacio}<p>No hay resoluciones.</p></div>`}</div>`, { titulo: "Códigos de aprobación", atras: true, menu: "ajustes" });
  }
  async function vResolucion(id) {
    const h = location.hash; cargando(true); let cfg;
    try { cfg = await cargarConfig(); } catch (e) { cargando(false); if (location.hash === h) vError(e, "Códigos de aprobación", "ajustes"); return; }
    cargando(false);
    if (location.hash !== h) return;
    const R = cfg.radicados, nueva = !id || id === "nueva";
    const r = nueva ? { id: "", nombre: "", radicado: "", sede: "", programa: "", tipo: "", deptos: [], cursos: [], areas: [], activa: true } : R.resoluciones.find(x => x.id === id);
    if (!r) { aviso("La resolución no existe.", "error"); return ir("resoluciones"); }
    const porArea = {}; (R.cursos || cfg.cursos).forEach(c => (porArea[c.area || "Otros cursos"] = porArea[c.area || "Otros cursos"] || []).push(c));
    const marcado = (lista, v) => (lista || []).map(String).includes(String(v)) ? " checked" : "";
    const v = pantalla(`
      <form id="f-res" novalidate>
        <section class="tarjeta">
          <div class="grupo-titulo"><span class="num">1</span><h2 class="h2">Datos del radicado</h2></div>
          <label class="campo"><span>Nombre *</span><input name="nombre" value="${esc(r.nombre)}" maxlength="120" required placeholder="Ej.: Espacios confinados · sede Yopal"></label>
          <label class="campo"><span>Número del radicado * (con espacios, como en el oficio)</span><input name="radicado" value="${esc(r.radicado)}" maxlength="60" required placeholder="08SE 2025 220000 0000 11365" autocapitalize="characters"><small>Se imprime: <b id="r-imp">${esc(r.impreso || "—")}</b></small></label>
          <label class="campo"><span>Sede que se imprime *</span><input name="sede" value="${esc(r.sede)}" maxlength="80" required placeholder="Yopal Casanare"></label>
          <label class="campo"><span>Programa de formación (opcional)</span><input name="programa" value="${esc(r.programa)}" maxlength="150" style="text-transform:uppercase"></label>
          <label class="interruptor"><input type="checkbox" name="activa"${r.activa !== false ? " checked" : ""}> <span>Activa (se aplica en certificados nuevos)</span></label>
        </section>
        <section class="tarjeta">
          <div class="grupo-titulo"><span class="num">2</span><h2 class="h2">¿A qué se aplica?</h2></div>
          <p class="peq texto-gris" style="margin-top:0">Marque cursos, áreas o un tipo (puede combinar). Sin nada marcado solo se usa si la elige a mano.</p>
          <label class="campo"><span>Tipo de formación</span><select name="tipo"><option value="">— Ninguno —</option>${Object.entries(R.tipos).filter(([k]) => k !== "otro").map(([k, t]) => `<option value="${k}"${k === r.tipo ? " selected" : ""}>${esc(t)}</option>`).join("")}</select></label>
          <details class="plegable"${(r.areas || []).length ? " open" : ""}><summary>Áreas completas <small>(${(r.areas || []).length} marcadas)</small></summary><div class="checks">${(R.areas || []).concat((r.areas || []).filter(a => !(R.areas || []).includes(a))).map(a => `<label><input type="checkbox" name="areas" value="${esc(a)}"${marcado(r.areas, a)}> ${esc(a)}</label>`).join("")}</div></details>
          <details class="plegable"${(r.cursos || []).length ? " open" : ""}><summary>Cursos <small>(${(r.cursos || []).length} marcados)</small></summary>
            <label class="buscar" style="margin:8px 0">${ICO.buscar}<input type="search" id="r-buscar" placeholder="Buscar curso"></label>
            <div class="checks" id="r-cursos">${Object.entries(porArea).map(([a, cs]) => `<p class="checks__t">${esc(a)}</p>${cs.map(c => `<label><input type="checkbox" name="cursos" value="${esc(c.id)}"${marcado(r.cursos, c.id)}> ${esc(c.titulo)}</label>`).join("")}`).join("")}</div></details>
        </section>
        <section class="tarjeta">
          <div class="grupo-titulo"><span class="num">3</span><h2 class="h2">Departamentos donde aplica</h2></div>
          <p class="peq texto-gris" style="margin-top:0">Ninguno marcado = todo el país.</p>
          <details class="plegable"${(r.deptos || []).length ? " open" : ""}><summary>Departamentos <small id="r-ndep">(${(r.deptos || []).length ? r.deptos.map(L.nombreDepto).join(", ") : "todo el país"})</small></summary><div class="checks checks--2">${L.deptos().map(d => `<label><input type="checkbox" name="deptos" value="${d.codigo}"${marcado(r.deptos, d.codigo)}> ${esc(d.nombre)}</label>`).join("")}</div></details>
        </section>
        <div class="acciones acciones-fijas">
          <button class="btn btn--primario btn--bloque" type="submit">${ICO.ok} ${nueva ? "Crear resolución" : "Guardar cambios"}</button>
          ${nueva ? "" : '<button class="btn btn--peligro btn--bloque" type="button" id="r-borrar">Borrar</button>'}
        </div>
      </form>`, { titulo: nueva ? "Nueva resolución" : "Resolución", atras: true, menu: "ajustes" });
    const f = $("#f-res", v);
    f.elements.radicado.addEventListener("input", () => { $("#r-imp", v).textContent = L.impreso(f.elements.radicado.value) || "—"; });
    const sin = t => String(t).toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
    $("#r-buscar", v).addEventListener("input", e => {
      const t = sin(e.target.value);
      $$("#r-cursos label", v).forEach(l => { l.style.display = t && !sin(l.textContent).includes(t) ? "none" : ""; });
      // Oculta los títulos de área que se quedaron sin cursos visibles.
      $$("#r-cursos .checks__t", v).forEach(h => { let n = h.nextElementSibling, hay = false; while (n && n.tagName === "LABEL") { if (n.style.display !== "none") hay = true; n = n.nextElementSibling; } h.style.display = hay ? "" : "none"; });
    });
    // Cuenta en vivo lo marcado en cada lista plegable.
    $$("details.plegable", v).forEach(d => d.addEventListener("change", () => {
      const sm = $("summary small", d); if (!sm || sm.id === "r-ndep") return;
      const n = $$("input:checked", d).length, esArea = !!$("input[name=areas]", d);
      sm.textContent = "(" + n + (esArea ? (n === 1 ? " marcada)" : " marcadas)") : (n === 1 ? " marcado)" : " marcados)"));
    }));
    $$("input[name=deptos]", f).forEach(i => i.addEventListener("change", () => { const l = $$("input[name=deptos]:checked", f).map(x => L.nombreDepto(x.value)); $("#r-ndep", v).textContent = "(" + (l.join(", ") || "todo el país") + ")"; }));
    const marcados = n => $$(`input[name=${n}]:checked`, f).map(i => i.value);
    f.addEventListener("submit", async e => {
      e.preventDefault();
      const d = { nombre: f.elements.nombre.value.trim(), radicado: f.elements.radicado.value.trim(), sede: f.elements.sede.value.trim(), programa: f.elements.programa.value.trim().toUpperCase(), tipo: f.elements.tipo.value, activa: f.elements.activa.checked, cursos: marcados("cursos").map(x => isNaN(+x) ? x : +x), areas: marcados("areas"), deptos: marcados("deptos") };
      if (!d.nombre || !d.radicado || !d.sede) return aviso("Complete el nombre, el número del radicado y la sede.", "error");
      await ocupado(e.submitter, async () => {
        try { const j = await Api.post("/resoluciones" + (nueva ? "" : "/" + r.id), d); await cargarConfig(true); aviso(j.msg || "Resolución guardada."); ir("resoluciones"); }
        catch (err) { fallo(err); }
      });
    });
    const bb = $("#r-borrar", v);
    if (bb) bb.addEventListener("click", async e => {
      if (!confirm("¿Borrar la resolución «" + r.nombre + "»? Los certificados ya emitidos no cambian.")) return;
      await ocupado(e.currentTarget, async () => { try { await Api.post("/resoluciones/" + r.id + "/borrar"); await cargarConfig(true); aviso("Resolución borrada."); ir("resoluciones"); } catch (err) { fallo(err); } });
    });
  }

  /* ---------- 9. Ajustes ---------- */
  async function vAjustes() {
    const vivo = entrar();
    if (!Api.esDemo) { try { await cargarConfig(); } catch (e) { /* sin conexión: se muestra igual */ } }
    if (!vivo()) return;
    const u = Api.usuario || {};
    const v = pantalla(`
      <section class="tarjeta">
        <span class="ceja">Plataforma conectada</span>
        <div class="sitio-chip" style="margin:10px 0 12px"><span class="punto"></span><span>${esc(Api.esDemo ? "Modo demostración" : Api.url + CAMPUS)}</span></div>
        ${Api.esDemo ? "" : enWeb(CAMPUS, "btn btn--primario btn--bloque", ICO.web + " Abrir el campus virtual") + `<button class="btn btn--borde btn--bloque" type="button" id="enviar-link" style="margin:10px 0">${ICO.compartir} Compartir el enlace</button>`}
        ${FIJA ? "" : '<a class="btn btn--suave btn--bloque" href="#conexion/editar">Cambiar la dirección (link)</a>'}
      </section>
      ${Api.esDemo ? "" : `<section class="tarjeta">
        <span class="ceja">Correo de recuperación</span>
        <p class="peq texto-gris" style="margin:8px 0 12px">Si olvida la contraseña, el enlace para crear una nueva llega a este correo.</p>
        <div class="sitio-chip"><span class="punto" ${config && config.cuenta && config.cuenta.correo_ok === false ? 'style="background:var(--rojo)"' : ""}></span><span>${esc(config && config.cuenta ? config.cuenta.correo || "Sin correo" : "—")}</span></div>
        <a class="btn btn--suave btn--bloque" href="#correo">Registrar o cambiar el correo</a>
      </section>`}
      <section class="tarjeta">
        <span class="ceja">Radicados MinTrabajo</span>
        <p class="peq texto-gris" style="margin:8px 0 12px">Cree o corrija las resoluciones y asígnelas a cursos, áreas o tipos de formación.</p>
        <a class="btn btn--suave btn--bloque" href="#resoluciones">Códigos de aprobación</a>
      </section>
      <section class="tarjeta">
        <span class="ceja">Sesión</span>
        <dl class="datos" style="margin:10px 0 12px"><dt>Usuario</dt><dd>${esc(u.nombre || "—")}</dd><dt>Ingreso como</dt><dd>${esc(u.usuario || "—")}</dd></dl>
        <button class="btn btn--borde btn--bloque" id="recargar">Actualizar cursos y empresas</button>
        <button class="btn btn--peligro btn--bloque" id="salir" style="margin-top:10px">Cerrar sesión</button>
        ${Api.esDemo ? '<button class="btn btn--borde btn--bloque" id="reiniciar" style="margin-top:10px">Borrar los datos de la demostración</button>' : ""}
      </section>
      <section class="tarjeta tarjeta--plana" style="text-align:center">
        <img src="img/logo-sar.png" alt="" style="width:140px"><p class="peq texto-gris">SAR Administrador 1.6 · Ingeniería & Servicios SAR<br>Conectada al campus virtual del Instituto SAR</p>
      </section>`, { titulo: "Ajustes", menu: "ajustes" });
    const en = $("#enviar-link", v); if (en) en.addEventListener("click", () => compartirTexto("Campus virtual del Instituto SAR", Api.url + CAMPUS));
    $("#recargar", v).addEventListener("click", async e => ocupado(e.currentTarget, async () => { try { await cargarConfig(true); aviso("Datos actualizados."); } catch (err) { fallo(err); } }));
    $("#salir", v).addEventListener("click", async e => { if (!confirm("¿Cerrar la sesión en " + EQUIPO + "?")) return; await ocupado(e.currentTarget, () => Api.salir()); config = null; ir("ingreso"); });
    const re = $("#reiniciar", v); if (re) re.addEventListener("click", () => { window.SARDemo.reiniciar(); config = null; aviso("Demostración reiniciada."); ir("inicio"); });
  }

  /* ---------- Correo de recuperación del administrador ---------- */
  async function vCorreo() {
    const vivo = entrar();
    try { await cargarConfig(); } catch (e) { /* se muestra igual */ }
    if (!vivo()) return;
    const c = (config && config.cuenta) || {};
    const v = pantalla(`
      <form class="tarjeta" id="f-correo">
        <span class="ceja">Correo de recuperación</span>
        <p class="peq texto-gris" style="margin:8px 0 14px">Escriba un correo real que usted revise. Si olvida la contraseña, «¿Olvidó su contraseña?» le enviará allí un enlace para crear una nueva.</p>
        ${c.correo ? `<p class="peq">Correo actual: <b>${esc(c.correo)}</b>${c.correo_ok === false ? ' <span style="color:var(--rojo)">(no sirve para recuperar la cuenta)</span>' : ""}</p>` : ""}
        <label class="campo"><span>Correo electrónico</span><input name="correo" type="email" autocomplete="email" autocapitalize="off" required maxlength="100"></label>
        <label class="campo"><span>Repita el correo</span><input name="correo2" type="email" autocomplete="off" autocapitalize="off" required maxlength="100"></label>
        <label class="campo"><span>Su contraseña actual (para confirmar que es usted)</span><input name="clave" type="password" autocomplete="current-password" required></label>
        <button class="btn btn--primario btn--bloque" type="submit">${ICO.ok} Guardar correo</button>
      </form>`, { titulo: "Correo de recuperación", atras: true, menu: "ajustes" });
    $("#f-correo", v).addEventListener("submit", async ev => {
      ev.preventDefault();
      const f = ev.target, correo = f.correo.value.trim().toLowerCase();
      if (correo !== f.correo2.value.trim().toLowerCase()) return aviso("Los dos correos no coinciden.", "error");
      await ocupado(ev.submitter || $("button", f), async () => {
        try {
          await Api.post("/cuenta/correo", { correo, clave: f.clave.value });
          config = null;
          aviso("Correo guardado. Le llegará un mensaje de confirmación.");
          ir("ajustes");
        } catch (e) { fallo(e); f.clave.value = ""; }
      });
    });
  }

  /* ---------- Enrutador ---------- */
  function enrutar() {
    const h = decodeURIComponent(location.hash.replace(/^#/, ""));
    const [vista, arg] = h.split("/");
    entrar(); cargando(false);
    if (!["cert", "empresa", "resoluciones", "res"].includes(vista)) borrador = null;
    if (vista === "conexion" && !FIJA) return vConexion(arg === "editar");
    if (!Api.conectado) return vEnlazar();
    if (vista === "ingreso") return Api.sesion ? ir("inicio") : vIngreso();
    if (!Api.sesion) return vIngreso();
    switch (vista) {
      case "certificados": return vCertificados(arg);
      case "cert": return vCertificado(arg === "nuevo" ? 0 : +arg);
      case "carga": return vCarga();
      case "codigo": return vCodigo();
      case "estudiantes": return vEstudiantes(arg);
      case "est": return arg === "nuevo" ? vEstudianteNuevo() : vEstudiante(+arg);
      case "empresa": return vEmpresaNueva();
      case "verificar": return vVerificar();
      case "resoluciones": return vResoluciones();
      case "res": return vResolucion(arg);
      case "ajustes": return vAjustes();
      case "correo": return vCorreo();
      default: return vInicio();
    }
  }
  window.addEventListener("hashchange", enrutar);

  /* ---------- Botón o gesto «Atrás» del teléfono ----------
     Sin esto Android cierra la app desde cualquier pantalla. Ahora vuelve a la pantalla anterior del menú
     y solo sale desde el inicio, tocando «Atrás» dos veces. */
  const PADRE = { empresa: "certificados", carga: "certificados", cert: "certificados", est: "estudiantes", res: "resoluciones", resoluciones: "ajustes", correo: "ajustes" };
  let salida = 0;
  $("#vista").addEventListener("input", e => { if (e.target.closest("#f-cert, #f-est, #f-nuevo, #f-emp, #f-res")) editado = true; });
  function atras(App) {
    const vista = decodeURIComponent(location.hash.replace(/^#/, "")).split("/")[0];
    const destino = !Api.conectado ? "" : !Api.sesion ? (vista === "conexion" ? "ingreso" : "")
      : vista === "" || vista === "inicio" ? "" : (borrador && vista !== "res" ? borrador.ruta.slice(1) : "") || PADRE[vista] || (vista === "conexion" ? "ajustes" : "inicio");
    if (destino) {
      if (!puedeSalir()) return;
      return ir(destino);
    }
    if (Date.now() - salida < 2500) return App.exitApp();
    salida = Date.now(); aviso("Toque «Atrás» otra vez para salir.");
  }
  const nativa = window.Capacitor && window.Capacitor.isNativePlatform && window.Capacitor.isNativePlatform() && window.Capacitor.Plugins.App;
  if (nativa) nativa.addListener("backButton", () => atras(nativa));

  enrutar();
})();
