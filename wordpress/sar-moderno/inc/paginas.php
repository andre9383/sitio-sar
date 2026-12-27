<?php
/**
 * Páginas institucionales del sitio actual (institutosar.edu.co) llevadas al tema:
 * Institución, Contáctanos y PQRSD, con las mismas direcciones (/institucion/, /contactanos/, /pqrs/)
 * para no perder enlaces ni posicionamiento. Las direcciones viejas de «Carreras técnicas»
 * y «Cursos virtuales y diplomados» se redirigen a sus secciones nuevas.
 *
 * Formularios de contacto y PQRSD: nonce, campo trampa, tiempo mínimo, límite por IP,
 * se guardan en «Mensajes y PQRSD» (privado) y se avisan por correo con número de radicado.
 */

defined('ABSPATH') || exit;

/** Páginas que el tema crea si no existen. El contenido se edita después en Páginas. */
function sar_paginas_base(): array {
	return [
		'institucion' => [
			'titulo'    => 'Institución',
			'plantilla' => 'page-institucion.php',
			'contenido' => <<<'HTML'
<h2>Quiénes somos</h2>
<p>Ingeniería &amp; Servicios SAR es una institución privada de Educación para el Trabajo y el Desarrollo Humano con sede principal en Yopal, Casanare. Formamos por competencias, en oficios prácticos y de alta demanda en la región, uniendo lo que se aprende en el aula con la práctica real en campo.</p>

<h2>Misión</h2>
<p>Promover la formación y el desarrollo humano de jóvenes y adultos mediante programas técnicos laborales y de seguridad y salud en el trabajo pertinentes para las necesidades de la región, con calidad, integridad, responsabilidad, espíritu de servicio y cumplimiento.</p>

<h2>Visión</h2>
<p>Ser reconocidos como la institución de referencia en formación técnica y certificación en seguridad y salud en el trabajo de la Orinoquía y el centro del país, por la excelencia académica, la formación en valores y la empleabilidad de nuestros egresados.</p>

<h2>Filosofía</h2>
<p>Creemos que el estudiante aprende de verdad cuando combina el conocimiento con la práctica. Por eso cada programa equilibra teoría, talleres y prácticas, con exigencia académica y formación en valores.</p>

<h2>Principios</h2>
<ul class="b-chips">
<li>Autonomía</li><li>Responsabilidad</li><li>Ética</li><li>Equidad</li><li>Inclusión</li><li>Calidad</li><li>Interculturalidad</li><li>Conciencia ambiental</li><li>Creatividad e innovación</li>
</ul>

<h2>Valores</h2>
<ul class="b-chips">
<li>Calidad</li><li>Integridad</li><li>Responsabilidad</li><li>Espíritu de servicio</li><li>Cumplimiento</li>
</ul>

<h2>Reconocimientos y licencias</h2>
<ul>
<li>Primer instituto en Colombia autorizado por el Ministerio del Trabajo para certificar en seguridad y salud en el trabajo para minería subterránea y minería a cielo abierto: nivel avanzado de 40 horas (personal operativo y profesional) y nivel básico de 16 horas (personal administrativo y operarios).</li>
<li>Licencia de funcionamiento: Resolución 1503 de 2016 y Resolución 0959 de 2021 de la Secretaría de Educación de Yopal.</li>
<li>NIT 16687988-8 · LIC-SST-057-2018 SSY.</li>
</ul>
HTML,
		],
		'contactanos' => [
			'titulo'    => 'Contáctanos',
			'plantilla' => 'page-contactanos.php',
			'contenido' => '<p>Escríbenos y te respondemos en el horario de atención. Para inscripciones rápidas usa WhatsApp.</p>',
		],
		'publicaciones' => [
			'titulo'    => 'Publicaciones',
			'plantilla' => '',
			'contenido' => '',
		],
		'pqrs' => [
			'titulo'    => 'PQRSD',
			'plantilla' => 'page-pqrsd.php',
			'contenido' => '<p>Radica aquí tus peticiones, quejas, reclamos, sugerencias y denuncias. Recibirás un número de radicado en pantalla y por correo. Respondemos dentro de los 15 días hábiles siguientes, de acuerdo con la Ley 1755 de 2015.</p>',
		],
	];
}

