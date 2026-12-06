# Instituto SAR: guía completa para montar el sitio

Este paquete tiene todo lo necesario para montar las tres partes de la plataforma del Instituto SAR en un WordPress:

| Parte | Qué es | Instalador |
|---|---|---|
| 1. Página principal | Información del instituto: portada, programas, áreas, sedes, preguntas, consulta de certificados | `wordpress/sar-moderno.zip` (tema) |
| 2. Campus virtual | Cursos interactivos para los estudiantes, con progreso y Tutor IA | `wordpress/sar-campus.zip` (plugin) |
| 3. Certificados y diplomas | Panel del administrador: carga masiva por Excel, diploma oficial en PDF y Word, generar diploma por código, registro y verificación pública | `wordpress/sar-diplomas.zip` (plugin) |

Requisitos del hosting: **WordPress 6.4 o superior y PHP 8.0 o superior** (cualquier hosting con cPanel sirve). No necesita Word, LibreOffice ni nada instalado en el servidor: los diplomas se generan en el navegador del encargado.

---

## Estructura del paquete

```
sitio-sar/
├── GUIA-INSTALACION.md          esta guía
├── AUDITORIA.md                 auditoría del sitio actual (seguridad, accesibilidad, SEO)
│
├── wordpress/                   ← LO QUE SE INSTALA EN WORDPRESS
│   ├── sar-moderno.zip          tema: página principal del instituto
│   ├── sar-campus.zip           plugin: campus virtual
│   ├── sar-diplomas.zip         plugin: certificados y diplomas
│   ├── LEEME.md                 detalle del tema (qué se edita y dónde)
│   │
│   ├── sar-moderno/             código fuente del tema
│   │   ├── style.css · functions.php · front-page.php · header.php · footer.php
│   │   ├── single-programa.php · archive-programa.php · taxonomy-area.php · page*.php · 404.php
│   │   ├── inc/                 tipos de contenido, ajustes, SEO, seguridad, datos iniciales
│   │   ├── template-parts/      secciones de la portada
│   │   └── assets/              css, js, fotos, logo
│   │
│   ├── sar-campus/              código fuente del campus
│   │   ├── sar-campus.php       plugin: página, shortcode [sar_campus], ajustes, Tutor IA seguro
│   │   └── campus/              la aplicación del campus (index.html + imágenes de los cursos)
│   │
│   ├── sar-diplomas/            código fuente de diplomas
│   │   ├── sar-diplomas.php     plugin: base de datos, menús, carga, registro, verificación
│   │   ├── LEEME.txt            manual corto del encargado
│   │   ├── plantilla-carga-diplomas.xlsx   Excel que llena el encargado
│   │   └── assets/              plantilla-diploma.docx, fondo-diploma.jpg, diploma.js, admin.js, librerías
│   │
│   ├── herramientas-diplomas/   scripts para regenerar la plantilla del diploma y convertir la plataforma antigua
│   ├── estilos/tema.css         fuente de Tailwind del tema
│   └── generar-datos.mts        genera los datos iniciales del tema
│
├── src/ · public/ · package.json · next.config.ts · netlify.toml
│                                versión Next.js (prototipo publicado en Netlify; misma información)
└── docs/capturas/               capturas del diseño
```

> La versión **WordPress** (carpeta `wordpress/`) es la que se instala en institutosar.edu.co. La versión Next.js es el prototipo de diseño; no hace falta para el sitio real.

---

## Paso 0. Antes de tocar el sitio real

El WordPress actual de institutosar.edu.co **muestra señales de estar comprometido** (enlaces ocultos y un usuario sospechoso `admlnlx`; ver `AUDITORIA.md`). Lo más seguro es:

1. Hacer copia de seguridad completa (archivos + base de datos) desde cPanel.
2. **Recomendado:** crear un WordPress nuevo y limpio (cPanel › Softaculous › WordPress), en un subdominio de prueba primero, por ejemplo `nuevo.institutosar.edu.co`.
3. Si se usa el WordPress actual: borrar el usuario `admlnlx`, cambiar todas las contraseñas (WordPress, cPanel, FTP, base de datos), escanear con Wordfence y actualizar todo.

Para practicar sin hosting, se puede usar WordPress Playground en el navegador (ver el final de esta guía).

---

## Paso 1. Página principal (tema SAR Moderno)

1. WordPress › **Apariencia › Temas › Añadir nuevo tema › Subir tema** › `wordpress/sar-moderno.zip` › **Instalar ahora** › **Activar**.
2. Al activarlo crea solo las 9 áreas, los 34 programas y la página de créditos.
3. **Ajustes › Enlaces permanentes** › elegir «Nombre de la entrada» › **Guardar cambios**.
4. **Apariencia › Personalizar › Instituto SAR**: WhatsApp, teléfono, correo, horario, portada, sedes y preguntas.
5. **Apariencia › Personalizar › Identidad del sitio**: logo.

Detalle de qué se edita y dónde: `wordpress/LEEME.md`.

## Paso 2. Campus virtual de los estudiantes

