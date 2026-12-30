<?php
/**
 * Portada del sitio.
 */

defined('ABSPATH') || exit;

get_header();
// Orden según lo que busca cada visitante: qué estudiar, certificación en minería, cursos virtuales, verificar un
// certificado, cómo inscribirse, quiénes somos, contenidos (podcast y publicaciones), dónde estamos y contacto.
get_template_part('template-parts/portada');
get_template_part('template-parts/oficios');
get_template_part('template-parts/catalogo');
get_template_part('template-parts/mineria');
foreach (['virtual', 'certificados', 'pasos', 'institucion', 'podcast', 'noticias', 'sedes', 'preguntas', 'cierre'] as $sar_seccion) {
	get_template_part('template-parts/secciones', null, ['seccion' => $sar_seccion]);
}
get_footer();
