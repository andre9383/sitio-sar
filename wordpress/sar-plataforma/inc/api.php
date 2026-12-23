<?php
/**
 * API REST para la app Android del administrador (espacio de nombres sar/v1).
 *
 * Seguridad:
 *  - Solo pueden entrar usuarios con permiso de administrar el campus todo el campus (administrador general o administrador del campus); ni instructores ni estudiantes.
 *  - El ingreso pasa por el mismo límite de intentos y bloqueo del sitio (wp-login).
 *  - La app recibe un token aleatorio de 256 bits; en la base de datos solo se guarda su huella SHA-256.
 *    El token vence (Ajustes › días de sesión) y se puede revocar desde Campus SAR › Ajustes.
 *  - Exige HTTPS (salvo en un equipo local de pruebas).
 *  - El token viaja en la cabecera «X-SAR-Token» (o «Authorization: Bearer», que algunos hostings eliminan).
 */

defined( 'ABSPATH' ) || exit;

const SARP_API = 'sar/v1';

add_action( 'rest_api_init', function () {
	$pub  = '__return_true';
	$auth = 'sarp_api_permiso';
	$id   = array( 'id' => array( 'validate_callback' => function ( $v ) {
		return is_numeric( $v ) && $v > 0;
	} ) );
	register_rest_route( SARP_API, '/estado', array( 'methods' => 'GET', 'callback' => 'sarp_api_estado', 'permission_callback' => $pub ) );
	register_rest_route( SARP_API, '/ingresar', array( 'methods' => 'POST', 'callback' => 'sarp_api_ingresar', 'permission_callback' => $pub ) );
	register_rest_route( SARP_API, '/salir', array( 'methods' => 'POST', 'callback' => 'sarp_api_salir', 'permission_callback' => $auth ) );
	register_rest_route( SARP_API, '/config', array( 'methods' => 'GET', 'callback' => 'sarp_api_config', 'permission_callback' => $auth ) );
	register_rest_route( SARP_API, '/resumen', array( 'methods' => 'GET', 'callback' => 'sarp_api_resumen', 'permission_callback' => $auth ) );
	register_rest_route( SARP_API, '/codigo-nuevo', array( 'methods' => 'GET', 'callback' => 'sarp_api_codigo', 'permission_callback' => $auth ) );
	register_rest_route( SARP_API, '/certificados', array(
		array( 'methods' => 'GET', 'callback' => 'sarp_api_certificados', 'permission_callback' => $auth ),
		array( 'methods' => 'POST', 'callback' => 'sarp_api_cert_guardar', 'permission_callback' => $auth ),
	) );
	register_rest_route( SARP_API, '/certificados/carga', array( 'methods' => 'POST', 'callback' => 'sarp_api_cert_carga', 'permission_callback' => $auth ) );
	register_rest_route( SARP_API, '/certificados/(?P<id>\d+)', array(
		array( 'methods' => 'GET', 'callback' => 'sarp_api_certificado', 'permission_callback' => $auth, 'args' => $id ),
		array( 'methods' => 'POST', 'callback' => 'sarp_api_cert_guardar', 'permission_callback' => $auth, 'args' => $id ),
	) );
	register_rest_route( SARP_API, '/estudiantes', array(
		array( 'methods' => 'GET', 'callback' => 'sarp_api_estudiantes', 'permission_callback' => $auth ),
		array( 'methods' => 'POST', 'callback' => 'sarp_api_estudiante_crear', 'permission_callback' => $auth ),
	) );
	register_rest_route( SARP_API, '/estudiantes/(?P<id>\d+)/estado', array( 'methods' => 'POST', 'callback' => 'sarp_api_estudiante_estado', 'permission_callback' => $auth, 'args' => $id ) );
	register_rest_route( SARP_API, '/cuenta/correo', array( 'methods' => 'POST', 'callback' => 'sarp_api_cuenta_correo', 'permission_callback' => $auth ) );
	register_rest_route( SARP_API, '/empresas', array( 'methods' => 'POST', 'callback' => 'sarp_api_empresa_crear', 'permission_callback' => $auth ) );
	// Resoluciones MinTrabajo: listar, crear, editar y borrar (administrador general o del campus).
	register_rest_route( SARP_API, '/resoluciones', array(
		array( 'methods' => 'GET', 'callback' => 'sarp_api_resoluciones', 'permission_callback' => $auth ),
		array( 'methods' => 'POST', 'callback' => 'sarp_api_resolucion_guardar', 'permission_callback' => $auth ),
	) );
	register_rest_route( SARP_API, '/resoluciones/(?P<rid>[a-z0-9_]{1,36})', array( 'methods' => 'POST', 'callback' => 'sarp_api_resolucion_guardar', 'permission_callback' => $auth ) );
	register_rest_route( SARP_API, '/resoluciones/(?P<rid>[a-z0-9_]{1,36})/borrar', array( 'methods' => 'POST', 'callback' => 'sarp_api_resolucion_borrar', 'permission_callback' => $auth ) );
} );

