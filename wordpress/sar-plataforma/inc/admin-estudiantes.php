<?php
/**
 * Panel: estudiantes. Aprobar o rechazar solicitudes, matricular (individual o por empresa),
 * crear cuentas, inscribir en lote a los trabajadores de una empresa y ver el avance.
 */

defined( 'ABSPATH' ) || exit;

function sarp_p_estudiantes() {
	// phpcs:disable WordPress.Security.NonceVerification -- filtros de navegación
	$accion = isset( $_GET['accion'] ) ? sanitize_key( $_GET['accion'] ) : '';
	if ( 'nuevo' === $accion ) {
		return sarp_p_estudiante_form();
	}
	if ( 'lote' === $accion ) {
		return sarp_p_lote();
	}
	if ( isset( $_GET['ver'] ) ) {
		return sarp_p_estudiante( absint( $_GET['ver'] ) );
	}
	$estado  = isset( $_GET['estado'] ) ? sanitize_key( $_GET['estado'] ) : '';
	$empresa = isset( $_GET['empresa'] ) ? absint( $_GET['empresa'] ) : 0;
	$buscar  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	// phpcs:enable
	$args = array( 'role' => 'sar_estudiante', 'number' => 300, 'orderby' => 'registered', 'order' => 'DESC' );
	$mq   = array();
	if ( $estado && isset( sarp_estados_usuario()[ $estado ] ) ) {
		$mq[] = array( 'key' => 'sar_estado', 'value' => $estado );
	}
	if ( $empresa ) {
		$mq[] = array( 'key' => 'sar_empresa_id', 'value' => (string) $empresa );
	}
	if ( $mq ) {
		$args['meta_query'] = $mq; // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	if ( $buscar ) {
		$args['search']         = '*' . $buscar . '*';
		$args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
	}
	$users = get_users( $args );
	sarp_p_titulo( 'Estudiantes', '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=sar-estudiantes&accion=nuevo' ) ) . '">Crear estudiante</a> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=sar-estudiantes&accion=lote' ) ) . '">Inscribir trabajadores de una empresa</a>' );
	echo '<ul class="subsubsub">';
	$base = admin_url( 'admin.php?page=sar-estudiantes' );
	echo '<li><a href="' . esc_url( $base ) . '" class="' . ( ! $estado ? 'current' : '' ) . '">Todos</a> | </li>';
	foreach ( sarp_estados_usuario() as $k => $v ) {
		$n = count( get_users( array( 'role' => 'sar_estudiante', 'meta_key' => 'sar_estado', 'meta_value' => $k, 'fields' => 'ID' ) ) ); // phpcs:ignore
		echo '<li><a href="' . esc_url( add_query_arg( 'estado', $k, $base ) ) . '" class="' . ( $estado === $k ? 'current' : '' ) . '">' . esc_html( $v ) . ' <span class="count">(' . (int) $n . ')</span></a>' . ( 'suspendido' !== $k ? ' | ' : '' ) . '</li>';
	}
	echo '</ul><form method="get" class="search-box"><input type="hidden" name="page" value="sar-estudiantes"><input type="search" name="s" value="' . esc_attr( $buscar ) . '" placeholder="Nombre, documento o correo"> <button class="button">Buscar</button></form>';
	$cursos   = sarp_cursos();
	$empresas = sarp_empresas();
	echo '<table class="widefat striped sarp-tabla"><thead><tr><th>Estudiante</th><th>Documento</th><th>Empresa</th><th>Solicitó</th><th>Cursos</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>';
	foreach ( $users as $u ) {
		$e      = sarp_estado_usuario( $u->ID );
		$emp    = sarp_empresa( (int) get_user_meta( $u->ID, 'sar_empresa_id', true ) );
		$sol    = (int) get_user_meta( $u->ID, 'sar_curso_solicitado', true );
		$mats   = sarp_matriculas_usuario( $u->ID );
		$etxt   = get_user_meta( $u->ID, 'sar_empresa_texto', true );
		echo '<tr><td><a href="' . esc_url( add_query_arg( 'ver', $u->ID, $base ) ) . '"><b>' . esc_html( $u->display_name ) . '</b></a><br><small>' . esc_html( $u->user_email ) . '</small></td>';
		echo '<td>' . esc_html( trim( get_user_meta( $u->ID, 'sar_tipo_doc', true ) . ' ' . $u->user_login ) ) . '</td>';
		echo '<td>' . ( $emp ? esc_html( $emp->nombre ) : ( $etxt ? '<i>' . esc_html( $etxt ) . '</i><br><small>(escrita por el estudiante)</small>' : '—' ) ) . '</td>';
		echo '<td>' . ( $sol ? esc_html( get_the_title( $sol ) ) : '—' ) . '</td><td>';
		foreach ( $mats as $m ) {
			echo '<span class="sarp-chip">' . esc_html( get_the_title( $m->curso_id ) ) . ' · ' . (int) $m->progreso . '%</span> ';
		}
		echo '</td><td><span class="sarp-estado sarp-estado--' . esc_attr( $e ) . '">' . esc_html( sarp_estados_usuario()[ $e ] ?? $e ) . '</span></td><td>';
		if ( 'pendiente' === $e ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="sarp-aprobar">';
			wp_nonce_field( 'sarp_estado_' . $u->ID );
			echo '<input type="hidden" name="action" value="sarp_estado"><input type="hidden" name="uid" value="' . (int) $u->ID . '">';
			echo '<select name="curso" aria-label="Curso"><option value="0">— Curso —</option>';
			foreach ( $cursos as $c ) {
				printf( '<option value="%d" %s>%s</option>', (int) $c->ID, selected( $sol, $c->ID, false ), esc_html( $c->post_title ) );
			}
			echo '</select> <select name="empresa" aria-label="Empresa"><option value="0">— Individual —</option>';
			foreach ( $empresas as $em ) {
				$sug = $etxt && ( false !== stripos( $em->nombre, $etxt ) || false !== stripos( $etxt, $em->nombre ) || ( $em->nit && get_user_meta( $u->ID, 'sar_nit_texto', true ) === $em->nit ) );
				printf( '<option value="%d" %s>%s</option>', (int) $em->id, selected( $sug, true, false ), esc_html( $em->nombre ) );
			}
			echo '</select><br><button class="button button-primary" name="estado" value="aprobado">Aprobar y matricular</button> <button class="button" name="estado" value="rechazado" onclick="return confirm(\'¿Rechazar esta solicitud?\')">Rechazar</button></form>';
		} else {
			echo '<a class="button button-small" href="' . esc_url( add_query_arg( 'ver', $u->ID, $base ) ) . '">Ver / editar</a>';
		}
		echo '</td></tr>';
	}
	if ( ! $users ) {
		echo '<tr><td colspan="7">No hay estudiantes con ese filtro.</td></tr>';
	}
	echo '</tbody></table></div>';
}

