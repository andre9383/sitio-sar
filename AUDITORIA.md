# Auditoría del sitio web del Instituto SAR

**Sitio revisado:** https://www.institutosar.edu.co/ (con foco en `/carreras-tecnicas/`)
**Fecha:** 13 de noviembre de 2026
**Método:** revisión del código fuente, navegación automatizada en escritorio (1440 px) y móvil (390 px), capturas de pantalla, medición de carga y revisión de las 8 páginas del menú.

---

## 1. Resumen

El sitio cumple lo mínimo (tiene datos de contacto y la lista de programas), pero **no ayuda a que una persona elija un programa ni a que se inscriba**. La información está dispersa entre un carrusel de 32 diapositivas, textos en mayúsculas sin formato y un pie de página que repite lo mismo en cada página.

Además, hay **señales claras de que el WordPress fue comprometido** (enlaces ocultos a casinos). Esto es lo más urgente: perjudica el posicionamiento en Google y la confianza en el instituto.

| Área | Estado | Prioridad |
|---|---|---|
| Seguridad | 🔴 Indicios de hackeo | Inmediata |
| Arquitectura de la información | 🔴 Programas dispersos y sin estructura | Alta |
| Experiencia de usuario y conversión | 🔴 Sin llamados a la acción ni WhatsApp | Alta |
| Accesibilidad | 🟠 Zoom bloqueado, sin títulos, imágenes sin texto alternativo | Alta |
| SEO | 🟠 Sin descripción, sin H1, títulos genéricos | Media |
| Diseño visual | 🟠 Desactualizado (tema Divi de 2021) | Media |
| Rendimiento | 🟢 Liviano (13 peticiones, carga en unos 3,5 s) | Baja |

---

## 2. Hallazgos críticos de seguridad

> Estos hallazgos se obtuvieron solo observando lo que cualquier visitante puede ver. No se intentó acceder al panel ni explotar nada.

1. **Enlaces de spam ocultos en la página de inicio.** El HTML contiene tres enlaces a sitios de casino (`sportiumcasino.it.com`, `posido-hu.hu.net`, `starburstgame.cz`) escondidos fuera de la pantalla con `position:absolute; left:-7333px`. Es la técnica típica de un WordPress hackeado para vender enlaces. Google penaliza esto y puede marcar el sitio como peligroso.
2. **Usuario administrador sospechoso.** La API pública (`/wp-json/wp/v2/users`) muestra un usuario llamado **`admlnlx`**, con una «l» donde debería ir una «i» (imitando a «admin»). Es un patrón común de cuentas puerta trasera creadas por atacantes.
3. **Lista de usuarios expuesta.** Cualquiera puede ver los nombres de usuario del sitio en esa API, lo que facilita los ataques de fuerza bruta.
4. **Página de acceso abierta** (`/wp-login.php`) sin protección visible, y **sin cabeceras de seguridad** (HSTS, CSP ni X-Frame-Options).

**Acciones recomendadas (en este orden):**
1. Hacer una copia de seguridad completa (archivos y base de datos).
2. Revisar y eliminar el usuario `admlnlx` si nadie del instituto lo reconoce. Cambiar todas las contraseñas (WordPress, hosting, FTP y base de datos).
3. Limpiar el código inyectado y escanear el sitio con Wordfence o Sucuri.
4. Actualizar WordPress, el tema Divi (versión 4.10.1, de 2021) y todos los plugins.
5. Bloquear la enumeración de usuarios, limitar los intentos de acceso y activar la verificación en dos pasos.
6. Revisar Google Search Console por avisos de seguridad y pedir una nueva revisión cuando esté limpio.

---

## 3. Arquitectura de la información

