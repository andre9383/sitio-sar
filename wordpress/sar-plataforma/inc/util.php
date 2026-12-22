<?php
/**
 * Utilidades comunes: ajustes, nombres de tablas, límites de intentos y ayudantes de datos.
 */

defined( 'ABSPATH' ) || exit;

function sarp_t( $nombre ) {
	global $wpdb;
	return $wpdb->prefix . 'sar_' . $nombre; // sar_diplomas, sar_empresas, sar_matriculas, sar_progreso
}

/** Ajustes con valores por defecto. */
function sarp_ajustes() {
	$def = array(
		'inst'             => 'Ingeniería & Servicios SAR',
		'pref'             => 'SAR',
		'mintrabajo'       => '-08SE20252200000000-11365',
		'ciudad'           => 'Yopal Casanare',
		'programa'         => 'TRABAJO EN ALTURAS',
		'vigencia'         => 12,
		'nota_minima'      => 80,
		'registro_abierto' => 1,
		'correo_aviso'     => get_option( 'admin_email' ),
		'login_max'        => 5,   // intentos fallidos por usuario antes de bloquear
		'login_max_ip'     => 20,  // intentos fallidos por IP antes de bloquear
		'login_bloqueo'    => 15,  // minutos de bloqueo
		'max_archivo_mb'   => 5,
		'api_activa'       => 1,   // app Android del administrador
		'api_dias'         => 30,  // días que dura la sesión de la app
		'limite_activo'    => 1,   // límite de peticiones por conexión (todos los usuarios)
		'limite_min'       => 120, // peticiones por minuto: visitantes, estudiantes y apps
		'limite_min_admin' => 600, // peticiones por minuto: administradores e instructores en el panel
		'limite_bloqueo'   => 10,  // minutos de bloqueo al superar el límite
	);
	$s = get_option( 'sarp_ajustes', array() );
	return wp_parse_args( is_array( $s ) ? array_intersect_key( $s, $def ) : array(), $def );
}

function sarp_ip() {
	// Solo REMOTE_ADDR: las cabeceras X-Forwarded-For las puede falsificar cualquiera.
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
}

/**
 * Contador con ventana de tiempo (transients). Devuelve true si aún no se alcanzó el límite y suma 1.
 */
function sarp_limite( $clave, $max, $segundos, $sumar = true ) {
	$k = 'sarp_rl_' . md5( $clave );
	$n = (int) get_transient( $k );
	if ( $n >= $max ) {
		return false;
	}
	if ( $sumar ) {
		set_transient( $k, $n + 1, $segundos );
	}
	return true;
}

/* ---------- Estudiantes ---------- */
function sarp_es_estudiante( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	return $user && $user->exists() && in_array( 'sar_estudiante', (array) $user->roles, true );
}
function sarp_estado_usuario( $user_id ) {
	$e = get_user_meta( $user_id, 'sar_estado', true );
	return $e ? $e : 'aprobado'; // Usuarios que no pasaron por el registro (p. ej. administradores).
}
function sarp_estados_usuario() {
	return array(
		'pendiente'  => 'Pendiente de aprobación',
		'aprobado'   => 'Aprobado',
		'rechazado'  => 'Rechazado',
		'suspendido' => 'Suspendido',
	);
}
function sarp_tipos_documento() {
	return array(
		'CC'  => 'cedula de ciudadanía',
		'CE'  => 'cédula de extranjería',
		'TI'  => 'tarjeta de identidad',
		'PPT' => 'permiso por protección temporal',
		'PEP' => 'permiso especial de permanencia',
		'PA'  => 'pasaporte',
	);
}

/* ---------- Limpieza de datos ---------- */
function sarp_txt( $v, $max = 200 ) {
	return mb_substr( sanitize_text_field( (string) $v ), 0, $max );
}
function sarp_doc( $v ) {
	return substr( preg_replace( '/[^A-Za-z0-9]/', '', (string) $v ), 0, 20 );
}
function sarp_codigo_limpio( $v ) {
	return substr( strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $v ) ), 0, 40 );
}
function sarp_fecha( $v ) {
	$v = sanitize_text_field( (string) $v );
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
		return '';
	}
	return $v;
}
function sarp_dmy( $ymd ) {
	return $ymd ? gmdate( 'd-m-Y', strtotime( $ymd ) ) : '';
}

/* ---------- Empresas ---------- */
function sarp_empresas() {
	global $wpdb;
	return $wpdb->get_results( 'SELECT * FROM ' . sarp_t( 'empresas' ) . ' ORDER BY nombre' ); // phpcs:ignore
}
function sarp_empresa( $id ) {
	global $wpdb;
	return $id ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'empresas' ) . ' WHERE id=%d', $id ) ) : null; // phpcs:ignore
}

/* ---------- URLs ---------- */
function sarp_url_campus( $args = array() ) {
	$id  = (int) get_option( 'sarp_pagina_campus' );
	$url = $id ? get_permalink( $id ) : home_url( '/campus-virtual/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}
function sarp_url_verificar( $codigo = '' ) {
	$id  = (int) get_option( 'sarp_pagina_certificados' );
	$url = $id ? get_permalink( $id ) : home_url( '/certificados/' );
	return $codigo ? add_query_arg( 'codigo', rawurlencode( $codigo ), $url ) : $url;
}

/** Aviso tipo "flash" para el usuario actual (se muestra una vez). */
function sarp_aviso( $texto, $tipo = 'ok' ) {
	$uid = get_current_user_id();
	$k   = 'sarp_aviso_' . ( $uid ? $uid : md5( sarp_ip() ) );
	set_transient( $k, array( 't' => $texto, 'c' => $tipo ), 120 );
}
function sarp_aviso_html() {
	$uid = get_current_user_id();
	$k   = 'sarp_aviso_' . ( $uid ? $uid : md5( sarp_ip() ) );
	$a   = get_transient( $k );
	if ( ! $a ) {
		return '';
	}
	delete_transient( $k );
	return '<div class="sarc-aviso sarc-aviso--' . esc_attr( $a['c'] ) . '" role="status">' . esc_html( $a['t'] ) . '</div>';
}

/** Redirección segura de vuelta a una URL del propio sitio. */
function sarp_volver( $url = '' ) {
	$url = $url ? $url : wp_get_referer();
	wp_safe_redirect( $url ? $url : sarp_url_campus() );
	exit;
}

/** Correo al administrador (si está configurado). */
function sarp_avisar_admin( $asunto, $texto ) {
	$to = sarp_ajustes()['correo_aviso'];
	if ( is_email( $to ) ) {
		wp_mail( $to, '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] ' . $asunto, $texto );
	}
}
