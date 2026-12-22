import type { Metadata } from "next";
import { Download, ExternalLink, Landmark, LockKeyhole, QrCode, ShieldCheck } from "lucide-react";
import { PaginaInterna, tarjeta } from "@/components/sar/pagina";
import { Verificador } from "./verificador";

export const metadata: Metadata = { title: "Certificados | Instituto SAR" };

// Consultas oficiales de los ministerios (sitios externos del Gobierno de Colombia).
const ministerios = [
  {
    entidad: "Ministerio de Trabajo",
    titulo: "Centros de entrenamiento",
    texto: "Consulte en el Ministerio de Trabajo los centros de entrenamiento autorizados.",
    url: "https://app2.mintrabajo.gov.co/CentrosEntrenamiento/consulta_ext.aspx"
  },
  {
    entidad: "Ministerio de Transporte",
    titulo: "Conductores capacitados (SISCONMP)",
    texto: "Consulte en el Ministerio de Transporte los conductores capacitados registrados en el SISCONMP.",
    url: "https://web.mintransporte.gov.co/SISCONMP/Consultas/ConsultaConductoresCapacitados.aspx"
  }
];

const pasos = [
  "Escanee el código QR impreso en el certificado con la cámara del celular.",
  "O escriba el código que aparece junto a «CÓDIGO:» (por ejemplo SAR10000) o el número de documento.",
  "Verá el nombre, el curso, las fechas y si el certificado sigue vigente."
];

export default function Certificados() {
  return (
    <PaginaInterna
      etiqueta="Verificación en línea"
      titulo="Certificados"
      texto="Escanea el código QR del certificado o escribe su código para comprobar que es auténtico y está vigente."
    >
      <div className="grid items-start gap-7 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div className="min-w-0">
          <Verificador />
        </div>
        <aside className={`${tarjeta} lg:sticky lg:top-24`} aria-labelledby="t-ministerios">
          <p className="flex items-center gap-2 text-xs font-bold tracking-[0.16em] text-marca uppercase">
            <Landmark className="size-4" aria-hidden /> Consultas oficiales
          </p>
          <h2 id="t-ministerios" className="mt-2 text-xl font-extrabold">Consulte también en los ministerios</h2>
          <ul className="mt-5 grid gap-3">
            {ministerios.map((m) => (
              <li key={m.url}>
                <a
                  href={m.url}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="group flex flex-col gap-1 rounded-2xl border border-linea bg-marca-claro/30 p-4 transition hover:-translate-y-0.5 hover:border-marca hover:shadow-md focus-visible:border-marca"
                >
                  <span className="text-[0.7rem] font-bold tracking-[0.12em] text-marca uppercase">{m.entidad}</span>
                  <strong className="font-display leading-snug">{m.titulo}</strong>
                  <span className="text-sm text-gris">{m.texto}</span>
                  <span className="mt-1 inline-flex items-center gap-1 text-sm font-bold text-marca">
                    Abrir consulta <ExternalLink className="size-3.5" aria-hidden />
                    <span className="sr-only"> (se abre en una pestaña nueva)</span>
                  </span>
                </a>
              </li>
            ))}
          </ul>
          <p className="mt-4 text-sm text-gris">Son sitios del Gobierno de Colombia; se abren en una pestaña nueva.</p>
        </aside>
      </div>
      <div className="mt-10">
        <section className={tarjeta} aria-labelledby="t-como">
          <h2 id="t-como" className="text-xl font-extrabold">¿Cómo verificar?</h2>
          <ol className="mt-5 grid gap-6 md:grid-cols-3">
            {pasos.map((paso, i) => (
              <li key={paso} className="flex gap-4">
                <span className="grid size-9 shrink-0 place-items-center rounded-full bg-marca font-bold text-white tabular-nums">{i + 1}</span>
                <p className="pt-1 text-gris">{paso}</p>
              </li>
            ))}
          </ol>
          <p className="mt-6 flex gap-3 rounded-xl bg-fondo px-4 py-3 text-sm text-gris">
            <ShieldCheck className="mt-0.5 size-5 shrink-0 text-marca" aria-hidden />
            Solo aparecen los certificados aprobados por el instituto. El número de documento se muestra enmascarado.
          </p>
        </section>
      </div>

      <div className="mt-14 grid gap-5 md:grid-cols-3">
        <article className={tarjeta}>
          <QrCode className="size-8 text-marca" aria-hidden />
          <h2 className="mt-4 text-xl font-extrabold">Código QR</h2>
          <p className="mt-2 text-gris">Cada certificado trae un QR que abre esta página con su código y muestra si es válido.</p>
        </article>
        <article className={tarjeta}>
          <Download className="size-8 text-marca" aria-hidden />
          <h2 className="mt-4 text-xl font-extrabold">Estudiantes</h2>
          <p className="mt-2 text-gris">Ingresan al campus y descargan su PDF en «Mis certificados» cuando el instituto lo aprueba.</p>
          <a href="/campus-virtual/" className="mt-4 inline-block font-bold text-marca">Ir al campus →</a>
        </article>
        <article className={tarjeta}>
          <LockKeyhole className="size-8 text-marca" aria-hidden />
          <h2 className="mt-4 text-xl font-extrabold">Administradores</h2>
          <p className="mt-2 text-gris">Con «Ingreso administrador» entran al panel para crear, modificar, aprobar o anular certificados y diplomas.</p>
        </article>
      </div>
    </PaginaInterna>
  );
}
