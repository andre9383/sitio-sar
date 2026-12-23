<?php
/**
 * Administrador del campus (rol «sar_gestor»): administrador adicional, no general.
 *
 * Gestiona certificados, carga masiva de Excel, cursos y lecciones, estudiantes, empresas y los códigos de
 * aprobación (radicados MinTrabajo). Ingresa por el campus virtual y trabaja con el panel del campus: no ve el
 * menú de WordPress y cualquier otra pantalla (ajustes, usuarios, plugins, temas…) lo devuelve al campus.
 * El administrador general ve ese mismo panel en las pantallas del campus, con un enlace a su escritorio de WordPress; crea, suspende y reactiva estas cuentas en Campus SAR › Administradores.
 */

defined( 'ABSPATH' ) || exit;

/** Es administrador del campus y no administrador general del sitio. */
function sarp_es_gestor( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	return $user && $user->exists() && in_array( 'sar_gestor', (array) $user->roles, true ) && ! user_can( $user, 'manage_options' );
}

/** Pantallas del campus en el orden del menú: dirección => nombre. Administradores y Asistente son solo del administrador de desarrollo. */
function sarp_gestor_menu() {
	$m = array(
		'admin.php?page=sar-campus'        => 'Resumen',
		'admin.php?page=sar-estudiantes'   => 'Estudiantes',
		'admin.php?page=sar-empresas'      => 'Empresas',
		'edit.php?post_type=sar_curso'     => 'Cursos',
		'edit.php?post_type=sar_leccion'   => 'Lecciones',
		'admin.php?page=sar-cargar-cursos' => 'Cargar cursos',
		'admin.php?page=sar-talleres'      => 'Talleres por revisar',
		'admin.php?page=sar-certificados'  => 'Certificados',
		'admin.php?page=sar-carga'         => 'Carga masiva (Excel)',
		'admin.php?page=sar-resoluciones'  => 'Códigos de aprobación',
	);
	if ( current_user_can( 'manage_options' ) ) {
		$m += array(
			'admin.php?page=sar-administradores' => 'Administradores',
			'admin.php?page=sar-asistente'       => 'Asistente (chat)',
		);
	}
	$m['admin.php?page=sar-ajustes'] = 'Ajustes';
	return $m;
}

/** La pantalla actual se muestra con el panel del campus (barra y menú propios) en lugar del menú de WordPress. */
function sarp_en_panel() {
	return sarp_es_gestor() || ( current_user_can( SARP_CAP_ADMIN ) && sarp_gestor_pantalla() );
}

/** Pendientes que se muestran como número rojo en el menú. */
function sarp_panel_pendientes() {
	global $wpdb;
	return array(
		'admin.php?page=sar-estudiantes'  => count( get_users( array( 'role' => 'sar_estudiante', 'meta_key' => 'sar_estado', 'meta_value' => 'pendiente', 'fields' => 'ID' ) ) ), // phpcs:ignore
		'admin.php?page=sar-talleres'     => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . sarp_t( 'progreso' ) . " WHERE estado='enviado'" ), // phpcs:ignore
		'admin.php?page=sar-certificados' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . sarp_t( 'diplomas' ) . " WHERE estado='pendiente'" ), // phpcs:ignore
	);
}

/** Dirección del menú a la que corresponde la pantalla actual, o '' si no es del campus. */
function sarp_gestor_pantalla() {
	// phpcs:disable WordPress.Security.NonceVerification -- solo decide si la pantalla está permitida
	$pag  = $GLOBALS['pagenow'] ?? '';
	$ruta = '';
	if ( 'admin.php' === $pag ) {
		$ruta = 'admin.php?page=' . sanitize_key( $_GET['page'] ?? '' );
	} elseif ( 'edit.php' === $pag || 'post-new.php' === $pag ) {
		$ruta = 'edit.php?post_type=' . sanitize_key( $_GET['post_type'] ?? 'post' );
	} elseif ( 'post.php' === $pag ) {
		$ruta = 'edit.php?post_type=' . get_post_type( absint( $_POST['post_ID'] ?? ( $_GET['post'] ?? 0 ) ) );
	}
	// phpcs:enable
	return isset( sarp_gestor_menu()[ $ruta ] ) ? $ruta : '';
}