### Problemas
- **La página «Carreras técnicas» no tiene ningún título** (0 etiquetas H1 a H3). Solo hay seis párrafos en mayúsculas sostenidas, con guiones al final y datos mezclados (programa, duración y dirección en la misma línea).
- **Los programas están repartidos en cuatro lugares distintos:** el carrusel de inicio (32 diapositivas que nadie verá completas), la página de carreras, el pie de página y el campus virtual. No hay un catálogo.
- **No hay una página por programa.** Nadie puede compartir el enlace de un curso ni encontrarlo en Google.
- **«Cursos virtuales y diplomados»** (`/10498-2/`, una URL sin nombre) solo muestra una imagen. Los cursos reales están en el campus Moodle, que tiene otro diseño, otra marca y cursos duplicados («Trabajo en alturas» aparece dos veces), todos con «Profesor: Administrador Usuario».
- **La página de PQRSD no muestra contenido visible**: solo el pie de página.
- **Las sedes de Ubaté y Duitama no tienen dirección.**
- **Los íconos de redes sociales enlazan a `#`**, es decir, a ninguna parte.
- El correo es una cuenta de Gmail (`itdh.sar@gmail.com`), lo que resta formalidad frente a un dominio `.edu.co`.

### Nueva estructura propuesta (implementada en el prototipo)

```
Inicio
├── Portada: propuesta de valor + 2 acciones (Ver programas / WhatsApp) + credenciales
├── ¿En qué quieres formarte?  → galería de 9 áreas con foto (filtra el catálogo)
├── Programas                  → catálogo único: búsqueda + filtros por área (34 programas)
│   └── /programas/[programa]  → subpágina por programa (34 páginas)
│        ficha · plan de estudios · cómo inscribirte · programas relacionados
├── Certificación en minería   → explicación visual de cielo abierto vs. subterránea, niveles de 16 h y 40 h
├── Verificar certificado      → acceso directo para empresas
├── Cómo inscribirte           → 4 pasos
├── Cursos virtuales           → 24 cursos + entrada al campus
├── Sedes                      → 3 sedes con horario y «Cómo llegar»
├── Preguntas frecuentes
└── Pie: contacto, PQRSD, campus, licencias
```

Los 34 programas se agruparon en **9 áreas**: técnicos laborales, minería, alturas y espacios confinados, emergencias y salud, transporte y seguridad vial, gas domiciliario, maquinaria e industria, gestión y calidad, y belleza y servicios.

---

## 4. Puntos de calor: dónde poner cada información

Los mapas de calor y los estudios de seguimiento ocular muestran patrones estables. En **escritorio** se lee en «F»: la primera franja horizontal, el borde izquierdo y la primera pantalla concentran casi toda la atención. En **móvil**, la primera pantalla y la **zona del pulgar** (la parte inferior) son las más tocadas.

> Estos puntos se basan en patrones conocidos, no en mediciones de este sitio. Recomendamos instalar **Microsoft Clarity** (gratuito) para obtener mapas de calor reales a las dos semanas de publicar el sitio nuevo.

| Zona | Atención | Qué hay hoy | Qué debe ir |
|---|---|---|---|
| Barra superior (escritorio) | Muy alta | Teléfono y correo en letra pequeña, íconos rotos | Logo, menú corto y **botón de WhatsApp** siempre visible |
| Titular de portada (arriba a la izquierda) | Muy alta | 7 líneas de texto centrado en mayúsculas sobre una foto | Una frase clara de qué es SAR y **2 botones** |
| Primera pantalla, parte baja | Alta | Puntos del carrusel | **Credenciales**: MinTrabajo, horarios, sedes, licencia |
| Segunda pantalla | Media-alta | Pie de página (la página se acaba) | **Áreas con foto** y **catálogo filtrable** |
| Borde izquierdo al bajar | Media | Texto corrido | Nombres de los programas alineados a la izquierda, fáciles de recorrer |
| Zona del pulgar (móvil) | Muy alta | Nada | **Barra fija con WhatsApp y llamada** |
| Pie de página | Baja | Información clave repetida | Contacto, PQRSD, licencias y enlaces secundarios |

---

## 5. Experiencia de usuario y conversión

