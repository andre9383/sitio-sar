// SAR Administrador para escritorio (Windows). Muestra la misma interfaz de la app Android dentro de una
// ventana de escritorio y se conecta a la plataforma WordPress por la API sar/v1 del plugin SAR Plataforma.
"use strict";
const { app, BrowserWindow, Menu, ipcMain, net, protocol, shell, dialog } = require("electron");
const path = require("node:path");
const { pathToFileURL } = require("node:url");

const WWW = path.join(__dirname, "www");
const ESQUEMA = "sar";
const INICIO = `${ESQUEMA}://app/index.html`;

// La interfaz se sirve desde sar://app/ (origen propio y seguro): así guarda la dirección y la sesión
// como en el teléfono y no depende de archivos sueltos.
protocol.registerSchemesAsPrivileged([{ scheme: ESQUEMA, privileges: { standard: true, secure: true, supportFetchAPI: true } }]);

if (!app.requestSingleInstanceLock()) app.quit();

let ventana = null;

function crearVentana() {
  ventana = new BrowserWindow({
    width: 1280,
    height: 840,
    minWidth: 900,
    minHeight: 600,
    title: "SAR Administrador",
    backgroundColor: "#ffffff",
    icon: path.join(__dirname, "build", "icon.png"),
    show: false,
    webPreferences: {
      preload: path.join(__dirname, "preload.js"),
      contextIsolation: true,
      nodeIntegration: false,
      sandbox: true,
      spellcheck: true
    }
  });
  ventana.once("ready-to-show", () => ventana.show());
  ventana.loadURL(INICIO);

  // Enlaces externos (verificación pública, ministerios, plataforma) se abren en el navegador.
  ventana.webContents.setWindowOpenHandler(({ url }) => {
    if (/^https?:\/\//i.test(url)) shell.openExternal(url);
    return { action: "deny" };
  });
  ventana.webContents.on("will-navigate", (ev, url) => {
    if (!url.startsWith(`${ESQUEMA}://app/`)) { ev.preventDefault(); if (/^https?:\/\//i.test(url)) shell.openExternal(url); }
  });

  // PDF y archivos: Windows pregunta dónde guardarlos (por defecto en Descargas).
  ventana.webContents.session.on("will-download", (_ev, item) => {
    item.setSaveDialogOptions({ title: "Guardar el certificado", defaultPath: path.join(app.getPath("downloads"), item.getFilename()) });
  });
}

function menu() {
  const plantilla = [
    { label: "Archivo", submenu: [
      { label: "Inicio", accelerator: "CmdOrCtrl+H", click: () => ventana && ventana.webContents.executeJavaScript("location.hash='#inicio'") },
      { label: "Nuevo certificado", accelerator: "CmdOrCtrl+N", click: () => ventana && ventana.webContents.executeJavaScript("location.hash='#cert/nuevo'") },
      { type: "separator" },
      { label: "Salir", role: "quit" }
    ] },
    { label: "Editar", submenu: [
      { label: "Deshacer", role: "undo" }, { label: "Rehacer", role: "redo" }, { type: "separator" },
      { label: "Cortar", role: "cut" }, { label: "Copiar", role: "copy" }, { label: "Pegar", role: "paste" }, { label: "Seleccionar todo", role: "selectAll" }
    ] },
    { label: "Ver", submenu: [
      { label: "Actualizar", accelerator: "F5", click: () => ventana && ventana.webContents.reload() },
      { type: "separator" },
      { label: "Aumentar letra", role: "zoomIn" }, { label: "Reducir letra", role: "zoomOut" }, { label: "Tamaño normal", role: "resetZoom" },
      { type: "separator" },
      { label: "Pantalla completa", role: "togglefullscreen" }
    ] },
    { label: "Ayuda", submenu: [
      { label: "Acerca de SAR Administrador", click: () => dialog.showMessageBox(ventana, {
        type: "info", title: "SAR Administrador", message: `SAR Administrador ${app.getVersion()}`,
        detail: "App de escritorio del administrador del Instituto SAR.\nSe conecta a la plataforma WordPress con el plugin SAR Plataforma 3.2 o superior.\nIngeniería & Servicios SAR."
      }) }
    ] }
  ];
  Menu.setApplicationMenu(Menu.buildFromTemplate(plantilla));
}

// Las llamadas a la plataforma salen desde el proceso principal (como en la app Android), así no dependen
// de que el hosting permita CORS. Solo se aceptan direcciones https (o localhost para pruebas).
ipcMain.handle("sar:pedir", async (ev, url, opciones) => {
  if (!ev.senderFrame || !ev.senderFrame.url.startsWith(`${ESQUEMA}://app/`)) throw new Error("Origen no permitido");
  const u = new URL(String(url));
  const local = /^(localhost|127\.0\.0\.1)$/.test(u.hostname);
  if (u.protocol !== "https:" && !(u.protocol === "http:" && local)) throw new Error("Solo se permiten direcciones https://");
  const o = opciones || {};
  const metodo = ["GET", "POST", "PUT", "DELETE"].includes(String(o.method || "GET").toUpperCase()) ? String(o.method || "GET").toUpperCase() : "GET";
  const r = await net.fetch(u.toString(), {
    method: metodo,
    headers: o.headers || {},
    body: metodo === "GET" ? undefined : (typeof o.body === "string" ? o.body : undefined),
    redirect: "follow"
  });
  return { ok: r.ok, status: r.status, texto: await r.text() };
});

app.on("second-instance", () => { if (ventana) { if (ventana.isMinimized()) ventana.restore(); ventana.focus(); } });

app.whenReady().then(() => {
  protocol.handle(ESQUEMA, req => {
    const { pathname } = new URL(req.url);
    const archivo = path.normalize(path.join(WWW, decodeURIComponent(pathname)));
    if (!archivo.startsWith(WWW)) return new Response("No permitido", { status: 403 });
    return net.fetch(pathToFileURL(archivo).toString());
  });
  menu();
  crearVentana();
});

app.on("window-all-closed", () => app.quit());
