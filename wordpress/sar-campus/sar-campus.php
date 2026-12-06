<?php
/**
 * Plugin Name: SAR Campus Virtual
 * Description: Campus virtual del Instituto SAR (catálogo, cursos interactivos, progreso y Tutor IA). Inserta el campus con el shortcode [sar_campus] y conecta el Tutor IA a la API de Claude de forma segura desde el servidor.
 * Version: 1.0.0
 * Author: Instituto SAR
 * Text Domain: sar-campus
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'SAR_CAMPUS_VER', '1.0.0' );
define( 'SAR_CAMPUS_OPT', 'sar_campus_settings' );

/* ---------- Ajustes ---------- */
function sar_campus_defaults() {
	return array(
		'api_key'    => '',
		'model'      => 'claude-opus-5-5',
		'rate_limit' => 40,           // preguntas por hora por visitante (IP)
		'verify_url' => '',           // página con [sar_verificar_diploma], si existe
		'height'     => 900,
	);
}
function sar_campus_opts() {
	return wp_parse_args( get_option( SAR_CAMPUS_OPT, array() ), sar_campus_defaults() );
}

register_activation_hook( __FILE__, function () {
	if ( ! get_option( SAR_CAMPUS_OPT ) ) { add_option( SAR_CAMPUS_OPT, sar_campus_defaults() ); }
	// Crea la página "Campus Virtual" si no existe.
	if ( ! get_page_by_path( 'campus-virtual' ) ) {
		wp_insert_post( array(
			'post_title'   => 'Campus Virtual',
			'post_name'    => 'campus-virtual',
			'post_content' => '[sar_campus]',
			'post_status'  => 'publish',
			'post_type'    => 'page',
		) );
	}
} );

add_action( 'admin_menu', function () {
	add_options_page( 'Campus Virtual SAR', 'Campus Virtual SAR', 'manage_options', 'sar-campus', 'sar_campus_settings_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'sar_campus', SAR_CAMPUS_OPT, array( 'sanitize_callback' => 'sar_campus_sanitize' ) );
} );

function sar_campus_sanitize( $in ) {
	$old = sar_campus_opts();
	$out = sar_campus_defaults();
	// La clave solo se reemplaza si el administrador escribe una nueva.
	$out['api_key']    = ! empty( $in['api_key'] ) ? sanitize_text_field( $in['api_key'] ) : $old['api_key'];
	if ( ! empty( $in['clear_key'] ) ) { $out['api_key'] = ''; }
	$out['model']      = preg_match( '/^[a-z0-9.\-]+$/', $in['model'] ?? '' ) ? $in['model'] : $old['model'];
	$out['rate_limit'] = max( 1, min( 500, absint( $in['rate_limit'] ?? 40 ) ) );
	$out['verify_url'] = esc_url_raw( $in['verify_url'] ?? '' );
	$out['height']     = max( 500, min( 3000, absint( $in['height'] ?? 900 ) ) );
	return $out;
}

function sar_campus_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$o = sar_campus_opts();
	$page = get_page_by_path( 'campus-virtual' );
	?>
	<div class="wrap">
		<h1>Campus Virtual SAR</h1>
		<p>Inserta el campus en cualquier página con <code>[sar_campus]</code>.
		<?php if ( $page ) : ?> La página <a href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank">Campus Virtual</a> ya está creada; agrégala al menú en <em>Apariencia › Menús</em>.<?php endif; ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'sar_campus' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="sar_key">Clave de la API de Claude</label></th>
					<td><input type="password" id="sar_key" name="<?php echo SAR_CAMPUS_OPT; ?>[api_key]" value="" class="regular-text" autocomplete="off" placeholder="<?php echo $o['api_key'] ? 'Guardada (escribe otra para reemplazarla)' : 'sk-ant-...'; ?>">
					<?php if ( $o['api_key'] ) : ?><label><input type="checkbox" name="<?php echo SAR_CAMPUS_OPT; ?>[clear_key]" value="1"> Borrar la clave</label><?php endif; ?>
					<p class="description">Se obtiene en console.anthropic.com. Queda guardada en el servidor; nunca se envía al navegador. Sin clave, el Tutor IA responde en modo sin conexión con el material del curso.</p></td></tr>
				<tr><th scope="row"><label for="sar_model">Modelo</label></th>
					<td><input type="text" id="sar_model" name="<?php echo SAR_CAMPUS_OPT; ?>[model]" value="<?php echo esc_attr( $o['model'] ); ?>" class="regular-text">
					<p class="description">Por defecto <code>claude-opus-5-5</code>. Para reducir costos puedes usar <code>claude-haiku-5-5</code>.</p></td></tr>
				<tr><th scope="row"><label for="sar_rl">Límite de preguntas</label></th>
					<td><input type="number" id="sar_rl" min="1" max="500" name="<?php echo SAR_CAMPUS_OPT; ?>[rate_limit]" value="<?php echo esc_attr( $o['rate_limit'] ); ?>"> por hora y por visitante</td></tr>
				<tr><th scope="row"><label for="sar_ver">Página de verificación de certificados</label></th>
					<td><input type="url" id="sar_ver" name="<?php echo SAR_CAMPUS_OPT; ?>[verify_url]" value="<?php echo esc_attr( $o['verify_url'] ); ?>" class="regular-text" placeholder="https://www.institutosar.edu.co/verificar/">
					<p class="description">Opcional. La página donde está el shortcode <code>[sar_verificar_diploma]</code> del plugin SAR Diplomas.</p></td></tr>
				<tr><th scope="row"><label for="sar_h">Alto del campus</label></th>
					<td><input type="number" id="sar_h" min="500" max="3000" name="<?php echo SAR_CAMPUS_OPT; ?>[height]" value="<?php echo esc_attr( $o['height'] ); ?>"> px</td></tr>
			</table>
			<?php submit_button( 'Guardar cambios' ); ?>
		</form>
	</div>
	<?php
}

