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
	$foto      = sar_foto_programa($sar_id);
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
	<section class="n-ficha">
		<div class="b-contenedor n-ficha__rejilla">
			<div class="n-ficha__txt">
				<nav aria-label="<?php esc_attr_e('Ruta de navegación', 'sar-moderno'); ?>">
					<ol class="n-ruta">
						<li><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Inicio', 'sar-moderno'); ?></a></li>
						<li><a href="<?php echo esc_url(get_post_type_archive_link('programa')); ?>"><?php esc_html_e('Programas', 'sar-moderno'); ?></a></li>
						<?php if ($area) : ?><li><a href="<?php echo esc_url(get_term_link($area)); ?>"><?php echo esc_html($area->name); ?></a></li><?php endif; ?>
					</ol>
				</nav>
				<p class="n-prog__tipo es-<?php echo esc_attr(sanitize_title($p['tipo'])); ?>"><?php echo esc_html($p['tipo']); ?></p>
				<h1><?php the_title(); ?></h1>
				<?php if ($area && $area->description) : ?><p class="n-ficha__lead"><?php echo esc_html($area->description); ?></p><?php endif; ?>
				<div class="b-acciones"><a href="<?php echo esc_url(sar_whatsapp($mensaje)); ?>" target="_blank" rel="noopener" class="b-boton b-boton--sol"><?php echo sar_icono('whatsapp', 'b-ico'); ?><?php esc_html_e('Pedir información e inscribirme', 'sar-moderno'); ?></a></div>
			</div>
			<?php if ($foto) : ?>
				<figure class="n-ficha__foto">
					<img <?php echo sar_src($foto, '(min-width: 64rem) 50vw, 100vw'); ?> alt="<?php echo esc_attr($foto['alt']); ?>" fetchpriority="high">
					<?php if ($credito = sar_credito($foto)) : ?><figcaption><?php echo esc_html(sprintf(__('Foto: %s', 'sar-moderno'), $credito)); ?></figcaption><?php endif; ?>
				</figure>
			<?php endif; ?>
		</div>
	</section>

	<section class="b-contenedor grid gap-12 py-16 sm:py-20 lg:grid-cols-[1.4fr_1fr]">
		<div>
			<h2 class="text-3xl font-extrabold sm:text-4xl"><?php esc_html_e('Sobre el programa', 'sar-moderno'); ?></h2>
			<?php if ($p['detalle']) : ?><p class="mt-4 text-lg"><?php echo esc_html($p['detalle']); ?></p><?php endif; ?>
			<?php if (has_excerpt()) : ?><p class="mt-4 max-w-[62ch] text-gris"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>

			<?php if ($area && $area->slug === 'mineria') : ?>
				<p class="mt-4 max-w-[62ch] text-gris"><?php esc_html_e('SAR es el primer instituto técnico en Colombia autorizado por el Ministerio de Trabajo como oferente de formación en minería. Elige el nivel según tu cargo:', 'sar-moderno'); ?></p>
				<ul class="mt-6 grid gap-4 sm:grid-cols-2">
					<?php foreach ([[16, __('Nivel básico', 'sar-moderno'), __('Personal administrativo y operarios', 'sar-moderno')], [40, __('Nivel avanzado', 'sar-moderno'), __('Personal operativo y profesional', 'sar-moderno')]] as [$h, $n, $para]) : ?>
						<li class="n-nivel">
							<p class="font-display text-3xl font-extrabold"><?php echo esc_html(sprintf(__('%d horas', 'sar-moderno'), $h)); ?></p>
							<p class="font-bold"><?php echo esc_html($n); ?></p>
							<p class="text-sm text-gris"><?php echo esc_html($para); ?></p>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<div class="n-plan">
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
		<section aria-labelledby="t-rel" class="b-contenedor py-16 sm:py-20">
			<h2 id="t-rel" class="text-3xl font-extrabold sm:text-4xl"><?php echo esc_html(sprintf(__('Más en %s', 'sar-moderno'), mb_strtolower($area->name))); ?></h2>
			<ul class="n-progs">
				<?php foreach ($relacionados as $r) : ?>
					<li><?php get_template_part('template-parts/fila-programa', null, ['programa' => $r]); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif;
endwhile;

get_footer();
