/* Prototipo del Campus Virtual SAR: estudiante + panel del administrador.
   Replica las pantallas del plugin sar-plataforma (WordPress) contra la API /api/sar (Netlify Functions + Blobs). */
(function () {
  "use strict";
  const $app = document.getElementById("app");
  const esc = s => String(s == null ? "" : s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const pad = n => String(n).padStart(2, "0");
  const dmy = ymd => { const m = String(ymd || "").match(/^(\d{4})-(\d{2})-(\d{2})/); return m ? `${m[3]}-${m[2]}-${m[1]}` : ""; };
  const hoy = () => { const d = new Date(); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; };
  const TIPOS = { lectura: "Lectura", video: "Video", evaluacion: "Evaluación", taller: "Taller (entrega del estudiante)" };
  const TIPOS_DOC = { CC: "Cédula de ciudadanía", TI: "Tarjeta de identidad", CE: "Cédula de extranjería", PPT: "Permiso por protección temporal", PEP: "Permiso especial de permanencia", PA: "Pasaporte", RC: "Registro civil" };
  const ICON = {
    lectura: '<path d="M4 5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2V5z"/><path d="M8 7h6M8 11h6"/>',
    video: '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10 9l5 3-5 3V9z"/>',
    evaluacion: '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/>',
    taller: '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4 2.6-2.6z"/>',
    ok: '<path d="M20 6L9 17l-5-5"/>', cert: '<circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/>',
    salir: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>', flecha: '<path d="M5 12h14M13 6l6 6-6 6"/>',
    candado: '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>', usuario: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'
  };
  const ic = n => `<svg class="sarc-i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICON[n] || ""}</svg>`;

  /* ---------- API y sesión ---------- */
  let token = localStorage.getItem("sar_token") || sessionStorage.getItem("sar_token") || "";
  let YO = null; // datos del usuario: cursos, matrículas, progreso, certificados
  let flash = null;
  async function api(accion, datos = {}) {
    let r;
    try { r = await fetch("/api/sar", { method: "POST", headers: { "content-type": "application/json", authorization: "Bearer " + token }, body: JSON.stringify({ accion, datos }) }); }
    catch (e) { throw new Error("No hay conexión con el servidor. Revise su internet."); }
    let j = null; try { j = await r.json(); } catch (e) { /* no JSON */ }
    if (r.status === 401 && token && !["ingreso"].includes(accion)) { cerrarSesionLocal(); flash = { t: "error", m: (j && j.error) || "Su sesión terminó." }; ir("#/ingresar"); throw new Error((j && j.error) || "Sesión terminada"); }
    if (!r.ok || !j) throw new Error((j && j.error) || "El servidor respondió " + r.status);
    return j;
  }
  function cerrarSesionLocal() { token = ""; YO = null; ADM = null; localStorage.removeItem("sar_token"); sessionStorage.removeItem("sar_token"); }
  async function cargarYo() { YO = await api("yo"); return YO; }
  const ir = h => { if (location.hash === h) render(); else location.hash = h; };
  function toast(m, t = "ok") { const e = document.getElementById("toast"); e.textContent = m; e.className = "toast is-" + t + " is-on"; clearTimeout(toast.t); toast.t = setTimeout(() => e.classList.remove("is-on"), 4200); }
  const aviso = () => { if (!flash) return ""; const f = flash; flash = null; return `<div class="sarc-aviso sarc-aviso--${f.t === "error" ? "error" : f.t === "info" ? "info" : "ok"}">${esc(f.m)}</div>`; };
  const cargando = b => { if (b) { b.disabled = true; b.classList.add("is-cargando"); } };
  const listo = b => { if (b) { b.disabled = false; b.classList.remove("is-cargando"); } };
  const leerForm = f => Object.fromEntries([...new FormData(f).entries()].map(([k, v]) => [k, typeof v === "string" ? v : v]));
  window.addEventListener("hashchange", render);

  /* ---------- Enrutador ---------- */
  async function render() {
    const h = location.hash.replace(/^#\/?/, "");
    const [vista, a, b] = h.split("/");
    window.scrollTo(0, 0);
    try {
      if (vista === "recuperar") return a ? vClaveNueva(a) : vRecuperar();
      if (!token) {
        if (vista === "registro") return vRegistro(a);
        if (vista === "catalogo") return vCatalogo();
        if (vista === "enviado") return pintar(`<div class="sarc-card sarc-centro"><div class="sarc-sello">${ic("ok")}</div><h2>Solicitud enviada</h2><p>El Instituto SAR revisará sus datos. Cuando el administrador apruebe su cuenta podrá ingresar con su número de documento y la contraseña que eligió.</p><a class="sarc-btn sarc-btn--primario" href="#/ingresar">Volver al ingreso</a></div>`);
        return vIngreso();
      }
      if (!YO) await cargarYo();
      if (YO.usuario.clave_inicial) return vPerfil();
      if (vista === "admin") { if (YO.usuario.rol !== "admin") return ir("#/"); return window.SARAdmin(a, b); }
      if (vista === "curso") return vCurso(a);
      if (vista === "leccion") return vLeccion(a, b);
      if (vista === "certificados") return vCertificados();
      if (vista === "perfil") return vPerfil();
      if (vista === "catalogo") return vCatalogo();
      return vInicio();
    } catch (e) { if (token) pintar(barra() + `<div class="sarc-aviso sarc-aviso--error">${esc(e.message)}</div>`); else vIngreso(); }
  }
  function pintar(html) {
    $app.innerHTML = html;
    $app.querySelectorAll(".sarc-anim").forEach(el => el.classList.add("is-visible"));
    const t = $app.querySelector("h1"); document.title = (t ? t.textContent + " · " : "") + "Campus Virtual SAR";
  }
  // Mostrar contraseña
  $app.addEventListener("click", e => {
    const b = e.target.closest(".sarc-ver"); if (!b) return;
    const i = b.parentElement.querySelector("input"); const ver = i.type === "password"; i.type = ver ? "text" : "password"; b.textContent = ver ? "Ocultar" : "Ver";
  });

  /* ---------- Sin sesión ---------- */
  function vIngreso() {
    pintar(`${aviso()}<section class="sarc-acceso">
      <div class="sarc-acceso__intro sarc-anim">
        <span class="sarc-eyebrow">Campus Virtual · Instituto SAR</span>
        <h1>Aprenda a trabajar seguro, a su ritmo</h1>
        <p>Ingrese con su número de documento y la contraseña aprobada por el Instituto SAR. Solo verá los cursos en los que está inscrito, de forma individual o por su empresa.</p>
        <ul class="sarc-checks"><li>${ic("ok")} Lecturas, videos, evaluaciones y talleres</li><li>${ic("ok")} Avance guardado en su cuenta</li><li>${ic("ok")} Certificado oficial con código QR de verificación</li></ul>
      </div>
      <form class="sarc-card sarc-form sarc-anim" id="f-ingreso">
        <h2>Ingresar</h2>
        <label for="sarc-u">Número de documento o correo</label>
        <input id="sarc-u" name="usuario" autocomplete="username" required maxlength="100">
        <label for="sarc-p">Contraseña</label>
        <div class="sarc-pass"><input id="sarc-p" type="password" name="clave" autocomplete="current-password" required maxlength="100"><button type="button" class="sarc-ver" aria-label="Mostrar contraseña">Ver</button></div>
        <label class="sarc-check"><input type="checkbox" name="recordar" value="1"> Mantener la sesión abierta</label>
        <button class="sarc-btn sarc-btn--primario sarc-btn--bloque" type="submit">Ingresar al campus</button>
        <p class="sarc-mini"><a href="#/recuperar">¿Olvidó su contraseña?</a></p>
        <hr><p class="sarc-mini">¿Aún no tiene cuenta? <a class="sarc-link-fuerte" href="#/registro">Solicitar acceso</a></p>
        <p class="sarc-mini"><a href="#/catalogo">Ver todos los cursos</a></p>
        <div class="sarc-admin-acceso">${ic("candado")}<span><b>Administradores e instructores</b> Ingresan en este mismo formulario con su usuario de administrador para gestionar cursos, estudiantes y certificados.</span></div>
      </form></section>`);
    const f = document.getElementById("f-ingreso");
    $app.querySelectorAll(".demo-llenar").forEach(b => b.onclick = () => { f.usuario.value = b.dataset.u; f.clave.value = b.dataset.p; f.querySelector("button[type=submit]").focus(); });
    f.onsubmit = async e => {
      e.preventDefault(); const b = f.querySelector("button[type=submit]"); cargando(b);
      try {
        const r = await api("ingreso", leerForm(f));
        token = r.token; (f.recordar.checked ? localStorage : sessionStorage).setItem("sar_token", token);
        YO = null; await cargarYo();
        ir(r.usuario.rol === "admin" ? "#/admin" : "#/");
      } catch (err) { listo(b); toast(err.message, "error"); }
    };
  }

  function vRecuperar() {
    pintar(`<form class="sarc-card sarc-form" id="f-rec" style="max-width:480px;margin:2rem auto"><h1 class="sarc-h2">Recuperar la contraseña</h1>
      <p>Escriba su usuario o su correo. El enlace para poner una contraseña nueva llega al correo registrado del administrador.</p>
      <label for="rec-u">Usuario o correo</label><input id="rec-u" name="usuario" autocomplete="username" required maxlength="150">
      <button class="sarc-btn sarc-btn--primario sarc-btn--bloque" type="submit">Enviar el enlace</button><p class="sarc-mini"><a href="#/ingresar">← Volver al ingreso</a></p></form>`);
    const f = document.getElementById("f-rec");
    f.onsubmit = async e => { e.preventDefault(); const b = f.querySelector("button"); cargando(b);
      try { const r = await api("recuperar", leerForm(f)); f.innerHTML = `<h1 class="sarc-h2">Revise su correo</h1><p>${esc(r.msg)}</p><p class="sarc-mini"><a href="#/ingresar">← Volver al ingreso</a></p>`; }
      catch (err) { listo(b); toast(err.message, "error"); } };
  }
  function vClaveNueva(enlace) {
    pintar(`<form class="sarc-card sarc-form" id="f-nueva" style="max-width:480px;margin:2rem auto"><h1 class="sarc-h2">Contraseña nueva del administrador</h1>
      <label for="cn-1">Contraseña nueva (mínimo 8)</label><div class="sarc-pass"><input id="cn-1" type="password" name="nueva" minlength="8" maxlength="100" autocomplete="new-password" required><button type="button" class="sarc-ver" aria-label="Mostrar contraseña">Ver</button></div>
      <label for="cn-2">Escríbala otra vez</label><div class="sarc-pass"><input id="cn-2" type="password" name="nueva2" maxlength="100" autocomplete="new-password" required><button type="button" class="sarc-ver" aria-label="Mostrar contraseña">Ver</button></div>
      <button class="sarc-btn sarc-btn--primario sarc-btn--bloque" type="submit">Guardar y entrar al panel</button><p class="sarc-mini"><a href="#/recuperar">Pedir otro enlace</a></p></form>`);
    const f = document.getElementById("f-nueva");
    f.onsubmit = async e => { e.preventDefault(); const b = f.querySelector("[type=submit]");
      if (f.nueva.value !== f.nueva2.value) return toast("Las dos contraseñas no son iguales.", "error");
      cargando(b);
      try {
        const r = await api("recuperar_cambiar", { token: enlace, nueva: f.nueva.value });
        cerrarSesionLocal(); const i = await api("ingreso", { usuario: r.usuario, clave: f.nueva.value });
        token = i.token; sessionStorage.setItem("sar_token", token); await cargarYo();
        toast("Contraseña guardada. Su usuario es: " + r.usuario); ir("#/admin");
      } catch (err) { listo(b); toast(err.message, "error"); } };
  }

  let CATALOGO = null;
  async function catalogo() { return CATALOGO || (CATALOGO = await fetch("/api/sar?accion=catalogo").then(r => r.json())); }
  function porArea(cursos) { const a = {}; for (const c of cursos) (a[c.area] = a[c.area] || []).push(c); return a; }

  async function vRegistro(cursoId) {
    const cat = await catalogo();
    if (!cat.registro_abierto) return pintar(`<div class="sarc-card sarc-centro"><h2>El registro está cerrado</h2><p>Comuníquese con el Instituto SAR.</p></div>`);
    const areas = porArea(cat.cursos.filter(c => c.inscripcion !== "cerrada"));
    pintar(`<section class="sarc-registro"><div class="sarc-head sarc-anim"><span class="sarc-eyebrow">Solicitud de acceso</span><h1>Cree su cuenta del campus</h1>
      <p>El Instituto SAR revisa cada solicitud. Cuando el administrador la apruebe, podrá ingresar al curso en el que se inscribió (o al que le asigne su empresa).</p></div>
      <form class="sarc-card sarc-form sarc-grid2 sarc-anim" id="f-reg">
        <div class="sarc-hp" aria-hidden="true"><label>Sitio web <input name="web" tabindex="-1" autocomplete="off"></label></div>
        <div class="sarc-col2"><label for="r-n">Nombres y apellidos completos *</label><input id="r-n" name="nombre" required maxlength="150" autocomplete="name"></div>
        <div><label for="r-t">Tipo de documento *</label><select id="r-t" name="tipo_doc">${Object.entries(TIPOS_DOC).map(([k, v]) => `<option value="${k}">${k} · ${v}</option>`).join("")}</select></div>
        <div><label for="r-d">Número de documento *</label><input id="r-d" name="documento" required maxlength="20" inputmode="numeric" pattern="[A-Za-z0-9]{5,20}"><small>Será su usuario para ingresar.</small></div>
        <div><label for="r-c">Correo electrónico *</label><input id="r-c" type="email" name="correo" required maxlength="150" autocomplete="email"></div>
        <div><label for="r-tel">Celular</label><input id="r-tel" name="telefono" maxlength="20" inputmode="tel" autocomplete="tel"></div>
        <div><label for="r-e">Empresa (si viene por una empresa)</label><input id="r-e" name="empresa" maxlength="150"></div>
        <div><label for="r-nit">NIT de la empresa</label><input id="r-nit" name="nit" maxlength="30"></div>
        <div class="sarc-col2"><label>Departamento y municipio donde trabaja *</label><div class="sar-lugar"><select name="departamento" data-sar-depto required aria-label="Departamento"><option value="">— Departamento —</option></select><select name="municipio" data-sar-municipio required aria-label="Municipio"><option value="">— Primero el departamento —</option></select></div><small>Define el radicado del Ministerio de Trabajo que lleva su certificado.</small></div>
        <div class="sarc-col2"><label for="r-cu">Curso al que se inscribe</label><select id="r-cu" name="curso"><option value="">— Lo asigna el Instituto o mi empresa —</option>
          ${Object.entries(areas).map(([a, l]) => `<optgroup label="${esc(a)}">${l.map(c => `<option value="${c.id}" ${c.id === cursoId ? "selected" : ""}>${esc(c.titulo)}</option>`).join("")}</optgroup>`).join("")}</select></div>
        <div><label for="r-p1">Contraseña *</label><div class="sarc-pass"><input id="r-p1" type="password" name="clave" required minlength="8" maxlength="100" autocomplete="new-password"><button type="button" class="sarc-ver">Ver</button></div><small>Mínimo 8 caracteres.</small></div>
        <div><label for="r-p2">Repita la contraseña *</label><input id="r-p2" type="password" name="clave2" required minlength="8" maxlength="100" autocomplete="new-password"></div>
        <label class="sarc-check sarc-col2"><input type="checkbox" name="acepto" value="1" required> Autorizo el tratamiento de mis datos personales según la política del Instituto SAR (Ley 1581 de 2012).</label>
        <div class="sarc-col2"><button class="sarc-btn sarc-btn--primario" type="submit">Enviar solicitud</button> <a class="sarc-btn sarc-btn--suave" href="#/ingresar">Ya tengo cuenta</a></div>
      </form></section>`);
    const f = document.getElementById("f-reg");
    window.SARLugar.enlazar(f);
    f.onsubmit = async e => {
      e.preventDefault(); const b = f.querySelector("button[type=submit]"); cargando(b);
      const d = leerForm(f); d.acepto = f.acepto.checked;
      try { await api("registro", d); ir("#/enviado"); } catch (err) { listo(b); toast(err.message, "error"); }
    };
  }

  async function vCatalogo() {
    const cat = await catalogo();
    const areas = porArea(cat.cursos);
    const mat = id => YO && YO.matriculas.some(m => m.curso === id);
    pintar(`${token ? barra() : ""}<section class="sarc-catalogo"><div class="sarc-head sarc-anim"><span class="sarc-eyebrow">Catálogo · ${cat.cursos.length} cursos</span><h1>Cursos virtuales y diplomados</h1>
      <p>Todos los cursos del Instituto SAR, por área. Para estudiar, solicite acceso: el instituto aprueba su cuenta y lo matricula en el curso, de forma individual o por su empresa.</p>
      <nav class="sarc-areas" aria-label="Áreas">${Object.keys(areas).map((a, i) => `<a href="javascript:void(0)" data-area="${i}">${esc(a)} <small>${areas[a].length}</small></a>`).join("")}</nav></div>
      ${Object.entries(areas).map(([a, l], i) => `<h2 class="sarc-h2" id="area-${i}">${esc(a)}</h2><ul class="sarc-cat">${l.map(c => `<li class="sarc-cat__item sarc-anim"><span class="sarc-cat__img" style="--img:url('${esc(c.portada)}')"></span>
        <span class="sarc-cat__txt"><b>${esc(c.titulo)}</b><small>${c.n ? c.n + " lecciones" + (c.horas ? " · " + esc(c.horas) + " h" : "") : "Contenido en preparación"}</small></span>
        ${mat(c.id) ? `<a class="sarc-btn sarc-btn--primario sarc-btn--peq" href="#/curso/${c.id}">Entrar</a>` : !token && c.inscripcion !== "cerrada" ? `<a class="sarc-btn sarc-btn--suave sarc-btn--peq" href="#/registro/${c.id}">Inscribirme</a>` : ""}</li>`).join("")}</ul>`).join("")}
      ${!token ? `<p class="sarc-centro"><a class="sarc-btn sarc-btn--primario" href="#/ingresar">Ya tengo cuenta: ingresar</a></p>` : ""}</section>`);
    $app.querySelectorAll("[data-area]").forEach(a => a.onclick = () => document.getElementById("area-" + a.dataset.area).scrollIntoView({ behavior: "smooth" }));
  }

  /* ---------- Con sesión (estudiante) ---------- */
  function barra() {
    const u = YO.usuario, adm = u.rol === "admin";
    return `<nav class="sarc-barra" aria-label="Campus"><a class="sarc-barra__marca" href="#/"><span>Campus</span> SAR</a><div class="sarc-barra__links">
      <a href="#/">Mis cursos</a><a href="#/certificados">Mis certificados</a><a href="#/catalogo">Catálogo</a>
      <a href="#/perfil">${ic("usuario")} ${esc(u.nombre.split(" ")[0])}</a>
      ${adm ? `<a href="#/admin/certificados">Administrar certificados</a><a href="#/admin">Panel del campus</a>` : ""}
      <a class="sarc-salir" href="javascript:void(0)" data-salir>${ic("salir")} Salir</a></div></nav>`;
  }
  $app.addEventListener("click", async e => {
    if (!e.target.closest("[data-salir]")) return;
    e.preventDefault(); try { await api("salir"); } catch (err) { /* igual sale */ }
    cerrarSesionLocal(); flash = { t: "ok", m: "Sesión cerrada." }; ir("#/ingresar");
  });
  const leccionesDe = c => c.modulos.flatMap(m => m.lecciones.map(l => ({ ...l, modulo: m.titulo })));
  const hecha = (l, p) => !!p && (["evaluacion", "taller"].includes(l.tipo) ? p.estado === "aprobado" : true);
  const matDe = cid => YO.matriculas.find(m => m.curso === cid);

  function tarjeta(c, m) {
    const pct = m ? m.progreso : 0, url = `#/curso/${c.id}`;
    return `<article class="sarc-curso sarc-anim"><a href="${url}" class="sarc-curso__img"><img src="${esc(c.portada)}" alt="" loading="lazy"></a><div class="sarc-curso__cuerpo">
      <div class="sarc-curso__meta"><span>${esc(c.nivel || "Curso")}</span>${c.horas ? `<span>${esc(c.horas)} horas</span>` : ""}${m && m.estado === "completada" ? '<span class="sarc-chip sarc-chip--ok">Completado</span>' : ""}</div>
      <h3><a href="${url}">${esc(c.titulo)}</a></h3><p>${esc((c.resumen || "").split(" ").slice(0, 22).join(" "))}</p>
      ${m ? `<div class="sarc-progreso" role="progressbar" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100" aria-label="Avance"><span style="--p:${pct}%"></span></div><p class="sarc-mini">${pct} % completado</p>` : ""}
      <a class="sarc-btn sarc-btn--primario sarc-btn--peq" href="${url}">${m && pct ? "Continuar" : "Ver curso"} ${ic("flecha")}</a></div></article>`;
  }

  function vInicio() {
    const u = YO.usuario, adm = u.rol === "admin";
    const mats = YO.matriculas, hechos = mats.filter(m => m.estado === "completada").length;
    const cursoDe = id => YO.cursos.find(c => c.id === id);
    pintar(`${barra()}${aviso()}<header class="sarc-head sarc-anim"><span class="sarc-eyebrow">Bienvenido</span><h1>Hola, ${esc(u.nombre.split(" ")[0])}</h1>
      ${mats.length ? `<div class="sarc-stats"><div><b>${mats.length}</b><span>cursos inscritos</span></div><div><b>${hechos}</b><span>completados</span></div></div>` : ""}</header>
      ${adm ? `<div class="sarc-aviso sarc-aviso--info">Está viendo el campus como administrador: puede abrir cualquier curso para revisarlo. Las evaluaciones se califican pero no se guardan. <a href="#/admin">Ir al panel del campus →</a></div>` : ""}
      <h2 class="sarc-h2">Mis cursos</h2><div class="sarc-cursos">${mats.map(m => cursoDe(m.curso)).filter(Boolean).map(c => tarjeta(c, matDe(c.id))).join("")}</div>
      ${!mats.length && !adm ? `<div class="sarc-card sarc-centro"><h3>Aún no tiene cursos asignados</h3><p>El administrador del Instituto SAR le asignará el curso en el que se inscribió. Si cree que es un error, comuníquese con el Instituto.</p></div>` : ""}
      ${adm ? `<h2 class="sarc-h2">Cursos con contenido (vista de administrador)</h2><div class="sarc-cursos">${YO.cursos.filter(c => leccionesDe(c).length).map(c => tarjeta(c)).join("")}</div>` : ""}`);
  }

  function puedeVer(c) { return c && (YO.usuario.rol === "admin" || matDe(c.id)); }
  function sinAcceso() { pintar(barra() + `<div class="sarc-card sarc-centro">${ic("candado")}<h2>No tiene acceso a este curso</h2><p>Solo puede ver los cursos en los que el administrador lo inscribió.</p><a class="sarc-btn sarc-btn--suave" href="#/">Volver a mis cursos</a></div>`); }

  function vCurso(id) {
    const c = YO.cursos.find(x => x.id === id);
    if (!puedeVer(c)) return sinAcceso();
    const m = matDe(id), p = YO.progreso, ls = leccionesDe(c);
    const sig = ls.find(l => !hecha(l, p[l.id]));
    const pct = m ? m.progreso : 0;
    pintar(`${barra()}<section class="sarc-hero" style="--img:url('${esc(c.portada)}')"><div class="sarc-hero__txt sarc-anim">
      <a class="sarc-volver" href="#/">← Mis cursos</a><span class="sarc-eyebrow">${esc(c.nivel || "Curso")}${c.horas ? " · " + esc(c.horas) + " horas" : ""}</span>
      <h1>${esc(c.titulo)}</h1>${c.resumen ? `<p>${esc(c.resumen)}</p>` : ""}
      ${m ? `<div class="sarc-progreso sarc-progreso--grande" role="progressbar" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100" aria-label="Avance del curso"><span style="--p:${pct}%"></span></div><p class="sarc-mini">${pct} % completado</p>` : ""}
      ${sig ? `<a class="sarc-btn sarc-btn--primario" href="#/leccion/${c.id}/${sig.id}">${pct ? "Continuar: " : "Empezar: "}${esc(sig.titulo)}</a>` : m && m.estado === "completada" ? `<a class="sarc-btn sarc-btn--primario" href="#/certificados">${ic("cert")} Ver mi certificado</a>` : ""}
      </div></section>
      <div class="sarc-dos"><div>
        ${c.aprenderas && c.aprenderas.length ? `<div class="sarc-card sarc-anim"><h2 class="sarc-h3">Lo que aprenderá</h2><ul class="sarc-checks sarc-checks--2">${c.aprenderas.map(a => `<li>${ic("ok")} ${esc(a)}</li>`).join("")}</ul></div>` : ""}
        <h2 class="sarc-h2">Contenido del curso</h2>
        ${c.modulos.map((mod, i) => { const ok = mod.lecciones.filter(l => hecha(l, p[l.id])).length; const abierto = sig ? mod.lecciones.some(l => l.id === sig.id) : i === 0;
          return `<details class="sarc-modulo sarc-anim" ${abierto ? "open" : ""}><summary><span class="sarc-modulo__n">${i + 1}</span><span class="sarc-modulo__t">${esc(mod.titulo)}<small>${ok} de ${mod.lecciones.length} completadas</small></span></summary>
          <ol class="sarc-lista">${mod.lecciones.map(l => { const h = hecha(l, p[l.id]); return `<li class="${h ? "is-hecha" : ""}"><a href="#/leccion/${c.id}/${l.id}"><span class="sarc-lista__i">${ic(h ? "ok" : l.tipo)}</span><span>${esc(l.titulo)}<small>${TIPOS[l.tipo]}${l.minutos ? " · " + l.minutos + " min" : ""}</small></span></a></li>`; }).join("")}</ol></details>`; }).join("")}
        ${!c.modulos.length ? "<p>Este curso aún no tiene lecciones publicadas.</p>" : ""}
      </div><aside class="sarc-card sarc-lateral sarc-anim"><h2 class="sarc-h3">Acerca del curso</h2><div class="sarc-contenido">${c.descripcion || `<p>${esc(c.resumen || "")}</p>`}</div>
        <dl class="sarc-datos">${c.horas ? `<dt>Intensidad</dt><dd>${esc(c.horas)} horas</dd>` : ""}<dt>Lecciones</dt><dd>${ls.length}</dd><dt>Certificado</dt><dd>Al completar el curso y ser aprobado por el Instituto SAR</dd></dl></aside></div>`);
  }

  function videoHtml(url) {
    if (!url) return '<div class="sarc-aviso sarc-aviso--info">Esta lección de video aún no tiene enlace. El administrador lo agrega en Panel › Cursos.</div>';
    let m = url.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/), src = "";
    if (m) src = "https://www.youtube-nocookie.com/embed/" + m[1] + "?rel=0&modestbranding=1";
    else if ((m = url.match(/vimeo\.com\/(?:video\/)?(\d+)(?:\/([a-z0-9]+))?/))) src = "https://player.vimeo.com/video/" + m[1] + (m[2] ? "?h=" + m[2] : "");
    else if (/\.(mp4|webm|ogv)(\?.*)?$/i.test(url)) return `<div class="sarc-video"><video controls preload="metadata" controlslist="nodownload" src="${esc(url)}"></video></div>`;
    else return `<p><a href="${esc(url)}" target="_blank" rel="noopener">Abrir el video</a></p>`;
    return `<div class="sarc-video"><iframe src="${esc(src)}" title="Video de la lección" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>`;
  }

  async function vLeccion(cid, lid, resultado) {
    const c = YO.cursos.find(x => x.id === cid);
    if (!puedeVer(c)) return sinAcceso();
    const ls = leccionesDe(c), pos = ls.findIndex(l => l.id === lid), l = ls[pos];
    if (!l) return pintar(barra() + '<div class="sarc-card sarc-centro"><h2>Lección no encontrada</h2></div>');
    const m = matDe(cid);
    if (m && m.estado === "activa" && ["lectura", "video"].includes(l.tipo) && !YO.progreso[l.id]) {
      try { await api("leccion", { curso: cid, leccion: lid }); await cargarYo(); } catch (e) { toast(e.message, "error"); }
    }
    const p = YO.progreso, pl = p[l.id], m2 = matDe(cid);
    const prev = ls[pos - 1], next = ls[pos + 1];
    pintar(`${barra()}<div class="sarc-reproductor"><aside class="sarc-temario" aria-label="Temario"><a class="sarc-volver" href="#/curso/${c.id}">← ${esc(c.titulo)}</a>
      ${m2 ? `<div class="sarc-progreso" aria-hidden="true"><span style="--p:${m2.progreso}%"></span></div><p class="sarc-mini">${m2.progreso} % completado</p>` : ""}
      ${c.modulos.map(mod => `<p class="sarc-temario__mod">${esc(mod.titulo)}</p><ol>${mod.lecciones.map(x => { const h = hecha(x, p[x.id]); return `<li class="${x.id === l.id ? "is-actual" : ""} ${h ? "is-hecha" : ""}"><a href="#/leccion/${c.id}/${x.id}" ${x.id === l.id ? 'aria-current="page"' : ""}>${ic(h ? "ok" : x.tipo)} ${esc(x.titulo)}</a></li>`; }).join("")}</ol>`).join("")}
      </aside><article class="sarc-leccion sarc-anim"><span class="sarc-eyebrow">${TIPOS[l.tipo]} · ${esc(l.modulo)}</span><h1>${esc(l.titulo)}</h1>
      ${l.tipo === "video" ? videoHtml(l.video) : ""}<div class="sarc-contenido">${l.contenido || ""}</div>
      ${l.tipo === "evaluacion" ? evaluacionHtml(l, pl, m2, resultado) : ""}${l.tipo === "taller" ? tallerHtml(l, pl, m2) : ""}
      <nav class="sarc-pasos">${prev ? `<a class="sarc-btn sarc-btn--suave" href="#/leccion/${c.id}/${prev.id}">← Anterior</a>` : "<span></span>"}
      ${next ? `<a class="sarc-btn sarc-btn--primario" href="#/leccion/${c.id}/${next.id}">Siguiente: ${esc(next.titulo)} →</a>` : `<a class="sarc-btn sarc-btn--primario" href="#/curso/${c.id}">Volver al curso</a>`}</nav></article></div>`);
    const fq = document.getElementById("f-quiz");
    if (fq) {
      fq.addEventListener("change", e => { if (e.target.type === "radio") e.target.closest("fieldset").querySelectorAll(".sarc-opcion").forEach(x => x.classList.toggle("is-elegida", x.contains(e.target))); });
      fq.onsubmit = async e => {
        e.preventDefault(); const b = fq.querySelector("button[type=submit]");
        const resp = l.preguntas.map((q, i) => { const r = fq.querySelector(`input[name="r${i}"]:checked`); return r ? +r.value : null; });
        if (resp.some(x => x === null)) { toast("Responda todas las preguntas antes de enviar.", "error"); return; }
        cargando(b);
        try { const r = await api("evaluar", { curso: cid, leccion: lid, respuestas: resp }); await cargarYo(); await vLeccion(cid, lid, r.resultado); const el = $app.querySelector(".sarc-resultado"); if (el) el.scrollIntoView({ behavior: "smooth", block: "center" }); }
        catch (err) { listo(b); toast(err.message, "error"); }
      };
    }
    const ft = document.getElementById("f-taller");
    if (ft) ft.onsubmit = async e => {
      e.preventDefault(); const b = ft.querySelector("button[type=submit]"); cargando(b);
      try {
        const d = { curso: cid, leccion: lid, respuesta: ft.respuesta.value };
        const f = ft.archivo && ft.archivo.files[0];
        if (f) {
          if (f.size > YO.ajustes.max_archivo_mb * 1048576) throw new Error("El archivo supera " + YO.ajustes.max_archivo_mb + " MB");
          d.archivo = { nombre: f.name, tipo: f.type, datos: await new Promise((ok, no) => { const r = new FileReader(); r.onload = () => ok(String(r.result).split(",")[1]); r.onerror = no; r.readAsDataURL(f); }) };
        }
        await api("taller", d); await cargarYo(); toast("Taller entregado. El instructor lo revisará."); vLeccion(cid, lid);
      } catch (err) { listo(b); toast(err.message, "error"); }
    };
  }

  function evaluacionHtml(l, pl, m, resNuevo) {
    const preg = l.preguntas || [], min = l.nota_minima || YO.ajustes.nota_minima, usado = pl ? pl.intentos || 0 : 0;
    const res = resNuevo || (pl && pl.respuesta && typeof pl.respuesta === "object" ? pl.respuesta : null);
    let h = `<div class="sarc-eval"><div class="sarc-eval__info"><span>${preg.length} preguntas</span><span>Para aprobar: ${min} %</span>${l.intentos ? `<span>Intentos: ${usado} de ${l.intentos}</span>` : ""}${l.final ? '<span class="sarc-chip">Evaluación final</span>' : ""}</div>`;
    if (res) {
      const ap = res.nota >= min;
      h += `<div id="resultado" class="sarc-resultado ${ap ? "is-ok" : "is-mal"}"><div class="sarc-anillo" style="--p:${res.nota}"><b>${res.nota}%</b></div><div><h3>${ap ? "¡Aprobado!" : "Aún no aprueba"}</h3><p>${res.buenas} de ${res.total} respuestas correctas.${ap ? "" : " Repase el material y vuelva a intentarlo."}${!m ? " (Vista de administrador: no se guarda.)" : ""}</p></div></div>`;
      if (res.repaso && res.repaso.length) h += `<div class="sarc-repaso"><h4>Para repasar</h4><ul>${res.repaso.map(r => `<li><b>${esc(r.p)}</b>${r.e ? "<br>" + esc(r.e) : ""}</li>`).join("")}</ul></div>`;
    }
    const aprobado = pl && pl.estado === "aprobado";
    if (!preg.length) return h + "<p>Esta evaluación aún no tiene preguntas.</p></div>";
    if (l.intentos && usado >= l.intentos && !aprobado) return h + '<div class="sarc-aviso sarc-aviso--error">Usó todos los intentos permitidos. Comuníquese con su instructor para habilitar un nuevo intento.</div></div>';
    if (m && m.estado === "completada" && aprobado) return h + "</div>";
    return h + `<form class="sarc-form sarc-quiz" id="f-quiz">${preg.map((q, i) => `<fieldset class="sarc-pregunta"><legend><span>${i + 1}</span> ${esc(q.pregunta)}</legend>
      ${q.opciones.map((o, j) => `<label class="sarc-opcion"><input type="radio" name="r${i}" value="${j}"> <span>${esc(o)}</span></label>`).join("")}</fieldset>`).join("")}
      <button class="sarc-btn sarc-btn--primario" type="submit">${res ? "Enviar de nuevo" : "Enviar respuestas"}</button></form></div>`;
  }
  function tallerHtml(l, pl, m) {
    const E = { enviado: ["Entregado · pendiente de revisión del instructor", "info"], aprobado: ["Aprobado por el instructor", "ok"], reprobado: ["Devuelto para corregir", "error"] };
    let h = '<div class="sarc-taller">';
    if (pl && E[pl.estado]) h += `<div class="sarc-aviso sarc-aviso--${E[pl.estado][1]}"><b>${E[pl.estado][0]}</b>${pl.comentario ? "<br>Comentario: " + esc(pl.comentario) : ""}</div>`;
    if (pl && pl.estado === "aprobado") return h + "</div>";
    if (!m) return h + '<div class="sarc-aviso sarc-aviso--info">Vista de administrador: el estudiante verá aquí el formulario para escribir su respuesta' + (l.archivo ? " y adjuntar un archivo" : "") + ".</div></div>";
    return h + `<form class="sarc-form" id="f-taller"><label for="sarc-resp">Su respuesta</label><textarea id="sarc-resp" name="respuesta" rows="8" maxlength="20000">${esc(pl && typeof pl.respuesta === "string" ? pl.respuesta : "")}</textarea>
      ${l.archivo ? `<label for="sarc-arch">Adjuntar archivo (PDF, Word, Excel, JPG o PNG; máximo ${YO.ajustes.max_archivo_mb} MB)</label><input id="sarc-arch" type="file" name="archivo" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">${pl && pl.archivo ? `<p class="sarc-mini">Ya adjuntó «${esc(pl.archivo.nombre)}». Si sube otro, reemplaza el anterior.</p>` : ""}` : ""}
      <button class="sarc-btn sarc-btn--primario" type="submit">${pl ? "Enviar de nuevo" : "Entregar taller"}</button></form></div>`;
  }

  function vCertificados() {
    const ks = YO.certificados, h = hoy();
    pintar(`${barra()}<header class="sarc-head sarc-anim"><span class="sarc-eyebrow">Mis certificados</span><h1>Certificados</h1><p>El certificado se habilita para descarga cuando el Instituto SAR confirma sus datos. Cada certificado tiene un código QR que permite verificarlo en línea.</p></header>
      ${!ks.length ? `<div class="sarc-card sarc-centro"><div class="sarc-sello">${ic("cert")}</div><h3>Aún no tiene certificados</h3><p>Complete su curso para solicitar el certificado.</p></div>` :
      `<div class="sarc-certs">${ks.map((k, i) => { const ok = k.estado === "aprobado"; const vig = k.fecha_vencimiento ? (k.fecha_vencimiento >= h ? "Vigente hasta " + dmy(k.fecha_vencimiento) : "Vencido el " + dmy(k.fecha_vencimiento)) : "";
        return `<article class="sarc-cert sarc-anim"><div class="sarc-cert__sello">${ic("cert")}</div><div class="sarc-cert__txt"><h3>${esc((k.curso + " " + (k.codigo_curso || "")).trim())}</h3>
        <p class="sarc-mini">${ok ? `Código <b>${esc(k.codigo)}</b> · Activado ${dmy(k.fecha_expedicion)}${vig ? " · " + vig : ""}` : k.estado === "anulado" ? "Anulado" : k.estado === "en_curso" ? "Curso en progreso: sus datos ya quedaron registrados en el certificado" : "En revisión por el Instituto SAR"}</p></div>
        ${ok ? `<button type="button" class="sarc-btn sarc-btn--primario sarc-btn--peq" data-pdf="${i}">Descargar PDF</button>` : `<span class="sarc-chip">${k.estado === "anulado" ? "Anulado" : k.estado === "en_curso" ? "Se expide al terminar el curso" : "Pendiente de aprobación"}</span>`}</article>`; }).join("")}</div>`}`);
    $app.querySelectorAll("[data-pdf]").forEach(b => b.onclick = async () => {
      const t = b.textContent; b.disabled = true; b.textContent = "Generando…";
      try { await window.SARCert.descargar(ks[+b.dataset.pdf].datos); } catch (e) { toast("No se pudo generar el certificado: " + e.message, "error"); }
      b.disabled = false; b.textContent = t;
    });
  }

  function vPerfil() {
    const u = YO.usuario;
    pintar(`${barra()}<header class="sarc-head sarc-anim"><span class="sarc-eyebrow">Mi cuenta</span><h1>${esc(u.nombre)}</h1></header>${u.clave_inicial ? '<div class="sarc-aviso sarc-aviso--error"><b>Cambie la contraseña para entrar al panel.</b> La actual es la que se entregó con el prototipo y otras personas pueden conocerla. Ahora hay datos reales de estudiantes: elija una propia y guárdela en un lugar seguro.</div>' : ""}
      <div class="sarc-dos"><form class="sarc-card sarc-form" id="f-perfil"><h2 class="sarc-h3">Mis datos</h2>
        <dl class="sarc-datos"><dt>Documento</dt><dd>${esc(u.tipo_doc)} ${esc(u.documento || u.usuario)}</dd><dt>Empresa</dt><dd>${esc(u.empresa || "—")}</dd></dl>
        <label for="p-c">Correo</label><input id="p-c" type="email" name="correo" value="${esc(u.correo)}" required>
        <label for="p-t">Celular</label><input id="p-t" name="telefono" value="${esc(u.telefono || "")}">
        <h3 class="sarc-h3" style="margin-top:1.2rem">Cambiar contraseña</h3>
        <label for="p-a">Contraseña actual</label><input id="p-a" type="password" name="actual" autocomplete="current-password">
        <label for="p-n">Nueva contraseña (mínimo 8)</label><input id="p-n" type="password" name="nueva" minlength="8" autocomplete="new-password">
        <button class="sarc-btn sarc-btn--primario" type="submit">Guardar cambios</button></form>
        <aside class="sarc-card sarc-lateral"><h2 class="sarc-h3">¿Datos incorrectos?</h2><p>Su nombre y documento aparecen en el certificado. Si hay un error, pida al Instituto SAR que lo corrija antes de aprobar su certificado.</p></aside></div>`);
    const f = document.getElementById("f-perfil");
    f.onsubmit = async e => { e.preventDefault(); const b = f.querySelector("button"); cargando(b); try { await api("perfil", leerForm(f)); const antes = u.clave_inicial; await cargarYo(); toast("Datos guardados."); if (antes && !YO.usuario.clave_inicial) return ir("#/admin"); vPerfil(); } catch (err) { listo(b); toast(err.message, "error"); } };
  }

  /* ---------- Exponer utilidades para el panel ---------- */
  let ADM = null;
  window.SAR = { api, esc, dmy, hoy, ic, pintar, toast, cargando, listo, leerForm, ir, TIPOS, TIPOS_DOC, cargarYo, get YO() { return YO; }, get ADM() { return ADM; }, set ADM(v) { ADM = v; }, videoHtml };
  const s = document.createElement("script"); s.src = "admin.js?v=6"; s.onload = render; document.body.appendChild(s);
})();
