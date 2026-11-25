import { Encabezado } from "@/components/sar/encabezado";
import { Portada } from "@/components/sar/portada";
import { Catalogo } from "@/components/sar/catalogo";
import { Oficios } from "@/components/sar/oficios";
import { Mineria } from "@/components/sar/mineria";
import { BarraMovil, Certificados, Pasos, Pie, Preguntas, Sedes, Virtual } from "@/components/sar/secciones";
import { Desplazamiento } from "@/components/sar/desplazamiento";

export default function Inicio() {
  return (
    <>
      <a href="#programas" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-acento focus:px-4 focus:py-2 focus:text-profundo">
        Saltar a los programas
      </a>
      <Desplazamiento />
      <Encabezado />
      <main>
        <Portada />
        <Oficios />
        <Catalogo />
        <Mineria />
        <Certificados />
        <Pasos />
        <Virtual />
        <Sedes />
        <Preguntas />
      </main>
      <Pie />
      <BarraMovil />
    </>
  );
}
