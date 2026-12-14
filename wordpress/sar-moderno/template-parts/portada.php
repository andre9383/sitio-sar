<?php
/**
 * Portada en blanco: curvas de nivel verdes que se dibujan y siguen el puntero, collage de fotos
 * con sellos flotantes y tres accesos directos (programas, campus virtual y verificar certificado).
 */

defined('ABSPATH') || exit;

$foto  = sar_foto_portada();
$fotos = $foto ? [$foto] : [];
foreach (sar_areas() as $area) {
	$f = sar_foto_area($area);
	if ($f && count($fotos) < 3 && (!$foto || $f['url'] !== $foto['url'])) {
		$fotos[] = $f;
	}
}
$credenciales = [
	['escudo', __('Autorizados por MinTrabajo', 'sar-moderno'), __('Minería subterránea y a cielo abierto', 'sar-moderno')],
	['reloj', __('Horarios', 'sar-moderno'), __('Mañana, tarde y noche, todos los días', 'sar-moderno')],
	['ubicacion', __('Sedes', 'sar-moderno'), implode(', ', array_map(fn($s) => $s['ciudad'], sar_sedes()))],
	['check', __('Licencia de funcionamiento', 'sar-moderno'), implode(' y ', sar_resoluciones()) . ', ' . __('Secretaría de Educación de Yopal', 'sar-moderno')],
];
$titulo = sar_opcion('portada_titulo');
?>
<section id="inicio" class="b-portada" data-portada>
	<div class="b-portada__curvas" data-capa-curvas aria-hidden="true">
		<?php echo sar_curvas('portada', 'b-portada__svg', '0 0 1440 720', 0.35, 0.14, true, '#008d36'); ?>
	</div>

	<div class="b-contenedor b-portada__rejilla">
		<div class="b-portada__texto">
			<p class="aparece b-sello"><span class="b-sello__punto"></span><?php esc_html_e('Instituto SAR · Yopal, Casanare', 'sar-moderno'); ?></p>
			<h1 class="aparece b-portada__titulo"><?php echo esc_html($titulo); ?></h1>
			<p class="aparece b-portada__lead"><?php echo esc_html(sar_texto_portada()); ?></p>
			<div class="aparece b-acciones">
				<a href="#programas" class="b-boton b-boton--verde">
					<?php esc_html_e('Ver programas', 'sar-moderno'); ?>
					<?php echo sar_icono('flecha', 'b-ico'); ?>
				</a>
				<a href="<?php echo esc_url(sar_opcion('url_campus')); ?>" class="b-boton b-boton--borde">
					<?php echo sar_icono('birrete', 'b-ico'); ?>
					<?php esc_html_e('Campus virtual', 'sar-moderno'); ?>
				</a>
			</div>
			<form class="aparece b-verificar" action="<?php echo esc_url(sar_opcion('url_certificados')); ?>" method="get" role="search">
				<label for="b-codigo-portada" class="b-verificar__etiqueta"><?php echo sar_icono('qr', 'b-ico'); ?><?php esc_html_e('¿Tienes un certificado SAR? Verifícalo:', 'sar-moderno'); ?></label>
				<div class="b-verificar__fila">
					<input id="b-codigo-portada" name="codigo" type="text" inputmode="text" autocomplete="off" maxlength="40" required
						placeholder="<?php esc_attr_e('Código, ej. SAR10001', 'sar-moderno'); ?>" pattern="[A-Za-z0-9\-]{3,40}">
					<button type="submit"><?php echo sar_icono('lupa', 'b-ico'); ?><span><?php esc_html_e('Verificar', 'sar-moderno'); ?></span></button>
				</div>
			</form>
		</div>

		<?php if ($fotos) : ?>
			<div class="b-collage" data-capa-foto>
				<?php foreach ($fotos as $i => $f) : ?>
					<figure class="aparece b-collage__foto b-collage__foto--<?php echo (int) $i + 1; ?>">
						<img src="<?php echo esc_url($f['url']); ?>" alt="<?php echo esc_attr($f['alt']); ?>" <?php echo $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
					</figure>
				<?php endforeach; ?>
				<p class="aparece b-flotante b-flotante--1">
					<?php echo sar_icono('escudo', 'b-ico'); ?>
					<span><strong><?php esc_html_e('Autorizados', 'sar-moderno'); ?></strong><?php esc_html_e('por MinTrabajo', 'sar-moderno'); ?></span>
				</p>
				<p class="aparece b-flotante b-flotante--2">
					<?php echo sar_icono('qr', 'b-ico'); ?>
					<span><strong><?php esc_html_e('Certificado con QR', 'sar-moderno'); ?></strong><?php esc_html_e('verificable en línea', 'sar-moderno'); ?></span>
				</p>
			</div>
		<?php endif; ?>
	</div>

	<div class="b-contenedor">
		<dl class="b-credenciales">
			<?php foreach ($credenciales as $i => [$ico, $t, $d]) : ?>
				<div class="revelar b-credencial" style="--retraso: <?php echo esc_attr((string) ($i * 80)); ?>ms">
					<?php echo sar_icono($ico, 'b-credencial__ico'); ?>
					<div>
						<dt><?php echo esc_html($t); ?></dt>
						<dd><?php echo esc_html($d); ?></dd>
					</div>
				</div>
			<?php endforeach; ?>
		</dl>
	</div>

	<?php if ($credito = sar_credito($foto)) : ?>
		<p class="b-credito"><?php echo esc_html(sprintf(__('Foto: %s', 'sar-moderno'), $credito)); ?></p>
	<?php endif; ?>
</section>
