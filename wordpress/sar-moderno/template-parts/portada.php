<?php
/**
 * Portada: foto en alta resolución con desplazamiento lento, curvas de nivel animadas que siguen el puntero,
 * columna animada de fotos de oficios y credenciales sobre una banda propia.
 */

defined('ABSPATH') || exit;

$foto    = sar_foto_portada();
$mosaico = [];
foreach (sar_areas() as $area) {
	$f = sar_foto_area($area);
	if ($f && !sar_alta_resolucion($f)) {
		$mosaico[] = ['area' => $area, 'foto' => $f];
	}
}
$credenciales = [
	[__('Autorizados por MinTrabajo', 'sar-moderno'), __('Minería subterránea y a cielo abierto', 'sar-moderno')],
	[__('Horarios', 'sar-moderno'), __('Mañana, tarde y noche, todos los días', 'sar-moderno')],
	[__('Sedes', 'sar-moderno'), implode(', ', array_map(fn($s) => $s['ciudad'], sar_sedes()))],
	[__('Licencia de funcionamiento', 'sar-moderno'), implode(' y ', sar_resoluciones()) . ', ' . __('Secretaría de Educación de Yopal', 'sar-moderno')],
];
?>
<section id="inicio" class="portada relative isolate overflow-hidden bg-profundo text-white" data-portada>
	<?php if ($foto) : ?>
		<div aria-hidden="true" class="absolute -inset-6 -z-30" data-capa-foto>
			<img src="<?php echo esc_url($foto['url']); ?>" alt="" fetchpriority="high" decoding="async"
				class="h-full w-full animate-[deriva_32s_ease-in-out_infinite_alternate] object-cover motion-reduce:animate-none">
		</div>
	<?php endif; ?>

	<?php /* Velo verde: casi sólido donde hay texto, deja ver la foto donde no lo hay. */ ?>
	<div aria-hidden="true" class="absolute inset-0 -z-20 bg-profundo/85 lg:bg-transparent lg:bg-[linear-gradient(90deg,#0d3a21_0%,rgb(13_58_33/0.96)_38%,rgb(13_58_33/0.7)_62%,rgb(13_58_33/0.35)_100%)]"></div>

	<div class="absolute inset-0 -z-10" data-capa-curvas>
		<?php echo sar_curvas('portada', 'h-full w-full', '0 0 1440 720', 0.5, 0.2, true); ?>
	</div>

	<div class="mx-auto grid max-w-6xl gap-12 px-4 pt-16 pb-14 sm:px-6 sm:pt-24 sm:pb-20 lg:grid-cols-[1fr_17.5rem] lg:items-center">
		<div>
			<h1 class="aparece sombra-texto max-w-[13ch] text-[clamp(2.8rem,7.2vw,5.6rem)] font-extrabold"><?php echo esc_html(sar_opcion('portada_titulo')); ?></h1>
			<p class="aparece sombra-texto mt-6 max-w-[50ch] text-lg leading-relaxed text-white sm:text-xl"><?php echo esc_html(sar_texto_portada()); ?></p>
			<div class="aparece mt-9 flex flex-wrap gap-3">
				<a href="#programas" class="inline-flex items-center rounded-full bg-acento px-6 py-3.5 font-bold text-profundo shadow-[0_8px_24px_-8px_rgb(124_198_141/0.6)] transition-transform hover:-translate-y-0.5">
					<?php esc_html_e('Ver programas', 'sar-moderno'); ?>
				</a>
				<a href="<?php echo esc_url(sar_whatsapp(__('Hola, quiero información sobre los programas del Instituto SAR.', 'sar-moderno'))); ?>" target="_blank" rel="noopener"
					class="inline-flex items-center gap-2 rounded-full border border-white/60 bg-profundo/60 px-6 py-3.5 font-bold text-white backdrop-blur-sm transition-colors hover:bg-white hover:text-profundo">
					<?php echo sar_icono('whatsapp'); ?>
					<?php esc_html_e('Escribir por WhatsApp', 'sar-moderno'); ?>
				</a>
			</div>
		</div>

		<?php if ($mosaico) : ?>
			<div class="aparece relative hidden h-[30rem] overflow-hidden lg:block [mask-image:linear-gradient(to_bottom,transparent,black_6%,black_94%,transparent)]"
				aria-label="<?php esc_attr_e('Oficios en los que formamos', 'sar-moderno'); ?>">
				<ul class="animate-[subir_42s_linear_infinite] space-y-4 hover:[animation-play-state:paused] motion-reduce:animate-none">
					<?php foreach ([false, true] as $copia) : // duplicada para un bucle continuo ?>
						<?php foreach ($mosaico as $m) : ?>
							<li <?php echo $copia ? 'aria-hidden="true"' : ''; ?>>
								<button type="button" data-elegir-area="<?php echo esc_attr($m['area']->slug); ?>" <?php echo $copia ? 'tabindex="-1"' : ''; ?>
									class="group block w-full overflow-hidden rounded-2xl bg-marca text-left shadow-[0_12px_32px_-12px_rgb(0_0_0/0.55)] ring-1 ring-white/15 transition-transform hover:-translate-y-1">
									<span class="relative block aspect-[3/2]">
										<img src="<?php echo esc_url($m['foto']['url']); ?>" alt="<?php echo esc_attr($m['foto']['alt']); ?>" loading="lazy" decoding="async"
											class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">
									</span>
									<span class="flex items-center justify-between gap-2 bg-profundo px-4 py-3">
										<span class="font-display text-[0.95rem] font-bold text-white"><?php echo esc_html($m['area']->name); ?></span>
										<span class="text-xs font-semibold text-acento"><?php esc_html_e('Ver', 'sar-moderno'); ?></span>
									</span>
								</button>
							</li>
						<?php endforeach; ?>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</div>

	<?php /* Credenciales sobre una banda propia, para que nunca dependan de la foto. */ ?>
	<div class="border-t border-white/10 bg-profundo/92 backdrop-blur-md">
		<dl class="mx-auto grid max-w-6xl gap-x-10 gap-y-5 px-4 py-7 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
			<?php foreach ($credenciales as [$t, $d]) : ?>
				<div class="border-l-2 border-acento pl-4">
					<dt class="text-sm font-bold text-acento"><?php echo esc_html($t); ?></dt>
					<dd class="mt-1 text-[0.95rem] leading-snug text-white"><?php echo esc_html($d); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	</div>

	<?php if ($credito = sar_credito($foto)) : ?>
		<p class="absolute top-3 right-3 rounded-full bg-profundo/80 px-3 py-1 text-xs text-white/90 backdrop-blur-sm">
			<?php echo esc_html(sprintf(__('Foto: %s', 'sar-moderno'), $credito)); ?>
		</p>
	<?php endif; ?>
</section>
