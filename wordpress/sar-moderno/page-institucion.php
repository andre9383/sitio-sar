<?php
/**
 * Template Name: Institución
 * Quiénes somos, misión, visión, principios, valores y licencias (contenido editable en la página),
 * con las cifras y sedes del instituto.
 */

defined('ABSPATH') || exit;

get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/cabeza-pagina', null, ['sobre' => __('Institución', 'sar-moderno'), 'entrada' => __('Educación para el Trabajo y el Desarrollo Humano desde Yopal, Casanare.', 'sar-moderno')]);
	?>
	<div class="b-contenedor b-pagina">
		<aside class="b-pagina__lado">
			<div class="b-dato revelar"><b><?php echo esc_html((string) sar_conteo_cursos()); ?></b><span><?php esc_html_e('programas y cursos', 'sar-moderno'); ?></span></div>
			<div class="b-dato revelar"><b>40 h · 16 h</b><span><?php esc_html_e('niveles de certificación en minería autorizados por MinTrabajo', 'sar-moderno'); ?></span></div>
			<div class="b-dato revelar"><b><?php echo esc_html((string) count(sar_sedes())); ?></b><span><?php esc_html_e('sedes', 'sar-moderno'); ?>: <?php echo esc_html(implode(', ', array_map(fn($s) => $s['ciudad'], sar_sedes()))); ?></span></div>
			<a class="b-boton b-boton--verde b-boton--ancho" href="<?php echo esc_url(home_url('/#programas')); ?>"><?php esc_html_e('Ver programas', 'sar-moderno'); ?></a>
		</aside>
		<article class="b-prosa revelar"><?php the_content(); ?></article>
	</div>
	<?php
endwhile;
get_footer();
