/* Netlify Function: API del prototipo SAR (/api/sar). Guarda el estado en Netlify Blobs. */
import { getStore } from "@netlify/blobs";
import { manejar } from "./core.mjs";

export default async (req, context) => {
  // El almacén es de todo el sitio: las vistas previas usan uno aparte para no tocar los datos reales de producción.
  const entorno = context?.deploy?.context;
  const vistaPrevia = entorno === "deploy-preview" || entorno === "branch-deploy" || entorno === "preview-server";
  const store = getStore({ name: vistaPrevia ? "sar-prototipo-vistas" : "sar-prototipo", consistency: "strong" });
  const almacen = {
    get: k => store.get(k, { type: "json" }),
    set: (k, v) => store.setJSON(k, v)
  };
  const cab = { "content-type": "application/json; charset=utf-8", "cache-control": "no-store", "x-content-type-options": "nosniff" };
  let pedido;
  if (req.method === "GET") {
    const u = new URL(req.url);
    pedido = { accion: u.searchParams.get("accion") || "", datos: Object.fromEntries(u.searchParams) };
    if (!["verificar", "catalogo"].includes(pedido.accion)) return new Response(JSON.stringify({ error: "Use POST" }), { status: 405, headers: cab });
  } else if (req.method === "POST") {
    if (Number(req.headers.get("content-length") || 0) > 5_500_000) return new Response(JSON.stringify({ error: "Solicitud demasiado grande" }), { status: 413, headers: cab });
    try { pedido = await req.json(); } catch { return new Response(JSON.stringify({ error: "JSON inválido" }), { status: 400, headers: cab }); }
  } else return new Response(null, { status: 405, headers: cab });
  const token = (req.headers.get("authorization") || "").replace(/^Bearer\s+/i, "");
  const r = await manejar({ accion: String(pedido.accion || ""), datos: pedido.datos || {}, token }, almacen, { cargarCursos: vistaPrevia || entorno === "production", ip: context?.ip || "" });
  return new Response(JSON.stringify(r.body), { status: r.status, headers: cab });
};

export const config = { path: "/api/sar" };
