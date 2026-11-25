"use client";

import Image from "next/image";
import { motion, useReducedMotion } from "motion/react";
import { areas, programas, type AreaId } from "@/data/sitio";
import { esAltaResolucion, fotosArea } from "@/data/fotos";
import { curvasDeNivel } from "./curvas";

// Fondo para las áreas que aún no tienen fotografía propia.
const curvasMosaico = curvasDeNivel({ cx: 520, cy: 260, niveles: 9, paso: 40 });

export const EVENTO_AREA = "sar:area";

export function elegirArea(id: AreaId) {
  window.dispatchEvent(new CustomEvent(EVENTO_AREA, { detail: id }));
  document.getElementById("programas")?.scrollIntoView({ behavior: "smooth", block: "start" });
}

// Galería de oficios: cada recuadro filtra el catálogo por su área.
// Solo una foto en alta resolución ocupa el recuadro grande; las demás van en recuadros pequeños, donde se ven nítidas.
export function Oficios() {
  const reducir = useReducedMotion();

  return (
    <section aria-labelledby="t-oficios" className="bg-profundo py-20 text-white sm:py-24">
      <div className="mx-auto max-w-6xl px-4 sm:px-6">
        <h2 id="t-oficios" className="text-[clamp(1.9rem,3.8vw,3rem)] font-extrabold">
          ¿En qué quieres formarte?
        </h2>
        <p className="mt-2 max-w-[60ch] text-white/90">Elige un área para ver sus programas.</p>

        <ul className="mt-10 grid grid-flow-dense auto-rows-[190px] grid-cols-2 gap-3 sm:auto-rows-[220px] md:grid-cols-4">
          {areas.map((a, i) => {
            const foto = fotosArea[a.id];
            const n = programas.filter((p) => p.area === a.id).length;
            const grande = esAltaResolucion(foto);
            return (
              <motion.li
                key={a.id}
                className={grande ? "col-span-2 md:row-span-2" : ""}
                initial={reducir ? false : { opacity: 0, y: 20 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true, margin: "-60px" }}
                transition={{ duration: 0.5, delay: (i % 4) * 0.06 }}
              >
                <button
                  type="button"
                  onClick={() => elegirArea(a.id)}
                  className="group relative block h-full w-full overflow-hidden rounded-2xl bg-marca text-left ring-1 ring-white/10 transition-shadow hover:shadow-[0_18px_40px_-16px_rgb(0_0_0/0.7)]"
                >
                  {foto ? (
                    <Image
                      src={foto.src}
                      alt={foto.alt}
                      fill
                      quality={85}
                      sizes={grande ? "(min-width: 768px) 560px, 100vw" : "(min-width: 768px) 280px, 50vw"}
                      className="object-cover transition-transform duration-700 ease-out group-hover:scale-105 motion-reduce:transition-none"
                    />
                  ) : (
                    <svg aria-hidden viewBox="0 0 720 480" preserveAspectRatio="xMidYMid slice" className="absolute inset-0 h-full w-full transition-transform duration-700 group-hover:scale-110">
                      {curvasMosaico.map((d, j) => (
                        <path key={j} d={d} fill="none" stroke="#7cc68d" strokeOpacity={j % 3 === 2 ? 0.7 : 0.35} strokeWidth="1.5" />
                      ))}
                    </svg>
                  )}
                  {/* Degradado casi sólido detrás del texto para que se lea sobre cualquier foto */}
                  <span aria-hidden className="absolute inset-x-0 bottom-0 h-3/4 bg-[linear-gradient(to_top,#0d3a21_0%,rgb(13_58_33/0.92)_38%,rgb(13_58_33/0.55)_68%,transparent_100%)]" />
                  <span className="absolute inset-x-0 bottom-0 p-4 sm:p-5">
                    <span className={`sombra-texto block font-display font-bold leading-tight text-white ${grande ? "text-2xl sm:text-3xl" : "text-lg sm:text-xl"}`}>
                      {a.nombre}
                    </span>
                    <span className="mt-1 block text-sm font-semibold text-acento">
                      {n === 1 ? "1 programa" : `${n} programas`}
                    </span>
                    {grande && <span className="mt-2 hidden max-w-[42ch] text-sm text-white sm:block">{a.descripcion}</span>}
                  </span>
                </button>
              </motion.li>
            );
          })}
        </ul>
      </div>
    </section>
  );
}
