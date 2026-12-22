/* Asistente del curso: ventana de chat. La misma en WordPress y en el prototipo; solo cambia la función «enviar».
   La conversación vive en sessionStorage (se borra al cerrar la pestaña o al salir de la cuenta). */
(function () {
  "use strict";
  const PRE = "sar_ia_";
  const el = (tag, clase, texto) => { const e = document.createElement(tag); if (clase) e.className = clase; if (texto != null) e.textContent = texto; return e; };

  // Texto con **negrita** y listas. Todo entra como texto: nunca se interpreta HTML de la respuesta.
  function linea(destino, t) {
    t.split(/\*\*(.+?)\*\*/g).forEach((p, i) => { if (p) destino.append(i % 2 ? el("strong", "", p) : p); });
    return destino;
  }
  function formato(destino, texto) {
    let ul = null;
    texto.split(/\n+/).map(x => x.trim()).filter(Boolean).forEach(l => {
      const m = l.match(/^[-*•]\s+(.*)/);
      if (m) { if (!ul) { ul = el("ul"); destino.append(ul); } ul.append(linea(el("li"), m[1])); }
      else { ul = null; destino.append(linea(el("p"), l.replace(/^#+\s*/, ""))); }
    });
  }

  const leer = k => { try { const v = JSON.parse(sessionStorage.getItem(k)); return Array.isArray(v) ? v : []; } catch (e) { return []; } };
  const guardar = (k, v) => { try { sessionStorage.setItem(k, JSON.stringify(v.slice(-30))); } catch (e) { /* sin almacenamiento: solo dura en esta página */ } };
  function olvidar() {
    try { Object.keys(sessionStorage).filter(k => k.startsWith(PRE)).forEach(k => sessionStorage.removeItem(k)); } catch (e) { /* nada que borrar */ }
  }

  /** op: { titulo, clave, leccion: bool, enviar(pregunta, historial) => Promise<{texto, lecciones, fallo}> } */
  function montar(contenedor, op) {
    const k = PRE + op.clave, kAbierto = k + "_abierto";
    let hist = leer(k), ocupado = false;
    const raiz = el("div", "sar-ia");
    raiz.innerHTML = `<button type="button" class="sar-ia__abrir" aria-expanded="false" aria-controls="sar-ia-panel"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-8 8H4l2-3.2A8 8 0 1 1 21 12z"/><path d="M9 11h.01M13 11h.01M17 11h.01"/></svg>¿Tiene dudas?</button>
      <section class="sar-ia__panel" id="sar-ia-panel" role="dialog" aria-labelledby="sar-ia-t" hidden>
        <header class="sar-ia__cab"><div><b id="sar-ia-t">Asistente del curso</b><small></small></div><button type="button" class="sar-ia__borrar">Borrar</button><button type="button" class="sar-ia__cerrar" aria-label="Cerrar el asistente">×</button></header>
        <div class="sar-ia__log" role="log" aria-live="polite" tabindex="0" aria-label="Conversación"></div>
        <form class="sar-ia__form"><textarea rows="1" maxlength="600" aria-label="Su pregunta" placeholder="Escriba su pregunta" required></textarea><button type="submit">Enviar</button></form>
        <p class="sar-ia__nota">Responde una inteligencia artificial con el contenido del curso y puede equivocarse. No escriba datos personales.</p>
      </section>`;
    const $ = s => raiz.querySelector(s);
    const abrir = $(".sar-ia__abrir"), panel = $(".sar-ia__panel"), log = $(".sar-ia__log"), form = $("form"), txt = $("textarea"), btn = $("form button"), borrar = $(".sar-ia__borrar");
    $(".sar-ia__cab small").textContent = op.titulo;

    function burbuja(m) {
      const b = el("div", "sar-ia__m sar-ia__m--" + (m.de === "yo" ? "yo" : "ia") + (m.error ? " sar-ia__m--error" : ""));
      if (m.de === "yo") b.textContent = m.texto; else formato(b, m.texto);
      if (m.lecciones && m.lecciones.length) {
        const f = el("div", "sar-ia__fuentes", m.fallo ? "" : "Para repasar:");
        m.lecciones.forEach(l => { const a = el("a", "", l.titulo); if (/^(https?:\/\/|#\/)/.test(l.url)) a.href = l.url; f.append(a); });
        b.append(f);
      }
      log.append(b); log.scrollTop = log.scrollHeight;
      return b;
    }
    function pintar() {
      log.textContent = "";
      burbuja({ de: "ia", texto: "Hola. Pregúnteme lo que no haya quedado claro del curso." });
      hist.forEach(burbuja);
      borrar.hidden = !hist.length;
      if (!hist.length) {
        const g = el("div", "sar-ia__ideas");
        (op.leccion ? ["Explíqueme esta lección más fácil", "¿Cuáles son las ideas principales de esta lección?"] : ["¿De qué trata este curso?", "¿Cómo obtengo mi certificado?"])
          .forEach(t => { const b = el("button", "", t); b.type = "button"; b.onclick = () => preguntar(t); g.append(b); });
        log.append(g);
      }
    }
    function ver(si, foco) {
      panel.hidden = !si; abrir.hidden = si; raiz.classList.toggle("is-abierto", si); abrir.setAttribute("aria-expanded", String(si));
      try { si ? sessionStorage.setItem(kAbierto, "1") : sessionStorage.removeItem(kAbierto); } catch (e) { /* no se recuerda */ }
      if (si) log.scrollTop = log.scrollHeight;
      if (foco) (si ? txt : abrir).focus();
    }
    async function preguntar(p) {
      if (ocupado) return;
      ocupado = btn.disabled = borrar.disabled = true;
      const previo = hist.filter(m => !m.error && !m.fallo).slice(-4).map(m => ({ de: m.de, texto: m.texto }));
      hist.push({ de: "yo", texto: p }); guardar(k, hist); pintar();
      const espera = el("div", "sar-ia__m sar-ia__m--ia"); espera.innerHTML = '<span class="screen-reader-text">Escribiendo…</span><span class="sar-ia__puntos" aria-hidden="true"><i></i><i></i><i></i></span>';
      log.append(espera); log.scrollTop = log.scrollHeight;
      let r;
      try { const x = await op.enviar(p, previo); r = { de: "ia", texto: String(x.texto || ""), lecciones: x.lecciones || [], fallo: !!x.fallo }; }
      catch (e) { r = { de: "ia", error: true, texto: e.message || "No se pudo enviar la pregunta." }; }
      espera.remove(); hist.push(r); guardar(k, hist); burbuja(r);
      ocupado = btn.disabled = borrar.disabled = false;
    }
    abrir.onclick = () => ver(true, true);
    $(".sar-ia__cerrar").onclick = () => ver(false, true);
    panel.addEventListener("keydown", e => { if (e.key === "Escape") { e.stopPropagation(); ver(false, true); } });
    borrar.onclick = () => { hist = []; guardar(k, hist); pintar(); txt.focus(); };
    txt.addEventListener("input", () => { txt.style.height = "auto"; txt.style.height = Math.min(txt.scrollHeight + 3, 120) + "px"; });
    txt.addEventListener("keydown", e => { if (e.key === "Enter" && !e.shiftKey && !e.isComposing) { e.preventDefault(); form.requestSubmit(); } });
    form.addEventListener("submit", e => {
      e.preventDefault(); e.stopPropagation(); // el campus bloquea el botón de los formularios normales al enviar
      const p = txt.value.trim(); if (p.length < 3 || ocupado) return;
      txt.value = ""; txt.style.height = "auto"; preguntar(p);
    });
    pintar();
    contenedor.append(raiz);
    let estaba = false; try { estaba = sessionStorage.getItem(kAbierto) === "1"; } catch (e) { /* cerrado */ }
    // En pantallas pequeñas no se reabre solo: taparía la lección.
    if (estaba && window.matchMedia("(min-width: 641px)").matches) ver(true, false);
    return raiz;
  }

  window.SARAsistente = { montar, olvidar };

  // WordPress: los datos vienen en el atributo data-sar-asistente.
  document.querySelectorAll("[data-sar-asistente]").forEach(c => {
    const d = JSON.parse(c.dataset.sarAsistente);
    montar(c, {
      titulo: d.titulo, clave: d.usuario + "_" + d.curso, leccion: !!d.leccion,
      async enviar(pregunta, historial) {
        let r, j = null;
        try { r = await fetch(d.ruta, { method: "POST", credentials: "same-origin", headers: { "content-type": "application/json", accept: "application/json", "X-WP-Nonce": d.nonce }, body: JSON.stringify({ curso: d.curso, leccion: d.leccion, pregunta, historial }) }); }
        catch (e) { throw new Error("No hay conexión. Revise su internet e intente de nuevo."); }
        try { j = await r.json(); } catch (e) { /* no es JSON */ }
        if (r.ok && j) return j;
        if (j && j.code === "rest_cookie_invalid_nonce" || r.status === 401) throw new Error("La página expiró. Actualícela e intente de nuevo.");
        throw new Error(j && j.message || "No se pudo enviar la pregunta. Intente de nuevo.");
      }
    });
  });
  document.addEventListener("click", e => { if (e.target.closest && e.target.closest(".sarc-salir")) olvidar(); });
})();
