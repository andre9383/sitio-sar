<?php
/**
 * Template Name: Institución
 * El texto se edita en la página. Cada subtítulo (H2) se muestra como en el prototipo: misión, visión y filosofía
 * en tarjetas, principios y valores en etiquetas, y lo demás a lo ancho.
 */

defined('ABSPATH') || exit;

get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/cabeza-pagina', null, ['sobre' => __('Institución', 'sar-moderno'), 'entrada' => __('Educación para el Trabajo y el Desarrollo Humano desde Yopal, Casanare.', 'sar-moderno')]);
	$iconos = [
		'mision'    => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
		'vision'    => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
		'filosofia' => '<path d="M9 18h6M10 22h4M15 14c.2-1 .7-1.7 1.5-2.5A6 6 0 1 0 6 8c0 1.3.5 2.6 1.5 3.5.8.8 1.3 1.5 1.5 2.5"/>',
	];
	$partes = preg_split('/<h2[^>]*>(.*?)<\/h2>/s', apply_filters('the_content', get_the_content()), -1, PREG_SPLIT_DELIM_CAPTURE);
	?>
	<div class="b-contenedor" style="padding-block:3rem">
		<?php if (trim($partes[0])) : ?>
			<article class="b-prosa revelar"><?php echo $partes[0]; ?></article>
		<?php endif; ?>
		<div class="p-inst">
			<?php
			for ($i = 1; $i + 1 < count($partes); $i += 2) :
				$titulo = wp_strip_all_tags($partes[$i]);
				$clave  = sanitize_title($titulo);
				if (isset($iconos[$clave])) {
					$clase = 'p-tarjeta';
				} elseif (in_array($clave, ['principios', 'valores'], true)) {
					$clase = 'p-inst__media p-' . $clave;
				} else {
					$clase = 'p-tarjeta p-inst__ancha';
				}
				?>
				<section class="revelar <?php echo esc_attr($clase); ?>">
					<?php if (isset($iconos[$clave])) : ?>
						<span class="p-tarjeta__ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?php echo $iconos[$clave]; ?></svg></span>
					<?php endif; ?>
					<h2><?php echo esc_html($titulo); ?></h2>
					<?php echo $partes[$i + 1]; ?>
				</section>
			<?php endfor; ?>
		</div>
	</div>
	<?php
endwhile;
get_footer();
