// Curvas de nivel deterministas (mismas en servidor y cliente) para el fondo del hero.
// Cada curva es un anillo irregular alrededor de una "cima"; se suavizan con Catmull-Rom.

type Punto = [number, number];

function ondulacion(angulo: number, nivel: number) {
  return (
    Math.sin(angulo * 3 + nivel * 0.55) * 0.09 +
    Math.sin(angulo * 5 - nivel * 0.31) * 0.05 +
    Math.cos(angulo * 2 + nivel * 0.17) * 0.12
  );
}

function suavizar(pts: Punto[]) {
  const n = pts.length;
  const f = (v: number) => v.toFixed(1);
  let d = `M${f(pts[0][0])},${f(pts[0][1])}`;
  for (let i = 0; i < n; i++) {
    const p0 = pts[(i - 1 + n) % n];
    const p1 = pts[i];
    const p2 = pts[(i + 1) % n];
    const p3 = pts[(i + 2) % n];
    const c1: Punto = [p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6];
    const c2: Punto = [p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6];
    d += ` C${f(c1[0])},${f(c1[1])} ${f(c2[0])},${f(c2[1])} ${f(p2[0])},${f(p2[1])}`;
  }
  return d + "Z";
}

export function curvasDeNivel({
  cx = 980,
  cy = 300,
  niveles = 16,
  paso = 46,
  muestras = 36,
}: { cx?: number; cy?: number; niveles?: number; paso?: number; muestras?: number } = {}) {
  const caminos: string[] = [];
  for (let k = 1; k <= niveles; k++) {
    const radio = 30 + k * paso;
    const pts: Punto[] = [];
    for (let i = 0; i < muestras; i++) {
      const a = (i / muestras) * Math.PI * 2;
      const r = radio * (1 + ondulacion(a, k));
      pts.push([cx + Math.cos(a) * r * 1.35, cy + Math.sin(a) * r * 0.82]);
    }
    caminos.push(suavizar(pts));
  }
  return caminos;
}