function sarp_api_resoluciones() {
	return sarp_datos_resoluciones_js();
}
function sarp_api_resolucion_guardar( WP_REST_Request $req ) {
	if ( ! current_user_can( SARP_CAP_ADMIN ) ) {
		return sarp_api_error( 'Solo un administrador puede cambiar las resoluciones.', 403 );
	}
	$in = $req->get_json_params();
	$in = is_array( $in ) ? $in : $req->get_body_params();
	$d  = array( 'id' => (string) ( $req['rid'] ?? '' ) );
	foreach ( array( 'nombre', 'radicado', 'sede', 'programa', 'tipo', 'deptos', 'cursos', 'areas', 'activa' ) as $k ) {
		if ( isset( $in[ $k ] ) ) {
			$d[ $k ] = $in[ $k ];
		}
	}
	if ( $d['id'] ) { // Lo que no se envía conserva su valor.
		$ant = sarp_resoluciones()[ $d['id'] ] ?? null;
		if ( ! $ant ) {
			return sarp_api_error( 'La resolución no existe.', 404 );
		}
		$d = array_merge( $ant, $d );
	}
	$r = sarp_resolucion_guardar( $d );
	if ( is_wp_error( $r ) ) {
		return sarp_api_error( $r->get_error_message(), 422 );
	}
	return array( 'ok' => true, 'msg' => 'Resolución guardada.', 'resolucion' => $r, 'radicados' => sarp_datos_resoluciones_js() );
}
function sarp_api_resolucion_borrar( WP_REST_Request $req ) {
	if ( ! current_user_can( SARP_CAP_ADMIN ) ) {
		return sarp_api_error( 'Solo un administrador puede borrar resoluciones.', 403 );
	}
	$ok = sarp_resolucion_borrar( (string) $req['rid'] );
	if ( is_wp_error( $ok ) ) {
		return sarp_api_error( $ok->get_error_message(), 404 );
	}
	return array( 'ok' => true, 'msg' => 'Resolución borrada.', 'radicados' => sarp_datos_resoluciones_js() );
}

// Cabecera propia del token permitida en peticiones desde un navegador (la app usa conexión nativa).
add_filter( 'rest_allowed_cors_headers', function ( $h ) {
	$h[] = 'X-SAR-Token';
	return $h;
} );

// Las respuestas de la API nunca se guardan en caché.
add_filter( 'rest_post_dispatch', function ( $res, $server, $req ) {
	if ( 0 === strpos( $req->get_route(), '/' . SARP_API ) && $res instanceof WP_REST_Response ) {
		$res->header( 'Cache-Control', 'no-store, private' );
	}
	return $res;
}, 10, 3 );

/* ---------- Ayudantes ---------- */
function sarp_api_error( $msg, $status = 400, $code = 'sar_error' ) {
	return new WP_Error( $code, $msg, array( 'status' => $status ) );
}
function sarp_api_https_ok() {
	if ( is_ssl() ) {
		return true;
	}
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	$local = in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true ) || preg_match( '/\.(local|test)$/', (string) $host );
	return (bool) apply_filters( 'sarp_api_permitir_http', $local );
}
function sarp_api_token_de( WP_REST_Request $req ) {
	$t = (string) $req->get_header( 'x_sar_token' );
	if ( ! $t ) {
		$a = (string) $req->get_header( 'authorization' );
		if ( preg_match( '/^Bearer\s+(\S+)$/i', $a, $m ) ) {
			$t = $m[1];
		}
	}
	return preg_match( '/^[a-f0-9]{64}$/', $t ) ? $t : '';
}

