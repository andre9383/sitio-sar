import type { Metadata } from "next";
import { PaginaInterna } from "@/components/sar/pagina";
import { catalogo, cursosVirtuales, fotoCurso, idCurso } from "@/data/sitio";

export const metadata: Metadata = { title: "Cursos virtuales y diplomados | Instituto SAR" };

// Cursos que ya tienen contenido en el campus de este prototipo.
const conContenido: Record<string, string> = {
  "gestion-integral-del-riesgo-locativo": "/campus-virtual/",
  "gestion-integral-del-orden-y-aseo": "/campus-virtual/",
  "gestion-de-tareas-de-alto-riesgo": "/campus-virtual/",
  "mejores-practicas-para-el-desarrollo-de-las-inspecciones-de-seguridad": "/campus-virtual/",
};

export default function CursosVirtuales() {
  const areas = Object.entries(catalogo);
  return (
    <PaginaInterna
      etiqueta="Campus virtual SAR"
      titulo="Cursos virtuales y diplomados"
      texto={<>Los {cursosVirtuales.length} cursos del campus original del instituto, por área. Para estudiar, solicita tu cuenta: el instituto la aprueba y te matricula en el curso, de forma individual o por tu empresa.</>}
    >
      <nav aria-label="Áreas" className="flex flex-wrap gap-2">
        {areas.map(([area, cursos]) => (
          <a key={area} href={`#${idCurso(area)}`} className="rounded-full border border-linea bg-white px-4 py-2 text-sm font-semibold hover:border-marca">
            {area} <span className="ml-1 rounded-full bg-marca-claro px-2 text-marca">{cursos.length}</span>
          </a>
        ))}
      </nav>

      {areas.map(([area, cursos]) => (
        <section key={area} id={idCurso(area)} className="scroll-mt-24 pt-12">
          <h2 className="text-3xl font-extrabold">{area}</h2>
          <ul className="mt-5 grid gap-4 md:grid-cols-2">
            {cursos.map((c) => {
              const id = idCurso(c);
              const listo = conContenido[id];
              return (
                <li key={c} id={id} className="flex scroll-mt-24 items-center gap-4 rounded-2xl border border-linea bg-white p-3 pr-4 shadow-sm transition-shadow hover:shadow-md target:ring-2 target:ring-marca">
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src={fotoCurso(c, area)} alt="" width={72} height={72} loading="lazy" className="size-18 shrink-0 rounded-xl object-cover" />
                  <div className="min-w-0 flex-1">
                    <p className="font-display font-bold leading-snug">{c}</p>
                    <p className="text-sm text-gris">{listo ? "Disponible en el campus" : "Contenido en preparación"}</p>
                  </div>
                  <a href={listo ?? "/campus-virtual/"} className="shrink-0 rounded-full border border-linea px-4 py-2 text-sm font-bold hover:border-marca hover:text-marca">
                    {listo ? "Entrar" : "Inscribirme"}
                  </a>
                </li>
              );
            })}
          </ul>
        </section>
      ))}
    </PaginaInterna>
  );
}