add_action( 'admin_post_sarp_estado', function () {
	$uid = absint( $_POST['uid'] ?? 0 );
	sarp_exigir( 'sarp_estado_' . $uid );
	$nuevo = sanitize_key( $_POST['estado'] ?? '' );
	$res   = sarp_cambiar_estado_estudiante( $uid, $nuevo, absint( $_POST['curso'] ?? 0 ), absint( $_POST['empresa'] ?? 0 ) );
	if ( is_wp_error( $res ) ) {
		sarp_admin_volver( 'sar-estudiantes', array( 'err' => $res->get_error_message() ) );
	}
	$volver = isset( $_POST['volver'] ) ? array( 'ver' => $uid ) : array();
	sarp_admin_volver( 'sar-estudiantes', $volver + array( 'msg' => 'Estado actualizado: ' . sarp_estados_usuario()[ $nuevo ] . '.' ) );
} );

/** Aprueba, rechaza o suspende a un estudiante y, si se indica, lo matricula (panel y app). */
function sarp_cambiar_estado_estudiante( $uid, $nuevo, $curso = 0, $emp = 0 ) {
	$u = get_userdata( $uid );
	if ( ! $u || ! sarp_es_estudiante( $u ) ) {
		return new WP_Error( 'no_valido', 'Estudiante no válido.' );
	}
	if ( ! isset( sarp_estados_usuario()[ $nuevo ] ) ) {
		return new WP_Error( 'estado', 'Estado no válido.' );
	}
	$antes = sarp_estado_usuario( $uid );
	update_user_meta( $uid, 'sar_estado', $nuevo );
	if ( $emp && sarp_empresa( $emp ) ) {
		update_user_meta( $uid, 'sar_empresa_id', $emp );
	}
	if ( 'aprobado' === $nuevo && $curso ) {
		sarp_matricular( $uid, $curso, $emp ? $emp : (int) get_user_meta( $uid, 'sar_empresa_id', true ) );
	}
	if ( 'aprobado' !== $nuevo && class_exists( 'WP_Session_Tokens' ) ) {
		WP_Session_Tokens::get_instance( $uid )->destroy_all(); // cierra sus sesiones abiertas
	}
	if ( 'aprobado' === $nuevo && 'aprobado' !== $antes ) {
		sarp_correo_aprobado( $uid );
	}
	return true;
}