/** Comprueba el token de la app y deja al usuario como usuario actual. */
function sarp_api_permiso( WP_REST_Request $req ) {
	global $wpdb;
	if ( ! sarp_ajustes()['api_activa'] ) {
		return sarp_api_error( 'La conexión de la app está desactivada en Campus SAR › Ajustes.', 403, 'sar_api_off' );
	}
	if ( ! sarp_api_https_ok() ) {
		return sarp_api_error( 'La plataforma debe usar https:// para conectar la app.', 403, 'sar_https' );
	}
	$tok = sarp_api_token_de( $req );
	if ( ! $tok ) {
		return sarp_api_error( 'Inicie sesión en la app.', 401, 'sar_sin_sesion' );
	}
	$t   = sarp_t( 'tokens' );
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE huella=%s", hash( 'sha256', $tok ) ) ); // phpcs:ignore
	if ( ! $row || strtotime( $row->expira . ' UTC' ) < time() ) {
		if ( $row ) {
			$wpdb->delete( $t, array( 'id' => $row->id ) );
		}
		return sarp_api_error( 'Su sesión venció. Ingrese de nuevo.', 401, 'sar_sesion_vencida' );
	}
	$u = get_userdata( (int) $row->user_id );
	if ( ! $u || ! user_can( $u, SARP_CAP_ADMIN ) ) {
		$wpdb->delete( $t, array( 'id' => $row->id ) );
		return sarp_api_error( 'Este usuario ya no tiene permiso de administrar el campus.', 403, 'sar_sin_permiso' );
	}
	wp_set_current_user( $u->ID );
	if ( strtotime( $row->usado . ' UTC' ) < time() - 300 ) {
		$wpdb->update( $t, array( 'usado' => gmdate( 'Y-m-d H:i:s' ), 'ip' => sarp_ip() ), array( 'id' => $row->id ) );
	}
	$req->set_param( '_sar_token_id', (int) $row->id );
	return true;
}

/* ---------- Públicas ---------- */
function sarp_api_estado() {
	return array(
		'ok'         => true,
		'plataforma' => 'SAR Plataforma',
		'version'    => SARP_VERSION,
		'sitio'      => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'institucion'=> sarp_ajustes()['inst'],
		'api_activa' => (bool) sarp_ajustes()['api_activa'],
		'https'      => sarp_api_https_ok(),
	);
}