function sar_crear_paginas(): int {
	$n = 0;
	foreach (sar_paginas_base() as $slug => $p) {
		$existe = get_page_by_path($slug);
		if ($existe) {
			if (!get_post_meta($existe->ID, '_wp_page_template', true) || get_post_meta($existe->ID, '_wp_page_template', true) === 'default') {
				update_post_meta($existe->ID, '_wp_page_template', $p['plantilla']);
			}
			continue;
		}
		$id = wp_insert_post([
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $p['titulo'],
			'post_name'    => $slug,
			'post_content' => $p['contenido'],
		], true);
		if (!is_wp_error($id)) {
			update_post_meta($id, '_wp_page_template', $p['plantilla']);
			$n++;
		}
	}
	return $n;
}
add_action('after_switch_theme', 'sar_crear_paginas');
// Sitios donde el tema ya estaba activo: crea las páginas una sola vez al entrar al panel.
add_action('admin_init', function () {
	if (get_option('sar_paginas_v3') !== '1' && current_user_can('edit_pages')) {
		sar_crear_paginas();
		update_option('sar_paginas_v3', '1', false);
	}
});

/** Enlace a una página del tema por su ruta; si no existe, a la sección de la portada. */
function sar_url_pagina(string $slug, string $respaldo = ''): string {
	$p = get_page_by_path($slug);
	return $p ? get_permalink($p) : home_url('/' . $respaldo);
}

/* Direcciones del sitio anterior que ahora son secciones. */
add_action('template_redirect', function () {
	if (!is_404()) {
		return;
	}
	$ruta = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/'); // phpcs:ignore
	$mapa = [
		'carreras-tecnicas' => home_url('/#programas'),
		'10498-2'           => home_url('/#virtual'),
		'cursos-virtuales'  => home_url('/#virtual'),
		'campus'            => sar_opcion('url_campus'),
		'contactenos'       => sar_url_pagina('contactanos'),
		'pqrsd'             => sar_url_pagina('pqrs'),
	];
	if (isset($mapa[$ruta]) && $mapa[$ruta]) {
		wp_safe_redirect($mapa[$ruta], 301);
		exit;
	}
}, 5);

/* ---------- Registro privado de mensajes y PQRSD ---------- */
add_action('init', function () {
	register_post_type('sar_mensaje', [
		'labels'          => [
			'name'          => __('Mensajes y PQRSD', 'sar-moderno'),
			'singular_name' => __('Mensaje', 'sar-moderno'),
			'menu_name'     => __('Mensajes y PQRSD', 'sar-moderno'),
		],
		'public'          => false,
		'show_ui'         => true,
		'show_in_rest'    => false,
		'menu_icon'       => 'dashicons-email-alt',
		'menu_position'   => 26,
		'supports'        => ['title'],
		'capability_type' => 'post',
		'capabilities'    => ['create_posts' => 'do_not_allow'],
		'map_meta_cap'    => true,
	]);
});

