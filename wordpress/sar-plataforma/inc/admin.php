<?php
/**
 * Panel «Campus SAR»: resumen, empresas, talleres por revisar y ajustes.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	global $wpdb;
	$pend = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . sarp_t( 'diplomas' ) . " WHERE estado='pendiente'" ); // phpcs:ignore
	$pend += count( get_users( array( 'role' => 'sar_estudiante', 'meta_key' => 'sar_estado', 'meta_value' => 'pendiente', 'fields' => 'ID' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$burbuja = $pend ? ' <span class="awaiting-mod">' . $pend . '</span>' : '';
	add_menu_page( 'Campus SAR', 'Campus SAR' . $burbuja, SARP_CAP, 'sar-campus', 'sarp_p_resumen', 'dashicons-awards', 25 );
	add_submenu_page( 'sar-campus', 'Resumen', 'Resumen', SARP_CAP, 'sar-campus', 'sarp_p_resumen' );
	add_submenu_page( 'sar-campus', 'Cargar cursos', 'Cargar cursos', SARP_CAP, 'sar-cargar-cursos', 'sarp_p_cargar_cursos' );
	// WordPress solo abre «post-new.php» a quien no edita entradas del blog si la pantalla está en el menú.
	add_submenu_page( 'sar-campus', 'Nuevo curso', 'Nuevo curso', 'edit_sar_cursos', 'post-new.php?post_type=sar_curso' );
	add_submenu_page( 'sar-campus', 'Nueva lección', 'Nueva lección', 'edit_sar_cursos', 'post-new.php?post_type=sar_leccion' );
	add_submenu_page( 'sar-campus', 'Nuevo episodio', 'Nuevo episodio', 'edit_sar_cursos', 'post-new.php?post_type=sar_podcast' );
	add_submenu_page( 'sar-campus', 'Estudiantes', 'Estudiantes', SARP_CAP, 'sar-estudiantes', 'sarp_p_estudiantes' );
	add_submenu_page( 'sar-campus', 'Empresas', 'Empresas', SARP_CAP, 'sar-empresas', 'sarp_p_empresas' );
	add_submenu_page( 'sar-campus', 'Talleres por revisar', 'Talleres por revisar', SARP_CAP, 'sar-talleres', 'sarp_p_talleres' );
	add_submenu_page( 'sar-campus', 'Certificados', 'Certificados', SARP_CAP, 'sar-certificados', 'sarp_p_certificados' );
	add_submenu_page( 'sar-campus', 'Carga masiva de certificados', 'Carga masiva (Excel)', SARP_CAP, 'sar-carga', 'sarp_p_carga' );
	add_submenu_page( 'sar-campus', 'Resoluciones MinTrabajo', 'Resoluciones', SARP_CAP_ADMIN, 'sar-resoluciones', 'sarp_p_resoluciones' );
	add_submenu_page( 'sar-campus', 'Ajustes del campus', 'Ajustes', SARP_CAP_ADMIN, 'sar-ajustes', 'sarp_p_ajustes' );
}, 9 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$pantalla = get_current_screen();
	$es_sar   = false !== strpos( $hook, 'sar-' ) || ( $pantalla && in_array( $pantalla->post_type, array( 'sar_curso', 'sar_leccion', 'sar_podcast' ), true ) );
	if ( ! $es_sar ) {
		return;
	}
	wp_enqueue_style( 'sarp-admin', SARP_URL . 'assets/admin.css', array(), SARP_VERSION );
	wp_enqueue_script( 'sarp-admin', SARP_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), SARP_VERSION, true );
	// Departamentos y municipios de Colombia + radicados MinTrabajo (selectores dependientes).
	wp_enqueue_script( 'sarp-colombia', SARP_URL . 'assets/colombia-datos.js', array(), SARP_VERSION, true );
	wp_enqueue_script( 'sarp-ubicacion', SARP_URL . 'assets/ubicacion.js', array( 'sarp-colombia' ), SARP_VERSION, true );
	wp_localize_script( 'sarp-ubicacion', 'SARP_RES', sarp_datos_resoluciones_js() );
	if ( false !== strpos( $hook, 'sar-certificados' ) || false !== strpos( $hook, 'sar-carga' ) ) {
		wp_enqueue_script( 'sarp-jspdf', SARP_URL . 'assets/vendor/jspdf.umd.min.js', array(), '2.5.1', true );
		wp_enqueue_script( 'sarp-qr', SARP_URL . 'assets/vendor/qrcode.min.js', array(), '2.0.4', true );
		wp_enqueue_script( 'sarp-certificado', SARP_URL . 'assets/certificado.js', array( 'sarp-jspdf', 'sarp-qr' ), SARP_VERSION, true );
		wp_localize_script( 'sarp-certificado', 'SARP_CERT', array(
			'fondo'     => SARP_URL . 'assets/fondo-certificado.jpg?v=' . SARP_VERSION,
			'verificar' => sarp_url_verificar(),
		) );
		if ( false !== strpos( $hook, 'sar-carga' ) ) {
			wp_enqueue_script( 'sarp-jszip', SARP_URL . 'assets/vendor/jszip.min.js', array(), '3.10.1', true );
			wp_enqueue_script( 'sarp-xlsx', SARP_URL . 'assets/vendor/xlsx.full.min.js', array(), '0.18.5', true );
			wp_enqueue_script( 'sarp-carga', SARP_URL . 'assets/carga.js', array( 'sarp-certificado', 'sarp-jszip', 'sarp-xlsx', 'sarp-ubicacion' ), SARP_VERSION, true );
			wp_localize_script( 'sarp-carga', 'SARP_CARGA', array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'sarp_carga' ),
				'ajustes'  => array_intersect_key( sarp_ajustes(), array_flip( array( 'pref', 'vigencia', 'mintrabajo', 'ciudad' ) ) ),
				'lote'     => 'L' . gmdate( 'YmdHis' ),
			) );
		}
	}
} );

/** Encabezado común de las páginas del panel. */
function sarp_p_titulo( $titulo, $extra = '' ) {
	echo '<div class="wrap sarp"><div class="sarp-top"><div><span class="sarp-marca">Campus SAR</span><h1>' . esc_html( $titulo ) . '</h1></div><div>' . $extra . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	if ( isset( $_GET['msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['msg'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
	}
	if ( isset( $_GET['err'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['err'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
	}
}
function sarp_admin_volver( $pagina, $args = array() ) {
	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=' . $pagina ) ) );
	exit;
}
function sarp_exigir( $accion ) {
	if ( ! current_user_can( SARP_CAP ) ) {
		wp_die( 'Sin permiso.', 403 );
	}
	check_admin_referer( $accion );
}

/* ---------- Resumen ---------- */
function sarp_p_resumen() {
	global $wpdb;
	$n = function ( $sql ) use ( $wpdb ) {
		return (int) $wpdb->get_var( $sql ); // phpcs:ignore
	};
	$pend_est  = count( get_users( array( 'role' => 'sar_estudiante', 'meta_key' => 'sar_estado', 'meta_value' => 'pendiente', 'fields' => 'ID' ) ) ); // phpcs:ignore
	$est       = count( get_users( array( 'role' => 'sar_estudiante', 'fields' => 'ID' ) ) );
	$cert_pend = $n( 'SELECT COUNT(*) FROM ' . sarp_t( 'diplomas' ) . " WHERE estado='pendiente'" );
	$cert      = $n( 'SELECT COUNT(*) FROM ' . sarp_t( 'diplomas' ) . " WHERE estado='aprobado'" );
	$talleres  = $n( 'SELECT COUNT(*) FROM ' . sarp_t( 'progreso' ) . " WHERE estado='enviado'" );
	$cursos    = count( sarp_cursos() );
	sarp_p_titulo( 'Resumen', ( current_user_can( SARP_CAP_ADMIN ) ? '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=sar-imagenes' ) ) . '">Cambiar imágenes</a> ' : '' ) . '<a class="button button-primary" href="' . esc_url( sarp_url_campus() ) . '" target="_blank">Abrir el campus</a>' );
	$tarjetas = array(
		array( $pend_est, 'Solicitudes de acceso por aprobar', 'admin.php?page=sar-estudiantes&estado=pendiente', $pend_est > 0 ),
		array( $cert_pend, 'Certificados por aprobar', 'admin.php?page=sar-certificados&estado=pendiente', $cert_pend > 0 ),
		array( $talleres, 'Talleres por revisar', 'admin.php?page=sar-talleres', $talleres > 0 ),
		array( $est, 'Estudiantes', 'admin.php?page=sar-estudiantes', false ),
		array( $cursos, 'Cursos publicados', 'edit.php?post_type=sar_curso', false ),
		array( $cert, 'Certificados aprobados', 'admin.php?page=sar-certificados&estado=aprobado', false ),
	);
	echo '<div class="sarp-kpis">';
	foreach ( $tarjetas as $t ) {
		printf( '<a class="sarp-kpi %s" href="%s"><b>%s</b><span>%s</span></a>', $t[3] ? 'is-alerta' : '', esc_url( admin_url( $t[2] ) ), esc_html( number_format_i18n( $t[0] ) ), esc_html( $t[1] ) );
	}
	echo '</div>';
	echo '<div class="sarp-card"><h2>Cómo funciona</h2><ol class="sarp-pasos">'
		. '<li><b>Cursos:</b> cree o edite cursos en <a href="' . esc_url( admin_url( 'edit.php?post_type=sar_curso' ) ) . '">Cursos</a> y agrégueles lecciones de tipo lectura, video, evaluación o taller.</li>'
		. '<li><b>Estudiantes:</b> las personas solicitan acceso en el campus (o usted las crea, también por empresa). Usted las aprueba y las matricula en su curso.</li>'
		. '<li><b>Avance:</b> el estudiante solo ve sus cursos. Las evaluaciones se califican en el servidor; los talleres los califica el instructor.</li>'
		. '<li><b>Certificado:</b> al terminar el curso se crea un certificado pendiente con los datos del estudiante. Usted revisa y corrige los campos de los recuadros amarillos y lo aprueba. Desde ese momento el estudiante lo descarga y el código QR lo verifica en línea.</li>'
		. '</ol></div>';
	sarp_card_catalogo();
	echo '</div>';
}

/* ---------- Catálogo del campus original (Moodle) ---------- */
function sarp_card_catalogo() {
	$cat = sarp_catalogo();
	if ( ! $cat ) {
		return;
	}
	$total = 0;
	$pub   = 0;
	foreach ( $cat as $titulos ) {
		foreach ( $titulos as $t ) {
			$total++;
			$id = sarp_curso_por_titulo( $t );
			if ( $id && 'publish' === get_post_status( $id ) ) {
				$pub++;
			}
		}
	}
	echo '<div class="sarp-card"><h2>Cursos del campus original (institutosar.edu.co/campus)</h2>';
	printf( '<p><b>%d de %d</b> cursos del campus original están publicados en esta plataforma, agrupados por área. Los que aún no tienen lecciones aparecen en el catálogo como «contenido en preparación»: ábralos para agregar lecturas, videos, evaluaciones y talleres.</p>', (int) $pub, (int) $total );
	if ( $pub < $total ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'sarp_catalogo' );
		echo '<input type="hidden" name="action" value="sarp_catalogo"><button class="button button-primary">Publicar los ' . (int) ( $total - $pub ) . ' cursos que faltan</button></form>';
	}
	echo '<details style="margin-top:12px"><summary>Ver los cursos por área</summary>';
	foreach ( $cat as $area => $titulos ) {
		echo '<h3 style="margin:14px 0 4px">' . esc_html( $area ) . ' (' . count( $titulos ) . ')</h3><ul style="margin:0 0 0 18px;list-style:disc">';
		foreach ( $titulos as $t ) {
			$id = sarp_curso_por_titulo( $t );
			$n  = $id ? count( sarp_lecciones( $id ) ) : 0;
			echo '<li>' . ( $id ? '<a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( $t ) . '</a> <small>(' . esc_html( 'publish' === get_post_status( $id ) ? 'publicado' : 'borrador' ) . ' · ' . ( $n ? (int) $n . ' lecciones' : 'sin lecciones' ) . ')</small>' : esc_html( $t ) ) . '</li>';
		}
		echo '</ul>';
	}
	echo '</details></div>';
}
add_action( 'admin_post_sarp_catalogo', function () {
	sarp_exigir( 'sarp_catalogo' );
	$n = sarp_publicar_catalogo();
	sarp_admin_volver( 'sar-campus', array( 'msg' => sprintf( 'Se publicaron %d cursos.', $n ) ) );
} );

/* ---------- Empresas ---------- */
function sarp_p_empresas() {
	global $wpdb;
	$editar = isset( $_GET['editar'] ) ? sarp_empresa( absint( $_GET['editar'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification
	sarp_p_titulo( 'Empresas' );
	echo '<div class="sarp-dos"><div class="sarp-card"><h2>' . ( $editar ? 'Editar empresa' : 'Nueva empresa' ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'sarp_empresa' );
	echo '<input type="hidden" name="action" value="sarp_empresa"><input type="hidden" name="id" value="' . ( $editar ? (int) $editar->id : 0 ) . '">';
	$campos = array( 'nombre' => 'Razón social *', 'nit' => 'NIT', 'arl' => 'ARL', 'sector' => 'Sector', 'contacto' => 'Persona de contacto', 'correo' => 'Correo', 'telefono' => 'Teléfono' );
	foreach ( $campos as $k => $lab ) {
		printf( '<p><label for="e-%1$s"><b>%2$s</b></label><br><input class="widefat" id="e-%1$s" name="%1$s" value="%3$s" %4$s></p>', esc_attr( $k ), esc_html( $lab ), esc_attr( $editar ? $editar->$k : '' ), 'nombre' === $k ? 'required' : '' );
	}
	echo '<p class="sarp-ubicacion"><label><b>Departamento y municipio</b></label><br>' . sarp_html_ubicacion( 'departamento', 'municipio', $editar ? (string) $editar->departamento : '', $editar ? (string) $editar->municipio : '' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<p class="description">Los datos de la empresa (nombre, NIT, ARL y sector) se copian al certificado de sus trabajadores. El departamento ayuda a elegir el radicado MinTrabajo de minería.</p>';
	submit_button( $editar ? 'Guardar cambios' : 'Crear empresa' );
	echo '</form></div><div class="sarp-card"><h2>Empresas registradas</h2><table class="widefat striped"><thead><tr><th>Empresa</th><th>NIT</th><th>ARL</th><th>Lugar</th><th>Trabajadores</th><th></th></tr></thead><tbody>';
	foreach ( sarp_empresas() as $e ) {
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key='sar_empresa_id' AND meta_value=%s", (string) $e->id ) );
		printf( '<tr><td><b>%s</b><br><small>%s</small></td><td>%s</td><td>%s</td><td>%s</td><td><a href="%s">%d</a></td><td><a class="button button-small" href="%s">Editar</a> <a class="button button-small sarp-peligro" href="%s" onclick="return confirm(\'¿Eliminar la empresa? Sus trabajadores y certificados se conservan.\')">Eliminar</a></td></tr>',
			esc_html( $e->nombre ), esc_html( $e->sector ), esc_html( $e->nit ), esc_html( $e->arl ), esc_html( trim( sarp_municipio_nombre( $e->municipio ) . ' ' . sarp_depto_nombre( $e->departamento ) ) ), esc_url( admin_url( 'admin.php?page=sar-estudiantes&empresa=' . $e->id ) ), $n, esc_url( admin_url( 'admin.php?page=sar-empresas&editar=' . $e->id ) ), esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sarp_empresa_borrar&id=' . $e->id ), 'sarp_empresa_borrar_' . $e->id ) ) );
	}
	echo '</tbody></table><p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=sar-estudiantes&accion=lote' ) ) . '">Inscribir trabajadores de una empresa</a></p></div></div></div>';
}
add_action( 'admin_post_sarp_empresa', function () {
	sarp_exigir( 'sarp_empresa' );
	$res = sarp_guardar_empresa( absint( $_POST['id'] ?? 0 ), wp_unslash( $_POST ) );
	if ( is_wp_error( $res ) ) {
		sarp_admin_volver( 'sar-empresas', array( 'err' => $res->get_error_message() ) );
	}
	sarp_admin_volver( 'sar-empresas', array( 'msg' => 'Empresa guardada.' ) );
} );

add_action( 'admin_post_sarp_empresa_borrar', function () {
	global $wpdb;
	$id = absint( $_GET['id'] ?? 0 );
	sarp_exigir( 'sarp_empresa_borrar_' . $id );
	$wpdb->delete( sarp_t( 'empresas' ), array( 'id' => $id ) );
	$wpdb->update( sarp_t( 'matriculas' ), array( 'empresa_id' => 0 ), array( 'empresa_id' => $id ) );
	delete_metadata( 'user', 0, 'sar_empresa_id', (string) $id, true );
	sarp_admin_volver( 'sar-empresas', array( 'msg' => 'Empresa eliminada. Sus trabajadores y certificados se conservan.' ) );
} );

/** Crea o actualiza una empresa (panel y app). Devuelve el ID o WP_Error. */
function sarp_guardar_empresa( $id, array $in ) {
	global $wpdb;
	$dep  = sarp_depto_codigo( $in['departamento'] ?? '' );
	$data = array(
		'nombre'       => sarp_txt( $in['nombre'] ?? '', 150 ),
		'nit'          => sarp_txt( $in['nit'] ?? '', 30 ),
		'arl'          => sarp_txt( $in['arl'] ?? '', 60 ),
		'sector'       => sarp_txt( $in['sector'] ?? '', 80 ),
		'contacto'     => sarp_txt( $in['contacto'] ?? '', 120 ),
		'correo'       => sanitize_email( $in['correo'] ?? '' ),
		'telefono'     => sarp_txt( $in['telefono'] ?? '', 40 ),
		'departamento' => $dep,
		'municipio'    => $dep ? sarp_municipio_codigo( $dep, $in['municipio'] ?? '' ) : '',
	);
	if ( ! $data['nombre'] ) {
		return new WP_Error( 'nombre', 'Escriba la razón social.' );
	}
	$id = absint( $id );
	if ( $id ) {
		if ( ! sarp_empresa( $id ) ) {
			return new WP_Error( 'no_existe', 'La empresa no existe.' );
		}
		$wpdb->update( sarp_t( 'empresas' ), $data, array( 'id' => $id ) );
		sarp_cert_sincronizar_empresa( $id ); // NIT, ARL y sector nuevos en los certificados aún no aprobados
		return $id;
	}
	$wpdb->insert( sarp_t( 'empresas' ), $data + array( 'creado' => current_time( 'mysql' ) ) );
	return (int) $wpdb->insert_id;
}

/* ---------- Talleres por revisar ---------- */
function sarp_p_talleres() {
	global $wpdb;
	$ver  = isset( $_GET['todos'] ) ? '' : " WHERE p.estado='enviado'"; // phpcs:ignore WordPress.Security.NonceVerification
	$rows = $wpdb->get_results( 'SELECT p.* FROM ' . sarp_t( 'progreso' ) . ' p INNER JOIN ' . $wpdb->postmeta . " pm ON pm.post_id=p.leccion_id AND pm.meta_key='_sar_tipo' AND pm.meta_value='taller'" . $ver . ' ORDER BY p.actualizado DESC LIMIT 200' ); // phpcs:ignore
	sarp_p_titulo( 'Talleres por revisar', '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=sar-talleres' . ( $ver ? '&todos=1' : '' ) ) ) . '">' . ( $ver ? 'Ver todos' : 'Ver solo pendientes' ) . '</a>' );
	if ( ! $rows ) {
		echo '<div class="sarp-card"><p>No hay talleres pendientes de revisión.</p></div></div>';
		return;
	}
	foreach ( $rows as $r ) {
		$u = get_userdata( $r->user_id );
		echo '<div class="sarp-card sarp-taller"><div class="sarp-taller__cab"><div><b>' . esc_html( $u ? $u->display_name : 'Usuario borrado' ) . '</b> · ' . esc_html( get_the_title( $r->curso_id ) ) . ' › ' . esc_html( get_the_title( $r->leccion_id ) ) . '<br><small>Entregado ' . esc_html( $r->actualizado ) . ' · Estado: ' . esc_html( $r->estado ) . '</small></div></div>';
		echo '<div class="sarp-taller__resp">' . ( $r->respuesta ? nl2br( esc_html( $r->respuesta ) ) : '<em>Sin texto</em>' ) . '</div>';
		if ( $r->archivo ) {
			echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sarp_archivo&p=' . $r->id ), 'sarp_archivo_' . $r->id ) ) . '">Descargar archivo adjunto</a></p>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="sarp-inline">';
		wp_nonce_field( 'sarp_calificar_' . $r->id );
		echo '<input type="hidden" name="action" value="sarp_calificar"><input type="hidden" name="id" value="' . (int) $r->id . '">';
		echo '<input type="text" name="comentario" class="regular-text" placeholder="Comentario para el estudiante (opcional)" value="' . esc_attr( (string) $r->comentario ) . '"> ';
		echo '<button class="button button-primary" name="decision" value="aprobado">Aprobar</button> <button class="button" name="decision" value="reprobado">Devolver para corregir</button></form></div>';
	}
	echo '</div>';
}
add_action( 'admin_post_sarp_calificar', function () {
	global $wpdb;
	$id = absint( $_POST['id'] ?? 0 );
	sarp_exigir( 'sarp_calificar_' . $id );
	$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'progreso' ) . ' WHERE id=%d', $id ) ); // phpcs:ignore
	if ( ! $r ) {
		sarp_admin_volver( 'sar-talleres', array( 'err' => 'No existe.' ) );
	}
	$dec = 'aprobado' === ( $_POST['decision'] ?? '' ) ? 'aprobado' : 'reprobado';
	$wpdb->update( sarp_t( 'progreso' ), array(
		'estado'      => $dec,
		'comentario'  => sanitize_textarea_field( wp_unslash( $_POST['comentario'] ?? '' ) ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		'actualizado' => current_time( 'mysql' ),
	), array( 'id' => $id ) );
	sarp_recalcular( (int) $r->user_id, (int) $r->curso_id );
	$u = get_userdata( $r->user_id );
	if ( $u && is_email( $u->user_email ) ) {
		wp_mail( $u->user_email, 'Su taller fue revisado', sprintf( "Su taller «%s» fue %s.\n\nVer: %s", get_the_title( $r->leccion_id ), 'aprobado' === $dec ? 'aprobado' : 'devuelto para corregir', sarp_url_campus( array( 'leccion' => $r->leccion_id ) ) ) );
	}
	sarp_admin_volver( 'sar-talleres', array( 'msg' => 'Taller calificado.' ) );
} );

/* ---------- Ajustes ---------- */
function sarp_p_ajustes() {
	if ( ! current_user_can( SARP_CAP_ADMIN ) ) {
		wp_die( 'Sin permiso.' );
	}
	$tecnico = current_user_can( 'manage_options' ); // conexión de la app, seguridad y límites: solo el administrador de desarrollo
	$s = sarp_ajustes();
	sarp_p_titulo( 'Ajustes del campus' );
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="sarp-card">';
	wp_nonce_field( 'sarp_ajustes' );
	echo '<input type="hidden" name="action" value="sarp_ajustes"><table class="form-table" role="presentation">';
	$f = function ( $k, $lab, $help = '', $type = 'text' ) use ( $s ) {
		printf( '<tr><th><label for="a-%1$s">%2$s</label></th><td><input type="%5$s" class="regular-text" id="a-%1$s" name="%1$s" value="%3$s"><p class="description">%4$s</p></td></tr>', esc_attr( $k ), esc_html( $lab ), esc_attr( $s[ $k ] ), esc_html( $help ), esc_attr( $type ) );
	};
	echo '<tr><th colspan="2"><h2>Certificado</h2></th></tr>';
	$f( 'mintrabajo', 'Código MINTRABAJO para otros cursos', 'Se usa solo en cursos que no tienen resolución asignada (ver Campus SAR › Resoluciones).' );
	$f( 'ciudad', 'Ciudad para otros cursos', 'Texto después de la fecha de vencimiento en cursos sin radicado especial (formato institucional: Yopal Casanare).' );
	$f( 'pref', 'Prefijo del código de verificación', 'Los códigos nuevos siguen la numeración: SAR10001, SAR10002…' );
	$f( 'vigencia', 'Vigencia por defecto (meses)', '0 = sin fecha de vencimiento.', 'number' );
	$f( 'programa', 'Programa por defecto', 'Lo que va después del texto fijo «PROGRAMA DE FORMACION :». Ejemplo: TRABAJO EN ALTURAS' );
	$f( 'inst', 'Nombre de la institución', 'Aparece en la consulta pública.' );
	echo '<tr><th colspan="2"><h2>Radicados MinTrabajo</h2><p class="description" style="font-weight:normal">Las resoluciones (radicados) se crean, corrigen y asignan a cursos o áreas en <a href="' . esc_url( admin_url( 'admin.php?page=sar-resoluciones' ) ) . '">Campus SAR › Resoluciones</a>.</p></th></tr>';
	echo '<tr><th colspan="2"><h2>Campus</h2></th></tr>';
	$f( 'nota_minima', 'Nota mínima por defecto (%)', 'Para evaluaciones nuevas.', 'number' );
	printf( '<tr><th>Registro de estudiantes</th><td><label><input type="checkbox" name="registro_abierto" value="1" %s> Permitir que las personas soliciten acceso desde el campus</label></td></tr>', checked( 1, (int) $s['registro_abierto'], false ) );
	$f( 'correo_aviso', 'Correo para avisos', 'Recibe las solicitudes de acceso, los talleres y los certificados por aprobar.', 'email' );
	$f( 'max_archivo_mb', 'Tamaño máximo de archivos de talleres (MB)', '', 'number' );
	if ( $tecnico ) {
		echo '<tr><th colspan="2"><h2>App Android del administrador</h2></th></tr>';
		printf( '<tr><th>Conexión de la app</th><td><label><input type="checkbox" name="api_activa" value="1" %s> Permitir que la app del administrador se conecte a esta plataforma</label><p class="description">Dirección que se escribe en la app: <code>%s</code></p></td></tr>', checked( 1, (int) $s['api_activa'], false ), esc_html( home_url( '/' ) ) );
		$f( 'api_dias', 'Días que dura la sesión en la app', 'Pasado ese tiempo la app pide de nuevo usuario y contraseña.', 'number' );
		echo '<tr><th colspan="2"><h2>Seguridad del acceso</h2></th></tr>';
		$f( 'login_max', 'Intentos fallidos por usuario', 'Al superarlos, la cuenta se bloquea temporalmente.', 'number' );
		$f( 'login_max_ip', 'Intentos fallidos por conexión (IP)', 'Suma los de todas las personas que usan el mismo internet (oficina o salón). Recomendado: 100.', 'number' );
		$f( 'login_bloqueo', 'Minutos de bloqueo', '', 'number' );
		echo '<tr><th colspan="2"><h2>Límite de peticiones (protección contra ataques)</h2><p class="description" style="font-weight:normal">Cuenta las visitas y acciones de cada conexión (IP) por minuto, para todos los usuarios: visitantes, estudiantes, administradores y las apps. Si una conexión pasa el límite, se bloquea unos minutos.</p></th></tr>';
		printf( '<tr><th>Límite de peticiones</th><td><label><input type="checkbox" name="limite_activo" value="1" %s> Activar el límite (recomendado)</label></td></tr>', checked( 1, (int) $s['limite_activo'], false ) );
		$f( 'limite_min', 'Peticiones por minuto (visitantes, estudiantes y apps)', 'Una persona normal no pasa de 30. Recomendado: 120.', 'number' );
		$f( 'limite_min_admin', 'Peticiones por minuto (administradores)', 'El panel de WordPress hace más peticiones. Recomendado: 600.', 'number' );
		$f( 'limite_bloqueo', 'Minutos de bloqueo al pasar el límite', '', 'number' );
	}
	echo '</table>';
	submit_button( 'Guardar ajustes' );
	echo '</form>';
	if ( ! $tecnico ) {
		echo '</div>';
		return;
	}
	echo sarp_html_sesiones_app(); // phpcs:ignore WordPress.Security.EscapeOutput
	$bl = get_option( 'sarp_bloqueos', array() );
	echo '<div class="sarp-card"><h2>Conexiones bloqueadas por exceso de peticiones</h2>';
	if ( $bl ) {
		echo '<table class="widefat striped"><thead><tr><th>Fecha y hora</th><th>Conexión (IP)</th><th>Peticiones en un minuto</th></tr></thead><tbody>';
		foreach ( $bl as $b ) {
			echo '<tr><td>' . esc_html( wp_date( 'd/m/Y H:i', (int) $b['t'] ) ) . '</td><td>' . esc_html( $b['ip'] ) . '</td><td>' . (int) $b['n'] . '</td></tr>';
		}
		echo '</tbody></table>';
	} else {
		echo '<p>No se ha bloqueado ninguna conexión.</p>';
	}
	echo '</div>';
	echo '<div class="sarp-card"><h2>Páginas</h2><p>Campus: <a href="' . esc_url( sarp_url_campus() ) . '" target="_blank">' . esc_html( sarp_url_campus() ) . '</a> (código corto <code>[sar_campus]</code>)<br>Verificación pública de certificados (destino del código QR): <a href="' . esc_url( sarp_url_verificar() ) . '" target="_blank">' . esc_html( sarp_url_verificar() ) . '</a> (código corto <code>[sar_verificar_certificado]</code>)</p></div></div>';
}
add_action( 'admin_post_sarp_ajustes', function () {
	if ( ! current_user_can( SARP_CAP_ADMIN ) ) {
		wp_die( 'Sin permiso.', 403 );
	}
	check_admin_referer( 'sarp_ajustes' );
	$in = wp_unslash( $_POST );
	$nuevos = array(
		'inst'             => sarp_txt( $in['inst'] ?? '', 150 ),
		'pref'             => strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) ( $in['pref'] ?? 'SAR' ) ) ) ?: 'SAR',
		'mintrabajo'       => sarp_txt( $in['mintrabajo'] ?? '', 60 ),
		'ciudad'           => sarp_txt( $in['ciudad'] ?? '', 80 ),
		'programa'         => sarp_txt( $in['programa'] ?? '', 150 ),
		'vigencia'         => min( 120, absint( $in['vigencia'] ?? 12 ) ),
		'nota_minima'      => max( 1, min( 100, absint( $in['nota_minima'] ?? 80 ) ) ),
		'registro_abierto' => empty( $in['registro_abierto'] ) ? 0 : 1,
		'correo_aviso'     => sanitize_email( $in['correo_aviso'] ?? '' ),
		'login_max'        => max( 3, min( 50, absint( $in['login_max'] ?? 5 ) ) ),
		'login_max_ip'     => max( 5, min( 500, absint( $in['login_max_ip'] ?? 100 ) ) ),
		'login_bloqueo'    => max( 1, min( 1440, absint( $in['login_bloqueo'] ?? 15 ) ) ),
		'max_archivo_mb'   => max( 1, min( 50, absint( $in['max_archivo_mb'] ?? 5 ) ) ),
		'api_activa'       => empty( $in['api_activa'] ) ? 0 : 1,
		'api_dias'         => max( 1, min( 365, absint( $in['api_dias'] ?? 30 ) ) ),
		'limite_activo'    => empty( $in['limite_activo'] ) ? 0 : 1,
		'limite_min'       => max( 30, min( 5000, absint( $in['limite_min'] ?? 120 ) ) ),
		'limite_min_admin' => max( 120, min( 10000, absint( $in['limite_min_admin'] ?? 600 ) ) ),
		'limite_bloqueo'   => max( 1, min( 1440, absint( $in['limite_bloqueo'] ?? 10 ) ) ),
	);
	if ( ! current_user_can( 'manage_options' ) ) {
		$nuevos = array_intersect_key( $nuevos, array_flip( array( 'inst', 'pref', 'mintrabajo', 'ciudad', 'programa', 'vigencia', 'nota_minima', 'registro_abierto', 'correo_aviso', 'max_archivo_mb' ) ) );
	}
	update_option( 'sarp_ajustes', array_merge( sarp_ajustes(), $nuevos ) );
	sarp_admin_volver( 'sar-ajustes', array( 'msg' => 'Ajustes guardados.' ) );
} );
