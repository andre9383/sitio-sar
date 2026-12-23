<?php
/**
 * Certificados: solicitud automática al terminar un curso, código de verificación y consulta pública.
 *
 * El certificado es el formato institucional oficial (assets/fondo-certificado.jpg) sin ningún cambio de diseño.
 * Solo se escriben los campos de los recuadros amarillos, que el administrador diligencia o corrige a mano:
 * código MINTRABAJO, nombre, documento, programa, curso / código / horas, fecha de activación, vence,
 * empresa, NIT, ARL, sector y código del certificado (con su QR de verificación).
 */

defined( 'ABSPATH' ) || exit;

function sarp_estados_cert() {
	return array(
		'en_curso'  => 'En curso (datos tomados de la inscripción)',
		'pendiente' => 'Pendiente de aprobación',
		'aprobado'  => 'Aprobado (descargable y verificable)',
		'anulado'   => 'Anulado',
	);
}

function sarp_estado_cert_corto( $k ) {
	$m = array( 'en_curso' => 'En curso', 'pendiente' => 'Pendiente', 'aprobado' => 'Aprobado', 'anulado' => 'Anulado' );
	return $m[ $k ] ?? $k;
}

/** Siguiente código consecutivo con el prefijo (formato de la plataforma anterior: SAR9342). */
function sarp_nuevo_codigo() {
	global $wpdb;
	$pref = sarp_ajustes()['pref'];
	$t    = sarp_t( 'diplomas' );
	$max  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(CAST(SUBSTRING(codigo, %d) AS UNSIGNED)) FROM $t WHERE codigo REGEXP %s", strlen( $pref ) + 1, '^' . preg_quote( $pref, '/' ) . '[0-9]+$' ) ); // phpcs:ignore
	$n    = max( $max + 1, 10000 );
	do {
		$cod = $pref . $n;
		$n++;
	} while ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE codigo=%s", $cod ) ) ); // phpcs:ignore
	return $cod;
}

function sarp_mas_meses( $ymd, $meses ) {
	$d = new DateTime( $ymd );
	$dia = (int) $d->format( 'd' );
	$d->modify( 'first day of this month' )->modify( '+' . (int) $meses . ' months' );
	$d->setDate( (int) $d->format( 'Y' ), (int) $d->format( 'm' ), min( $dia, (int) $d->format( 't' ) ) );
	return $d->format( 'Y-m-d' );
}

/* ---------- Certificado automático desde la inscripción ---------- */

/** Campos que el certificado toma de la inscripción y que deben quedar diligenciados (se marcan si faltan). */
function sarp_cert_campos_clave() {
	return array(
		'nombre_completo'  => 'Nombre',
		'numero_documento' => 'Documento',
		'curso'            => 'Curso',
		'empresa'          => 'Empresa',
		'nit_empresa'      => 'NIT',
		'arl'              => 'ARL',
		'sector'           => 'Sector',
	);
}

/** Etiquetas de los campos clave que están vacíos en un certificado (fila de la base de datos o arreglo). */
function sarp_cert_faltantes( $r ) {
	$r   = (array) $r;
	$out = array();
	foreach ( sarp_cert_campos_clave() as $k => $lab ) {
		if ( '' === trim( (string) ( $r[ $k ] ?? '' ) ) ) {
			$out[ $k ] = $lab;
		}
	}
	return $out;
}

/** Campos que el administrador cambió a mano: la sincronización automática nunca los sobrescribe. */
function sarp_cert_editados( $r ) {
	$r = (array) $r;
	return array_values( array_filter( explode( ',', (string) ( $r['editados'] ?? '' ) ) ) );
}

/**
 * Datos del certificado tal como salen de la inscripción: cuenta del estudiante, curso y empresa de la matrícula
 * (o la del estudiante). No se inventa nada: un dato que no está en la inscripción queda vacío.
 */
