"use client";

import { useEffect, useState } from "react";

export function Radicado() {
  const [r, setR] = useState("");
  useEffect(() => {
    const valor = new URLSearchParams(window.location.search).get("r") ?? "";
    // eslint-disable-next-line react-hooks/set-state-in-effect
    setR(/^PQRSD-\d{8}-[A-Z0-9]{5}$/.test(valor) ? valor : "");
  }, []);
  return r ? (
    <p className="text-lg">Número de radicado: <b className="font-mono">{r}</b>. Guárdalo para hacer seguimiento.</p>
  ) : (
    <p className="text-lg">Tu mensaje quedó registrado.</p>
  );
}
