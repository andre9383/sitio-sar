<?php
/**
 * Seguridad: límite de intentos de acceso, bloqueo de cuentas no aprobadas, aislamiento del panel
 * para estudiantes, cabeceras y cierre de vías comunes de ataque.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- 1. Límite de intentos de acceso (aplica también a wp-login.php) ---------- */
function sarp_clave_login( $usuario ) {
	return array(
		'u'  => 'login_u_' . strtolower( (string) $usuario ),
		'ip' => 'login_ip_' . sarp_ip(),
	);
}
function sarp_login_bloqueado( $usuario ) {
	$s = sarp_ajustes();
	$k = sarp_clave_login( $usuario );
	return ! sarp_limite( $k['ip'], (int) $s['login_max_ip'], 60, false ) || ( $usuario && ! sarp_limite( $k['u'], (int) $s['login_max'], 60, false ) );
}

// Prioridad 99: el núcleo (prioridad 20) ignora errores anteriores y vuelve a validar la clave,
// así que el bloqueo se aplica después y reemplaza cualquier resultado, incluso una clave correcta.
add_filter( 'authenticate', function ( $user, $username ) {
	if ( $username && sarp_login_bloqueado( $username ) ) {
		$min = (int) sarp_ajustes()['login_bloqueo'];
		return new WP_Error( 'sarp_bloqueado', sprintf( 'Demasiados intentos fallidos. Por seguridad, espere %d minutos e intente de nuevo.', $min ) );
	}
	return $user;
}, 99, 2 );

add_action( 'wp_login_failed', function ( $username ) {
	$s   = sarp_ajustes();
	$k   = sarp_clave_login( $username );
	$seg = max( 1, (int) $s['login_bloqueo'] ) * MINUTE_IN_SECONDS;
	sarp_limite( $k['u'], 1000000, $seg );
	sarp_limite( $k['ip'], 1000000, $seg );
} );

add_action( 'wp_login', function ( $login ) {
	$k = sarp_clave_login( $login );
	delete_transient( 'sarp_rl_' . md5( $k['u'] ) );
}, 10, 1 );

/* ---------- 2. Solo entran estudiantes aprobados por el administrador ---------- */
add_filter( 'wp_authenticate_user', function ( $user ) {
	if ( $user instanceof WP_User && sarp_es_estudiante( $user ) ) {
		$e = sarp_estado_usuario( $user->ID );
		if ( 'pendiente' === $e ) {
			return new WP_Error( 'sarp_pendiente', 'Su cuenta está pendiente de aprobación por el administrador del campus. Le avisaremos cuando esté activa.' );
		}
		if ( 'aprobado' !== $e ) {
			return new WP_Error( 'sarp_inactiva', 'Su cuenta no está activa. Comuníquese con el Instituto SAR.' );
		}
	}
	return $user;
}, 20 );

// Si el administrador suspende a un estudiante con la sesión abierta, se cierra en la siguiente visita.
add_action( 'init', function () {
	if ( is_user_logged_in() && sarp_es_estudiante() && 'aprobado' !== sarp_estado_usuario( get_current_user_id() ) ) {
		wp_logout();
	}
}, 1 );

// Mensaje genérico: no revela si el usuario existe (sí muestra los avisos propios de bloqueo o aprobación).
add_filter( 'login_errors', function ( $msg ) {
	// Los avisos propios (bloqueo, cuenta pendiente o inactiva) se muestran; cualquier otro error queda genérico
	// para no revelar si un usuario existe.
	foreach ( array( 'Demasiados intentos fallidos', 'pendiente de aprobación', 'no está activa' ) as $propio ) {
		if ( false !== strpos( wp_strip_all_tags( (string) $msg ), $propio ) ) {
			return $msg;
		}
	}
	return 'Usuario o contraseña incorrectos.';
}, 99 );

/* ---------- 3. Los estudiantes no ven el escritorio de WordPress ---------- */
add_action( 'admin_init', function () {
	if ( sarp_es_estudiante() && ! wp_doing_ajax() && 'admin-post.php' !== ( $GLOBALS['pagenow'] ?? '' ) && ! current_user_can( 'edit_posts' ) ) {
		wp_safe_redirect( sarp_url_campus() );
		exit;
	}
} );
add_filter( 'show_admin_bar', function ( $show ) {
	return sarp_es_estudiante() ? false : $show;
} );
add_filter( 'login_redirect', function ( $to, $req, $user ) {
	return ( $user instanceof WP_User && sarp_es_estudiante( $user ) ) ? sarp_url_campus() : $to;
}, 10, 3 );

/* ---------- 4. Endurecimiento general ---------- */
add_filter( 'xmlrpc_enabled', '__return_false' );
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
add_filter( 'wp_headers', function ( $h ) {
	unset( $h['X-Pingback'] );
	return $h;
} );

// No listar usuarios ni exponer cursos, lecciones (con respuestas) a visitantes por la API REST.
add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
	$ruta = $request->get_route();
	if ( preg_match( '#^/wp/v2/(users|sar_curso|sar_leccion|types/sar_)#', $ruta ) && ! current_user_can( 'edit_posts' ) && ! current_user_can( SARP_CAP ) ) {
		return new WP_Error( 'rest_forbidden', 'No autorizado.', array( 'status' => rest_authorization_required_code() ) );
	}
	return $result;
}, 10, 3 );

// Evita descubrir nombres de usuario con ?author=N.
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() && ( isset( $_GET['author'] ) || is_author() ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 ); // antes de redirect_canonical, que revelaría /author/usuario/

// Cabeceras de seguridad en la parte pública.
add_action( 'send_headers', function () {
	if ( is_admin() || headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000' );
	}
} );

// Las páginas del campus nunca se guardan en caché (contienen datos personales).
add_action( 'template_redirect', function () {
	$id = (int) get_option( 'sarp_pagina_campus' );
	if ( $id && is_page( $id ) ) {
		nocache_headers();
	}
} );

// Contraseñas: mínimo 8 caracteres con letras y números al registrarse o cambiarlas en el campus.
function sarp_clave_valida( $clave ) {
	return is_string( $clave ) && strlen( $clave ) >= 8 && strlen( $clave ) <= 100 && preg_match( '/[A-Za-z]/', $clave ) && preg_match( '/\d/', $clave );
}
