<?php
/**
 * Páginas normales (Institución, PQRSD, etc.).
 */

defined('ABSPATH') || exit;

get_header();
while (have_posts()) :
	the_post();
	// Páginas del campus virtual y de verificación (plugin SAR Plataforma): ancho completo, el plugin trae su propio encabezado.
	if (has_shortcode(get_post()->post_content, 'sar_campus') || has_shortcode(get_post()->post_content, 'sar_verificar_certificado') || has_shortcode(get_post()->post_content, 'sar_verificar_diploma')) {
		echo '<div class="b-pagina-app">';
		the_content();
		echo '</div>';
		continue;
	}
	// Podcast (plugin SAR Plataforma): encabezado del tema con foto y episodios a todo el ancho.
	if (has_shortcode(get_post()->post_content, 'sar_podcast')) {
		get_template_part('template-parts/cabeza-pagina', null, ['foto' => 'podcast', 'entrada' => __('Conversaciones cortas sobre trabajo seguro, oficios y formación, para escuchar camino al turno.', 'sar-moderno')]);
		echo '<div class="b-contenedor n-seccion n-seccion--corta">';
		the_content();
		echo '</div>';
		continue;
	}
	?>
	<?php get_template_part('template-parts/cabeza-pagina'); ?>
	<div class="b-contenedor" style="padding-block:3rem 5rem"><article class="b-prosa"><?php the_content(); ?></article></div>
	<?php
endwhile;
get_footer();
