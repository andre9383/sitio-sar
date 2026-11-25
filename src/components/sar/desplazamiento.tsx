"use client";

import { useEffect } from "react";
import Lenis from "lenis";

// Desplazamiento suave con Lenis; se desactiva si la persona prefiere movimiento reducido.
export function Desplazamiento() {
  useEffect(() => {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    document.documentElement.style.scrollBehavior = "auto";
    const lenis = new Lenis({ anchors: { offset: -72 }, lerp: 0.12 });
    let id = 0;
    const bucle = (t: number) => {
      lenis.raf(t);
      id = requestAnimationFrame(bucle);
    };
    id = requestAnimationFrame(bucle);
    return () => {
      cancelAnimationFrame(id);
      lenis.destroy();
    };
  }, []);
  return null;
}
