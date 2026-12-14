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
	add_submenu_page( 'sar-campus', 'Estudiantes', 'Estudiantes', SARP_CAP, 'sar-estudiantes', 'sarp_p_estudiantes' );
	add_submenu_page( 'sar-campus', 'Empresas', 'Empresas', SARP_CAP, 'sar-empresas', 'sarp_p_empresas' );
	add_submenu_page( 'sar-campus', 'Talleres por revisar', 'Talleres por revisar', SARP_CAP, 'sar-talleres', 'sarp_p_talleres' );
	add_submenu_page( 'sar-campus', 'Certificados', 'Certificados', SARP_CAP, 'sar-certificados', 'sarp_p_certificados' );
	add_submenu_page( 'sar-campus', 'Carga masiva de certificados', 'Carga masiva (Excel)', SARP_CAP, 'sar-carga', 'sarp_p_carga' );
	add_submenu_page( 'sar-campus', 'Ajustes del campus', 'Ajustes', 'manage_options', 'sar-ajustes', 'sarp_p_ajustes' );
}, 9 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$pantalla = get_current_screen();
	$es_sar   = false !== strpos( $hook, 'sar-' ) || ( $pantalla && in_array( $pantalla->post_type, array( 'sar_curso', 'sar_leccion' ), true ) );
	if ( ! $es_sar ) {
		return;
	}
	wp_enqueue_style( 'sarp-admin', SARP_URL . 'assets/admin.css', array(), SARP_VERSION );
	wp_enqueue_script( 'sarp-admin', SARP_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), SARP_VERSION, true );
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
			wp_enqueue_script( 'sarp-carga', SARP_URL . 'assets/carga.js', array( 'sarp-certificado', 'sarp-jszip', 'sarp-xlsx' ), SARP_VERSION, true );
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
	wp_safe_redirect( add_query_arg( array_merge( array( 'page' => $pagina ), $args ), admin_url( 'admin.php' ) ) );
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
	sarp_p_titulo( 'Resumen', '<a class="button button-primary" href="' . esc_url( sarp_url_campus() ) . '" target="_blank">Abrir el campus</a>' );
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

