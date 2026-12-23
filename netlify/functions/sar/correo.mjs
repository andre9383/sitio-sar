/* Correo de recuperación del administrador, enviado con Resend.
   Variables de entorno en Netlify (nunca en el código, el repositorio es público):
   SAR_CORREO_ADMIN  correo que recibe el enlace · RESEND_API_KEY  clave de Resend · SAR_CORREO_DE  remitente (opcional). */
export const correoAdmin = () => String(process.env.SAR_CORREO_ADMIN || "").trim().toLowerCase();
export const correoListo = () => !!(correoAdmin() && process.env.RESEND_API_KEY);

export async function enviarEnlace(enlace, minutos) {
  const r = await fetch("https://api.resend.com/emails", {
    method: "POST", signal: AbortSignal.timeout(8000),
    headers: { authorization: "Bearer " + process.env.RESEND_API_KEY, "content-type": "application/json" },
    body: JSON.stringify({
      from: process.env.SAR_CORREO_DE || "Campus SAR <onboarding@resend.dev>", to: [correoAdmin()], subject: "Recuperar la contraseña del campus SAR",
      text: `Abra este enlace para poner una contraseña nueva. Sirve una sola vez y vence en ${minutos} minutos:\n\n${enlace}\n\nSi usted no lo pidió, no haga nada: su contraseña no cambia.`
    })
  });
  if (!r.ok) throw new Error("Resend respondió " + r.status + ": " + (await r.text()).slice(0, 300));
}
