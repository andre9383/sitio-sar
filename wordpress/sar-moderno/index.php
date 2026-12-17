<?php
/**
 * Plantilla general (entradas del blog, búsquedas y cualquier vista sin plantilla propia).
 */

defined('ABSPATH') || exit;

get_header();
?>
<div class="mx-auto max-w-3xl px-4 py-16 sm:px-6">
	<h1 class="text-4xl font-extrabold sm:text-5xl"><?php echo esc_html(is_search() ? sprintf(__('Resultados para «%s»', 'sar-moderno'), get_search_query()) : wp_get_document_title()); ?></h1>
	<?php if (have_posts()) : ?>
		<ul class="mt-10 divide-y divide-linea border-y border-linea">
			<?php while (have_posts()) : the_post(); ?>
				<li class="py-5">
					<a href="<?php the_permalink(); ?>" class="font-display text-2xl font-bold hover:text-marca"><?php the_title(); ?></a>
					<p class="mt-1 text-gris"><?php echo esc_html(get_the_excerpt()); ?></p>
				</li>
			<?php endwhile; ?>
		</ul>
		<div class="mt-8"><?php the_posts_pagination(); ?></div>
	<?php else : ?>
		<p class="mt-6 text-gris"><?php esc_html_e('No hay resultados. Prueba con otra búsqueda o revisa el catálogo de programas.', 'sar-moderno'); ?></p>
		<a href="<?php echo esc_url(get_post_type_archive_link('programa')); ?>" class="mt-6 inline-flex rounded-full bg-marca px-5 py-3 font-bold text-white"><?php esc_html_e('Ver programas', 'sar-moderno'); ?></a>
	<?php endif; ?>
</div>
<?php
get_footer();
