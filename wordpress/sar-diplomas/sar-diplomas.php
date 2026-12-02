<?php
/**
 * Plugin Name: SAR Diplomas
 * Description: Carga masiva de estudiantes desde Excel, diploma oficial SAR (Word y PDF idénticos a la plantilla) y verificación pública por código o documento.
 * Version:     2.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Text Domain: sar-diplomas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SAR_DIP_VERSION', '2.0.0' );
define( 'SAR_DIP_URL', plugin_dir_url( __FILE__ ) );
define( 'SAR_DIP_CAP', 'sar_gestionar_diplomas' );

function sar_dip_table() {
	global $wpdb;
	return $wpdb->prefix . 'sar_diplomas';
}

/* ---------- Instalación y actualización de la tabla ---------- */
register_activation_hook( __FILE__, 'sar_dip_install' );
add_action( 'plugins_loaded', function () {
	if ( get_option( 'sar_dip_db_version' ) !== SAR_DIP_VERSION ) {
		sar_dip_install();
	}
} );
function sar_dip_install() {
	global $wpdb;
	$t       = sar_dip_table();
	$charset = $wpdb->get_charset_collate(); // utf8mb4: evita tildes dañadas.
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		"CREATE TABLE $t (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			codigo varchar(40) NOT NULL,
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
			creado datetime NOT NULL,
			creado_por bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY codigo (codigo),
			KEY numero_documento (numero_documento)
		) $charset;"
	);
	// Permiso propio: el administrador lo tiene y existe un rol solo para quien carga diplomas.
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->add_cap( SAR_DIP_CAP );
	}
	if ( ! get_role( 'sar_encargado_diplomas' ) ) {
		add_role( 'sar_encargado_diplomas', 'Encargado de diplomas', array( 'read' => true, SAR_DIP_CAP => true ) );
	}
	update_option( 'sar_dip_db_version', SAR_DIP_VERSION );
}

/* ---------- Ajustes ---------- */
function sar_dip_settings() {
	$def = array(
		'inst'     => 'Ingeniería & Servicios SAR',
		'pref'     => 'SAR',
		'vigencia' => 12,
	);
	$s = wp_parse_args( get_option( 'sar_dip_settings', array() ), $def );
	return array_intersect_key( $s, $def );
}

