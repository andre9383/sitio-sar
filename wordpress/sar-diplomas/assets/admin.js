/* SAR Diplomas 2.0: carga masiva desde Excel, validación, guardado y diploma oficial (PDF y Word). */
(function () {
  "use strict";
  const S = SAR_DIP.settings, D = window.SARDiploma;
  const $ = id => document.getElementById(id);
  const norm = s => String(s == null ? "" : s).normalize("NFC").replace(/\s+/g, " ").trim();
  const key = h => norm(h).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[^a-z0-9]+/g, "_").replace(/^_|_$/g, "");
  const esc = s => String(s == null ? "" : s).replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
  const pad = n => String(n).padStart(2, "0");
  const ymd = d => d ? `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}` : "";
  const status = t => { const e = $("sar-status"); if (e) e.textContent = t; };

  /* Recursos del diploma: fondo (JPEG) y plantilla .docx, se descargan una sola vez. */
  let fondo = null, plantilla = null;
  const bajar = url => new Promise((ok, mal) => {
    const x = new XMLHttpRequest(); x.open("GET", url); x.responseType = "arraybuffer";
    x.onload = () => x.status === 200 ? ok(x.response) : mal(new Error("No se pudo descargar " + url + " (" + x.status + ")"));
    x.onerror = () => mal(new Error("No se pudo descargar " + url)); x.send();
  });
  const cargarFondo = () => fondo || (fondo = bajar(SAR_DIP.fondo).then(buf => new Promise(ok => {
    const fr = new FileReader(); fr.onload = () => ok(fr.result); fr.readAsDataURL(new Blob([buf], { type: "image/jpeg" }));
  })));
  const cargarPlantilla = () => plantilla || (plantilla = bajar(SAR_DIP.plantilla));
  const fname = (r, ext) => (r.numero_documento + "_" + r.nombre_completo + "_" + (r.codigo_curso || r.curso)).normalize("NFD")
    .replace(/[̀-ͯ]/g, "").replace(/[^A-Za-z0-9_]+/g, "_").slice(0, 90) + "." + ext;
  function guardarArchivo(blob, name) {
    const a = document.createElement("a"); a.href = URL.createObjectURL(blob); a.download = name;
    document.body.appendChild(a); a.click(); setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 4000);
  }
  async function archivoPdf(r) { return D.pdf(r, await cargarFondo()).output("arraybuffer"); }
  async function archivoDocx(r) { return D.docx(await cargarPlantilla(), r, window.JSZip); }

  /* ---------- Página Registro: descargar el diploma de una fila ---------- */
  document.addEventListener("click", async e => {
    const b = e.target.closest(".sar-dl"); if (!b) return;
    const r = JSON.parse(b.dataset.r); b.disabled = true;
    try {
      const pdf = b.dataset.fmt === "pdf";
      const buf = pdf ? await archivoPdf(r) : await archivoDocx(r);
      guardarArchivo(new Blob([buf], { type: pdf ? "application/pdf" : "application/vnd.openxmlformats-officedocument.wordprocessingml.document" }), fname(r, pdf ? "pdf" : "docx"));
    } catch (err) { alert("No se pudo generar el diploma: " + err.message); }
    b.disabled = false;
  });
  /* ---------- Página Generar diploma: buscar por código o documento ---------- */
  const fGen = $("sar-gen-form");
  if (fGen) fGen.addEventListener("submit", async e => {
    e.preventDefault();
    const msg = $("sar-gen-msg"), res = $("sar-gen-res"); msg.textContent = "Buscando…"; res.innerHTML = "";
    const fd = new FormData();
    fd.append("action", "sar_dip_buscar"); fd.append("nonce", SAR_DIP.nonce); fd.append("q", $("sar-gen-codigo").value.trim());
    try {
      const r = await fetch(SAR_DIP.ajax, { method: "POST", body: fd, credentials: "same-origin" });
      const j = await r.json();
      if (!j.success) throw new Error((j.data && j.data.msg) || "Error " + r.status);
      if (!j.data.length) { msg.textContent = "No existe un certificado con ese código o documento."; return; }
      msg.textContent = j.data.length === 1 ? "Certificado encontrado." : j.data.length + " certificados encontrados.";
      res.innerHTML = '<table class="widefat striped"><thead><tr><th>Código</th><th>Estudiante</th><th>Curso</th><th>Activación</th><th>Vence</th><th>Diploma</th></tr></thead><tbody>' +
        j.data.map(d => { const a = esc(JSON.stringify(d)); return `<tr><td><code>${esc(d.codigo)}</code></td><td>${esc(d.nombre_completo)}<br><small>${esc(d.tipo_documento + " " + d.numero_documento)}</small></td><td>${esc(d.curso)}${d.codigo_curso ? " " + esc(d.codigo_curso) : ""}${d.intensidad_horas ? " - " + esc(d.intensidad_horas) + " h" : ""}</td><td>${esc(d.fecha_expedicion)}</td><td>${esc(d.fecha_vencimiento || "")}</td><td><button type="button" class="button button-primary sar-dl" data-fmt="pdf" data-r="${a}">PDF</button> <button type="button" class="button sar-dl" data-fmt="docx" data-r="${a}">Word</button></td></tr>`; }).join("") + "</tbody></table>";
    } catch (err) { msg.textContent = "No se pudo buscar: " + err.message; }
  });

  if (!$("sar-xls")) return; // El resto es solo para la página de carga masiva.

  /* ---------- Lectura del Excel ---------- */
  const REQ = ["nombre_completo", "numero_documento", "curso", "fecha_expedicion"];
  const COLS = ["codigo", "nombre_completo", "tipo_documento", "numero_documento", "programa", "curso", "codigo_curso", "intensidad_horas",
    "fecha_expedicion", "fecha_vencimiento", "ciudad", "empresa", "nit_empresa", "arl", "sector", "correo", "origen"];
  // Nombres alternos de columnas (por ejemplo, los del archivo exportado de la plataforma anterior).
  const ALIAS = {
    nombre: "nombre_completo", nombres_y_apellidos: "nombre_completo", estudiante: "nombre_completo", nombre_estudiante: "nombre_completo",
    documento: "numero_documento", cedula: "numero_documento", identificacion: "numero_documento", numero_identificacion: "numero_documento", no_documento: "numero_documento",
    tipo_doc: "tipo_documento", tipo_identificacion: "tipo_documento",
    programa_de_formacion: "programa", nombre_curso: "curso", curso_aprobado: "curso",
    codigo_del_curso: "codigo_curso", consecutivo: "codigo_curso", horas: "intensidad_horas", intensidad: "intensidad_horas",
    fecha_activacion: "fecha_expedicion", fecha: "fecha_expedicion", fecha_certificacion: "fecha_expedicion", fecha_inicio: "fecha_expedicion",
    vence: "fecha_vencimiento", fecha_vence: "fecha_vencimiento", vencimiento: "fecha_vencimiento",
    nit: "nit_empresa", nit_de_la_empresa: "nit_empresa", razon_social: "empresa", email: "correo", codigo_verificacion: "codigo", certificado: "codigo"
  };
  let rows = [], missingCols = [];

  function mk(y, mo, d) { const x = new Date(y, mo - 1, d); return (x.getFullYear() === y && x.getMonth() === mo - 1 && x.getDate() === d && y > 1990 && y < 2100) ? x : null; }
  function parseDate(v) {
    if (v instanceof Date && !isNaN(v)) return new Date(v.getFullYear(), v.getMonth(), v.getDate());
    if (typeof v === "number") { const d = XLSX.SSF.parse_date_code(v); return d ? new Date(d.y, d.m - 1, d.d) : null; }
    const s = norm(v); let m = s.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/);
    if (m) return mk(+m[3], +m[2], +m[1]);
    m = s.match(/^(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})/); if (m) return mk(+m[1], +m[2], +m[3]);
    return null;
  }
  const masMeses = (d, n) => { const x = new Date(d.getFullYear(), d.getMonth() + n, d.getDate()); if (x.getDate() !== d.getDate()) x.setDate(0); return x; };
  function code(r) {
    let h = 0; const s = r.numero_documento + "|" + r.curso.toLowerCase() + "|" + r.codigo_curso + "|" + ymd(r.fecha);
    for (const c of s) h = (Math.imul(h, 31) + c.charCodeAt(0)) >>> 0;
    return `${S.pref || "SAR"}-${r.fecha.getFullYear()}-${h.toString(36).toUpperCase().padStart(7, "0")}`;
  }
  const firstGood = () => rows.find(r => !r.err.length);

  $("sar-xls").addEventListener("change", async e => {
    const f = e.target.files[0]; if (!f) return;
    try {
      const wb = XLSX.read(await f.arrayBuffer(), { type: "array", cellDates: true, codepage: 65001 });
      const raw = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { defval: "", raw: true });
      const header = raw.length ? Object.keys(raw[0]).map(h => ALIAS[key(h)] || key(h)) : [];
      missingCols = REQ.filter(c => !header.includes(c));
      rows = raw.map((o, i) => { const r = { _fila: i + 2 }; for (const k in o) { const kk = ALIAS[key(k)] || key(k); if (r[kk] === undefined || r[kk] === "") r[kk] = o[k]; } return r; })
        .filter(r => COLS.some(c => norm(r[c]) !== ""));
      validate();
    } catch (err) { $("sar-summary").innerHTML = '<span class="bad">No se pudo leer el archivo: ' + esc(err.message) + "</span>"; }
  });

  function validate() {
    const seen = new Map(); let nOk = 0, nBad = 0, nWarn = 0;
    const vig = parseInt(S.vigencia, 10) || 0;
    rows.forEach(r => {
      r.err = []; r.warn = [];
      for (const c of ["nombre_completo", "programa", "curso", "codigo_curso", "ciudad", "empresa", "nit_empresa", "arl", "sector", "correo", "intensidad_horas"]) r[c] = norm(r[c]);
      r.tipo_documento = norm(r.tipo_documento).toUpperCase().replace(/[^A-Z]/g, "") || "CC";
      r.numero_documento = String(r.numero_documento == null ? "" : r.numero_documento).replace(/[.\s,]/g, "").trim();
      r.codigo = norm(r.codigo).toUpperCase().replace(/[^A-Z0-9\-]/g, "");
      if (!r.nombre_completo) r.err.push("Falta el nombre");
      if (!r.curso) r.err.push("Falta el curso");
      if (!r.numero_documento) r.err.push("Falta el documento");
      else if (!/^[0-9A-Za-z]{4,15}$/.test(r.numero_documento)) r.err.push("Documento con caracteres inválidos");
      if (!D.TIPOS[r.tipo_documento]) r.warn.push("Tipo de documento desconocido: " + r.tipo_documento);
      r.fecha = parseDate(r.fecha_expedicion); if (!r.fecha) r.err.push("Fecha de expedición inválida");
      r.vence = norm(r.fecha_vencimiento) || r.fecha_vencimiento instanceof Date || typeof r.fecha_vencimiento === "number" ? parseDate(r.fecha_vencimiento) : null;
      if (norm(r.fecha_vencimiento) && !r.vence) r.err.push("Fecha de vencimiento inválida");
      if (!r.vence && r.fecha && vig && !norm(r.fecha_vencimiento)) { r.vence = masMeses(r.fecha, vig); r.warn.push(`Vence calculado (+${vig} meses)`); }
      if (r.vence && r.fecha && r.vence < r.fecha) r.err.push("La fecha de vencimiento es anterior a la de expedición");
      if (/Ã|Â|�/.test(r.nombre_completo + r.curso + r.empresa)) r.err.push("Tildes dañadas (guarde el archivo como .xlsx o CSV UTF-8)");
      if (r.intensidad_horas && !/^\d{1,4}$/.test(r.intensidad_horas)) r.warn.push("Horas no numéricas");
      if (!r.programa) r.warn.push("Sin programa");
      if (!r.err.length) r.codigo = r.codigo || code(r);
      const k = r.codigo || (r.numero_documento + "|" + r.curso.toLowerCase() + "|" + ymd(r.fecha));
      if (seen.has(k)) r.err.push("Duplicado con fila " + seen.get(k)); else seen.set(k, r._fila);
      r.err.length ? nBad++ : (r.warn.length ? nWarn++ : nOk++);
    });
    let html = "<thead><tr><th>Fila</th><th>Estado</th><th>Nombre</th><th>Documento</th><th>Curso</th><th>Horas</th><th>Expedición</th><th>Vence</th><th>Empresa</th><th>Observaciones</th></tr></thead><tbody>";
    for (const r of rows) {
      const st = r.err.length ? '<span class="bad">Error</span>' : r.warn.length ? '<span class="warn">Revisar</span>' : '<span class="ok">Listo</span>';
      html += `<tr><td>${r._fila}</td><td>${st}</td><td>${esc(r.nombre_completo)}</td><td>${esc(r.tipo_documento + " " + r.numero_documento)}</td><td>${esc(r.curso)}${r.codigo_curso ? " " + esc(r.codigo_curso) : ""}</td><td>${esc(r.intensidad_horas)}</td><td>${r.fecha ? r.fecha.toLocaleDateString("es-CO") : "—"}</td><td>${r.vence ? r.vence.toLocaleDateString("es-CO") : "—"}</td><td>${esc(r.empresa)}</td><td>${esc([...r.err, ...r.warn].join("; "))}</td></tr>`;
    }
    $("sar-tbl").innerHTML = html + "</tbody>";
    $("sar-summary").innerHTML = missingCols.length ? `<span class="bad">Faltan columnas obligatorias: ${missingCols.join(", ")}. Use la plantilla.</span>` :
      `${rows.length} filas: <span class="ok">${nOk} listas</span>, <span class="warn">${nWarn} para revisar</span>, <span class="bad">${nBad} con error</span>. Solo se procesan las que no tienen error.`;
    const ok = rows.some(r => !r.err.length) && !missingCols.length;
    $("sar-gen").disabled = $("sar-only-pdf").disabled = !ok;
    vistaPrevia(ok ? firstGood() : null);
  }

  const registro = r => ({
    codigo: r.codigo, tipo_documento: r.tipo_documento, numero_documento: r.numero_documento, nombre_completo: r.nombre_completo,
    programa: r.programa, curso: r.curso, codigo_curso: r.codigo_curso, intensidad_horas: r.intensidad_horas,
    fecha_expedicion: ymd(r.fecha), fecha_vencimiento: ymd(r.vence), ciudad: r.ciudad, empresa: r.empresa,
    nit_empresa: r.nit_empresa, arl: r.arl, sector: r.sector, correo: r.correo, origen: norm(r.origen) === "migracion" ? "migracion" : "excel"
  });

  let prevUrl = null;
  async function vistaPrevia(r) {
    const f = $("sar-prev"); if (!f) return;
    if (prevUrl) URL.revokeObjectURL(prevUrl);
    if (!r) { f.removeAttribute("src"); return; }
    prevUrl = URL.createObjectURL(new Blob([await archivoPdf(registro(r))], { type: "application/pdf" }));
    f.src = prevUrl + "#toolbar=0&view=Fit";
  }

  async function guardar(good) {
    const t = { nuevos: 0, existentes: 0, actualizados: 0, errores: [] };
    for (let i = 0; i < good.length; i += 100) {
      status(`Guardando ${Math.min(i + 100, good.length)} de ${good.length}…`);
      const fd = new FormData();
      fd.append("action", "sar_dip_guardar"); fd.append("nonce", SAR_DIP.nonce); fd.append("lote", SAR_DIP.lote);
      if ($("sar-upd").checked) fd.append("actualizar", "1");
      fd.append("rows", JSON.stringify(good.slice(i, i + 100).map(registro)));
      const res = await fetch(SAR_DIP.ajax, { method: "POST", body: fd, credentials: "same-origin" });
      let j = null; try { j = await res.json(); } catch (e) { /* respuesta no JSON */ }
      if (!res.ok || !j || !j.success) throw new Error((j && j.data && j.data.msg) || ("El servidor respondió " + res.status + ". Revise que la sesión siga activa."));
      if (j.data.db_error) throw new Error("Error de base de datos: " + j.data.db_error);
      t.nuevos += j.data.nuevos; t.existentes += j.data.existentes; t.actualizados += j.data.actualizados; t.errores = t.errores.concat(j.data.errores);
    }
    return t;
  }
  function csvText(g) {
    const cols = ["codigo", "tipo_documento", "numero_documento", "nombre_completo", "programa", "curso", "codigo_curso", "intensidad_horas", "fecha_expedicion", "fecha_vencimiento", "empresa"];
    return "﻿" + cols.join(";") + "\n" + g.map(r => { const x = registro(r); return cols.map(c => `"${String(x[c] == null ? "" : x[c]).replace(/"/g, '""')}"`).join(";"); }).join("\n");
  }

  async function generar(conGuardar) {
    const good = rows.filter(r => !r.err.length), quiere = { pdf: $("sar-pdf").checked, docx: $("sar-docx").checked };
    const soloGuardar = !quiere.pdf && !quiere.docx;
    if (soloGuardar && !conGuardar) { status("Marque PDF, Word o ambos."); return; }
    if (!soloGuardar && good.length > 300 && !confirm(`Va a generar ${good.length} diplomas en este navegador; puede tardar varios minutos y el .zip será grande. Para cargas históricas puede desmarcar PDF y Word y solo guardar. ¿Continuar?`)) return;
    $("sar-gen").disabled = $("sar-only-pdf").disabled = true;
    try {
      let msg = "";
      if (conGuardar) {
        const g = await guardar(good);
        msg = `Guardados: ${g.nuevos} nuevos, ${g.existentes} ya existían${g.actualizados ? `, ${g.actualizados} actualizados` : ""}${g.errores.length ? `, ${g.errores.length} rechazados (${g.errores.slice(0, 5).join(", ")})` : ""}. `;
      }
      if (soloGuardar) { status(msg + "No se generaron diplomas (PDF y Word desmarcados); se pueden descargar luego desde Registro."); return; }
      const zip = new JSZip();
      for (let i = 0; i < good.length; i++) {
        const r = registro(good[i]);
        if (quiere.pdf) zip.file("PDF/" + fname(r, "pdf"), await archivoPdf(r));
        if (quiere.docx) zip.file("WORD/" + fname(r, "docx"), await archivoDocx(r));
        if (i % 10 === 0) { status(`Generando diploma ${i + 1} de ${good.length}…`); await new Promise(ok => setTimeout(ok)); }
      }
      zip.file("registro_codigos.csv", csvText(good));
      status("Comprimiendo…");
      guardarArchivo(await zip.generateAsync({ type: "blob" }), `diplomas_${ymd(new Date())}.zip`);
      status(msg + `${good.length} diplomas generados.`);
    } catch (e) { status("No se completó: " + e.message); }
    finally { $("sar-gen").disabled = $("sar-only-pdf").disabled = false; }
  }
  $("sar-gen").addEventListener("click", () => generar(true));
  $("sar-only-pdf").addEventListener("click", () => generar(false));
})();
