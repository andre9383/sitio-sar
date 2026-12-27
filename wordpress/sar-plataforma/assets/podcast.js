/* SAR Plataforma: reproductor del podcast. Un solo episodio suena a la vez; los de YouTube y Spotify cargan al pulsar. */
(function () {
  "use strict";
  const PLAY = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.5v15l13-7.5z"/></svg>';
  const PAUSA = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4h4.5v16H6zM13.5 4H18v16h-4.5z"/></svg>';
  const min = (s) => (isFinite(s) ? Math.floor(s / 60) + ":" + String(Math.floor(s % 60)).padStart(2, "0") : "0:00");
  let sonando = null;

  document.querySelectorAll("[data-pod-audio]").forEach((caja) => {
    const audio = caja.querySelector("audio");
    const titulo = caja.dataset.titulo;
    if (!audio) return;
    audio.controls = false;
    const rep = document.createElement("div");
    rep.className = "sarp-rep";
    rep.innerHTML = `<button type="button" class="sarp-rep__play">${PLAY}</button><input type="range" min="0" max="1000" value="0"><span class="sarp-rep__t">0:00</span><button type="button" class="sarp-rep__vel">1x</button>`;
    const [boton, barra, tiempo, vel] = rep.children;
    boton.setAttribute("aria-label", "Reproducir: " + titulo);
    barra.setAttribute("aria-label", "Avance de: " + titulo);
    vel.setAttribute("aria-label", "Velocidad: 1x");
    caja.append(rep);

    const pintar = () => {
      const d = audio.duration || 0;
      const v = d ? audio.currentTime / d : 0;
      barra.value = Math.round(v * 1000);
      barra.style.setProperty("--v", v * 100 + "%");
      barra.setAttribute("aria-valuetext", min(audio.currentTime) + (d ? " de " + min(d) : ""));
      tiempo.textContent = min(audio.currentTime) + (d && isFinite(d) ? " / " + min(d) : "");
    };
    const estado = () => {
      boton.innerHTML = audio.paused ? PLAY : PAUSA;
      boton.setAttribute("aria-label", (audio.paused ? "Reproducir: " : "Pausar: ") + titulo);
    };
    const fallo = () => {
      if (rep.querySelector(".sarp-rep__error")) return;
      const p = document.createElement("span");
      p.className = "sarp-rep__error";
      p.textContent = "No se pudo cargar el audio. Revise su conexión e intente de nuevo.";
      rep.append(p);
    };
    boton.addEventListener("click", () => {
      rep.querySelector(".sarp-rep__error")?.remove();
      if (audio.paused) audio.play().catch(fallo);
      else audio.pause();
    });
    audio.addEventListener("play", () => {
      if (sonando && sonando !== audio) sonando.pause();
      sonando = audio;
      estado();
    });
    audio.addEventListener("pause", estado);
    audio.addEventListener("error", fallo);
    ["timeupdate", "loadedmetadata", "durationchange", "ended"].forEach((e) => audio.addEventListener(e, pintar));
    barra.addEventListener("input", () => {
      if (audio.duration) audio.currentTime = (barra.value / 1000) * audio.duration;
      pintar();
    });
    const vels = [1, 1.25, 1.5, 2];
    vel.addEventListener("click", () => {
      const v = vels[(vels.indexOf(audio.playbackRate) + 1) % vels.length];
      audio.playbackRate = v;
      vel.textContent = v + "x";
      vel.setAttribute("aria-label", "Velocidad: " + v + "x");
    });
  });

  document.querySelectorAll("[data-pod-ext]").forEach((caja) => {
    caja.querySelector("a")?.addEventListener("click", (e) => {
      if (e.ctrlKey || e.metaKey || e.shiftKey) return;
      e.preventDefault();
      if (sonando) sonando.pause();
      const f = document.createElement("iframe");
      f.src = caja.dataset.podExt;
      f.title = caja.dataset.titulo;
      f.allow = "autoplay; encrypted-media; picture-in-picture; fullscreen; clipboard-write";
      f.referrerPolicy = "strict-origin-when-cross-origin";
      f.allowFullscreen = true;
      caja.replaceChildren(f);
      f.focus();
    });
  });
})();
