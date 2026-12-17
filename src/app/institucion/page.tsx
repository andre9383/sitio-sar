import type { Metadata } from "next";
import { Award, Eye, Lightbulb, Target } from "lucide-react";
import { PaginaInterna, tarjeta } from "@/components/sar/pagina";
import { resoluciones } from "@/data/sitio";

export const metadata: Metadata = { title: "Institución | Instituto SAR" };

const principios = ["Autonomía", "Responsabilidad", "Ética", "Equidad", "Inclusión", "Calidad", "Interculturalidad", "Conciencia ambiental", "Creatividad e innovación"];
const valores = ["Calidad", "Integridad", "Responsabilidad", "Espíritu de servicio", "Cumplimiento"];

const bloques = [
  { icono: Target, titulo: "Misión", texto: "Promover la formación y el desarrollo humano de jóvenes y adultos mediante programas técnicos laborales y de seguridad y salud en el trabajo pertinentes para las necesidades de la región, con calidad, integridad, responsabilidad, espíritu de servicio y cumplimiento." },
  { icono: Eye, titulo: "Visión", texto: "Ser reconocidos como la institución de referencia en formación técnica y certificación en seguridad y salud en el trabajo de la Orinoquía y el centro del país, por la excelencia académica, la formación en valores y la empleabilidad de nuestros egresados.", nota: "Texto propuesto: el instituto debe confirmarlo." },
  { icono: Lightbulb, titulo: "Filosofía", texto: "Creemos que el estudiante aprende de verdad cuando combina el conocimiento con la práctica. Por eso cada programa equilibra teoría, talleres y prácticas, con exigencia académica y formación en valores." },
];

export default function Institucion() {
  return (
    <PaginaInterna
      etiqueta="Institución"
      titulo="Instituto SAR"
      texto="Ingeniería & Servicios SAR es una institución privada de Educación para el Trabajo y el Desarrollo Humano con sede principal en Yopal, Casanare. Formamos por competencias, en oficios prácticos y de alta demanda en la región."
    >
      <div className="grid gap-5 lg:grid-cols-3">
        {bloques.map(({ icono: Icono, titulo, texto, nota }) => (
          <article key={titulo} className={tarjeta}>
            <span className="inline-flex size-12 items-center justify-center rounded-2xl bg-marca-claro text-marca"><Icono className="size-6" aria-hidden /></span>
            <h2 className="mt-5 text-2xl font-extrabold">{titulo}</h2>
            <p className="mt-3 text-gris">{texto}</p>
            {nota ? <p className="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">{nota}</p> : null}
          </article>
        ))}
      </div>

      <div className="mt-14 grid gap-10 lg:grid-cols-2">
        <div>
          <h2 className="text-3xl font-extrabold">Principios</h2>
          <ul className="mt-5 flex flex-wrap gap-2">
            {principios.map((p) => <li key={p} className="rounded-full border border-linea bg-white px-4 py-2 font-semibold">{p}</li>)}
          </ul>
        </div>
        <div>
          <h2 className="text-3xl font-extrabold">Valores</h2>
          <ul className="mt-5 flex flex-wrap gap-2">
            {valores.map((p) => <li key={p} className="rounded-full bg-marca px-4 py-2 font-semibold text-white">{p}</li>)}
          </ul>
        </div>
      </div>

      <section className={`mt-14 ${tarjeta}`}>
        <div className="flex items-center gap-3">
          <Award className="size-7 text-marca" aria-hidden />
          <h2 className="text-3xl font-extrabold">Reconocimientos y licencias</h2>
        </div>
        <ul className="mt-5 space-y-3 text-gris">
          <li>Primer instituto en Colombia autorizado por el Ministerio del Trabajo para certificar en seguridad y salud en el trabajo para minería subterránea y minería a cielo abierto: nivel avanzado de 40 horas y nivel básico de 16 horas.</li>
          <li>Licencia de funcionamiento: {resoluciones.join(" y ")} de la Secretaría de Educación de Yopal.</li>
          <li>NIT 16687988-8 · LIC-SST-057-2018 SSY.</li>
        </ul>
      </section>
    </PaginaInterna>
  );
}
