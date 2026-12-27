<?php
/**
 * Galería «¿En qué quieres formarte?»: cada recuadro filtra el catálogo por su área.
 */

defined('ABSPATH') || exit;

$areas = sar_areas();
if (!$areas) {
	return;
}
?>
<section aria-labelledby="t-oficios" class="n-seccion n-seccion--suave">
	<div class="b-contenedor">
		<h2 id="t-oficios" class="n-titulo revelar"><?php esc_html_e('¿En qué quieres formarte?', 'sar-moderno'); ?></h2>
		<p class="n-entrada revelar"><?php esc_html_e('Formación presencial por áreas. Elige una para ver sus programas.', 'sar-moderno'); ?></p>

		<ul class="n-areas">
			<?php foreach ($areas as $i => $area) :
				$foto = sar_foto_area($area);
				$n    = (int) $area->count;
				?>
				<li class="revelar r-foto" style="--retraso:<?php echo (int) ($i % 3) * 80; ?>ms">
					<a href="<?php echo esc_url(get_term_link($area)); ?>" data-elegir-area="<?php echo esc_attr($area->slug); ?>">
						<?php if ($foto) : ?>
							<img <?php echo sar_src($foto, '(min-width: 60rem) 34vw, 50vw'); ?> alt="<?php echo esc_attr($foto['alt']); ?>" loading="lazy" decoding="async">
						<?php else : ?>
							<?php echo sar_curvas('mosaico', 'n-areas__curvas', '0 0 720 480', 0.7, 0.35); ?>
						<?php endif; ?>
						<span class="n-areas__txt">
							<b><?php echo esc_html($area->name); ?></b>
							<small><?php echo esc_html(sprintf(_n('%d programa', '%d programas', $n, 'sar-moderno'), $n)); ?></small>
							<?php if ($area->description) : ?><span class="n-areas__desc"><span><?php echo esc_html($area->description); ?></span></span><?php endif; ?>
						</span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
