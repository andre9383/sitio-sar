<?php
/**
 * SAR Moderno: funciones del tema.
 *
 * Cada archivo de inc/ cumple una función:
 * - ayudantes.php    utilidades para las plantillas (opciones, WhatsApp, fotos, programas)
 * - tipos.php        tipo de contenido «Programa», taxonomía «Área» y sus campos
 * - ajustes.php      datos del instituto editables en Apariencia › Personalizar › Instituto SAR
 * - recursos.php     carga de estilos, tipografías y scripts
 * - seo.php          descripción, datos estructurados y títulos
 * - seguridad.php    endurecimiento básico (ver AUDITORIA.md, sección 2)
 * - instalacion.php  carga los 34 programas y 9 áreas al activar el tema
 * - paginas.php      páginas Institución, Contáctanos y PQRSD, formularios y redirecciones del sitio anterior
 */

defined('ABSPATH') || exit;

define('SAR_VERSION', '2.2.0');
define('SAR_DIR', get_template_directory());
define('SAR_URI', get_template_directory_uri());

foreach (['ayudantes', 'tipos', 'ajustes', 'recursos', 'seo', 'seguridad', 'instalacion', 'paginas'] as $sar_archivo) {
	require_once SAR_DIR . "/inc/{$sar_archivo}.php";
}

add_action('after_setup_theme', function () {
	load_theme_textdomain('sar-moderno', SAR_DIR . '/languages');
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets']);
	add_theme_support('custom-logo', ['height' => 147, 'width' => 342, 'flex-height' => true, 'flex-width' => true]);
	add_theme_support('responsive-embeds');
	register_nav_menus([
		'principal' => __('Menú principal', 'sar-moderno'),
		'pie'       => __('Enlaces del pie de página', 'sar-moderno'),
	]);
});
