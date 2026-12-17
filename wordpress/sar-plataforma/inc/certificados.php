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
		'pendiente' => 'Pendiente de aprobación',
		'aprobado'  => 'Aprobado (descargable y verificable)',
		'anulado'   => 'Anulado',
	);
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

/** Al completar el curso se crea el certificado en estado «pendiente», con los datos que ya conoce el campus. */
function sarp_solicitar_certificado( $uid, $curso_id, $matricula, $nota ) {
	global $wpdb;
	$t = sarp_t( 'diplomas' );
	$ya = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE user_id=%d AND curso_id=%d AND estado<>'anulado'", $uid, $curso_id ) ); // phpcs:ignore
	if ( $ya ) {
		return $ya;
	}
	$s    = sarp_ajustes();
	$u    = get_userdata( $uid );
	$meta = sarp_curso_meta( $curso_id );
	$emp  = sarp_empresa( (int) $matricula->empresa_id );
	$emp  = $emp ? $emp : sarp_empresa( (int) get_user_meta( $uid, 'sar_empresa_id', true ) );
	$hoy  = current_time( 'Y-m-d' );
	$vig  = '' !== $meta['vigencia'] ? (int) $meta['vigencia'] : (int) $s['vigencia'];
	$doc  = get_user_meta( $uid, 'sar_documento', true );
	// Lugar de trabajo del estudiante (o de su empresa) y radicado MinTrabajo que le corresponde.
	$lugar = array(
		'tipo_formacion' => $meta['tipo_formacion'],
		'departamento'   => get_user_meta( $uid, 'sar_departamento', true ) ? get_user_meta( $uid, 'sar_departamento', true ) : ( $emp ? $emp->departamento : '' ),
		'municipio'      => get_user_meta( $uid, 'sar_municipio', true ) ? get_user_meta( $uid, 'sar_municipio', true ) : ( $emp ? $emp->municipio : '' ),
		'programa'       => $meta['programa'],
		'curso'          => get_the_title( $curso_id ),
		'curso_id'       => $curso_id,
	);
	if ( is_wp_error( sarp_aplicar_resolucion( $lugar ) ) ) {
		// Sin radicado válido para ese departamento: queda pendiente y el administrador lo corrige al revisar.
		$lugar['mintrabajo'] = $s['mintrabajo'];
		$lugar['ciudad']     = $s['ciudad'];
		$lugar['resolucion'] = '';
	}
	$wpdb->insert( $t, array(
		'codigo'            => sarp_nuevo_codigo(),
		'estado'            => 'pendiente',
		'mintrabajo'        => $lugar['mintrabajo'],
		'tipo_formacion'    => $lugar['tipo_formacion'],
		'resolucion'        => $lugar['resolucion'],
		'departamento'      => (string) $lugar['departamento'],
		'municipio'         => (string) $lugar['municipio'],
		'tipo_documento'    => get_user_meta( $uid, 'sar_tipo_doc', true ) ? get_user_meta( $uid, 'sar_tipo_doc', true ) : 'CC',
		'numero_documento'  => $doc ? $doc : $u->user_login,
		'nombre_completo'   => mb_strtoupper( $u->display_name ),
		'programa'          => $meta['programa'],
		'curso'             => mb_strtoupper( $meta['nombre_cert'] ? $meta['nombre_cert'] : get_the_title( $curso_id ) ),
		'codigo_curso'      => $meta['codigo'],
		'intensidad_horas'  => (string) $meta['horas'],
		'fecha_expedicion'  => $hoy,
		'fecha_vencimiento' => $vig ? sarp_mas_meses( $hoy, $vig ) : null,
		'ciudad'            => $lugar['ciudad'],
		'empresa'           => $emp ? $emp->nombre : get_user_meta( $uid, 'sar_empresa_texto', true ),
		'nit_empresa'       => $emp ? $emp->nit : get_user_meta( $uid, 'sar_nit_texto', true ),
		'arl'               => $emp ? $emp->arl : '',
		'sector'            => $emp ? $emp->sector : '',
		'correo'            => $u->user_email,
		'origen'            => 'campus',
		'user_id'           => $uid,
		'curso_id'          => $curso_id,
		'nota'              => $nota,
		'creado'            => current_time( 'mysql' ),
		'creado_por'        => $uid,
	) );
	$id = (int) $wpdb->insert_id;
	sarp_avisar_admin( 'Certificado por aprobar', sprintf( "%s completó «%s».\nRevise los datos del certificado y apruébelo: %s", $u->display_name, get_the_title( $curso_id ), admin_url( 'admin.php?page=sar-certificados&editar=' . $id ) ) );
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
		. '<form method="get" class="sarc-card sarc-form sarc-buscar sarc-anim" role="search"><label for="sarc-q" class="screen-reader-text">Código o documento</label>'
		. '<input id="sarc-q" name="codigo" value="' . esc_attr( $q ) . '" maxlength="40" required placeholder="Código del certificado o número de documento" autocomplete="off">'
		. '<button class="sarc-btn sarc-btn--primario" type="submit">Verificar</button></form>';
	if ( strlen( $q ) < 4 ) {
		return $out . '</div>';
	}
	// Límite por conexión para impedir que se recorra toda la base de datos.
	if ( ! sarp_limite( 'verificar_' . sarp_ip(), 60, HOUR_IN_SECONDS ) ) {
		return $out . '<div class="sarc-aviso sarc-aviso--error">Demasiadas consultas desde esta conexión. Intente de nuevo en una hora.</div></div>';
	}
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'diplomas' ) . " WHERE estado='aprobado' AND (codigo=%s OR numero_documento=%s) ORDER BY fecha_expedicion DESC LIMIT 30", strtoupper( $q ), $q ) ); // phpcs:ignore
	if ( ! $rows ) {
		return $out . '<div class="sarc-resultado-v is-mal sarc-anim"><div class="sarc-resultado-v__icono">✕</div><div><h2>No se encontró un certificado válido</h2><p>No hay ningún certificado aprobado con el dato «' . esc_html( $q ) . '». Revise el código o comuníquese con el Instituto SAR.</p></div></div></div>';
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
	return $out . '</div>';
}