/* ---------- Solo pantallas del campus ---------- */
add_action( 'admin_init', function () {
	if ( ! sarp_es_gestor() || wp_doing_ajax() || sarp_gestor_pantalla() ) {
		return;
	}
	$pag = $GLOBALS['pagenow'] ?? '';
	// Formularios del plugin y subida de imágenes; cada acción comprueba su propio permiso.
	if ( in_array( $pag, array( 'admin-post.php', 'async-upload.php' ), true ) ) {
		return;
	}
	// Su perfil solo se abre si le falta un correo real de recuperación (ver seguridad.php).
	if ( 'profile.php' === $pag && sarp_admin_sin_correo() ) {
		return;
	}
	wp_safe_redirect( 'profile.php' === $pag ? sarp_url_campus( array( 'vista' => 'perfil' ) ) : sarp_url_panel() );
	exit;
}, 1 );

// Pantallas de WordPress que no le corresponden (plugins, temas, usuarios…): vuelve a su panel en lugar de ver un error de WordPress.
add_action( 'admin_page_access_denied', function () {
	if ( sarp_es_gestor() ) {
		wp_safe_redirect( sarp_url_panel() );
		exit;
	}
} );
// Sin la pestaña «Código» del editor: escribe el texto como en un procesador de palabras.
add_filter( 'wp_editor_settings', function ( $s ) {
	return is_admin() && sarp_es_gestor() ? array_merge( $s, array( 'quicktags' => false ) ) : $s;
} );
add_filter( 'user_can_richedit', function ( $v ) {
	return is_admin() && sarp_es_gestor() ? true : $v;
} );

/* ---------- Ingreso: del campus directo a su panel ---------- */
add_filter( 'show_admin_bar', function ( $ver ) {
	return sarp_es_gestor() ? false : $ver;
} );
add_filter( 'login_redirect', function ( $a, $pedida, $user ) {
	return ( $user instanceof WP_User && sarp_es_gestor( $user ) ) ? sarp_url_panel( $user ) : $a;
}, 10, 3 );
add_action( 'template_redirect', function () {
	$id = (int) get_option( 'sarp_pagina_campus' );
	// La portada del campus lo lleva a su panel; con parámetros (ver un curso, su cuenta) se muestra la página.
	if ( $id && is_page( $id ) && ! array_intersect( array( 'vista', 'curso', 'leccion' ), array_keys( $_GET ) ) && sarp_es_gestor() ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( sarp_url_panel() );
		exit;
	}
} );

/* ---------- Suspensión ---------- */
add_filter( 'wp_authenticate_user', function ( $user ) {
	if ( $user instanceof WP_User && sarp_es_gestor( $user ) && 'aprobado' !== sarp_estado_usuario( $user->ID ) ) {
		return new WP_Error( 'sarp_inactiva', 'Su cuenta no está activa. Comuníquese con el Instituto SAR.' );
	}
	return $user;
}, 20 );