/* ---------- Ficha del estudiante ---------- */
function sarp_p_estudiante( $uid ) {
	$u = get_userdata( $uid );
	if ( ! $u || ! sarp_es_estudiante( $u ) ) {
		sarp_p_titulo( 'Estudiante no encontrado' );
		echo '</div>';
		return;
	}
	$e = sarp_estado_usuario( $uid );
	sarp_p_titulo( $u->display_name, '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=sar-estudiantes' ) ) . '">← Estudiantes</a>' );
	echo '<div class="sarp-dos"><div class="sarp-card"><h2>Datos</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'sarp_guardar_est' );
	echo '<input type="hidden" name="action" value="sarp_guardar_est"><input type="hidden" name="uid" value="' . (int) $uid . '">';
	sarp_campos_estudiante( $u );
	submit_button( 'Guardar datos', 'primary', 'submit', false );
	echo '</form></div><div class="sarp-card"><h2>Estado de la cuenta</h2><p><span class="sarp-estado sarp-estado--' . esc_attr( $e ) . '">' . esc_html( sarp_estados_usuario()[ $e ] ?? $e ) . '</span></p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'sarp_estado_' . $uid );
	echo '<input type="hidden" name="action" value="sarp_estado"><input type="hidden" name="uid" value="' . (int) $uid . '"><input type="hidden" name="volver" value="1">';
	foreach ( sarp_estados_usuario() as $k => $v ) {
		if ( $k !== $e && 'pendiente' !== $k ) {
			printf( '<button class="button %s" name="estado" value="%s">%s</button> ', 'aprobado' === $k ? 'button-primary' : '', esc_attr( $k ), esc_html( 'aprobado' === $k ? 'Aprobar' : ( 'rechazado' === $k ? 'Rechazar' : 'Suspender' ) ) );
		}
	}
	echo '</form>';
	echo '<h2>Matricular en un curso</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'sarp_matricular_' . $uid );
	echo '<input type="hidden" name="action" value="sarp_matricular"><input type="hidden" name="uid" value="' . (int) $uid . '"><select name="curso" required><option value="">— Curso —</option>';
	foreach ( sarp_cursos() as $c ) {
		printf( '<option value="%d">%s</option>', (int) $c->ID, esc_html( $c->post_title ) );
	}
	echo '</select> <button class="button button-primary">Matricular</button></form>';
	echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sarp_reset_clave&uid=' . $uid ), 'sarp_reset_clave_' . $uid ) ) . '">Enviar enlace para nueva contraseña</a></p>';
	if ( current_user_can( SARP_CAP_ADMIN ) ) {
		echo '<hr><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'¿Eliminar a este estudiante? Se borran su cuenta, sus matrículas y su avance, y no se puede deshacer. Los certificados ya aprobados se conservan.\')">';
		wp_nonce_field( 'sarp_eliminar_est_' . $uid );
		echo '<input type="hidden" name="action" value="sarp_eliminar_est"><input type="hidden" name="uid" value="' . (int) $uid . '"><button class="button-link sarp-peligro">Eliminar estudiante</button></form>';
	}
	echo '</div></div>';

	echo '<div class="sarp-card"><h2>Cursos y avance</h2>';
	$mats = sarp_matriculas_usuario( $uid );
	global $wpdb;
	$todas = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'matriculas' ) . ' WHERE user_id=%d', $uid ) ); // phpcs:ignore
	if ( ! $todas ) {
		echo '<p>Sin matrículas.</p>';
	}
	foreach ( $todas as $m ) {
		$p = sarp_progreso_curso( $uid, $m->curso_id );
		echo '<details class="sarp-mat" open><summary><b>' . esc_html( get_the_title( $m->curso_id ) ) . '</b> · ' . (int) $m->progreso . '% · ' . esc_html( $m->estado ) . ( null !== $m->nota_final ? ' · nota ' . (int) $m->nota_final : '' ) . '</summary>';
		echo '<table class="widefat striped"><thead><tr><th>Lección</th><th>Tipo</th><th>Estado</th><th>Nota</th><th>Intentos</th><th></th></tr></thead><tbody>';
		foreach ( sarp_lecciones( $m->curso_id ) as $l ) {
			$pl = $p[ $l->ID ] ?? null;
			echo '<tr><td>' . esc_html( $l->post_title ) . '</td><td>' . esc_html( sarp_tipos_leccion()[ sarp_tipo( $l->ID ) ] ) . '</td><td>' . esc_html( $pl ? $pl->estado : '—' ) . '</td><td>' . esc_html( $pl && null !== $pl->nota ? $pl->nota . '%' : '' ) . '</td><td>' . esc_html( $pl ? $pl->intentos : '' ) . '</td><td>';
			if ( $pl ) {
				echo '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sarp_reiniciar&p=' . $pl->id ), 'sarp_reiniciar_' . $pl->id ) ) . '" onclick="return confirm(\'¿Borrar el avance de esta lección para que el estudiante la repita?\')">Reiniciar</a>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table><p>';
		foreach ( array( 'activa' => 'Activar', 'suspendida' => 'Suspender matrícula' ) as $k => $v ) {
			if ( $m->estado !== $k && ! ( 'activa' === $k && 'completada' === $m->estado ) ) {
				echo '<a class="button button-small" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sarp_mat_estado&m=' . $m->id . '&e=' . $k ), 'sarp_mat_' . $m->id ) ) . '">' . esc_html( $v ) . '</a> ';
			}
		}
		if ( $m->certificado_id ) {
			echo '<a class="button button-small button-primary" href="' . esc_url( admin_url( 'admin.php?page=sar-certificados&editar=' . $m->certificado_id ) ) . '">Ver certificado</a>';
		}
		echo '</p></details>';
	}
	echo '</div></div>';
}