/* ---------- Shortcode ---------- */
add_shortcode( 'sar_campus', function ( $atts ) {
	$o    = sar_campus_opts();
	$atts = shortcode_atts( array( 'height' => $o['height'] ), $atts, 'sar_campus' );
	$args = array( 'site' => home_url( '/' ) );
	if ( $o['api_key'] ) { $args['ai'] = rest_url( 'sar-campus/v1/tutor' ); }
	if ( $o['verify_url'] ) { $args['verify'] = $o['verify_url']; }
	$src = add_query_arg( array_map( 'rawurlencode', $args ), plugins_url( 'campus/index.html', __FILE__ ) ) . '#inicio';
	return sprintf(
		'<div class="sar-campus-embed"><iframe src="%1$s" title="Campus Virtual SAR" style="width:100%%;height:%2$dpx;border:0;display:block" loading="lazy" allow="clipboard-write"></iframe><p style="font-size:13px;margin-top:6px"><a href="%1$s" target="_blank" rel="noopener">Abrir el campus en pantalla completa</a></p></div>',
		esc_url( $src ),
		absint( $atts['height'] )
	);
} );

/* ---------- Tutor IA (proxy seguro a la API de Claude) ---------- */
add_action( 'rest_api_init', function () {
	register_rest_route( 'sar-campus/v1', '/tutor', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true', // público: protegido por límite por IP y tamaño máximo
		'callback'            => 'sar_campus_tutor',
	) );
} );

function sar_campus_client_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
}