/* ---------- Aspecto: barra del campus en lugar del menú de WordPress ---------- */
add_filter( 'admin_body_class', function ( $c ) {
	return sarp_en_panel() ? $c . ' sarp-gestor' : $c;
} );
add_action( 'admin_enqueue_scripts', function () {
	if ( sarp_en_panel() ) {
		wp_enqueue_style( 'sarp-fuentes', 'https://fonts.googleapis.com/css2?family=Barlow:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		wp_enqueue_style( 'sarp-gestor', SARP_URL . 'assets/gestor.css', array(), SARP_VERSION );
	}
}, 20 );
add_action( 'in_admin_header', function () {
	if ( ! sarp_en_panel() ) {
		return;
	}
	// Avisos de WordPress y de otros plugins: no le corresponden (se conserva el de registrar el correo).
	if ( sarp_es_gestor() && ! sarp_admin_sin_correo() ) {
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
	}
	$actual = sarp_gestor_pantalla();
	$pend   = sarp_panel_pendientes();
	$ver    = sarp_url_campus( array( 'vista' => 'cursos' ) );
	echo '<nav class="sarp-nav" aria-label="Cuenta"><a class="sarp-nav__marca" href="' . esc_url( sarp_url_panel() ) . '"><img src="' . esc_url( SARP_URL . 'assets/logo-sar.png' ) . '" alt="Instituto SAR" height="40"><b><span>Panel</span> Campus SAR</b></a><div class="sarp-nav__cuenta">'
		. '<a href="' . esc_url( $ver ) . '">Campus</a><a href="' . esc_url( sarp_url_verificar() ) . '" target="_blank" rel="noopener">Verificador público</a>'
		. '<a href="' . esc_url( sarp_url_campus( array( 'vista' => 'perfil' ) ) ) . '">' . sarp_icono( 'usuario' ) . ' ' . esc_html( wp_get_current_user()->display_name ) . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput
		. '<a class="sarp-nav__salir" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sarp_salir' ), 'sarp_salir' ) ) . '">' . sarp_icono( 'salir' ) . ' Salir</a></div></nav>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<nav class="sarp-lado" aria-label="Panel"><p>Campus SAR</p>';
	foreach ( sarp_gestor_menu() as $url => $txt ) {
		$n = $pend[ $url ] ?? 0;
		echo '<a href="' . esc_url( admin_url( $url ) ) . '"' . ( $url === $actual ? ' aria-current="page"' : '' ) . '>' . esc_html( $txt ) . ( $n ? ' <span class="sarp-lado__n">' . (int) $n . '</span>' : '' ) . '</a>';
	}
	echo '<a class="sarp-lado__otro" href="' . esc_url( $ver ) . '">Ver el campus como estudiante →</a>';
	echo '<a class="sarp-lado__otro" href="' . esc_url( sarp_url_campus( array( 'vista' => 'app' ) ) ) . '">App para celular →</a>';
	if ( current_user_can( 'manage_options' ) ) {
		echo '<a class="sarp-lado__otro" href="' . esc_url( admin_url() ) . '">Escritorio de WordPress →</a>';
	}
	echo '</nav>';
} );
add_filter( 'admin_title', function ( $t, $titulo ) {
	return sarp_en_panel() ? wp_strip_all_tags( $titulo ) . ' · Campus SAR' : $t;
}, 10, 2 );

/* ---------- Eliminar estudiantes ---------- */
/**
 * Elimina la cuenta, las matrículas y el avance de un estudiante. Los certificados ya aprobados se conservan
 * (siguen siendo válidos y verificables); los que estaban en curso o pendientes quedan anulados.
 */
function sarp_eliminar_estudiante( $uid ) {
	global $wpdb;
	$u = get_userdata( $uid );
	// Solo cuentas que son únicamente de estudiante: nunca una de administrador, instructor o editor.
	if ( ! $u || array( 'sar_estudiante' ) !== array_values( (array) $u->roles ) || user_can( $u, SARP_CAP ) ) {
		return new WP_Error( 'no_valido', 'Estudiante no válido.' );
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	$archivos = $wpdb->get_col( $wpdb->prepare( 'SELECT archivo FROM ' . sarp_t( 'progreso' ) . " WHERE user_id=%d AND archivo<>''", $uid ) ); // phpcs:ignore
	if ( ! wp_delete_user( $uid ) ) {
		return new WP_Error( 'bd', 'No se pudo eliminar la cuenta.' );
	}
	foreach ( $archivos as $a ) {
		wp_delete_file( trailingslashit( sarp_carpeta_privada() ) . basename( $a ) );
	}
	$wpdb->delete( sarp_t( 'progreso' ), array( 'user_id' => $uid ) );
	$wpdb->delete( sarp_t( 'matriculas' ), array( 'user_id' => $uid ) );
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . sarp_t( 'diplomas' ) . " SET estado='anulado' WHERE user_id=%d AND estado IN ('en_curso','pendiente')", $uid ) ); // phpcs:ignore
	$wpdb->update( sarp_t( 'diplomas' ), array( 'user_id' => 0 ), array( 'user_id' => $uid ) );
	return true;
}

