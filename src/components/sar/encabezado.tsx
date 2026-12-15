"use client";

import Image from "next/image";
import Link from "next/link";
import { GraduationCap, Menu, MessageCircle } from "lucide-react";
import { Sheet, SheetClose, SheetContent, SheetTitle, SheetTrigger } from "@/components/ui/sheet";
import { enlaceWhatsApp } from "@/data/sitio";

// Mismas pestañas del sitio actual (institutosar.edu.co).
const navegacion = [
  { href: "/institucion/", texto: "Institución" },
  { href: "/#programas", texto: "Carreras técnicas" },
  { href: "/cursos-virtuales/", texto: "Cursos y diplomados" },
  { href: "/certificados/", texto: "Certificados" },
  { href: "/pqrsd/", texto: "PQRSD" },
  { href: "/contactanos/", texto: "Contáctanos" },
];

export function Marca({ claro = false }: { claro?: boolean }) {
  return (
    <Link href="/" className="block shrink-0" aria-label="Ingeniería & Servicios SAR, inicio">
      <Image
        src={claro ? "/marca/logo-sar-blanco.png" : "/marca/logo-sar.png"}
        alt="Ingeniería & Servicios SAR"
        width={342}
        height={147}
        priority
        className="h-11 w-auto"
      />
    </Link>
  );
}

export function Encabezado() {
  return (
    <header className="sticky top-0 z-40 border-b border-linea/70 bg-white/90 backdrop-blur-md">
      <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
        <Marca />

        <nav aria-label="Principal" className="hidden lg:block">
          <ul className="flex gap-5 whitespace-nowrap text-[0.95rem] xl:gap-6">
            {navegacion.map((n) => (
              <li key={n.href}>
                <a href={n.href} className="font-semibold text-profundo/80 transition-colors hover:text-marca">
                  {n.texto}
                </a>
              </li>
            ))}
          </ul>
        </nav>

        <div className="flex items-center gap-2">
          <a
            href="/campus-virtual/"
            className="inline-flex items-center gap-2 rounded-full bg-marca px-4 py-2 text-sm font-bold text-white transition-transform hover:-translate-y-0.5"
          >
            <GraduationCap className="size-4" aria-hidden />
            Campus
          </a>
          <a
            href={enlaceWhatsApp("Hola, quiero información sobre los programas del Instituto SAR.")}
            target="_blank"
            rel="noopener"
            className="hidden items-center gap-2 rounded-full border border-linea bg-white px-4 py-2 text-sm font-bold text-profundo transition-transform hover:-translate-y-0.5 2xl:inline-flex"
          >
            <MessageCircle className="size-4" aria-hidden />
            WhatsApp
          </a>

          <Sheet>
            <SheetTrigger
              className="inline-flex size-11 items-center justify-center rounded-full text-profundo hover:bg-marca-claro lg:hidden"
              aria-label="Abrir menú"
            >
              <Menu className="size-6" aria-hidden />
            </SheetTrigger>
            <SheetContent side="right" className="w-[85vw] max-w-sm bg-fondo p-6">
              <SheetTitle className="font-display text-2xl">Menú</SheetTitle>
              <nav aria-label="Móvil" className="mt-6">
                <ul className="flex flex-col">
                  {[...navegacion, { href: "/campus-virtual/", texto: "Campus virtual" }, { href: "/plataforma/", texto: "Plataforma WordPress" }].map((n) => (
                    <li key={n.href} className="border-b border-linea">
                      <SheetClose asChild>
                        <a href={n.href} className="block py-4 text-lg">
                          {n.texto}
                        </a>
                      </SheetClose>
                    </li>
                  ))}
                </ul>
              </nav>
            </SheetContent>
          </Sheet>
        </div>
      </div>
    </header>
  );
}
