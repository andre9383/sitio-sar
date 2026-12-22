# Asistente de los cursos (chat)

Desde la versión 3.7.0 del plugin, cada curso tiene un botón **¿Tiene dudas?**. Abre un chat que responde con el contenido de ese mismo curso y enlaza la lección que conviene repasar. No aparece en las evaluaciones.

## Activarlo en WordPress

1. Cree una clave gratis:
   - **Groq (recomendada):** entre a <https://console.groq.com/keys>, inicie sesión y pulse **Create API Key**. Copie la clave (empieza por `gsk_`). Solo se muestra una vez.
   - **Gemini (opcional):** <https://aistudio.google.com/apikey>.
2. En WordPress abra **Campus SAR › Asistente (chat)**, pegue la clave en su casilla y pulse **Guardar**.
3. Pulse **Probar**. Debe decir «Groq responde bien».

Si guarda las dos claves, la segunda responde cuando la principal falla o se queda sin cupo.

Para no guardar la clave en la base de datos, agréguela a `wp-config.php`, antes de «That's all»:

```php
define( 'SARP_GROQ_KEY', 'gsk_…' );
define( 'SARP_GEMINI_KEY', '…' );
```

## Activarlo en el prototipo de Netlify

En Netlify: **Project configuration › Environment variables › Add a variable**. Nombre `GROQ_API_KEY` (y, si quiere, `GEMINI_API_KEY`), valor la clave. Después publique de nuevo con **Deploys › Trigger deploy**. Sin la variable, el chat no aparece.

## Cupo y costo

El 22/12/2026 Groq publicaba para `openai/gpt-oss-120b` 100 preguntas al día y 8.000 tokens por minuto (cerca de dos preguntas por minuto entre todos los estudiantes). Si el campus lo supera, agregue la clave de Gemini o pase a un plan de pago. El tope diario se cambia en la misma pantalla.

## Privacidad

- La clave se queda en el servidor. No llega al navegador ni está en este repositorio.
- No se envían el nombre, el documento ni el correo de la cuenta. Si el estudiante escribe su nombre, un correo, un documento o un teléfono, se reemplazan antes de enviar. Este filtro reduce el riesgo, pero no reconoce todos los datos posibles.
- El sitio no guarda las conversaciones, solo contadores de uso. El chat queda en la pestaña del estudiante hasta que la cierra o sale.
- Los textos «por verificar» y las preguntas de las evaluaciones no se incluyen en el material que recibe el asistente.
- En el plan gratuito de Gemini, Google puede usar las preguntas para mejorar sus productos.
