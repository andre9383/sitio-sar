"use client";

import { Send } from "lucide-react";
import { botonPrimario, campo } from "./pagina";

const tiposPqrsd = ["Petición", "Queja", "Reclamo", "Sugerencia", "Denuncia", "Felicitación"];

/**
 * Formulario de contacto o PQRSD. En Netlify lo recibe Netlify Forms (atributo data-netlify):
 * cada envío queda en el panel de Netlify y puede reenviarse por correo.
 * En WordPress lo recibe el tema sar-moderno (Mensajes y PQRSD).
 */
export function Formulario({ tipo }: { tipo: "contacto" | "pqrsd" }) {
  const nombre = tipo === "pqrsd" ? "pqrsd" : "contacto";

  return (
    <form
      name={nombre}
      method="POST"
      action={`/gracias/?tipo=${tipo}`}
      data-netlify="true"
      netlify-honeypot="sitio_web"
      onSubmit={(e) => {
        // El radicado se crea en el navegador y viaja con el envío, para que quede en el registro.
        const hoy = new Date();
        const fecha = `${hoy.getFullYear()}${String(hoy.getMonth() + 1).padStart(2, "0")}${String(hoy.getDate()).padStart(2, "0")}`;
        const radicado = `PQRSD-${fecha}-${Math.random().toString(36).slice(2, 7).toUpperCase().padEnd(5, "0")}`;
        const f = e.currentTarget;
        (f.elements.namedItem("radicado") as HTMLInputElement).value = radicado;
        f.action = `/gracias/?tipo=${tipo}&r=${radicado}`;
      }}
      className="grid gap-4 sm:grid-cols-2"
    >
      <input type="hidden" name="form-name" value={nombre} />
      <input type="hidden" name="radicado" defaultValue="" />
      <p className="hidden"><label>No llenar: <input name="sitio_web" tabIndex={-1} autoComplete="off" /></label></p>

      {tipo === "pqrsd" ? (
        <label className="sm:col-span-2">
          <span className="mb-1.5 block text-sm font-semibold">Tipo de solicitud *</span>
          <select name="tipo" required className={campo} defaultValue="">
            <option value="" disabled>Seleccione…</option>
            {tiposPqrsd.map((t) => <option key={t}>{t}</option>)}
          </select>
        </label>
      ) : null}
      <label>
        <span className="mb-1.5 block text-sm font-semibold">Nombre completo *</span>
        <input name="nombre" required autoComplete="name" className={campo} />
      </label>
      <label>
        <span className="mb-1.5 block text-sm font-semibold">Documento{tipo === "pqrsd" ? " *" : ""}</span>
        <input name="documento" required={tipo === "pqrsd"} inputMode="numeric" className={campo} />
      </label>
      <label>
        <span className="mb-1.5 block text-sm font-semibold">Correo electrónico *</span>
        <input name="correo" type="email" required autoComplete="email" className={campo} />
      </label>
      <label>
        <span className="mb-1.5 block text-sm font-semibold">Celular</span>
        <input name="telefono" type="tel" autoComplete="tel" className={campo} />
      </label>
      <label className="sm:col-span-2">
        <span className="mb-1.5 block text-sm font-semibold">Asunto *</span>
        <input name="asunto" required className={campo} />
      </label>
      <label className="sm:col-span-2">
        <span className="mb-1.5 block text-sm font-semibold">Mensaje *</span>
        <textarea name="mensaje" required rows={6} className={campo} />
      </label>
      <label className="flex gap-3 text-sm text-gris sm:col-span-2">
        <input type="checkbox" name="acepto" required className="mt-1 size-4 accent-[var(--marca)]" />
        Autorizo el tratamiento de mis datos personales para responder esta solicitud (Ley 1581 de 2012).
      </label>
      <div className="sm:col-span-2">
        <button className={botonPrimario}><Send className="size-4" aria-hidden /> {tipo === "pqrsd" ? "Radicar solicitud" : "Enviar mensaje"}</button>
      </div>
    </form>
  );
}
