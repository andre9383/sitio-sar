<?php
/**
 * Certificación en minería: pestañas «Cielo abierto» y «Subterránea» con corte geológico interactivo.
 */

defined('ABSPATH') || exit;

$modalidades = [
	'subterranea' => [
		'pestana' => __('Subterránea', 'sar-moderno'),
		'nombre'  => __('Minería subterránea', 'sar-moderno'),
		'norma'   => __('Decreto 944 de 2022', 'sar-moderno'),
		'texto'   => __('Para quienes trabajan en socavones, túneles y galerías bajo tierra.', 'sar-moderno'),
	],
	'cielo' => [
		'pestana' => __('Cielo abierto', 'sar-moderno'),
		'nombre'  => __('Minería a cielo abierto', 'sar-moderno'),
		'norma'   => __('Decreto 539 de 2022', 'sar-moderno'),
		'texto'   => __('Para quienes trabajan en tajos, canteras y frentes de explotación en superficie.', 'sar-moderno'),
	],
];
$niveles = [
	[16, __('Nivel básico', 'sar-moderno'), __('Personal administrativo y operarios', 'sar-moderno')],
	[40, __('Nivel avanzado', 'sar-moderno'), __('Personal operativo y profesional', 'sar-moderno')],
];
$capas = [[92, 34, '#b9a67e'], [126, 58, '#9c8a68'], [184, 70, '#76715f'], [254, 80, '#565b51'], [334, 96, '#3b4640']];
?>
<section id="mineria" class="bg-white" data-mineria data-activa="subterranea">
	<div class="mx-auto grid max-w-6xl gap-12 px-4 py-20 sm:px-6 sm:py-28 lg:grid-cols-[1.05fr_1fr] lg:items-center">
		<div>
			<h2 class="text-[clamp(2rem,4.5vw,3.4rem)] font-extrabold"><?php esc_html_e('Certificación en minería', 'sar-moderno'); ?></h2>
			<p class="mt-4 max-w-[56ch] text-gris"><?php esc_html_e('Somos el primer instituto técnico en Colombia autorizado por el Ministerio de Trabajo como oferente de formación en minería subterránea y a cielo abierto. Elige tu modalidad para ver los niveles.', 'sar-moderno'); ?></p>

			<div role="tablist" aria-label="<?php esc_attr_e('Modalidad de minería', 'sar-moderno'); ?>" class="mt-8 inline-flex rounded-full bg-fondo p-1">
				<?php foreach (['cielo', 'subterranea'] as $clave) : ?>
					<button type="button" role="tab" id="pestana-<?php echo esc_attr($clave); ?>" data-pestana="<?php echo esc_attr($clave); ?>"
						aria-controls="panel-<?php echo esc_attr($clave); ?>" aria-selected="<?php echo $clave === 'subterranea' ? 'true' : 'false'; ?>"
						class="rounded-full px-5 py-2.5 text-sm font-bold text-profundo transition-colors aria-selected:bg-profundo aria-selected:text-white">
						<?php echo esc_html($modalidades[$clave]['pestana']); ?>
					</button>
				<?php endforeach; ?>
			</div>

			<?php foreach ($modalidades as $clave => $m) : ?>
				<div id="panel-<?php echo esc_attr($clave); ?>" role="tabpanel" aria-labelledby="pestana-<?php echo esc_attr($clave); ?>" class="mt-8" <?php echo $clave === 'subterranea' ? '' : 'hidden'; ?>>
					<p class="font-display text-2xl font-bold"><?php echo esc_html($m['nombre']); ?></p>
					<p class="mt-1 text-gris"><?php echo esc_html($m['norma'] . '. ' . $m['texto']); ?></p>
					<ul class="mt-6 grid gap-4 sm:grid-cols-2">
						<?php foreach ($niveles as [$horas, $nivel, $para]) : ?>
							<li class="border-l-4 border-acento bg-fondo py-4 pr-4 pl-5">
								<p class="font-display text-4xl font-extrabold tabular-nums"><?php echo esc_html((string) $horas); ?><span class="ml-1 text-lg font-bold"><?php esc_html_e('horas', 'sar-moderno'); ?></span></p>
								<p class="mt-1 font-bold"><?php echo esc_html($nivel); ?></p>
								<p class="text-sm text-gris"><?php echo esc_html($para); ?></p>
							</li>
						<?php endforeach; ?>
					</ul>
					<a href="<?php echo esc_url(sar_whatsapp(sprintf(__('Hola, quiero certificarme en %s. ¿Cuándo es el próximo grupo?', 'sar-moderno'), mb_strtolower($m['nombre'])))); ?>" target="_blank" rel="noopener"
						class="mt-8 inline-flex rounded-full bg-acento px-6 py-3.5 font-bold text-profundo"><?php esc_html_e('Consultar próximas fechas', 'sar-moderno'); ?></a>
				</div>
			<?php endforeach; ?>
		</div>

		<figure class="overflow-hidden rounded-3xl bg-fondo">
			<svg viewBox="0 0 600 430" class="corte h-auto w-full" role="img" aria-label="<?php esc_attr_e('Corte del terreno con una mina a cielo abierto y una mina subterránea', 'sar-moderno'); ?>">
				<?php foreach ($capas as [$y, $h, $c]) : ?>
					<rect x="0" y="<?php echo (int) $y; ?>" width="600" height="<?php echo (int) $h; ?>" fill="<?php echo esc_attr($c); ?>"/>
				<?php endforeach; ?>
				<path d="M0,92 H600" stroke="#0d3a21" stroke-width="2"/>
				<g class="zona zona-cielo">
					<path class="borde" d="M30,92 L60,92 L60,122 L90,122 L90,152 L120,152 L120,182 L210,182 L210,152 L240,152 L240,122 L270,122 L270,92 L300,92 Z" fill="#f2f8f3" stroke-width="3" stroke-linejoin="round"/>
					<rect x="140" y="166" width="34" height="14" rx="3" fill="#7cc68d"/>
					<circle cx="148" cy="182" r="4" fill="#0d3a21"/><circle cx="168" cy="182" r="4" fill="#0d3a21"/>
				</g>
				<g class="zona zona-subterranea">
					<path class="borde" d="M408,92 L408,388 L560,388 L560,366 L434,366 L434,282 L540,282 L540,260 L434,260 L434,92 Z" fill="#1b2420" stroke-width="3" stroke-linejoin="round"/>
					<path d="M398,92 L398,70 L444,70 L444,92" fill="none" stroke="#0d3a21" stroke-width="4"/>
					<circle cx="500" cy="271" r="5" fill="#7cc68d"/><circle cx="520" cy="377" r="5" fill="#7cc68d"/>
				</g>
			</svg>
			<figcaption class="flex justify-between px-5 py-3 text-sm text-gris">
				<span><?php esc_html_e('Superficie: cielo abierto', 'sar-moderno'); ?></span>
				<span><?php esc_html_e('Bajo tierra: subterránea', 'sar-moderno'); ?></span>
			</figcaption>
		</figure>
	</div>
</section>
