<?php
/**
 * Secciones de la portada: certificados, cómo inscribirte, cursos virtuales, sedes y preguntas frecuentes.
 * Uso: get_template_part('template-parts/secciones', null, ['seccion' => 'pasos']);
 */

defined('ABSPATH') || exit;

$titulo = 'text-[clamp(2rem,4.5vw,3.4rem)] font-extrabold';

switch ($args['seccion'] ?? '') {

	case 'certificados': ?>
		<section id="certificados" class="bg-marca text-white">
			<div class="mx-auto grid max-w-6xl gap-8 px-4 py-16 sm:px-6 lg:grid-cols-[1fr_auto] lg:items-center">
				<div class="flex gap-5">
					<?php echo sar_icono('escudo', 'mt-1 size-10 shrink-0 text-acento'); ?>
					<div>
						<h2 class="text-[clamp(1.8rem,3.5vw,2.6rem)] font-extrabold"><?php esc_html_e('Consulta un certificado', 'sar-moderno'); ?></h2>
						<p class="mt-2 max-w-[56ch] text-white"><?php esc_html_e('Empresas y estudiantes pueden verificar la validez de un certificado con el número de cédula o el código impreso en el documento.', 'sar-moderno'); ?></p>
					</div>
				</div>
				<a href="<?php echo esc_url(sar_opcion('url_certificados')); ?>" class="inline-flex justify-center rounded-full bg-acento px-7 py-4 font-bold text-profundo transition-transform hover:-translate-y-0.5">
					<?php esc_html_e('Verificar certificado', 'sar-moderno'); ?>
				</a>
			</div>
		</section>
		<?php break;

	case 'pasos': ?>
		<section aria-labelledby="t-pasos" class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
			<h2 id="t-pasos" class="<?php echo esc_attr($titulo); ?>"><?php esc_html_e('Cómo inscribirte', 'sar-moderno'); ?></h2>
			<ol class="mt-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
				<?php foreach (sar_datos()['pasos'] as $i => $paso) : ?>
					<li class="border-t-2 border-profundo pt-5">
						<span class="font-display text-5xl font-extrabold text-marca tabular-nums"><?php echo (int) $i + 1; ?></span>
						<h3 class="mt-3 text-xl font-bold"><?php echo esc_html($paso['titulo']); ?></h3>
						<p class="mt-2 text-gris"><?php echo esc_html($paso['texto']); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php break;

	case 'virtual':
		$cursos = sar_cursos_virtuales();
		if (!$cursos) {
			break;
		} ?>
		<section id="virtual" class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
			<div class="grid gap-6 lg:grid-cols-[1fr_auto] lg:items-end">
				<div>
					<h2 class="<?php echo esc_attr($titulo); ?>"><?php esc_html_e('Cursos virtuales', 'sar-moderno'); ?></h2>
					<p class="mt-3 max-w-[60ch] text-gris"><?php echo esc_html(sprintf(__('%d cursos de seguridad y salud en el trabajo para hacer a tu ritmo desde el campus virtual.', 'sar-moderno'), count($cursos))); ?></p>
				</div>
				<a href="<?php echo esc_url(sar_opcion('url_campus')); ?>" class="inline-flex justify-center rounded-full bg-profundo px-6 py-3.5 font-bold text-white"><?php esc_html_e('Entrar al campus virtual', 'sar-moderno'); ?></a>
			</div>
			<ul class="mt-10 columns-1 gap-10 sm:columns-2 lg:columns-3">
				<?php foreach ($cursos as $curso) : ?>
					<li class="break-inside-avoid border-b border-linea py-3"><?php echo esc_html($curso); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php break;

	case 'sedes': ?>
		<section id="sedes" class="bg-white">
			<div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
				<h2 class="<?php echo esc_attr($titulo); ?>"><?php esc_html_e('Sedes', 'sar-moderno'); ?></h2>
				<ul class="mt-10 grid gap-6 md:grid-cols-3">
					<?php foreach (sar_sedes() as $s) : ?>
						<li class="rounded-3xl p-7 <?php echo $s['principal'] ? 'bg-profundo text-white' : 'bg-fondo'; ?>">
							<p class="text-sm <?php echo $s['principal'] ? 'text-acento' : 'text-gris'; ?>"><?php echo esc_html($s['principal'] ? __('Sede principal', 'sar-moderno') : $s['region']); ?></p>
							<h3 class="mt-2 text-3xl font-extrabold"><?php echo esc_html($s['ciudad']); ?></h3>
							<?php if ($s['principal']) : ?><p class="text-white/80"><?php echo esc_html($s['region']); ?></p><?php endif; ?>
							<p class="mt-5 flex gap-2 <?php echo $s['principal'] ? 'text-white/90' : 'text-gris'; ?>">
								<?php echo sar_icono('ubicacion', 'mt-1 size-4 shrink-0'); ?>
								<?php echo esc_html($s['direccion']); ?>
							</p>
							<a href="<?php echo esc_url('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($s['ciudad'] . ', ' . $s['region'] . ', Colombia')); ?>" target="_blank" rel="noopener"
								class="mt-6 inline-block font-bold underline decoration-2 underline-offset-4"><?php esc_html_e('Cómo llegar', 'sar-moderno'); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="mt-8 flex items-center gap-2 text-gris"><?php echo sar_icono('reloj'); ?><?php echo esc_html(sprintf(__('Atención: %s', 'sar-moderno'), sar_opcion('horario'))); ?></p>
			</div>
		</section>
		<?php break;

	case 'preguntas':
		$preguntas = sar_preguntas();
		if (!$preguntas) {
			break;
		} ?>
		<section id="preguntas" class="mx-auto grid max-w-6xl gap-10 px-4 py-20 sm:px-6 sm:py-28 lg:grid-cols-[1fr_1.6fr]">
			<h2 class="<?php echo esc_attr($titulo); ?>"><?php esc_html_e('Preguntas frecuentes', 'sar-moderno'); ?></h2>
			<div class="border-t border-profundo/15">
				<?php foreach ($preguntas as $q) : ?>
					<details class="pregunta group border-b border-profundo/15">
						<summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-5 text-lg font-bold [&::-webkit-details-marker]:hidden">
							<?php echo esc_html($q['p']); ?>
							<?php echo sar_icono('mas', 'size-5 shrink-0 text-marca transition-transform group-open:rotate-45'); ?>
						</summary>
						<p class="pb-5 text-gris"><?php echo esc_html($q['r']); ?></p>
					</details>
				<?php endforeach; ?>
			</div>
		</section>
		<?php break;
}