/* ---------- Catálogo del campus anterior (Moodle) ---------- */
function sarp_catalogo() {
	$f = SARP_DIR . 'datos/catalogo-campus-moodle.json';
	$c = file_exists( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return is_array( $c ) ? $c : array();
}
function sarp_curso_por_titulo( $titulo ) {
	$q = get_posts( array( 'post_type' => 'sar_curso', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'title' => $titulo, 'numberposts' => 1, 'fields' => 'ids' ) );
	return $q ? (int) $q[0] : 0;
}
function sarp_card_catalogo() {
	$cat = sarp_catalogo();
	if ( ! $cat ) {
		return;
	}
	$total = 0;
	$faltan = 0;
	foreach ( $cat as $titulos ) {
		foreach ( $titulos as $t ) {
			$total++;
			if ( ! sarp_curso_por_titulo( $t ) ) {
				$faltan++;
			}
		}
	}
	echo '<div class="sarp-card"><h2>Catálogo del campus anterior (Moodle)</h2>';
	printf( '<p>El campus anterior (institutosar.edu.co/campus) ofrecía %d cursos. %s</p>', (int) $total,
		$faltan ? sprintf( 'Faltan %d por crear aquí. El botón los crea como <b>borradores</b>, agrupados por área, para que usted les agregue lecciones, videos y evaluaciones y los publique cuando estén listos.', (int) $faltan ) : 'Todos ya existen en este campus.' );
	if ( $faltan ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'sarp_catalogo' );
		echo '<input type="hidden" name="action" value="sarp_catalogo"><button class="button button-primary">Crear los ' . (int) $faltan . ' cursos como borradores</button></form>';
	}
	echo '<details style="margin-top:12px"><summary>Ver el catálogo por área</summary>';
	foreach ( $cat as $area => $titulos ) {
		echo '<h3 style="margin:14px 0 4px">' . esc_html( $area ) . ' (' . count( $titulos ) . ')</h3><ul style="margin:0 0 0 18px;list-style:disc">';
		foreach ( $titulos as $t ) {
			$id = sarp_curso_por_titulo( $t );
			echo '<li>' . ( $id ? '<a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( $t ) . '</a> <small>(' . esc_html( get_post_status( $id ) === 'publish' ? 'publicado' : 'borrador' ) . ')</small>' : esc_html( $t ) ) . '</li>';
		}
		echo '</ul>';
	}
	echo '</details></div>';
}
add_action( 'admin_post_sarp_catalogo', function () {
	sarp_exigir( 'sarp_catalogo' );
	$n = 0;
	foreach ( sarp_catalogo() as $area => $titulos ) {
		foreach ( $titulos as $t ) {
			if ( sarp_curso_por_titulo( $t ) ) {
				continue;
			}
			$id = wp_insert_post( array( 'post_type' => 'sar_curso', 'post_status' => 'draft', 'post_title' => sanitize_text_field( $t ), 'post_content' => '' ), true );
			if ( ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_sar_area', sanitize_text_field( $area ) );
				update_post_meta( $id, '_sar_nombre_cert', sarp_txt( mb_strtoupper( $t ), 200 ) );
				update_post_meta( $id, '_sar_inscripcion', 'cerrada' );
				$n++;
			}
		}
	}
	sarp_admin_volver( 'sar-campus', array( 'msg' => sprintf( 'Se crearon %d cursos como borradores.', $n ) ) );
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
	echo '<p class="description">Los datos de la empresa (nombre, NIT, ARL y sector) se copian al certificado de sus trabajadores.</p>';
	submit_button( $editar ? 'Guardar cambios' : 'Crear empresa' );
	echo '</form></div><div class="sarp-card"><h2>Empresas registradas</h2><table class="widefat striped"><thead><tr><th>Empresa</th><th>NIT</th><th>ARL</th><th>Trabajadores</th><th></th></tr></thead><tbody>';
	foreach ( sarp_empresas() as $e ) {
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key='sar_empresa_id' AND meta_value=%s", (string) $e->id ) );
		printf( '<tr><td><b>%s</b><br><small>%s</small></td><td>%s</td><td>%s</td><td><a href="%s">%d</a></td><td><a href="%s">Editar</a></td></tr>',
			esc_html( $e->nombre ), esc_html( $e->sector ), esc_html( $e->nit ), esc_html( $e->arl ), esc_url( admin_url( 'admin.php?page=sar-estudiantes&empresa=' . $e->id ) ), $n, esc_url( admin_url( 'admin.php?page=sar-empresas&editar=' . $e->id ) ) );
	}
	echo '</tbody></table><p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=sar-estudiantes&accion=lote' ) ) . '">Inscribir trabajadores de una empresa</a></p></div></div></div>';
}
add_action( 'admin_post_sarp_empresa', function () {
	global $wpdb;
	sarp_exigir( 'sarp_empresa' );
	$in   = wp_unslash( $_POST );
	$data = array(
		'nombre'   => sarp_txt( $in['nombre'] ?? '', 150 ),
		'nit'      => sarp_txt( $in['nit'] ?? '', 30 ),
		'arl'      => sarp_txt( $in['arl'] ?? '', 60 ),
		'sector'   => sarp_txt( $in['sector'] ?? '', 80 ),
		'contacto' => sarp_txt( $in['contacto'] ?? '', 120 ),
		'correo'   => sanitize_email( $in['correo'] ?? '' ),
		'telefono' => sarp_txt( $in['telefono'] ?? '', 40 ),
	);
	if ( ! $data['nombre'] ) {
		sarp_admin_volver( 'sar-empresas', array( 'err' => 'Escriba la razón social.' ) );
	}
	$id = absint( $in['id'] ?? 0 );
	if ( $id ) {
		$wpdb->update( sarp_t( 'empresas' ), $data, array( 'id' => $id ) );
	} else {
		$wpdb->insert( sarp_t( 'empresas' ), $data + array( 'creado' => current_time( 'mysql' ) ) );
	}
	sarp_admin_volver( 'sar-empresas', array( 'msg' => 'Empresa guardada.' ) );
} );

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
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sin permiso.' );
	}
	$s = sarp_ajustes();
	sarp_p_titulo( 'Ajustes del campus' );
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="sarp-card">';
	wp_nonce_field( 'sarp_ajustes' );
	echo '<input type="hidden" name="action" value="sarp_ajustes"><table class="form-table" role="presentation">';
	$f = function ( $k, $lab, $help = '', $type = 'text' ) use ( $s ) {
		printf( '<tr><th><label for="a-%1$s">%2$s</label></th><td><input type="%5$s" class="regular-text" id="a-%1$s" name="%1$s" value="%3$s"><p class="description">%4$s</p></td></tr>', esc_attr( $k ), esc_html( $lab ), esc_attr( $s[ $k ] ), esc_html( $help ), esc_attr( $type ) );
	};
	echo '<tr><th colspan="2"><h2>Certificado</h2></th></tr>';
	$f( 'mintrabajo', 'Código MINTRABAJO por defecto', 'Se propone en cada certificado nuevo; el administrador lo puede cambiar en cada uno.' );
	$f( 'ciudad', 'Ciudad del certificado', 'Texto fijo después de la fecha de vencimiento (formato institucional: Yopal Casanare).' );
	$f( 'pref', 'Prefijo del código de verificación', 'Los códigos nuevos siguen la numeración: SAR10001, SAR10002…' );
	$f( 'vigencia', 'Vigencia por defecto (meses)', '0 = sin fecha de vencimiento.', 'number' );
	$f( 'programa', 'Programa por defecto', 'Lo que va después del texto fijo «PROGRAMA DE FORMACION :». Ejemplo: TRABAJO EN ALTURAS' );
	$f( 'inst', 'Nombre de la institución', 'Aparece en la consulta pública.' );
	echo '<tr><th colspan="2"><h2>Campus</h2></th></tr>';
	$f( 'nota_minima', 'Nota mínima por defecto (%)', 'Para evaluaciones nuevas.', 'number' );
	printf( '<tr><th>Registro de estudiantes</th><td><label><input type="checkbox" name="registro_abierto" value="1" %s> Permitir que las personas soliciten acceso desde el campus</label></td></tr>', checked( 1, (int) $s['registro_abierto'], false ) );
	$f( 'correo_aviso', 'Correo para avisos', 'Recibe las solicitudes de acceso, los talleres y los certificados por aprobar.', 'email' );
	$f( 'max_archivo_mb', 'Tamaño máximo de archivos de talleres (MB)', '', 'number' );
	echo '<tr><th colspan="2"><h2>Seguridad del acceso</h2></th></tr>';
	$f( 'login_max', 'Intentos fallidos por usuario', 'Al superarlos, la cuenta se bloquea temporalmente.', 'number' );
	$f( 'login_max_ip', 'Intentos fallidos por conexión (IP)', '', 'number' );
	$f( 'login_bloqueo', 'Minutos de bloqueo', '', 'number' );
	echo '</table>';
	submit_button( 'Guardar ajustes' );
	echo '</form>';
	echo '<div class="sarp-card"><h2>Páginas</h2><p>Campus: <a href="' . esc_url( sarp_url_campus() ) . '" target="_blank">' . esc_html( sarp_url_campus() ) . '</a> (código corto <code>[sar_campus]</code>)<br>Verificación pública de certificados (destino del código QR): <a href="' . esc_url( sarp_url_verificar() ) . '" target="_blank">' . esc_html( sarp_url_verificar() ) . '</a> (código corto <code>[sar_verificar_certificado]</code>)</p></div></div>';
}
add_action( 'admin_post_sarp_ajustes', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sin permiso.', 403 );
	}
	check_admin_referer( 'sarp_ajustes' );
	$in = wp_unslash( $_POST );
	update_option( 'sarp_ajustes', array(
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
		'login_max_ip'     => max( 5, min( 500, absint( $in['login_max_ip'] ?? 20 ) ) ),
		'login_bloqueo'    => max( 1, min( 1440, absint( $in['login_bloqueo'] ?? 15 ) ) ),
		'max_archivo_mb'   => max( 1, min( 50, absint( $in['max_archivo_mb'] ?? 5 ) ) ),
	) );
	sarp_admin_volver( 'sar-ajustes', array( 'msg' => 'Ajustes guardados.' ) );
} );
