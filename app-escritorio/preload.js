// Puente mínimo y seguro entre la interfaz y la app de escritorio.
"use strict";
const { contextBridge, ipcRenderer } = require("electron");

contextBridge.exposeInMainWorld("sarEscritorio", {
  plataforma: "Windows",
  /** Hace la petición a la plataforma desde la app (sin CORS) y devuelve algo parecido a una Response. */
  async fetch(url, opciones) {
    const r = await ipcRenderer.invoke("sar:pedir", String(url), {
      method: opciones && opciones.method,
      headers: opciones && opciones.headers,
      body: opciones && opciones.body
    });
    return { ok: r.ok, status: r.status, text: async () => r.texto };
  }
});

window.addEventListener("DOMContentLoaded", () => {
  document.documentElement.classList.add("escritorio");
  const hoja = document.createElement("link");
  hoja.rel = "stylesheet";
  hoja.href = "css/escritorio.css";
  document.head.appendChild(hoja);
});
