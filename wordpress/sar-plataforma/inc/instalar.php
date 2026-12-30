<?php
/**
 * Instalación: tablas, roles, páginas, carpeta protegida de archivos y cursos iniciales.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'plugins_loaded', function () {
	if ( get_option( 'sarp_db_version' ) !== SARP_VERSION ) {
		// 3.9.1: 5 intentos por persona. El tope por conexión de antes (20) bloqueaba a toda una oficina o salón.
		$s = get_option( 'sarp_ajustes' );
		if ( is_array( $s ) && version_compare( (string) get_option( 'sarp_db_version' ), '3.9.1', '<' ) ) {
			$s['login_max']    = 5;
			$s['login_max_ip'] = max( 100, (int) ( $s['login_max_ip'] ?? 100 ) );
			update_option( 'sarp_ajustes', $s );
		}
		sarp_tablas();
		sarp_roles();
		sarp_carpeta_privada();
		update_option( 'sarp_db_version', SARP_VERSION );
		update_option( 'sarp_cert_completar', 1, false ); // crea los certificados de las matrículas que ya estaban activas
	}
} );

/** Matrículas activas de antes de la versión 3.3 sin certificado: se les crea, con los datos de su inscripción. */
add_action( 'admin_init', function () {
	if ( ! get_option( 'sarp_cert_completar' ) ) {
		return;
	}
	global $wpdb;
	$m = sarp_t( 'matriculas' );
	$d = sarp_t( 'diplomas' );
	$rows = $wpdb->get_results( "SELECT m.user_id, m.curso_id, m.empresa_id FROM $m m LEFT JOIN $d d ON d.user_id=m.user_id AND d.curso_id=m.curso_id WHERE m.estado='activa' AND d.id IS NULL LIMIT 300" ); // phpcs:ignore
	foreach ( $rows as $r ) {
		sarp_cert_de_inscripcion( (int) $r->user_id, (int) $r->curso_id, (int) $r->empresa_id );
	}
	if ( count( $rows ) < 300 ) {
		delete_option( 'sarp_cert_completar' );
	}
} );

function sarp_activar() {
	sarp_tablas();
	sarp_roles();
	sarp_carpeta_privada();
	sarp_tipos_contenido(); // registra los tipos antes de crear cursos
	sarp_paginas();
	if ( ! get_option( 'sarp_cursos_cargados' ) ) {
		sarp_cargar_cursos_iniciales();
		update_option( 'sarp_cursos_cargados', 1 );
	}
	sarp_publicar_catalogo();
	update_option( 'sarp_catalogo_v2', '1', false );
	update_option( 'sarp_db_version', SARP_VERSION );
	flush_rewrite_rules();
}

function sarp_desactivar() {
	flush_rewrite_rules();
}

