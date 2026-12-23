<?php
/**
 * Panel: certificados. Formulario con los campos de los recuadros amarillos del formato institucional,
 * vista previa en vivo, aprobación (habilita la descarga al estudiante y la verificación por QR),
 * anulación, registro con búsqueda, exportación y carga masiva desde Excel.
 */

defined( 'ABSPATH' ) || exit;

/** Campos editables del certificado (los recuadros amarillos), con su etiqueta y longitud máxima. */
function sarp_campos_cert() {
	return array(
		'tipo_formacion'    => array( 'Tipo de formación', 30 ),
		'departamento'      => array( 'Departamento de la formación', 60 ),
		'municipio'         => array( 'Municipio', 80 ),
		'mintrabajo'        => array( 'Radicado MINTRABAJO (se imprime en el encabezado)', 60 ),
		'ciudad'            => array( 'Sede que se imprime después de las fechas', 80 ),
		'nombre_completo'   => array( 'Nombre del estudiante', 150 ),
		'tipo_documento'    => array( 'Tipo de documento', 5 ),
		'numero_documento'  => array( 'Número de documento', 20 ),
		'programa'          => array( 'Programa (va después de «PROGRAMA DE FORMACION :»)', 150 ),
		'curso'             => array( 'Curso', 200 ),
		'codigo_curso'      => array( 'Código del curso', 30 ),
		'intensidad_horas'  => array( 'Horas', 10 ),
		'fecha_expedicion'  => array( 'Fecha de activación', 10 ),
		'fecha_vencimiento' => array( 'Vence', 10 ),
		'empresa'           => array( 'Empresa', 150 ),
		'nit_empresa'       => array( 'NIT', 30 ),
		'arl'               => array( 'ARL', 60 ),
		'sector'            => array( 'Sector', 80 ),
		'codigo'            => array( 'Código del certificado (QR)', 40 ),
	);
}

