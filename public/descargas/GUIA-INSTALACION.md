# Instituto SAR · Sitio web + Campus virtual + Certificados (versión 3)

Guía para instalar en un hosting con WordPress. Todo se instala desde el panel de WordPress, sin programar.

## Qué trae el paquete

| Archivo | Qué es |
|---|---|
| `sar-moderno.zip` | **Tema** de la página principal (versión 2.0): blanco predominante, verde y negro institucionales, animaciones, buscador de certificados y acceso al campus. |
| `sar-plataforma.zip` | **Plugin** que reemplaza a los antiguos `sar-campus` y `sar-diplomas`: campus virtual con usuarios aprobados, editor de cursos, certificados institucionales con QR, carga masiva desde Excel y seguridad. |
| `plantilla-carga-certificados.xlsx` | Plantilla de Excel para cargar certificados en lote. |
| `capturas/` | Imágenes de cómo se ve cada parte. |

## 1. Antes de instalar

1. Haga una **copia de seguridad** completa del sitio (archivos y base de datos). En cPanel use *Copia de seguridad*, o un plugin como UpdraftPlus.
2. Requisitos: WordPress 6.4 o más reciente, PHP 8.0 o más reciente y HTTPS activo.
3. Si tiene instalados los plugins antiguos **SAR Campus** o **SAR Diplomas**, **desactívelos** (no los borre todavía). El nuevo plugin usa la misma tabla de diplomas, así que los certificados que ya existen se conservan y siguen verificándose.

## 2. Instalar el tema

1. *Apariencia › Temas › Añadir nuevo › Subir tema* y elija `sar-moderno.zip`.
2. Pulse **Activar**.
3. En *Apariencia › Personalizar › Instituto SAR* revise teléfono, WhatsApp, sedes y textos. Deje vacíos los campos «Enlace al campus virtual» y «Enlace a la consulta de certificados»: con el plugin activo, el tema los llena solo.

## 3. Instalar el plugin

1. *Plugins › Añadir nuevo › Subir plugin* y elija `sar-plataforma.zip`. Luego pulse **Activar**.
   - Si el hosting rechaza el archivo por tamaño, descomprímalo y suba la carpeta `sar-plataforma` por cPanel (*Administrador de archivos*) a `wp-content/plugins/`. Después actívelo en *Plugins*.
