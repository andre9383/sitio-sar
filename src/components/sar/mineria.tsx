"use client";

import { useState } from "react";
import { motion } from "motion/react";
import { enlaceWhatsApp } from "@/data/sitio";

const modalidades = {
  cielo: {
    nombre: "Minería a cielo abierto",
    norma: "Decreto 539 de 2022",
    texto: "Para quienes trabajan en tajos, canteras y frentes de explotación en superficie.",
  },
  subterranea: {
    nombre: "Minería subterránea",
    norma: "Decreto 944 de 2022",
    texto: "Para quienes trabajan en socavones, túneles y galerías bajo tierra.",
  },
} as const;

type Modalidad = keyof typeof modalidades;

const niveles = [
  { nombre: "Básico", horas: 16, para: "Personal administrativo y operarios" },
  { nombre: "Avanzado", horas: 40, para: "Personal operativo y profesional" },
];

// Corte geológico: capas del terreno, un tajo escalonado (cielo abierto) y un pozo con galerías (subterránea).
function Corte({ activa }: { activa: Modalidad }) {
  const capas = [
    { y: 92, h: 34, c: "#b9a67e" },
    { y: 126, h: 58, c: "#9c8a68" },
    { y: 184, h: 70, c: "#76715f" },
    { y: 254, h: 80, c: "#565b51" },
    { y: 334, h: 96, c: "#3b4640" },
  ];
  const opacidad = (m: Modalidad) => (activa === m ? 1 : 0.28);

  return (
    <svg viewBox="0 0 600 430" className="h-auto w-full" role="img" aria-label={`Corte del terreno. Resaltado: ${modalidades[activa].nombre}.`}>
      {capas.map((c) => (
        <rect key={c.y} x="0" y={c.y} width="600" height={c.h} fill={c.c} />
      ))}
      {/* Línea de superficie */}
      <path d="M0,92 H600" stroke="#22302a" strokeWidth="2" />

      {/* Tajo a cielo abierto: bancos escalonados recortados en el terreno */}
      <motion.g animate={{ opacity: opacidad("cielo") }} transition={{ duration: 0.35 }}>
        <path
          d="M30,92 L60,92 L60,122 L90,122 L90,152 L120,152 L120,182 L210,182 L210,152 L240,152 L240,122 L270,122 L270,92 L300,92 Z"
          fill="#eef1eb"
          stroke={activa === "cielo" ? "#7cc68d" : "#22302a"}
          strokeWidth="3"
          strokeLinejoin="round"
        />
        <rect x="140" y="166" width="34" height="14" rx="3" fill="#7cc68d" />
        <circle cx="148" cy="182" r="4" fill="#22302a" />
        <circle cx="168" cy="182" r="4" fill="#22302a" />
      </motion.g>

      {/* Mina subterránea: bocamina, pozo y dos niveles de galerías */}
      <motion.g animate={{ opacity: opacidad("subterranea") }} transition={{ duration: 0.35 }}>
        <g fill="#1b2420" stroke={activa === "subterranea" ? "#7cc68d" : "#1b2420"} strokeWidth="3" strokeLinejoin="round">
          <path d="M408,92 L408,388 L560,388 L560,366 L434,366 L434,282 L540,282 L540,260 L434,260 L434,92 Z" />
        </g>
        <path d="M398,92 L398,70 L444,70 L444,92" fill="none" stroke="#22302a" strokeWidth="4" />
        <circle cx="500" cy="271" r="5" fill="#7cc68d" />
        <circle cx="520" cy="377" r="5" fill="#7cc68d" />
      </motion.g>
    </svg>
  );
}

export function Mineria() {
  const [activa, setActiva] = useState<Modalidad>("subterranea");
  const m = modalidades[activa];

  return (
    <section id="mineria" className="bg-white">
      <div className="mx-auto grid max-w-6xl gap-12 px-4 py-20 sm:px-6 sm:py-28 lg:grid-cols-[1.05fr_1fr] lg:items-center">
        <div>
          <h2 className="text-[clamp(2rem,4.5vw,3.4rem)] font-extrabold">Certificación en minería</h2>
          <p className="mt-4 max-w-[56ch] text-gris">
            Somos el primer instituto técnico en Colombia autorizado por el Ministerio de Trabajo como oferente de
            formación en minería subterránea y a cielo abierto. Elige tu modalidad para ver los niveles.
          </p>

          <div role="tablist" aria-label="Modalidad de minería" className="mt-8 inline-flex rounded-full bg-fondo p-1">
            {(Object.keys(modalidades) as Modalidad[]).map((k) => (
              <button
                key={k}
                role="tab"
                type="button"
                aria-selected={activa === k}
                aria-controls="panel-mineria"
                onClick={() => setActiva(k)}
                className="relative rounded-full px-5 py-2.5 text-sm font-bold"
              >
                {activa === k && (
                  <motion.span layoutId="pestana-mineria" className="absolute inset-0 rounded-full bg-profundo" transition={{ type: "spring", stiffness: 500, damping: 38 }} />
                )}
                <span className={`relative ${activa === k ? "text-white" : "text-profundo"}`}>
                  {k === "cielo" ? "Cielo abierto" : "Subterránea"}
                </span>
              </button>
            ))}
          </div>

          <div id="panel-mineria" role="tabpanel" className="mt-8">
            <p className="font-display text-2xl font-bold">{m.nombre}</p>
            <p className="mt-1 text-gris">
              {m.norma}. {m.texto}
            </p>
            <ul className="mt-6 grid gap-4 sm:grid-cols-2">
              {niveles.map((n) => (
                <li key={n.nombre} className="border-l-4 border-acento bg-fondo py-4 pr-4 pl-5">
                  <p className="font-display text-4xl font-extrabold tabular-nums">
                    {n.horas}
                    <span className="ml-1 text-lg font-bold">horas</span>
                  </p>
                  <p className="mt-1 font-bold">Nivel {n.nombre.toLowerCase()}</p>
                  <p className="text-sm text-gris">{n.para}</p>
                </li>
              ))}
            </ul>
            <a
              href={enlaceWhatsApp(`Hola, quiero certificarme en ${m.nombre.toLowerCase()}. ¿Cuándo es el próximo grupo?`)}
              target="_blank"
              rel="noopener"
              className="mt-8 inline-flex rounded-full bg-acento px-6 py-3.5 font-bold text-profundo"
            >
              Consultar próximas fechas
            </a>
          </div>
        </div>

        <figure className="overflow-hidden rounded-3xl bg-fondo">
          <Corte activa={activa} />
          <figcaption className="flex justify-between px-5 py-3 text-sm text-gris">
            <span>Superficie: cielo abierto</span>
            <span>Bajo tierra: subterránea</span>
          </figcaption>
        </figure>
      </div>
    </section>
  );
}