add_action('add_meta_boxes_sar_mensaje', function () {
	add_meta_box('sar_mensaje_datos', __('Datos del mensaje', 'sar-moderno'), function ($post) {
		$d = (array) get_post_meta($post->ID, '_sar_datos', true);
		echo '<table class="widefat striped"><tbody>';
		foreach ($d as $k => $v) {
			printf('<tr><th style="width:180px">%s</th><td>%s</td></tr>', esc_html(ucfirst(str_replace('_', ' ', $k))), nl2br(esc_html((string) $v)));
		}
		echo '</tbody></table>';
		$estado = get_post_meta($post->ID, '_sar_estado', true) ?: 'recibido';
		echo '<p><label><b>' . esc_html__('Estado', 'sar-moderno') . '</b><br><select name="sar_estado_msg">';
		foreach (['recibido' => 'Recibido', 'en_tramite' => 'En trámite', 'respondido' => 'Respondido', 'cerrado' => 'Cerrado'] as $k => $l) {
			printf('<option value="%s" %s>%s</option>', esc_attr($k), selected($estado, $k, false), esc_html($l));
		}
		echo '</select></label></p>';
		wp_nonce_field('sar_estado_msg', '_sar_estado_nonce');
	}, 'sar_mensaje', 'normal', 'high');
});
add_action('save_post_sar_mensaje', function ($id) {
	if (!isset($_POST['_sar_estado_nonce']) || !wp_verify_nonce(sanitize_key($_POST['_sar_estado_nonce']), 'sar_estado_msg') || !current_user_can('edit_post', $id)) {
		return;
	}
	$e = sanitize_key($_POST['sar_estado_msg'] ?? '');
	if (in_array($e, ['recibido', 'en_tramite', 'respondido', 'cerrado'], true)) {
		update_post_meta($id, '_sar_estado', $e);
	}
});
add_filter('manage_sar_mensaje_posts_columns', fn($c) => ['cb' => $c['cb'], 'title' => __('Radicado y asunto', 'sar-moderno'), 'sar_tipo' => __('Tipo', 'sar-moderno'), 'sar_estado' => __('Estado', 'sar-moderno'), 'date' => $c['date']]);
add_action('manage_sar_mensaje_posts_custom_column', function ($col, $id) {
	if ($col === 'sar_tipo') {
		echo esc_html((string) get_post_meta($id, '_sar_tipo', true));
	} elseif ($col === 'sar_estado') {
		echo esc_html((string) (get_post_meta($id, '_sar_estado', true) ?: 'recibido'));
	}
}, 10, 2);

/* ---------- Formularios ---------- */
const SAR_TIPOS_PQRSD = ['Petición', 'Queja', 'Reclamo', 'Sugerencia', 'Denuncia', 'Felicitación'];

function sar_ip_cliente(): string {
	return preg_replace('/[^0-9a-fA-F:.]/', '', (string) ($_SERVER['REMOTE_ADDR'] ?? '')); // phpcs:ignore
}