function sarp_cert_datos_inscripcion( $uid, $curso_id, $empresa_id = 0 ) {
	$u    = get_userdata( $uid );
	$meta = sarp_curso_meta( $curso_id );
	$emp  = $empresa_id ? sarp_empresa( (int) $empresa_id ) : null;
	$emp  = $emp ? $emp : sarp_empresa( (int) get_user_meta( $uid, 'sar_empresa_id', true ) );
	$doc  = get_user_meta( $uid, 'sar_documento', true );
	$tipo = get_user_meta( $uid, 'sar_tipo_doc', true );
	$dep  = get_user_meta( $uid, 'sar_departamento', true );
	$mun  = get_user_meta( $uid, 'sar_municipio', true );
	return array(
		'tipo_formacion'   => $meta['tipo_formacion'],
		'departamento'     => (string) ( $dep ? $dep : ( $emp ? $emp->departamento : '' ) ),
		'municipio'        => (string) ( $dep ? $mun : ( $emp ? $emp->municipio : '' ) ),
		'tipo_documento'   => $tipo ? $tipo : 'CC',
		'numero_documento' => (string) ( $doc ? $doc : $u->user_login ),
		'nombre_completo'  => mb_strtoupper( trim( (string) $u->display_name ) ),
		'programa'         => $meta['programa'],
		'curso'            => mb_strtoupper( $meta['nombre_cert'] ? $meta['nombre_cert'] : get_the_title( $curso_id ) ),
		'codigo_curso'     => (string) $meta['codigo'],
		'intensidad_horas' => (string) $meta['horas'],
		'empresa'          => (string) ( $emp ? $emp->nombre : get_user_meta( $uid, 'sar_empresa_texto', true ) ),
		'nit_empresa'      => (string) ( $emp ? $emp->nit : get_user_meta( $uid, 'sar_nit_texto', true ) ),
		'arl'              => (string) ( $emp ? $emp->arl : '' ),
		'sector'           => (string) ( $emp ? $emp->sector : '' ),
		'correo'           => (string) $u->user_email,
	);
}

/** Certificado vigente (no anulado) de un estudiante para un curso, si existe. */
function sarp_cert_de( $uid, $curso_id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'diplomas' ) . " WHERE user_id=%d AND curso_id=%d AND estado<>'anulado' ORDER BY id DESC LIMIT 1", $uid, $curso_id ) ); // phpcs:ignore
}

/**
 * Crea o actualiza el certificado de una inscripción. Se llama al matricular (queda «en curso»), al cambiar los
 * datos del estudiante o de su empresa y al terminar el curso ($fin = array( 'nota' => n ): pasa a «pendiente»).
 * Nunca crea un segundo certificado para el mismo estudiante y curso, no toca los certificados ya aprobados
 * y respeta los campos que el administrador editó a mano. Devuelve el ID del certificado (o 0).
 */
function sarp_cert_de_inscripcion( $uid, $curso_id, $empresa_id = 0, $fin = null ) {
	global $wpdb;
	$uid      = (int) $uid;
	$curso_id = (int) $curso_id;
	if ( ! $uid || 'sar_curso' !== get_post_type( $curso_id ) || ! get_userdata( $uid ) ) {
		return 0;
	}
	$t   = sarp_t( 'diplomas' );
	$s   = sarp_ajustes();
	$ant = sarp_cert_de( $uid, $curso_id );
	if ( $ant && ! in_array( $ant->estado, array( 'en_curso', 'pendiente' ), true ) ) {
		return (int) $ant->id; // ya aprobado: se expidió con esos datos y solo el administrador lo cambia
	}
	$auto     = sarp_cert_datos_inscripcion( $uid, $curso_id, $empresa_id );
	$editados = $ant ? sarp_cert_editados( $ant ) : array();
	$d        = array();
	foreach ( $auto as $k => $v ) {
		$d[ $k ] = ( $ant && in_array( $k, $editados, true ) ) ? (string) $ant->$k : $v;
	}
	// Fechas: provisionales al inscribir; al terminar el curso pasan a la fecha de terminación.
	$meta = sarp_curso_meta( $curso_id );
	$vig  = '' !== $meta['vigencia'] ? (int) $meta['vigencia'] : (int) $s['vigencia'];
	$hoy  = current_time( 'Y-m-d' );
	if ( ! $ant || ( $fin && ! in_array( 'fecha_expedicion', $editados, true ) ) ) {
		$d['fecha_expedicion'] = $hoy;
	}
	if ( ! $ant || ( $fin && ! in_array( 'fecha_vencimiento', $editados, true ) ) ) {
		$d['fecha_vencimiento'] = $vig ? sarp_mas_meses( $d['fecha_expedicion'] ?? $hoy, $vig ) : null;
	}
	// Radicado MinTrabajo según el curso y el lugar de trabajo (se conserva la resolución elegida a mano).
	$d['curso_id']   = $curso_id;
	$d['resolucion'] = $ant ? (string) $ant->resolucion : '';
	if ( is_wp_error( sarp_aplicar_resolucion( $d ) ) ) {
		$d['mintrabajo'] = $ant && $ant->mintrabajo ? $ant->mintrabajo : $s['mintrabajo'];
		$d['ciudad']     = $ant && $ant->ciudad ? $ant->ciudad : $s['ciudad'];
		$d['resolucion'] = '';
	}
	unset( $d['curso_id'] );
	$d['actualizado'] = current_time( 'mysql' );
	if ( $fin ) {
		$d['estado'] = 'pendiente';
		$d['nota']   = isset( $fin['nota'] ) && null !== $fin['nota'] ? (int) $fin['nota'] : null;
	}
	if ( $ant ) {
		$wpdb->update( $t, $d, array( 'id' => (int) $ant->id ) );
		$id = (int) $ant->id;
	} else {
		$wpdb->insert( $t, $d + array(
			'codigo'     => sarp_nuevo_codigo(),
			'estado'     => $fin ? 'pendiente' : 'en_curso',
			'origen'     => 'campus',
			'user_id'    => $uid,
			'curso_id'   => $curso_id,
			'creado'     => current_time( 'mysql' ),
			'creado_por' => get_current_user_id() ? get_current_user_id() : $uid,
		) );
		$id = (int) $wpdb->insert_id;
	}
	return $id;
}