function sarp_campos_estudiante( $u = null ) {
	$v = function ( $k ) use ( $u ) {
		if ( ! $u ) {
			return '';
		}
		switch ( $k ) {
			case 'nombre':
				return $u->display_name;
			case 'correo':
				return $u->user_email;
			case 'documento':
				return $u->user_login;
		}
		return get_user_meta( $u->ID, 'sar_' . $k, true );
	};
	echo '<p><label><b>Nombres y apellidos</b><br><input class="widefat" name="nombre" required maxlength="150" value="' . esc_attr( $v( 'nombre' ) ) . '"></label></p>';
	echo '<p><label><b>Tipo de documento</b><br><select name="tipo_doc">';
	foreach ( sarp_tipos_documento() as $k => $t ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $k ), selected( $v( 'tipo_doc' ), $k, false ), esc_html( $k . ' · ' . $t ) );
	}
	echo '</select></label></p>';
	echo '<p><label><b>Número de documento</b> (usuario para ingresar)<br><input class="widefat" name="documento" required maxlength="20" value="' . esc_attr( $v( 'documento' ) ) . '" ' . ( $u ? 'readonly' : '' ) . '></label></p>';
	echo '<p><label><b>Correo</b><br><input type="email" class="widefat" name="correo" required maxlength="150" value="' . esc_attr( $v( 'correo' ) ) . '"></label></p>';
	echo '<p><label><b>Celular</b><br><input class="widefat" name="telefono" maxlength="20" value="' . esc_attr( $v( 'telefono' ) ) . '"></label></p>';
	echo '<p class="sarp-ubicacion"><label><b>Departamento y municipio donde trabaja</b></label><br>' . sarp_html_ubicacion( 'departamento', 'municipio', (string) $v( 'departamento' ), (string) $v( 'municipio' ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<p><label><b>Empresa</b><br><select name="empresa"><option value="0">— Individual —</option>';
	foreach ( sarp_empresas() as $e ) {
		printf( '<option value="%d" %s>%s</option>', (int) $e->id, selected( (int) $v( 'empresa_id' ), (int) $e->id, false ), esc_html( $e->nombre ) );
	}
	echo '</select></label>' . ( $u && get_user_meta( $u->ID, 'sar_empresa_texto', true ) ? '<br><small>El estudiante escribió: ' . esc_html( get_user_meta( $u->ID, 'sar_empresa_texto', true ) . ' ' . get_user_meta( $u->ID, 'sar_nit_texto', true ) ) . '</small>' : '' ) . '</p>';
}

add_action( 'admin_post_sarp_guardar_est', function () {
	sarp_exigir( 'sarp_guardar_est' );
	$uid = absint( $_POST['uid'] ?? 0 );
	$u   = get_userdata( $uid );
	if ( ! $u || ! sarp_es_estudiante( $u ) ) {
		sarp_admin_volver( 'sar-estudiantes', array( 'err' => 'Estudiante no válido.' ) );
	}
	$in     = wp_unslash( $_POST );
	$correo = sanitize_email( $in['correo'] ?? '' );
	$otro   = email_exists( $correo );
	if ( ! is_email( $correo ) || ( $otro && (int) $otro !== $uid ) ) {
		sarp_admin_volver( 'sar-estudiantes', array( 'ver' => $uid, 'err' => 'Correo no válido o ya usado por otra cuenta.' ) );
	}
	$nombre = sarp_txt( $in['nombre'] ?? '', 150 );
	$partes = explode( ' ', $nombre, 2 );
	wp_update_user( array( 'ID' => $uid, 'display_name' => $nombre, 'first_name' => $partes[0], 'last_name' => $partes[1] ?? '', 'user_email' => $correo ) );
	update_user_meta( $uid, 'sar_tipo_doc', isset( sarp_tipos_documento()[ $in['tipo_doc'] ?? '' ] ) ? $in['tipo_doc'] : 'CC' );
	update_user_meta( $uid, 'sar_telefono', sarp_txt( $in['telefono'] ?? '', 20 ) );
	update_user_meta( $uid, 'sar_empresa_id', absint( $in['empresa'] ?? 0 ) );
	sarp_guardar_lugar_usuario( $uid, $in['departamento'] ?? '', $in['municipio'] ?? '' );
	sarp_cert_sincronizar_usuario( $uid, true ); // los certificados en curso o pendientes toman los datos nuevos
	sarp_admin_volver( 'sar-estudiantes', array( 'ver' => $uid, 'msg' => 'Datos guardados.' ) );
} );

add_action( 'admin_post_sarp_matricular', function () {
	$uid = absint( $_POST['uid'] ?? 0 );
	sarp_exigir( 'sarp_matricular_' . $uid );
	sarp_matricular( $uid, absint( $_POST['curso'] ?? 0 ), (int) get_user_meta( $uid, 'sar_empresa_id', true ) );
	sarp_admin_volver( 'sar-estudiantes', array( 'ver' => $uid, 'msg' => 'Matrícula registrada.' ) );
} );

add_action( 'admin_post_sarp_mat_estado', function () {
	global $wpdb;
	$id = absint( $_GET['m'] ?? 0 );
	sarp_exigir( 'sarp_mat_' . $id );
	$e = 'suspendida' === ( $_GET['e'] ?? '' ) ? 'suspendida' : 'activa';
	$m = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'matriculas' ) . ' WHERE id=%d', $id ) ); // phpcs:ignore
	if ( $m ) {
		$wpdb->update( sarp_t( 'matriculas' ), array( 'estado' => $e ), array( 'id' => $id ) );
	}
	sarp_admin_volver( 'sar-estudiantes', array( 'ver' => $m ? $m->user_id : 0, 'msg' => 'Matrícula actualizada.' ) );
} );

