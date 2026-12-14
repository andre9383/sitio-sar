import { Clock, Mail, MapPin, MessageCircle, Phone, ShieldCheck } from "lucide-react";
import {
  Accordion,
  AccordionContent,
  AccordionItem,
  AccordionTrigger,
} from "@/components/ui/accordion";
import { catalogo, contacto, cursosVirtuales, enlaceWhatsApp, fotoCurso, idCurso, pasos, preguntas, resoluciones, sedes } from "@/data/sitio";
import { Marca } from "./encabezado";

const titulo = "text-[clamp(2rem,4.5vw,3.4rem)] font-extrabold";

export function Pasos() {
  return (
    <section aria-labelledby="t-pasos" className="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
      <h2 id="t-pasos" className={titulo}>Cómo inscribirte</h2>
      <ol className="mt-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
        {pasos.map((p, i) => (
          <li key={p.titulo} className="relative border-t-2 border-profundo pt-5">
            <span className="font-display text-5xl font-extrabold text-marca tabular-nums">{i + 1}</span>
            <h3 className="mt-3 text-xl font-bold">{p.titulo}</h3>
            <p className="mt-2 text-gris">{p.texto}</p>
          </li>
        ))}
      </ol>
    </section>
  );
}

export function Certificados() {
  return (
    <section id="certificados" className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
      <div className="grid gap-8 rounded-3xl border border-linea bg-white p-8 shadow-[0_20px_60px_-30px_rgb(13_58_33/0.35)] lg:grid-cols-[1fr_auto] lg:items-center lg:p-12">
        <div className="flex gap-5">
          <ShieldCheck className="mt-1 size-10 shrink-0 text-marca" aria-hidden />
          <div>
            <h2 className="text-[clamp(1.8rem,3.5vw,2.6rem)] font-extrabold">Consulta un certificado</h2>
            <p className="mt-2 max-w-[56ch] text-gris">
              Escanea el código QR del certificado o escribe su código. Los estudiantes descargan su certificado desde
              el campus, en «Mis certificados», cuando el instituto lo aprueba.
            </p>
          </div>
        </div>
        <form action={contacto.certificados} className="flex w-full max-w-md gap-2">
          <label htmlFor="codigo-portada" className="sr-only">Código del certificado</label>
          <input id="codigo-portada" name="codigo" placeholder="Ej.: SAR10000" className="min-w-0 flex-1 rounded-full border border-linea px-5 py-3.5" />
          <button className="rounded-full bg-marca px-6 py-3.5 font-bold text-white transition-transform hover:-translate-y-0.5">Verificar</button>
        </form>
      </div>
    </section>
  );
}

export function Virtual() {
  return (
    <section id="virtual" className="bg-marca-claro/40">
      <div className="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
        <div className="grid gap-6 lg:grid-cols-[1fr_auto] lg:items-end">
          <div>
            <h2 className={titulo}>Cursos virtuales y diplomados</h2>
            <p className="mt-3 max-w-[60ch] text-gris">
              Los {cursosVirtuales.length} cursos del campus virtual, por área. El instituto aprueba tu usuario y te
              matricula en el curso, de forma individual o por tu empresa.
            </p>
          </div>
          <div className="flex flex-wrap gap-3">
            <a href={contacto.cursos} className="inline-flex justify-center rounded-full border border-profundo/20 bg-white px-6 py-3.5 font-bold">
              Ver catálogo
            </a>
            <a href={contacto.campus} className="inline-flex justify-center rounded-full bg-profundo px-6 py-3.5 font-bold text-white">
              Entrar al campus
            </a>
          </div>
        </div>
        <div className="mt-10 grid items-start gap-3 md:grid-cols-2">
          {Object.entries(catalogo).map(([area, cursos]) => (
            <details key={area} className="rounded-2xl border border-linea bg-white px-5 py-4 shadow-sm open:shadow-md">
              <summary className="flex cursor-pointer list-none items-center justify-between gap-3 font-display text-lg font-bold">
                {area}
                <span className="shrink-0 rounded-full bg-marca-claro px-3 py-0.5 text-sm text-marca">{cursos.length} cursos</span>
              </summary>
              <ul className="mt-3 space-y-2">
                {cursos.map((c) => (
                  <li key={c} className="flex items-center gap-3">
                    {/* eslint-disable-next-line @next/next/no-img-element */}
                    <img src={fotoCurso(c, area)} alt="" width={40} height={40} loading="lazy" className="size-10 shrink-0 rounded-lg object-cover" />
                    <a href={`${contacto.cursos}#${idCurso(c)}`} className="text-[0.95rem] hover:text-marca">{c}</a>
                  </li>
                ))}
              </ul>
            </details>
          ))}
        </div>
      </div>
    </section>
  );
}

