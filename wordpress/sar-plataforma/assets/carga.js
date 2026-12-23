/* SAR Plataforma: carga masiva de certificados desde Excel (también el archivo de la plataforma anterior).
   La usan el panel de la plataforma y la app del administrador; cada una dibuja los mismos campos (sar-xls, sar-tbl, sar-gen…).
   La app llama a SARCarga.iniciar() al abrir la pantalla y envía las filas con SARP_CARGA.enviar. */
window.SARCarga = { iniciar: function () {
  "use strict";
  const S = SARP_CARGA.ajustes, C = window.SARCert;
  const $ = id => document.getElementById(id);
  if (!$("sar-xls")) return;
  const norm = s => String(s == null ? "" : s).normalize("NFC").replace(/\s+/g, " ").trim();
  const key = h => norm(h).toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/[^a-z0-9]+/g, "_").replace(/^_|_$/g, "");
  const esc = s => String(s == null ? "" : s).replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
  const pad = n => String(n).padStart(2, "0");
  const ymd = d => d ? `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}` : "";
  const status = t => { const e = $("sar-status"); if (e) e.textContent = t; };
  async function archivoPdf(r) { return C.pdf(r, await C.cargarFondo()).output("arraybuffer"); }
  function guardarArchivo(blob, name) {
    const a = document.createElement("a"); a.href = URL.createObjectURL(blob); a.download = name;
    document.body.appendChild(a); a.click(); setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 4000);
  }

  const REQ = ["nombre_completo", "numero_documento", "curso", "fecha_expedicion"];
  const COLS = ["codigo", "nombre_completo", "tipo_documento", "numero_documento", "programa", "curso", "codigo_curso", "intensidad_horas",
    "fecha_expedicion", "fecha_vencimiento", "ciudad", "empresa", "nit_empresa", "arl", "sector", "correo", "origen", "mintrabajo",
    "tipo_formacion", "departamento", "municipio", "resolucion"];
  // Nombres alternos de columnas (por ejemplo, los del archivo exportado de la plataforma anterior).
  const ALIAS = {
    nombre: "nombre_completo", nombres_y_apellidos: "nombre_completo", estudiante: "nombre_completo", nombre_estudiante: "nombre_completo",
    documento: "numero_documento", cedula: "numero_documento", identificacion: "numero_documento", numero_identificacion: "numero_documento", no_documento: "numero_documento",
    tipo_doc: "tipo_documento", tipo_identificacion: "tipo_documento",
    programa_de_formacion: "programa", nombre_curso: "curso", curso_aprobado: "curso",
    codigo_del_curso: "codigo_curso", consecutivo: "codigo_curso", horas: "intensidad_horas", intensidad: "intensidad_horas",
    fecha_activacion: "fecha_expedicion", fecha: "fecha_expedicion", fecha_certificacion: "fecha_expedicion", fecha_inicio: "fecha_expedicion",
    vence: "fecha_vencimiento", fecha_vence: "fecha_vencimiento", vencimiento: "fecha_vencimiento",
    nit: "nit_empresa", nit_de_la_empresa: "nit_empresa", razon_social: "empresa", email: "correo", codigo_verificacion: "codigo", certificado: "codigo", codigo_mintrabajo: "mintrabajo", mintrabajo_codigo: "mintrabajo",
    tipo: "tipo_formacion", tipo_de_formacion: "tipo_formacion", depto: "departamento", departamento_formacion: "departamento", ciudad_municipio: "municipio", municipio_formacion: "municipio"
  };
  const L = window.SARLugar;
  const TIPOS_TXT = { alturas: "alturas", trabajo_en_alturas: "alturas", mineria_subterranea: "mineria_subterranea", subterranea: "mineria_subterranea",
    mineria_cielo_abierto: "mineria_cielo_abierto", cielo_abierto: "mineria_cielo_abierto", otro: "otro" };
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
      for (const c of ["nombre_completo", "programa", "curso", "codigo_curso", "ciudad", "empresa", "nit_empresa", "arl", "sector", "correo", "intensidad_horas", "mintrabajo"]) r[c] = norm(r[c]);
      // Histórico de la plataforma antigua: se conserva como se expidió y lo que viene en blanco se queda en blanco.
      const migr = r.migr = norm(r.origen).toLowerCase() === "migracion";
      r.tipo_documento = norm(r.tipo_documento).toUpperCase().replace(/[^A-Z]/g, "") || (migr ? "" : "CC");
      r.numero_documento = String(r.numero_documento == null ? "" : r.numero_documento).replace(/[.\s,]/g, "").trim();
      r.codigo = norm(r.codigo).toUpperCase().replace(/[^A-Z0-9\-]/g, "");
      if (!r.nombre_completo) r.err.push("Falta el nombre");
      if (!r.curso) r.err.push("Falta el curso");
      if (!r.numero_documento) r.err.push("Falta el documento");
      else if (!/^[0-9A-Za-z]{4,15}$/.test(r.numero_documento)) r.err.push("Documento con caracteres inválidos");
      if (r.tipo_documento && !C.TIPOS[r.tipo_documento]) r.warn.push("Tipo de documento desconocido: " + r.tipo_documento);
      r.fecha = parseDate(r.fecha_expedicion); if (!r.fecha) r.err.push("Fecha de expedición inválida");
      r.vence = norm(r.fecha_vencimiento) || r.fecha_vencimiento instanceof Date || typeof r.fecha_vencimiento === "number" ? parseDate(r.fecha_vencimiento) : null;
      if (norm(r.fecha_vencimiento) && !r.vence) r.err.push("Fecha de vencimiento inválida");
      if (!r.vence && r.fecha && vig && !migr && !norm(r.fecha_vencimiento)) { r.vence = masMeses(r.fecha, vig); r.warn.push(`Vence calculado (+${vig} meses)`); }
      if (r.vence && r.fecha && r.vence < r.fecha) (migr ? r.warn : r.err).push("La fecha de vencimiento es anterior a la de expedición");
      if (/Ã|Â|�/.test(r.nombre_completo + r.curso + r.empresa)) r.err.push("Tildes dañadas (guarde el archivo como .xlsx o CSV UTF-8)");
      if (r.intensidad_horas && !/^\d{1,4}$/.test(r.intensidad_horas)) r.warn.push("Horas no numéricas");
      if (!r.programa && !migr) r.warn.push("Sin programa");
      // Lugar y radicado MinTrabajo
      const depTxt = norm(r.departamento), munTxt = norm(r.municipio);
      r.dep = L.deptoCodigo(depTxt); r.mun = r.dep ? L.municipioCodigo(r.dep, munTxt) : "";
      if (depTxt && !r.dep) r.err.push("Departamento desconocido: " + depTxt);
      if (munTxt && r.dep && !r.mun) r.warn.push("Municipio no encontrado en " + L.nombreDepto(r.dep) + ": " + munTxt);
      r.tipo = TIPOS_TXT[key(r.tipo_formacion)] || L.tipoPorTexto(r.programa + " " + r.curso);
      // Columna opcional «resolucion»: código, nombre o número del radicado. Vacía = automática por curso, área o tipo.
      const resTxt = norm(r.resolucion); r.resElegida = "";
      if (resTxt) {
        const nn = s => String(s || "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().replace(/\s+/g, " ").trim();
        const x = (window.SARP_RES.resoluciones || []).find(z => z.id === resTxt.toLowerCase() || nn(z.nombre) === nn(resTxt) || z.radicado.replace(/\s+/g, "") === resTxt.replace(/\s+/g, ""));
        if (x) r.resElegida = x.id; else r.err.push("No existe la resolución: " + resTxt);
      }
      // En un histórico el radicado solo se busca si el archivo trae la resolución o el departamento; si no, no se supone ninguno.
      const rr = migr && !r.resElegida && !r.dep ? { res: null } : L.resolucionPara(window.SARP_RES, r.tipo, r.dep, { curso: r.curso, resolucion: r.resElegida });
      r.res = rr.res || null;
      if (rr.error) (migr ? r.warn : r.err).push(migr ? "Histórico sin radicado: " + rr.error : rr.error);
      if (!r.err.length) r.codigo = r.codigo || code(r);
      const k = r.codigo || (r.numero_documento + "|" + r.curso.toLowerCase() + "|" + ymd(r.fecha));
      if (seen.has(k)) r.err.push("Duplicado con fila " + seen.get(k)); else seen.set(k, r._fila);
      r.err.length ? nBad++ : (r.warn.length ? nWarn++ : nOk++);
    });
    let html = "<thead><tr><th>Fila</th><th>Estado</th><th>Nombre</th><th>Documento</th><th>Curso</th><th>Horas</th><th>Expedición</th><th>Vence</th><th>Radicado</th><th>Empresa</th><th>Observaciones</th></tr></thead><tbody>";
    for (const r of rows) {
      const st = r.err.length ? '<span class="bad">Error</span>' : r.warn.length ? '<span class="warn">Revisar</span>' : '<span class="ok">Listo</span>';
      html += `<tr><td>${r._fila}</td><td>${st}</td><td>${esc(r.nombre_completo)}</td><td>${esc(r.tipo_documento + " " + r.numero_documento)}</td><td>${esc(r.curso)}${r.codigo_curso ? " " + esc(r.codigo_curso) : ""}</td><td>${esc(r.intensidad_horas)}</td><td>${r.fecha ? r.fecha.toLocaleDateString("es-CO") : "—"}</td><td>${r.vence ? r.vence.toLocaleDateString("es-CO") : "—"}</td><td>${r.res ? esc(r.res.sede) : "—"}</td><td>${esc(r.empresa)}</td><td>${esc([...r.err, ...r.warn].join("; "))}</td></tr>`;
    }
    $("sar-tbl").innerHTML = html + "</tbody>";
    $("sar-summary").innerHTML = missingCols.length ? `<span class="bad">Faltan columnas obligatorias: ${missingCols.join(", ")}. Use la plantilla.</span>` :
      `${rows.length} filas: <span class="ok">${nOk} listas</span>, <span class="warn">${nWarn} para revisar</span>, <span class="bad">${nBad} con error</span>. Solo se procesan las que no tienen error.`;
    const ok = rows.some(r => !r.err.length) && !missingCols.length;
    $("sar-gen").disabled = !ok;
    vistaPrevia(ok ? firstGood() : null);
  }

  const registro = r => ({
    codigo: r.codigo, tipo_documento: r.tipo_documento, numero_documento: r.numero_documento, nombre_completo: r.nombre_completo,
    programa: r.programa, curso: r.curso, codigo_curso: r.codigo_curso, intensidad_horas: r.intensidad_horas,
    fecha_expedicion: ymd(r.fecha), fecha_vencimiento: ymd(r.vence), ciudad: r.ciudad, empresa: r.empresa,
    nit_empresa: r.nit_empresa, arl: r.arl, sector: r.sector, correo: r.correo, origen: r.migr ? "migracion" : "excel",
    mintrabajo: r.res ? r.res.impreso : (r.mintrabajo || (r.migr ? "" : S.mintrabajo)), ciudad: r.res ? r.res.sede : (r.ciudad || (r.migr ? "" : S.ciudad)),
    tipo_formacion: r.tipo, departamento: r.dep, municipio: r.mun, resolucion: r.resElegida || ""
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
    const aprobar = $("sar-aprobar").checked, actualizar = $("sar-upd").checked;
    for (let i = 0; i < good.length; i += 100) {
      status(`Guardando ${Math.min(i + 100, good.length)} de ${good.length}…`);
      const filas = good.slice(i, i + 100).map(registro);
      if (SARP_CARGA.enviar) {
        const d = await SARP_CARGA.enviar({ rows: filas, aprobar, actualizar, lote: SARP_CARGA.lote });
        if (d.db_error) throw new Error("Error de base de datos: " + d.db_error);
        t.nuevos += d.nuevos; t.existentes += d.existentes; t.actualizados += d.actualizados; t.errores = t.errores.concat(d.errores);
        continue;
      }
      const fd = new FormData();
      fd.append("action", "sarp_carga"); fd.append("nonce", SARP_CARGA.nonce); fd.append("lote", SARP_CARGA.lote);
      if (aprobar) fd.append("aprobar", "1");
      if (actualizar) fd.append("actualizar", "1");
      fd.append("rows", JSON.stringify(filas));
      const res = await fetch(SARP_CARGA.ajax, { method: "POST", body: fd, credentials: "same-origin" });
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

  const terminar = t => { status(t); if (SARP_CARGA.fin) SARP_CARGA.fin(t); };
  async function generar() {
    const boton = $("sar-gen");
    const good = rows.filter(r => !r.err.length), pdf = !!$("sar-pdf") && $("sar-pdf").checked;
    if (pdf && good.length > 300 && !confirm(`Va a generar ${good.length} PDF en este navegador; puede tardar varios minutos. ¿Continuar?`)) return;
    boton.disabled = true;
    try {
      const g = await guardar(good);
      let msg = `Guardados: ${g.nuevos} nuevos, ${g.existentes} ya existían${g.actualizados ? `, ${g.actualizados} actualizados` : ""}${g.errores.length ? `, ${g.errores.length} rechazados (${g.errores.slice(0, 5).join(", ")})` : ""}. `;
      if (pdf) {
        const zip = new JSZip();
        for (let i = 0; i < good.length; i++) {
          const r = registro(good[i]);
          zip.file(C.nombreArchivo(r), await archivoPdf(r));
          if (i % 10 === 0) { status(`Generando PDF ${i + 1} de ${good.length}…`); await new Promise(ok => setTimeout(ok)); }
        }
        zip.file("registro_codigos.csv", csvText(good));
        status("Comprimiendo…");
        guardarArchivo(await zip.generateAsync({ type: "blob" }), `certificados_${ymd(new Date())}.zip`);
        msg += `${good.length} PDF generados.`;
      }
      terminar(msg);
    } catch (e) { terminar("No se completó: " + e.message); }
    finally { if (boton) boton.disabled = false; }
  }
  $("sar-gen").addEventListener("click", generar);
} };
if (window.SARP_CARGA) window.SARCarga.iniciar();
