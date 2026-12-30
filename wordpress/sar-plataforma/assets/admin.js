/* SAR Plataforma: panel del administrador (orden de lecciones, tipo de lección y constructor de evaluaciones). */
(function ($) {
  "use strict";
  const esc = s => String(s == null ? "" : s).replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));

  /* Orden de lecciones dentro del curso (arrastrar y soltar). */
  const $tabla = $(".sarp-lecciones tbody");
  if ($tabla.length && $tabla.find("tr[data-id]").length > 1) {
    $tabla.sortable({
      handle: ".sarp-drag", axis: "y",
      update() {
        const ids = $tabla.find("tr[data-id]").map((i, tr) => $(tr).data("id")).get();
        $(".sarp-orden-msg").text("Guardando orden…");
        $.post(ajaxurl, { action: "sarp_orden", nonce: $(".sarp-lecciones").data("nonce"), ids })
          .done(() => $(".sarp-orden-msg").text("Orden guardado."))
          .fail(() => $(".sarp-orden-msg").text("No se pudo guardar el orden."));
      }
    });
  }

  /* Mostrar solo los campos del tipo de lección elegido. */
  const $tipo = $("#sarp_l_tipo");
  const mostrar = () => { $(".sarp-tipo").hide(); $(".sarp-tipo-" + $tipo.val()).show(); };
  if ($tipo.length) { $tipo.on("change", mostrar); mostrar(); }

  /* Constructor de preguntas. Se guarda como JSON en un campo oculto; el servidor valida cada pregunta. */
  const $caja = $("#sarp-preguntas"), $json = $("#sarp-preguntas-json");
  if (!$caja.length) return;
  let preguntas = [];
  try { preguntas = JSON.parse($json.val() || "[]") || []; } catch (e) { preguntas = []; }

  function pintar() {
    $caja.html(preguntas.map((q, i) => `
      <div class="sarp-q" data-i="${i}">
        <div class="sarp-q__cab"><b>Pregunta ${i + 1}</b>
          <span><button type="button" class="button-link sarp-q-up" ${i ? "" : "disabled"} aria-label="Subir">↑</button>
          <button type="button" class="button-link sarp-q-down" ${i < preguntas.length - 1 ? "" : "disabled"} aria-label="Bajar">↓</button>
          <button type="button" class="button-link sarp-peligro sarp-q-del">Eliminar</button></span></div>
        <textarea class="widefat sarp-q-txt" rows="2" placeholder="Escriba la pregunta">${esc(q.pregunta)}</textarea>
        <p class="description">Opciones de respuesta. Marque la correcta.</p>
        ${(q.opciones || []).map((o, j) => `
          <div class="sarp-op"><label title="Respuesta correcta"><input type="radio" name="sarp-ok-${i}" class="sarp-op-ok" value="${j}" ${+q.correcta === j ? "checked" : ""}></label>
          <input type="text" class="widefat sarp-op-txt" value="${esc(o)}" placeholder="Opción ${j + 1}">
          <button type="button" class="button-link sarp-op-del" aria-label="Quitar opción">✕</button></div>`).join("")}
        <p><button type="button" class="button button-small sarp-op-add">+ Opción</button></p>
        <input type="text" class="widefat sarp-q-exp" value="${esc(q.explicacion)}" placeholder="Explicación (se muestra al estudiante si responde mal)">
      </div>`).join("") || '<p class="description">Aún no hay preguntas.</p>');
    guardar();
  }
  function guardar() { $json.val(JSON.stringify(preguntas)); }
  const idx = el => +$(el).closest(".sarp-q").data("i");

  $("#sarp-add-q").on("click", () => { preguntas.push({ pregunta: "", opciones: ["", "", "", ""], correcta: 0, explicacion: "" }); pintar(); $caja.find(".sarp-q-txt").last().trigger("focus"); });
  $caja.on("input", ".sarp-q-txt", function () { preguntas[idx(this)].pregunta = this.value; guardar(); })
    .on("input", ".sarp-q-exp", function () { preguntas[idx(this)].explicacion = this.value; guardar(); })
    .on("input", ".sarp-op-txt", function () { const i = idx(this), j = $(this).closest(".sarp-q").find(".sarp-op-txt").index(this); preguntas[i].opciones[j] = this.value; guardar(); })
    .on("change", ".sarp-op-ok", function () { preguntas[idx(this)].correcta = +this.value; guardar(); })
    .on("click", ".sarp-op-add", function () { const q = preguntas[idx(this)]; if (q.opciones.length < 8) { q.opciones.push(""); pintar(); } })
    .on("click", ".sarp-op-del", function () {
      const i = idx(this), j = $(this).closest(".sarp-q").find(".sarp-op-del").index(this), q = preguntas[i];
      if (q.opciones.length <= 2) return;
      q.opciones.splice(j, 1); if (q.correcta >= q.opciones.length || q.correcta === j) q.correcta = 0; else if (q.correcta > j) q.correcta--; pintar();
    })
    .on("click", ".sarp-q-del", function () { if (confirm("¿Eliminar esta pregunta?")) { preguntas.splice(idx(this), 1); pintar(); } })
    .on("click", ".sarp-q-up, .sarp-q-down", function () {
      const i = idx(this), j = $(this).hasClass("sarp-q-up") ? i - 1 : i + 1;
      [preguntas[i], preguntas[j]] = [preguntas[j], preguntas[i]]; pintar();
    });
  // Aviso antes de guardar si hay preguntas incompletas (el servidor las descartaría).
  $("#post").on("submit", function (e) {
    if ($tipo.val() !== "evaluacion") return;
    const malas = preguntas.filter(q => !q.pregunta.trim() || q.opciones.filter(o => o.trim()).length < 2 || !(q.opciones[q.correcta] || "").trim());
    if (malas.length && !confirm(malas.length + " pregunta(s) están incompletas (sin texto, con menos de 2 opciones o con la respuesta correcta vacía) y no se guardarán. ¿Continuar?")) e.preventDefault();
  });
  pintar();
})(jQuery);