export function Sedes() {
  return (
    <section id="sedes" className="bg-white">
      <div className="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
        <h2 className={titulo}>Sedes</h2>
        <ul className="mt-10 grid gap-6 md:grid-cols-3">
          {sedes.map((s) => (
            <li key={s.ciudad} className={`rounded-3xl p-7 ${s.principal ? "bg-profundo text-white" : "bg-fondo"}`}>
              <p className={`text-sm ${s.principal ? "text-acento" : "text-gris"}`}>
                {s.principal ? "Sede principal" : s.region}
              </p>
              <h3 className="mt-2 text-3xl font-extrabold">{s.ciudad}</h3>
              {s.principal && <p className="text-white/70">{s.region}</p>}
              <p className={`mt-5 flex gap-2 ${s.principal ? "text-white/85" : "text-gris"}`}>
                <MapPin className="mt-1 size-4 shrink-0" aria-hidden />
                {s.direccion}
              </p>
              <a
                href={`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${s.ciudad}, ${s.region}, Colombia`)}`}
                target="_blank"
                rel="noopener"
                className="mt-6 inline-block font-bold underline decoration-2 underline-offset-4"
              >
                Cómo llegar
              </a>
            </li>
          ))}
        </ul>
        <p className="mt-8 flex items-center gap-2 text-gris">
          <Clock className="size-5" aria-hidden />
          Atención: {contacto.horario}
        </p>
      </div>
    </section>
  );
}

export function Preguntas() {
  return (
    <section id="preguntas" className="mx-auto grid max-w-6xl gap-10 px-4 py-20 sm:px-6 sm:py-28 lg:grid-cols-[1fr_1.6fr]">
      <h2 className={titulo}>Preguntas frecuentes</h2>
      <Accordion type="single" collapsible className="border-t border-profundo/15">
        {preguntas.map((q, i) => (
          <AccordionItem key={q.p} value={`p${i}`} className="border-profundo/15">
            <AccordionTrigger className="py-5 text-left text-lg font-bold hover:no-underline">{q.p}</AccordionTrigger>
            <AccordionContent className="pb-5 text-base text-gris">{q.r}</AccordionContent>
          </AccordionItem>
        ))}
      </Accordion>
    </section>
  );
}

export function Pie() {
  return (
    <footer className="bg-profundo pb-24 text-white/80 sm:pb-0">
      <div className="mx-auto grid max-w-6xl gap-10 px-4 py-16 sm:px-6 md:grid-cols-3">
        <div>
          <Marca claro />
          <p className="mt-4 max-w-[36ch] text-sm">
            Institución privada de Educación para el Trabajo y el Desarrollo Humano. {resoluciones.join(" y ")},
            Secretaría de Educación de Yopal.
          </p>
        </div>
        <ul className="space-y-3 text-sm">
          <li className="flex gap-2"><Phone className="size-4" aria-hidden /><a href={`tel:+57${contacto.telefono.replace(/\s/g, "")}`}>{contacto.telefono}</a></li>
          <li className="flex gap-2"><Mail className="size-4" aria-hidden /><a href={`mailto:${contacto.correo}`}>{contacto.correo}</a></li>
          <li className="flex gap-2"><Clock className="size-4" aria-hidden />{contacto.horario}</li>
        </ul>
        <ul className="space-y-3 text-sm">
          <li><a className="hover:text-acento" href={contacto.institucion}>Institución</a></li>
          <li><a className="hover:text-acento" href={contacto.contactanos}>Contáctanos</a></li>
          <li><a className="hover:text-acento" href={contacto.pqrsd}>Peticiones, quejas y reclamos (PQRSD)</a></li>
          <li><a className="hover:text-acento" href={contacto.campus}>Campus virtual</a></li>
          <li><a className="hover:text-acento" href={contacto.certificados}>Verificar certificado</a></li>
          <li><a className="hover:text-acento" href={contacto.plataforma}>Plataforma WordPress y descargas</a></li>
          <li><a className="hover:text-acento" href="/creditos">Créditos de fotografías</a></li>
        </ul>
      </div>
      <p className="border-t border-white/10 px-4 py-6 text-center text-sm text-white/60">
        © 2026 Ingeniería &amp; Servicios SAR
      </p>
    </footer>
  );
}

// Barra fija en móvil: la zona del pulgar es donde más se toca en pantallas pequeñas.
export function BarraMovil() {
  return (
    <div className="fixed inset-x-0 bottom-0 z-40 grid grid-cols-[1fr_auto] gap-2 border-t border-linea bg-fondo/95 p-3 backdrop-blur sm:hidden">
      <a
        href={enlaceWhatsApp("Hola, quiero información sobre los programas del Instituto SAR.")}
        target="_blank"
        rel="noopener"
        className="flex items-center justify-center gap-2 rounded-full bg-acento py-3.5 font-bold text-profundo"
      >
        <MessageCircle className="size-5" aria-hidden />
        Escribir por WhatsApp
      </a>
      <a
        href={`tel:+57${contacto.telefono.replace(/\s/g, "")}`}
        aria-label="Llamar al instituto"
        className="flex size-[52px] items-center justify-center rounded-full bg-profundo text-white"
      >
        <Phone className="size-5" aria-hidden />
      </a>
    </div>
  );
}
