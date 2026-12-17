import type { Metadata } from "next";
import Link from "next/link";
import { CheckCircle2 } from "lucide-react";
import { PaginaInterna, botonPrimario } from "@/components/sar/pagina";
import { Radicado } from "./radicado";

export const metadata: Metadata = { title: "Mensaje recibido | Instituto SAR" };

export default function Gracias() {
  return (
    <PaginaInterna etiqueta="Recibido" titulo="Gracias, recibimos tu mensaje" ancho="max-w-3xl">
      <div className="flex gap-4 rounded-3xl border border-linea bg-white p-8">
        <CheckCircle2 className="size-10 shrink-0 text-marca" aria-hidden />
        <div>
          <Radicado />
          <p className="mt-2 text-gris">Te responderemos al correo que escribiste. Si es urgente, escríbenos por WhatsApp.</p>
          <Link href="/" className={`${botonPrimario} mt-6`}>Volver al inicio</Link>
        </div>
      </div>
    </PaginaInterna>
  );
}
