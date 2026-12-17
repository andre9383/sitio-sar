<?php
/**
 * Una fila del catálogo. Recibe $args['programa'] (WP_Post) y, opcionalmente, $args['miniatura'] (bool).
 * Dentro del catálogo de portada, la miniatura y el área se ocultan al filtrar por un área (se repetirían).
 */

defined('ABSPATH') || exit;

$post      = $args['programa'];
$miniatura = $args['miniatura'] ?? true;
$p         = sar_programa($post->ID);
$area      = sar_area_de($post);
$foto      = $area ? sar_foto_area($area) : null;
?>
<a href="<?php echo esc_url(get_permalink($post)); ?>"
	class="group grid items-center gap-4 py-4 sm:gap-6 <?php echo $miniatura ? 'grid-cols-[64px_1fr] sm:grid-cols-[88px_1fr_auto] group-data-[filtrado]/lista:grid-cols-1 group-data-[filtrado]/lista:py-5 sm:group-data-[filtrado]/lista:grid-cols-[1fr_auto]' : 'grid-cols-1 py-5 sm:grid-cols-[1fr_auto]'; ?>">
	<?php if ($miniatura) : ?>
		<span class="relative block aspect-square overflow-hidden rounded-xl bg-marca group-data-[filtrado]/lista:hidden">
			<?php if ($foto) : ?>
				<img src="<?php echo esc_url($foto['url']); ?>" alt="" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-110">
			<?php endif; ?>
		</span>
	<?php endif; ?>
	<span>
		<span class="block font-display text-xl font-bold leading-snug group-hover:text-marca sm:text-[1.35rem]"><?php echo esc_html(get_the_title($post)); ?></span>
		<span class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-gris">
			<span class="rounded-full px-2.5 py-0.5 text-xs font-bold <?php echo esc_attr(sar_clase_tipo($p['tipo'])); ?>"><?php echo esc_html($p['tipo']); ?></span>
			<?php if ($p['duracion']) : ?><span><?php echo esc_html($p['duracion']); ?></span><?php endif; ?>
			<?php if ($p['norma']) : ?><span><?php echo esc_html($p['norma']); ?></span><?php endif; ?>
			<?php if ($miniatura && $area) : ?><span class="group-data-[filtrado]/lista:hidden"><?php echo esc_html($area->name); ?></span><?php endif; ?>
		</span>
	</span>
	<span class="inline-flex w-fit items-center gap-1.5 text-sm font-bold text-marca <?php echo $miniatura ? 'col-start-2 sm:col-start-3 group-data-[filtrado]/lista:col-start-auto' : ''; ?>">
		<?php esc_html_e('Ver programa', 'sar-moderno'); ?>
		<?php echo sar_icono('flecha', 'size-4 transition-transform group-hover:translate-x-1'); ?>
	</span>
</a>
