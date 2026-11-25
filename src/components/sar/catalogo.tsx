"use client";

import { useDeferredValue, useEffect, useMemo, useState } from "react";
import { AnimatePresence, motion, useReducedMotion } from "motion/react";
import Image from "next/image";
import Link from "next/link";
import { ChevronRight, Search } from "lucide-react";
import { fotosArea } from "@/data/fotos";
import { EVENTO_AREA } from "./oficios";
import { areas, enlaceWhatsApp, programas, type AreaId, type Programa } from "@/data/sitio";

const sinTildes = (s: string) =>
  s.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();

const nombreArea = Object.fromEntries(areas.map((a) => [a.id, a.nombre])) as Record<AreaId, string>;

const estiloTipo: Record<Programa["tipo"], string> = {
  "Técnico laboral": "bg-marca text-white",
  "Certificación MinTrabajo": "bg-acento text-profundo",
  Diplomado: "bg-profundo text-white",
  Curso: "bg-secondary text-profundo",
};

export function Fila({ p, mostrarArea }: { p: Programa; mostrarArea: boolean }) {
  const foto = fotosArea[p.area];
  return (
    <Link
      href={`/programas/${p.id}`}
      className={`group grid items-center gap-4 py-4 sm:gap-6 ${
        mostrarArea ? "grid-cols-[64px_1fr] sm:grid-cols-[88px_1fr_auto]" : "grid-cols-1 py-5 sm:grid-cols-[1fr_auto]"
      }`}
    >
      {/* La miniatura solo aporta cuando se mezclan áreas; dentro de un área se repetiría. */}
      {mostrarArea && (
        <span className="relative block aspect-square overflow-hidden rounded-xl bg-marca">
          {foto && (
            <Image src={foto.src} alt="" fill sizes="88px" className="object-cover transition-transform duration-500 group-hover:scale-110" />
          )}
        </span>
      )}
      <span>
        <span className="block font-display text-xl font-bold leading-snug group-hover:text-marca sm:text-[1.35rem]">{p.nombre}</span>
        <span className="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-gris">
          <span className={`rounded-full px-2.5 py-0.5 text-xs font-bold ${estiloTipo[p.tipo]}`}>{p.tipo}</span>
          {p.duracion && <span>{p.duracion}</span>}
          {p.norma && <span>{p.norma}</span>}
          {mostrarArea && <span>{nombreArea[p.area]}</span>}
        </span>
      </span>
      <span className={`inline-flex w-fit items-center gap-1.5 text-sm font-bold text-marca ${mostrarArea ? "col-start-2 sm:col-start-3" : ""}`}>
        Ver programa
        <ChevronRight className="size-4 transition-transform group-hover:translate-x-1" aria-hidden />
      </span>
    </Link>
  );
}

