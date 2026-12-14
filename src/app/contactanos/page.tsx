import type { Metadata } from "next";
import { Clock, Mail, MapPin, MessageCircle, Phone } from "lucide-react";
import { Formulario } from "@/components/sar/formulario";
import { PaginaInterna, tarjeta } from "@/components/sar/pagina";
import { contacto, enlaceWhatsApp, sedes } from "@/data/sitio";

export const metadata: Metadata = { title: "Contáctanos | Instituto SAR" };

export default function Contactanos() {
  return (
    <PaginaInterna etiqueta="Contáctanos" titulo="Hablemos" texto="Escríbenos y te respondemos en horario de atención. Para inscripciones rápidas usa WhatsApp.">
      <div className="grid gap-8 lg:grid-cols-[1fr_1.4fr]">
        <aside className="space-y-4">
          <div className={tarjeta}>
            <ul className="space-y-4">
              <li className="flex gap-3"><Phone className="size-5 text-marca" aria-hidden /><a href={`tel:+57${contacto.telefono.replace(/\s/g, "")}`}>{contacto.telefono}</a></li>
              <li className="flex gap-3"><Mail className="size-5 text-marca" aria-hidden /><a href={`mailto:${contacto.correo}`}>{contacto.correo}</a></li>
              <li className="flex gap-3"><Clock className="size-5 text-marca" aria-hidden />{contacto.horario}</li>
            </ul>
            <a href={enlaceWhatsApp("Hola, quiero información del Instituto SAR.")} target="_blank" rel="noopener" className="mt-6 inline-flex items-center gap-2 rounded-full bg-[#25d366] px-5 py-3 font-bold text-profundo">
              <MessageCircle className="size-5" aria-hidden /> Escribir por WhatsApp
            </a>
          </div>
          <div className={tarjeta}>
            <h2 className="text-xl font-extrabold">Sedes</h2>
            <ul className="mt-4 space-y-3">
              {sedes.map((s) => (
                <li key={s.ciudad} className="flex gap-3"><MapPin className="mt-0.5 size-5 shrink-0 text-marca" aria-hidden />
                  <span><b>{s.ciudad}</b>, {s.region}<br /><span className="text-sm text-gris">{s.direccion}</span></span>
                </li>
              ))}
            </ul>
          </div>
        </aside>
        <div className={tarjeta}>
          <h2 className="mb-6 text-2xl font-extrabold">Envíanos un mensaje</h2>
          <Formulario tipo="contacto" />
        </div>
      </div>
    </PaginaInterna>
  );
}
