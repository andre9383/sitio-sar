<?php
/**
 * Portada (diseño del prototipo aprobado): foto de fondo con velo claro, curvas de nivel que siguen el puntero,
 * columna de oficios en movimiento y banda de credenciales.
 */

defined('ABSPATH') || exit;

$foto  = sar_foto_portada();
$fondo = sar_alta_resolucion($foto) ? $foto : null;

$mosaico = [];
foreach (sar_areas() as $area) {
	$f = sar_foto_area($area);
	if ($f && !sar_alta_resolucion($f)) {
		$mosaico[] = [$area, $f];
	}
}
$credenciales = [
	[__('Autorizados por MinTrabajo', 'sar-moderno'), __('Minería subterránea y a cielo abierto', 'sar-moderno')],
	[__('Horarios', 'sar-moderno'), __('Mañana, tarde y noche, todos los días', 'sar-moderno')],
	[__('Sedes', 'sar-moderno'), implode(', ', array_map(fn($s) => $s['ciudad'], sar_sedes()))],
	[__('Licencia de funcionamiento', 'sar-moderno'), implode(' y ', sar_resoluciones()) . ', ' . __('Secretaría de Educación de Yopal', 'sar-moderno')],
];
?>
<section id="inicio" class="p-portada" data-portada>
	<?php if ($fondo) : ?>
		<div class="p-portada__foto" data-capa-foto aria-hidden="true">
			<img src="<?php echo esc_url($fondo['url']); ?>" alt="" fetchpriority="high" decoding="async">
		</div>
	<?php endif; ?>
	<div class="p-portada__velo" aria-hidden="true"></div>
	<div class="p-portada__curvas" data-capa-curvas aria-hidden="true">
		<?php echo sar_curvas('portada', '', '0 0 1440 720', 0.35, 0.12, true, '#008d36'); ?>
	</div>

	<div class="b-contenedor p-portada__rejilla">
		<div>
			<h1 class="aparece p-portada__titulo"><?php echo esc_html(sar_opcion('portada_titulo')); ?></h1>
			<p class="aparece p-portada__lead"><?php echo esc_html(sar_texto_portada()); ?></p>
			<div class="aparece b-acciones">
				<a href="#programas" class="b-boton b-boton--verde"><?php esc_html_e('Ver programas', 'sar-moderno'); ?></a>
				<a href="<?php echo esc_url(sar_whatsapp(__('Hola, quiero información sobre los programas del Instituto SAR.', 'sar-moderno'))); ?>" target="_blank" rel="noopener" class="b-boton b-boton--borde">
					<?php echo sar_icono('whatsapp', 'b-ico'); ?>
					<?php esc_html_e('Escribir por WhatsApp', 'sar-moderno'); ?>
				</a>
				<a href="<?php echo esc_url(sar_opcion('url_campus')); ?>" class="p-portada__campus"><?php esc_html_e('Campus virtual', 'sar-moderno'); ?> →</a>
			</div>
		</div>

		<?php if ($mosaico) : ?>
			<div class="aparece p-mosaico" aria-label="<?php esc_attr_e('Oficios en los que formamos', 'sar-moderno'); ?>">
				<ul>
					<?php foreach ([false, true] as $copia) : // la lista se repite para que el movimiento sea continuo ?>
						<?php foreach ($mosaico as [$area, $f]) : ?>
							<li<?php echo $copia ? ' aria-hidden="true"' : ''; ?>>
								<a href="#programas" data-elegir-area="<?php echo esc_attr($area->slug); ?>"<?php echo $copia ? ' tabindex="-1"' : ''; ?>>
									<img src="<?php echo esc_url($f['url']); ?>" alt="<?php echo esc_attr($f['alt']); ?>" loading="lazy" decoding="async">
									<span><?php echo esc_html($area->name); ?><small><?php esc_html_e('Ver', 'sar-moderno'); ?></small></span>
								</a>
							</li>
						<?php endforeach; ?>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</div>

	<div class="p-credenciales">
		<dl class="b-contenedor">
			<?php foreach ($credenciales as [$t, $d]) : ?>
				<div>
					<dt><?php echo esc_html($t); ?></dt>
					<dd><?php echo esc_html($d); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	</div>

	<?php if ($fondo && ($credito = sar_credito($fondo))) : ?>
		<p class="p-credito"><?php echo esc_html(sprintf(__('Foto: %s', 'sar-moderno'), $credito)); ?></p>
	<?php endif; ?>
</section>
