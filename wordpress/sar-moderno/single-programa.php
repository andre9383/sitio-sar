<?php
/**
 * Página de un programa: encabezado con foto del área, ficha, plan de estudios, pasos y programas relacionados.
 */

defined('ABSPATH') || exit;

get_header();

while (have_posts()) :
	the_post();
	$sar_id    = get_the_ID();
	$p         = sar_programa($sar_id);
	$area      = sar_area_de($sar_id);
	$foto      = has_post_thumbnail() ? sar_foto_adjunto((int) get_post_thumbnail_id()) : ($area ? sar_foto_area($area) : null);
	$fondo     = sar_alta_resolucion($foto) ? $foto : null;  // a pantalla completa solo si es nítida
	$recuadro  = $foto && !$fondo ? $foto : null;            // si no, en un recuadro
	$mensaje   = sprintf(__('Hola, quiero información sobre: %s. ¿Cuándo inicia el próximo grupo?', 'sar-moderno'), get_the_title());
	$sedes     = implode(', ', array_map(fn($s) => $s['ciudad'], sar_sedes()));
	$certifica = match (true) {
		$area && $area->slug === 'mineria' => __('Certificado autorizado por el Ministerio de Trabajo', 'sar-moderno'),
		$p['tipo'] === 'Técnico laboral'    => __('Técnico laboral por competencias', 'sar-moderno'),
		default                             => __('Certificado del instituto, verificable en línea', 'sar-moderno'),
	};
	$ficha = array_filter([
		__('Tipo', 'sar-moderno')          => $p['tipo'],
		__('Duración', 'sar-moderno')      => $p['duracion'] ?: __('Según el grupo; consúltala por WhatsApp', 'sar-moderno'),
		__('Norma', 'sar-moderno')         => $p['norma'],
		__('Modalidad', 'sar-moderno')     => __('Presencial', 'sar-moderno'),
		__('Horarios', 'sar-moderno')      => __('Mañana, tarde y noche, todos los días', 'sar-moderno'),
		__('Sedes', 'sar-moderno')         => $sedes,
		__('Certificación', 'sar-moderno') => $certifica,
	]);
	?>
	<section class="relative isolate overflow-hidden bg-profundo text-white">
		<?php if ($fondo) : ?>
			<img src="<?php echo esc_url($fondo['url']); ?>" alt="" fetchpriority="high" class="absolute inset-0 -z-20 h-full w-full animate-[acercar_18s_ease-out_forwards] object-cover motion-reduce:animate-none">
			<div aria-hidden="true" class="absolute inset-0 -z-10 bg-profundo/85 lg:bg-transparent lg:bg-[linear-gradient(90deg,#0d3a21_0%,rgb(13_58_33/0.95)_45%,rgb(13_58_33/0.6)_75%,rgb(13_58_33/0.35)_100%)]"></div>
		<?php else : ?>
			<?php echo sar_curvas('portada', 'absolute inset-0 -z-20 h-full w-full', '0 0 1440 720', 0.45, 0.18); ?>
		<?php endif; ?>

		<div class="mx-auto grid max-w-6xl gap-10 px-4 pt-10 pb-16 sm:px-6 sm:pt-14 sm:pb-20 <?php echo $recuadro ? 'lg:grid-cols-[1fr_24rem] lg:items-end' : ''; ?>">
			<div>
				<nav aria-label="<?php esc_attr_e('Ruta de navegación', 'sar-moderno'); ?>">
					<ol class="flex flex-wrap items-center gap-1 text-sm text-white">
						<li><a href="<?php echo esc_url(home_url('/')); ?>" class="underline-offset-4 hover:underline"><?php esc_html_e('Inicio', 'sar-moderno'); ?></a></li>
						<li aria-hidden="true"><?php echo sar_icono('flecha', 'size-4 text-acento'); ?></li>
						<li><a href="<?php echo esc_url(get_post_type_archive_link('programa')); ?>" class="underline-offset-4 hover:underline"><?php esc_html_e('Programas', 'sar-moderno'); ?></a></li>
						<?php if ($area) : ?>
							<li aria-hidden="true"><?php echo sar_icono('flecha', 'size-4 text-acento'); ?></li>
							<li><a href="<?php echo esc_url(get_term_link($area)); ?>" aria-current="page" class="font-semibold text-acento underline-offset-4 hover:underline"><?php echo esc_html($area->name); ?></a></li>
						<?php endif; ?>
					</ol>
				</nav>
				<p class="mt-10 inline-block rounded-full bg-acento px-3 py-1 text-sm font-bold text-profundo"><?php echo esc_html($p['tipo']); ?></p>
				<h1 class="sombra-texto mt-4 max-w-[20ch] text-[clamp(2.3rem,6vw,4.6rem)] font-extrabold"><?php the_title(); ?></h1>
				<?php if ($area && $area->description) : ?>
					<p class="sombra-texto mt-5 max-w-[56ch] text-lg text-white"><?php echo esc_html($area->description); ?></p>
				<?php endif; ?>
				<a href="<?php echo esc_url(sar_whatsapp($mensaje)); ?>" target="_blank" rel="noopener"
					class="mt-8 inline-flex items-center gap-2 rounded-full bg-acento px-6 py-3.5 font-bold text-profundo shadow-[0_8px_24px_-8px_rgb(124_198_141/0.6)] transition-transform hover:-translate-y-0.5">
					<?php echo sar_icono('whatsapp'); ?>
					<?php esc_html_e('Pedir información e inscribirme', 'sar-moderno'); ?>
				</a>
			</div>
			<?php if ($recuadro) : ?>
				<figure class="overflow-hidden rounded-3xl bg-marca shadow-[0_24px_60px_-24px_rgb(0_0_0/0.75)] ring-1 ring-white/15">
					<span class="relative block aspect-[4/3]">
						<img src="<?php echo esc_url($recuadro['url']); ?>" alt="<?php echo esc_attr($recuadro['alt']); ?>" class="absolute inset-0 h-full w-full object-cover">
					</span>
					<?php if ($credito = sar_credito($recuadro)) : ?>
						<figcaption class="bg-profundo px-4 py-2.5 text-xs text-white/90"><?php echo esc_html(sprintf(__('Foto: %s', 'sar-moderno'), $credito)); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endif; ?>
		</div>
		<?php if ($fondo && ($credito = sar_credito($fondo))) : ?>
			<p class="absolute top-3 right-3 rounded-full bg-profundo/80 px-3 py-1 text-xs text-white/90 backdrop-blur-sm"><?php echo esc_html(sprintf(__('Foto: %s', 'sar-moderno'), $credito)); ?></p>
		<?php endif; ?>
	</section>

	<section class="mx-auto grid max-w-6xl gap-12 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-[1.4fr_1fr]">
		<div>
			<h2 class="text-3xl font-extrabold sm:text-4xl"><?php esc_html_e('Sobre el programa', 'sar-moderno'); ?></h2>
			<?php if ($p['detalle']) : ?><p class="mt-4 text-lg"><?php echo esc_html($p['detalle']); ?></p><?php endif; ?>
			<?php if (has_excerpt()) : ?><p class="mt-4 max-w-[62ch] text-gris"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>

			<?php if ($area && $area->slug === 'mineria') : ?>
				<p class="mt-4 max-w-[62ch] text-gris"><?php esc_html_e('SAR es el primer instituto técnico en Colombia autorizado por el Ministerio de Trabajo como oferente de formación en minería. Elige el nivel según tu cargo:', 'sar-moderno'); ?></p>
				<ul class="mt-6 grid gap-4 sm:grid-cols-2">
					<?php foreach ([[16, __('Nivel básico', 'sar-moderno'), __('Personal administrativo y operarios', 'sar-moderno')], [40, __('Nivel avanzado', 'sar-moderno'), __('Personal operativo y profesional', 'sar-moderno')]] as [$h, $n, $para]) : ?>
						<li class="border-l-4 border-acento bg-white py-4 pr-4 pl-5">
							<p class="font-display text-3xl font-extrabold"><?php echo esc_html(sprintf(__('%d horas', 'sar-moderno'), $h)); ?></p>
							<p class="font-bold"><?php echo esc_html($n); ?></p>
							<p class="text-sm text-gris"><?php echo esc_html($para); ?></p>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<div class="mt-10 rounded-2xl bg-white p-6 sm:p-8">
				<h3 class="text-2xl font-bold"><?php esc_html_e('Plan de estudios', 'sar-moderno'); ?></h3>
				<?php if (trim(get_the_content()) !== '') : ?>
					<div class="contenido mt-4"><?php the_content(); ?></div>
				<?php else : ?>
					<p class="mt-2 max-w-[60ch] text-gris"><?php esc_html_e('Te enviamos el contenido completo, las fechas de inicio y el valor por WhatsApp el mismo día.', 'sar-moderno'); ?></p>
					<a href="<?php echo esc_url(sar_whatsapp(sprintf(__('Hola, ¿me pueden enviar el plan de estudios de %s?', 'sar-moderno'), get_the_title()))); ?>" target="_blank" rel="noopener"
						class="mt-5 inline-flex rounded-full bg-marca px-5 py-3 font-bold text-white"><?php esc_html_e('Solicitar plan de estudios', 'sar-moderno'); ?></a>
				<?php endif; ?>
			</div>
		</div>

		<aside aria-labelledby="t-ficha" class="h-fit rounded-2xl border border-linea bg-white p-6 sm:p-8 lg:sticky lg:top-24">
			<h2 id="t-ficha" class="text-2xl font-bold"><?php esc_html_e('Ficha del programa', 'sar-moderno'); ?></h2>
			<dl class="mt-5 divide-y divide-linea">
				<?php foreach ($ficha as $k => $v) : ?>
					<div class="grid grid-cols-[7.5rem_1fr] gap-3 py-3">
						<dt class="text-gris"><?php echo esc_html($k); ?></dt>
						<dd class="font-semibold"><?php echo esc_html($v); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		</aside>
	</section>

	<div class="bg-white"><?php get_template_part('template-parts/secciones', null, ['seccion' => 'pasos']); ?></div>

	<?php
	$relacionados = $area ? sar_programas(['post__not_in' => [$sar_id], 'tax_query' => [['taxonomy' => 'area', 'terms' => $area->term_id]]]) : [];
	if ($relacionados) : ?>
		<section aria-labelledby="t-rel" class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
			<h2 id="t-rel" class="text-3xl font-extrabold sm:text-4xl"><?php echo esc_html(sprintf(__('Más en %s', 'sar-moderno'), mb_strtolower($area->name))); ?></h2>
			<ul class="mt-6 border-t border-profundo/15">
				<?php foreach ($relacionados as $r) : ?>
					<li class="border-b border-profundo/15"><?php get_template_part('template-parts/fila-programa', null, ['programa' => $r, 'miniatura' => false]); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif;
endwhile;

get_footer();
