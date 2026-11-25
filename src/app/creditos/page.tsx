import type { Metadata } from "next";
import { Encabezado } from "@/components/sar/encabezado";
import { Pie } from "@/components/sar/secciones";
import { fotosArea, fotosPortada, type Foto } from "@/data/fotos";

export const metadata: Metadata = { title: "Créditos de fotografías | Instituto SAR" };

export default function Creditos() {
  const unicas = new Map<string, Foto>();
  [...fotosPortada, ...Object.values(fotosArea)].forEach((f) => f && unicas.set(f.src, f));

  return (
    <>
      <Encabezado />
      <main className="mx-auto max-w-3xl px-4 py-16 sm:px-6">
        <h1 className="text-4xl font-extrabold sm:text-5xl">Créditos de fotografías</h1>
        <p className="mt-4 text-gris">
          Las fotografías de este sitio provienen de Wikimedia Commons y se usan según sus licencias libres. Se
          reemplazarán por fotografías propias del instituto.
        </p>
        <ul className="mt-10 divide-y divide-linea border-y border-linea">
          {[...unicas.values()].map((f) => (
            <li key={f.src} className="py-4">
              <p className="font-semibold">{f.alt}</p>
              <p className="text-sm text-gris">
                {f.autor}, {f.licencia}.{" "}
                <a href={f.fuente} className="text-marca underline underline-offset-2" target="_blank" rel="noopener">
                  Ver original
                </a>
              </p>
            </li>
          ))}
        </ul>
      </main>
      <Pie />
    </>
  );
}
