<?php
/**
 * Estilos, tipografías y scripts.
 */

defined('ABSPATH') || exit;

add_action('wp_enqueue_scripts', function () {
	wp_enqueue_style('sar', SAR_URI . '/assets/css/sar.css', [], filemtime(SAR_DIR . '/assets/css/sar.css'));
	wp_enqueue_style('sar-blanco', SAR_URI . '/assets/css/blanco.css', ['sar'], filemtime(SAR_DIR . '/assets/css/blanco.css'));
	// Rediseño 3.0: tipografías Archivo y Figtree (licencia OFL, dentro del tema), colores, fotos y animaciones.
	wp_enqueue_style('sar-renovado', SAR_URI . '/assets/css/renovado.css', ['sar-blanco'], filemtime(SAR_DIR . '/assets/css/renovado.css'));

	// GSAP (licencia estándar de GSAP, gratuita) y Lenis (MIT), incluidos en el tema.
	wp_enqueue_script('gsap', SAR_URI . '/assets/vendor/gsap.min.js', [], '3.15.1', ['in_footer' => true, 'strategy' => 'defer']);
	wp_enqueue_script('lenis', SAR_URI . '/assets/vendor/lenis.min.js', [], '1.3.27', ['in_footer' => true, 'strategy' => 'defer']);
	wp_enqueue_script('sar', SAR_URI . '/assets/js/sar.js', ['gsap', 'lenis'], filemtime(SAR_DIR . '/assets/js/sar.js'), ['in_footer' => true, 'strategy' => 'defer']);
});

add_action('wp_head', function () {
	foreach (['archivo', 'figtree'] as $fuente) {
		printf("<link rel=\"preload\" href=\"%s\" as=\"font\" type=\"font/woff2\" crossorigin>\n", esc_url(SAR_URI . "/assets/fonts/{$fuente}.woff2"));
	}
}, 2);

/* El tema no usa el editor de bloques en la parte pública: se retiran sus estilos para cargar menos. */
add_action('wp_enqueue_scripts', function () {
	if (is_front_page() || is_singular('programa') || is_post_type_archive('programa') || is_tax('area')) {
		wp_dequeue_style('wp-block-library');
		wp_dequeue_style('global-styles');
		wp_dequeue_style('classic-theme-styles');
	}
}, 100);

/* Marca que hay JavaScript, antes de pintar, para que las animaciones de aparición nunca oculten contenido sin JS. */
add_action('wp_head', function () {
	echo "<script>document.documentElement.classList.add('con-js')</script>\n";
}, 1);
