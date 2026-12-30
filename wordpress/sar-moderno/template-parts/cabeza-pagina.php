<?php
/**
 * Encabezado de las páginas internas: título, entrada y, si se indica, una foto.
 * Uso: get_template_part('template-parts/cabeza-pagina', null, ['entrada' => '…', 'foto' => 'institucion', 'titulo' => '…']);
 */

defined('ABSPATH') || exit;

$foto = empty($args['foto']) ? null : sar_foto_pro($args['foto']);
?>
<header class="n-cabeza<?php echo $foto ? ' n-cabeza--foto' : ''; ?>">
	<?php if ($foto) : ?><img <?php echo sar_src($foto, '(min-width: 64rem) 52vw, 100vw'); ?> alt="<?php echo esc_attr($foto['alt']); ?>" fetchpriority="high"><?php endif; ?>
	<div class="n-hero__curvas" aria-hidden="true"><?php echo sar_curvas('portada', '', '0 0 1440 720', 0.4, 0.14, false, '#ffc629'); ?></div>
	<div class="b-contenedor">
		<h1 class="aparece"><?php echo esc_html($args['titulo'] ?? get_the_title()); ?></h1>
		<?php if (!empty($args['entrada'])) : ?><p class="aparece"><?php echo esc_html($args['entrada']); ?></p><?php endif; ?>
	</div>
</header>
