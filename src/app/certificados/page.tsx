import type { Metadata } from "next";
import { Download, LockKeyhole, QrCode, ShieldCheck } from "lucide-react";
import { PaginaInterna, tarjeta } from "@/components/sar/pagina";
import { Verificador } from "./verificador";

export const metadata: Metadata = { title: "Certificados | Instituto SAR" };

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
      <div>
        <Verificador />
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
          <a href="/plataforma/#administrador" className="mt-4 inline-block font-bold text-marca">Ver cómo funciona →</a>
        </article>
      </div>
    </PaginaInterna>
  );
}