/* ---------- Menú del panel ---------- */
add_action( 'admin_menu', function () {
	add_menu_page( 'Diplomas', 'Diplomas', SAR_DIP_CAP, 'sar-diplomas', 'sar_dip_page_carga', 'dashicons-awards', 26 );
	add_submenu_page( 'sar-diplomas', 'Carga masiva', 'Carga masiva', SAR_DIP_CAP, 'sar-diplomas', 'sar_dip_page_carga' );
	add_submenu_page( 'sar-diplomas', 'Generar diploma', 'Generar diploma', SAR_DIP_CAP, 'sar-diplomas-generar', 'sar_dip_page_generar' );
	add_submenu_page( 'sar-diplomas', 'Registro', 'Registro', SAR_DIP_CAP, 'sar-diplomas-registro', 'sar_dip_page_registro' );
	add_submenu_page( 'sar-diplomas', 'Ajustes', 'Ajustes', 'manage_options', 'sar-diplomas-ajustes', 'sar_dip_page_ajustes' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$carga    = 'toplevel_page_sar-diplomas' === $hook;
	$registro = in_array( $hook, array( 'diplomas_page_sar-diplomas-registro', 'diplomas_page_sar-diplomas-generar' ), true );
	if ( ! $carga && ! $registro ) {
		return;
	}
	$v = SAR_DIP_VERSION;
	wp_enqueue_script( 'sar-jspdf', SAR_DIP_URL . 'assets/jspdf.umd.min.js', array(), '2.5.1', true );
	wp_enqueue_script( 'sar-jszip', SAR_DIP_URL . 'assets/jszip.min.js', array(), '3.10.1', true );
	wp_enqueue_script( 'sar-diploma', SAR_DIP_URL . 'assets/diploma.js', array( 'sar-jspdf' ), $v, true );
	$deps = array( 'sar-jspdf', 'sar-jszip', 'sar-diploma' );
	if ( $carga ) {
		wp_enqueue_script( 'sar-xlsx', SAR_DIP_URL . 'assets/xlsx.full.min.js', array(), '0.18.5', true );
		$deps[] = 'sar-xlsx';
	}
	wp_enqueue_script( 'sar-dip-admin', SAR_DIP_URL . 'assets/admin.js', $deps, $v, true );
	wp_enqueue_style( 'sar-dip-admin', SAR_DIP_URL . 'assets/admin.css', array(), $v );
	wp_localize_script( 'sar-dip-admin', 'SAR_DIP', array(
		'ajax'      => admin_url( 'admin-ajax.php' ),
		'nonce'     => wp_create_nonce( 'sar_dip_guardar' ),
		'settings'  => sar_dip_settings(),
		'fondo'     => SAR_DIP_URL . 'assets/fondo-diploma.jpg?v=' . $v,
		'plantilla' => SAR_DIP_URL . 'assets/plantilla-diploma.docx?v=' . $v,
		'lote'      => 'L' . gmdate( 'YmdHis' ),
	) );
} );

/* ---------- Página: carga masiva ---------- */
function sar_dip_page_carga() {
	if ( ! current_user_can( SAR_DIP_CAP ) ) {
		wp_die( 'Sin permiso.' );
	}
	?>
	<div class="wrap sar-dip">
		<h1>Carga masiva de diplomas</h1>
		<p>Suba el Excel con los estudiantes, revise los errores y pulse <b>Guardar y generar</b>. Los registros quedan guardados (verificables en la web) y se descarga un .zip con el diploma oficial de cada estudiante. Puede repetir la carga cuando haya estudiantes nuevos: los que ya existen no se duplican.</p>
		<p><a class="button" href="<?php echo esc_url( SAR_DIP_URL . 'plantilla-carga-diplomas.xlsx' ); ?>">Descargar plantilla de Excel</a></p>
		<div class="sar-card">
			<h2>1. Archivo Excel</h2>
			<input type="file" id="sar-xls" accept=".xlsx,.xls,.csv">
			<p class="description">Columnas obligatorias: nombre_completo, numero_documento, curso, fecha_expedicion. Opcionales: tipo_documento, programa, codigo_curso, intensidad_horas, fecha_vencimiento, ciudad, empresa, nit_empresa, arl, sector, correo, codigo.</p>
		</div>
		<div class="sar-card">
			<h2>2. Revisión</h2>
			<p id="sar-summary">Aún no se ha cargado ningún archivo.</p>
			<div class="sar-tbl"><table class="widefat striped" id="sar-tbl"></table></div>
		</div>
		<div class="sar-card">
			<h2>3. Vista previa y generación</h2>
			<iframe id="sar-prev" title="Vista previa del primer diploma"></iframe>
			<p>
				<label><input type="checkbox" id="sar-pdf" checked> Diplomas en PDF</label>
				&nbsp; <label><input type="checkbox" id="sar-docx"> Diplomas en Word (.docx)</label>
				&nbsp; <label><input type="checkbox" id="sar-upd"> Actualizar los datos de diplomas que ya existen</label>
			</p>
			<p>
				<button class="button button-primary button-hero" id="sar-gen" disabled>Guardar y generar diplomas</button>
				<button class="button" id="sar-only-pdf" disabled>Solo generar (sin guardar)</button>
				<span id="sar-status"></span>
			</p>
		</div>
	</div>
	<?php
}

/* ---------- AJAX: guardar un bloque de filas ---------- */
function sar_dip_fecha( $v ) {
	$v = sanitize_text_field( (string) $v );
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
		return '';
	}
	return $v;
}
add_action( 'wp_ajax_sar_dip_guardar', 'sar_dip_ajax_guardar' );
function sar_dip_ajax_guardar() {
	check_ajax_referer( 'sar_dip_guardar', 'nonce' );
	if ( ! current_user_can( SAR_DIP_CAP ) ) {
		wp_send_json_error( array( 'msg' => 'Sin permiso' ), 403 );
	}
	$rows = json_decode( wp_unslash( isset( $_POST['rows'] ) ? $_POST['rows'] : '[]' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! is_array( $rows ) || count( $rows ) > 500 ) {
		wp_send_json_error( array( 'msg' => 'Datos inválidos o bloque muy grande' ), 400 );
	}
	$lote       = sanitize_key( isset( $_POST['lote'] ) ? wp_unslash( $_POST['lote'] ) : '' );
	$actualizar = ! empty( $_POST['actualizar'] );
	global $wpdb;
	$t   = sar_dip_table();
	$res = array( 'nuevos' => 0, 'existentes' => 0, 'actualizados' => 0, 'errores' => array() );
	$txt = function ( $r, $k, $max ) {
		return mb_substr( sanitize_text_field( (string) ( $r[ $k ] ?? '' ) ), 0, $max );
	};
	foreach ( $rows as $r ) {
		if ( ! is_array( $r ) ) {
			continue;
		}
		$codigo = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) ( $r['codigo'] ?? '' ) ) );
		$doc    = preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $r['numero_documento'] ?? '' ) );
		$nombre = $txt( $r, 'nombre_completo', 150 );
		$curso  = $txt( $r, 'curso', 200 );
		$fecha  = sar_dip_fecha( $r['fecha_expedicion'] ?? '' );
		$vence  = sar_dip_fecha( $r['fecha_vencimiento'] ?? '' );
		if ( ! $codigo || ! $doc || ! $nombre || ! $curso || ! $fecha ) {
			$res['errores'][] = $codigo ? $codigo : $doc;
			continue;
		}
		$origen = 'migracion' === ( $r['origen'] ?? '' ) ? 'migracion' : 'excel';
		$datos  = array(
			'codigo'            => substr( $codigo, 0, 40 ),
			'tipo_documento'    => substr( strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) ( $r['tipo_documento'] ?? 'CC' ) ) ), 0, 5 ),
			'numero_documento'  => substr( $doc, 0, 20 ),
			'nombre_completo'   => $nombre,
			'programa'          => $txt( $r, 'programa', 150 ),
			'curso'             => $curso,
			'codigo_curso'      => $txt( $r, 'codigo_curso', 30 ),
			'intensidad_horas'  => $txt( $r, 'intensidad_horas', 10 ),
			'fecha_expedicion'  => $fecha,
			'fecha_vencimiento' => $vence ? $vence : null,
			'ciudad'            => $txt( $r, 'ciudad', 80 ),
			'empresa'           => $txt( $r, 'empresa', 150 ),
			'nit_empresa'       => $txt( $r, 'nit_empresa', 30 ),
			'arl'               => $txt( $r, 'arl', 60 ),
			'sector'            => $txt( $r, 'sector', 80 ),
			'correo'            => sanitize_email( $r['correo'] ?? '' ),
		);
		$id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE codigo=%s", $datos['codigo'] ) ); // phpcs:ignore
		if ( $id ) {
			if ( $actualizar ) {
				if ( false === $wpdb->update( $t, $datos, array( 'id' => (int) $id ) ) ) {
					$res['errores'][] = $codigo;
				} else {
					$res['actualizados']++;
				}
			} else {
				$res['existentes']++;
			}
			continue;
		}
		$ok = $wpdb->insert( $t, $datos + array(
			'origen'     => $origen,
			'lote'       => $lote,
			'creado'     => current_time( 'mysql' ),
			'creado_por' => get_current_user_id(),
		) );
		if ( false === $ok ) {
			$res['errores'][] = $codigo;
		} else {
			$res['nuevos']++;
		}
	}
	if ( $wpdb->last_error ) {
		$res['db_error'] = $wpdb->last_error;
	}
	wp_send_json_success( $res );
}

