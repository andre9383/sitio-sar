<?php
/**
 * Encabezado blanco de las páginas internas: sobretítulo, título y entrada.
 * Uso: get_template_part('template-parts/cabeza-pagina', null, ['sobre' => '…', 'entrada' => '…']);
 */

defined('ABSPATH') || exit;
?>
<header class="b-cabeza">
	<div class="b-cabeza__curvas" aria-hidden="true"><?php echo sar_curvas('portada', 'b-portada__svg', '0 0 1440 720', 0.3, 0.12, false, '#008d36'); ?></div>
	<div class="b-contenedor">
		<p class="b-sobretitulo aparece"><?php echo esc_html($args['sobre'] ?? 'Instituto SAR'); ?></p>
		<h1 class="b-cabeza__titulo aparece"><?php the_title(); ?></h1>
		<?php if (!empty($args['entrada'])) : ?><p class="b-cabeza__entrada aparece"><?php echo esc_html($args['entrada']); ?></p><?php endif; ?>
	</div>
</header>