1. **Plugins › Añadir nuevo › Subir plugin** › `wordpress/sar-campus.zip` › **Instalar** › **Activar**.
2. Se crea sola la página **Campus Virtual** (`/campus-virtual/`) con el shortcode `[sar_campus]`.
3. **Ajustes › Campus Virtual SAR**:
   - (Opcional) Clave de la API de Claude para el Tutor IA. Se guarda en el servidor y nunca llega al navegador. Sin clave, el tutor responde con el material del curso.
   - Página de verificación: la dirección de la página del paso 3 (por ejemplo `https://www.institutosar.edu.co/certificados/`).
4. **Apariencia › Personalizar › Instituto SAR › Contacto › Enlace al campus virtual**: `https://www.institutosar.edu.co/campus-virtual/` (así el botón «Entrar al campus virtual» de la portada lleva allí).

## Paso 3. Certificados y diplomas (panel del administrador)

1. **Plugins › Añadir nuevo › Subir plugin** › `wordpress/sar-diplomas.zip` › **Instalar** › **Activar**. Se crea la tabla `wp_sar_diplomas` y el menú **Diplomas**.
2. **Diplomas › Ajustes**: nombre de la institución, prefijo del código (SAR) y vigencia por defecto (12 meses).
3. **Páginas › Añadir nueva**: título «Certificados», dirección (slug) `certificados`, contenido: el código corto `[sar_verificar_diploma]` › Publicar.
   Esta es la consulta pública: cualquiera escribe el código o la cédula y ve si el diploma es válido y está vigente (el documento sale parcialmente oculto).
4. **Apariencia › Personalizar › Instituto SAR › Contacto › Enlace a la consulta de certificados**: `https://www.institutosar.edu.co/certificados/`.
5. (Opcional) **Usuarios › Añadir nuevo**, rol **Encargado de diplomas**, para la persona que carga los estudiantes (puede cargar y descargar diplomas; no borra ni cambia ajustes).

### Cómo se usa cada vez que hay estudiantes nuevos

1. **Diplomas › Carga masiva › Descargar plantilla de Excel** y llenarla (una fila por diploma).
   Obligatorias: `nombre_completo`, `numero_documento`, `curso`, `fecha_expedicion`. Opcionales: `tipo_documento`, `programa`, `codigo_curso`, `intensidad_horas`, `fecha_vencimiento`, `ciudad`, `empresa`, `nit_empresa`, `arl`, `sector`, `correo`.
2. Subir el Excel, revisar la tabla (Listo / Revisar / Error) y la vista previa del primer diploma.
3. Marcar PDF y/o Word › **Guardar y generar diplomas**. Se descarga un .zip con los diplomas y `registro_codigos.csv`.
4. **Diplomas › Generar diploma**: escribir el código del certificado (o la cédula) y descargar el PDF o el Word, como en la pantalla «Diploma» de la plataforma anterior.
5. **Diplomas › Registro**: buscar, volver a descargar cualquier diploma y exportar todo a Excel.

Si un estudiante ya estaba registrado con el mismo código, no se duplica.

### Pasar los certificados de la plataforma anterior

El archivo `extraccion/carga_migracion_plataforma_antigua.xlsx` (en la carpeta de trabajo del PC, **no** en este paquete porque tiene datos personales) trae los 6.769 certificados cargables con sus códigos originales.

1. **Diplomas › Carga masiva** › subir ese archivo.
2. Debe mostrar 6.769 listos y 42 con error (33 documentos inválidos y 9 que vencen antes de activarse; se revisan a mano en la hoja «Revisar»).
3. **Desmarcar PDF y Word** y pulsar **Guardar y generar**: solo guarda los registros. Los diplomas se generan después, cuando se necesiten, desde Generar diploma o Registro.

La plataforma antigua no se modifica en ningún momento.

---

## Menú del sitio

**Apariencia › Menús** › crear «Menú principal» con: Inicio, Programas (`/programas/`), Campus virtual (`/campus-virtual/`), Certificados (`/certificados/`), Contacto (`/#sedes`). Ubicación: «Menú principal».

## Resumen de direcciones

| Dirección | Qué muestra |
|---|---|
| `/` | Página principal del instituto |
| `/programas/` y `/programas/<programa>/` | Catálogo y ficha de cada programa |
| `/campus-virtual/` | Campus virtual de los estudiantes |
| `/certificados/` | Consulta pública de certificados |
| `/wp-admin/admin.php?page=sar-diplomas` | Panel de carga y generación de diplomas (con usuario) |

---

## Probar sin hosting (WordPress Playground)

En Chrome, abrir https://playground.wordpress.net, luego **WordPress › Plugins/Temas › Subir** con los tres .zip. Todo corre dentro del navegador y se borra al cerrar la pestaña.

## Cambiar el diseño del diploma

El diploma es la plantilla oficial «Alturas y Minería» (carta horizontal), con la resolución de funcionamiento y las firmas tal cual. Para cambiar firmas, logos, la resolución u otro texto fijo: editar la plantilla .docx original y regenerar `plantilla-diploma.docx` y `fondo-diploma.jpg` con `wordpress/herramientas-diplomas/` (instrucciones en su `LEEME.md`).

## Para desarrolladores

```bash
npm install
npm run dev          # versión Next.js en http://localhost:3000
npm run tema:css     # recompila el CSS del tema WordPress
npm run tema:datos   # regenera los datos iniciales del tema
```