function sarp_api_ingresar( WP_REST_Request $req ) {
	global $wpdb;
	if ( ! sarp_ajustes()['api_activa'] ) {
		return sarp_api_error( 'La conexión de la app está desactivada en Campus SAR › Ajustes.', 403, 'sar_api_off' );
	}
	if ( ! sarp_api_https_ok() ) {
		return sarp_api_error( 'Por seguridad, la plataforma debe tener certificado SSL (https://) para conectar la app.', 403, 'sar_https' );
	}
	if ( ! sarp_limite( 'api_ingreso_' . sarp_ip(), 20, 15 * MINUTE_IN_SECONDS ) ) {
		return sarp_api_error( 'Demasiados intentos desde esta conexión. Espere 15 minutos.', 429, 'sar_limite' );
	}
	$usuario = sanitize_user( (string) $req->get_param( 'usuario' ) );
	$clave   = (string) $req->get_param( 'clave' );
	if ( ! $usuario || ! $clave || strlen( $clave ) > 200 ) {
		return sarp_api_error( 'Escriba usuario y contraseña.', 400 );
	}
	$u = wp_authenticate( $usuario, $clave ); // aplica el límite de intentos y bloqueo del sitio
	if ( is_wp_error( $u ) ) {
		$msg = 'sarp_bloqueado' === $u->get_error_code() ? $u->get_error_message() : 'Usuario o contraseña incorrectos. ' . sarp_login_restantes( $usuario );
		return sarp_api_error( $msg, 401, 'sar_credenciales' );
	}
	if ( ! user_can( $u, SARP_CAP_ADMIN ) ) {
		return sarp_api_error( 'Esta app es solo para administradores. Los demás usuarios ingresan desde la página web.', 403, 'sar_no_admin' );
	}
	$k = sarp_clave_login( $usuario );
	delete_transient( 'sarp_rl_' . md5( $k['u'] ) ); // limpia el contador de intentos fallidos del usuario
	$t     = sarp_t( 'tokens' );
	$tok   = bin2hex( random_bytes( 32 ) );
	$dias  = (int) sarp_ajustes()['api_dias'];
	$expira = gmdate( 'Y-m-d H:i:s', time() + $dias * DAY_IN_SECONDS );
	// Limpieza: sesiones vencidas y como máximo 10 dispositivos por usuario.
	$wpdb->query( $wpdb->prepare( "DELETE FROM $t WHERE expira < %s", gmdate( 'Y-m-d H:i:s' ) ) ); // phpcs:ignore
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $t WHERE user_id=%d ORDER BY usado DESC LIMIT 100 OFFSET 9", $u->ID ) ); // phpcs:ignore
	foreach ( $ids as $old ) {
		$wpdb->delete( $t, array( 'id' => (int) $old ) );
	}
	$wpdb->insert( $t, array(
		'user_id'     => $u->ID,
		'huella'      => hash( 'sha256', $tok ),
		'dispositivo' => sarp_txt( $req->get_param( 'dispositivo' ), 100 ),
		'ip'          => sarp_ip(),
		'creado'      => gmdate( 'Y-m-d H:i:s' ),
		'usado'       => gmdate( 'Y-m-d H:i:s' ),
		'expira'      => $expira,
	) );
	return array(
		'token'   => $tok,
		'expira'  => $expira,
		'usuario' => array( 'id' => $u->ID, 'nombre' => $u->display_name, 'usuario' => $u->user_login, 'correo' => $u->user_email, 'correo_ok' => sarp_correo_recuperacion_ok( $u->user_email ) ),
	);
}

/* ---------- Con sesión ---------- */
function sarp_api_salir( WP_REST_Request $req ) {
	global $wpdb;
	$wpdb->delete( sarp_t( 'tokens' ), array( 'id' => (int) $req->get_param( '_sar_token_id' ) ) );
	return array( 'ok' => true );
}

function sarp_api_config() {
	$s      = sarp_ajustes();
	$cursos = array();
	foreach ( sarp_cursos() as $c ) {
		$m        = sarp_curso_meta( $c->ID );
		$cursos[] = array(
			'id'             => $c->ID,
			'titulo'         => $c->post_title,
			'nombre_cert'    => $m['nombre_cert'] ? $m['nombre_cert'] : mb_strtoupper( $c->post_title ),
			'codigo'         => $m['codigo'],
			'horas'          => (string) $m['horas'],
			'programa'       => $m['programa'],
			'vigencia'       => '' !== $m['vigencia'] ? (int) $m['vigencia'] : (int) $s['vigencia'],
			'tipo_formacion' => $m['tipo_formacion'],
			'area'           => sarp_area_curso( $c->ID ),
		);
	}
	$emp = array();
	foreach ( sarp_empresas() as $e ) {
		$emp[] = array( 'id' => (int) $e->id, 'nombre' => $e->nombre, 'nit' => $e->nit, 'arl' => $e->arl, 'sector' => $e->sector, 'departamento' => $e->departamento, 'municipio' => $e->municipio );
	}
	$u = wp_get_current_user();
	return array(
		'usuario'         => array( 'id' => $u->ID, 'nombre' => $u->display_name ),
		'cuenta'          => array(
			'usuario'   => $u->user_login,
			'correo'    => $u->user_email,
			'correo_ok' => sarp_correo_recuperacion_ok( $u->user_email ),
			'recuperar' => wp_lostpassword_url(),
		),
		'ajustes'         => array_intersect_key( $s, array_flip( array( 'inst', 'pref', 'programa', 'vigencia', 'mintrabajo', 'ciudad' ) ) ),
		'radicados'       => sarp_datos_resoluciones_js(),
		'tipos_documento' => sarp_tipos_documento(),
		'estados_cert'    => sarp_estados_cert(),
		'estados_usuario' => sarp_estados_usuario(),
		'verificar'       => sarp_url_verificar(),
		'campus'          => sarp_url_campus(),
		'cursos'          => $cursos,
		'empresas'        => $emp,
	);
}

