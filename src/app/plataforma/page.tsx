import type { Metadata } from "next";
import { BookOpen, Download, FileSpreadsheet, FileText, GitBranch, Package, Palette, Smartphone } from "lucide-react";
import { PaginaInterna, botonPrimario, tarjeta } from "@/components/sar/pagina";

export const metadata: Metadata = { title: "Plataforma WordPress y descargas | Instituto SAR" };

const repo = "https://github.com/andre9383/sitio-sar";

const descargas = [
  { icono: Package, titulo: "Plugin SAR Plataforma 3.1", texto: "Campus, radicados MinTrabajo, municipios, API para la app, cursos, evaluaciones, talleres, certificados con QR, carga desde Excel y seguridad.", archivo: "/descargas/sar-plataforma.zip" },
  { icono: Palette, titulo: "Tema SAR Moderno 2.1", texto: "Página principal blanca con las pestañas del instituto, PQRSD y Contáctanos.", archivo: "/descargas/sar-moderno.zip" },
  { icono: BookOpen, titulo: "Manual completo (PDF)", texto: "Instalación paso a paso, uso del panel y solución de errores, con capturas.", archivo: "/descargas/MANUAL-COMPLETO-PLATAFORMA-SAR.pdf" },
  { icono: FileText, titulo: "Así queda cada cosa (PDF)", texto: "22 páginas con capturas reales de cada pantalla.", archivo: "/descargas/EJEMPLOS-ASI-QUEDA-CADA-COSA.pdf" },
  { icono: BookOpen, titulo: "Manual 3.1: radicados y app (PDF)", texto: "Actualizar el plugin, radicados MinTrabajo, municipios y la app Android del administrador.", archivo: "/descargas/MANUAL-SAR-3.1-RADICADOS-Y-APP.pdf" },
  { icono: FileSpreadsheet, titulo: "Plantilla de Excel", texto: "Para cargar muchos certificados a la vez.", archivo: "/descargas/plantilla-carga-certificados.xlsx" },
  { icono: FileText, titulo: "Guía de instalación", texto: "La versión corta de la instalación.", archivo: "/descargas/GUIA-INSTALACION.md" },
];

const grupos: { id: string; titulo: string; texto: string; fotos: [string, string][] }[] = [
  {
    id: "alumno",
    titulo: "Lo que ve el alumno",
    texto: "Ingresa con su documento y la contraseña que aprueba el instituto. Ve solo los cursos en los que está inscrito, avanza por lecturas, videos, evaluaciones y talleres, y descarga su certificado cuando el administrador lo aprueba.",
    fotos: [
      ["07-campus-ingreso", "Ingreso al campus, con el recuadro «Ingreso administrador»"],
      ["09-catalogo", "Catálogo con los 50 cursos del campus original"],
      ["10-mis-cursos", "Mis cursos"],
      ["12-leccion", "Lección con su temario"],
      ["12b-evaluacion", "Evaluación calificada en el servidor"],
      ["13-mis-certificados", "Mis certificados: descarga del PDF"],
    ],
  },
  {
    id: "certificado",
    titulo: "Certificado institucional y QR",
    texto: "El certificado conserva exactamente el formato oficial: diseño, logos, firmas y colores. Solo cambian los datos de los recuadros amarillos, que llena el administrador. El QR abre la verificación.",
    fotos: [
      ["15b-certificado-pdf", "Certificado en el formato institucional"],
      ["14-verificacion", "Verificación al escanear el QR"],
    ],
  },
  {
    id: "administrador",
    titulo: "Ingreso del administrador",
    texto: "Desde «Ingreso administrador» se entra al panel de WordPress. Allí se aprueban cuentas, se matricula por persona o por empresa, se crean y modifican cursos, y se crean, modifican, aprueban o anulan certificados y diplomas, uno a uno o desde Excel.",
    fotos: [
      ["16-admin-certificados", "Lista de certificados y diplomas"],
      ["17c", "Modificar los datos de un certificado"],
      ["15-admin-resumen", "Resumen del campus"],
      ["19-admin-estudiantes", "Aprobar y matricular estudiantes"],
      ["18-admin-carga-excel", "Carga masiva desde Excel"],
      ["22-admin-evaluacion-c", "Constructor de evaluaciones"],
    ],
  },
];

