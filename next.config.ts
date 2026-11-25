import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Sitio 100 % estático: se publica la carpeta `out/` en cualquier hosting (Netlify, Vercel, GitHub Pages).
  output: "export",
  trailingSlash: true,
  // Las fotos ya están optimizadas en WebP con su tamaño final; sin servidor no hay optimización en tiempo real.
  images: { unoptimized: true },
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