- **No hay ningún botón de acción.** Para inscribirse hay que copiar el teléfono a mano. Se añadió WhatsApp con un mensaje ya escrito según el programa (por ejemplo: «Hola, quiero información sobre: Trabajo en alturas…»).
- **El carrusel de 32 diapositivas** esconde el 97 % de la oferta: la gente ve una o dos diapositivas como mucho. Se reemplazó por un catálogo con búsqueda.
- **No se pueden comparar programas** porque falta la duración y la norma de la mayoría. El catálogo muestra el tipo, la duración y la norma en cada fila.
- **No se explica cómo inscribirse.** Se añadió un proceso de 4 pasos.
- **La verificación de certificados** (útil para las empresas que contratan) estaba escondida en el menú. Ahora tiene su propia sección destacada.

---

## 6. Accesibilidad (WCAG 2.2)

| Problema | Criterio | Corrección en el prototipo |
|---|---|---|
| `maximum-scale=1, user-scalable=0`: impide hacer zoom en el móvil | 1.4.4 Redimensionar texto | Se permite el zoom |
| Páginas sin títulos jerárquicos | 1.3.1 Información y relaciones | H1 único, H2 por sección y H3 por programa |
| 3 de 4 imágenes sin texto alternativo | 1.1.1 Contenido no textual | Texto alternativo descriptivo o vacío en imágenes decorativas |
| Texto en mayúsculas sostenidas | Legibilidad | Mayúsculas y minúsculas normales |
| Pie «Diseñado por…» con contraste muy bajo | 1.4.3 Contraste | Todos los textos con contraste AA o superior |
| Sin enlace para saltar al contenido | 2.4.1 Evitar bloques | Enlace «Saltar a los programas» |
| Animaciones sin control | 2.3.3 Animación por interacción | Se respeta «reducir movimiento» del sistema |
| Foco del teclado poco visible | 2.4.7 Foco visible | Contorno verde de 3 px |

---

## 7. SEO

- **Sin meta descripción** en ninguna página revisada, y el título de inicio es `www.institutosar.edu.co |`.
- **Sin etiquetas Open Graph**: al compartir en WhatsApp o Facebook no sale imagen ni descripción.
- **Sin datos estructurados.** El prototipo incluye `EducationalOrganization` con sus sedes.
- **URLs sin significado** (`/10498-2/`). El prototipo usa URLs como `/programas/trabajo-en-alturas`.
- **Los enlaces de spam** (sección 2) dañan directamente el posicionamiento.

---

## 8. Diseño visual e identidad

**Se conserva la identidad institucional:**
- **Logo oficial** de Ingeniería & Servicios SAR, en versión original y en blanco para fondos oscuros.
- **Verde del logo `#008D36`** y **verde institucional `#7CC68D`** (el de la barra superior y el pie actuales). Para botones y textos pequeños se usa un tono un punto más oscuro (`#007A2F`), porque `#008D36` sobre blanco tiene un contraste de 4,32:1 y no llega al mínimo AA de 4,5:1.
- **Tipografías del sitio actual:** **Barlow** para títulos y **Open Sans** para el texto.

**Lo que cambia:**
- **Fondo de portada animado e interactivo:** fotografías reales de los oficios que se alternan con un zoom lento, curvas de nivel topográficas (una referencia a la minería y al terreno) que se dibujan al cargar y se mueven con el cursor, e indicadores para cambiar de foto.
- **Galería de oficios** con fotos reales: zoom al pasar el cursor y, al hacer clic, filtro del catálogo.
- **Corte geológico interactivo** para explicar la diferencia entre minería a cielo abierto y subterránea.
- **Catálogo con animaciones** al filtrar, y subpáginas con la foto de su área.
- Desplazamiento suave (Lenis) y animaciones con GSAP y Motion. Todo se desactiva si la persona prefiere reducir el movimiento.

**Legibilidad sobre fotografías (verificada):**
- Ningún texto depende de la foto que tenga detrás: el velo verde es casi sólido donde hay texto, las credenciales van sobre una banda propia y los títulos de la galería sobre un degradado sólido.
- Se verificó con **axe-core** (0 violaciones de contraste WCAG AA en inicio, subpáginas y créditos, en escritorio y móvil) y con una medición píxel a píxel del fondo real detrás de cada texto sobre foto.
- **Calidad de imagen:** las fotos solo se usan a pantalla completa si miden 1600 px o más. Las de menor resolución se muestran en recuadros pequeños, donde se ven nítidas.