2. Al activarlo, el plugin crea:
   - la página **/campus-virtual/** (shortcode `[sar_campus]`);
   - la página **/certificados/** (shortcode `[sar_verificar_certificado]`), que es a donde apunta el **código QR** del certificado;
   - 4 cursos de ejemplo con 36 lecciones (riesgo locativo, jerarquía de controles, orden y aseo, inspección locativa), que puede editar o borrar;
   - los roles **Instructor SAR** y **Estudiante SAR**;
   - una carpeta privada para los talleres que entregan los estudiantes.
3. Vaya a *Ajustes › Enlaces permanentes* y pulse **Guardar** una vez, sin cambiar nada.
4. Vaya a *Campus SAR › Ajustes* y revise el código MINTRABAJO por defecto, la ciudad, el programa, la vigencia, la nota mínima, el correo de avisos y los límites de seguridad.

Cuando todo funcione, puede borrar los plugins antiguos.

## 4. Uso diario

### Estudiantes y empresas
- **El estudiante solicita acceso** en /campus-virtual/ › *Solicitar acceso*. Su usuario es su número de documento. La cuenta queda **pendiente** y no puede entrar hasta que usted la apruebe. Usted recibe un correo de aviso.
- **Aprobar:** *Campus SAR › Estudiantes › Pendientes*. Elija el curso y, si aplica, la empresa, y pulse **Aprobar y matricular**. El estudiante recibe un correo.
- **Por empresa:** cree la empresa en *Campus SAR › Empresas*. Luego, en *Estudiantes › Matrícula por lote*, pegue una línea por persona con el formato `nombre; documento; correo`. Se crean ya aprobadas y matriculadas.
- Cada persona **solo ve los cursos en los que está matriculada**. Si abre otro curso, el campus le niega el acceso.
- En la ficha de cada estudiante puede editar sus datos, suspender la cuenta, enviar un enlace para cambiar la contraseña, ver su avance y reiniciar una lección.

### Cursos (*Campus SAR › Cursos* y *Lecciones*)
- **Curso:** título, descripción, imagen destacada, horas, nivel, código del curso, nombre que sale en el certificado, programa, vigencia y «Lo que aprenderá». También define si aparece en el formulario de registro.
- **Lecciones:** use el botón **Agregar lección** dentro del curso. Para ordenarlas, arrástrelas. Hay cuatro tipos:
  - **Lectura:** texto, imágenes y tablas con el editor clásico.
  - **Video:** pegue un enlace de YouTube, Vimeo o un archivo MP4. YouTube se carga en modo de privacidad mejorada.
  - **Evaluación:** constructor de preguntas con opciones, respuesta correcta y explicación. Se configuran la nota mínima y el número de intentos, y se puede marcar como evaluación final. **La calificación se hace en el servidor**, así que el estudiante no puede ver ni alterar las respuestas correctas.
  - **Taller:** el estudiante escribe su respuesta y puede adjuntar un archivo (PDF, Word, Excel, JPG o PNG). Usted lo aprueba o lo devuelve con comentarios en *Talleres por revisar*.

### Certificados
- Cuando el estudiante termina el 100 % del curso, se crea un certificado **pendiente**. **El estudiante no puede descargarlo hasta que usted lo apruebe.**
- *Campus SAR › Certificados › Revisar y aprobar*. El formulario muestra **solo los campos de los recuadros amarillos** del formato institucional:
  - código MINTRABAJO;
  - nombre, tipo y número de documento;
  - programa, curso, código del curso y horas;
  - fecha de activación y fecha de vencimiento;
  - empresa, NIT, ARL y sector;
  - código del certificado.

  A la derecha hay una **vista previa** del PDF que se actualiza mientras escribe. Pulse **Guardar y aprobar** cuando esté correcto.
- El diseño, los colores, los logos, el escudo, el sello ISO y las firmas son la imagen original del formato y **no se modifican**.
- **Nuevo certificado** sirve para personas que no hicieron el curso en el campus, por ejemplo un curso presencial.
- **Carga masiva (Excel):** use la plantilla. Puede marcar «aprobar al cargar» y «descargar los PDF en un .zip». Si vuelve a subir el mismo archivo, no se duplican registros. Si deja vacía la columna `codigo`, el sistema genera uno fijo para cada persona y curso.
- **Exportar a Excel (CSV)** descarga el listado filtrado.
- **Anular** retira un certificado de la verificación pública.

### Código QR y verificación
- El QR de cada certificado abre `https://SU-DOMINIO/certificados/?codigo=SAR10000`. Con el celular o desde el PC, muestra si el certificado es **válido y vigente**, **vencido** o **no válido**.
- También se puede escribir el código o el número de documento en la página **/certificados/** o en el buscador de la página principal.
- Solo se muestran certificados **aprobados**. El documento aparece enmascarado, por ejemplo `CC ••••••5678`.

## 5. Seguridad incluida

- **Bloqueo por intentos fallidos:** 5 por usuario y 20 por IP. El bloqueo dura 15 minutos y aplica al panel y al campus. Los límites se cambian en *Ajustes*.
- **Mensajes de error genéricos:** no revelan si un usuario existe.
- **Antispam en el registro:** campo trampa, tiempo mínimo para llenar el formulario y límite de 5 registros por hora por IP.
- **Cuentas no aprobadas:** las cuentas pendientes, rechazadas o suspendidas no pueden entrar, y sus sesiones se cierran.
- **Estudiantes fuera del panel:** no ven el escritorio de WordPress ni la barra de administración.
- **Puertas cerradas:** XML-RPC desactivado, lista de usuarios de la API REST cerrada, `?author=` bloqueado y versión de WordPress oculta.
- **Cabeceras de seguridad:** `X-Frame-Options`, `nosniff`, `Referrer-Policy` y `Permissions-Policy`.
- **Archivos de talleres:** se comprueba el tipo real del archivo, se guardan con un nombre aleatorio en una carpeta privada y solo los pueden descargar el dueño o el administrador.
- **Formularios protegidos:** todos los formularios usan *nonce* y verifican permisos. Las consultas a la base de datos son preparadas y todo lo que se muestra se escapa.

**Recomendaciones en el hosting:**
1. Mantenga WordPress, el tema y los plugins actualizados, y use contraseñas largas para administradores.
2. Active la verificación en dos pasos, por ejemplo con el plugin «Two-Factor».
3. Si el servidor es **Nginx** (no Apache), pida al hosting bloquear el acceso directo a `wp-content/uploads/sar-privado/`, porque el archivo `.htaccess` no aplica en Nginx.
4. Programe copias de seguridad diarias.
5. En la auditoría anterior se encontraron señales de **spam SEO inyectado** en el sitio actual: el sitemap tenía cientos de URL `/?r=<número>`. Antes de instalar, limpie el sitio o, mejor, haga una instalación nueva y cambie todas las contraseñas (WordPress, cPanel, FTP y base de datos).

## 6. Notas

- No suba a ningún servidor el Excel de migración con datos reales de estudiantes (`carga_migracion_plataforma_antigua.xlsx`). Cárguelo solo desde el panel, en *Carga masiva*.
- Los certificados salen en **PDF**. La salida a Word del sistema anterior se retiró para no alterar el formato institucional.
- El tutor con IA del campus anterior no se incluyó en esta versión.
- Si cambia de dominio, el QR de los certificados nuevos usará el dominio nuevo automáticamente.

## 7. Pestañas del sitio actual en el sitio nuevo

Las direcciones de hoy se conservan:

| Pestaña actual | En el sitio nuevo |
|---|---|
| Inicio | Portada rediseñada, con una sección «Institución» |
| Institución `/institucion/` | Página con misión, visión, filosofía, principios, valores y licencias (se edita en *Páginas*) |
| Carreras técnicas `/carreras-tecnicas/` | Redirige al catálogo de programas |
| Cursos virtuales y diplomados `/10498-2/` | Redirige a la sección de cursos virtuales y diplomados |
| Certificados `/certificados/` | Verificación propia por código o cédula (destino del QR) |
| PQRSD `/pqrs/` | Formulario con radicado. Se guarda en *Mensajes y PQRSD* y se avisa por correo |
| Contáctanos `/contactanos/` | Datos, sedes, horario y formulario |
| Campus virtual `/campus/` | Redirige a `/campus-virtual/` |

El texto de la visión en el sitio actual repite el de la filosofía. En la página nueva quedó una visión propuesta. Confírmela con la dirección.

En *Campus SAR › Resumen* está el botón para crear como borradores los 50 cursos del campus Moodle actual. Ver `CATALOGO-CURSOS-CAMPUS.md`.
