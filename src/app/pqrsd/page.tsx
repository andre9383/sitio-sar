import type { Metadata } from "next";
import { Formulario } from "@/components/sar/formulario";
import { PaginaInterna, tarjeta } from "@/components/sar/pagina";

export const metadata: Metadata = { title: "PQRSD | Instituto SAR" };

const tipos = [
  ["Petición", "Solicitar información, documentos o una actuación del instituto."],
  ["Queja", "Expresar inconformidad con la conducta de una persona del instituto."],
  ["Reclamo", "Inconformidad con un servicio que no se prestó como debía."],
  ["Sugerencia", "Una propuesta para mejorar nuestros servicios."],
  ["Denuncia", "Poner en conocimiento una conducta irregular."],
];

export default function Pqrsd() {
  return (
    <PaginaInterna
      etiqueta="Atención al ciudadano"
      titulo="Peticiones, quejas, reclamos, sugerencias y denuncias"
      texto="Radica aquí tu solicitud. Recibes un número de radicado y respondemos dentro de los 15 días hábiles siguientes, de acuerdo con la Ley 1755 de 2015."
    >
      <div className="grid gap-8 lg:grid-cols-[1fr_1.4fr]">
        <ul className="space-y-3">
          {tipos.map(([t, d]) => (
            <li key={t} className="rounded-2xl border border-linea bg-white p-5">
              <b className="font-display text-lg">{t}</b>
              <p className="text-sm text-gris">{d}</p>
            </li>
          ))}
        </ul>
        <div className={tarjeta}>
          <h2 className="mb-6 text-2xl font-extrabold">Radicar una solicitud</h2>
          <Formulario tipo="pqrsd" />
        </div>
      </div>
    </PaginaInterna>
  );
}