/** Imprime el formulario. $tipo: contacto | pqrsd. */
function sar_formulario(string $tipo): void {
	$aviso = isset($_GET['enviado']) ? sanitize_text_field(wp_unslash($_GET['enviado'])) : ''; // phpcs:ignore
	$error = isset($_GET['error']) ? sanitize_key($_GET['error']) : ''; // phpcs:ignore
	if ($aviso !== '') {
		echo '<div class="b-alerta b-alerta--ok" role="status"><b>' . esc_html__('¡Recibido!', 'sar-moderno') . '</b> ';
		echo $tipo === 'pqrsd'
			? esc_html(sprintf(__('Su número de radicado es %s. Le enviamos una copia a su correo.', 'sar-moderno'), $aviso))
			: esc_html__('Te responderemos lo antes posible.', 'sar-moderno');
		echo '</div>';
	}
	if ($error !== '') {
		$m = [
			'limite' => __('Se enviaron demasiados mensajes desde esta conexión. Intente de nuevo en una hora.', 'sar-moderno'),
			'datos'  => __('Revise los campos obligatorios y el correo.', 'sar-moderno'),
		];
		echo '<div class="b-alerta b-alerta--error" role="alert">' . esc_html($m[$error] ?? __('No se pudo enviar. Intente de nuevo.', 'sar-moderno')) . '</div>';
	}
	?>
	<form class="b-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
		<input type="hidden" name="action" value="sar_formulario">
		<input type="hidden" name="sar_tipo_form" value="<?php echo esc_attr($tipo); ?>">
		<input type="hidden" name="sar_t" value="<?php echo esc_attr((string) time()); ?>">
		<?php wp_nonce_field('sar_formulario_' . $tipo, '_sar_f'); ?>
		<p class="b-trampa" aria-hidden="true"><label>Sitio web <input name="sar_web" tabindex="-1" autocomplete="off"></label></p>
		<?php if ($tipo === 'pqrsd') : ?>
			<div class="b-form__campo b-form__campo--ancho">
				<span class="b-form__etiqueta"><?php esc_html_e('Tipo de solicitud', 'sar-moderno'); ?> *</span>
				<div class="b-form__tipos">
					<?php foreach (SAR_TIPOS_PQRSD as $i => $t) : ?>
						<label><input type="radio" name="tipo" value="<?php echo esc_attr($t); ?>" <?php checked($i, 0); ?> required> <span><?php echo esc_html($t); ?></span></label>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
		<label class="b-form__campo"><span class="b-form__etiqueta"><?php esc_html_e('Nombre completo', 'sar-moderno'); ?> *</span><input name="nombre" required maxlength="120" autocomplete="name"></label>
		<?php if ($tipo === 'pqrsd') : ?>
			<label class="b-form__campo"><span class="b-form__etiqueta"><?php esc_html_e('Número de documento', 'sar-moderno'); ?></span><input name="documento" maxlength="20" inputmode="numeric"></label>
		<?php endif; ?>
		<label class="b-form__campo"><span class="b-form__etiqueta"><?php esc_html_e('Correo electrónico', 'sar-moderno'); ?> *</span><input type="email" name="correo" required maxlength="120" autocomplete="email"></label>
		<label class="b-form__campo"><span class="b-form__etiqueta"><?php esc_html_e('Teléfono', 'sar-moderno'); ?></span><input name="telefono" maxlength="20" inputmode="tel" autocomplete="tel"></label>
		<label class="b-form__campo b-form__campo--ancho"><span class="b-form__etiqueta"><?php esc_html_e('Asunto', 'sar-moderno'); ?> *</span><input name="asunto" required maxlength="150"></label>
		<label class="b-form__campo b-form__campo--ancho"><span class="b-form__etiqueta"><?php esc_html_e('Mensaje', 'sar-moderno'); ?> *</span><textarea name="mensaje" required rows="6" maxlength="5000"></textarea></label>
		<label class="b-form__acepto b-form__campo--ancho"><input type="checkbox" name="acepto" value="1" required> <span><?php esc_html_e('Autorizo el tratamiento de mis datos personales para responder esta solicitud, según la Ley 1581 de 2012.', 'sar-moderno'); ?></span></label>
		<p class="b-form__campo--ancho"><button class="b-boton b-boton--verde" type="submit"><?php echo $tipo === 'pqrsd' ? esc_html__('Radicar solicitud', 'sar-moderno') : esc_html__('Enviar mensaje', 'sar-moderno'); ?></button></p>
	</form>
	<?php
}

