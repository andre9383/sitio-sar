<?php
/**
 * Panel de administración en la dirección del campus: /campus-virtual/panel/…
 *
 * El administrador del campus y el general trabajan sin salir de la plataforma. Cada dirección del panel carga la
 * misma pantalla que ya existía (estudiantes, cursos, certificados…), con los mismos permisos y comprobaciones:
 * solo cambia la dirección. Si el sitio no tiene enlaces permanentes, se siguen usando las direcciones de antes.
 */

defined( 'ABSPATH' ) || exit;

/** Dirección pública del panel con barra final, o '' si el sitio no puede usarla. */
function sarp_panel_base() {
	static $base = null;
	if ( null === $base ) {
		$ruta = (string) get_option( 'sarp_panel_ruta' );
		$base = $ruta ? set_url_scheme( $ruta ) : '';
	}
	return $base;
}
// La página del campus puede cambiar de nombre: la dirección del panel la sigue.
add_action( 'init', function () {
	$id   = (int) get_option( 'sarp_pagina_campus' );
	$ruta = $id && get_option( 'permalink_structure' ) && 'publish' === get_post_status( $id ) ? trailingslashit( get_permalink( $id ) ) . 'panel/' : '';
	if ( get_option( 'sarp_panel_ruta' ) !== $ruta ) {
		update_option( 'sarp_panel_ruta', $ruta );
	}
}, 99 );

/** Direcciones cortas de los listados: /panel/cursos, /panel/lecciones y /panel/podcast. */
function sarp_panel_listas() {
	return array( 'cursos' => 'sar_curso', 'lecciones' => 'sar_leccion', 'podcast' => 'sar_podcast' );
}

/** De la dirección interna («admin.php?page=sar-estudiantes&ver=3») a la del panel («estudiantes?ver=3»), o '' si no es del campus. */
function sarp_panel_convertir( $interna ) {
	// get_edit_post_link() entrega «&amp;action=edit»: sin decodificarlo, «Editar» perdía la acción y WordPress abría «Entradas».
	$html    = false !== strpos( $interna, '&amp;' );
	$interna = str_replace( '&amp;', '&', $interna );
	$p       = explode( '?', ltrim( $interna, '/' ), 2 );
	$q = array();
	parse_str( explode( '#', $p[1] ?? '', 2 )[0], $q );
	$resto = '';
	if ( 'admin.php' === $p[0] && ! empty( $q['page'] ) && is_string( $q['page'] ) && 0 === strpos( $q['page'], 'sar-' ) ) {
		$ruta = 'sar-campus' === $q['page'] ? 'resumen' : substr( $q['page'], 4 );
		unset( $q['page'] );
	} elseif ( 'edit.php' === $p[0] && in_array( $q['post_type'] ?? '', sarp_panel_listas(), true ) ) {
		$ruta = array_search( $q['post_type'], sarp_panel_listas(), true );
		unset( $q['post_type'] );
	} elseif ( 'post-new.php' === $p[0] && in_array( $q['post_type'] ?? '', sarp_panel_listas(), true ) ) {
		$ruta = 'post-new.php';
	} elseif ( 'post.php' === $p[0] && in_array( get_post_type( absint( $q['post'] ?? 0 ) ), sarp_panel_listas(), true ) ) {
		$ruta = 'post.php';
	} else {
		return '';
	}
	$resto = http_build_query( $q, '', $html ? '&amp;' : '&' );
	return $ruta . ( $resto ? '?' . $resto : '' );
}

/** Resumen del panel para una persona (al ingresar todavía no es el usuario actual). */
function sarp_url_panel( $user = null ) {
	$puede = $user ? user_can( $user, SARP_CAP_ADMIN ) : current_user_can( SARP_CAP_ADMIN );
	return $puede && sarp_panel_base() ? sarp_panel_base() . 'resumen' : admin_url( 'admin.php?page=sar-campus' );
}

/** Destino pedido antes de ingresar (parámetro «ir»), comprobado. */
function sarp_panel_destino( $ir ) {
	$ir = is_string( $ir ) ? $ir : '';
	if ( 'app' === $ir ) {
		return sarp_url_campus( array( 'vista' => 'app' ) ); // La página de la app está en el campus, no en el panel.
	}
	return sarp_panel_base() && preg_match( '~^(?:[a-z][a-z-]*|post\.php|post-new\.php)(?:\?[A-Za-z0-9_\-=&%.+]*)?$~', $ir ) ? sarp_panel_base() . $ir : '';
}

