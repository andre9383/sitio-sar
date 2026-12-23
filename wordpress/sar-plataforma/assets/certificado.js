/* SAR Plataforma: certificado institucional en PDF.
   El fondo (assets/fondo-certificado.jpg) es el formato oficial sin cambios. Aquí solo se escriben los
   campos de los recuadros amarillos, en la misma posición, letra y color del formato, más el QR de verificación.
   Medidas en puntos (pt) sobre carta horizontal 792 x 612. */
(function (root) {
  "use strict";
  const VERDE = [5, 80, 72], GRIS = [95, 95, 96], NEGRO = [0, 0, 0], BLANCO = [232, 234, 230];
  const TIPOS = {
    CC: "cedula de ciudadanía", TI: "tarjeta de identidad", CE: "cédula de extranjería",
    PPT: "permiso por protección temporal", PEP: "permiso especial de permanencia", PA: "pasaporte", RC: "registro civil"
  };
  const norm = s => String(s == null ? "" : s).normalize("NFC").replace(/\s+/g, " ").trim();
  const pad = n => String(n).padStart(2, "0");
  const dmy = d => d ? `${pad(d.getDate())}-${pad(d.getMonth() + 1)}-${d.getFullYear()}` : "";
  const toDate = v => {
    if (v instanceof Date) return v;
    const m = String(v || "").match(/^(\d{4})-(\d{2})-(\d{2})/);
    return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
  };

  function campos(r) {
    const horas = norm(r.intensidad_horas);
    const h = /^\d$/.test(horas) ? "0" + horas : horas;
    let linea = norm(r.curso).toUpperCase();
    if (norm(r.codigo_curso)) linea += "  " + norm(r.codigo_curso);
    if (h) linea += " -  " + h + " HORAS";
    const tipo = r.tipo_documento == null ? "CC" : norm(r.tipo_documento).toUpperCase();
    return {
      MINTRABAJO: norm(r.mintrabajo),
      NOMBRE: norm(r.nombre_completo).toUpperCase(),
      TIPO_DOC_TEXTO: TIPOS[tipo] || tipo,
      DOCUMENTO: norm(r.numero_documento),
      PROGRAMA: norm(r.programa).toUpperCase(),
      LINEA_CURSO: linea,
      FECHA_ACTIVACION: dmy(toDate(r.fecha_expedicion)),
      FECHA_VENCE: dmy(toDate(r.fecha_vencimiento)),
      CIUDAD: norm(r.ciudad),
      EMPRESA: norm(r.empresa).toUpperCase(),
      NIT: norm(r.nit_empresa),
      ARL: norm(r.arl).toUpperCase(),
      SECTOR: norm(r.sector).toUpperCase(),
      CODIGO: norm(r.codigo).toUpperCase()
    };
  }

  /* ---------- Medición de texto (métricas de Helvetica = Arial) ---------- */
  const AW = { normal: [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,278,333,556,556,556,556,260,556,333,737,370,556,584,333,737,333,400,584,333,333,333,556,537,278,333,333,365,556,834,834,834,611,667,667,667,667,667,667,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,500,556,556,556,556,278,278,278,278,556,556,556,556,556,556,556,584,611,556,556,556,556,500,556,500],
    bold: [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,278,333,556,556,556,556,280,556,333,737,370,556,584,333,737,333,400,584,333,333,333,611,556,278,333,333,365,556,834,834,834,611,722,722,722,722,722,722,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,556,556,556,556,556,278,278,278,278,611,611,611,611,611,611,611,584,611,611,611,611,611,556,611,556] };
  function ancho(txt, estilo, size, hs, cs) {
    const t = AW[estilo === "normal" ? "normal" : "bold"]; let u = 0;
    for (const ch of txt) { const c = ch.charCodeAt(0); u += c >= 32 && c <= 255 ? t[c - 32] : 556; }
    return u / 1000 * size * hs + (cs || 0) * txt.length;
  }
  const LIM = { NOMBRE: 495 - 95.2, LINEA_CURSO: 505 - 55, PROGRAMA: 548 - 315, FECHA: 505 - 208.8, MINTRABAJO: 300, CODIGO: 743 - 688 };
  const escala = (txt, estilo, size, hs, cs, max) => {
    const w = ancho(txt, estilo, size, hs, cs);
    return w > max ? Math.max(0.35, max / w) : 1;
  };

  function seg(d, txt, x, y, o) {
    if (!txt) return x;
    d.setFont("helvetica", o.estilo); d.setFontSize(o.size); d.setTextColor(...o.color);
    const cs = o.cs || 0;
    d.text(txt, x, y, { horizontalScale: o.hs, charSpace: cs / o.hs, baseline: "alphabetic" });
    const w = ancho(txt, o.estilo, o.size, o.hs, cs);
    if (o.subrayado) { const wu = ancho(txt.replace(/ +$/, ""), o.estilo, o.size, o.hs, cs); d.setDrawColor(...o.color); d.setLineWidth(1.1); d.line(x, y + 2.6, x + wu, y + 2.6); }
    return x + w;
  }
  function partir(txt, estilo, size, hs, max) {
    const pal = txt.split(" "), lineas = []; let cur = "";
    for (const p of pal) {
      const t = cur ? cur + " " + p : p;
      if (cur && ancho(t, estilo, size, hs) > max) { lineas.push(cur); cur = p; } else cur = t;
    }
    if (cur) lineas.push(cur);
    return lineas;
  }

  /** Dirección que abre el código QR: la página pública de verificación con el código del certificado. */
  function urlVerificar(codigo) {
    const base = (root.SARP_CERT && root.SARP_CERT.verificar) || "/certificados/";
    return base + (base.indexOf("?") > -1 ? "&" : "?") + "codigo=" + encodeURIComponent(codigo);
  }
  /** Dibuja el código QR como cuadros vectoriales (nítido al imprimir). */
  function qr(d, texto, x, y, lado) {
    const q = root.qrcode(0, "M"); q.addData(texto); q.make();
    const n = q.getModuleCount(), m = lado / n;
    d.setFillColor(255, 255, 255); d.rect(x - 1.5, y - 1.5, lado + 3, lado + 3, "F");
    d.setFillColor(0, 0, 0);
    for (let r = 0; r < n; r++) {
      let c = 0;
      while (c < n) {
        if (q.isDark(r, c)) { let k = c; while (k < n && q.isDark(r, k)) k++; d.rect(x + c * m, y + r * m, (k - c) * m + 0.05, m + 0.05, "F"); c = k; } else c++;
      }
    }
  }

  /** Dibuja el certificado en la página actual de un jsPDF (unit:"pt", format:"letter", landscape). */
  function dibujar(d, r, fondo) {
    const c = campos(r);
    if (fondo) d.addImage(fondo, "JPEG", 0, 0, 792, 612, "fondo-sar", "FAST");
    // MINTRABAJO (encabezado, letra blanca)
    let k = escala(c.MINTRABAJO, "bold", 16.5, 1.1, 0, LIM.MINTRABAJO);
    seg(d, c.MINTRABAJO, 178.9, 150.8, { estilo: "bold", size: 16.5, hs: 1.1 * k, color: BLANCO });
    // Nombre
    k = escala(c.NOMBRE, "bold", 70, 0.25, 1.45, LIM.NOMBRE);
    seg(d, c.NOMBRE, 95.18, 272.09, { estilo: "bold", size: 70, hs: 0.25 * k, cs: 1.45 * k, color: VERDE });
    // Documento
    let x = seg(d, c.TIPO_DOC_TEXTO, 197.3, 305.21, { estilo: "normal", size: 21, hs: 0.9, color: GRIS });
    seg(d, " " + c.DOCUMENTO, x, 305.21, { estilo: "normal", size: 21, hs: 1, cs: -0.6, color: GRIS });
    // Programa (subrayado)
    const prog = c.PROGRAMA ? c.PROGRAMA + ": " : "";
    k = escala(prog, "normal", 15.5, 0.75, 0, LIM.PROGRAMA);
    seg(d, prog, 315.04, 324.91, { estilo: "normal", size: 15.5, hs: 0.75 * k, color: GRIS, subrayado: true });
    // Curso, código y horas
    k = escala(c.LINEA_CURSO, "bolditalic", 72, 0.25, 0, LIM.LINEA_CURSO);
    seg(d, c.LINEA_CURSO, 54.96, 416.59, { estilo: "bolditalic", size: 72, hs: 0.25 * k, color: VERDE });
    // Fechas y ciudad
    const F = { estilo: "bolditalic", size: 20, hs: 0.6, color: VERDE };
    const linea = [[c.FECHA_ACTIVACION + "-", 0, 0.6], [" ", 2.4, 1], ["Vence", 0, 0.6], [" ", 2.55, 1], [c.FECHA_VENCE, 0, 0.6], [" ", 1.25, 1], [c.CIUDAD, 0, 0.6]];
    const total = linea.reduce((a, [t, cs, hs]) => a + ancho(t, F.estilo, F.size, hs, cs), 0);
    k = total > LIM.FECHA ? LIM.FECHA / total : 1;
    x = 208.82;
    for (const [t, cs, hs] of linea) x = seg(d, t, x, 452.98, Object.assign({}, F, { hs: hs * k, cs: cs * k }));
    // Empresa, NIT, ARL y sector
    let y = 380.35;
    const E = { estilo: "normal", size: 18, hs: 0.55, color: NEGRO };
    // Máximo 2 renglones para que el bloque no invada el recuadro del QR: si el nombre es largo, se angosta la letra.
    let lineasEmp = partir("EMPRESA: " + c.EMPRESA, E.estilo, E.size, E.hs, 774 - 554.1);
    while (lineasEmp.length > 2 && E.hs > 0.3) { E.hs *= 0.93; lineasEmp = partir("EMPRESA: " + c.EMPRESA, E.estilo, E.size, E.hs, 774 - 554.1); }
    if (lineasEmp.length > 2) lineasEmp = [lineasEmp[0], lineasEmp.slice(1).join(" ")];
    lineasEmp = lineasEmp.map(t => { const kk = escala(t, E.estilo, E.size, E.hs, 0, 774 - 554.1); return kk < 1 ? [t, kk] : [t, 1]; });
    lineasEmp.forEach(([t, kk], i) => { if (i) y += 20.76; seg(d, t, 554.11, y, Object.assign({}, E, { hs: E.hs * kk })); });
    y += 20.64;
    const fit = (t, o, x0) => Object.assign({}, o, { hs: o.hs * escala(t, o.estilo, o.size, o.hs, o.cs || 0, 784 - x0) });
    const N = { estilo: "normal", size: 18, hs: 0.65, color: NEGRO };
    seg(d, "NIT: " + c.NIT, 555.67, y, fit("NIT: " + c.NIT, N, 555.67)); y += 18.96;
    const A = { estilo: "normal", size: 16, hs: 0.8, color: NEGRO };
    seg(d, "ARL: " + c.ARL, 555.31, y, fit("ARL: " + c.ARL, A, 555.31)); y += 18.39;
    const S = { estilo: "normal", size: 16, hs: 0.8, cs: -0.1, color: NEGRO };
    seg(d, "SECTOR: " + c.SECTOR, 555.91, y, fit("SECTOR: " + c.SECTOR, S, 555.91));
    // Código QR único de la persona: va DENTRO del recuadro reservado debajo de empresa/NIT/ARL/sector
    // (recuadro de x 626 a 743 pt, y 479 a 536 pt en la plantilla). QR a la izquierda y el código a la derecha.
    if (c.CODIGO) {
      const url = urlVerificar(c.CODIGO), Q = { x: 630, y: 481.5, lado: 52 };
      if (root.qrcode) { qr(d, url, Q.x, Q.y, Q.lado); d.link(Q.x, Q.y, Q.lado, Q.lado, { url }); }
      const tx = Q.x + Q.lado + 6;
      seg(d, "CODIGO:", tx, 498, { estilo: "normal", size: 8, hs: 1, color: NEGRO });
      k = escala(c.CODIGO, "bold", 10, 1, 0, LIM.CODIGO);
      seg(d, c.CODIGO, tx, 511, { estilo: "bold", size: 10, hs: k, color: NEGRO });
      seg(d, "Escanee para", tx, 523, { estilo: "normal", size: 6.5, hs: 1, color: GRIS });
      seg(d, "verificar", tx, 530.5, { estilo: "normal", size: 6.5, hs: 1, color: GRIS });
      d.link(tx, 490, 743 - tx, 44, { url });
    }
    return d;
  }

  function pdf(r, fondo) {
    const d = new root.jspdf.jsPDF({ orientation: "landscape", unit: "pt", format: "letter", compress: true });
    dibujar(d, r, fondo);
    d.setProperties({ title: "Certificado " + norm(r.nombre_completo), subject: norm(r.curso), creator: "Ingeniería & Servicios SAR", keywords: norm(r.codigo) });
    return d;
  }

  /* ---------- Recursos y descarga ---------- */
  let fondoP = null;
  function cargarFondo(url) {
    url = url || (root.SARP_CERT && root.SARP_CERT.fondo);
    return fondoP || (fondoP = fetch(url, { credentials: "same-origin" }).then(r => { if (!r.ok) throw new Error("No se pudo cargar el fondo (" + r.status + ")"); return r.blob(); })
      .then(b => new Promise(ok => { const fr = new FileReader(); fr.onload = () => ok(fr.result); fr.readAsDataURL(b); })));
  }
  const nombreArchivo = r => ("Certificado_" + r.numero_documento + "_" + r.nombre_completo + "_" + (r.codigo || "")).normalize("NFD")
    .replace(/[̀-ͯ]/g, "").replace(/[^A-Za-z0-9_]+/g, "_").slice(0, 100) + ".pdf";
  function guardar(blob, nombre) {
    const a = document.createElement("a"); a.href = URL.createObjectURL(blob); a.download = nombre;
    document.body.appendChild(a); a.click(); setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 4000);
  }
  async function descargar(r) {
    const d = pdf(r, await cargarFondo());
    guardar(d.output("blob"), nombreArchivo(r));
  }

  const api = { campos, dibujar, pdf, cargarFondo, descargar, nombreArchivo, urlVerificar, TIPOS };
  if (typeof module === "object" && module.exports) { module.exports = api; return; }
  root.SARCert = api;

  if (typeof document === "undefined") return;
  // Botones «Descargar PDF» (campus del estudiante y listado del panel).
  document.addEventListener("click", async e => {
    const b = e.target.closest("[data-sar-cert]"); if (!b) return;
    e.preventDefault();
    const txt = b.textContent; b.disabled = true; b.textContent = "Generando…";
    try { await descargar(JSON.parse(b.getAttribute("data-sar-cert"))); }
    catch (err) { alert("No se pudo generar el certificado: " + err.message); }
    b.disabled = false; b.textContent = txt;
  });

  // Formulario del panel: vista previa en vivo.
  const form = document.getElementById("sarp-cert-form");
  if (form) {
    const leer = () => { const r = {}; form.querySelectorAll("[data-campo]").forEach(i => { r[i.dataset.campo] = i.value; }); return r; };
    const marco = document.getElementById("sarp-cert-prev");
    let url = null, t = null;
    const pintar = async () => {
      try {
        const blob = pdf(leer(), await cargarFondo()).output("blob");
        if (url) URL.revokeObjectURL(url);
        url = URL.createObjectURL(blob); marco.src = url + "#toolbar=0&view=Fit";
      } catch (err) { console.error(err); }
    };
    form.addEventListener("input", () => { clearTimeout(t); t = setTimeout(pintar, 500); });
    const btn = document.getElementById("sarp-cert-pdf");
    if (btn) btn.addEventListener("click", () => descargar(leer()));
    pintar();
  }
})(typeof window !== "undefined" ? window : globalThis);
