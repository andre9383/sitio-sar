import type { Metadata } from "next";
import { Download, LockKeyhole, QrCode } from "lucide-react";
import { PaginaInterna, tarjeta } from "@/components/sar/pagina";
import { Verificador } from "./verificador";

export const metadata: Metadata = { title: "Certificados | Instituto SAR" };

export default function Certificados() {
  return (
    <PaginaInterna
      etiqueta="Verificación en línea"
      titulo="Certificados"
      texto="Escanea el código QR del certificado o escribe su código para comprobar que es auténtico y está vigente."
    >
      <div className="grid gap-10 lg:grid-cols-[1.3fr_1fr]">
        <Verificador />
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src="/plataforma/15b-certificado-pdf.jpg" alt="Ejemplo del certificado en el formato institucional con código QR" className="w-full rounded-2xl border border-linea shadow-lg" />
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