/** Registra o cambia el correo de recuperación del administrador. Pide la contraseña actual. */
function sarp_api_cuenta_correo( WP_REST_Request $req ) {
	$u = wp_get_current_user();
	if ( ! sarp_limite( 'api_correo_' . $u->ID, 5, HOUR_IN_SECONDS ) ) {
		return sarp_api_error( 'Demasiados intentos. Espere una hora.', 429, 'sar_limite' );
	}
	$correo = sanitize_email( (string) $req->get_param( 'correo' ) );
	$clave  = (string) $req->get_param( 'clave' );
	if ( ! sarp_correo_recuperacion_ok( $correo ) ) {
		return sarp_api_error( 'Escriba un correo real que usted revise (no de ejemplo).', 400, 'sar_correo' );
	}
	if ( ! $clave || strlen( $clave ) > 200 || ! wp_check_password( $clave, $u->user_pass, $u->ID ) ) {
		return sarp_api_error( 'La contraseña actual no es correcta.', 403, 'sar_clave' );
	}
	$otro = email_exists( $correo );
	if ( $otro && (int) $otro !== (int) $u->ID ) {
		return sarp_api_error( 'Ese correo ya lo usa otra cuenta de la plataforma.', 409, 'sar_correo_usado' );
	}
	$r = wp_update_user( array( 'ID' => $u->ID, 'user_email' => $correo ) ); // WordPress avisa del cambio al correo anterior
	if ( is_wp_error( $r ) ) {
		return sarp_api_error( $r->get_error_message(), 400 );
	}
	return array( 'ok' => true, 'correo' => $correo, 'correo_ok' => true );
}

function sarp_api_resumen() {
	global $wpdb;
	$t   = sarp_t( 'diplomas' );
	$cnt = function ( $e ) use ( $wpdb, $t ) {
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE estado=%s", $e ) ); // phpcs:ignore
	};
	$est = function ( $e ) {
		return count( get_users( array( 'role' => 'sar_estudiante', 'meta_key' => 'sar_estado', 'meta_value' => $e, 'fields' => 'ID' ) ) ); // phpcs:ignore
	};
	$ultimos = $wpdb->get_results( "SELECT id, codigo, estado, nombre_completo, curso, creado FROM $t ORDER BY id DESC LIMIT 5" ); // phpcs:ignore
	return array(
		'cert_pendientes' => $cnt( 'pendiente' ),
		'cert_aprobados'  => $cnt( 'aprobado' ),
		'cert_anulados'   => $cnt( 'anulado' ),
		'est_pendientes'  => $est( 'pendiente' ),
		'est_aprobados'   => $est( 'aprobado' ),
		'cursos'          => count( sarp_cursos() ),
		'ultimos'         => $ultimos,
	);
}

function sarp_api_codigo() {
	return array( 'codigo' => sarp_nuevo_codigo() );
}

/** Certificado con todos los campos que se diligencian. */
function sarp_api_cert_fila( $r ) {
	$r = (array) $r;
	$o = array_intersect_key( $r, array_flip( array( 'id', 'codigo', 'estado', 'tipo_formacion', 'resolucion', 'mintrabajo', 'departamento', 'municipio', 'ciudad', 'tipo_documento', 'numero_documento', 'nombre_completo', 'programa', 'curso', 'codigo_curso', 'intensidad_horas', 'fecha_expedicion', 'fecha_vencimiento', 'empresa', 'nit_empresa', 'arl', 'sector', 'correo', 'origen', 'nota', 'user_id', 'creado', 'aprobado_en' ) ) );
	$o['id']                = (int) $o['id'];
	$o['fecha_vencimiento'] = $o['fecha_vencimiento'] ? $o['fecha_vencimiento'] : '';
	$o['departamento_nombre'] = sarp_depto_nombre( $o['departamento'] );
	$o['municipio_nombre']    = sarp_municipio_nombre( $o['municipio'] );
	$o['verificar']           = sarp_url_verificar( $o['codigo'] );
	$o['faltantes']           = array_values( sarp_cert_faltantes( $r ) );
	$o['editados']            = sarp_cert_editados( $r );
	return $o;
}

