/* Copia de seguridad automática: todos los días a las 11:55 p. m. (hora de Colombia) guarda una copia completa.
   Se consultan y descargan en el panel › Copias de seguridad. Netlify solo la ejecuta en producción. */
import { crearAlmacen, PREFIJO, hoyBogota } from "../sar/almacen.mjs";

export default async (req, context) => {
  const almacen = crearAlmacen(context);
  const s = await almacen.get("estado");
  if (s) await almacen.set(PREFIJO + hoyBogota(), s);
};

export const config = { schedule: "55 4 * * *" };
