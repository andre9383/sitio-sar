// Prueba de admin.js (carga masiva) en Node con un DOM mínimo simulado y un servidor AJAX falso.
// Uso: node prueba_admin.js <excel.xlsx> <carpeta_salida>
const fs = require("fs"), path = require("path");
const A = path.join(__dirname, "..", "sar-diplomas", "assets");
const [, , XLS, OUT] = process.argv; fs.mkdirSync(OUT, { recursive: true });

const els = {}, listeners = { document: {} };
const el = id => els[id] || (els[id] = { id, innerHTML: "", textContent: "", disabled: false, checked: false, src: "", _h: {},
  addEventListener(t, f) { this._h[t] = f; }, removeAttribute(a) { this[a] = ""; }, set innerText(v) { this.textContent = v; } });
["sar-xls", "sar-summary", "sar-tbl", "sar-prev", "sar-gen", "sar-only-pdf", "sar-status", "sar-pdf", "sar-docx", "sar-upd"].forEach(el);
els["sar-pdf"].checked = !process.env.SOLO_GUARDAR; els["sar-docx"].checked = !process.env.SOLO_GUARDAR;
globalThis.confirm = () => true;
const descargas = [];
globalThis.window = globalThis;
globalThis.document = {
  getElementById: id => els[id] || null,
  addEventListener: (t, f) => { listeners.document[t] = f; },
  createElement: () => ({ click() { descargas.push({ name: this.download, blob: this._blob }); }, remove() {}, set href(u) { this._blob = BLOBS.get(u); } }),
  body: { appendChild() {} }
};
const BLOBS = new Map(); let nUrl = 0;
URL.createObjectURL = b => { const u = "blob:" + (++nUrl); BLOBS.set(u, b); return u; };
URL.revokeObjectURL = () => {};
globalThis.alert = m => console.log("ALERT", m);
globalThis.FileReader = class { readAsDataURL(b) { b.arrayBuffer().then(buf => { this.result = "data:" + b.type + ";base64," + Buffer.from(buf).toString("base64"); this.onload(); }); } };
globalThis.XMLHttpRequest = class { open(m, u) { this.u = u; } send() { const p = path.join(A, this.u.split("/").pop().split("?")[0]);
  setTimeout(() => { this.status = 200; const b = fs.readFileSync(p); this.response = b.buffer.slice(b.byteOffset, b.byteOffset + b.length); this.onload(); }); } };
// Servidor falso: misma lógica que sar_dip_ajax_guardar (código único; actualizar opcional).
const DB = new Map();
globalThis.fetch = async (u, o) => {
  const rows = JSON.parse(o.body.get("rows")), upd = o.body.get("actualizar"), res = { nuevos: 0, existentes: 0, actualizados: 0, errores: [] };
  for (const r of rows) { if (DB.has(r.codigo)) { if (upd) { DB.set(r.codigo, r); res.actualizados++; } else res.existentes++; } else { DB.set(r.codigo, r); res.nuevos++; } }
  return new Response(JSON.stringify({ success: true, data: res }), { status: 200 });
};
globalThis.SAR_DIP = { ajax: "/ajax", nonce: "x", lote: "LTEST", settings: { inst: "Ingeniería & Servicios SAR", pref: "SAR", vigencia: 12 },
  fondo: "/fondo-diploma.jpg", plantilla: "/plantilla-diploma.docx" };
globalThis.jspdf = require(path.join(A, "jspdf.umd.min.js"));
globalThis.JSZip = require(path.join(A, "jszip.min.js"));
globalThis.XLSX = require(path.join(A, "xlsx.full.min.js"));
globalThis.SARDiploma = require(path.join(A, "diploma.js"));
require(path.join(A, "admin.js"));

const espera = ms => new Promise(r => setTimeout(r, ms));
const txt = h => h.replace(/<\/t[dh]>/g, " | ").replace(/<\/tr>/g, "\n").replace(/<[^>]+>/g, "");
(async () => {
  const buf = fs.readFileSync(XLS);
  await els["sar-xls"]._h.change({ target: { files: [{ arrayBuffer: async () => buf.buffer.slice(buf.byteOffset, buf.byteOffset + buf.length) }] } });
  await espera(500);
  console.log("RESUMEN:", txt(els["sar-summary"].innerHTML)); const T = txt(els["sar-tbl"].innerHTML).split(String.fromCharCode(10)); console.log(process.env.SOLO_GUARDAR ? T.filter(l => /Error|Revisar/.test(l)).slice(0, 200).join(String.fromCharCode(10)) : T.join(String.fromCharCode(10)));
  console.log("Vista previa:", els["sar-prev"].src ? "sí" : "no", "| botón habilitado:", !els["sar-gen"].disabled);
  for (const vuelta of [1, 2]) {
    await els["sar-gen"]._h.click(); await espera(300);
    while (els["sar-gen"].disabled) await espera(200);
    console.log(`Carga ${vuelta}:`, els["sar-status"].textContent);
  }
  if (process.env.SOLO_GUARDAR) { console.log("Registros en la base simulada:", DB.size, "| orígenes:", JSON.stringify([...DB.values()].reduce((a, r) => (a[r.origen] = (a[r.origen] || 0) + 1, a), {}))); return; }
  const zipB = descargas.filter(d => /\.zip$/.test(d.name)).pop();
  const z = await JSZip.loadAsync(await zipB.blob.arrayBuffer());
  for (const n of Object.keys(z.files)) { if (z.files[n].dir) continue; const p = path.join(OUT, n); fs.mkdirSync(path.dirname(p), { recursive: true }); fs.writeFileSync(p, await z.file(n).async("nodebuffer")); }
  console.log("ZIP:", Object.keys(z.files).join(", "));
  console.log("Registros en la base simulada:", DB.size);
  // Registro: botón de descarga individual.
  const r = [...DB.values()][0];
  await listeners.document.click({ target: { closest: () => ({ dataset: { fmt: "docx", r: JSON.stringify(r) }, set disabled(v) {} }) } });
  await espera(300);
  console.log("Descarga individual:", descargas[descargas.length - 1].name);
})().catch(e => { console.error("FALLO", e); process.exit(1); });
