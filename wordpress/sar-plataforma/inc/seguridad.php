<?php
/**
 * Seguridad: límite de intentos de acceso, bloqueo de cuentas no aprobadas, aislamiento del panel
 * para estudiantes, cabeceras y cierre de vías comunes de ataque.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- 1. Límite de intentos de acceso (aplica también a wp-login.php) ---------- */
function sarp_clave_login( $usuario ) {
	// Con el correo o con el documento es la misma cuenta: un solo contador.
	if ( is_email( $usuario ) ) {
		$u = get_user_by( 'email', $usuario );
		$usuario = $u ? $u->user_login : $usuario;
	}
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

/** Aviso con los intentos que quedan. Es igual exista o no el usuario, para no revelarlo. */
function sarp_login_restantes( $usuario ) {
	$s = sarp_ajustes();
	$k = sarp_clave_login( $usuario );
	$q = (int) $s['login_max'] - (int) get_transient( 'sarp_rl_' . md5( $k['u'] ) );
	if ( $q <= 0 ) {
		return sprintf( 'Usó los %d intentos. Por seguridad, espere %d minutos o use «¿Olvidó su contraseña?».', (int) $s['login_max'], (int) $s['login_bloqueo'] );
	}
	return 1 === $q ? 'Le queda 1 intento.' : sprintf( 'Le quedan %d intentos.', $q );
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

add_action( 'wp_login_failed', function ( $username, $error = null ) {
	// No gastan intentos: escribir durante el bloqueo (alargaría la espera) ni una cuenta pendiente o inactiva.
	if ( is_wp_error( $error ) && in_array( $error->get_error_code(), array( 'sarp_bloqueado', 'sarp_pendiente', 'sarp_inactiva' ), true ) ) {
		return;
	}
	$s   = sarp_ajustes();
	$k   = sarp_clave_login( $username );
	$seg = max( 1, (int) $s['login_bloqueo'] ) * MINUTE_IN_SECONDS;
	sarp_limite( $k['u'], 1000000, $seg );
	sarp_limite( $k['ip'], 1000000, $seg );
}, 10, 2 );

// Al cambiar la contraseña (por el correo o por el administrador) se quitan el bloqueo y los intentos usados.
add_action( 'wp_set_password', function ( $clave, $uid ) {
	$u = get_userdata( $uid );
	if ( $u ) {
		$k = sarp_clave_login( $u->user_login );
		delete_transient( 'sarp_rl_' . md5( $k['u'] ) );
	}
}, 10, 2 );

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
	foreach ( array( 'Demasiados intentos fallidos', 'pendiente de aprobación', 'no está activa', 'Ya se enviaron varios enlaces' ) as $propio ) {
		if ( false !== strpos( wp_strip_all_tags( (string) $msg ), $propio ) ) {
			return $msg;
		}
	}
	if ( isset( $_REQUEST['action'] ) && in_array( $_REQUEST['action'], array( 'lostpassword', 'retrievepassword' ), true ) ) { // phpcs:ignore
		return 'No se pudo enviar el enlace. Revise que escribió bien su usuario o correo; si el problema sigue, el sitio no está enviando correos (vea «Correos del sistema» en el manual).';
	}
	$usuario = isset( $_POST['log'] ) ? sanitize_user( wp_unslash( $_POST['log'] ) ) : ''; // phpcs:ignore
	return 'Usuario o contraseña incorrectos.' . ( $usuario && ! empty( $_POST['pwd'] ) ? ' ' . sarp_login_restantes( $usuario ) : '' ); // phpcs:ignore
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

/* ---------- 5. Límite de peticiones para todos los usuarios (protección contra ataques) ----------
 * Cuenta las peticiones que llegan a WordPress por cada conexión (IP) en ventanas de un minuto.
 * Si una conexión supera el límite, queda bloqueada unos minutos y recibe el código 429 («demasiadas peticiones»).
 * Aplica a visitantes, estudiantes, administradores, la API de las apps, el ingreso y los formularios.
 * Los administradores tienen un límite más alto porque el panel de WordPress hace más peticiones.
 */
function sarp_limite_exento() {
	if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() ) {
		return true;
	}
	// Peticiones que el propio servidor se hace a sí mismo (tareas programadas, revisión de salud del sitio).
	$srv = isset( $_SERVER['SERVER_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_ADDR'] ) ) : '';
	$propia = $srv && $srv === sarp_ip() && ! in_array( $srv, array( '127.0.0.1', '::1' ), true );
	return (bool) apply_filters( 'sarp_limite_exento', $propia );
}

