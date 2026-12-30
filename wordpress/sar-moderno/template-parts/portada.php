<?php
/**
 * Portada: foto a todo el ancho con degradado verde, título, acciones principales y los cuatro caminos que buscan
 * los visitantes (estudiar, capacitar una empresa, verificar un certificado, entrar al campus).
 */

defined('ABSPATH') || exit;

$foto  = sar_foto_portada();
// La elegida en el panel se muestra siempre: si fuera pequeña, es preferible a una portada sin foto.
$fondo = !empty($foto['id']) || sar_alta_resolucion($foto) ? $foto : null;

$credenciales = [
	[__('Autorizados por MinTrabajo', 'sar-moderno'), __('Minería subterránea y a cielo abierto', 'sar-moderno')],
	[__('Horarios', 'sar-moderno'), __('Mañana, tarde y noche, todos los días', 'sar-moderno')],
	[__('Sedes', 'sar-moderno'), implode(', ', array_map(fn($s) => $s['ciudad'], sar_sedes()))],
	[__('Licencia de funcionamiento', 'sar-moderno'), implode(' y ', sar_resoluciones()) . ', ' . __('Secretaría de Educación de Yopal', 'sar-moderno')],
];
$caminos = [
	['casco', __('Quiero estudiar', 'sar-moderno'), __('Programas presenciales por área, con duración y norma.', 'sar-moderno'), '#programas', false],
	['edificio', __('Capacitar a mi empresa', 'sar-moderno'), __('Cuéntanos qué necesita tu equipo y te respondemos por WhatsApp.', 'sar-moderno'), sar_whatsapp(__('Hola, represento a una empresa y quiero capacitar a mi personal con el Instituto SAR.', 'sar-moderno')), true],
	['qr', __('Verificar un certificado', 'sar-moderno'), __('Confirma con el código si es auténtico y está vigente.', 'sar-moderno'), '#certificados', false],
	['birrete', __('Entrar al campus', 'sar-moderno'), __('Cursos virtuales, evaluaciones y tus certificados.', 'sar-moderno'), sar_opcion('url_campus'), false],
];
?>
<section id="inicio" class="n-hero" data-portada>
	<?php if ($fondo) : ?>
		<div class="n-hero__foto" data-capa-foto><img <?php echo sar_src($fondo, '100vw'); ?> alt="<?php echo esc_attr($fondo['alt']); ?>" fetchpriority="high" decoding="async"></div>
	<?php endif; ?>
	<div class="n-hero__velo" aria-hidden="true"></div>
	<div class="n-hero__curvas" data-capa-curvas aria-hidden="true"><?php echo sar_curvas('portada', '', '0 0 1440 720', 0.4, 0.14, true, '#ffc629'); ?></div>

	<div class="b-contenedor n-hero__texto">
		<h1 class="aparece"><?php echo esc_html(sar_opcion('portada_titulo')); ?></h1>
		<p class="aparece"><?php echo esc_html(sar_texto_portada()); ?></p>
		<div class="aparece b-acciones">
			<a href="#programas" class="b-boton b-boton--sol"><?php esc_html_e('Ver programas', 'sar-moderno'); ?></a>
			<a href="<?php echo esc_url(sar_whatsapp(__('Hola, quiero información sobre los programas del Instituto SAR.', 'sar-moderno'))); ?>" target="_blank" rel="noopener" class="b-boton b-boton--claro"><?php echo sar_icono('whatsapp', 'b-ico'); ?><?php esc_html_e('Escribir por WhatsApp', 'sar-moderno'); ?></a>
		</div>
	</div>
	<?php if ($fondo && ($credito = sar_credito($fondo))) : ?>
		<p class="p-credito"><?php echo esc_html(sprintf(__('Foto: %s', 'sar-moderno'), $credito)); ?></p>
	<?php endif; ?>
</section>

<nav class="b-contenedor n-caminos" aria-label="<?php esc_attr_e('Accesos rápidos', 'sar-moderno'); ?>">
	<ul>
		<?php foreach ($caminos as $i => [$ico, $t, $d, $url, $fuera]) : ?>
			<li class="revelar" style="--retraso:<?php echo (int) $i * 70; ?>ms">
				<a href="<?php echo esc_url($url); ?>"<?php echo $fuera ? ' target="_blank" rel="noopener"' : ''; ?>>
					<?php echo sar_icono($ico, 'n-caminos__ico'); ?>
					<span><b><?php echo esc_html($t); ?></b><small><?php echo esc_html($d); ?></small></span>
					<?php echo sar_icono('flecha', 'n-caminos__ir'); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>

<?php get_template_part('template-parts/barra-podcast'); ?>

<div class="n-credenciales">
	<dl class="b-contenedor">
		<?php foreach ($credenciales as [$t, $d]) : ?>
			<div class="revelar"><dt><?php echo esc_html($t); ?></dt><dd><?php echo esc_html($d); ?></dd></div>
		<?php endforeach; ?>
	</dl>
</div>
