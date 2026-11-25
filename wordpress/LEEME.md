# Tema de WordPress «SAR Moderno»

Réplica en WordPress del rediseño del Instituto SAR, con el mismo diseño, animaciones y contenido que la versión Next.js
(https://prototipo-rediseno-sar.netlify.app). El instituto puede editar programas, áreas, fotos y datos de contacto desde el panel, sin tocar código.

**Archivo para instalar:** `sar-moderno.zip` (en esta misma carpeta).

---

## ⚠️ Antes de instalarlo en el sitio actual

El WordPress actual de institutosar.edu.co **muestra señales de estar comprometido** (enlaces ocultos a casinos y un usuario sospechoso `admlnlx`; ver `../AUDITORIA.md`, sección 2). Instalar un tema nuevo **no lo limpia**. En este orden:

1. Haz una copia de seguridad completa (archivos y base de datos).
2. Elimina el usuario `admlnlx` si nadie lo reconoce y cambia **todas** las contraseñas (WordPress, hosting, FTP, base de datos).
3. Escanea y limpia el sitio con Wordfence o Sucuri, y actualiza WordPress y los plugins.
4. Mejor aún: instala el tema en un **WordPress nuevo y limpio** y lleva solo el contenido que necesites.

---

## Instalación (5 minutos)

1. En el panel de WordPress: **Apariencia › Temas › Añadir nuevo tema › Subir tema**.
2. Elige `sar-moderno.zip` y pulsa **Instalar ahora**, luego **Activar**.
3. Al activarlo, el tema crea automáticamente:
   - las **9 áreas** (Técnicos laborales, Minería, Alturas…), con orden y foto;
   - los **34 programas** con su tipo, duración y norma;
   - la página **Créditos de fotografías**.

   No duplica nada: si un programa o un área ya existe (mismo nombre corto), lo deja como está.
4. Ve a **Ajustes › Enlaces permanentes** y pulsa **Guardar cambios**, para que funcionen las direcciones `/programas/…`.
5. Completa los datos en **Apariencia › Personalizar › Instituto SAR**: contacto, portada, sedes, cursos virtuales y preguntas.

Requisitos: WordPress 6.4 o superior y PHP 8.0 o superior.

---

## Cómo se edita cada cosa

| Quiero cambiar… | Dónde |
|---|---|
| Un programa (nombre, tipo, duración, norma) | **Programas** › editar › caja «Ficha del programa» |
| El plan de estudios de un programa | El contenido principal del programa. Si está vacío, la página ofrece pedirlo por WhatsApp |
| El orden de los programas | **Programas** › editar › «Atributos» › Orden |
| Un área, su foto o su orden | **Programas › Áreas** › editar |
| WhatsApp, teléfono, correo, horario y enlaces | **Apariencia › Personalizar › Instituto SAR › Contacto** |
| Título, texto y foto de la portada | **Apariencia › Personalizar › Instituto SAR › Portada** |
| Sedes, cursos virtuales y preguntas frecuentes | **Apariencia › Personalizar › Instituto SAR › Sedes, cursos virtuales y preguntas** |
| El logo | **Apariencia › Personalizar › Identidad del sitio** |
| El menú | **Apariencia › Menús** (ubicaciones «Menú principal» y «Enlaces del pie»). Sin menú, se usan los enlaces a las secciones de la portada |
| Recrear programas borrados por error | **Herramientas › Contenido SAR** |

**Sobre las fotos:**
- Para la portada y las fotos grandes, usa imágenes de **1600 px de ancho o más**. Si son más pequeñas, el tema las muestra en recuadros, donde se ven nítidas, en lugar de estirarlas.
- Escribe el autor de cada foto en el **«Pie de foto»** del archivo en la Biblioteca de medios. Aparecerá como crédito y en la página de créditos.
- Lo ideal es reemplazar las fotos provisionales (Wikimedia Commons) por **fotos propias del instituto**.

---

## Qué incluye

**Portada:** foto con movimiento lento, curvas de nivel que se dibujan al cargar y siguen el cursor, columna animada de fotos de oficios, credenciales, galería de áreas, catálogo filtrable, corte geológico interactivo de minería, certificados, pasos de inscripción, cursos virtuales, sedes y preguntas frecuentes.

**Páginas:**
- `/programas/` con todos los programas.
- `/programas/<programa>/` para cada programa.
- `/areas/<área>/` con el catálogo filtrado por esa área.
- Créditos de fotografías y una página 404 propia.

**Accesibilidad:** 0 errores en axe-core (WCAG 2.2 AA) en escritorio y móvil. Funciona con teclado, permite zoom y respeta «reducir movimiento». Sin JavaScript se ve todo el contenido.

**SEO:** meta descripción y Open Graph (desactivados automáticamente si usas Yoast, Rank Math o AIOSEO), datos estructurados `EducationalOrganization` y `Course`, y direcciones legibles.

**Seguridad (`inc/seguridad.php`):** oculta la versión de WordPress, desactiva XML-RPC, oculta la lista de usuarios (`/wp-json/wp/v2/users`) y la enumeración `?author=`, usa un mensaje de acceso genérico y añade cabeceras de seguridad.

---

## Estructura de archivos

```
sar-moderno/
├── style.css                 cabecera del tema
├── functions.php             carga los módulos de inc/
├── inc/
│   ├── ayudantes.php         funciones para las plantillas (opciones, WhatsApp, fotos, íconos)
│   ├── tipos.php             tipo «Programa», taxonomía «Área» y sus campos en el panel
│   ├── ajustes.php           Personalizar › Instituto SAR
│   ├── recursos.php          estilos, tipografías y scripts
│   ├── seo.php               descripción, Open Graph y datos estructurados
│   ├── seguridad.php         endurecimiento básico
│   ├── instalacion.php       carga del contenido inicial + Herramientas › Contenido SAR
│   ├── datos-iniciales.php   (generado) programas, áreas, sedes, preguntas…
│   └── curvas.php            (generado) trazados de las curvas de nivel
├── front-page.php            portada
├── single-programa.php       página de cada programa
├── archive-programa.php      /programas/
├── taxonomy-area.php         /areas/<área>/
├── page-creditos.php         créditos de fotografías
├── page.php · index.php · 404.php · header.php · footer.php
├── template-parts/           secciones reutilizables
└── assets/
    ├── css/sar.css           (generado con Tailwind CSS)
    ├── js/sar.js             interacciones, en JavaScript sin dependencias
    ├── vendor/               GSAP y Lenis
    └── img/                  logo y fotos
```

## Para desarrolladores

Desde `proyectos/instituto-sar/`:

```bash
npm run tema:datos   # regenera inc/datos-iniciales.php e inc/curvas.php desde src/data/
npm run tema:css     # recompila assets/css/sar.css (Tailwind lee las clases de las plantillas PHP)
npm run tema:zip     # crea wordpress/sar-moderno.zip
```

Al cambiar clases en las plantillas PHP o en `sar.js`, vuelve a ejecutar `npm run tema:css`.
