/* Almacén del prototipo en Netlify Blobs, compartido por /api/sar, la API de la app y la copia diaria.
   - Las vistas previas usan un almacén aparte: el de producción tiene certificados reales.
   - Guardar «estado» exige que nadie lo haya cambiado desde que se leyó (ETag); si cambió, lanza un conflicto
     y manejar() repite la operación con los datos nuevos, para que dos personas no se borren el trabajo.
   - Antes del primer cambio de cada día se guarda una copia de cómo estaba todo. */
import { getStore } from "@netlify/blobs";

export const PREFIJO = "respaldos/";
export const hoyBogota = () => new Date(Date.now() - 5 * 3600e3).toISOString().slice(0, 10);
export const horaBogota = () => new Date(Date.now() - 5 * 3600e3).toISOString().slice(11, 16).replace(":", "");
export const esVistaPrevia = context => ["deploy-preview", "branch-deploy", "preview-server"].includes(context?.deploy?.context);

export function crearAlmacen(context, store = getStore({ name: esVistaPrevia(context) ? "sar-prototipo-vistas" : "sar-prototipo", consistency: "strong" })) {
  let etag = null, leido = null;
  return {
    async get(k) {
      if (k !== "estado") return store.get(k, { type: "json" });
      const r = await store.getWithMetadata(k, { type: "json" });
      etag = r ? r.etag : null; leido = r ? JSON.stringify(r.data) : null;
      return r ? r.data : null;
    },
    async set(k, v) {
      if (k !== "estado") return store.setJSON(k, v);
      if (leido) await store.set(PREFIJO + hoyBogota() + "-inicio", leido, { onlyIfNew: true });
      const r = await store.setJSON(k, v, etag ? { onlyIfMatch: etag } : { onlyIfNew: true });
      if (!r.modified) throw Object.assign(new Error("Los datos cambiaron mientras se guardaba"), { conflicto: true });
      etag = r.etag; leido = JSON.stringify(v);
    },
    async list(prefix) { return (await store.list({ prefix })).blobs.map(b => b.key); }
  };
}
