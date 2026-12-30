<?php
/**
 * Página «Publicaciones» (/publicaciones/): todas las entradas del blog.
 */

defined('ABSPATH') || exit;

get_header();
the_post();
get_template_part('template-parts/cabeza-pagina', null, ['entrada' => __('Noticias, fechas de inicio y consejos de seguridad del Instituto SAR.', 'sar-moderno')]);
$sar_entradas = sar_noticias(60);
?>
<div class="b-contenedor n-seccion n-seccion--corta">
	<?php if ($sar_entradas) : ?>
		<ul class="n-posts">
			<?php foreach ($sar_entradas as $n) : ?><li class="revelar"><?php get_template_part('template-parts/tarjeta-entrada', null, ['entrada' => $n]); ?></li><?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p class="n-entrada"><?php esc_html_e('Pronto publicaremos aquí las novedades del instituto.', 'sar-moderno'); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