/* Resoluciones: buscador de cursos y vista previa del radicado impreso. */
(function () {
  document.querySelectorAll("input[data-filtrar]").forEach(function (q) {
    q.addEventListener("input", function () {
      var t = q.value.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
      document.querySelectorAll(q.dataset.filtrar).forEach(function (l) {
        l.style.display = !t || l.textContent.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").indexOf(t) >= 0 ? "" : "none";
      });
    });
  });
  var rad = document.getElementById("r-radicado"), imp = document.getElementById("r-impreso");
  if (rad && imp) rad.addEventListener("input", function () {
    var g = rad.value.trim().split(/\s+/).filter(Boolean), u = g.length > 1 ? g.pop() : "";
    imp.textContent = g.length ? "-" + g.join("").replace(/^-+/, "") + (u ? "-" + u : "") : "—";
  });
})();

/* Podcast: subir o elegir el audio en la biblioteca, escucharlo y llenar la duración. */
(function ($) {
  const boton = document.querySelector("[data-sarp-audio]"), campo = document.getElementById("sarp_medio");
  if (!boton || !campo) return;
  const prueba = document.querySelector("[data-sarp-prueba]"), dur = document.getElementById("sarp_duracion");
  let marco = null;
  const oir = () => {
    prueba.replaceChildren();
    if (!/\.(mp3|m4a|aac|ogg|oga|opus|wav|mpeg|mpga)(\?.*)?$/i.test(campo.value)) return;
    const a = document.createElement("audio");
    a.controls = true; a.preload = "metadata"; a.src = campo.value; a.style.width = "100%";
    a.addEventListener("loadedmetadata", () => { if (isFinite(a.duration) && a.duration) dur.value = Math.max(1, Math.round(a.duration / 60)) + " min"; });
    prueba.append(a);
  };
  campo.addEventListener("change", oir);
  boton.addEventListener("click", () => {
    if (!window.wp || !wp.media) return;
    if (!marco) {
      marco = wp.media({ title: "Audio del episodio", library: { type: "audio" }, button: { text: "Usar este audio" }, multiple: false });
      marco.on("select", () => { campo.value = marco.state().get("selection").first().toJSON().url; oir(); });
    }
    marco.open();
  });
})(jQuery);
