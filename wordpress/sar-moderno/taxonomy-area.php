<?php
/**
 * Página de un área (/areas/mineria/): el catálogo empieza filtrado por esa área.
 */

defined('ABSPATH') || exit;

$sar_area = get_queried_object();

get_header();
get_template_part('template-parts/catalogo', null, ['area' => $sar_area->slug, 'titulo' => $sar_area->name]);
get_template_part('template-parts/secciones', null, ['seccion' => 'pasos']);
get_footer();
