<?php
/**
 * Template Name: Créditos de fotografías
 *
 * Lista automáticamente el autor y la licencia de cada foto usada en el sitio.
 */

defined('ABSPATH') || exit;

$sar_fotos = [];
foreach (array_merge([sar_foto_portada()], array_map('sar_foto_area', sar_areas()), array_map('sar_foto_programa', sar_programas()), array_map('sar_foto_pro', ['institucion', 'podcast', 'contacto'])) as $sar_foto) {
	if ($sar_foto && (sar_credito($sar_foto) || $sar_foto['fuente'])) {
		$sar_fotos[$sar_foto['url']] = $sar_foto;
	}
}

get_header();
?>
<?php get_template_part('template-parts/cabeza-pagina', null, ['entrada' => __('Fotografías usadas en este sitio, con su autor o su licencia. Las personas de las fotos de Adobe Stock son modelos.', 'sar-moderno')]); ?>
<div class="b-contenedor py-16">
	<?php while (have_posts()) : the_post(); ?>
		<div class="contenido mt-4"><?php the_content(); ?></div>
	<?php endwhile; ?>
	<ul class="mt-10 divide-y divide-linea border-y border-linea">
		<?php foreach ($sar_fotos as $f) : ?>
			<li class="py-4">
				<p class="font-semibold"><?php echo esc_html($f['alt'] ?: basename($f['url'])); ?></p>
				<p class="text-sm text-gris">
					<?php echo esc_html(sar_credito($f) ?: $f['licencia']); ?>.
					<?php if (!empty($f['fuente'])) : ?>
						<a href="<?php echo esc_url($f['fuente']); ?>" class="text-marca underline underline-offset-2" target="_blank" rel="noopener"><?php esc_html_e('Ver original', 'sar-moderno'); ?></a>
					<?php endif; ?>
				</p>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
<?php
get_footer();
