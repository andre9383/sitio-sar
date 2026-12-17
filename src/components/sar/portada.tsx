"use client";

import { useEffect, useRef, useState } from "react";
import Image from "next/image";
import gsap from "gsap";
import { useGSAP } from "@gsap/react";
import { AnimatePresence, motion, useMotionValue, useReducedMotion, useSpring, useTransform } from "motion/react";
import { MessageCircle } from "lucide-react";
import { curvasDeNivel } from "./curvas";
import { elegirArea } from "./oficios";
import { areaPorId, enlaceWhatsApp, programas, resoluciones, type AreaId } from "@/data/sitio";
import { esAltaResolucion, fotosArea, fotosPortada } from "@/data/fotos";

gsap.registerPlugin(useGSAP);

const caminos = curvasDeNivel();
const INTERVALO = 7000;

// Fondo a pantalla completa: solo fotos con resolución suficiente para verse nítidas.
const fondos = fotosPortada.filter(esAltaResolucion);

// Columna lateral: fotos de los oficios a tamaño reducido, donde las de 500 px se ven nítidas.
const mosaico = (Object.entries(fotosArea) as [AreaId, NonNullable<(typeof fotosArea)[AreaId]>][])
  .filter(([, f]) => !esAltaResolucion(f))
  .map(([area, foto]) => ({ area, foto }));

function Mosaico() {
  const tarjetas = [...mosaico, ...mosaico]; // duplicadas para un bucle continuo
  return (
    <div
      className="relative hidden h-[30rem] overflow-hidden lg:block [mask-image:linear-gradient(to_bottom,transparent,black_6%,black_94%,transparent)]"
      aria-label="Oficios en los que formamos"
    >
      <ul className="animate-[subir_42s_linear_infinite] space-y-4 hover:[animation-play-state:paused] motion-reduce:animate-none">
        {tarjetas.map(({ area, foto }, i) => (
          <li key={`${area}-${i}`} aria-hidden={i >= mosaico.length}>
            <button
              type="button"
              tabIndex={i >= mosaico.length ? -1 : 0}
              onClick={() => elegirArea(area)}
              className="group block w-full overflow-hidden rounded-2xl bg-marca text-left shadow-[0_12px_32px_-12px_rgb(0_0_0/0.55)] ring-1 ring-white/15 transition-transform hover:-translate-y-1"
            >
              <span className="relative block aspect-[3/2]">
                <Image src={foto.src} alt={foto.alt} fill sizes="280px" className="object-cover transition-transform duration-700 group-hover:scale-105" />
              </span>
              <span className="flex items-center justify-between gap-2 bg-profundo px-4 py-3">
                <span className="font-display text-[0.95rem] font-bold text-white">{areaPorId[area].nombre}</span>
                <span className="text-xs font-semibold text-acento">Ver</span>
              </span>
            </button>
          </li>
        ))}
      </ul>
    </div>
  );
}

