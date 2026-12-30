<?php
/**
 * Catálogo de programas con búsqueda y filtros por área.
 * Sin JavaScript se ven todos los programas; con JavaScript se filtran sin recargar.
 * Recibe opcionalmente $args['area'] (slug) para empezar filtrado (página de un área).
 */

defined('ABSPATH') || exit;

$areas     = sar_areas();
$programas = sar_programas();
$inicial   = $args['area'] ?? '';
$titulo    = $args['titulo'] ?? __('Programas', 'sar-moderno');
?>
<section id="programas" class="b-contenedor n-seccion" data-catalogo data-area-inicial="<?php echo esc_attr($inicial); ?>">
	<div class="grid gap-8 lg:grid-cols-[1fr_auto] lg:items-end">
		<div>
			<h2 class="n-titulo"><?php echo esc_html($titulo); ?></h2>
			<p class="n-entrada"><?php esc_html_e('Todos los programas presenciales en un solo lugar. Filtra por área o escribe lo que buscas, por ejemplo “alturas”, “gas” o “4272”.', 'sar-moderno'); ?></p>
		</div>
		<label class="relative block w-full lg:w-80">
			<span class="sr-only"><?php esc_html_e('Buscar programa', 'sar-moderno'); ?></span>
			<?php echo sar_icono('buscar', 'pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-gris'); ?>
			<input type="search" data-buscar placeholder="<?php esc_attr_e('Buscar programa', 'sar-moderno'); ?>"
				class="h-12 w-full rounded-full n-buscar border border-linea bg-white pr-4 pl-12">
		</label>
	</div>

	<div role="group" aria-label="<?php esc_attr_e('Filtrar por área', 'sar-moderno'); ?>" class="-mx-4 mt-8 flex gap-2 overflow-x-auto px-4 pb-2 sm:mx-0 sm:flex-wrap sm:px-0">
		<?php
		$botones = array_merge(
			[['slug' => '', 'nombre' => __('Todas las áreas', 'sar-moderno'), 'n' => count($programas)]],
			array_map(fn($a) => ['slug' => $a->slug, 'nombre' => $a->name, 'n' => (int) $a->count], $areas)
		);
		foreach ($botones as $b) :
			?>
			<button type="button" data-filtro="<?php echo esc_attr($b['slug']); ?>" aria-pressed="<?php echo $b['slug'] === $inicial ? 'true' : 'false'; ?>"
				class="n-filtro">
				<?php echo esc_html($b['nombre']); ?>
				<span><?php echo esc_html((string) $b['n']); ?></span>
			</button>
		<?php endforeach; ?>
	</div>

	<p aria-live="polite" class="mt-6 text-sm text-gris" data-conteo>
		<?php echo esc_html(sprintf(_n('%d programa', '%d programas', count($programas), 'sar-moderno'), count($programas))); ?>
	</p>

	<ul class="n-progs" data-lista>
		<?php foreach ($programas as $post) :
			$area  = sar_area_de($post);
			$p     = sar_programa($post->ID);
			$texto = implode(' ', [get_the_title($post), $p['norma'], $area ? $area->name : '']);
			?>
			<li data-area="<?php echo esc_attr($area ? $area->slug : ''); ?>" data-texto="<?php echo esc_attr($texto); ?>">
				<?php get_template_part('template-parts/fila-programa', null, ['programa' => $post]); ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<button type="button" data-ver-todos hidden
		class="b-boton b-boton--borde n-ver-todos"></button>

	<div data-vacio hidden class="mt-8 rounded-2xl bg-white p-8">
		<p class="font-bold" data-vacio-texto></p>
		<p class="mt-1 text-gris"><?php esc_html_e('Prueba con otra palabra o pregúntanos directamente por WhatsApp.', 'sar-moderno'); ?></p>
		<div class="mt-5 flex flex-wrap gap-3">
			<button type="button" data-limpiar class="rounded-full border border-profundo/25 px-5 py-2.5 font-bold"><?php esc_html_e('Ver todos los programas', 'sar-moderno'); ?></button>
			<a data-whatsapp-busqueda href="<?php echo esc_url(sar_whatsapp(__('Hola, busco formación en: ', 'sar-moderno'))); ?>" target="_blank" rel="noopener" class="rounded-full bg-marca px-5 py-2.5 font-bold text-white"><?php esc_html_e('Preguntar por WhatsApp', 'sar-moderno'); ?></a>
		</div>
	</div>
</section>