/* ---------- Exportar el registro completo a CSV (Excel) ---------- */
add_action( 'admin_post_sar_dip_exportar', function () {
	if ( ! current_user_can( SAR_DIP_CAP ) ) {
		wp_die( 'Sin permiso.' );
	}
	check_admin_referer( 'sar_dip_exportar' );
	global $wpdb;
	$t    = sar_dip_table();
	$cols = array( 'codigo', 'tipo_documento', 'numero_documento', 'nombre_completo', 'programa', 'curso', 'codigo_curso', 'intensidad_horas', 'fecha_expedicion', 'fecha_vencimiento', 'ciudad', 'empresa', 'nit_empresa', 'arl', 'sector', 'correo', 'origen', 'lote', 'creado' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=diplomas_' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // BOM para que Excel lea las tildes.
	fputcsv( $out, $cols, ';' );
	$off = 0;
	do {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT ' . implode( ',', $cols ) . " FROM $t ORDER BY id LIMIT %d, 1000", $off ), ARRAY_N ); // phpcs:ignore
		foreach ( $rows as $r ) {
			// Evita que Excel interprete fórmulas en celdas de texto.
			fputcsv( $out, array_map( function ( $v ) { return preg_match( '/^[=+\-@]/', (string) $v ) ? "'" . $v : $v; }, $r ), ';' );
		}
		$off += 1000;
	} while ( count( $rows ) === 1000 );
	fclose( $out ); // phpcs:ignore
	exit;
} );

/* ---------- Página: generar diploma por código (como «Diploma» de la plataforma anterior) ---------- */
function sar_dip_page_generar() {
	if ( ! current_user_can( SAR_DIP_CAP ) ) {
		wp_die( 'Sin permiso.' );
	}
	?>
	<div class="wrap sar-dip">
		<h1>Generar certificado</h1>
		<div class="sar-card" style="max-width:560px">
			<form id="sar-gen-form">
				<p><label for="sar-gen-codigo"><b>Código del certificado</b> (o número de documento)</label><br>
				<input id="sar-gen-codigo" class="regular-text" maxlength="40" required autocomplete="off"></p>
				<p><button class="button button-primary">Buscar</button> <span id="sar-gen-msg"></span></p>
			</form>
			<div id="sar-gen-res"></div>
		</div>
	</div>
	<?php
}
add_action( 'wp_ajax_sar_dip_buscar', function () {
	check_ajax_referer( 'sar_dip_guardar', 'nonce' );
	if ( ! current_user_can( SAR_DIP_CAP ) ) {
		wp_send_json_error( array( 'msg' => 'Sin permiso' ), 403 );
	}
	$q = preg_replace( '/[^A-Za-z0-9\-]/', '', sanitize_text_field( wp_unslash( $_POST['q'] ?? '' ) ) );
	if ( strlen( $q ) < 3 ) {
		wp_send_json_error( array( 'msg' => 'Escriba el código o el documento.' ), 400 );
	}
	global $wpdb;
	$t    = sar_dip_table();
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT codigo,tipo_documento,numero_documento,nombre_completo,programa,curso,codigo_curso,intensidad_horas,fecha_expedicion,fecha_vencimiento,ciudad,empresa,nit_empresa,arl,sector FROM $t WHERE codigo=%s OR numero_documento=%s ORDER BY fecha_expedicion DESC LIMIT 50", strtoupper( $q ), $q ), ARRAY_A ); // phpcs:ignore
	wp_send_json_success( $rows );
} );

/* ---------- Página: registro ---------- */
function sar_dip_page_registro() {
	if ( ! current_user_can( SAR_DIP_CAP ) ) {
		wp_die( 'Sin permiso.' );
	}
	global $wpdb;
	$t = sar_dip_table();
	$q = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	if ( isset( $_GET['borrar'] ) && check_admin_referer( 'sar_dip_borrar' ) && current_user_can( 'manage_options' ) ) {
		$wpdb->delete( $t, array( 'id' => absint( $_GET['borrar'] ) ), array( '%d' ) );
		echo '<div class="notice notice-success"><p>Registro eliminado.</p></div>';
	}
	if ( $q ) {
		$like = '%' . $wpdb->esc_like( $q ) . '%';
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE codigo LIKE %s OR numero_documento LIKE %s OR nombre_completo LIKE %s OR empresa LIKE %s ORDER BY id DESC LIMIT 200", $like, $like, $like, $like ) ); // phpcs:ignore
	} else {
		$rows = $wpdb->get_results( "SELECT * FROM $t ORDER BY id DESC LIMIT 200" ); // phpcs:ignore
	}
	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" ); // phpcs:ignore
	$exp   = wp_nonce_url( admin_url( 'admin-post.php?action=sar_dip_exportar' ), 'sar_dip_exportar' );
	echo '<div class="wrap sar-dip"><h1>Registro de diplomas <span class="title-count">' . esc_html( $total ) . '</span> <a class="page-title-action" href="' . esc_url( $exp ) . '">Exportar todo a Excel (CSV)</a></h1>';
	echo '<form method="get"><input type="hidden" name="page" value="sar-diplomas-registro"><p class="search-box"><input type="search" name="s" value="' . esc_attr( $q ) . '" placeholder="Código, documento, nombre o empresa"> <button class="button">Buscar</button></p></form>';
	echo '<table class="widefat striped"><thead><tr><th>Código</th><th>Documento</th><th>Nombre</th><th>Curso</th><th>Horas</th><th>Expedición</th><th>Vence</th><th>Empresa</th><th>Diploma</th><th></th></tr></thead><tbody>';
	$campos = array( 'codigo', 'tipo_documento', 'numero_documento', 'nombre_completo', 'programa', 'curso', 'codigo_curso', 'intensidad_horas', 'fecha_expedicion', 'fecha_vencimiento', 'ciudad', 'empresa', 'nit_empresa', 'arl', 'sector' );
	foreach ( $rows as $r ) {
		$json = wp_json_encode( array_intersect_key( (array) $r, array_flip( $campos ) ) );
		$del  = current_user_can( 'manage_options' ) ? sprintf(
			'<a href="%s" onclick="return confirm(\'¿Eliminar este diploma? Dejará de ser verificable.\')">Eliminar</a>',
			esc_url( wp_nonce_url( add_query_arg( array( 'page' => 'sar-diplomas-registro', 'borrar' => $r->id ), admin_url( 'admin.php' ) ), 'sar_dip_borrar' ) )
		) : '';
		printf(
			'<tr><td><code>%s</code></td><td>%s %s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td><button type="button" class="button button-small sar-dl" data-fmt="pdf" data-r="%s">PDF</button> <button type="button" class="button button-small sar-dl" data-fmt="docx" data-r="%s">Word</button></td><td>%s</td></tr>',
			esc_html( $r->codigo ), esc_html( $r->tipo_documento ), esc_html( $r->numero_documento ), esc_html( $r->nombre_completo ),
			esc_html( $r->curso ), esc_html( $r->intensidad_horas ), esc_html( $r->fecha_expedicion ), esc_html( (string) $r->fecha_vencimiento ),
			esc_html( $r->empresa ), esc_attr( $json ), esc_attr( $json ), $del // phpcs:ignore WordPress.Security.EscapeOutput
		);
	}
	if ( ! $rows ) {
		echo '<tr><td colspan="10">No hay registros.</td></tr>';
	}
	echo '</tbody></table></div>';
}

/* ---------- Página: ajustes ---------- */
function sar_dip_page_ajustes() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sin permiso.' );
	}
	if ( isset( $_POST['sar_dip_save'] ) && check_admin_referer( 'sar_dip_ajustes' ) ) {
		$in = wp_unslash( $_POST );
		update_option( 'sar_dip_settings', array(
			'inst'     => sanitize_text_field( $in['inst'] ?? '' ),
			'pref'     => strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $in['pref'] ?? '' ) ) ),
			'vigencia' => min( 120, absint( $in['vigencia'] ?? 12 ) ),
		) );
		echo '<div class="notice notice-success"><p>Ajustes guardados.</p></div>';
	}
	$s = sar_dip_settings();
	echo '<div class="wrap"><h1>Ajustes de diplomas</h1><form method="post">';
	wp_nonce_field( 'sar_dip_ajustes' );
	echo '<table class="form-table">';
	printf( '<tr><th><label for="inst">Nombre de la institución</label></th><td><input class="regular-text" id="inst" name="inst" value="%s"><p class="description">Se muestra en la página pública de verificación.</p></td></tr>', esc_attr( $s['inst'] ) );
	printf( '<tr><th><label for="pref">Prefijo del código de verificación</label></th><td><input class="small-text" id="pref" name="pref" value="%s"></td></tr>', esc_attr( $s['pref'] ) );
	printf( '<tr><th><label for="vigencia">Vigencia por defecto (meses)</label></th><td><input type="number" min="0" max="120" class="small-text" id="vigencia" name="vigencia" value="%d"><p class="description">Si el Excel no trae fecha_vencimiento, se calcula con esta vigencia (0 = sin fecha de vencimiento).</p></td></tr>', (int) $s['vigencia'] );
	echo '</table><p><button class="button button-primary" name="sar_dip_save" value="1">Guardar ajustes</button></p></form>';
	echo '<h2>Diseño del diploma</h2><p>El diploma usa la plantilla oficial <code>assets/plantilla-diploma.docx</code> (carta horizontal) y su versión PDF. Para cambiar firmas o logos, actualice la plantilla y su fondo.</p>';
	echo '<h2>Verificación pública</h2><p>Cree una página (por ejemplo "Verificar diploma") y pegue este código corto: <code>[sar_verificar_diploma]</code></p>';
	echo '<h2>Permisos</h2><p>Asigne el rol <b>Encargado de diplomas</b> a quien solo debe cargar y descargar diplomas (no puede borrar ni cambiar ajustes).</p></div>';
}

