<?php
/**
 * Tarjeta de un programa con su propia foto. Recibe $args['programa'] (WP_Post).
 */

defined('ABSPATH') || exit;

$post = $args['programa'];
$p    = sar_programa($post->ID);
$area = sar_area_de($post);
$foto = sar_foto_programa($post);
?>
<a href="<?php echo esc_url(get_permalink($post)); ?>" class="n-prog">
	<span class="n-prog__img"><?php if ($foto) : ?><img <?php echo sar_src($foto, '(min-width: 48rem) 27rem, 8rem'); ?> alt="" loading="lazy" decoding="async"><?php endif; ?></span>
	<span class="n-prog__cuerpo">
		<span class="n-prog__tipo <?php echo esc_attr('es-' . sanitize_title($p['tipo'])); ?>"><?php echo esc_html($p['tipo']); ?></span>
		<b><?php echo esc_html(get_the_title($post)); ?></b>
		<small><?php echo esc_html(implode(' · ', array_filter([$p['duracion'], $p['norma'], $area ? $area->name : '']))); ?></small>
		<span class="n-prog__ir"><?php esc_html_e('Ver programa', 'sar-moderno'); ?><?php echo sar_icono('flecha', 'b-ico'); ?></span>
	</span>
</a>