function sar_campus_tutor( WP_REST_Request $req ) {
	$o = sar_campus_opts();
	if ( empty( $o['api_key'] ) ) {
		return new WP_REST_Response( array( 'error' => 'El Tutor IA no está configurado.' ), 503 );
	}
	// Límite por visitante.
	$key   = 'sar_campus_rl_' . md5( sar_campus_client_ip() );
	$count = (int) get_transient( $key );
	if ( $count >= (int) $o['rate_limit'] ) {
		return new WP_REST_Response( array( 'error' => 'Alcanzaste el límite de preguntas por hora. Intenta más tarde.' ), 429 );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	$body = $req->get_json_params();
	$msgs = isset( $body['messages'] ) && is_array( $body['messages'] ) ? array_slice( $body['messages'], -12 ) : array();
	$clean = array();
	$total = 0;
	foreach ( $msgs as $m ) {
		$role = ( isset( $m['role'] ) && 'assistant' === $m['role'] ) ? 'assistant' : 'user';
		$text = isset( $m['content'] ) && is_string( $m['content'] ) ? wp_strip_all_tags( $m['content'] ) : '';
		$text = mb_substr( $text, 0, 8000 );
		$total += mb_strlen( $text );
		if ( '' !== $text ) { $clean[] = array( 'role' => $role, 'content' => $text ); }
	}
	if ( ! $clean || 'user' !== end( $clean )['role'] || $total > 24000 ) {
		return new WP_REST_Response( array( 'error' => 'Solicitud no válida.' ), 400 );
	}
	$want_json = ! empty( $body['json'] );

	$system = 'Eres el Tutor IA del Campus Virtual del Instituto SAR (Colombia), especializado en Seguridad y Salud en el Trabajo. '
		. 'Responde solo sobre los cursos del campus y temas de SST; si te piden otra cosa, redirige amablemente al curso. Responde en español.'
		. ( $want_json ? ' Responde únicamente con un objeto JSON válido, sin texto adicional ni bloques de código.' : '' );

	$payload = array(
		'model'         => $o['model'],
		'max_tokens'    => 2000,
		'system'        => $system,
		'messages'      => $clean,
		'output_config' => array( 'effort' => 'low' ),
	);
	$headers = array(
		'Content-Type'      => 'application/json',
		'x-api-key'         => $o['api_key'],
		'anthropic-version' => '2026-10-21',
	);
	// Respaldo automático del servidor si el modelo principal declina una solicitud.
	if ( in_array( $o['model'], array( 'claude-opus-5-5', 'claude-opus-5', 'claude-sonnet-5-5', 'claude-fable-5-2', 'claude-fable-5-1' ), true ) ) {
		$payload['fallbacks']      = 'default';
		$headers['anthropic-beta'] = 'server-side-fallback-2026-07-01';
	}

	$res = wp_remote_post( 'https://api.anthropic.com/v1/messages', array(
		'headers' => $headers,
		'body'    => wp_json_encode( $payload ),
		'timeout' => 90,
	) );
	if ( is_wp_error( $res ) ) {
		return new WP_REST_Response( array( 'error' => 'No se pudo contactar el servicio de IA.' ), 502 );
	}
	$code = wp_remote_retrieve_response_code( $res );
	$data = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== $code || ! is_array( $data ) ) {
		$status = ( 429 === $code ) ? 429 : 502;
		return new WP_REST_Response( array( 'error' => 'El servicio de IA no respondió correctamente (' . (int) $code . ').' ), $status );
	}
	if ( isset( $data['stop_reason'] ) && 'refusal' === $data['stop_reason'] ) {
		return new WP_REST_Response( array( 'text' => 'No puedo responder esa solicitud. Pregúntame sobre el contenido del curso.' ), 200 );
	}
	$text = '';
	foreach ( (array) ( $data['content'] ?? array() ) as $block ) {
		if ( isset( $block['type'], $block['text'] ) && 'text' === $block['type'] ) { $text .= $block['text']; }
	}
	$out = array( 'text' => $text );
	if ( $want_json ) {
		$clean_json = trim( preg_replace( '/^```(?:json)?|```$/m', '', trim( $text ) ) );
		$parsed     = json_decode( $clean_json, true );
		if ( is_array( $parsed ) ) { $out['json'] = $parsed; }
	}
	return new WP_REST_Response( $out, 200 );
}