export function Portada() {
  const raiz = useRef<HTMLElement>(null);
  const reducir = useReducedMotion();
  const [indice, setIndice] = useState(0);

  useEffect(() => {
    if (reducir || fondos.length < 2) return;
    const id = setInterval(() => setIndice((i) => (i + 1) % fondos.length), INTERVALO);
    return () => clearInterval(id);
  }, [reducir]);

  // Interacción: las curvas de nivel y la foto se desplazan en sentidos opuestos siguiendo el puntero.
  const px = useMotionValue(0);
  const py = useMotionValue(0);
  const sx = useSpring(px, { stiffness: 60, damping: 20 });
  const sy = useSpring(py, { stiffness: 60, damping: 20 });
  const curvasX = useTransform(sx, (v) => v * 28);
  const curvasY = useTransform(sy, (v) => v * 18);
  const fotoX = useTransform(sx, (v) => v * -12);
  const fotoY = useTransform(sy, (v) => v * -8);

  const mover = (e: React.PointerEvent) => {
    if (reducir || e.pointerType !== "mouse") return;
    const r = e.currentTarget.getBoundingClientRect();
    px.set((e.clientX - r.left) / r.width - 0.5);
    py.set((e.clientY - r.top) / r.height - 0.5);
  };

  useGSAP(
    () => {
      const mm = gsap.matchMedia();
      mm.add("(prefers-reduced-motion: no-preference)", () => {
        const lineas = gsap.utils.toArray<SVGPathElement>(".curva");
        lineas.forEach((l) => {
          const largo = l.getTotalLength();
          gsap.set(l, { strokeDasharray: largo, strokeDashoffset: largo });
        });
        gsap
          .timeline({ defaults: { ease: "power2.out" } })
          .to(lineas, { strokeDashoffset: 0, duration: 2.4, stagger: 0.05 })
          .from(".aparece", { y: 24, opacity: 0, duration: 0.8, stagger: 0.1 }, 0.3);
      });
    },
    { scope: raiz },
  );

  const foto = fondos[indice];
  const cursos = programas.filter((p) => p.area !== "tecnicos" && p.area !== "mineria").length;

  return (
    <section data-sin-revelar id="inicio" ref={raiz} onPointerMove={mover} className="relative isolate overflow-hidden bg-white text-profundo">
      {/* Capa 1: fotografía en alta resolución con un desplazamiento lento y continuo */}
      <motion.div aria-hidden className="absolute -inset-6 -z-30" style={{ x: fotoX, y: fotoY }}>
        <AnimatePresence initial={false}>
          {foto && (
            <motion.div key={foto.src} className="absolute inset-0" initial={{ opacity: 0 }} animate={{ opacity: 1 }} exit={{ opacity: 0 }} transition={{ duration: 1.4 }}>
              <Image
                src={foto.src}
                alt=""
                fill
                priority
                quality={85}
                sizes="100vw"
                className="animate-[deriva_32s_ease-in-out_infinite_alternate] object-cover motion-reduce:animate-none"
              />
            </motion.div>
          )}
        </AnimatePresence>
      </motion.div>

      {/* Capa 2: velo verde institucional. Es casi sólido donde hay texto y deja ver la foto donde no lo hay. */}
      <div aria-hidden className="absolute inset-0 -z-20 bg-white/90 lg:bg-transparent lg:bg-[linear-gradient(90deg,#ffffff_0%,rgb(255_255_255/0.97)_42%,rgb(255_255_255/0.75)_64%,rgb(255_255_255/0.25)_100%)]" />

      {/* Capa 3: curvas de nivel animadas e interactivas */}
      <motion.svg aria-hidden className="absolute inset-0 -z-10 h-full w-full" viewBox="0 0 1440 720" preserveAspectRatio="xMidYMid slice" style={{ x: curvasX, y: curvasY }}>
        {caminos.map((d, i) => (
          <path key={i} className="curva" d={d} fill="none" stroke="#008d36" strokeOpacity={i % 4 === 3 ? 0.35 : 0.12} strokeWidth={i % 4 === 3 ? 1.6 : 1} />
        ))}
      </motion.svg>

      <div className="mx-auto grid max-w-6xl gap-12 px-4 pt-16 pb-14 sm:px-6 sm:pt-24 sm:pb-20 lg:grid-cols-[1fr_17.5rem] lg:items-center">
        <div>
          <h1 className="aparece max-w-[13ch] text-[clamp(2.8rem,7.2vw,5.6rem)] font-extrabold">
            Formación técnica para trabajar seguro
          </h1>
          <p className="aparece mt-6 max-w-[50ch] text-lg leading-relaxed text-gris sm:text-xl">
            Técnicos laborales, certificación en minería autorizada por el Ministerio de Trabajo y {cursos} cursos de
            seguridad industrial y oficios en Yopal, Ubaté y Duitama.
          </p>
          <div className="aparece mt-9 flex flex-wrap gap-3">
            <a href="#programas" className="inline-flex items-center rounded-full bg-marca px-6 py-3.5 font-bold text-white shadow-[0_10px_28px_-10px_rgb(0_122_47/0.7)] transition-transform hover:-translate-y-0.5">
              Ver programas
            </a>
            <a
              href={enlaceWhatsApp("Hola, quiero información sobre los programas del Instituto SAR.")}
              target="_blank"
              rel="noopener"
              className="inline-flex items-center gap-2 rounded-full border border-profundo/20 bg-white px-6 py-3.5 font-bold text-profundo transition-colors hover:border-marca hover:text-marca"
            >
              <MessageCircle className="size-5" aria-hidden />
              Escribir por WhatsApp
            </a>
            <a href="/campus-virtual/" className="inline-flex items-center rounded-full px-4 py-3.5 font-bold text-marca underline-offset-4 hover:underline">
              Campus virtual →
            </a>
          </div>
        </div>
        <div className="aparece">
          <Mosaico />
        </div>
      </div>

      {/* Credenciales sobre una banda propia, para que nunca dependan de la foto que haya detrás */}
      <div className="border-t border-linea bg-white">
        <dl className="mx-auto grid max-w-6xl gap-x-10 gap-y-5 px-4 py-7 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
          {[
            ["Autorizados por MinTrabajo", "Minería subterránea y a cielo abierto"],
            ["Horarios", "Mañana, tarde y noche, todos los días"],
            ["Sedes", "Yopal, Ubaté y Cucunubá, Paipa y Duitama"],
            ["Licencia de funcionamiento", `${resoluciones.join(" y ")}, Secretaría de Educación de Yopal`],
          ].map(([t, d]) => (
            <div key={t} className="border-l-2 border-marca pl-4">
              <dt className="text-sm font-bold text-marca">{t}</dt>
              <dd className="mt-1 text-[0.95rem] leading-snug text-profundo">{d}</dd>
            </div>
          ))}
        </dl>
      </div>

      {foto && (
        <p className="absolute top-3 right-3 rounded-full bg-profundo/80 px-3 py-1 text-xs text-white/90 backdrop-blur-sm">
          Foto: {foto.autor}, {foto.licencia}
        </p>
      )}
    </section>
  );
}