/* ---------- Shortcode público de verificación ---------- */
add_shortcode( 'sar_verificar_diploma', 'sar_dip_shortcode' );
function sar_dip_shortcode() {
	$q   = isset( $_GET['diploma'] ) ? sanitize_text_field( wp_unslash( $_GET['diploma'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$q   = preg_replace( '/[^A-Za-z0-9\-]/', '', $q );
	$out = '<form method="get" class="sar-verificar"><label for="sar-q">Código del diploma o número de documento</label><br>'
		. '<input id="sar-q" name="diploma" value="' . esc_attr( $q ) . '" maxlength="40" required> <button type="submit">Verificar</button></form>';
	if ( strlen( $q ) < 4 ) {
		return $out;
	}
	global $wpdb;
	$t    = sar_dip_table();
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT codigo,tipo_documento,numero_documento,nombre_completo,programa,curso,intensidad_horas,fecha_expedicion,fecha_vencimiento FROM $t WHERE codigo=%s OR numero_documento=%s ORDER BY fecha_expedicion DESC LIMIT 20", strtoupper( $q ), $q ) ); // phpcs:ignore
	if ( ! $rows ) {
		return $out . '<p class="sar-no"><strong>No se encontró ningún diploma con ese dato.</strong> Revise el código o comuníquese con la institución.</p>';
	}
	$hoy  = current_time( 'Y-m-d' );
	$out .= '<table class="sar-res"><thead><tr><th>Estudiante</th><th>Documento</th><th>Curso</th><th>Horas</th><th>Expedición</th><th>Vigencia</th><th>Código</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		// Documento parcialmente oculto para proteger datos personales (Ley 1581 de 2012).
		$doc  = strlen( $r->numero_documento ) > 4 ? str_repeat( '•', strlen( $r->numero_documento ) - 4 ) . substr( $r->numero_documento, -4 ) : $r->numero_documento;
		$vig  = $r->fecha_vencimiento ? ( $r->fecha_vencimiento >= $hoy ? 'Vigente hasta ' : 'Vencido el ' ) . date_i18n( 'j \d\e F \d\e Y', strtotime( $r->fecha_vencimiento ) ) : '—';
		$out .= sprintf( '<tr><td>%s</td><td>%s %s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td><code>%s</code></td></tr>',
			esc_html( $r->nombre_completo ), esc_html( $r->tipo_documento ), esc_html( $doc ), esc_html( trim( $r->curso . ( $r->programa ? ' (' . $r->programa . ')' : '' ) ) ),
			esc_html( $r->intensidad_horas ), esc_html( date_i18n( 'j \d\e F \d\e Y', strtotime( $r->fecha_expedicion ) ) ), esc_html( $vig ), esc_html( $r->codigo ) );
	}
	return $out . '</tbody></table><p class="sar-ok">✔ Diploma registrado por ' . esc_html( sar_dip_settings()['inst'] ) . '.</p>';
}