function sarp_limite_responder( $min ) {
	$msg = sprintf( 'Demasiadas peticiones desde su conexión. Por seguridad, espere %d minutos e intente de nuevo.', $min );
	status_header( 429 );
	nocache_headers();
	header( 'Retry-After: ' . ( $min * 60 ) );
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore
	$json = false !== strpos( $uri, '/wp-json/' ) || false !== strpos( $uri, 'rest_route=' ) || wp_doing_ajax()
		|| false !== stripos( isset( $_SERVER['HTTP_ACCEPT'] ) ? (string) wp_unslash( $_SERVER['HTTP_ACCEPT'] ) : '', 'application/json' ); // phpcs:ignore
	if ( $json ) {
		header( 'Content-Type: application/json; charset=utf-8' );
		echo wp_json_encode( array( 'code' => 'sar_limite', 'message' => $msg, 'data' => array( 'status' => 429 ) ) );
	} else {
		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Espere un momento</title></head>'
			. '<body style="font-family:system-ui,sans-serif;max-width:560px;margin:12vh auto;padding:0 20px;color:#10221b"><h1 style="color:#055048">Espere un momento</h1><p>'
			. esc_html( $msg ) . '</p></body></html>';
	}
	exit;
}

add_action( 'init', function () {
	$s = sarp_ajustes();
	if ( empty( $s['limite_activo'] ) || sarp_limite_exento() ) {
		return;
	}
	$ip  = sarp_ip();
	$blk = 'sarp_blk_' . md5( $ip );
	$min = max( 1, (int) $s['limite_bloqueo'] );
	if ( get_transient( $blk ) ) {
		sarp_limite_responder( $min );
	}
	$admin = is_user_logged_in() && ( current_user_can( SARP_CAP ) || current_user_can( 'edit_posts' ) );
	$max   = (int) ( $admin ? $s['limite_min_admin'] : $s['limite_min'] );
	// Ventana fija de un minuto: la clave cambia cada minuto, así el contador no se alarga solo.
	$k = 'sarp_rq_' . md5( $ip . '|' . (int) floor( time() / 60 ) );
	$n = (int) get_transient( $k ) + 1;
	set_transient( $k, $n, 120 );
	if ( $n > $max ) {
		set_transient( $blk, 1, $min * MINUTE_IN_SECONDS );
		sarp_limite_registrar( $ip, $n );
		sarp_limite_responder( $min );
	}
}, 0 );

/** Guarda los últimos bloqueos (IP parcialmente oculta) para verlos en Campus SAR › Ajustes. */
function sarp_limite_registrar( $ip, $n ) {
	$lista = get_option( 'sarp_bloqueos', array() );
	$lista = is_array( $lista ) ? $lista : array();
	array_unshift( $lista, array( 'ip' => sarp_ip_oculta( $ip ), 'n' => (int) $n, 't' => time() ) );
	update_option( 'sarp_bloqueos', array_slice( $lista, 0, 30 ), false );
}
function sarp_ip_oculta( $ip ) {
	if ( false !== strpos( $ip, ':' ) ) {
		return implode( ':', array_slice( explode( ':', $ip ), 0, 3 ) ) . ':…';
	}
	$p = explode( '.', $ip );
	return $p[0] . '.' . ( $p[1] ?? '0' ) . '.' . ( $p[2] ?? '0' ) . '.***';
}

