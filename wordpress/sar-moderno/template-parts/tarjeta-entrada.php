<?php
/**
 * Tarjeta de una publicación del blog. Recibe $args['entrada'] (WP_Post).
 */

defined('ABSPATH') || exit;

$post = $args['entrada'];
$foto = has_post_thumbnail($post) ? sar_foto_adjunto((int) get_post_thumbnail_id($post)) : null;
?>
<a href="<?php echo esc_url(get_permalink($post)); ?>" class="n-post">
	<span class="n-prog__img"><?php if ($foto) : ?><img src="<?php echo esc_url($foto['url']); ?>" alt="" loading="lazy" decoding="async"><?php else : echo sar_curvas('mosaico', 'n-areas__curvas', '0 0 720 480', 0.7, 0.35); endif; ?></span>
	<span class="n-prog__cuerpo">
		<time datetime="<?php echo esc_attr(get_the_date('c', $post)); ?>"><?php echo esc_html(get_the_date('', $post)); ?></time>
		<b><?php echo esc_html(get_the_title($post)); ?></b>
		<small><?php echo esc_html(wp_trim_words(get_the_excerpt($post), 22)); ?></small>
		<span class="n-prog__ir"><?php esc_html_e('Leer', 'sar-moderno'); ?><?php echo sar_icono('flecha', 'b-ico'); ?></span>
	</span>
</a>