/** Vuelve a tomar los datos de la inscripción en los certificados abiertos de un estudiante. */
function sarp_cert_sincronizar_usuario( $uid, $empresa_de_la_cuenta = false ) {
	global $wpdb;
	$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT curso_id FROM ' . sarp_t( 'diplomas' ) . " WHERE user_id=%d AND curso_id>0 AND estado IN ('en_curso','pendiente')", $uid ) ); // phpcs:ignore
	foreach ( $ids as $c ) {
		$m = sarp_matricula( $uid, (int) $c );
		$e = $empresa_de_la_cuenta ? (int) get_user_meta( $uid, 'sar_empresa_id', true ) : 0;
		sarp_cert_de_inscripcion( $uid, (int) $c, $e ? $e : ( $m ? (int) $m->empresa_id : 0 ) );
	}
}

/** Igual, para todos los trabajadores de una empresa (al editar su NIT, ARL o sector). */
function sarp_cert_sincronizar_empresa( $empresa_id ) {
	global $wpdb;
	$uids = $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key='sar_empresa_id' AND meta_value=%s", (string) (int) $empresa_id ) );
	$uids = array_merge( $uids, $wpdb->get_col( $wpdb->prepare( 'SELECT user_id FROM ' . sarp_t( 'matriculas' ) . ' WHERE empresa_id=%d', $empresa_id ) ) ); // phpcs:ignore
	foreach ( array_unique( array_map( 'intval', $uids ) ) as $uid ) {
		sarp_cert_sincronizar_usuario( $uid );
	}
}

/** Al completar el curso el certificado (creado al inscribirse) pasa a «pendiente» para que el administrador lo apruebe. */
function sarp_solicitar_certificado( $uid, $curso_id, $matricula, $nota ) {
	$id = sarp_cert_de_inscripcion( $uid, $curso_id, (int) $matricula->empresa_id, array( 'nota' => $nota ) );
	$r  = $id ? sarp_cert_de( $uid, $curso_id ) : null;
	if ( $r && 'pendiente' === $r->estado ) {
		$u = get_userdata( $uid );
		sarp_avisar_admin( 'Certificado por aprobar', sprintf( "%s completó «%s».\nRevise los datos del certificado y apruébelo: %s", $u ? $u->display_name : '#' . $uid, get_the_title( $curso_id ), admin_url( 'admin.php?page=sar-certificados&editar=' . $id ) ) );
	}
	return $id;
}

/** Datos que necesita el generador del PDF (solo de certificados aprobados). */
function sarp_cert_publico( $r ) {
	$r = (array) $r;
	return array_intersect_key( $r, array_flip( array( 'codigo', 'mintrabajo', 'tipo_documento', 'numero_documento', 'nombre_completo', 'programa', 'curso', 'codigo_curso', 'intensidad_horas', 'fecha_expedicion', 'fecha_vencimiento', 'ciudad', 'empresa', 'nit_empresa', 'arl', 'sector' ) ) );
}

