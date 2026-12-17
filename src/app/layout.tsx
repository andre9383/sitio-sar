import type { Metadata, Viewport } from "next";
import { Barlow, Open_Sans } from "next/font/google";
import { contacto, sedes } from "@/data/sitio";
import { Revelar } from "@/components/sar/revelar";
import "./globals.css";

// Tipografías institucionales del sitio actual: Barlow (títulos) y Open Sans (texto).
const titular = Barlow({
  variable: "--font-titular",
  subsets: ["latin"],
  weight: ["500", "600", "700", "800"],
  display: "swap",
});

const texto = Open_Sans({
  variable: "--font-texto",
  subsets: ["latin"],
  display: "swap",
});

export const metadata: Metadata = {
  title: "Instituto SAR | Formación técnica en minería, SST y oficios en Yopal, Ubaté y Duitama",
  description:
    "Técnicos laborales, certificación en minería subterránea y a cielo abierto autorizada por MinTrabajo, trabajo en alturas y más de 30 cursos. Horarios de mañana, tarde y noche.",
  // Prototipo de rediseño: no debe aparecer en buscadores ni confundirse con el sitio oficial.
  robots: { index: false, follow: false, nocache: true, googleBot: { index: false, follow: false } },
  openGraph: {
    title: "Instituto SAR — Formación técnica para trabajar seguro",
    description: "Certificación en minería autorizada por MinTrabajo, técnicos laborales y cursos de seguridad industrial.",
    locale: "es_CO",
    type: "website",
  },
};

// Sin bloquear el zoom: el sitio actual usa maximum-scale=1 y user-scalable=0 (falla WCAG 1.4.4).
export const viewport: Viewport = {
  width: "device-width",
  initialScale: 1,
  themeColor: "#008d36",
};

const datosEstructurados = {
  "@context": "https://schema.org",
  "@type": "EducationalOrganization",
  name: "Ingeniería & Servicios SAR — Instituto SAR",
  url: "https://www.institutosar.edu.co/",
  email: contacto.correo,
  telephone: "+57 316 618 8769",
  address: sedes.map((s) => ({
    "@type": "PostalAddress",
    addressLocality: s.ciudad,
    addressRegion: s.region,
    addressCountry: "CO",
    ...(s.principal ? { streetAddress: s.direccion } : {}),
  })),
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="es-CO" className={`${titular.variable} ${texto.variable} antialiased`}>
      <body className="min-h-dvh">
        <script
          type="application/ld+json"
          dangerouslySetInnerHTML={{ __html: JSON.stringify(datosEstructurados) }}
        />
        <div role="note" className="bg-acento px-4 py-2 text-center text-sm font-semibold text-profundo">
          Prototipo de rediseño, no es el sitio oficial del Instituto SAR. Sitio oficial:{" "}
          <a href="https://www.institutosar.edu.co/" className="underline underline-offset-2">institutosar.edu.co</a>
        </div>
        {children}
        <Revelar />
      </body>
    </html>
  );
}
