<?php
/**
 * Cuentas de estudiantes: solicitud de acceso, ingreso, salida y cambio de contraseña desde el campus.
 * Toda cuenta nueva queda «pendiente» hasta que el administrador la aprueba y la matricula en un curso.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Solicitud de acceso (registro) ---------- */
add_action( 'admin_post_nopriv_sarp_registro', 'sarp_registro' );
add_action( 'admin_post_sarp_registro', 'sarp_registro' );
function sarp_registro() {
	$volver = sarp_url_campus( array( 'vista' => 'registro' ) );
	if ( ! isset( $_POST['_sarp'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_sarp'] ), 'sarp_registro' ) ) {
		sarp_aviso( 'La sesión del formulario expiró. Intente de nuevo.', 'error' );
		sarp_volver( $volver );
	}
	if ( ! sarp_ajustes()['registro_abierto'] ) {
		sarp_volver( sarp_url_campus() );
	}
	// Trampas para robots: campo oculto que una persona no llena y tiempo mínimo para diligenciar.
	$t = isset( $_POST['sarp_t'] ) ? (int) $_POST['sarp_t'] : 0;
	if ( ! empty( $_POST['sarp_web'] ) || ! $t || time() - $t < 4 ) {
		sarp_aviso( 'No se pudo enviar la solicitud. Intente de nuevo.', 'error' );
		sarp_volver( $volver );
	}
	if ( ! sarp_limite( 'registro_' . sarp_ip(), 5, HOUR_IN_SECONDS ) ) {
		sarp_aviso( 'Se enviaron demasiadas solicitudes desde esta conexión. Intente más tarde.', 'error' );
		sarp_volver( $volver );
	}
	$in     = wp_unslash( $_POST );
	$nombre = sarp_txt( $in['nombre'] ?? '', 150 );
	$tipo   = isset( sarp_tipos_documento()[ $in['tipo_doc'] ?? '' ] ) ? $in['tipo_doc'] : 'CC';
	$doc    = sarp_doc( $in['documento'] ?? '' );
	$correo = sanitize_email( $in['correo'] ?? '' );
	$tel    = sarp_txt( preg_replace( '/[^0-9+ ]/', '', (string) ( $in['telefono'] ?? '' ) ), 20 );
	$emp    = sarp_txt( $in['empresa'] ?? '', 150 );
	$nit    = sarp_txt( $in['nit'] ?? '', 30 );
	$curso  = absint( $in['curso'] ?? 0 );
	$dep    = sarp_depto_codigo( $in['departamento'] ?? '' );
	$mun    = $dep ? sarp_municipio_codigo( $dep, $in['municipio'] ?? '' ) : '';
	$clave  = (string) ( $in['clave'] ?? '' );
	$clave2 = (string) ( $in['clave2'] ?? '' );

	$err = array();
	if ( mb_strlen( $nombre ) < 5 ) {
		$err[] = 'Escriba su nombre completo.';
	}
	if ( strlen( $doc ) < 5 ) {
		$err[] = 'Número de documento no válido.';
	}
	if ( ! is_email( $correo ) ) {
		$err[] = 'Correo electrónico no válido.';
	}
	if ( ! sarp_clave_valida( $clave ) ) {
		$err[] = 'La contraseña debe tener al menos 8 caracteres, con letras y números.';
	} elseif ( $clave !== $clave2 ) {
		$err[] = 'Las contraseñas no coinciden.';
	}
	if ( $curso && ( 'sar_curso' !== get_post_type( $curso ) || 'publish' !== get_post_status( $curso ) ) ) {
		$curso = 0;
	}
	if ( ! $dep || ! $mun ) {
		$err[] = 'Elija el departamento y el municipio donde trabaja.';
	}
	if ( empty( $in['acepto'] ) ) {
		$err[] = 'Debe autorizar el tratamiento de datos personales.';
	}
	if ( ! $err && ( username_exists( $doc ) || email_exists( $correo ) ) ) {
		$err[] = 'Ya existe una cuenta con ese documento o correo. Si olvidó su contraseña use «¿Olvidó su contraseña?».';
	}
	if ( $err ) {
		sarp_aviso( implode( ' ', $err ), 'error' );
		sarp_volver( $volver );
	}
	$partes = explode( ' ', $nombre, 2 );
	$uid    = wp_insert_user( array(
		'user_login'   => $doc,
		'user_pass'    => $clave,
		'user_email'   => $correo,
		'display_name' => $nombre,
		'first_name'   => $partes[0],
		'last_name'    => $partes[1] ?? '',
		'role'         => 'sar_estudiante',
	) );
	if ( is_wp_error( $uid ) ) {
		sarp_aviso( 'No se pudo crear la solicitud. Revise los datos.', 'error' );
		sarp_volver( $volver );
	}
	update_user_meta( $uid, 'sar_estado', 'pendiente' );
	update_user_meta( $uid, 'sar_tipo_doc', $tipo );
	update_user_meta( $uid, 'sar_documento', $doc );
	update_user_meta( $uid, 'sar_telefono', $tel );
	update_user_meta( $uid, 'sar_empresa_texto', $emp );
	update_user_meta( $uid, 'sar_nit_texto', $nit );
	update_user_meta( $uid, 'sar_curso_solicitado', $curso );
	update_user_meta( $uid, 'sar_departamento', $dep );
	update_user_meta( $uid, 'sar_municipio', $mun );
	update_user_meta( $uid, 'sar_registro', current_time( 'mysql' ) );

	sarp_avisar_admin( 'Nueva solicitud de acceso al campus', sprintf(
		"%s (%s %s) solicitó acceso al campus%s%s.\n\nAprobar o rechazar: %s",
		$nombre, $tipo, $doc, $curso ? ' para el curso «' . get_the_title( $curso ) . '»' : '', $emp ? ' por la empresa ' . $emp : '',
		admin_url( 'admin.php?page=sar-estudiantes&estado=pendiente' )
	) );
	sarp_aviso( 'Solicitud enviada. El administrador del campus revisará sus datos y le avisará por correo cuando su cuenta esté aprobada.', 'ok' );
	sarp_volver( sarp_url_campus( array( 'vista' => 'enviado' ) ) );
}

/* ---------- Ingreso ---------- */
add_action( 'admin_post_nopriv_sarp_ingreso', 'sarp_ingreso' );
add_action( 'admin_post_sarp_ingreso', 'sarp_ingreso' );
function sarp_ingreso() {
	if ( ! isset( $_POST['_sarp'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_sarp'] ), 'sarp_ingreso' ) ) {
		sarp_aviso( 'La sesión del formulario expiró. Intente de nuevo.', 'error' );
		sarp_volver( sarp_url_campus() );
	}
	$usuario = sanitize_user( wp_unslash( $_POST['usuario'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$clave   = (string) wp_unslash( $_POST['clave'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$ir      = (string) wp_unslash( $_POST['ir'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- se comprueba en sarp_panel_destino()
	$ingreso = sarp_url_campus( sarp_panel_destino( $ir ) ? array( 'ir' => rawurlencode( $ir ) ) : array() );
	// Se puede entrar con el número de documento o con el correo.
	if ( is_email( $usuario ) ) {
		$u = get_user_by( 'email', $usuario );
		if ( $u ) {
			$usuario = $u->user_login;
		}
	}
	$user = wp_signon( array(
		'user_login'    => $usuario,
		'user_password' => $clave,
		'remember'      => ! empty( $_POST['recordar'] ),
	), is_ssl() );
	if ( is_wp_error( $user ) ) {
		$c   = $user->get_error_code();
		$msg = in_array( $c, array( 'sarp_bloqueado', 'sarp_pendiente', 'sarp_inactiva' ), true ) ? $user->get_error_message() : 'Documento/correo o contraseña incorrectos.' . ( $usuario && '' !== $clave ? ' ' . sarp_login_restantes( $usuario ) : '' );
		sarp_aviso( $msg, 'error' );
		sarp_volver( $ingreso );
	}
	// Administradores e instructores llegan directo a su panel; los estudiantes, a sus cursos.
	$destino = user_can( $user, SARP_CAP_ADMIN ) ? sarp_panel_destino( $ir ) : '';
	wp_safe_redirect( $destino ? $destino : ( user_can( $user, SARP_CAP ) ? sarp_url_panel( $user ) : sarp_url_campus() ) );
	exit;
}

/* ---------- Salida ---------- */
add_action( 'admin_post_sarp_salir', function () {
	check_admin_referer( 'sarp_salir' );
	wp_logout();
	wp_safe_redirect( sarp_url_campus() );
	exit;
} );

/* ---------- Cambio de contraseña ---------- */
add_action( 'admin_post_sarp_clave', function () {
	check_admin_referer( 'sarp_clave' );
	$u      = wp_get_current_user();
	$actual = (string) wp_unslash( $_POST['actual'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$nueva  = (string) wp_unslash( $_POST['nueva'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$volver = sarp_url_campus( array( 'vista' => 'perfil' ) );
	if ( ! $u->exists() || ! wp_check_password( $actual, $u->user_pass, $u->ID ) ) {
		sarp_aviso( 'La contraseña actual no es correcta.', 'error' );
		sarp_volver( $volver );
	}
	if ( ! sarp_clave_valida( $nueva ) ) {
		sarp_aviso( 'La nueva contraseña debe tener al menos 8 caracteres, con letras y números.', 'error' );
		sarp_volver( $volver );
	}
	wp_set_password( $nueva, $u->ID ); // cierra las demás sesiones
	wp_set_auth_cookie( $u->ID );
	sarp_aviso( 'Contraseña actualizada.', 'ok' );
	sarp_volver( $volver );
} );

/** Avisa al estudiante cuando su cuenta es aprobada. */
function sarp_correo_aprobado( $uid ) {
	$u = get_userdata( $uid );
	if ( ! $u || ! is_email( $u->user_email ) ) {
		return;
	}
	wp_mail( $u->user_email, 'Su cuenta del Campus Virtual SAR fue aprobada', sprintf(
		"Hola %s:\n\nSu cuenta del Campus Virtual del Instituto SAR ya está activa.\n\nIngrese en %s con su número de documento (%s) y la contraseña que creó.\n\nIngeniería & Servicios SAR",
		$u->display_name, sarp_url_campus(), $u->user_login
	) );
}
