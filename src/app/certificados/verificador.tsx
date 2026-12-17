"use client";

import { useCallback, useEffect, useState } from "react";
import { CheckCircle2, AlertTriangle, Search, XCircle } from "lucide-react";
import { botonPrimario, campo } from "@/components/sar/pagina";

// Consulta los certificados del prototipo (API /api/sar en Netlify Functions).
// En WordPress, el plugin sar-plataforma hace la misma consulta contra su tabla de certificados.
type Resultado = {
  codigo: string;
  estado: "aprobado" | "anulado";
  nombre: string;
  documento: string;
  curso: string;
  programa: string;
  activacion: string;
  vence: string;
  vigente: boolean;
  empresa: string;
};

const dmy = (ymd: string) => {
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(ymd || "");
  return m ? `${m[3]}-${m[2]}-${m[1]}` : "—";
};

export function Verificador() {
  const [codigo, setCodigo] = useState("");
  const [buscado, setBuscado] = useState("");
  const [cargando, setCargando] = useState(false);
  const [error, setError] = useState("");
  const [resultados, setResultados] = useState<Resultado[]>([]);

  const buscar = useCallback(async (c: string) => {
    const q = c.trim().toUpperCase();
    if (!q) return;
    setBuscado(q);
    setCargando(true);
    setError("");
    try {
      const r = await fetch(`/api/sar?accion=verificar&codigo=${encodeURIComponent(q)}`);
      const j = await r.json();
      if (!r.ok) throw new Error(j.error || "No se pudo consultar");
      setResultados(j.resultados || []);
    } catch (e) {
      setError(e instanceof Error ? e.message : "No se pudo consultar");
      setResultados([]);
    } finally {
      setCargando(false);
    }
  }, []);

  useEffect(() => {
    // El QR del certificado abre /certificados/?codigo=SAR10000
    const c = new URLSearchParams(window.location.search).get("codigo") ?? "";
    if (c) {
      // eslint-disable-next-line react-hooks/set-state-in-effect
      setCodigo(c);
      buscar(c);
    }
  }, [buscar]);

  return (
    <div>
      <form
        onSubmit={(e) => {
          e.preventDefault();
          buscar(codigo);
        }}
        className="flex flex-col gap-3 rounded-3xl border border-linea bg-white p-5 shadow-[0_20px_60px_-35px_rgb(13_58_33/0.35)] sm:flex-row"
      >
        <label htmlFor="codigo" className="sr-only">Código del certificado o número de documento</label>
        <input id="codigo" name="codigo" value={codigo} onChange={(e) => setCodigo(e.target.value)} placeholder="Código (ej.: SAR10000) o número de documento" className={campo} />
        <button className={botonPrimario} disabled={cargando}><Search className="size-4" aria-hidden /> {cargando ? "Consultando…" : "Verificar"}</button>
      </form>

      <div aria-live="polite">
        {error ? (
          <p className="mt-6 rounded-2xl bg-red-50 p-5 text-red-900">{error}</p>
        ) : buscado && !cargando ? (
          resultados.length ? (
            resultados.map((r) => {
              const ok = r.estado === "aprobado" && r.vigente;
              const color = r.estado === "anulado" ? "border-red-600" : ok ? "border-marca" : "border-amber-500";
              return (
                <div key={r.codigo} className={`mt-6 flex gap-5 rounded-3xl border-l-8 ${color} bg-white p-7 shadow-sm ring-1 ring-linea`}>
                  {r.estado === "anulado" ? <XCircle className="size-12 shrink-0 text-red-600" aria-hidden /> : ok ? <CheckCircle2 className="size-12 shrink-0 text-marca" aria-hidden /> : <AlertTriangle className="size-12 shrink-0 text-amber-500" aria-hidden />}
                  <div className="w-full">
                    <p className={`text-xs font-bold tracking-[0.16em] uppercase ${r.estado === "anulado" ? "text-red-700" : ok ? "text-marca" : "text-amber-700"}`}>
                      {r.estado === "anulado" ? "Certificado ANULADO" : ok ? "Certificado válido y vigente" : "Certificado auténtico, pero VENCIDO"}
                    </p>
                    <p className="font-display text-xl font-extrabold">{r.nombre}</p>
                    <dl className="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[auto_1fr]">
                      {[["Documento", r.documento], ["Curso", r.curso], ["Programa", r.programa], ["Activación", dmy(r.activacion)], ["Vence", dmy(r.vence)], ["Empresa", r.empresa], ["Código", r.codigo]].map(([k, v]) => (
                        <div key={k} className="contents"><dt className="font-bold">{k}</dt><dd className="text-gris">{v || "—"}</dd></div>
                      ))}
                    </dl>
                    <p className="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Prototipo de pruebas: la consulta se hace contra los certificados creados en este prototipo.</p>
                  </div>
                </div>
              );
            })
          ) : (
            <div className="mt-6 flex gap-5 rounded-3xl border-l-8 border-red-600 bg-white p-7 ring-1 ring-linea">
              <XCircle className="size-12 shrink-0 text-red-600" aria-hidden />
              <div>
                <p className="font-display text-xl font-extrabold">No se encontró un certificado con «{buscado}»</p>
                <p className="mt-1 text-gris">Revise el código impreso bajo el QR. Los certificados pendientes de aprobación no aparecen hasta que el Instituto SAR los aprueba.</p>
              </div>
            </div>
          )
        ) : null}
      </div>
    </div>
  );
}