function sarp_api_certificados( WP_REST_Request $req ) {
	global $wpdb;
	$t      = sarp_t( 'diplomas' );
	$estado = sanitize_key( (string) $req->get_param( 'estado' ) );
	$q      = sarp_txt( $req->get_param( 'q' ), 80 );
	$pag    = max( 1, absint( $req->get_param( 'pagina' ) ) );
	$por    = 30;
	$where  = array( '1=1' );
	$args   = array();
	if ( isset( sarp_estados_cert()[ $estado ] ) ) {
		$where[] = 'estado=%s';
		$args[]  = $estado;
	}
	if ( $q ) {
		$like    = '%' . $wpdb->esc_like( $q ) . '%';
		$where[] = '(codigo LIKE %s OR numero_documento LIKE %s OR nombre_completo LIKE %s OR empresa LIKE %s OR curso LIKE %s)';
		array_push( $args, $like, $like, $like, $like, $like );
	}
	$w     = implode( ' AND ', $where );
	$total = (int) $wpdb->get_var( $args ? $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE $w", $args ) : "SELECT COUNT(*) FROM $t WHERE $w" ); // phpcs:ignore
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE $w ORDER BY (estado='pendiente') DESC, id DESC LIMIT %d, %d", array_merge( $args, array( ( $pag - 1 ) * $por, $por ) ) ) ); // phpcs:ignore
	return array(
		'total'   => $total,
		'pagina'  => $pag,
		'paginas' => (int) ceil( $total / $por ),
		'items'   => array_map( 'sarp_api_cert_fila', $rows ),
	);
}

function sarp_api_certificado( WP_REST_Request $req ) {
	global $wpdb;
	$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'diplomas' ) . ' WHERE id=%d', (int) $req['id'] ) ); // phpcs:ignore
	return $r ? sarp_api_cert_fila( $r ) : sarp_api_error( 'El certificado no existe.', 404 );
}

function sarp_api_cert_guardar( WP_REST_Request $req ) {
	global $wpdb;
	$in  = $req->get_json_params();
	$in  = is_array( $in ) ? $in : $req->get_body_params();
	$dec = sanitize_key( (string) ( $in['decision'] ?? 'guardar' ) );
	if ( ! in_array( $dec, array( 'guardar', 'aprobar', 'anular', 'resincronizar' ), true ) ) {
		return sarp_api_error( 'Acción no válida.' );
	}
	$id = isset( $req['id'] ) ? (int) $req['id'] : 0;
	if ( $id && ! in_array( $dec, array( 'anular', 'resincronizar' ), true ) ) {
		// Los campos que la app no envía conservan su valor.
		$ant = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'diplomas' ) . ' WHERE id=%d', $id ), ARRAY_A ); // phpcs:ignore
		if ( ! $ant ) {
			return sarp_api_error( 'El certificado no existe.', 404 );
		}
		$in = array_merge( $ant, array_intersect_key( $in, $ant + array( 'tipo_formacion' => 1, 'resolucion_elegida' => 1 ) ) );
	}
	$in['origen'] = 'app';
	$res = sarp_guardar_certificado( $id, $in, $dec );
	if ( is_wp_error( $res ) ) {
		return sarp_api_error( $res->get_error_message(), 422 );
	}
	$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'diplomas' ) . ' WHERE id=%d', $res['id'] ) ); // phpcs:ignore
	return array( 'ok' => true, 'msg' => $res['msg'], 'certificado' => sarp_api_cert_fila( $r ) );
}