function sarp_p_certificados() {
	// phpcs:disable WordPress.Security.NonceVerification
	if ( isset( $_GET['editar'] ) || isset( $_GET['nuevo'] ) ) {
		return sarp_p_cert_form( isset( $_GET['editar'] ) ? absint( $_GET['editar'] ) : 0 );
	}
	global $wpdb;
	$t      = sarp_t( 'diplomas' );
	$estado = isset( $_GET['estado'] ) ? sanitize_key( $_GET['estado'] ) : '';
	$q      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$pag    = max( 1, absint( $_GET['paged'] ?? 1 ) );
	// phpcs:enable
	$where = array( '1=1' );
	$args  = array();
	if ( isset( sarp_estados_cert()[ $estado ] ) ) {
		$where[] = 'estado=%s';
		$args[]  = $estado;
	}
	if ( $q ) {
		$like    = '%' . $wpdb->esc_like( $q ) . '%';
		$where[] = '(codigo LIKE %s OR numero_documento LIKE %s OR nombre_completo LIKE %s OR empresa LIKE %s)';
		array_push( $args, $like, $like, $like, $like );
	}
	$sql_w = implode( ' AND ', $where );
	$total = (int) $wpdb->get_var( $args ? $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE $sql_w", $args ) : "SELECT COUNT(*) FROM $t WHERE $sql_w" ); // phpcs:ignore
	$por   = 50;
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE $sql_w ORDER BY (estado='pendiente') DESC, id DESC LIMIT %d, %d", array_merge( $args, array( ( $pag - 1 ) * $por, $por ) ) ) ); // phpcs:ignore
	$exp   = wp_nonce_url( admin_url( 'admin-post.php?action=sarp_exportar' ), 'sarp_exportar' );
	sarp_p_titulo( 'Certificados', '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=sar-certificados&nuevo=1' ) ) . '">Nuevo certificado</a> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=sar-carga' ) ) . '">Carga masiva (Excel)</a> <a class="button" href="' . esc_url( $exp ) . '">Exportar a Excel (CSV)</a>' );
	$base = admin_url( 'admin.php?page=sar-certificados' );
	echo '<ul class="subsubsub"><li><a href="' . esc_url( $base ) . '" class="' . ( ! $estado ? 'current' : '' ) . '">Todos</a> | </li>';
	foreach ( sarp_estados_cert() as $k => $v ) {
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE estado=%s", $k ) ); // phpcs:ignore
		echo '<li><a href="' . esc_url( add_query_arg( 'estado', $k, $base ) ) . '" class="' . ( $estado === $k ? 'current' : '' ) . '">' . esc_html( sarp_estado_cert_corto( $k ) ) . ' <span class="count">(' . esc_html( number_format_i18n( $n ) ) . ')</span></a>' . ( 'anulado' !== $k ? ' | ' : '' ) . '</li>';
	}
	echo '</ul><form method="get" class="search-box"><input type="hidden" name="page" value="sar-certificados"><input type="search" name="s" value="' . esc_attr( $q ) . '" placeholder="Código, documento, nombre o empresa"> <button class="button">Buscar</button></form>';
	echo '<table class="widefat striped sarp-tabla"><thead><tr><th>Código</th><th>Estudiante</th><th>Curso</th><th>Activación</th><th>Vence</th><th>Empresa</th><th>Estado</th><th></th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$json = wp_json_encode( sarp_cert_publico( $r ) );
		printf(
			'<tr><td><code>%s</code></td><td><b>%s</b><br><small>%s %s</small></td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td><span class="sarp-estado sarp-estado--%s">%s</span>%s</td><td><a class="button button-small %s" href="%s">%s</a> <button type="button" class="button button-small" data-sar-cert="%s">PDF</button></td></tr>',
			esc_html( $r->codigo ), esc_html( $r->nombre_completo ), esc_html( $r->tipo_documento ), esc_html( $r->numero_documento ),
			esc_html( trim( $r->curso . ' ' . $r->codigo_curso . ( $r->intensidad_horas ? ' - ' . $r->intensidad_horas . ' h' : '' ) ) ),
			esc_html( sarp_dmy( $r->fecha_expedicion ) ), esc_html( sarp_dmy( $r->fecha_vencimiento ) ), esc_html( $r->empresa ),
			esc_attr( $r->estado ), esc_html( sarp_estado_cert_corto( $r->estado ) ),
			( 'anulado' !== $r->estado && sarp_cert_faltantes( $r ) ) ? '<br><small class="sarp-falta__txt">Falta: ' . esc_html( implode( ', ', sarp_cert_faltantes( $r ) ) ) . '</small>' : '',
			'pendiente' === $r->estado ? 'button-primary' : '', esc_url( add_query_arg( 'editar', $r->id, $base ) ), 'pendiente' === $r->estado ? 'Revisar y aprobar' : 'Editar',
			esc_attr( $json )
		);
	}
	if ( ! $rows ) {
		echo '<tr><td colspan="8">No hay certificados.</td></tr>';
	}
	echo '</tbody></table>';
	$paginas = (int) ceil( $total / $por );
	if ( $paginas > 1 ) {
		echo '<div class="tablenav"><div class="tablenav-pages">' . paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $pag, 'total' => $paginas ) ) . '</div></div>'; // phpcs:ignore
	}
	echo '</div>';
}

