<?php
/**
 * Template Name: PQRSD
 * Peticiones, quejas, reclamos, sugerencias y denuncias con número de radicado.
 */

defined('ABSPATH') || exit;

get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/cabeza-pagina', null, ['sobre' => __('Atención al ciudadano', 'sar-moderno'), 'entrada' => __('Peticiones, quejas, reclamos, sugerencias y denuncias.', 'sar-moderno')]);
	?>
	<div class="b-contenedor b-pagina">
		<aside class="b-pagina__lado">
			<ol class="b-pasos-v revelar">
				<li><b><?php esc_html_e('Radica', 'sar-moderno'); ?></b><?php esc_html_e('Llena el formulario. Recibes un número de radicado.', 'sar-moderno'); ?></li>
				<li><b><?php esc_html_e('Seguimiento', 'sar-moderno'); ?></b><?php esc_html_e('Tu solicitud queda registrada y la revisa la dirección del instituto.', 'sar-moderno'); ?></li>
				<li><b><?php esc_html_e('Respuesta', 'sar-moderno'); ?></b><?php esc_html_e('Te respondemos por correo dentro de 15 días hábiles.', 'sar-moderno'); ?></li>
			</ol>
			<p class="b-nota revelar"><?php printf(esc_html__('También puedes escribir a %s indicando «PQRSD» en el asunto.', 'sar-moderno'), '<a href="mailto:' . esc_attr(sar_opcion('correo')) . '">' . esc_html(sar_opcion('correo')) . '</a>'); ?></p>
		</aside>
		<div id="formulario" class="revelar">
			<div class="b-prosa"><?php the_content(); ?></div>
			<?php sar_formulario('pqrsd'); ?>
		</div>
	</div>
	<?php
endwhile;
get_footer();
