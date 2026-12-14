<?php
/**
 * Secciones de la portada: certificados, cómo inscribirte, cursos virtuales, sedes y preguntas frecuentes.
 * Uso: get_template_part('template-parts/secciones', null, ['seccion' => 'pasos']);
 */

defined('ABSPATH') || exit;

$titulo = 'text-[clamp(2rem,4.5vw,3.4rem)] font-extrabold';

switch ($args['seccion'] ?? '') {

	case 'institucion': ?>
		<section id="institucion" class="b-inst">
			<div class="b-contenedor b-inst__rejilla">
				<div class="revelar">
					<p class="b-sobretitulo"><?php esc_html_e('Institución', 'sar-moderno'); ?></p>
					<h2 class="text-[clamp(1.9rem,3.8vw,3rem)] font-extrabold"><?php esc_html_e('Formamos con la práctica, desde Yopal para Colombia', 'sar-moderno'); ?></h2>
					<p class="mt-3 max-w-[56ch] text-gris"><?php esc_html_e('Institución privada de Educación para el Trabajo y el Desarrollo Humano. Formamos por competencias en oficios de alta demanda, uniendo el aula con la práctica real, con calidad, integridad, responsabilidad, espíritu de servicio y cumplimiento.', 'sar-moderno'); ?></p>
					<ul class="b-chips mt-5">
						<?php foreach (['Autonomía', 'Responsabilidad', 'Ética', 'Equidad', 'Inclusión', 'Calidad', 'Interculturalidad', 'Conciencia ambiental', 'Creatividad e innovación'] as $v) : ?>
							<li><?php echo esc_html($v); ?></li>
						<?php endforeach; ?>
					</ul>
					<div class="b-acciones">
						<a class="b-boton b-boton--borde" href="<?php echo esc_url(sar_url_pagina('institucion', '#inicio')); ?>"><?php esc_html_e('Misión, visión y licencias', 'sar-moderno'); ?></a>
						<a class="b-boton b-boton--verde" href="<?php echo esc_url(sar_url_pagina('contactanos', '#sedes')); ?>"><?php esc_html_e('Contáctanos', 'sar-moderno'); ?></a>
					</div>
				</div>
				<dl class="b-inst__datos">
					<div class="revelar b-dato"><dt><?php esc_html_e('Primeros en Colombia', 'sar-moderno'); ?></dt><dd><?php esc_html_e('autorizados por MinTrabajo para certificar SST en minería subterránea y a cielo abierto', 'sar-moderno'); ?></dd></div>
					<div class="revelar b-dato" style="--retraso:80ms"><dt>40 h</dt><dd><?php esc_html_e('nivel avanzado · personal operativo y profesional', 'sar-moderno'); ?></dd></div>
					<div class="revelar b-dato" style="--retraso:160ms"><dt>16 h</dt><dd><?php esc_html_e('nivel básico · personal administrativo y operarios', 'sar-moderno'); ?></dd></div>
					<div class="revelar b-dato" style="--retraso:240ms"><dt><?php echo esc_html(implode(' · ', sar_resoluciones())); ?></dt><dd><?php esc_html_e('licencia de funcionamiento, Secretaría de Educación de Yopal', 'sar-moderno'); ?></dd></div>
				</dl>
			</div>
		</section>
		<?php break;

	case 'certificados': ?>
		<section id="certificados" class="b-cert">
			<div class="b-contenedor b-cert__rejilla">
				<div class="revelar">
					<p class="b-sobretitulo"><?php esc_html_e('Verificación en línea', 'sar-moderno'); ?></p>
					<h2 class="text-[clamp(1.9rem,3.8vw,3rem)] font-extrabold"><?php esc_html_e('Consulta un certificado', 'sar-moderno'); ?></h2>
					<p class="mt-3 max-w-[54ch] text-gris"><?php esc_html_e('Empresas, interventorías y entes de control pueden confirmar en segundos que un certificado del Instituto SAR es auténtico y está vigente.', 'sar-moderno'); ?></p>
					<ol class="b-cert__pasos">
						<li><span>1</span><?php esc_html_e('Escanea el código QR impreso en el certificado con la cámara del celular.', 'sar-moderno'); ?></li>
						<li><span>2</span><?php esc_html_e('O escribe aquí el código que aparece junto a «CODIGO:».', 'sar-moderno'); ?></li>
						<li><span>3</span><?php esc_html_e('Verás el nombre, el curso, las fechas y si sigue vigente.', 'sar-moderno'); ?></li>
					</ol>
				</div>
				<form class="revelar b-cert__tarjeta" action="<?php echo esc_url(sar_opcion('url_certificados')); ?>" method="get" role="search" style="--retraso:120ms">
					<?php echo sar_icono('qr', 'b-cert__qr'); ?>
					<label for="b-codigo-cert" class="b-cert__etiqueta"><?php esc_html_e('Código del certificado', 'sar-moderno'); ?></label>
					<input id="b-codigo-cert" name="codigo" type="text" autocomplete="off" maxlength="40" required pattern="[A-Za-z0-9\-]{3,40}" placeholder="<?php esc_attr_e('Ej. SAR10001', 'sar-moderno'); ?>">
					<button type="submit" class="b-boton b-boton--verde b-boton--ancho"><?php echo sar_icono('lupa', 'b-ico'); ?><?php esc_html_e('Verificar certificado', 'sar-moderno'); ?></button>
					<p class="b-cert__nota"><?php echo sar_icono('escudo', 'b-ico'); ?><?php esc_html_e('Solo se muestran certificados aprobados por el instituto. El número de documento aparece enmascarado.', 'sar-moderno'); ?></p>
				</form>
			</div>
		</section>
		<?php break;

	case 'pasos': ?>
		<section aria-labelledby="t-pasos" class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
			<h2 id="t-pasos" class="<?php echo esc_attr($titulo); ?>"><?php esc_html_e('Cómo inscribirte', 'sar-moderno'); ?></h2>
			<ol class="mt-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
				<?php foreach (sar_datos()['pasos'] as $i => $paso) : ?>
					<li class="border-t-2 border-profundo pt-5">
						<span class="font-display text-5xl font-extrabold text-marca tabular-nums"><?php echo (int) $i + 1; ?></span>
						<h3 class="mt-3 text-xl font-bold"><?php echo esc_html($paso['titulo']); ?></h3>
						<p class="mt-2 text-gris"><?php echo esc_html($paso['texto']); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php break;

	case 'virtual':
		$por_area = function_exists('sarp_cursos_por_area') ? sarp_cursos_por_area() : [];
		$todos    = $por_area ? array_merge(...array_values($por_area)) : [];
		// Destacados: primero los cursos que ya tienen lecciones.
		$destacados = array_slice(array_values(array_filter($todos, fn($c) => function_exists('sarp_lecciones') && sarp_lecciones($c->ID))), 0, 6);
		$cursos = sar_cursos_virtuales();
		if (!$cursos && !$todos) {
			break;
		}
		$url_cat = function_exists('sarp_url_campus') ? sarp_url_campus(['vista' => 'catalogo']) : sar_opcion('url_campus');
		?>
		<section id="virtual" class="b-virtual">
			<div class="b-contenedor">
				<div class="b-virtual__cabeza">
					<div class="revelar">
						<p class="b-sobretitulo"><?php esc_html_e('Campus virtual SAR', 'sar-moderno'); ?></p>
						<h2 class="<?php echo esc_attr($titulo); ?>"><?php esc_html_e('Cursos virtuales y diplomados', 'sar-moderno'); ?></h2>
						<p class="mt-3 max-w-[60ch] text-gris"><?php echo esc_html(sprintf(__('%d cursos de seguridad y salud en el trabajo. Estudia a tu ritmo con lecturas, videos, evaluaciones y talleres. Tu usuario lo aprueba el instituto, ves solo los cursos en los que estás matriculado y descargas tu certificado cuando el administrador lo confirma.', 'sar-moderno'), $todos ? count($todos) : count($cursos))); ?></p>
					</div>
					<div class="revelar b-acciones" style="margin-top:0">
						<a href="<?php echo esc_url(sar_opcion('url_campus')); ?>" class="b-boton b-boton--verde"><?php echo sar_icono('birrete', 'b-ico'); ?><?php esc_html_e('Entrar al campus', 'sar-moderno'); ?></a>
						<a href="<?php echo esc_url($url_cat); ?>" class="b-boton b-boton--borde"><?php esc_html_e('Ver catálogo', 'sar-moderno'); ?></a>
					</div>
				</div>

				<?php if ($destacados) : ?>
					<ul class="b-cursos">
						<?php foreach ($destacados as $i => $c) :
							$m = sarp_curso_meta($c->ID);
							$n = count(sarp_lecciones($c->ID));
							?>
							<li class="revelar b-curso" style="--retraso: <?php echo esc_attr((string) (($i % 3) * 90)); ?>ms">
								<a href="<?php echo esc_url(sarp_url_campus(['vista' => 'registro', 'curso' => $c->ID])); ?>">
									<span class="b-curso__img"><?php if ($m['portada']) : ?><img src="<?php echo esc_url($m['portada']); ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></span>
									<span class="b-curso__cuerpo">
										<span class="b-curso__meta"><?php echo esc_html(trim(($m['horas'] ? $m['horas'] . ' h · ' : '') . sprintf(_n('%d lección', '%d lecciones', $n, 'sar-moderno'), $n))); ?></span>
										<span class="b-curso__titulo"><?php echo esc_html(get_the_title($c)); ?></span>
										<span class="b-curso__ir"><?php esc_html_e('Inscribirme', 'sar-moderno'); ?> <?php echo sar_icono('flecha', 'b-ico'); ?></span>
									</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php if ($por_area) : ?>
					<div class="b-areas">
						<?php foreach ($por_area as $area => $lista) : ?>
							<details class="revelar b-area">
								<summary><span><?php echo esc_html($area); ?></span><small><?php echo esc_html(sprintf(_n('%d curso', '%d cursos', count($lista), 'sar-moderno'), count($lista))); ?></small></summary>
								<ul>
									<?php foreach ($lista as $c) : ?>
										<li><a href="<?php echo esc_url(sarp_url_campus(['vista' => 'registro', 'curso' => $c->ID])); ?>"><?php echo esc_html(get_the_title($c)); ?></a></li>
									<?php endforeach; ?>
								</ul>
							</details>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<details class="revelar b-virtual__lista">
						<summary><?php echo esc_html(sprintf(__('Ver los %d cursos del catálogo virtual', 'sar-moderno'), count($cursos))); ?></summary>
						<ul class="mt-6 columns-1 gap-10 sm:columns-2 lg:columns-3">
							<?php foreach ($cursos as $curso) : ?>
								<li class="break-inside-avoid border-b border-linea py-3"><?php echo esc_html($curso); ?></li>
							<?php endforeach; ?>
						</ul>
					</details>
				<?php endif; ?>
			</div>
		</section>
		<?php break;

	case 'sedes': ?>
		<section id="sedes" class="bg-white">
			<div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
				<h2 class="<?php echo esc_attr($titulo); ?>"><?php esc_html_e('Sedes', 'sar-moderno'); ?></h2>
				<ul class="mt-10 grid gap-6 md:grid-cols-3">
					<?php foreach (sar_sedes() as $s) : ?>
						<li class="rounded-3xl p-7 <?php echo $s['principal'] ? 'bg-profundo text-white' : 'bg-fondo'; ?>">
							<p class="text-sm <?php echo $s['principal'] ? 'text-acento' : 'text-gris'; ?>"><?php echo esc_html($s['principal'] ? __('Sede principal', 'sar-moderno') : $s['region']); ?></p>
							<h3 class="mt-2 text-3xl font-extrabold"><?php echo esc_html($s['ciudad']); ?></h3>
							<?php if ($s['principal']) : ?><p class="text-white/80"><?php echo esc_html($s['region']); ?></p><?php endif; ?>
							<p class="mt-5 flex gap-2 <?php echo $s['principal'] ? 'text-white/90' : 'text-gris'; ?>">
								<?php echo sar_icono('ubicacion', 'mt-1 size-4 shrink-0'); ?>
								<?php echo esc_html($s['direccion']); ?>
							</p>
							<a href="<?php echo esc_url('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($s['ciudad'] . ', ' . $s['region'] . ', Colombia')); ?>" target="_blank" rel="noopener"
								class="mt-6 inline-block font-bold underline decoration-2 underline-offset-4"><?php esc_html_e('Cómo llegar', 'sar-moderno'); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="mt-8 flex items-center gap-2 text-gris"><?php echo sar_icono('reloj'); ?><?php echo esc_html(sprintf(__('Atención: %s', 'sar-moderno'), sar_opcion('horario'))); ?></p>
			</div>
		</section>
		<?php break;

	case 'preguntas':
		$preguntas = sar_preguntas();
		if (!$preguntas) {
			break;
		} ?>
		<section id="preguntas" class="mx-auto grid max-w-6xl gap-10 px-4 py-20 sm:px-6 sm:py-28 lg:grid-cols-[1fr_1.6fr]">
			<h2 class="<?php echo esc_attr($titulo); ?>"><?php esc_html_e('Preguntas frecuentes', 'sar-moderno'); ?></h2>
			<div class="border-t border-profundo/15">
				<?php foreach ($preguntas as $q) : ?>
					<details class="pregunta group border-b border-profundo/15">
						<summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-5 text-lg font-bold [&::-webkit-details-marker]:hidden">
							<?php echo esc_html($q['p']); ?>
							<?php echo sar_icono('mas', 'size-5 shrink-0 text-marca transition-transform group-open:rotate-45'); ?>
						</summary>
						<p class="pb-5 text-gris"><?php echo esc_html($q['r']); ?></p>
					</details>
				<?php endforeach; ?>
			</div>
		</section>
		<?php break;
}
