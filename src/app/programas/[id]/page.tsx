import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ChevronRight, MessageCircle } from "lucide-react";
import { Encabezado } from "@/components/sar/encabezado";
import { Fila } from "@/components/sar/catalogo";
import { BarraMovil, Pasos, Pie } from "@/components/sar/secciones";
import { Desplazamiento } from "@/components/sar/desplazamiento";
import { areaPorId, enlaceWhatsApp, programaPorId, programas, sedes, type Programa } from "@/data/sitio";
import { esAltaResolucion, fotosArea } from "@/data/fotos";
import { curvasDeNivel } from "@/components/sar/curvas";

const curvas = curvasDeNivel();

export function generateStaticParams() {
  return programas.map((p) => ({ id: p.id }));
}

export async function generateMetadata({ params }: { params: Promise<{ id: string }> }): Promise<Metadata> {
  const p = programaPorId((await params).id);
  if (!p) return {};
  const detalles = [p.tipo, p.duracion, p.norma].filter(Boolean).join(", ");
  return {
    title: `${p.nombre} | Instituto SAR`,
    description: `${p.nombre}: ${detalles}. Formación presencial en horarios de mañana, tarde y noche en Yopal, Ubaté y Duitama.`,
  };
}

function certificacion(p: Programa) {
  if (p.area === "mineria") return "Certificado autorizado por el Ministerio de Trabajo";
  if (p.tipo === "Técnico laboral") return "Técnico laboral por competencias";
  return "Certificado del instituto, verificable en línea";
}

const nivelesMineria = [
  { nombre: "Nivel básico", horas: "16 horas", para: "Personal administrativo y operarios" },
  { nombre: "Nivel avanzado", horas: "40 horas", para: "Personal operativo y profesional" },
];

