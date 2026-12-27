<?php
/**
 * Template Name: Contáctanos
 * Datos de contacto, sedes y formulario seguro.
 */

defined('ABSPATH') || exit;

get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/cabeza-pagina', null, ['foto' => 'contacto', 'entrada' => __('Elige el canal que prefieras. Para inscripciones rápidas usa WhatsApp.', 'sar-moderno')]);
	?>
	<div class="b-contenedor b-pagina">
		<aside class="b-pagina__lado">
			<a class="b-contacto revelar" href="<?php echo esc_url(sar_whatsapp(__('Hola, quiero información sobre los programas del Instituto SAR.', 'sar-moderno'))); ?>" target="_blank" rel="noopener"><?php echo sar_icono('whatsapp', 'b-ico'); ?><span><b>WhatsApp</b><?php echo esc_html(sar_opcion('telefono')); ?></span></a>
			<a class="b-contacto revelar" href="<?php echo esc_attr(sar_tel()); ?>"><?php echo sar_icono('telefono', 'b-ico'); ?><span><b><?php esc_html_e('Teléfono', 'sar-moderno'); ?></b><?php echo esc_html(sar_opcion('telefono')); ?></span></a>
			<a class="b-contacto revelar" href="mailto:<?php echo esc_attr(sar_opcion('correo')); ?>"><?php echo sar_icono('correo', 'b-ico'); ?><span><b><?php esc_html_e('Correo', 'sar-moderno'); ?></b><?php echo esc_html(sar_opcion('correo')); ?></span></a>
			<div class="b-contacto revelar"><?php echo sar_icono('reloj', 'b-ico'); ?><span><b><?php esc_html_e('Horario', 'sar-moderno'); ?></b><?php echo esc_html(sar_opcion('horario')); ?></span></div>
			<?php foreach (sar_sedes() as $s) : ?>
				<div class="b-contacto revelar"><?php echo sar_icono('ubicacion', 'b-ico'); ?><span><b><?php echo esc_html($s['ciudad'] . ', ' . $s['region']); ?><?php echo !empty($s['principal']) ? ' · ' . esc_html__('sede principal', 'sar-moderno') : ''; ?></b><?php echo esc_html($s['direccion']); ?></span></div>
			<?php endforeach; ?>
		</aside>
		<div id="formulario" class="revelar">
			<div class="b-prosa"><?php the_content(); ?></div>
			<?php sar_formulario('contacto'); ?>
		</div>
	</div>
	<?php
endwhile;
get_footer();