add_action( 'admin_post_sarp_reiniciar', function () {
	global $wpdb;
	$id = absint( $_GET['p'] ?? 0 );
	sarp_exigir( 'sarp_reiniciar_' . $id );
	$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'progreso' ) . ' WHERE id=%d', $id ) ); // phpcs:ignore
	if ( $r ) {
		$wpdb->delete( sarp_t( 'progreso' ), array( 'id' => $id ) );
		sarp_recalcular( (int) $r->user_id, (int) $r->curso_id );
	}
	sarp_admin_volver( 'sar-estudiantes', array( 'ver' => $r ? $r->user_id : 0, 'msg' => 'Avance de la lección reiniciado.' ) );
} );

add_action( 'admin_post_sarp_reset_clave', function () {
	$uid = absint( $_GET['uid'] ?? 0 );
	sarp_exigir( 'sarp_reset_clave_' . $uid );
	$u  = get_userdata( $uid );
	$ok = $u && sarp_es_estudiante( $u ) ? retrieve_password( $u->user_login ) : false;
	sarp_admin_volver( 'sar-estudiantes', array( 'ver' => $uid ) + ( true === $ok ? array( 'msg' => 'Se envió el enlace al correo del estudiante.' ) : array( 'err' => 'No se pudo enviar el correo (revise el correo del sitio).' ) ) );
} );