export default function Plataforma() {
  return (
    <PaginaInterna
      etiqueta="Para el instituto"
      titulo="Plataforma WordPress"
      texto="Pruebe aquí el campus completo antes de instalarlo. La versión definitiva se instala en el hosting de WordPress con el plugin y el tema de abajo."
    >
      <section className="mb-14 rounded-3xl border-2 border-marca bg-white p-7 shadow-sm" aria-labelledby="t-probar">
        <p className="text-xs font-bold tracking-[0.16em] text-marca uppercase">Prototipo funcional</p>
        <h2 id="t-probar" className="mt-1 text-3xl font-extrabold">Pruebe el campus y los certificados</h2>
        <p className="mt-3 max-w-3xl text-gris">Ingreso con usuario y contraseña, aprobación de cuentas, cursos con lecturas, videos, evaluaciones y talleres, panel del administrador, carga desde Excel y generación del certificado institucional con QR. Los datos son de demostración.</p>
        <div className="mt-5 grid gap-3 text-sm sm:grid-cols-2 lg:max-w-2xl">
          <p className="rounded-xl bg-fondo px-4 py-3"><b>Administrador:</b> admin · SarAdmin2026</p>
          <p className="rounded-xl bg-fondo px-4 py-3"><b>Estudiante:</b> 1000000001 · Estudiante2026</p>
        </div>
        <a href="/campus-virtual/" className={`${botonPrimario} mt-6`}>Abrir el campus de pruebas</a>
      </section>
      <section className="mb-14 rounded-3xl border border-border bg-white p-7 shadow-sm" aria-labelledby="t-app">
        <p className="text-xs font-bold tracking-[0.16em] text-marca uppercase">Nuevo · versión 3.1</p>
        <h2 id="t-app" className="mt-1 flex items-center gap-3 text-3xl font-extrabold"><Smartphone className="size-8 text-marca" aria-hidden /> App Android del administrador</h2>
        <p className="mt-3 max-w-3xl text-gris">Diligencie certificados desde el celular, genere los códigos de aprobación, apruebe estudiantes y descargue el PDF. El radicado del Ministerio de Trabajo se elige solo según el tipo de curso y el departamento (alturas: Yopal; minería subterránea: Ubaté para Cundinamarca y Socotá para Boyacá; cielo abierto: Paipa para Boyacá). La app pide la dirección de su hosting y la guarda; se puede cambiar cuando quiera.</p>
        <p className="mt-3 rounded-xl bg-fondo px-4 py-3 text-sm lg:max-w-2xl">Para probarla aquí escriba <b>demo</b> como dirección. Usuario <b>admin</b> · contraseña <b>demo1234</b>.</p>
        <div className="mt-6 flex flex-wrap gap-3">
          <a href="/app-administrador/" className={botonPrimario}>Probar la app en el navegador</a>
          <a href={`${repo}/releases/latest/download/SAR-Administrador.apk`} className="inline-flex items-center gap-2 rounded-full border-2 border-marca px-6 py-3 font-bold text-marca"><Download className="size-4" aria-hidden /> Descargar el APK</a>
        </div>
      </section>
      <section aria-labelledby="t-descargas">
        <h2 id="t-descargas" className="text-3xl font-extrabold">Descargas</h2>
        <ul className="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
          {descargas.map(({ icono: Icono, titulo, texto, archivo }) => (
            <li key={archivo} className={`${tarjeta} flex flex-col`}>
              <Icono className="size-8 text-marca" aria-hidden />
              <h3 className="mt-4 text-xl font-extrabold">{titulo}</h3>
              <p className="mt-2 flex-1 text-gris">{texto}</p>
              <a href={archivo} download className="mt-5 inline-flex items-center gap-2 font-bold text-marca"><Download className="size-4" aria-hidden /> Descargar</a>
            </li>
          ))}
        </ul>
        <a href={repo} target="_blank" rel="noopener" className={`${botonPrimario} mt-8`}>
          <GitBranch className="size-4" aria-hidden /> Ver el código en GitHub
        </a>
      </section>

      <section className={`mt-16 ${tarjeta}`}>
        <h2 className="text-3xl font-extrabold">Instalación en 5 pasos</h2>
        <ol className="mt-5 list-decimal space-y-2 pl-5 text-gris">
          <li>Haga una copia de seguridad del sitio actual.</li>
          <li>En WordPress: Apariencia › Temas › Añadir nuevo › Subir tema, y suba <b>sar-moderno.zip</b>. Actívelo.</li>
          <li>Plugins › Añadir nuevo › Subir plugin, y suba <b>sar-plataforma.zip</b>. Actívelo: crea el campus, la verificación y publica los 50 cursos.</li>
          <li>Ajustes › Enlaces permanentes › Guardar, para activar las direcciones nuevas.</li>
          <li>En Campus SAR › Ajustes revise los datos del instituto y haga la prueba del manual.</li>
        </ol>
      </section>

      {grupos.map((g) => (
        <section key={g.id} id={g.id} className="scroll-mt-24 pt-16">
          <h2 className="text-3xl font-extrabold">{g.titulo}</h2>
          <p className="mt-3 max-w-[70ch] text-gris">{g.texto}</p>
          <div className="mt-6 grid gap-6 md:grid-cols-2">
            {g.fotos.map(([f, pie]) => (
              <figure key={f} className="overflow-hidden rounded-2xl border border-linea bg-white shadow-sm">
                <a href={`/plataforma/${f}.jpg`} target="_blank" rel="noopener">
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src={`/plataforma/${f}.jpg`} alt={pie} loading="lazy" className="aspect-[16/10] w-full object-cover object-top" />
                </a>
                <figcaption className="border-t border-linea px-4 py-3 text-sm font-semibold">{pie}</figcaption>
              </figure>
            ))}
          </div>
        </section>
      ))}
    </PaginaInterna>
  );
}