add_action( 'admin_post_sarp_eliminar_est', function () {
	$uid = absint( $_POST['uid'] ?? 0 );
	if ( ! current_user_can( SARP_CAP_ADMIN ) ) {
		wp_die( 'Sin permiso.', 403 );
	}
	check_admin_referer( 'sarp_eliminar_est_' . $uid );
	$r = sarp_eliminar_estudiante( $uid );
	sarp_admin_volver( 'sar-estudiantes', is_wp_error( $r ) ? array( 'err' => $r->get_error_message() ) : array( 'msg' => 'Estudiante eliminado. Sus certificados aprobados se conservan.' ) );
} );

/* ---------- Campus SAR › Administradores (solo el administrador general) ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'sar-campus', 'Administradores del campus', 'Administradores', 'manage_options', 'sar-administradores', 'sarp_p_gestores' );
}, 10 );

function sarp_exigir_general( $accion ) {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'create_users' ) ) {
		wp_die( 'Sin permiso.', 403 );
	}
	check_admin_referer( $accion );
}

function sarp_p_gestores() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sin permiso.', 403 );
	}
	sarp_p_titulo( 'Administradores del campus' );
	echo '<div class="sarp-card"><p style="margin:0">Un administrador del campus gestiona certificados, carga masiva de Excel, cursos, estudiantes, empresas y códigos de aprobación. Trabaja siempre dentro del campus: no entra a WordPress ni puede tocar el código, los plugins, los temas u otros usuarios.</p><p style="margin-bottom:0">Entra en <a href="' . esc_url( sarp_url_campus() ) . '" target="_blank" rel="noopener">' . esc_html( sarp_url_campus() ) . '</a> con su usuario y contraseña.</p></div>';
	echo '<div class="sarp-dos"><form class="sarp-card" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" autocomplete="off"><h2>Crear administrador del campus</h2>';
	wp_nonce_field( 'sarp_gestor_crear' );
	echo '<input type="hidden" name="action" value="sarp_gestor_crear">'
		. '<p><label for="g-n"><b>Nombre completo</b></label><input id="g-n" class="widefat" name="nombre" required maxlength="150"></p>'
		. '<p><label for="g-u"><b>Usuario</b></label><input id="g-u" class="widefat" name="usuario" required minlength="4" maxlength="60" pattern="[A-Za-z0-9._\-]+"><span class="description">Letras, números, punto o guion, sin espacios.</span></p>'
		. '<p><label for="g-c"><b>Correo</b></label><input id="g-c" class="widefat" type="email" name="correo" required maxlength="100"></p>'
		. '<p><label for="g-p"><b>Contraseña</b> (opcional)</label><input id="g-p" class="widefat" type="password" name="clave" minlength="8" maxlength="100" autocomplete="new-password"><span class="description">Mínimo 8 caracteres, con letras y números. Si la deja vacía, se le envía al correo un enlace para que la cree.</span></p>';
	submit_button( 'Crear administrador' );
	echo '</form><div class="sarp-card"><h2>Cuentas actuales</h2>';
	$lista = get_users( array( 'role' => 'sar_gestor', 'orderby' => 'display_name' ) );
	if ( ! $lista ) {
		echo '<p>Aún no hay administradores del campus.</p>';
	} else {
		echo '<table class="widefat striped"><thead><tr><th>Administrador</th><th>Estado</th><th></th></tr></thead><tbody>';
		foreach ( $lista as $u ) {
			$activo = 'aprobado' === sarp_estado_usuario( $u->ID );
			echo '<tr><td><b>' . esc_html( $u->display_name ) . '</b><br><small>' . esc_html( $u->user_login . ' · ' . $u->user_email ) . '</small></td>'
				. '<td><span class="sarp-estado sarp-estado--' . ( $activo ? 'aprobado">Activo' : 'suspendido">Suspendido' ) . '</span></td>'
				. '<td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="sarp-inline"><input type="hidden" name="action" value="sarp_gestor_cambiar"><input type="hidden" name="uid" value="' . (int) $u->ID . '">';
			wp_nonce_field( 'sarp_gestor_' . $u->ID, '_wpnonce', false );
			echo '<button class="button button-small" name="hacer" value="' . ( $activo ? 'suspender">Suspender' : 'reactivar">Reactivar' ) . '</button>'
				. ( $activo ? '<button class="button button-small" name="hacer" value="enlace">Enviar enlace de contraseña</button>' : '' )
				. '</form></td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div></div></div>';
}

add_action( 'admin_post_sarp_gestor_crear', function () {
	sarp_exigir_general( 'sarp_gestor_crear' );
	$in      = wp_unslash( $_POST );
	$nombre  = sarp_txt( $in['nombre'] ?? '', 150 );
	$usuario = (string) ( $in['usuario'] ?? '' );
	$correo  = sanitize_email( $in['correo'] ?? '' );
	$clave   = (string) ( $in['clave'] ?? '' );
	$err     = '';
	if ( mb_strlen( $nombre ) < 3 || ! preg_match( '/^[A-Za-z0-9._\-]{4,60}$/', $usuario ) ) {
		$err = 'Escriba el nombre y un usuario de al menos 4 caracteres, sin espacios ni tildes.';
	} elseif ( ! sarp_correo_recuperacion_ok( $correo ) ) {
		$err = 'Escriba un correo real: sirve para recuperar la contraseña.';
	} elseif ( username_exists( $usuario ) || email_exists( $correo ) ) {
		$err = 'Ya existe una cuenta con ese usuario o correo. Use otro.';
	} elseif ( '' !== $clave && ( ! sarp_clave_valida( $clave ) || preg_match( '/[\'"\\\\]/', $clave ) ) ) {
		$err = 'La contraseña debe tener al menos 8 caracteres, con letras y números, sin comillas ni barras invertidas.';
	}
	if ( $err ) {
		sarp_admin_volver( 'sar-administradores', array( 'err' => $err ) );
	}
	$partes = explode( ' ', $nombre, 2 );
	$uid    = wp_insert_user( array(
		'user_login'   => $usuario,
		'user_pass'    => '' !== $clave ? $clave : wp_generate_password( 24, true, true ),
		'user_email'   => $correo,
		'display_name' => $nombre,
		'first_name'   => $partes[0],
		'last_name'    => $partes[1] ?? '',
		'role'         => 'sar_gestor',
	) );
	if ( is_wp_error( $uid ) ) {
		sarp_admin_volver( 'sar-administradores', array( 'err' => $uid->get_error_message() ) );
	}
	if ( '' === $clave ) {
		wp_new_user_notification( $uid, null, 'user' );
	}
	sarp_admin_volver( 'sar-administradores', array( 'msg' => '' === $clave ? 'Cuenta creada. Se envió a su correo el enlace para crear la contraseña; si no le llega, revise la carpeta de spam.' : 'Cuenta creada. Ya puede ingresar en el campus virtual con el usuario y la contraseña que usted escribió.' ) );
} );

add_action( 'admin_post_sarp_gestor_cambiar', function () {
	global $wpdb;
	$uid = absint( $_POST['uid'] ?? 0 );
	sarp_exigir_general( 'sarp_gestor_' . $uid );
	$u = get_userdata( $uid );
	if ( ! $u || ! sarp_es_gestor( $u ) ) {
		sarp_admin_volver( 'sar-administradores', array( 'err' => 'Cuenta no válida.' ) );
	}
	$hacer = sanitize_key( $_POST['hacer'] ?? '' );
	if ( 'suspender' === $hacer ) {
		update_user_meta( $uid, 'sar_estado', 'suspendido' );
		WP_Session_Tokens::get_instance( $uid )->destroy_all(); // cierra sus sesiones abiertas en la web…
		$wpdb->delete( sarp_t( 'tokens' ), array( 'user_id' => $uid ) ); // …y en las apps
		$r = array( 'msg' => 'Cuenta suspendida: ya no puede ingresar.' );
	} elseif ( 'reactivar' === $hacer ) {
		update_user_meta( $uid, 'sar_estado', 'aprobado' );
		$r = array( 'msg' => 'Cuenta reactivada.' );
	} else {
		$r = true === retrieve_password( $u->user_login ) ? array( 'msg' => 'Se envió el enlace a su correo.' ) : array( 'err' => 'No se pudo enviar el correo (revise el correo del sitio).' );
	}
	sarp_admin_volver( 'sar-administradores', $r );
} );