function sarp_p_cert_form( $id ) {
	global $wpdb;
	$s = sarp_ajustes();
	$r = $id ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'diplomas' ) . ' WHERE id=%d', $id ), ARRAY_A ) : null; // phpcs:ignore
	if ( $id && ! $r ) {
		sarp_p_titulo( 'Certificado no encontrado' );
		echo '</div>';
		return;
	}
	if ( ! $r ) {
		$hoy = current_time( 'Y-m-d' );
		$r   = array(
			'id' => 0, 'estado' => 'pendiente', 'codigo' => sarp_nuevo_codigo(), 'mintrabajo' => $s['mintrabajo'], 'tipo_documento' => 'CC', 'numero_documento' => '',
			'nombre_completo' => '', 'programa' => $s['programa'], 'curso' => '', 'codigo_curso' => '', 'intensidad_horas' => '',
			'fecha_expedicion' => $hoy, 'fecha_vencimiento' => $s['vigencia'] ? sarp_mas_meses( $hoy, (int) $s['vigencia'] ) : '',
			'ciudad' => $s['ciudad'], 'tipo_formacion' => sarp_tipo_por_texto( $s['programa'] ), 'departamento' => '', 'municipio' => '', 'empresa' => '', 'nit_empresa' => '', 'arl' => '', 'sector' => '', 'user_id' => 0, 'nota' => null, 'origen' => 'manual',
		);
	}
	$titulo = $id ? 'Certificado ' . $r['codigo'] : 'Nuevo certificado';
	sarp_p_titulo( $titulo, '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=sar-certificados' ) ) . '">← Certificados</a>' );
	$campos = sarp_campos_cert();
	echo '<div class="sarp-cert">';
	echo '<form class="sarp-card sarp-cert__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="sarp-cert-form">';
	wp_nonce_field( 'sarp_cert' );
	echo '<input type="hidden" name="action" value="sarp_cert"><input type="hidden" name="id" value="' . (int) $r['id'] . '">';
	echo '<p class="sarp-cert__estado">Estado: <span class="sarp-estado sarp-estado--' . esc_attr( $r['estado'] ) . '">' . esc_html( sarp_estados_cert()[ $r['estado'] ] ?? $r['estado'] ) . '</span>';
	if ( ! empty( $r['user_id'] ) ) {
		$u = get_userdata( (int) $r['user_id'] );
		echo ' · Estudiante del campus: <a href="' . esc_url( admin_url( 'admin.php?page=sar-estudiantes&ver=' . (int) $r['user_id'] ) ) . '">' . esc_html( $u ? $u->display_name : '#' . $r['user_id'] ) . '</a>' . ( null !== $r['nota'] ? ' · Nota final ' . (int) $r['nota'] . '%' : '' );
	}
	echo '</p>';
	$falta = sarp_cert_faltantes( $r );
	if ( $falta && 'anulado' !== $r['estado'] ) {
		echo '<div class="notice notice-warning inline sarp-faltan"><p><b>Faltan datos en la inscripción:</b> ' . esc_html( implode( ', ', $falta ) ) . '. Complételos aquí antes de aprobar (los campos vacíos están marcados en rojo).</p></div>';
	}
	if ( ! empty( $r['user_id'] ) && ! empty( $r['curso_id'] ) && in_array( $r['estado'], array( 'en_curso', 'pendiente' ), true ) ) {
		$ed  = sarp_cert_editados( $r );
		$lab = array();
		foreach ( $ed as $k ) {
			$lab[] = $campos[ $k ][0] ?? $k;
		}
		echo '<p class="description sarp-auto">Los datos se tomaron automáticamente de la inscripción del estudiante y se actualizan si cambian su cuenta o su empresa. Lo que usted edite aquí se conserva' . ( $lab ? ' (editado a mano: <b>' . esc_html( implode( ', ', $lab ) ) . '</b>)' : '' ) . '.</p>';
	}
	echo '<p class="description">Solo se editan los datos que van en los recuadros amarillos del formato institucional. El diseño, los logos, las firmas y los textos fijos no cambian.</p>';
	$grupos = array(
		'Radicado MinTrabajo y lugar' => array( 'tipo_formacion', 'departamento', 'mintrabajo', 'ciudad' ),
		'Estudiante'        => array( 'nombre_completo', 'tipo_documento', 'numero_documento' ),
		'Formación'         => array( 'programa', 'curso', 'codigo_curso', 'intensidad_horas', 'fecha_expedicion', 'fecha_vencimiento' ),
		'Empresa'           => array( 'empresa', 'nit_empresa', 'arl', 'sector' ),
		'Verificación'      => array( 'codigo' ),
	);
	foreach ( $grupos as $g => $ks ) {
		echo '<fieldset class="sarp-grupo"><legend>' . esc_html( $g ) . '</legend>';
		foreach ( $ks as $k ) {
			$lab = $campos[ $k ][0];
			$val = (string) ( $r[ $k ] ?? '' );
			if ( 'tipo_formacion' === $k ) {
				if ( empty( $val ) ) {
					$val = sarp_tipo_por_texto( ( $r['programa'] ?? '' ) . ' ' . ( $r['curso'] ?? '' ) );
				}
				echo '<p><label for="c-tipo_formacion">' . esc_html( $lab ) . '</label><select id="c-tipo_formacion" name="c[tipo_formacion]" data-campo="tipo_formacion">';
				foreach ( sarp_tipos_formacion() as $tk => $tv ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $tk ), selected( $val, $tk, false ), esc_html( $tv ) );
				}
				echo '</select></p>';
				continue;
			}
			if ( 'departamento' === $k ) {
				echo '<p class="sarp-ubicacion"><label>Departamento y municipio donde se realiza la formación</label>' . sarp_html_ubicacion( 'c[departamento]', 'c[municipio]', (string) ( $r['departamento'] ?? '' ), (string) ( $r['municipio'] ?? '' ), false, 'data-campo="departamento"' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
				$eleg = 0 === strpos( (string) ( $r['resolucion'] ?? '' ), 'm:' ) ? substr( $r['resolucion'], 2 ) : '';
				echo '<p><label for="c-resolucion">Resolución MinTrabajo</label><select id="c-resolucion" name="c[resolucion_elegida]" data-campo="resolucion"><option value="">Automática (según curso, área o tipo)</option>';
				foreach ( sarp_resoluciones() as $rk => $rv ) {
					if ( $rv['activa'] || $rk === $eleg ) {
						printf( '<option value="%s" %s>%s</option>', esc_attr( $rk ), selected( $eleg, $rk, false ), esc_html( $rv['nombre'] ) );
					}
				}
				echo '</select><small class="description">Déjela en «Automática» o elija una para aplicarla a mano. Se administran en Campus SAR › Resoluciones.</small></p>';
				echo '<div class="sarp-radicado" id="sarp-radicado" aria-live="polite"></div>';
				continue;
			}
			if ( 'tipo_documento' === $k ) {
				echo '<p><label for="c-' . esc_attr( $k ) . '">' . esc_html( $lab ) . '</label><select id="c-tipo_documento" name="c[tipo_documento]" data-campo="tipo_documento">';
				foreach ( sarp_tipos_documento() as $tk => $tv ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $tk ), selected( $val, $tk, false ), esc_html( $tk . ' · ' . $tv ) );
				}
				echo '</select></p>';
				continue;
			}
			$tipo = in_array( $k, array( 'fecha_expedicion', 'fecha_vencimiento' ), true ) ? 'date' : 'text';
			$vacio = isset( $falta[ $k ] ) && 'anulado' !== $r['estado'];
			printf( '<p%7$s><label for="c-%1$s">%2$s%8$s</label><input type="%3$s" id="c-%1$s" name="c[%1$s]" value="%4$s" maxlength="%5$d" data-campo="%1$s" %6$s></p>',
				esc_attr( $k ), esc_html( $lab ), esc_attr( $tipo ), esc_attr( $val ), (int) $campos[ $k ][1],
				in_array( $k, array( 'nombre_completo', 'numero_documento', 'curso', 'fecha_expedicion', 'codigo' ), true ) ? 'required' : '',
				$vacio ? ' class="sarp-falta"' : '', $vacio ? ' <span class="sarp-falta__txt">· falta en la inscripción</span>' : '' );
		}
		echo '</fieldset>';
	}
	echo '<div class="sarp-cert__acciones">';
	echo '<button class="button button-primary button-hero" name="decision" value="aprobar">' . ( 'aprobado' === $r['estado'] ? 'Guardar cambios' : 'Guardar y aprobar' ) . '</button> ';
	if ( 'aprobado' !== $r['estado'] ) {
		echo '<button class="button button-hero" name="decision" value="guardar">Guardar sin aprobar</button> ';
	}
	echo '<button type="button" class="button button-hero" id="sarp-cert-pdf">Descargar PDF</button>';
	if ( ! empty( $r['user_id'] ) && ! empty( $r['curso_id'] ) && in_array( $r['estado'], array( 'en_curso', 'pendiente' ), true ) && sarp_cert_editados( $r ) ) {
		echo ' <button class="button-link" name="decision" value="resincronizar" formnovalidate onclick="return confirm(\'¿Descartar lo editado a mano y volver a tomar los datos de la inscripción?\')">Volver a tomar los datos de la inscripción</button>';
	}
	if ( $r['id'] && 'anulado' !== $r['estado'] ) {
		echo ' <button class="button-link sarp-peligro" name="decision" value="anular" onclick="return confirm(\'¿Anular este certificado? Dejará de ser descargable y la verificación por QR dirá que no es válido.\')">Anular</button>';
	}
	if ( $r['id'] && 'anulado' === $r['estado'] && current_user_can( SARP_CAP_ADMIN ) ) {
		echo ' <a class="button button-small sarp-peligro" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sarp_cert_borrar&id=' . (int) $r['id'] ), 'sarp_cert_borrar_' . (int) $r['id'] ) ) . '" onclick="return confirm(\'¿Eliminar definitivamente este certificado anulado?\')">Eliminar</a>';
	}
	echo '</div><p class="description">Al aprobar, el estudiante puede descargarlo desde el campus y el código QR lo verifica en ' . esc_html( sarp_url_verificar() ) . '.</p></form>';
	echo '<div class="sarp-card sarp-cert__prev"><h2>Vista previa</h2><div class="sarp-prev-marco"><iframe id="sarp-cert-prev" title="Vista previa del certificado"></iframe></div><p class="description">Se actualiza mientras escribe. El código QR abre la verificación de este certificado.</p></div>';
	echo '</div></div>';
}

