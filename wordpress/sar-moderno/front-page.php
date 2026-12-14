<?php
/**
 * Portada del sitio.
 */

defined('ABSPATH') || exit;

get_header();
get_template_part('template-parts/portada');
get_template_part('template-parts/oficios');
get_template_part('template-parts/catalogo');
get_template_part('template-parts/mineria');
foreach (['certificados', 'pasos', 'virtual', 'sedes', 'preguntas'] as $sar_seccion) {
	get_template_part('template-parts/secciones', null, ['seccion' => $sar_seccion]);
}
get_footer();