// «¿Olvidó su contraseña?»: máximo 5 solicitudes por conexión y 3 por usuario cada hora (evita llenar el correo).
add_action( 'lostpassword_post', function ( $errors, $user_data = null ) {
	if ( ! sarp_limite( 'clave_ip_' . sarp_ip(), 5, HOUR_IN_SECONDS ) || ( $user_data && ! sarp_limite( 'clave_u_' . $user_data->ID, 3, HOUR_IN_SECONDS ) ) ) {
		$errors->add( 'sarp_limite', 'Ya se enviaron varios enlaces para cambiar la contraseña. Revise su correo (también la carpeta de spam) o espere una hora.' );
	}
}, 10, 2 );

/* ---------- 6. Correo de recuperación obligatorio para administradores ----------
 * Quien administra el campus debe tener un correo real registrado: es la única forma de recuperar
 * la cuenta si olvida la contraseña («¿Olvidó su contraseña?» envía el enlace a ese correo).
 */
function sarp_correo_recuperacion_ok( $correo ) {
	$correo = strtolower( trim( (string) $correo ) );
	if ( ! is_email( $correo ) ) {
		return false;
	}
	$dom = substr( strrchr( $correo, '@' ), 1 );
	if ( in_array( $dom, array( 'example.com', 'example.org', 'example.net', 'localhost', 'correo.com', 'ejemplo.com', 'email.com', 'test.com' ), true ) ) {
		return false;
	}
	return ! preg_match( '/\.(local|test|invalid|localhost|example)$/', $dom );
}
function sarp_admin_sin_correo( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	return $user && $user->exists() && ( user_can( $user, SARP_CAP ) || user_can( $user, 'manage_options' ) ) && ! sarp_correo_recuperacion_ok( $user->user_email );
}

add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || ! sarp_admin_sin_correo() ) {
		return;
	}
	$pag = $GLOBALS['pagenow'] ?? '';
	if ( in_array( $pag, array( 'profile.php', 'admin-post.php', 'admin-ajax.php' ), true ) ) {
		return;
	}
	wp_safe_redirect( admin_url( 'profile.php?sarp_correo=1#email' ) );
	exit;
} );
add_action( 'admin_notices', function () {
	if ( ! sarp_admin_sin_correo() ) {
		return;
	}
	echo '<div class="notice notice-error"><p><b>Registre su correo electrónico para poder recuperar la contraseña.</b> Escriba un correo real que usted revise en el campo «Correo electrónico» de esta página y pulse «Actualizar perfil». El correo queda guardado de inmediato y le llega un mensaje de aviso. Mientras no lo registre, las demás pantallas del panel quedan en espera.</p></div>';
} );
// Si el correo actual no sirve (vacío o de ejemplo), el nuevo se guarda de inmediato: un enlace de confirmación
// no podría llegar a ninguna parte y el administrador quedaría sin poder usar el panel.
add_action( 'personal_options_update', function () {
	if ( sarp_admin_sin_correo() ) {
		remove_action( 'personal_options_update', 'send_confirmation_on_profile_email' );
	}
}, 1 );
add_action( 'profile_update', function ( $uid, $antes ) {
	$u = get_userdata( $uid );
	if ( $u && ! sarp_correo_recuperacion_ok( $antes->user_email ) && sarp_correo_recuperacion_ok( $u->user_email ) && ( user_can( $u, SARP_CAP ) || user_can( $u, 'manage_options' ) ) ) {
		wp_mail( $u->user_email, 'Correo de recuperación registrado · ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			"Hola {$u->display_name}:\n\nEste correo quedó registrado para recuperar su cuenta de administrador ({$u->user_login}) en " . home_url( '/' ) . ".\nSi olvida la contraseña, use «¿Olvidó su contraseña?» en " . wp_lostpassword_url() . " y le llegará aquí un enlace para crear una nueva.\n\nSi usted no hizo este cambio, comuníquese de inmediato con el instituto." );
	}
}, 10, 2 );
