/* SAR Diplomas: llena la plantilla oficial (.docx) y dibuja el mismo diploma en PDF.
   Medidas en puntos (pt) sobre carta horizontal 792 x 612, tomadas de la plantilla renderizada por Word. */
(function (root) {
  "use strict";
  const VERDE = [5, 80, 72], GRIS = [95, 95, 96], NEGRO = [0, 0, 0];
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

  /** Valores de cada marcador {{CAMPO}} de la plantilla a partir de un registro. */
  function campos(r) {
    const horas = norm(r.intensidad_horas);
    const h = /^\d$/.test(horas) ? "0" + horas : horas;
    let linea = norm(r.curso).toUpperCase();
    if (norm(r.codigo_curso)) linea += "  " + norm(r.codigo_curso);
    if (h) linea += " -  " + h + " HORAS";
    const tipo = norm(r.tipo_documento).toUpperCase() || "CC";
    return {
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
      SECTOR: norm(r.sector).toUpperCase()
    };
  }

  /* ---------- Medición de texto (métricas de Helvetica = Arial) ---------- */
  // Anchos exactos (1/1000 em) de Helvetica/Arial para los caracteres 32-255; negrita y negrita cursiva comparten tabla.
  const AW = { normal: [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,278,333,556,556,556,556,260,556,333,737,370,556,584,333,737,333,400,584,333,333,333,556,537,278,333,333,365,556,834,834,834,611,667,667,667,667,667,667,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,500,556,556,556,556,278,278,278,278,556,556,556,556,556,556,556,584,611,556,556,556,556,500,556,500],
    bold: [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,278,333,556,556,556,556,280,556,333,737,370,556,584,333,737,333,400,584,333,333,333,611,556,278,333,333,365,556,834,834,834,611,722,722,722,722,722,722,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,556,556,556,556,556,278,278,278,278,611,611,611,611,611,611,611,584,611,611,611,611,611,556,611,556] };
  function ancho(txt, estilo, size, hs, cs) {
    const t = AW[estilo === "normal" ? "normal" : "bold"]; let u = 0;
    for (const ch of txt) { const c = ch.charCodeAt(0); u += c >= 32 && c <= 255 ? t[c - 32] : 556; }
    return u / 1000 * size * hs + (cs || 0) * txt.length;
  }
  // Ancho máximo de cada línea variable (pt): si el texto no cabe, se angosta la letra.
  const LIM = { NOMBRE: 495 - 95.2, LINEA_CURSO: 505 - 55, PROGRAMA: 548 - 315, FECHA: 505 - 208.8 };
  const escala = (txt, estilo, size, hs, cs, max) => {
    const w = ancho(txt, estilo, size, hs, cs);
    return w > max ? Math.max(0.35, max / w) : 1;
  };

  /* ---------- PDF ---------- */
  const CAL = { cs: 1 }; // factor de calibración del espaciado entre letras
  function seg(d, txt, x, y, o) {
    if (!txt) return x;
    d.setFont("helvetica", o.estilo); d.setFontSize(o.size); d.setTextColor(...o.color);
    const cs = o.cs || 0;
    d.text(txt, x, y, { horizontalScale: o.hs, charSpace: cs * CAL.cs / o.hs, baseline: "alphabetic" });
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

  /** Dibuja el diploma en la página actual de un jsPDF (unit:"pt", format:"letter", landscape). */
  function dibujar(d, r, fondo) {
    const c = campos(r);
    if (fondo) d.addImage(fondo, "JPEG", 0, 0, 792, 612, "fondo-sar", "FAST");
    // Nombre
    let k = escala(c.NOMBRE, "bold", 70, 0.25, 1.45, LIM.NOMBRE);
    seg(d, c.NOMBRE, 95.18, 272.09, { estilo: "bold", size: 70, hs: 0.25 * k, cs: 1.45 * k, color: VERDE });
    // Documento
    let x = seg(d, c.TIPO_DOC_TEXTO, 197.3, 305.21, { estilo: "normal", size: 21, hs: 0.9, color: GRIS });
    seg(d, " " + c.DOCUMENTO, x, 305.21, { estilo: "normal", size: 21, hs: 1, cs: -0.6, color: GRIS });
    // Programa (subrayado)
    const prog = c.PROGRAMA + ": ";
    k = escala(prog, "normal", 15.5, 0.75, 0, LIM.PROGRAMA);
    seg(d, prog, 315.04, 324.91, { estilo: "normal", size: 15.5, hs: 0.75 * k, color: GRIS, subrayado: true });
    // Curso, código y horas
    k = escala(c.LINEA_CURSO, "bolditalic", 72, 0.25, 0, LIM.LINEA_CURSO);
    seg(d, c.LINEA_CURSO, 54.96, 416.59, { estilo: "bolditalic", size: 72, hs: 0.25 * k, color: VERDE });
    // Fechas y ciudad
    const F = { estilo: "bolditalic", size: 20, hs: 0.6, color: VERDE };
    // [texto, espaciado extra, escala]: los espacios de la plantilla no están angostados (escala 1).
    const linea = [[c.FECHA_ACTIVACION + "-", 0, 0.6], [" ", 2.4, 1], ["Vence", 0, 0.6], [" ", 2.55, 1], [c.FECHA_VENCE, 0, 0.6], [" ", 1.25, 1], [c.CIUDAD, 0, 0.6]];
    const total = linea.reduce((a, [t, cs, hs]) => a + ancho(t, F.estilo, F.size, hs, cs), 0);
    k = total > LIM.FECHA ? LIM.FECHA / total : 1;
    x = 208.82;
    for (const [t, cs, hs] of linea) x = seg(d, t, x, 452.98, Object.assign({}, F, { hs: hs * k, cs: cs * k }));
    // Bloque de empresa (se acomoda como en Word: el nombre largo baja a la línea siguiente)
    let y = 380.35;
    const E = { estilo: "normal", size: 18, hs: 0.55, color: NEGRO };
    const lineasEmp = partir("EMPRESA: " + c.EMPRESA, E.estilo, E.size, E.hs, 774 - 554.1);
    lineasEmp.forEach((t, i) => { if (i) y += 20.76; seg(d, t, 554.11, y, E); });
    y += 20.64;
    const fit = (t, o, x0) => Object.assign({}, o, { hs: o.hs * escala(t, o.estilo, o.size, o.hs, o.cs || 0, 784 - x0) });
    const N = { estilo: "normal", size: 18, hs: 0.65, color: NEGRO };
    seg(d, "NIT: " + c.NIT, 555.67, y, fit("NIT: " + c.NIT, N, 555.67)); y += 18.96;
    const A = { estilo: "normal", size: 16, hs: 0.8, color: NEGRO };
    seg(d, "ARL: " + c.ARL, 555.31, y, fit("ARL: " + c.ARL, A, 555.31)); y += 18.39;
    const S = { estilo: "normal", size: 16, hs: 0.8, cs: -0.1, color: NEGRO };
    seg(d, "SECTOR: " + c.SECTOR, 555.91, y, fit("SECTOR: " + c.SECTOR, S, 555.91));
    return d;
  }

  function pdf(r, fondo) {
    const d = new root.jspdf.jsPDF({ orientation: "landscape", unit: "pt", format: "letter", compress: true });
    dibujar(d, r, fondo);
    d.setProperties({ title: "Diploma " + norm(r.nombre_completo), subject: norm(r.curso), creator: "Ingeniería & Servicios SAR" });
    return d;
  }

  /* ---------- DOCX (la plantilla oficial con los datos) ---------- */
  const xmlEsc = s => s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
  async function docx(plantilla, r, JSZip) {
    const zip = await JSZip.loadAsync(plantilla);
    let xml = await zip.file("word/document.xml").async("string");
    const c = campos(r);
    // Si el nombre o el curso no caben, se reduce el ancho de letra (w:w) igual que en el PDF.
    const ajusta = (campo, estilo, size, hs, cs, max) => {
      const k = escala(c[campo], estilo, size, hs, cs, max);
      if (k >= 1) return;
      // La corrida (run) que contiene el marcador: se angosta la letra (w:w) y el espaciado (w:spacing).
      xml = xml.replace(new RegExp('<w:rPr>((?:(?!<w:rPr>)[\\s\\S])*?)</w:rPr>(<w:t[^>]*>\\{\\{' + campo + '\\}\\})'), (m, rpr, t) =>
        '<w:rPr>' + rpr.replace(/<w:w w:val="(\d+)"\/>/, (_, v) => `<w:w w:val="${Math.max(1, Math.floor(+v * k))}"/>`)
          .replace(/<w:spacing w:val="(-?\d+)"\/>/, (_, v) => `<w:spacing w:val="${Math.floor(+v * k)}"/>`) + '</w:rPr>' + t);
    };
    ajusta("NOMBRE", "bold", 70, 0.25, 1.45, LIM.NOMBRE);
    ajusta("LINEA_CURSO", "bolditalic", 72, 0.25, 0, LIM.LINEA_CURSO);
    for (const [k, v] of Object.entries(c)) xml = xml.split("{{" + k + "}}").join(xmlEsc(v));
    zip.file("word/document.xml", xml);
    return zip.generateAsync({ type: "arraybuffer", compression: "DEFLATE" });
  }

  const api = { campos, dibujar, pdf, docx, TIPOS, CAL };
  if (typeof module === "object" && module.exports) module.exports = api; else root.SARDiploma = api;
})(typeof window !== "undefined" ? window : globalThis);
