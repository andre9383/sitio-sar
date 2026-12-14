"use client";

import { useEffect, useState } from "react";
import { CheckCircle2, Search, XCircle } from "lucide-react";
import { botonPrimario, campo } from "@/components/sar/pagina";

// Prototipo estático: no hay base de datos. Solo responde el certificado de ejemplo.
// En la plataforma WordPress (plugin sar-plataforma) esta consulta se hace contra la tabla de certificados.
const ejemplo = {
  codigo: "SAR10000",
  nombre: "MARÍA PÉREZ GÓMEZ (ejemplo)",
  documento: "CC ••••••5678",
  curso: "AVANZADO TRABAJO EN ALTURAS 4273 · 40 horas",
  programa: "TRABAJO EN ALTURAS",
  activacion: "14-12-2026",
  vence: "14-12-2027",
  empresa: "Constructora Prueba SAS",
};

export function Verificador() {
  const [codigo, setCodigo] = useState("");
  const [buscado, setBuscado] = useState("");

  useEffect(() => {
    // El QR del certificado abre /certificados/?codigo=SAR10000
    const c = new URLSearchParams(window.location.search).get("codigo") ?? "";
    if (c) {
      // eslint-disable-next-line react-hooks/set-state-in-effect
      setCodigo(c);
      setBuscado(c.trim().toUpperCase());
    }
  }, []);

  const encontrado = buscado === ejemplo.codigo;

  return (
    <div>
      <form
        onSubmit={(e) => {
          e.preventDefault();
          setBuscado(codigo.trim().toUpperCase());
        }}
        className="flex flex-col gap-3 rounded-3xl border border-linea bg-white p-5 shadow-[0_20px_60px_-35px_rgb(13_58_33/0.35)] sm:flex-row"
      >
        <label htmlFor="codigo" className="sr-only">Código del certificado o número de documento</label>
        <input id="codigo" name="codigo" value={codigo} onChange={(e) => setCodigo(e.target.value)} placeholder="Código (ej.: SAR10000) o número de documento" className={campo} />
        <button className={botonPrimario}><Search className="size-4" aria-hidden /> Verificar</button>
      </form>

      {buscado ? (
        encontrado ? (
          <div className="mt-6 flex gap-5 rounded-3xl border-l-8 border-marca bg-white p-7 shadow-sm ring-1 ring-linea">
            <CheckCircle2 className="size-12 shrink-0 text-marca" aria-hidden />
            <div className="w-full">
              <p className="text-xs font-bold tracking-[0.16em] text-marca uppercase">Certificado válido y vigente</p>
              <p className="font-display text-xl font-extrabold">{ejemplo.nombre}</p>
              <dl className="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[auto_1fr]">
                {[["Documento", ejemplo.documento], ["Curso", ejemplo.curso], ["Programa", ejemplo.programa], ["Activación", ejemplo.activacion], ["Vence", ejemplo.vence], ["Empresa", ejemplo.empresa], ["Código", ejemplo.codigo]].map(([k, v]) => (
                  <div key={k} className="contents"><dt className="font-bold">{k}</dt><dd className="text-gris">{v}</dd></div>
                ))}
              </dl>
              <p className="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Resultado de demostración. En la plataforma WordPress la consulta se hace contra los certificados reales.</p>
            </div>
          </div>
        ) : (
          <div className="mt-6 flex gap-5 rounded-3xl border-l-8 border-red-600 bg-white p-7 ring-1 ring-linea">
            <XCircle className="size-12 shrink-0 text-red-600" aria-hidden />
            <div>
              <p className="font-display text-xl font-extrabold">No se encontró un certificado con «{buscado}»</p>
              <p className="mt-1 text-gris">Este prototipo solo tiene el certificado de ejemplo <b>SAR10000</b>. La verificación real funciona en la plataforma WordPress.</p>
            </div>
          </div>
        )
      ) : null}
    </div>
  );
}