/* ---------- Crear estudiante ---------- */
function sarp_p_estudiante_form() {
	sarp_p_titulo( 'Crear estudiante', '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=sar-estudiantes' ) ) . '">← Estudiantes</a>' );
	echo '<form class="sarp-card" style="max-width:640px" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'sarp_crear_est' );
	echo '<input type="hidden" name="action" value="sarp_crear_est">';
	sarp_campos_estudiante();
	echo '<p><label><b>Curso</b><br><select name="curso"><option value="0">— Sin curso por ahora —</option>';
	foreach ( sarp_cursos() as $c ) {
		printf( '<option value="%d">%s</option>', (int) $c->ID, esc_html( $c->post_title ) );
	}
	echo '</select></label></p><p class="description">La cuenta queda aprobada. Se envía al correo del estudiante un enlace para que cree su contraseña.</p>';
	submit_button( 'Crear y matricular' );
	echo '</form></div>';
}

/** Guarda el departamento y municipio (códigos DANE) de un estudiante. */
function sarp_guardar_lugar_usuario( $uid, $dep, $mun ) {
	$dep = sarp_depto_codigo( $dep );
	update_user_meta( $uid, 'sar_departamento', $dep );
	update_user_meta( $uid, 'sar_municipio', $dep ? sarp_municipio_codigo( $dep, $mun ) : '' );
}