/* ---------- Consulta pública: [sar_verificar_certificado] (y el nombre anterior [sar_verificar_diploma]) ---------- */
add_shortcode( 'sar_verificar_certificado', 'sarp_verificar' );
add_shortcode( 'sar_verificar_diploma', 'sarp_verificar' );
function sarp_verificar() {
	// phpcs:disable WordPress.Security.NonceVerification -- consulta pública de solo lectura
	$q = '';
	foreach ( array( 'codigo', 'diploma', 'c' ) as $k ) {
		if ( ! empty( $_GET[ $k ] ) ) {
			$q = preg_replace( '/[^A-Za-z0-9\-]/', '', sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) );
			break;
		}
	}
	// phpcs:enable
	$q   = substr( $q, 0, 40 );
	$out = '<div class="sarc sarc-verificar"><div class="sarc-head sarc-anim"><span class="sarc-eyebrow">Verificación en línea</span><h1>Verificar un certificado</h1><p>Escanee el código QR del certificado o escriba el código (por ejemplo SAR9342) o el número de documento.</p></div>'
		. '<div class="sarc-verificar__grid"><div class="sarc-verificar__principal">'
		. '<form method="get" class="sarc-card sarc-form sarc-buscar sarc-anim" role="search"><label for="sarc-q" class="screen-reader-text">Código o documento</label>'
		. '<input id="sarc-q" name="codigo" value="' . esc_attr( $q ) . '" maxlength="40" required placeholder="Código del certificado o número de documento" autocomplete="off">'
		. '<button class="sarc-btn sarc-btn--primario" type="submit">Verificar</button></form>';
	if ( strlen( $q ) < 4 ) {
		return $out . '</div>' . sarp_enlaces_ministerios_html() . '</div>' . sarp_ayuda_verificar() . '</div>';
	}
	// Límite por conexión para impedir que se recorra toda la base de datos.
	if ( ! sarp_limite( 'verificar_' . sarp_ip(), 60, HOUR_IN_SECONDS ) ) {
		return $out . '<div class="sarc-aviso sarc-aviso--error">Demasiadas consultas desde esta conexión. Intente de nuevo en una hora.</div></div>' . sarp_enlaces_ministerios_html() . '</div>' . sarp_ayuda_verificar() . '</div>';
	}
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'diplomas' ) . " WHERE estado='aprobado' AND (codigo=%s OR numero_documento=%s) ORDER BY fecha_expedicion DESC LIMIT 30", strtoupper( $q ), $q ) ); // phpcs:ignore
	if ( ! $rows ) {
		return $out . '<div class="sarc-resultado-v is-mal sarc-anim"><div class="sarc-resultado-v__icono">✕</div><div><h2>No se encontró un certificado válido</h2><p>No hay ningún certificado aprobado con el dato «' . esc_html( $q ) . '». Revise el código o comuníquese con el Instituto SAR.</p></div></div></div>' . sarp_enlaces_ministerios_html() . '</div>' . sarp_ayuda_verificar() . '</div>';
	}
	$hoy  = current_time( 'Y-m-d' );
	$inst = sarp_ajustes()['inst'];
	foreach ( $rows as $r ) {
		$vigente = ! $r->fecha_vencimiento || $r->fecha_vencimiento >= $hoy;
		// Documento parcialmente oculto (Ley 1581 de 2012).
		$doc  = strlen( $r->numero_documento ) > 4 ? str_repeat( '•', strlen( $r->numero_documento ) - 4 ) . substr( $r->numero_documento, -4 ) : $r->numero_documento;
		$out .= '<article class="sarc-resultado-v ' . ( $vigente ? 'is-ok' : 'is-vencido' ) . ' sarc-anim"><div class="sarc-resultado-v__icono">' . ( $vigente ? '✓' : '!' ) . '</div><div class="sarc-resultado-v__txt">'
			. '<p class="sarc-eyebrow">' . ( $vigente ? 'Certificado válido y vigente' : 'Certificado auténtico · vencido' ) . '</p>'
			. '<h2>' . esc_html( $r->nombre_completo ) . '</h2>'
			. '<dl class="sarc-datos sarc-datos--2">'
			. '<dt>Documento</dt><dd>' . esc_html( $r->tipo_documento . ' ' . $doc ) . '</dd>'
			. '<dt>Curso</dt><dd>' . esc_html( trim( $r->curso . ' ' . $r->codigo_curso ) ) . ( $r->intensidad_horas ? ' · ' . esc_html( $r->intensidad_horas ) . ' horas' : '' ) . '</dd>'
			. ( $r->programa ? '<dt>Programa</dt><dd>' . esc_html( $r->programa ) . '</dd>' : '' )
			. '<dt>Activación</dt><dd>' . esc_html( sarp_dmy( $r->fecha_expedicion ) ) . '</dd>'
			. '<dt>Vence</dt><dd>' . esc_html( $r->fecha_vencimiento ? sarp_dmy( $r->fecha_vencimiento ) : '—' ) . '</dd>'
			. ( $r->empresa ? '<dt>Empresa</dt><dd>' . esc_html( $r->empresa ) . '</dd>' : '' )
			. '<dt>Código</dt><dd><code>' . esc_html( $r->codigo ) . '</code></dd>'
			. '</dl><p class="sarc-mini">Expedido por ' . esc_html( $inst ) . '.</p></div></article>';
	}
	return $out . '</div>' . sarp_enlaces_ministerios_html() . '</div>' . sarp_ayuda_verificar() . '</div>';
}