/** Carga masiva desde Excel: la app lee el archivo en el teléfono y envía las filas por bloques. */
function sarp_api_cert_carga( WP_REST_Request $req ) {
	$in   = $req->get_json_params();
	$rows = is_array( $in ) ? ( $in['rows'] ?? null ) : null;
	if ( ! is_array( $rows ) || ! $rows || count( $rows ) > 500 ) {
		return sarp_api_error( 'Datos inválidos o bloque muy grande.' );
	}
	return sarp_carga_filas( $rows, ! empty( $in['aprobar'] ), ! empty( $in['actualizar'] ), sanitize_key( (string) ( $in['lote'] ?? '' ) ) );
}

function sarp_api_estudiante_fila( $u ) {
	$emp  = sarp_empresa( (int) get_user_meta( $u->ID, 'sar_empresa_id', true ) );
	$sol  = (int) get_user_meta( $u->ID, 'sar_curso_solicitado', true );
	$mats = array();
	foreach ( sarp_matriculas_usuario( $u->ID ) as $m ) {
		$mats[] = array( 'curso_id' => (int) $m->curso_id, 'curso' => get_the_title( $m->curso_id ), 'progreso' => (int) $m->progreso, 'nota' => null === $m->nota_final ? null : (int) $m->nota_final );
	}
	$dep = (string) get_user_meta( $u->ID, 'sar_departamento', true );
	$mun = (string) get_user_meta( $u->ID, 'sar_municipio', true );
	return array(
		'id'               => $u->ID,
		'nombre'           => $u->display_name,
		'tipo_doc'         => get_user_meta( $u->ID, 'sar_tipo_doc', true ) ? get_user_meta( $u->ID, 'sar_tipo_doc', true ) : 'CC',
		'documento'        => $u->user_login,
		'correo'           => false === strpos( $u->user_email, '.invalid' ) ? $u->user_email : '',
		'telefono'         => get_user_meta( $u->ID, 'sar_telefono', true ),
		'estado'           => sarp_estado_usuario( $u->ID ),
		'empresa_id'       => $emp ? (int) $emp->id : 0,
		'empresa'          => $emp ? $emp->nombre : get_user_meta( $u->ID, 'sar_empresa_texto', true ),
		'nit'              => $emp ? $emp->nit : get_user_meta( $u->ID, 'sar_nit_texto', true ),
		'departamento'     => $dep,
		'municipio'        => $mun,
		'lugar'            => trim( sarp_municipio_nombre( $mun ) . ', ' . sarp_depto_nombre( $dep ), ', ' ),
		'curso_solicitado' => $sol,
		'curso_solicitado_nombre' => $sol ? get_the_title( $sol ) : '',
		'matriculas'       => $mats,
		'registro'         => get_user_meta( $u->ID, 'sar_registro', true ),
	);
}