/** Crea una cuenta aprobada. Devuelve el ID o WP_Error. */
function sarp_crear_cuenta( $nombre, $doc, $correo, $tipo = 'CC', $empresa = 0, $tel = '' ) {
	$doc = sarp_doc( $doc );
	if ( strlen( $doc ) < 5 || mb_strlen( $nombre ) < 3 ) {
		return new WP_Error( 'datos', 'Nombre o documento no válido' );
	}
	$existe = get_user_by( 'login', $doc );
	if ( $existe ) {
		// Ya existe: se reutiliza solo si es una cuenta de estudiante (nunca una de administrador).
		return sarp_es_estudiante( $existe ) ? $existe->ID : new WP_Error( 'existe', 'El documento ' . $doc . ' pertenece a una cuenta que no es de estudiante' );
	}
	if ( ! is_email( $correo ) ) {
		$correo = $doc . '@sin-correo.invalid'; // permite crear cuentas de trabajadores sin correo
	}
	if ( email_exists( $correo ) ) {
		return new WP_Error( 'correo', 'El correo ' . $correo . ' ya está en uso' );
	}
	$partes = explode( ' ', $nombre, 2 );
	$uid    = wp_insert_user( array(
		'user_login'   => $doc,
		'user_pass'    => wp_generate_password( 20, true, true ),
		'user_email'   => $correo,
		'display_name' => $nombre,
		'first_name'   => $partes[0],
		'last_name'    => $partes[1] ?? '',
		'role'         => 'sar_estudiante',
	) );
	if ( is_wp_error( $uid ) ) {
		return $uid;
	}
	update_user_meta( $uid, 'sar_estado', 'aprobado' );
	update_user_meta( $uid, 'sar_tipo_doc', isset( sarp_tipos_documento()[ $tipo ] ) ? $tipo : 'CC' );
	update_user_meta( $uid, 'sar_documento', $doc );
	update_user_meta( $uid, 'sar_telefono', sarp_txt( $tel, 20 ) );
	update_user_meta( $uid, 'sar_empresa_id', (int) $empresa );
	update_user_meta( $uid, 'sar_registro', current_time( 'mysql' ) );
	if ( false === strpos( $correo, '.invalid' ) ) {
		wp_new_user_notification( $uid, null, 'user' ); // enlace para crear su contraseña
	}
	return $uid;
}

add_action( 'admin_post_sarp_crear_est', function () {
	sarp_exigir( 'sarp_crear_est' );
	$in  = wp_unslash( $_POST );
	$emp = absint( $in['empresa'] ?? 0 );
	$uid = sarp_crear_cuenta( sarp_txt( $in['nombre'] ?? '', 150 ), $in['documento'] ?? '', sanitize_email( $in['correo'] ?? '' ), $in['tipo_doc'] ?? 'CC', $emp, $in['telefono'] ?? '' );
	if ( is_wp_error( $uid ) ) {
		sarp_admin_volver( 'sar-estudiantes', array( 'accion' => 'nuevo', 'err' => $uid->get_error_message() ) );
	}
	sarp_guardar_lugar_usuario( $uid, $in['departamento'] ?? '', $in['municipio'] ?? '' );
	if ( absint( $in['curso'] ?? 0 ) ) {
		sarp_matricular( $uid, absint( $in['curso'] ), $emp );
	}
	sarp_admin_volver( 'sar-estudiantes', array( 'ver' => $uid, 'msg' => 'Estudiante creado.' ) );
} );