**Recomendaciones de marca:**
- El logo actual es un PNG de 342 × 147 px. Conviene **vectorizarlo (SVG)** para que se vea nítido en pantallas de alta resolución.
- **Reemplazar las fotos de archivo por fotos propias** de clases, prácticas y egresados. Las fotos reales del instituto generan más confianza que cualquier banco de imágenes.

---

## 9. Tecnología

| Hoy | Propuesta |
|---|---|
| WordPress 7.1.4 + tema Divi 4.10.1 (2021) + jQuery | Next.js 16 + Tailwind CSS 4 (sitio estático, muy rápido y sin base de datos que hackear) |
| Contenido mezclado con el diseño en el constructor visual | Contenido en un solo archivo de datos (`src/data/sitio.ts`): añadir un programa es añadir una línea |
| Campus Moodle con otra identidad | Mantener Moodle, pero aplicarle el logo, los colores y las tipografías del instituto |

Si el instituto prefiere seguir con WordPress para editar sin programar, se puede usar **WordPress como gestor de contenido sin interfaz propia** (headless) y este diseño como sitio público.

---

## 10. Contenido que el instituto debe completar

El prototipo **no inventa datos**. Estos campos faltan en el sitio actual y hay que confirmarlos:

- [ ] Direcciones exactas de las sedes de Ubaté–Cucunubá y Paipa–Duitama.
- [ ] Duración de los 28 cursos que no la publican.
- [ ] Plan de estudios de cada programa (hoy la subpágina ofrece pedirlo por WhatsApp).
- [ ] Requisitos de inscripción y valores, o al menos rangos.
- [ ] Enlaces reales de Facebook e Instagram.
- [ ] Correo con el dominio propio (por ejemplo, `inscripciones@institutosar.edu.co`).
- [ ] Fotos propias del instituto para reemplazar las de Wikimedia Commons. Prioridades: **alturas, transporte y gas** (hoy sin foto, con fondo de curvas de nivel), **minería subterránea** (hoy se usa una foto de mina a cielo abierto) y fotos en alta resolución para la portada (varias provisionales son de 500 px y se ven pixeladas a pantalla completa).
- [ ] Soporte de la certificación ISO 9001 mencionada en el pie actual (no se incluyó en el prototipo porque no hay número de certificado ni ente certificador).

---

## 11. Plan de trabajo sugerido

| Semana | Tarea |
|---|---|
| 1 | Limpieza de seguridad del WordPress actual (sección 2) |
| 1–2 | Completar el contenido pendiente (sección 10) y tomar fotos propias |
| 2–3 | Ajustar el prototipo con el contenido final y publicarlo en Vercel o Netlify con el dominio `.edu.co` |
| 3 | Instalar Microsoft Clarity y Google Search Console |
| 5 | Revisar los mapas de calor reales y ajustar la ubicación de los llamados a la acción |

---

## Capturas

**Antes**

| Carreras técnicas (escritorio) | Carreras técnicas (móvil) | Inicio |
|---|---|---|
| ![](docs/capturas/antes-carreras-escritorio.jpg) | ![](docs/capturas/antes-carreras-movil.jpg) | ![](docs/capturas/antes-inicio-escritorio.jpg) |

**Después**

| Portada (escritorio) | Portada (móvil) |
|---|---|
| ![](docs/capturas/despues-portada-mina.jpg) | ![](docs/capturas/despues-portada-movil.jpg) |

| Galería de oficios | Catálogo filtrado |
|---|---|
| ![](docs/capturas/despues-oficios.jpg) | ![](docs/capturas/despues-catalogo.jpg) |

| Subpágina de programa | Móvil |
|---|---|
| ![](docs/capturas/despues-subpagina.jpg) | ![](docs/capturas/despues-movil.jpg) |