function sarp_api_estudiantes( WP_REST_Request $req ) {
	$estado = sanitize_key( (string) $req->get_param( 'estado' ) );
	$q      = sarp_txt( $req->get_param( 'q' ), 80 );
	$pag    = max( 1, absint( $req->get_param( 'pagina' ) ) );
	$args   = array( 'role' => 'sar_estudiante', 'number' => 30, 'paged' => $pag, 'orderby' => 'registered', 'order' => 'DESC', 'count_total' => true );
	if ( isset( sarp_estados_usuario()[ $estado ] ) ) {
		$args['meta_query'] = array( array( 'key' => 'sar_estado', 'value' => $estado ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	if ( $q ) {
		$args['search']         = '*' . $q . '*';
		$args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
	}
	$uq = new WP_User_Query( $args );
	return array(
		'total'   => (int) $uq->get_total(),
		'pagina'  => $pag,
		'paginas' => (int) ceil( $uq->get_total() / 30 ),
		'items'   => array_map( 'sarp_api_estudiante_fila', $uq->get_results() ),
	);
}

function sarp_api_estudiante_estado( WP_REST_Request $req ) {
	$nuevo = sanitize_key( (string) $req->get_param( 'estado' ) );
	$res   = sarp_cambiar_estado_estudiante( (int) $req['id'], $nuevo, absint( $req->get_param( 'curso' ) ), absint( $req->get_param( 'empresa' ) ) );
	if ( is_wp_error( $res ) ) {
		return sarp_api_error( $res->get_error_message(), 422 );
	}
	return array( 'ok' => true, 'msg' => 'Estado actualizado: ' . sarp_estados_usuario()[ $nuevo ] . '.', 'estudiante' => sarp_api_estudiante_fila( get_userdata( (int) $req['id'] ) ) );
}

function sarp_api_estudiante_crear( WP_REST_Request $req ) {
	$in  = $req->get_json_params();
	$in  = is_array( $in ) ? $in : $req->get_body_params();
	$emp = absint( $in['empresa'] ?? 0 );
	$uid = sarp_crear_cuenta( sarp_txt( $in['nombre'] ?? '', 150 ), (string) ( $in['documento'] ?? '' ), sanitize_email( $in['correo'] ?? '' ), (string) ( $in['tipo_doc'] ?? 'CC' ), $emp, (string) ( $in['telefono'] ?? '' ) );
	if ( is_wp_error( $uid ) ) {
		return sarp_api_error( $uid->get_error_message(), 422 );
	}
	sarp_guardar_lugar_usuario( $uid, $in['departamento'] ?? '', $in['municipio'] ?? '' );
	if ( absint( $in['curso'] ?? 0 ) ) {
		sarp_matricular( $uid, absint( $in['curso'] ), $emp );
	}
	return array( 'ok' => true, 'msg' => 'Estudiante creado y aprobado.', 'estudiante' => sarp_api_estudiante_fila( get_userdata( $uid ) ) );
}

function sarp_api_empresa_crear( WP_REST_Request $req ) {
	$in = $req->get_json_params();
	$in = is_array( $in ) ? $in : $req->get_body_params();
	$id = sarp_guardar_empresa( absint( $in['id'] ?? 0 ), $in );
	if ( is_wp_error( $id ) ) {
		return sarp_api_error( $id->get_error_message(), 422 );
	}
	$e = sarp_empresa( $id );
	return array( 'ok' => true, 'msg' => 'Empresa guardada.', 'empresa' => array( 'id' => (int) $e->id, 'nombre' => $e->nombre, 'nit' => $e->nit, 'arl' => $e->arl, 'sector' => $e->sector, 'departamento' => $e->departamento, 'municipio' => $e->municipio ) );
}

/* ---------- Panel: sesiones abiertas en la app ---------- */
function sarp_html_sesiones_app() {
	global $wpdb;
	$rows = $wpdb->get_results( 'SELECT * FROM ' . sarp_t( 'tokens' ) . ' ORDER BY usado DESC LIMIT 50' ); // phpcs:ignore
	$out  = '<div class="sarp-card"><h2>Sesiones abiertas en la app Android</h2>';
	if ( ! $rows ) {
		return $out . '<p>No hay sesiones abiertas.</p></div>';
	}
	$out .= '<table class="widefat striped"><thead><tr><th>Usuario</th><th>Dispositivo</th><th>Último uso</th><th>Vence</th><th></th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$u    = get_userdata( (int) $r->user_id );
		$url  = wp_nonce_url( admin_url( 'admin-post.php?action=sarp_revocar&t=' . (int) $r->id ), 'sarp_revocar_' . (int) $r->id );
		$out .= '<tr><td>' . esc_html( $u ? $u->display_name : '#' . $r->user_id ) . '</td><td>' . esc_html( $r->dispositivo ) . '<br><small>' . esc_html( $r->ip ) . '</small></td><td>' . esc_html( get_date_from_gmt( $r->usado, 'd/m/Y H:i' ) ) . '</td><td>' . esc_html( get_date_from_gmt( $r->expira, 'd/m/Y' ) ) . '</td><td><a class="button button-small" href="' . esc_url( $url ) . '">Cerrar sesión</a></td></tr>';
	}
	return $out . '</tbody></table></div>';
}
add_action( 'admin_post_sarp_revocar', function () {
	global $wpdb;
	$id = absint( $_GET['t'] ?? 0 );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sin permiso.', 403 );
	}
	check_admin_referer( 'sarp_revocar_' . $id );
	$wpdb->delete( sarp_t( 'tokens' ), array( 'id' => $id ) );
	sarp_admin_volver( 'sar-ajustes', array( 'msg' => 'Sesión de la app cerrada.' ) );
} );