function sarp_tablas() {
	global $wpdb;
	$c = $wpdb->get_charset_collate();
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	// Certificados (misma tabla que el plugin SAR Diplomas 2.0: los registros existentes se conservan).
	dbDelta( 'CREATE TABLE ' . sarp_t( 'diplomas' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		codigo varchar(40) NOT NULL,
		estado varchar(12) NOT NULL DEFAULT 'aprobado',
		mintrabajo varchar(60) NOT NULL DEFAULT '',
		tipo_formacion varchar(30) NOT NULL DEFAULT '',
		resolucion varchar(40) NOT NULL DEFAULT '',
		departamento varchar(2) NOT NULL DEFAULT '',
		municipio varchar(5) NOT NULL DEFAULT '',
		tipo_documento varchar(5) NOT NULL DEFAULT 'CC',
		numero_documento varchar(20) NOT NULL,
		nombre_completo varchar(150) NOT NULL,
		programa varchar(150) NOT NULL DEFAULT '',
		curso varchar(200) NOT NULL,
		codigo_curso varchar(30) NOT NULL DEFAULT '',
		intensidad_horas varchar(10) NOT NULL DEFAULT '',
		fecha_expedicion date NOT NULL,
		fecha_vencimiento date DEFAULT NULL,
		ciudad varchar(80) NOT NULL DEFAULT '',
		empresa varchar(150) NOT NULL DEFAULT '',
		nit_empresa varchar(30) NOT NULL DEFAULT '',
		arl varchar(60) NOT NULL DEFAULT '',
		sector varchar(80) NOT NULL DEFAULT '',
		correo varchar(150) NOT NULL DEFAULT '',
		origen varchar(20) NOT NULL DEFAULT 'excel',
		lote varchar(40) NOT NULL DEFAULT '',
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		curso_id bigint(20) unsigned NOT NULL DEFAULT 0,
		nota smallint(5) unsigned DEFAULT NULL,
		aprobado_por bigint(20) unsigned NOT NULL DEFAULT 0,
		aprobado_en datetime DEFAULT NULL,
		creado datetime NOT NULL,
		creado_por bigint(20) unsigned NOT NULL DEFAULT 0,
		editados varchar(255) NOT NULL DEFAULT '',
		actualizado datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY codigo (codigo),
		KEY user_curso (user_id,curso_id),
		KEY numero_documento (numero_documento),
		KEY user_id (user_id),
		KEY estado (estado)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . sarp_t( 'empresas' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		nombre varchar(150) NOT NULL,
		nit varchar(30) NOT NULL DEFAULT '',
		arl varchar(60) NOT NULL DEFAULT '',
		sector varchar(80) NOT NULL DEFAULT '',
		contacto varchar(120) NOT NULL DEFAULT '',
		correo varchar(150) NOT NULL DEFAULT '',
		telefono varchar(40) NOT NULL DEFAULT '',
		departamento varchar(2) NOT NULL DEFAULT '',
		municipio varchar(5) NOT NULL DEFAULT '',
		creado datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY nit (nit)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . sarp_t( 'matriculas' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		curso_id bigint(20) unsigned NOT NULL,
		empresa_id bigint(20) unsigned NOT NULL DEFAULT 0,
		estado varchar(12) NOT NULL DEFAULT 'activa',
		progreso tinyint(3) unsigned NOT NULL DEFAULT 0,
		nota_final smallint(5) unsigned DEFAULT NULL,
		inicio datetime NOT NULL,
		completada datetime DEFAULT NULL,
		certificado_id bigint(20) unsigned NOT NULL DEFAULT 0,
		creado_por bigint(20) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY usuario_curso (user_id,curso_id),
		KEY curso_id (curso_id),
		KEY empresa_id (empresa_id)
	) $c;" );
	// Sesiones de la app del administrador (solo se guarda la huella SHA-256 del token, nunca el token).
	dbDelta( 'CREATE TABLE ' . sarp_t( 'tokens' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		huella char(64) NOT NULL,
		dispositivo varchar(100) NOT NULL DEFAULT '',
		ip varchar(45) NOT NULL DEFAULT '',
		creado datetime NOT NULL,
		usado datetime NOT NULL,
		expira datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY huella (huella),
		KEY user_id (user_id)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . sarp_t( 'progreso' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		leccion_id bigint(20) unsigned NOT NULL,
		curso_id bigint(20) unsigned NOT NULL,
		estado varchar(12) NOT NULL DEFAULT 'visto',
		nota smallint(5) unsigned DEFAULT NULL,
		intentos smallint(5) unsigned NOT NULL DEFAULT 0,
		respuesta longtext NULL,
		archivo varchar(255) NOT NULL DEFAULT '',
		comentario text NULL,
		actualizado datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY usuario_leccion (user_id,leccion_id),
		KEY curso_id (curso_id),
		KEY estado (estado)
	) $c;" );
}

function sarp_roles() {
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->add_cap( SARP_CAP );
		$admin->add_cap( SARP_CAP_ADMIN );
		$admin->add_cap( 'sar_gestionar_diplomas' );
	}
	// Instructor / encargado: maneja estudiantes, cursos y certificados, pero no el resto del sitio.
	remove_role( 'sar_instructor' );
	add_role( 'sar_instructor', 'Instructor SAR', array(
		'read'                   => true,
		SARP_CAP                 => true,
		'upload_files'           => true,
		'edit_sar_cursos'        => true,
		'sar_gestionar_diplomas' => true,
	) );
	// Administrador del campus: todo el campus, sin el resto de WordPress (ver inc/gestor.php).
	remove_role( 'sar_gestor' );
	add_role( 'sar_gestor', 'Administrador del campus SAR', array(
		'read'                   => true,
		SARP_CAP                 => true,
		SARP_CAP_ADMIN           => true,
		'upload_files'           => true,
		'sar_gestionar_diplomas' => true,
	) );
	if ( ! get_role( 'sar_estudiante' ) ) {
		add_role( 'sar_estudiante', 'Estudiante SAR', array( 'read' => true ) );
	}
	// Capacidades de los tipos de contenido Curso y Lección.
	foreach ( array( 'administrator', 'sar_instructor', 'sar_gestor' ) as $r ) {
		$role = get_role( $r );
		if ( ! $role ) {
			continue;
		}
		foreach ( array( 'edit_sar_cursos', 'edit_others_sar_cursos', 'publish_sar_cursos', 'read_private_sar_cursos', 'delete_sar_cursos', 'delete_others_sar_cursos', 'delete_published_sar_cursos', 'edit_published_sar_cursos', 'delete_private_sar_cursos', 'edit_private_sar_cursos' ) as $cap ) {
			$role->add_cap( $cap );
		}
	}
}

/** Carpeta para los archivos de talleres: nombres aleatorios y sin acceso directo desde la web. */
function sarp_carpeta_privada() {
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'sar-privado';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	// LiteSpeed no aplica «Require» ni «Deny» desde .htaccess: ahí cierra la regla de reescritura.
	$cierre = "<IfModule mod_rewrite.c>\n\tRewriteEngine On\n\tRewriteRule ^ - [F,L]\n</IfModule>\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n";
	if ( ! file_exists( $dir . '/.htaccess' ) || file_get_contents( $dir . '/.htaccess' ) !== $cierre ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		file_put_contents( $dir . '/.htaccess', $cierre ); // phpcs:ignore
	}
	if ( ! file_exists( $dir . '/index.php' ) ) {
		file_put_contents( $dir . '/index.php', "<?php // Silence.\n" ); // phpcs:ignore
	}
	return $dir;
}

function sarp_paginas() {
	$paginas = array(
		'sarp_pagina_campus'       => array( 'Campus Virtual', 'campus-virtual', '[sar_campus]' ),
		'sarp_pagina_certificados' => array( 'Verificar certificado', 'certificados', '[sar_verificar_certificado]' ),
	);
	foreach ( $paginas as $opt => $p ) {
		$id = (int) get_option( $opt );
		if ( $id && get_post( $id ) ) {
			continue;
		}
		$existe = get_page_by_path( $p[1] );
		if ( $existe ) {
			// La página ya existe (p. ej. del plugin anterior): se reutiliza y se actualiza su código corto.
			if ( false === strpos( $existe->post_content, '[sar_' ) ) {
				wp_update_post( array( 'ID' => $existe->ID, 'post_content' => $p[2] ) );
			} else {
				wp_update_post( array( 'ID' => $existe->ID, 'post_content' => str_replace( array( '[sar_verificar_diploma]' ), $p[2], $existe->post_content ) ) );
			}
			update_option( $opt, $existe->ID );
			continue;
		}
		$id = wp_insert_post( array(
			'post_title'   => $p[0],
			'post_name'    => $p[1],
			'post_content' => $p[2],
			'post_status'  => 'publish',
			'post_type'    => 'page',
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_option( $opt, $id );
		}
	}
}

/** Carga los 4 cursos del campus anterior como cursos editables. */
function sarp_cargar_cursos_iniciales() {
	$json = file_get_contents( SARP_DIR . 'datos/cursos-iniciales.json' ); // phpcs:ignore
	$data = json_decode( (string) $json, true );
	if ( ! is_array( $data ) ) {
		return;
	}
	$assets = SARP_URL . 'assets/cursos/';
	foreach ( $data as $c ) {
		if ( get_page_by_path( $c['slug'], OBJECT, 'sar_curso' ) ) {
			continue;
		}
		$curso_id = wp_insert_post( array(
			'post_type'    => 'sar_curso',
			'post_status'  => 'publish',
			'post_title'   => $c['titulo'],
			'post_name'    => $c['slug'],
			'post_excerpt' => $c['resumen'],
			'post_content' => '<p>' . esc_html( $c['resumen'] ) . '</p>',
		) );
		if ( ! $curso_id || is_wp_error( $curso_id ) ) {
			continue;
		}
		update_post_meta( $curso_id, '_sar_nivel', $c['nivel'] );
		update_post_meta( $curso_id, '_sar_horas', (int) $c['horas'] );
		update_post_meta( $curso_id, '_sar_aprenderas', implode( "\n", $c['aprenderas'] ) );
		update_post_meta( $curso_id, '_sar_portada', str_replace( '{{ASSETS}}', $assets, $c['portada'] ) );
		update_post_meta( $curso_id, '_sar_inscripcion', 'abierta' );
		update_post_meta( $curso_id, '_sar_programa', 'SEGURIDAD Y SALUD EN EL TRABAJO' );
		$orden = 0;
		foreach ( $c['modulos'] as $m ) {
			foreach ( $m['lecciones'] as $l ) {
				$orden++;
				$contenido = isset( $l['contenido'] ) ? str_replace( '{{ASSETS}}', $assets, $l['contenido'] ) : '';
				$lid       = wp_insert_post( array(
					'post_type'    => 'sar_leccion',
					'post_status'  => 'publish',
					'post_title'   => $l['titulo'],
					'post_content' => $contenido,
					'menu_order'   => $orden,
					'post_parent'  => 0,
				) );
				if ( ! $lid || is_wp_error( $lid ) ) {
					continue;
				}
				update_post_meta( $lid, '_sar_curso', $curso_id );
				update_post_meta( $lid, '_sar_modulo', $m['titulo'] );
				update_post_meta( $lid, '_sar_tipo', $l['tipo'] );
				if ( 'taller' === $l['tipo'] ) {
					update_post_meta( $lid, '_sar_archivo', 1 );
				}
				update_post_meta( $lid, '_sar_minutos', (int) $l['minutos'] );
				if ( 'evaluacion' === $l['tipo'] ) {
					update_post_meta( $lid, '_sar_preguntas', wp_slash( wp_json_encode( $l['preguntas'], JSON_UNESCAPED_UNICODE ) ) );
					update_post_meta( $lid, '_sar_nota_minima', (int) $l['nota_minima'] );
					update_post_meta( $lid, '_sar_final', $l['final'] ? 1 : 0 );
				}
			}
		}
	}
}
