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
	?>
	<article class="mx-auto max-w-3xl px-4 py-16 sm:px-6">
		<h1 class="text-4xl font-extrabold sm:text-5xl"><?php the_title(); ?></h1>
		<div class="contenido mt-8"><?php the_content(); ?></div>
	</article>
	<?php
endwhile;
get_footer();