// Todos los enlaces y redirecciones a pantallas del campus usan la dirección del panel.
add_filter( 'admin_url', function ( $url, $path ) {
	if ( ! $path || ! sarp_panel_base() || ! did_action( 'init' ) || ! current_user_can( SARP_CAP_ADMIN ) ) {
		return $url;
	}
	$ruta = sarp_panel_convertir( $path );
	return $ruta ? sarp_panel_base() . $ruta : $url;
}, 10, 2 );

/* ---------- Atender /campus-virtual/panel/… ---------- */
/** Prepara la pantalla interna. Corre al cargar el plugin: WordPress debe saber desde el comienzo que es una pantalla de administración. */
function sarp_panel_arranque() {
	if ( ! sarp_panel_base() || is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	$base = (string) wp_parse_url( sarp_panel_base(), PHP_URL_PATH );
	$aqui = rawurldecode( (string) wp_parse_url( 'http://x' . ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( rtrim( $base, '/' ) !== rtrim( $aqui, '/' ) && 0 !== strpos( $aqui, $base ) ) {
		return;
	}
	$ruta   = trim( substr( $aqui, strlen( $base ) ), '/' );
	$listas = sarp_panel_listas();
	$pag    = 'admin.php';
	$fijos  = array();
	if ( isset( $listas[ $ruta ] ) ) {
		$pag   = 'edit.php';
		$fijos = array( 'post_type' => $listas[ $ruta ] );
	} elseif ( in_array( $ruta, array( 'admin.php', 'edit.php', 'post.php', 'post-new.php' ), true ) ) {
		$pag = $ruta; // enlaces y formularios relativos de las propias pantallas
	} elseif ( preg_match( '/^[a-z][a-z-]*$/', $ruta ) ) {
		$fijos = array( 'page' => 'resumen' === $ruta ? 'sar-campus' : 'sar-' . $ruta );
	} elseif ( '' !== $ruta ) {
		return; // no existe: WordPress responde «Página no encontrada»
	}
	// Un enlace guardado sin la acción (o con «amp;action») también abre el editor.
	if ( 'post.php' === $pag && isset( $_GET['post'] ) && ! isset( $_GET['action'] ) && 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$fijos = array( 'action' => 'edit' );
	}
	foreach ( $fijos as $k => $v ) {
		$_GET[ $k ]     = $v;
		$_REQUEST[ $k ] = $v;
	}
	define( 'WP_ADMIN', true );
	define( 'SARP_EN_PANEL', $pag );
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	$GLOBALS['pagenow']     = $pag; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$_SERVER['PHP_SELF']    = '/wp-admin/' . $pag;
	// La sesión del campus abre el panel (la cookie de /wp-admin/ no llega a esta dirección).
	add_filter( 'auth_redirect_scheme', function () {
		return 'logged_in';
	} );
	add_action( 'init', function () use ( $ruta, $aqui, $base ) {
		nocache_headers();
		if ( ! current_user_can( SARP_CAP_ADMIN ) ) {
			$q = (string) wp_parse_url( 'http://x' . ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_QUERY ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_safe_redirect( is_user_logged_in() ? ( current_user_can( SARP_CAP ) ? admin_url( 'admin.php?page=sar-campus' ) : sarp_url_campus() ) : sarp_url_campus( array( 'ir' => rawurlencode( ( $ruta ? $ruta : 'resumen' ) . ( $q ? '?' . $q : '' ) ) ) ) );
			exit;
		}
		if ( '' === $ruta || ( substr( $aqui, -1 ) === '/' && strlen( $aqui ) > strlen( $base ) ) ) {
			wp_safe_redirect( sarp_panel_base() . ( $ruta ? $ruta : 'resumen' ) );
			exit;
		}
		// Una pantalla que no es del campus (o que este administrador no puede ver) lo lleva al resumen.
		if ( 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) && ! sarp_gestor_pantalla() ) {
			wp_safe_redirect( sarp_panel_base() . 'resumen' );
			exit;
		}
	}, 100 );
	add_filter( 'do_parse_request', '__return_false', 999 );
	add_filter( 'wp_should_output_buffer_template_for_enhancement', '__return_false', 999 );
	// La plantilla se incluye en el ámbito global, como necesitan las pantallas de administración.
	add_filter( 'template_include', function () {
		remove_filter( 'do_parse_request', '__return_false', 999 );
		status_header( 200 );
		return ABSPATH . 'wp-admin/' . SARP_EN_PANEL;
	}, PHP_INT_MAX );
}
sarp_panel_arranque();

// Quien abra la dirección antigua de una pantalla del campus pasa a la del panel.
add_action( 'admin_init', function () {
	if ( defined( 'SARP_EN_PANEL' ) || wp_doing_ajax() || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! sarp_panel_base() || ! current_user_can( SARP_CAP_ADMIN ) || ! sarp_gestor_pantalla() ) {
		return;
	}
	if ( ! in_array( $_GET['action'] ?? '', array( '', '-1', 'edit' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return; // una acción con su propia comprobación (papelera, restaurar…) se atiende donde llegó
	}
	$q    = (string) wp_parse_url( 'http://x' . ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_QUERY ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$ruta = sarp_panel_convertir( $GLOBALS['pagenow'] . '?' . $q );
	if ( $ruta ) {
		wp_safe_redirect( sarp_panel_base() . $ruta );
		exit;
	}
}, 2 );

// Viendo un curso o una lección, «Editar» de la barra de WordPress abre ese curso o lección, no la página «Campus Virtual».
add_action( 'admin_bar_menu', function ( $barra ) {
	$id = (int) get_option( 'sarp_pagina_campus' );
	if ( is_admin() || ! $id || ! is_page( $id ) || ! $barra->get_node( 'edit' ) ) {
		return;
	}
	foreach ( array( 'leccion' => 'Editar esta lección', 'curso' => 'Editar este curso' ) as $k => $texto ) {
		$ver  = absint( $_GET[ $k ] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		$ruta = $ver && 'sar_' . $k === get_post_type( $ver ) ? get_edit_post_link( $ver, 'raw' ) : '';
		if ( $ruta ) {
			$barra->add_node( array( 'id' => 'edit', 'title' => $texto, 'href' => $ruta ) );
			return;
		}
	}
}, 90 );

/* ---------- Ingreso ---------- */
// Sin sesión, una pantalla del campus pide el ingreso en el campus y no en la pantalla de WordPress.
add_filter( 'login_url', function ( $url, $destino ) {
	// «Acceder» después de recuperar o crear la contraseña: el ingreso es en el campus.
	if ( ! $destino && 'wp-login.php' === ( $GLOBALS['pagenow'] ?? '' ) && in_array( $_REQUEST['action'] ?? '', array( 'lostpassword', 'retrievepassword', 'rp', 'resetpass' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return sarp_url_campus();
	}
	$p = $destino ? strpos( $destino, '/wp-admin/' ) : false;
	if ( false === $p || ! sarp_panel_base() ) {
		return $url;
	}
	$ruta = sarp_panel_convertir( substr( $destino, $p + 10 ) );
	return $ruta ? sarp_url_campus( array( 'ir' => rawurlencode( $ruta ) ) ) : $url;
}, 10, 2 );
add_action( 'template_redirect', function () {
	$id = (int) get_option( 'sarp_pagina_campus' );
	if ( $id && isset( $_GET['ir'] ) && is_page( $id ) && current_user_can( SARP_CAP_ADMIN ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$d = sarp_panel_destino( wp_unslash( $_GET['ir'] ) ); // phpcs:ignore WordPress.Security
		wp_safe_redirect( $d ? $d : sarp_url_panel() );
		exit;
	}
}, 5 );

/* ---------- «¿Olvidó su contraseña?»: la pantalla de WordPress con la imagen del instituto ---------- */
add_action( 'login_enqueue_scripts', function () {
	wp_enqueue_style( 'sarp-fuentes', SARP_URL . 'assets/fuentes.css', array(), SARP_VERSION );
	wp_enqueue_style( 'sarp-ingreso', SARP_URL . 'assets/ingreso.css', array( 'login' ), SARP_VERSION );
	wp_add_inline_style( 'sarp-ingreso', '.login h1 a{background-image:url(' . esc_url( SARP_URL . 'assets/logo-sar.png' ) . ')!important}' );
} );
add_filter( 'login_headerurl', function () {
	return sarp_url_campus();
} );
add_filter( 'login_headertext', function () {
	return 'Campus virtual del Instituto SAR';
} );
add_filter( 'login_display_language_dropdown', '__return_false' );
