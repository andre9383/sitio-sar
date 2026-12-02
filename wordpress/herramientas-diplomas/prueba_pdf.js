// Uso: node prueba_pdf.js <salida.pdf> [cal_cs] [registro.json]
const fs = require("fs"), path = require("path");
const P = path.join(__dirname, "..", "sar-diplomas", "assets");
globalThis.jspdf = require(path.join(P, "jspdf.umd.min.js"));
const D = require(path.join(P, "diploma.js"));
if (process.argv[3]) D.CAL.cs = +process.argv[3];
const fondo = "data:image/jpeg;base64," + fs.readFileSync(path.join(P, "fondo-diploma.jpg")).toString("base64");
const r = process.argv[4] ? JSON.parse(fs.readFileSync(process.argv[4], "utf8")) : {
  nombre_completo: "Ingri Paola Pinzon Aponte", tipo_documento: "CC", numero_documento: "1024471379",
  programa: "Trabajo en alturas", curso: "Reentrenamiento alturas", codigo_curso: "4272", intensidad_horas: "8",
  fecha_expedicion: "2026-11-25", fecha_vencimiento: "2027-11-25", ciudad: "Yopal Casanare",
  empresa: "Global Energy & Prodution Company SAS", nit_empresa: "9004276338", arl: "Colpatria", sector: "Minero y energetico"
};
fs.writeFileSync(process.argv[2], Buffer.from(D.pdf(r, fondo).output("arraybuffer")));
console.log("ok", process.argv[2]);