export default async function PaginaPrograma({ params }: { params: Promise<{ id: string }> }) {
  const p = programaPorId((await params).id);
  if (!p) notFound();

  const area = areaPorId[p.area];
  const foto = fotosArea[p.area];
  // Foto de fondo solo si tiene resolución para pantalla completa; si no, va en un recuadro donde se ve nítida.
  const fondoFoto = foto && esAltaResolucion(foto) ? foto : undefined;
  const recuadro = foto && !fondoFoto ? foto : undefined;
  const relacionados = programas.filter((r) => r.area === p.area && r.id !== p.id);
  const mensaje = `Hola, quiero información sobre: ${p.nombre}. ¿Cuándo inicia el próximo grupo?`;

  const ficha: [string, string][] = [
    ["Tipo", p.tipo],
    ["Duración", p.duracion ?? "Según el grupo; consúltala por WhatsApp"],
    ...(p.norma ? ([["Norma", p.norma]] as [string, string][]) : []),
    ["Modalidad", "Presencial"],
    ["Horarios", "Mañana, tarde y noche, todos los días"],
    ["Sedes", sedes.map((s) => s.ciudad).join(", ")],
    ["Certificación", certificacion(p)],
  ];

  return (
    <>
      <Desplazamiento />
      <Encabezado />
      <main>
        <section className="relative isolate overflow-hidden bg-profundo text-white">
          {fondoFoto ? (
            <Image
              src={fondoFoto.src}
              alt=""
              fill
              priority
              quality={85}
              sizes="100vw"
              className="-z-20 animate-[acercar_18s_ease-out_forwards] object-cover motion-reduce:animate-none"
            />
          ) : (
            <svg aria-hidden viewBox="0 0 1440 720" preserveAspectRatio="xMidYMid slice" className="absolute inset-0 -z-20 h-full w-full">
              {curvas.map((d, i) => (
                <path key={i} d={d} fill="none" stroke="#7cc68d" strokeOpacity={i % 4 === 3 ? 0.45 : 0.18} strokeWidth={i % 4 === 3 ? 1.6 : 1} />
              ))}
            </svg>
          )}
          {fondoFoto && (
            <div aria-hidden className="absolute inset-0 -z-10 bg-profundo/85 lg:bg-transparent lg:bg-[linear-gradient(90deg,#0d3a21_0%,rgb(13_58_33/0.95)_45%,rgb(13_58_33/0.6)_75%,rgb(13_58_33/0.35)_100%)]" />
          )}
          <div className={`mx-auto grid max-w-6xl gap-10 px-4 pt-10 pb-16 sm:px-6 sm:pt-14 sm:pb-20 ${recuadro ? "lg:grid-cols-[1fr_24rem] lg:items-end" : ""}`}>
            <div>
              <nav aria-label="Ruta de navegación">
                <ol className="flex flex-wrap items-center gap-1 text-sm text-white">
                  <li><Link href="/" className="underline-offset-4 hover:underline">Inicio</Link></li>
                  <li aria-hidden><ChevronRight className="size-4 text-acento" /></li>
                  <li><Link href="/#programas" className="underline-offset-4 hover:underline">Programas</Link></li>
                  <li aria-hidden><ChevronRight className="size-4 text-acento" /></li>
                  <li aria-current="page" className="font-semibold text-acento">{area.nombre}</li>
                </ol>
              </nav>
              <p className="mt-10 inline-block rounded-full bg-acento px-3 py-1 text-sm font-bold text-profundo">{p.tipo}</p>
              <h1 className="sombra-texto mt-4 max-w-[20ch] text-[clamp(2.3rem,6vw,4.6rem)] font-extrabold">{p.nombre}</h1>
              <p className="sombra-texto mt-5 max-w-[56ch] text-lg text-white">{area.descripcion}</p>
              <a
                href={enlaceWhatsApp(mensaje)}
                target="_blank"
                rel="noopener"
                className="mt-8 inline-flex items-center gap-2 rounded-full bg-acento px-6 py-3.5 font-bold text-profundo shadow-[0_8px_24px_-8px_rgb(124_198_141/0.6)] transition-transform hover:-translate-y-0.5"
              >
                <MessageCircle className="size-5" aria-hidden />
                Pedir información e inscribirme
              </a>
            </div>
            {recuadro && (
              <figure className="overflow-hidden rounded-3xl bg-marca shadow-[0_24px_60px_-24px_rgb(0_0_0/0.75)] ring-1 ring-white/15">
                <span className="relative block aspect-[4/3]">
                  <Image src={recuadro.src} alt={recuadro.alt} fill priority quality={85} sizes="(min-width: 1024px) 384px, 100vw" className="object-cover" />
                </span>
                <figcaption className="bg-profundo px-4 py-2.5 text-xs text-white/90">
                  Foto: {recuadro.autor}, {recuadro.licencia}
                </figcaption>
              </figure>
            )}
          </div>
          {fondoFoto && (
            <p className="absolute top-3 right-3 rounded-full bg-profundo/80 px-3 py-1 text-xs text-white/90 backdrop-blur-sm">
              Foto: {fondoFoto.autor}, {fondoFoto.licencia}
            </p>
          )}
        </section>

        <section className="mx-auto grid max-w-6xl gap-12 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-[1.4fr_1fr]">
          <div>
            <h2 className="text-3xl font-extrabold sm:text-4xl">Sobre el programa</h2>
            {p.detalle && <p className="mt-4 text-lg">{p.detalle}</p>}

            {p.area === "mineria" && (
              <>
                <p className="mt-4 max-w-[62ch] text-gris">
                  SAR es el primer instituto técnico en Colombia autorizado por el Ministerio de Trabajo como oferente de
                  formación en minería. Elige el nivel según tu cargo:
                </p>
                <ul className="mt-6 grid gap-4 sm:grid-cols-2">
                  {nivelesMineria.map((n) => (
                    <li key={n.nombre} className="border-l-4 border-acento bg-white py-4 pr-4 pl-5">
                      <p className="font-display text-3xl font-extrabold">{n.horas}</p>
                      <p className="font-bold">{n.nombre}</p>
                      <p className="text-sm text-gris">{n.para}</p>
                    </li>
                  ))}
                </ul>
              </>
            )}

            <div className="mt-10 rounded-2xl bg-white p-6 sm:p-8">
              <h3 className="text-2xl font-bold">Plan de estudios</h3>
              <p className="mt-2 max-w-[60ch] text-gris">
                Te enviamos el contenido completo, las fechas de inicio y el valor por WhatsApp el mismo día.
              </p>
              <a
                href={enlaceWhatsApp(`Hola, ¿me pueden enviar el plan de estudios de ${p.nombre}?`)}
                target="_blank"
                rel="noopener"
                className="mt-5 inline-flex rounded-full bg-marca px-5 py-3 font-bold text-white"
              >
                Solicitar plan de estudios
              </a>
            </div>
          </div>

          <aside aria-labelledby="t-ficha" className="h-fit rounded-2xl border border-linea bg-white p-6 sm:p-8 lg:sticky lg:top-24">
            <h2 id="t-ficha" className="text-2xl font-bold">Ficha del programa</h2>
            <dl className="mt-5 divide-y divide-linea">
              {ficha.map(([k, v]) => (
                <div key={k} className="grid grid-cols-[7.5rem_1fr] gap-3 py-3">
                  <dt className="text-gris">{k}</dt>
                  <dd className="font-semibold">{v}</dd>
                </div>
              ))}
            </dl>
          </aside>
        </section>

        <div className="bg-white">
          <Pasos />
        </div>

        {relacionados.length > 0 && (
          <section aria-labelledby="t-rel" className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
            <h2 id="t-rel" className="text-3xl font-extrabold sm:text-4xl">Más en {area.nombre.toLowerCase()}</h2>
            <ul className="mt-6 border-t border-profundo/15">
              {relacionados.map((r) => (
                <li key={r.id} className="border-b border-profundo/15">
                  <Fila p={r} mostrarArea={false} />
                </li>
              ))}
            </ul>
          </section>
        )}
      </main>
      <Pie />
      <BarraMovil />
    </>
  );
}
