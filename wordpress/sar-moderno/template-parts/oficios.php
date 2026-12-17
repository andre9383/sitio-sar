<?php
/**
 * Galería «¿En qué quieres formarte?»: cada recuadro filtra el catálogo por su área.
 * Solo las fotos en alta resolución ocupan el recuadro grande.
 */

defined('ABSPATH') || exit;

$areas = sar_areas();
if (!$areas) {
	return;
}
?>
<section aria-labelledby="t-oficios" class="b-oficios py-20 sm:py-24">
	<div class="mx-auto max-w-6xl px-4 sm:px-6">
		<p class="b-sobretitulo revelar"><?php esc_html_e('Formación presencial', 'sar-moderno'); ?></p>
		<h2 id="t-oficios" class="revelar text-[clamp(1.9rem,3.8vw,3rem)] font-extrabold"><?php esc_html_e('¿En qué quieres formarte?', 'sar-moderno'); ?></h2>
		<p class="revelar mt-2 max-w-[60ch] text-gris"><?php esc_html_e('Elige un área para ver sus programas.', 'sar-moderno'); ?></p>

		<ul class="mt-10 grid grid-flow-dense auto-rows-[190px] grid-cols-2 gap-3 sm:auto-rows-[220px] md:grid-cols-4">
			<?php foreach ($areas as $i => $area) :
				$foto   = sar_foto_area($area);
				$grande = sar_alta_resolucion($foto);
				$n      = (int) $area->count;
				?>
				<li class="revelar <?php echo $grande ? 'col-span-2 md:row-span-2' : ''; ?>" style="--retraso: <?php echo esc_attr((string) (($i % 4) * 60)); ?>ms">
					<a href="<?php echo esc_url(get_term_link($area)); ?>" data-elegir-area="<?php echo esc_attr($area->slug); ?>"
						class="group relative block h-full w-full overflow-hidden rounded-2xl bg-marca text-left b-oficio">
						<?php if ($foto) : ?>
							<img src="<?php echo esc_url($foto['url']); ?>" alt="<?php echo esc_attr($foto['alt']); ?>" loading="lazy" decoding="async"
								class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105 motion-reduce:transition-none">
						<?php else : ?>
							<?php echo sar_curvas('mosaico', 'absolute inset-0 h-full w-full transition-transform duration-700 group-hover:scale-110', '0 0 720 480', 0.7, 0.35); ?>
						<?php endif; ?>
						<span aria-hidden="true" class="absolute inset-x-0 bottom-0 h-3/4 bg-[linear-gradient(to_top,#0d3a21_0%,rgb(13_58_33/0.92)_38%,rgb(13_58_33/0.55)_68%,transparent_100%)]"></span>
						<span class="absolute inset-x-0 bottom-0 p-4 sm:p-5">
							<span class="sombra-texto block font-display font-bold leading-tight text-white <?php echo $grande ? 'text-2xl sm:text-3xl' : 'text-lg sm:text-xl'; ?>"><?php echo esc_html($area->name); ?></span>
							<span class="mt-1 block text-sm font-semibold text-acento">
								<?php echo esc_html(sprintf(_n('%d programa', '%d programas', $n, 'sar-moderno'), $n)); ?>
							</span>
							<?php if ($grande && $area->description) : ?>
								<span class="mt-2 hidden max-w-[42ch] text-sm text-white sm:block"><?php echo esc_html($area->description); ?></span>
							<?php endif; ?>
						</span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