/* ---------- Inscripción en lote (trabajadores de una empresa) ---------- */
function sarp_p_lote() {
	sarp_p_titulo( 'Inscribir trabajadores de una empresa', '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=sar-estudiantes' ) ) . '">← Estudiantes</a>' );
	$res = get_transient( 'sarp_lote_' . get_current_user_id() );
	if ( $res ) {
		delete_transient( 'sarp_lote_' . get_current_user_id() );
		echo '<div class="sarp-card"><h2>Resultado</h2><p>' . (int) $res['ok'] . ' trabajadores inscritos.</p>';
		if ( $res['err'] ) {
			echo '<p><b>No se inscribieron:</b></p><ul>';
			foreach ( $res['err'] as $e ) {
				echo '<li>' . esc_html( $e ) . '</li>';
			}
			echo '</ul>';
		}
		echo '</div>';
	}
	echo '<form class="sarp-card" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'sarp_lote' );
	echo '<input type="hidden" name="action" value="sarp_lote">';
	echo '<p><label><b>Empresa</b><br><select name="empresa" required><option value="">— Elija la empresa —</option>';
	foreach ( sarp_empresas() as $e ) {
		printf( '<option value="%d">%s</option>', (int) $e->id, esc_html( $e->nombre . ( $e->nit ? ' · NIT ' . $e->nit : '' ) ) );
	}
	echo '</select></label> <a href="' . esc_url( admin_url( 'admin.php?page=sar-empresas' ) ) . '">Crear empresa</a></p>';
	echo '<p><label><b>Curso</b><br><select name="curso" required><option value="">— Elija el curso —</option>';
	foreach ( sarp_cursos() as $c ) {
		printf( '<option value="%d">%s</option>', (int) $c->ID, esc_html( $c->post_title ) );
	}
	echo '</select></label></p>';
	echo '<p><label for="lote-t"><b>Trabajadores</b> (una persona por línea: <code>nombre completo; documento; correo</code>. El correo es opcional). Puede copiar y pegar desde Excel.</label><textarea id="lote-t" name="lista" class="widefat" rows="12" required placeholder="NOMBRE APELLIDO EJEMPLO; 1000000000; correo@ejemplo.com&#10;OTRO NOMBRE EJEMPLO; 1000000001"></textarea></p>';
	echo '<p class="description">Las cuentas quedan aprobadas y matriculadas. Quien tenga correo recibe un enlace para crear su contraseña; a quien no, el administrador le asigna una con «Enviar enlace…» o desde Usuarios.</p>';
	submit_button( 'Inscribir trabajadores' );
	echo '</form></div>';
}
add_action( 'admin_post_sarp_lote', function () {
	sarp_exigir( 'sarp_lote' );
	$emp   = absint( $_POST['empresa'] ?? 0 );
	$curso = absint( $_POST['curso'] ?? 0 );
	$lista = sanitize_textarea_field( wp_unslash( $_POST['lista'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$res   = array( 'ok' => 0, 'err' => array() );
	foreach ( array_slice( preg_split( '/\r\n|\r|\n/', $lista ), 0, 1000 ) as $n => $linea ) {
		if ( '' === trim( $linea ) ) {
			continue;
		}
		$c = array_map( 'trim', preg_split( '/[;\t]/', $linea ) );
		if ( count( $c ) < 2 ) {
			$res['err'][] = 'Línea ' . ( $n + 1 ) . ': faltan datos';
			continue;
		}
		$uid = sarp_crear_cuenta( sarp_txt( $c[0], 150 ), $c[1], sanitize_email( $c[2] ?? '' ), 'CC', $emp );
		if ( is_wp_error( $uid ) ) {
			$res['err'][] = 'Línea ' . ( $n + 1 ) . ': ' . $uid->get_error_message();
			continue;
		}
		if ( ! get_user_meta( $uid, 'sar_empresa_id', true ) ) {
			update_user_meta( $uid, 'sar_empresa_id', $emp );
		}
		if ( 'aprobado' !== sarp_estado_usuario( $uid ) ) {
			update_user_meta( $uid, 'sar_estado', 'aprobado' );
		}
		sarp_matricular( $uid, $curso, $emp );
		$res['ok']++;
	}
	set_transient( 'sarp_lote_' . get_current_user_id(), $res, 300 );
	sarp_admin_volver( 'sar-estudiantes', array( 'accion' => 'lote' ) );
} );
