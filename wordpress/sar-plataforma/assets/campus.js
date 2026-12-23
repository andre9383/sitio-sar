/* SAR Plataforma: detalles de interfaz del campus (animaciones de entrada, contadores, mostrar contraseña). */
(function () {
  "use strict";
  const raiz = document.querySelector("[data-sarc]") || document.querySelector(".sarc");
  if (!raiz) return;
  const reducir = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // Aparición escalonada al entrar en pantalla.
  const anims = raiz.querySelectorAll(".sarc-anim");
  if (!reducir && "IntersectionObserver" in window) {
    raiz.classList.add("sarc--js");
    let n = 0;
    const io = new IntersectionObserver(es => es.forEach(e => {
      if (e.isIntersecting) { e.target.style.setProperty("--d", (n++ % 6) * 70 + "ms"); e.target.classList.add("is-visible"); io.unobserve(e.target); }
    }), { rootMargin: "0px 0px -8% 0px" });
    anims.forEach(el => io.observe(el));
  } else anims.forEach(el => el.classList.add("is-visible"));

  // Contadores.
  raiz.querySelectorAll("[data-contar]").forEach(el => {
    const fin = +el.dataset.contar; if (reducir || !fin) return;
    const t0 = performance.now(), dur = 900;
    const paso = t => { const k = Math.min(1, (t - t0) / dur); el.textContent = Math.round(fin * (1 - Math.pow(1 - k, 3))); if (k < 1) requestAnimationFrame(paso); };
    requestAnimationFrame(paso);
  });

  // Mostrar u ocultar la contraseña.
  raiz.addEventListener("click", e => {
    const b = e.target.closest(".sarc-ver"); if (!b) return;
    const i = b.parentElement.querySelector("input");
    const ver = i.type === "password"; i.type = ver ? "text" : "password";
    b.textContent = ver ? "Ocultar" : "Ver"; b.setAttribute("aria-label", ver ? "Ocultar contraseña" : "Mostrar contraseña");
  });

  // App del administrador: en Android el botón la abre; si no está instalada, el navegador va a la página de descarga.
  if (/Android/i.test(navigator.userAgent)) raiz.querySelectorAll("[data-abrir-app]").forEach(a => {
    const respaldo = a.href + (a.href.includes("?") ? "&" : "?") + "instalar=1";
    a.href = "intent://abrir#Intent;scheme=sarapp;package=co.edu.institutosar.administrador;S.browser_fallback_url=" + encodeURIComponent(respaldo) + ";end";
    a.hidden = false;
  });
  window.addEventListener("load", () => raiz.querySelectorAll("[data-qr]").forEach(d => {
    if (!window.qrcode) return;
    const q = window.qrcode(0, "M"); q.addData(d.dataset.qr); q.make(); d.innerHTML = q.createSvgTag({ cellSize: 5, margin: 0, scalable: true });
  }));

  // Evita doble envío de formularios.
  raiz.addEventListener("submit", e => {
    const b = e.target.querySelector('button[type="submit"]');
    if (b) setTimeout(() => { b.disabled = true; b.classList.add("is-cargando"); }, 0);
  });

  // Evaluación: marca la opción elegida y avisa si quedan preguntas sin responder.
  raiz.querySelectorAll(".sarc-quiz").forEach(f => {
    f.addEventListener("change", e => {
      if (e.target.type !== "radio") return;
      e.target.closest("fieldset").querySelectorAll(".sarc-opcion").forEach(l => l.classList.toggle("is-elegida", l.contains(e.target)));
    });
  });

  // Al volver de enviar una evaluación, lleva al resultado.
  if (location.hash === "#resultado") { const r = raiz.querySelector(".sarc-resultado"); if (r) r.scrollIntoView({ behavior: reducir ? "auto" : "smooth", block: "center" }); }
})();