function sar_procesar_formulario(): void {
	$tipo   = sanitize_key($_POST['sar_tipo_form'] ?? '');
	$tipo   = $tipo === 'pqrsd' ? 'pqrsd' : 'contacto';
	$volver = wp_get_referer() ?: home_url('/');
	$volver = remove_query_arg(['enviado', 'error'], $volver);
	if (!isset($_POST['_sar_f']) || !wp_verify_nonce(sanitize_key($_POST['_sar_f']), 'sar_formulario_' . $tipo)) {
		wp_safe_redirect(add_query_arg('error', 'sesion', $volver) . '#formulario');
		exit;
	}
	// Bots: campo trampa lleno o envío en menos de 4 segundos. Se finge éxito.
	if (!empty($_POST['sar_web']) || (time() - (int) ($_POST['sar_t'] ?? 0)) < 4) {
		wp_safe_redirect(add_query_arg('enviado', $tipo === 'pqrsd' ? 'PQRSD' : '1', $volver) . '#formulario');
		exit;
	}
	$clave = 'sar_form_' . md5(sar_ip_cliente());
	$n     = (int) get_transient($clave);
	if ($n >= 5) {
		wp_safe_redirect(add_query_arg('error', 'limite', $volver) . '#formulario');
		exit;
	}
	set_transient($clave, $n + 1, HOUR_IN_SECONDS);

	$d = [
		'nombre'    => sanitize_text_field(wp_unslash($_POST['nombre'] ?? '')),
		'documento' => preg_replace('/[^0-9A-Za-z]/', '', (string) wp_unslash($_POST['documento'] ?? '')),
		'correo'    => sanitize_email(wp_unslash($_POST['correo'] ?? '')),
		'telefono'  => preg_replace('/[^0-9+ ]/', '', (string) wp_unslash($_POST['telefono'] ?? '')),
		'asunto'    => sanitize_text_field(wp_unslash($_POST['asunto'] ?? '')),
		'mensaje'   => sanitize_textarea_field(wp_unslash($_POST['mensaje'] ?? '')),
	];
	$t = sanitize_text_field(wp_unslash($_POST['tipo'] ?? ''));
	$d = ['tipo' => $tipo === 'pqrsd' ? (in_array($t, SAR_TIPOS_PQRSD, true) ? $t : 'Petición') : 'Contacto'] + $d;
	if ($d['nombre'] === '' || !is_email($d['correo']) || $d['asunto'] === '' || $d['mensaje'] === '' || empty($_POST['acepto'])) {
		wp_safe_redirect(add_query_arg('error', 'datos', $volver) . '#formulario');
		exit;
	}
	$radicado = ($tipo === 'pqrsd' ? 'PQRSD-' : 'MSG-') . wp_date('Ymd') . '-' . strtoupper(wp_generate_password(5, false, false));
	$id       = wp_insert_post([
		'post_type'   => 'sar_mensaje',
		'post_status' => 'private',
		'post_title'  => $radicado . ' · ' . $d['asunto'],
	], true);
	if (!is_wp_error($id)) {
		update_post_meta($id, '_sar_datos', $d + ['radicado' => $radicado, 'fecha' => wp_date('d-m-Y H:i')]);
		update_post_meta($id, '_sar_tipo', $d['tipo']);
		update_post_meta($id, '_sar_estado', 'recibido');
	}
	$cuerpo = '';
	foreach ($d as $k => $v) {
		$cuerpo .= ucfirst($k) . ': ' . $v . "\n";
	}
	$destino = sar_opcion('correo') ?: get_option('admin_email');
	wp_mail($destino, sprintf('[%s] %s: %s', $radicado, $d['tipo'], $d['asunto']), $cuerpo . "\nVer en el panel: " . admin_url('edit.php?post_type=sar_mensaje'), ['Reply-To: ' . $d['nombre'] . ' <' . $d['correo'] . '>']);
	if ($tipo === 'pqrsd') {
		wp_mail($d['correo'], sprintf(__('Radicado %s · Instituto SAR', 'sar-moderno'), $radicado),
			sprintf(__("Hola %1\$s:\n\nRecibimos su %2\$s con el radicado %3\$s.\nAsunto: %4\$s\n\nResponderemos dentro de los 15 días hábiles siguientes (Ley 1755 de 2015).\n\nIngeniería & Servicios SAR", 'sar-moderno'), $d['nombre'], mb_strtolower($d['tipo']), $radicado, $d['asunto']));
	}
	wp_safe_redirect(add_query_arg('enviado', $tipo === 'pqrsd' ? $radicado : '1', $volver) . '#formulario');
	exit;
}
add_action('admin_post_nopriv_sar_formulario', 'sar_procesar_formulario');
add_action('admin_post_sar_formulario', 'sar_procesar_formulario');
