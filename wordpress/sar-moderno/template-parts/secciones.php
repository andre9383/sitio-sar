<?php
/**
 * Secciones de la portada: certificados, cómo inscribirte, cursos virtuales, sedes y preguntas frecuentes.
 * Uso: get_template_part('template-parts/secciones', null, ['seccion' => 'pasos']);
 */

defined('ABSPATH') || exit;

$titulo = 'n-titulo';

switch ($args['seccion'] ?? '') {

	case 'institucion':
		$foto = sar_foto_pro('institucion'); ?>
		<section id="institucion" class="n-seccion">
			<div class="b-contenedor n-dos">
				<?php if ($foto) : ?>
					<figure class="revelar r-foto n-dos__foto"><img <?php echo sar_src($foto, '(min-width: 64rem) 50vw, 100vw'); ?> alt="<?php echo esc_attr($foto['alt']); ?>" loading="lazy" decoding="async"></figure>
				<?php endif; ?>
				<div>
					<h2 class="n-titulo revelar"><?php esc_html_e('Formamos con la práctica, desde Yopal para Colombia', 'sar-moderno'); ?></h2>
					<p class="n-entrada revelar"><?php esc_html_e('Somos una institución privada de Educación para el Trabajo y el Desarrollo Humano. Formamos por competencias en oficios de alta demanda y unimos el aula con la práctica real, con calidad, integridad, responsabilidad, espíritu de servicio y cumplimiento.', 'sar-moderno'); ?></p>
					<dl class="n-datos revelar">
						<div class="n-datos__ancho"><dt><?php esc_html_e('Primeros en Colombia', 'sar-moderno'); ?></dt><dd><?php esc_html_e('autorizados por MinTrabajo para certificar en seguridad y salud en el trabajo para minería subterránea y a cielo abierto', 'sar-moderno'); ?></dd></div>
						<div><dt>40 h</dt><dd><?php esc_html_e('nivel avanzado, para personal operativo y profesional', 'sar-moderno'); ?></dd></div>
						<div><dt>16 h</dt><dd><?php esc_html_e('nivel básico, para personal administrativo y operarios', 'sar-moderno'); ?></dd></div>
					</dl>
					<ul class="b-chips revelar">
						<?php foreach (['Autonomía', 'Responsabilidad', 'Ética', 'Equidad', 'Inclusión', 'Calidad', 'Interculturalidad', 'Conciencia ambiental', 'Creatividad e innovación'] as $v) : ?>
							<li><?php echo esc_html($v); ?></li>
						<?php endforeach; ?>
					</ul>
					<div class="b-acciones">
						<a class="b-boton b-boton--verde" href="<?php echo esc_url(sar_url_pagina('institucion', '#inicio')); ?>"><?php esc_html_e('Misión, visión y licencias', 'sar-moderno'); ?></a>
						<a class="b-boton b-boton--borde" href="<?php echo esc_url(sar_url_pagina('contactanos', '#sedes')); ?>"><?php esc_html_e('Contáctanos', 'sar-moderno'); ?></a>
					</div>
				</div>
			</div>
		</section>
		<?php break;

	case 'podcast':
		if (!function_exists('sarp_podcast_episodios')) {
			break;
		}
		$episodios = sarp_podcast_episodios('web', 3);
		if (!$episodios && !current_user_can('edit_posts')) {
			break; // sin episodios, la portada no muestra la sección; la página Podcast sí existe.
		}
		$foto = sar_foto_pro('podcast'); ?>
		<section id="podcast" class="n-seccion n-oscura n-podcast">
			<div class="b-contenedor">
				<div class="n-podcast__cabeza">
					<div>
						<h2 class="n-titulo revelar"><?php esc_html_e('Podcast SAR', 'sar-moderno'); ?></h2>
						<p class="n-entrada revelar"><?php esc_html_e('Conversaciones cortas sobre trabajo seguro, oficios y formación, para escuchar camino al turno.', 'sar-moderno'); ?></p>
						<a class="b-boton b-boton--sol revelar" href="<?php echo esc_url(sar_url_podcast()); ?>"><?php echo sar_icono('microfono', 'b-ico'); ?><?php esc_html_e('Ver todos los episodios', 'sar-moderno'); ?></a>
					</div>
					<?php if ($foto) : ?><figure class="revelar r-foto"><img <?php echo sar_src($foto, '(min-width: 64rem) 50vw, 100vw'); ?> alt="<?php echo esc_attr($foto['alt']); ?>" loading="lazy" decoding="async"></figure><?php endif; ?>
				</div>
				<?php echo $episodios ? sarp_podcast_tarjetas($episodios) : '<p class="n-aviso">' . esc_html__('Solo tú ves este aviso: cuando publiques el primer episodio desde el panel del campus, aparecerá aquí.', 'sar-moderno') . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		</section>
		<?php break;

	case 'noticias':
		$noticias = sar_noticias(3);
		if (!$noticias) {
			break;
		} ?>
		<section id="noticias" class="n-seccion">
			<div class="b-contenedor">
				<h2 class="n-titulo revelar"><?php esc_html_e('Publicaciones', 'sar-moderno'); ?></h2>
				<ul class="n-posts">
					<?php foreach ($noticias as $i => $n) : ?>
						<li class="revelar" style="--retraso:<?php echo (int) $i * 80; ?>ms"><?php get_template_part('template-parts/tarjeta-entrada', null, ['entrada' => $n]); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
		<?php break;

	case 'certificados': ?>
		<section id="certificados" class="b-cert">
			<div class="b-contenedor b-cert__rejilla">
				<div class="revelar">
										<h2 class="n-titulo"><?php esc_html_e('Consulta un certificado', 'sar-moderno'); ?></h2>
					<p class="n-entrada"><?php esc_html_e('Empresas, interventorías y entes de control pueden confirmar en segundos que un certificado del Instituto SAR es auténtico y está vigente.', 'sar-moderno'); ?></p>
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
		<section aria-labelledby="t-pasos" class="b-contenedor n-seccion">
			<h2 id="t-pasos" class="<?php echo esc_attr($titulo); ?>"><?php esc_html_e('Cómo inscribirte', 'sar-moderno'); ?></h2>
			<ol class="n-pasos">
				<?php foreach (sar_datos()['pasos'] as $i => $paso) : ?>
					<li class="revelar" style="--retraso:<?php echo (int) $i * 90; ?>ms">
						<span><?php echo (int) $i + 1; ?></span>
						<h3><?php echo esc_html($paso['titulo']); ?></h3>
						<p><?php echo esc_html($paso['texto']); ?></p>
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
		$columnas   = count($destacados) % 3 ? 4 : 3;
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
												<h2 class="<?php echo esc_attr($titulo); ?>"><?php esc_html_e('Cursos virtuales y diplomados', 'sar-moderno'); ?></h2>
						<p class="n-entrada"><?php echo esc_html(sprintf(__('%d cursos de seguridad y salud en el trabajo para estudiar a tu ritmo, con lecturas, videos, evaluaciones y talleres. El instituto aprueba tu usuario, entras a los cursos en los que estás matriculado y descargas tu certificado cuando queda confirmado.', 'sar-moderno'), $todos ? count($todos) : count($cursos))); ?></p>
					</div>
					<div class="revelar b-acciones" style="margin-top:0">
						<a href="<?php echo esc_url(sar_opcion('url_campus')); ?>" class="b-boton b-boton--verde"><?php echo sar_icono('birrete', 'b-ico'); ?><?php esc_html_e('Entrar al campus', 'sar-moderno'); ?></a>
						<a href="<?php echo esc_url($url_cat); ?>" class="b-boton b-boton--borde"><?php esc_html_e('Ver catálogo', 'sar-moderno'); ?></a>
					</div>
				</div>

				<?php if ($destacados) : ?>
					<ul class="b-cursos" style="--columnas:<?php echo (int) $columnas; ?>">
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

	case 'cierre':
		$foto = sar_foto_pro('contacto'); ?>
		<section class="n-cierre"<?php echo $foto ? '' : ' data-sin-foto'; ?>>
			<?php if ($foto) : ?><img <?php echo sar_src($foto, '(min-width: 64rem) 50vw, 100vw'); ?> alt="<?php echo esc_attr($foto['alt']); ?>" loading="lazy" decoding="async"><?php endif; ?>
			<div class="b-contenedor">
				<div>
					<h2 class="n-titulo revelar"><?php esc_html_e('¿Listo para empezar?', 'sar-moderno'); ?></h2>
					<p class="n-entrada revelar"><?php esc_html_e('Escríbenos y el mismo día te confirmamos fechas, sede, horario y valor.', 'sar-moderno'); ?></p>
					<div class="b-acciones revelar">
						<a class="b-boton b-boton--sol" href="<?php echo esc_url(sar_whatsapp(__('Hola, quiero información sobre los programas del Instituto SAR.', 'sar-moderno'))); ?>" target="_blank" rel="noopener"><?php echo sar_icono('whatsapp', 'b-ico'); ?><?php esc_html_e('Escribir por WhatsApp', 'sar-moderno'); ?></a>
						<a class="b-boton b-boton--claro" href="<?php echo esc_attr(sar_tel()); ?>"><?php echo sar_icono('telefono', 'b-ico'); ?><?php echo esc_html(sar_opcion('telefono')); ?></a>
					</div>
				</div>
			</div>
		</section>
		<?php break;

	case 'sedes': ?>
		<section id="sedes" class="n-seccion n-seccion--suave">
			<div class="b-contenedor">
				<h2 class="<?php echo esc_attr($titulo); ?>"><?php esc_html_e('Sedes', 'sar-moderno'); ?></h2>
				<ul class="mt-10 grid gap-6 md:grid-cols-3">
					<?php foreach (sar_sedes() as $s) : ?>
						<li class="revelar <?php echo $s['principal'] ? 'n-sede n-sede--principal' : 'n-sede'; ?>">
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
		<section id="preguntas" class="b-contenedor n-seccion n-faq">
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
