<?php
/**
 * Listado de todos los programas (/programas/).
 */

defined('ABSPATH') || exit;

get_header();
get_template_part('template-parts/catalogo', null, ['titulo' => __('Todos los programas', 'sar-moderno')]);
get_template_part('template-parts/secciones', null, ['seccion' => 'pasos']);
get_footer();