add_action( 'admin_post_sarp_cert', function () {
	sarp_exigir( 'sarp_cert' );
	$id  = absint( $_POST['id'] ?? 0 );
	$in  = isset( $_POST['c'] ) && is_array( $_POST['c'] ) ? wp_unslash( $_POST['c'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$res = sarp_guardar_certificado( $id, $in, sanitize_key( $_POST['decision'] ?? 'guardar' ) );
	if ( is_wp_error( $res ) ) {
		sarp_admin_volver( 'sar-certificados', ( $id ? array( 'editar' => $id ) : array( 'nuevo' => 1 ) ) + array( 'err' => $res->get_error_message() ) );
	}
	sarp_admin_volver( 'sar-certificados', array( 'editar' => $res['id'], 'msg' => $res['msg'] ) );
} );

/** Elimina un certificado anulado (uno aprobado primero se anula, para no borrar por error uno verificable). */
add_action( 'admin_post_sarp_cert_borrar', function () {
	global $wpdb;
	$id = absint( $_GET['id'] ?? 0 );
	sarp_exigir( 'sarp_cert_borrar_' . $id );
	$ok = current_user_can( SARP_CAP_ADMIN ) ? $wpdb->delete( sarp_t( 'diplomas' ), array( 'id' => $id, 'estado' => 'anulado' ) ) : 0;
	sarp_admin_volver( 'sar-certificados', $ok ? array( 'msg' => 'Certificado eliminado.' ) : array( 'err' => 'Solo se eliminan certificados anulados. Anúlelo primero.' ) );
} );

/**
 * Guarda, aprueba o anula un certificado (lo usan el panel y la app del administrador).
 * $decision: guardar | aprobar | anular. Devuelve array( id, msg, estado ) o WP_Error.
 */
function sarp_guardar_certificado( $id, array $in, $decision = 'guardar' ) {
	global $wpdb;
	$t   = sarp_t( 'diplomas' );
	$id  = absint( $id );
	$ant = $id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id=%d", $id ) ) : null; // phpcs:ignore
	if ( $id && ! $ant ) {
		return new WP_Error( 'no_existe', 'El certificado no existe.' );
	}
	if ( 'anular' === $decision ) {
		if ( ! $ant ) {
			return new WP_Error( 'no_existe', 'El certificado no existe.' );
		}
		$wpdb->update( $t, array( 'estado' => 'anulado' ), array( 'id' => $id ) );
		return array( 'id' => $id, 'msg' => 'Certificado anulado.', 'estado' => 'anulado' );
	}
	if ( 'resincronizar' === $decision ) {
		// Descarta las ediciones manuales y vuelve a tomar los datos de la inscripción del estudiante.
		if ( ! $ant || ! $ant->user_id || ! $ant->curso_id || ! in_array( $ant->estado, array( 'en_curso', 'pendiente' ), true ) ) {
			return new WP_Error( 'no_aplica', 'Solo se pueden volver a tomar los datos de un certificado del campus que aún no está aprobado.' );
		}
		$wpdb->update( $t, array( 'editados' => '' ), array( 'id' => $id ) );
		$m = sarp_matricula( (int) $ant->user_id, (int) $ant->curso_id );
		sarp_cert_de_inscripcion( (int) $ant->user_id, (int) $ant->curso_id, $m ? (int) $m->empresa_id : 0 );
		return array( 'id' => $id, 'msg' => 'Se volvieron a tomar los datos de la inscripción.', 'estado' => $ant->estado );
	}
	$d = array();
	foreach ( sarp_campos_cert() as $k => $c ) {
		$d[ $k ] = sarp_txt( $in[ $k ] ?? '', $c[1] );
	}
	$d['tipo_documento']    = isset( sarp_tipos_documento()[ $d['tipo_documento'] ] ) ? $d['tipo_documento'] : 'CC';
	$d['numero_documento']  = sarp_doc( $d['numero_documento'] );
	$d['codigo']            = sarp_codigo_limpio( $d['codigo'] );
	$d['fecha_expedicion']  = sarp_fecha( $d['fecha_expedicion'] );
	$d['fecha_vencimiento'] = sarp_fecha( $d['fecha_vencimiento'] ) ? sarp_fecha( $d['fecha_vencimiento'] ) : null;
	if ( ! $d['codigo'] && ! $ant ) {
		$d['codigo'] = sarp_nuevo_codigo();
	}
	if ( ! $d['nombre_completo'] || ! $d['numero_documento'] || ! $d['curso'] || ! $d['fecha_expedicion'] || ! $d['codigo'] ) {
		return new WP_Error( 'faltan', 'Faltan datos obligatorios: nombre, documento, curso, fecha de activación y código.' );
	}
	if ( $d['fecha_vencimiento'] && $d['fecha_vencimiento'] < $d['fecha_expedicion'] ) {
		return new WP_Error( 'fechas', 'La fecha de vencimiento es anterior a la de activación.' );
	}
	// Resolución elegida a mano en el formulario (vacío = automática); si no viene, se conserva la guardada.
	if ( isset( $in['resolucion_elegida'] ) ) {
		$d['resolucion_elegida'] = sanitize_key( $in['resolucion_elegida'] );
	} elseif ( $ant ) {
		$d['resolucion'] = (string) $ant->resolucion;
	}
	$ok = sarp_aplicar_resolucion( $d );
	if ( is_wp_error( $ok ) ) {
		return $ok;
	}
	$otro = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE codigo=%s AND id<>%d", $d['codigo'], $id ) ); // phpcs:ignore
	if ( $otro ) {
		return new WP_Error( 'codigo', 'Ya existe otro certificado con el código ' . $d['codigo'] . '.' );
	}
	if ( 'aprobar' === $decision ) {
		$d['estado'] = 'aprobado';
		if ( ! $ant || 'aprobado' !== $ant->estado ) {
			$d['aprobado_por'] = get_current_user_id();
			$d['aprobado_en']  = current_time( 'mysql' );
		}
	} elseif ( ! $ant ) {
		$d['estado'] = 'pendiente';
	}
	if ( isset( $in['correo'] ) && is_email( $in['correo'] ) ) {
		$d['correo'] = sanitize_email( $in['correo'] );
	}
	// Campos cambiados a mano: la sincronización con la inscripción ya no los sobrescribe.
	if ( $ant ) {
		$editados = sarp_cert_editados( $ant );
		foreach ( array( 'tipo_formacion', 'departamento', 'municipio', 'tipo_documento', 'numero_documento', 'nombre_completo', 'programa', 'curso', 'codigo_curso', 'intensidad_horas', 'empresa', 'nit_empresa', 'arl', 'sector', 'fecha_expedicion', 'fecha_vencimiento' ) as $k ) {
			if ( array_key_exists( $k, $d ) && (string) $d[ $k ] !== (string) $ant->$k && ! in_array( $k, $editados, true ) ) {
				$editados[] = $k;
			}
		}
		$d['editados']    = implode( ',', $editados );
		$d['actualizado'] = current_time( 'mysql' );
	}
	if ( $ant ) {
		if ( false === $wpdb->update( $t, $d, array( 'id' => $id ) ) ) {
			return new WP_Error( 'bd', 'No se pudo guardar en la base de datos.' );
		}
	} else {
		if ( false === $wpdb->insert( $t, $d + array( 'origen' => sarp_txt( $in['origen'] ?? 'manual', 20 ) ?: 'manual', 'creado' => current_time( 'mysql' ), 'creado_por' => get_current_user_id() ) ) ) {
			return new WP_Error( 'bd', 'No se pudo guardar en la base de datos.' );
		}
		$id = (int) $wpdb->insert_id;
	}
	if ( 'aprobar' === $decision && ( ! $ant || 'aprobado' !== $ant->estado ) ) {
		$uid = $ant ? (int) $ant->user_id : 0;
		$u   = $uid ? get_userdata( $uid ) : null;
		if ( $u && is_email( $u->user_email ) ) {
			wp_mail( $u->user_email, 'Su certificado del Instituto SAR está listo', sprintf( "Hola %s:\n\nSu certificado de «%s» fue aprobado. Descárguelo en %s\n\nCódigo de verificación: %s\n%s", $u->display_name, $d['curso'], sarp_url_campus( array( 'vista' => 'certificados' ) ), $d['codigo'], sarp_url_verificar( $d['codigo'] ) ) );
		}
	}
	$estado = $d['estado'] ?? $ant->estado;
	return array( 'id' => $id, 'estado' => $estado, 'msg' => 'aprobar' === $decision ? 'Certificado aprobado: el estudiante ya puede descargarlo.' : 'Certificado guardado.' );
}

/* ---------- Exportar ---------- */
add_action( 'admin_post_sarp_exportar', function () {
	global $wpdb;
	sarp_exigir( 'sarp_exportar' );
	$t    = sarp_t( 'diplomas' );
	$cols = array( 'codigo', 'estado', 'tipo_formacion', 'resolucion', 'mintrabajo', 'departamento', 'municipio', 'tipo_documento', 'numero_documento', 'nombre_completo', 'programa', 'curso', 'codigo_curso', 'intensidad_horas', 'fecha_expedicion', 'fecha_vencimiento', 'ciudad', 'empresa', 'nit_empresa', 'arl', 'sector', 'correo', 'origen', 'creado' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=certificados_' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore -- BOM para que Excel lea las tildes
	fputcsv( $out, $cols, ';' );
	$off = 0;
	do {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT ' . implode( ',', $cols ) . " FROM $t ORDER BY id LIMIT %d, 1000", $off ), ARRAY_N ); // phpcs:ignore
		foreach ( $rows as $r ) {
			// Evita inyección de fórmulas en Excel.
			$r[ array_search( 'departamento', $cols, true ) ] = sarp_depto_nombre( $r[ array_search( 'departamento', $cols, true ) ] );
			$r[ array_search( 'municipio', $cols, true ) ]    = sarp_municipio_nombre( $r[ array_search( 'municipio', $cols, true ) ] );
			fputcsv( $out, array_map( function ( $v ) {
				return preg_match( '/^[=+\-@\t\r]/', (string) $v ) ? "'" . $v : $v;
			}, $r ), ';' );
		}
		$off += 1000;
	} while ( count( $rows ) === 1000 );
	fclose( $out ); // phpcs:ignore
	exit;
} );

/* ---------- Carga masiva (Excel) ---------- */
function sarp_p_carga() {
	sarp_p_titulo( 'Carga masiva de certificados', '<a class="button" href="' . esc_url( SARP_URL . 'datos/plantilla-carga-certificados.xlsx' ) . '">Descargar plantilla de Excel</a>' );
	?>
	<div class="sarp-card">
		<h2>1. Archivo Excel</h2>
		<input type="file" id="sar-xls" accept=".xlsx,.xls,.csv">
		<p class="description">Obligatorias: nombre_completo, numero_documento, curso, fecha_expedicion. Opcionales: codigo, tipo_formacion (alturas, mineria_subterranea, mineria_cielo_abierto u otro; si falta se deduce del curso), departamento y municipio (nombre o código DANE: con ellos se elige solo el radicado MinTrabajo), mintrabajo (solo para cursos sin radicado especial), tipo_documento, programa, codigo_curso, intensidad_horas, fecha_vencimiento, empresa, nit_empresa, arl, sector, correo. Sirve también el archivo de la plataforma anterior: con <code>migracion</code> en la columna origen, las casillas en blanco se guardan en blanco (no se completa el radicado, la ciudad ni el vencimiento).</p>
	</div>
	<div class="sarp-card">
		<h2>2. Revisión</h2>
		<p id="sar-summary">Aún no se ha cargado ningún archivo.</p>
		<div class="sar-tbl"><table class="widefat striped" id="sar-tbl"></table></div>
	</div>
	<div class="sarp-card">
		<h2>3. Guardar</h2>
		<p><label><input type="checkbox" id="sar-aprobar" checked> Guardar como <b>aprobados</b> (verificables y descargables)</label> &nbsp; <label><input type="checkbox" id="sar-upd"> Actualizar los que ya existen (mismo código)</label> &nbsp; <label><input type="checkbox" id="sar-pdf"> Descargar además los PDF en un .zip</label></p>
		<p><button class="button button-primary button-hero" id="sar-gen" disabled>Guardar certificados</button> <span id="sar-status"></span></p>
		<div class="sarp-prev-marco"><iframe id="sar-prev" title="Vista previa del primer certificado"></iframe></div>
	</div>
	</div>
	<?php
}

add_action( 'wp_ajax_sarp_carga', function () {
	check_ajax_referer( 'sarp_carga', 'nonce' );
	if ( ! current_user_can( SARP_CAP ) ) {
		wp_send_json_error( array( 'msg' => 'Sin permiso' ), 403 );
	}
	$rows = json_decode( wp_unslash( $_POST['rows'] ?? '[]' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! is_array( $rows ) || count( $rows ) > 500 ) {
		wp_send_json_error( array( 'msg' => 'Datos inválidos o bloque muy grande' ), 400 );
	}
	wp_send_json_success( sarp_carga_filas( $rows, ! empty( $_POST['aprobar'] ), ! empty( $_POST['actualizar'] ), sanitize_key( wp_unslash( $_POST['lote'] ?? '' ) ) ) );
} );

/** Guarda un bloque de filas de Excel. Lo usan el panel y la app del administrador. */
function sarp_carga_filas( array $rows, $aprobar, $upd, $lote ) {
	global $wpdb;
	$t      = sarp_t( 'diplomas' );
	$estado = $aprobar ? 'aprobado' : 'pendiente';
	$res    = array( 'nuevos' => 0, 'existentes' => 0, 'actualizados' => 0, 'errores' => array() );
	foreach ( $rows as $r ) {
		if ( ! is_array( $r ) ) {
			continue;
		}
		$d    = array();
		$migr = 'migracion' === ( $r['origen'] ?? '' ); // histórico de la plataforma antigua: lo que viene en blanco se queda en blanco
		foreach ( sarp_campos_cert() as $k => $c ) {
			$d[ $k ] = sarp_txt( $r[ $k ] ?? '', $c[1] );
		}
		$d['codigo']            = sarp_codigo_limpio( $d['codigo'] );
		$d['numero_documento']  = sarp_doc( $d['numero_documento'] );
		$d['tipo_documento']    = substr( strtoupper( preg_replace( '/[^A-Za-z]/', '', $d['tipo_documento'] ) ), 0, 5 ) ?: ( $migr ? '' : 'CC' );
		$d['fecha_expedicion']  = sarp_fecha( $d['fecha_expedicion'] );
		$d['fecha_vencimiento'] = sarp_fecha( $d['fecha_vencimiento'] ) ? sarp_fecha( $d['fecha_vencimiento'] ) : null;
		$d['correo']            = sanitize_email( $r['correo'] ?? '' );
		if ( ! $d['codigo'] || ! $d['numero_documento'] || ! $d['nombre_completo'] || ! $d['curso'] || ! $d['fecha_expedicion'] ) {
			$res['errores'][] = ( $d['codigo'] ? $d['codigo'] : $d['numero_documento'] ) . ': faltan datos obligatorios';
			continue;
		}
		// Radicado MinTrabajo: columna «resolucion» (código o nombre) si viene; si no, según curso, área, tipo y departamento.
		$d['resolucion_elegida'] = sarp_resolucion_id_por_texto( $r['resolucion'] ?? '' );
		if ( ! empty( $r['resolucion'] ) && ! $d['resolucion_elegida'] ) {
			$res['errores'][] = ( $d['codigo'] ? $d['codigo'] : $d['numero_documento'] ) . ': no existe la resolución «' . sarp_txt( $r['resolucion'], 60 ) . '»';
			continue;
		}
		$original = $d;
		$ok       = sarp_aplicar_resolucion( $d );
		if ( $migr && ( is_wp_error( $ok ) || '' === $d['resolucion'] || ( ! $original['resolucion_elegida'] && ! $d['departamento'] ) ) ) {
			// Histórico sin resolución ni departamento en el archivo: no se le pone el radicado ni la ciudad por defecto.
			unset( $d['resolucion_elegida'] );
			$d['resolucion'] = '';
			$d['mintrabajo'] = $original['mintrabajo'];
			$d['ciudad']     = $original['ciudad'];
		} elseif ( is_wp_error( $ok ) ) {
			$res['errores'][] = $d['codigo'] . ': ' . $ok->get_error_message();
			continue;
		}
		$id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE codigo=%s", $d['codigo'] ) ); // phpcs:ignore
		if ( $id ) {
			if ( $upd ) {
				false === $wpdb->update( $t, $d, array( 'id' => (int) $id ) ) ? $res['errores'][] = $d['codigo'] . ': error al guardar' : $res['actualizados']++;
			} else {
				$res['existentes']++;
			}
			continue;
		}
		$ok = $wpdb->insert( $t, $d + array(
			'estado'       => $estado,
			'origen'       => $migr ? 'migracion' : 'excel',
			'lote'         => $lote,
			'creado'       => current_time( 'mysql' ),
			'creado_por'   => get_current_user_id(),
			'aprobado_por' => 'aprobado' === $estado ? get_current_user_id() : 0,
			'aprobado_en'  => 'aprobado' === $estado ? current_time( 'mysql' ) : null,
		) );
		false === $ok ? $res['errores'][] = $d['codigo'] . ': error al guardar' : $res['nuevos']++;
	}
	if ( $wpdb->last_error ) {
		$res['db_error'] = $wpdb->last_error;
	}
	return $res;
}