/** «¿Cómo verificar?» y las tres tarjetas de ayuda, debajo de la consulta. */
function sarp_ayuda_verificar() {
	return '<div class="sarc-ayuda"><section class="sarc-card sarc-ayuda__pasos sarc-anim"><h2>¿Cómo verificar?</h2><ol>'
		. '<li><span>Escanee el código QR impreso en el certificado con la cámara del celular.</span></li><li><span>O escriba el código que aparece junto a «CÓDIGO:» (por ejemplo SAR10000) o el número de documento.</span></li><li><span>Verá el nombre, el curso, las fechas y si el certificado sigue vigente.</span></li>'
		. '</ol><p class="sarc-mini">Solo aparecen los certificados aprobados por el Instituto. El número de documento se muestra parcialmente oculto.</p></section>'
		. '<article class="sarc-card sarc-anim"><h2>Código QR</h2><p>Cada certificado trae un QR que abre esta página con su código y muestra si es válido.</p></article>'
		. '<article class="sarc-card sarc-anim"><h2>Estudiantes</h2><p>Ingresan al campus y descargan su PDF en «Mis certificados» cuando el Instituto lo aprueba.</p><p><a href="' . esc_url( sarp_url_campus() ) . '">Ingresar al campus →</a></p></article>'
		. '<article class="sarc-card sarc-anim"><h2>Administradores</h2><p>Con su usuario entran por el mismo campus al panel para crear, modificar, aprobar o anular certificados y diplomas.</p><p><a href="' . esc_url( sarp_url_campus() ) . '">Ingresar al panel →</a></p></article></div>';
}

/* ---------- Consultas oficiales de los ministerios, al costado de la verificación ---------- */
/** Enlaces externos (se pueden cambiar con el filtro «sarp_enlaces_ministerios»). */
function sarp_enlaces_ministerios() {
	return apply_filters( 'sarp_enlaces_ministerios', array(
		array(
			'entidad' => 'Ministerio de Trabajo',
			'titulo'  => 'Centros de entrenamiento',
			'texto'   => 'Consulte en el Ministerio de Trabajo los centros de entrenamiento autorizados.',
			'url'     => 'https://app2.mintrabajo.gov.co/CentrosEntrenamiento/consulta_ext.aspx',
		),
		array(
			'entidad' => 'Ministerio de Transporte',
			'titulo'  => 'Conductores capacitados (SISCONMP)',
			'texto'   => 'Consulte en el Ministerio de Transporte los conductores capacitados registrados en el SISCONMP.',
			'url'     => 'https://web.mintransporte.gov.co/SISCONMP/Consultas/ConsultaConductoresCapacitados.aspx',
		),
	) );
}

function sarp_enlaces_ministerios_html() {
	$items = '';
	foreach ( sarp_enlaces_ministerios() as $e ) {
		$items .= '<li><a class="sarc-ministerio" href="' . esc_url( $e['url'] ) . '" target="_blank" rel="noopener noreferrer">'
			. '<span class="sarc-ministerio__entidad">' . esc_html( $e['entidad'] ) . '</span>'
			. '<strong>' . esc_html( $e['titulo'] ) . '</strong>'
			. '<span class="sarc-ministerio__texto">' . esc_html( $e['texto'] ) . '</span>'
			. '<span class="sarc-ministerio__ir">Abrir consulta <span aria-hidden="true">↗</span><span class="screen-reader-text"> (se abre en una pestaña nueva)</span></span></a></li>';
	}
	return '<aside class="sarc-card sarc-ministerios sarc-anim" aria-labelledby="sarc-ministerios-t">'
		. '<span class="sarc-eyebrow">Consultas oficiales</span><h2 id="sarc-ministerios-t">Consulte también en los ministerios</h2>'
		. '<ul>' . $items . '</ul>'
		. '<p class="sarc-mini">Son sitios del Gobierno de Colombia; se abren en una pestaña nueva.</p></aside>';
}