export function Catalogo() {
  const [area, setArea] = useState<AreaId | "todas">("todas");
  const [consulta, setConsulta] = useState("");
  const [expandido, setExpandido] = useState(false);
  const consultaDiferida = useDeferredValue(consulta);
  const reducir = useReducedMotion();

  // La galería de oficios elige un área desde fuera del catálogo.
  useEffect(() => {
    const elegir = (e: Event) => {
      setArea((e as CustomEvent<AreaId>).detail);
      setConsulta("");
    };
    window.addEventListener(EVENTO_AREA, elegir);
    return () => window.removeEventListener(EVENTO_AREA, elegir);
  }, []);

  const visibles = useMemo(() => {
    const q = sinTildes(consultaDiferida.trim());
    return programas.filter(
      (p) =>
        (area === "todas" || p.area === area) &&
        (!q || sinTildes(`${p.nombre} ${p.norma ?? ""} ${nombreArea[p.area]}`).includes(q)),
    );
  }, [area, consultaDiferida]);

  // Sin filtro ni búsqueda se muestra una selección corta para no enterrar el resto de la página.
  const recortar = area === "todas" && !consultaDiferida.trim() && !expandido;
  const listado = recortar ? visibles.slice(0, 8) : visibles;

  const conteo = (id: AreaId) => programas.filter((p) => p.area === id).length;

  return (
    <section id="programas" className="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
      <div className="grid gap-8 lg:grid-cols-[1fr_auto] lg:items-end">
        <div>
          <h2 className="text-[clamp(2rem,4.5vw,3.4rem)] font-extrabold">Programas</h2>
          <p className="mt-3 max-w-[60ch] text-gris">
            Todos los programas presenciales en un solo lugar. Filtra por área o escribe lo que buscas, por ejemplo
            “alturas”, “gas” o “4272”.
          </p>
        </div>
        <label className="relative block w-full lg:w-80">
          <span className="sr-only">Buscar programa</span>
          <Search className="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-gris" aria-hidden />
          <input
            type="search"
            value={consulta}
            onChange={(e) => setConsulta(e.target.value)}
            placeholder="Buscar programa"
            className="h-12 w-full rounded-full border border-linea bg-white pr-4 pl-12 outline-none focus:border-marca"
          />
        </label>
      </div>

      <div role="group" aria-label="Filtrar por área" className="-mx-4 mt-8 flex gap-2 overflow-x-auto px-4 pb-2 sm:mx-0 sm:flex-wrap sm:px-0">
        {[{ id: "todas" as const, nombre: "Todas las áreas" }, ...areas].map((a) => {
          const activo = area === a.id;
          return (
            <button
              key={a.id}
              type="button"
              aria-pressed={activo}
              onClick={() => setArea(a.id)}
              className={`shrink-0 rounded-full border px-4 py-2 text-sm transition-colors ${
                activo ? "border-marca bg-marca text-white" : "border-linea bg-white text-profundo hover:border-marca"
              }`}
            >
              {a.nombre}
              <span className={`ml-2 tabular-nums ${activo ? "text-white" : "text-gris"}`}>
                {a.id === "todas" ? programas.length : conteo(a.id)}
              </span>
            </button>
          );
        })}
      </div>

      <p aria-live="polite" className="mt-6 text-sm text-gris">
        {visibles.length === 1 ? "1 programa" : `${visibles.length} programas`}
      </p>

      <ul className="mt-3 border-t border-profundo/15">
        <AnimatePresence initial={false} mode="popLayout">
          {listado.map((p) => (
            <motion.li
              key={p.id}
              layout={!reducir}
              initial={reducir ? false : { opacity: 0, y: 8 }}
              animate={{ opacity: 1, y: 0 }}
              exit={reducir ? undefined : { opacity: 0, transition: { duration: 0.12 } }}
              transition={{ type: "spring", stiffness: 420, damping: 36 }}
              className="border-b border-profundo/15"
            >
              <Fila p={p} mostrarArea={area === "todas"} />
            </motion.li>
          ))}
        </AnimatePresence>
      </ul>

      {recortar && (
        <button
          type="button"
          onClick={() => setExpandido(true)}
          className="mt-6 w-full rounded-full border-2 border-profundo py-3.5 font-bold transition-colors hover:bg-profundo hover:text-white sm:w-auto sm:px-8"
        >
          Ver los {visibles.length} programas
        </button>
      )}

      {visibles.length === 0 && (
        <div className="mt-8 rounded-2xl bg-white p-8">
          <p className="font-bold">No encontramos “{consulta}” en esta área.</p>
          <p className="mt-1 text-gris">Prueba con otra palabra o pregúntanos directamente por WhatsApp.</p>
          <div className="mt-5 flex flex-wrap gap-3">
            <button type="button" onClick={() => { setConsulta(""); setArea("todas"); }} className="rounded-full border border-profundo/25 px-5 py-2.5 font-bold">
              Ver todos los programas
            </button>
            <a href={enlaceWhatsApp(`Hola, busco formación en: ${consulta}.`)} target="_blank" rel="noopener" className="rounded-full bg-acento px-5 py-2.5 font-bold text-profundo">
              Preguntar por WhatsApp
            </a>
          </div>
        </div>
      )}
    </section>
  );
}
