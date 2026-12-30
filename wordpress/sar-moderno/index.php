<?php
/**
 * Plantilla general: publicaciones, búsquedas y cualquier vista sin plantilla propia.
 */

defined('ABSPATH') || exit;

get_header();
$sar_titulo = match (true) {
	is_search()                                   => sprintf(__('Resultados para «%s»', 'sar-moderno'), get_search_query()),
	is_home() && get_option('page_for_posts') > 0 => get_the_title((int) get_option('page_for_posts')),
	is_archive()                                  => wp_strip_all_tags(get_the_archive_title()),
	default                                       => __('Publicaciones', 'sar-moderno'),
};
get_template_part('template-parts/cabeza-pagina', null, ['titulo' => $sar_titulo]);
?>
<div class="b-contenedor n-seccion n-seccion--corta">
	<?php if (have_posts()) : ?>
		<ul class="n-posts">
			<?php while (have_posts()) : the_post(); ?>
				<li class="revelar"><?php get_template_part('template-parts/tarjeta-entrada', null, ['entrada' => get_post()]); ?></li>
			<?php endwhile; ?>
		</ul>
		<?php the_posts_pagination(['prev_text' => __('Anterior', 'sar-moderno'), 'next_text' => __('Siguiente', 'sar-moderno')]); ?>
	<?php else : ?>
		<p class="n-entrada"><?php esc_html_e('No hay resultados. Prueba con otra búsqueda o revisa el catálogo de programas.', 'sar-moderno'); ?></p>
		<div class="b-acciones"><a href="<?php echo esc_url(get_post_type_archive_link('programa')); ?>" class="b-boton b-boton--verde"><?php esc_html_e('Ver programas', 'sar-moderno'); ?></a></div>
	<?php endif; ?>
</div>
<?php
get_footer();
