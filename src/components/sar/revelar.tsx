"use client";

import { useEffect } from "react";
import { usePathname } from "next/navigation";

// Animación de aparición al desplazarse: los bloques del contenido entran suavemente (subiendo y aclarándose)
// cuando llegan a la pantalla. Solo se activa con JavaScript, así que sin él todo se ve normal,
// y se omite si la persona prefiere movimiento reducido.
const BLOQUES = [
  "main section > div > *",
  "main [class*='grid'] > *",
  "main ul > li",
  "main ol > li",
  "main article",
  "main form",
  "main aside",
  "main figure",
  "main table",
  "main details",
  "main [data-revelar]",
].join(",");

export function Revelar() {
  const ruta = usePathname();
  useEffect(() => {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const todos = Array.from(document.querySelectorAll<HTMLElement>(BLOQUES)).filter(
      (el) => !el.closest("[data-sin-revelar]") && !el.classList.contains("revelar-listo") && el.offsetParent !== null,
    );
    const conjunto = new Set(todos);
    // Solo el bloque más externo: así no se animan elementos dentro de otros que ya se animan.
    const bloques = todos.filter((el) => {
      for (let p = el.parentElement; p; p = p.parentElement) if (conjunto.has(p)) return false;
      return true;
    });
    const alto = window.innerHeight;
    const obs = new IntersectionObserver(
      (entradas) => {
        entradas.forEach((e) => {
          if (!e.isIntersecting) return;
          const el = e.target as HTMLElement;
          const hermanos = Array.from(el.parentElement?.children ?? []).filter((h) => conjunto.has(h as HTMLElement));
          el.style.transitionDelay = `${Math.min(hermanos.indexOf(el), 6) * 80}ms`;
          el.classList.add("revelar-visible");
          obs.unobserve(el);
        });
      },
      { rootMargin: "0px 0px -8% 0px", threshold: 0.08 },
    );
    bloques.forEach((el) => {
      const r = el.getBoundingClientRect();
      el.classList.add("revelar-listo");
      if (r.top < alto * 0.92 && r.bottom > 0) {
        // Lo que ya se ve al abrir la página entra de una vez, con un pequeño escalonado.
        requestAnimationFrame(() => obs.observe(el));
      } else obs.observe(el);
    });
    return () => obs.disconnect();
  }, [ruta]);
  return null;
}
