<?php
/**
 * Una publicación del blog: título, fecha, foto destacada, texto y otras publicaciones.
 */

defined('ABSPATH') || exit;

get_header();
while (have_posts()) :
	the_post();
	$sar_foto = has_post_thumbnail() ? sar_foto_adjunto((int) get_post_thumbnail_id()) : null;
	$sar_mas  = array_slice(array_filter(sar_noticias(4), fn($n) => $n->ID !== get_the_ID()), 0, 3);
	?>
	<div class="n-lectura" aria-hidden="true"></div>
	<article>
		<header class="b-contenedor n-articulo__cabeza">
			<time class="aparece" datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
			<h1 class="aparece"><?php the_title(); ?></h1>
		</header>
		<?php if ($sar_foto) : ?>
			<figure class="b-contenedor n-articulo__foto r-foto revelar"><img src="<?php echo esc_url($sar_foto['url']); ?>" alt="<?php echo esc_attr($sar_foto['alt']); ?>" fetchpriority="high"></figure>
		<?php endif; ?>
		<div class="b-contenedor n-articulo__texto"><div class="b-prosa"><?php the_content(); ?></div></div>
	</article>
	<?php if ($sar_mas) : ?>
		<section class="n-seccion n-seccion--suave" aria-labelledby="t-mas">
			<div class="b-contenedor">
				<h2 id="t-mas" class="n-titulo"><?php esc_html_e('Sigue leyendo', 'sar-moderno'); ?></h2>
				<ul class="n-posts">
					<?php foreach ($sar_mas as $n) : ?><li class="revelar"><?php get_template_part('template-parts/tarjeta-entrada', null, ['entrada' => $n]); ?></li><?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif;
endwhile;
get_footer();
