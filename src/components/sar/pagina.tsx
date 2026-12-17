import { Encabezado } from "./encabezado";
import { BarraMovil, Pie } from "./secciones";

/** Estructura común de las páginas internas: encabezado, título con fondo blanco y pie. */
export function PaginaInterna({
  etiqueta,
  titulo,
  texto,
  children,
  ancho = "max-w-6xl",
}: {
  etiqueta: string;
  titulo: string;
  texto?: React.ReactNode;
  children: React.ReactNode;
  ancho?: string;
}) {
  return (
    <>
      <Encabezado />
      <main>
        <section data-sin-revelar className="relative overflow-hidden border-b border-linea bg-white">
          <div aria-hidden className="pointer-events-none absolute -top-32 right-[-10%] size-[28rem] rounded-full bg-marca-claro/60 blur-3xl flotar" />
          <div className={`entrada relative mx-auto ${ancho} px-4 py-14 sm:px-6 sm:py-20`}>
            <p className="flex items-center gap-3 text-xs font-bold tracking-[0.18em] text-marca uppercase">
              <span className="trazo h-0.5 w-8 bg-marca" aria-hidden />
              {etiqueta}
            </p>
            <h1 className="mt-3 text-[clamp(2.4rem,6vw,4.2rem)] font-extrabold">{titulo}</h1>
            {texto ? <div className="mt-4 max-w-[62ch] text-lg text-gris">{texto}</div> : null}
          </div>
        </section>
        <div className={`mx-auto ${ancho} px-4 py-14 sm:px-6`}>{children}</div>
      </main>
      <Pie />
      <BarraMovil />
    </>
  );
}

export const tarjeta = "tarjeta-viva rounded-3xl border border-linea bg-white p-6 shadow-[0_20px_60px_-35px_rgb(13_58_33/0.35)] sm:p-8";
export const campo = "w-full rounded-xl border border-linea bg-white px-4 py-3 outline-none focus:border-marca focus:ring-2 focus:ring-marca/20";
export const botonPrimario = "inline-flex items-center justify-center gap-2 rounded-full bg-marca px-7 py-3.5 font-bold text-white transition-transform hover:-translate-y-0.5";
