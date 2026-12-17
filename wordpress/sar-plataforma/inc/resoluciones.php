<?php
/**
 * Radicados (resoluciones) del Ministerio del Trabajo y lugares de Colombia.
 *
 * Cada radicado está ligado a un tipo de formación y a los departamentos donde aplica:
 *  - Trabajo en alturas (sede Yopal, Casanare): todo el país.
 *  - Minería subterránea (sede Ubaté): solo Cundinamarca.
 *  - Minería subterránea (sede Socotá): todo Boyacá.
 *  - Minería a cielo abierto (sede Paipa): solo Boyacá.
 * Al diligenciar un certificado, el radicado correcto se elige solo según el tipo de formación y el
 * departamento, y se imprime en el encabezado («MINTRABAJO …») con la sede después de las fechas.
 */

defined( 'ABSPATH' ) || exit;

/** Tipos de formación que tienen radicado propio. */
function sarp_tipos_formacion() {
	return array(
		'alturas'               => 'Trabajo en alturas',
		'mineria_subterranea'   => 'Minería subterránea',
		'mineria_cielo_abierto' => 'Minería a cielo abierto',
		'otro'                  => 'Otro curso (sin radicado especial)',
	);
}

/** Los 4 radicados de fábrica. Se pueden corregir en Campus SAR › Ajustes. */
function sarp_resoluciones_fabrica() {
	return array(
		'alturas_yopal'          => array(
			'nombre'   => 'Trabajo en alturas · sede Yopal (Casanare)',
			'tipo'     => 'alturas',
			'radicado' => '08SE 2025 220000 0000 11365',
			'sede'     => 'Yopal Casanare',
			'programa' => 'TRABAJO EN ALTURAS',
			'deptos'   => array(), // vacío = todo el país
		),
		'subterranea_ubate'      => array(
			'nombre'   => 'Minería subterránea · sede Ubaté (solo Cundinamarca)',
			'tipo'     => 'mineria_subterranea',
			'radicado' => '08SE 2024 220000 00000 2343',
			'sede'     => 'Ubaté Cundinamarca',
			'programa' => 'MINERÍA SUBTERRÁNEA',
			'deptos'   => array( '25' ),
		),
		'subterranea_socota'     => array(
			'nombre'   => 'Minería subterránea · sede Socotá (todo Boyacá)',
			'tipo'     => 'mineria_subterranea',
			'radicado' => '08SE 2024 220000 00000 8846',
			'sede'     => 'Socotá Boyacá',
			'programa' => 'MINERÍA SUBTERRÁNEA',
			'deptos'   => array( '15' ),
		),
		'cielo_abierto_paipa'    => array(
			'nombre'   => 'Minería a cielo abierto · sede Paipa (solo Boyacá)',
			'tipo'     => 'mineria_cielo_abierto',
			'radicado' => '08SE 2025 220000 0000 11351',
			'sede'     => 'Paipa Boyacá',
			'programa' => 'MINERÍA A CIELO ABIERTO',
			'deptos'   => array( '15' ),
		),
	);
}

/** Radicados vigentes (los de fábrica con las correcciones guardadas en Ajustes). */
function sarp_resoluciones() {
	$fab = sarp_resoluciones_fabrica();
	$gua = get_option( 'sarp_resoluciones', array() );
	foreach ( $fab as $k => $r ) {
		if ( isset( $gua[ $k ] ) && is_array( $gua[ $k ] ) ) {
			foreach ( array( 'radicado', 'sede', 'programa' ) as $c ) {
				if ( ! empty( $gua[ $k ][ $c ] ) ) {
					$fab[ $k ][ $c ] = $gua[ $k ][ $c ];
				}
			}
			if ( isset( $gua[ $k ]['deptos'] ) && is_array( $gua[ $k ]['deptos'] ) ) {
				$fab[ $k ]['deptos'] = array_values( $gua[ $k ]['deptos'] );
			}
		}
		$fab[ $k ]['impreso'] = sarp_radicado_impreso( $fab[ $k ]['radicado'] );
		$fab[ $k ]['id']      = $k;
	}
	return $fab;
}

/**
 * Radicado tal como se imprime en el certificado (igual al formato institucional):
 * «08SE 2025 220000 0000 11365» → «-08SE20252200000000-11365».
 */
function sarp_radicado_impreso( $radicado ) {
	$g = preg_split( '/\s+/', trim( (string) $radicado ) );
	$g = array_values( array_filter( $g, 'strlen' ) );
	if ( count( $g ) < 2 ) {
		return $g ? '-' . ltrim( $g[0], '-' ) : '';
	}
	$ult = array_pop( $g );
	return '-' . ltrim( implode( '', $g ), '-' ) . '-' . $ult;
}

/** Tipo de formación deducido del nombre del curso o del programa. */
function sarp_tipo_por_texto( $texto ) {
	$t = strtoupper( remove_accents( (string) $texto ) );
	if ( false !== strpos( $t, 'CIELO ABIERTO' ) ) {
		return 'mineria_cielo_abierto';
	}
	if ( false !== strpos( $t, 'SUBTERR' ) ) {
		return 'mineria_subterranea';
	}
	if ( false !== strpos( $t, 'ALTURA' ) ) {
		return 'alturas';
	}
	return 'otro';
}

/**
 * Radicado que corresponde a un tipo de formación en un departamento (código DANE de 2 dígitos).
 * Devuelve el radicado, null si el tipo no lleva radicado especial, o WP_Error si no está autorizado allí.
 */
function sarp_resolucion_para( $tipo, $depto ) {
	if ( ! $tipo || 'otro' === $tipo || ! isset( sarp_tipos_formacion()[ $tipo ] ) ) {
		return null;
	}
	$candidatas = array_filter( sarp_resoluciones(), function ( $r ) use ( $tipo ) {
		return $r['tipo'] === $tipo;
	} );
	foreach ( $candidatas as $r ) {
		if ( ! $r['deptos'] || ( $depto && in_array( (string) $depto, $r['deptos'], true ) ) ) {
			return $r;
		}
	}
	$donde = array();
	foreach ( $candidatas as $r ) {
		foreach ( $r['deptos'] as $c ) {
			$donde[] = sarp_depto_nombre( $c );
		}
	}
	if ( ! $depto ) {
		return new WP_Error( 'sin_depto', 'Elija el departamento: ' . sarp_tipos_formacion()[ $tipo ] . ' solo tiene radicado en ' . implode( ' y ', array_unique( $donde ) ) . '.' );
	}
	return new WP_Error( 'fuera', 'El Instituto no tiene radicado de ' . mb_strtolower( sarp_tipos_formacion()[ $tipo ] ) . ' para ' . sarp_depto_nombre( $depto ) . '. Solo aplica en ' . implode( ' y ', array_unique( $donde ) ) . '.' );
}

/* ---------- Departamentos y municipios (DIVIPOLA DANE) ---------- */

/** Lista: [ ['c'=>'15','d'=>'Boyacá','m'=>[['15516','Paipa'],…]], … ]. */
function sarp_colombia() {
	static $d = null;
	if ( null === $d ) {
		$d = json_decode( (string) file_get_contents( SARP_DIR . 'datos/colombia.json' ), true ); // phpcs:ignore
		$d = is_array( $d ) ? $d : array();
	}
	return $d;
}
function sarp_depto_nombre( $codigo ) {
	foreach ( sarp_colombia() as $x ) {
		if ( $x['c'] === (string) $codigo ) {
			return $x['d'];
		}
	}
	return '';
}
/** Código del departamento a partir del código o del nombre (sin importar tildes ni mayúsculas). */
function sarp_depto_codigo( $v ) {
	$v = trim( (string) $v );
	if ( '' === $v ) {
		return '';
	}
	if ( preg_match( '/^\d{1,2}$/', $v ) ) {
		$v = str_pad( $v, 2, '0', STR_PAD_LEFT );
		return sarp_depto_nombre( $v ) ? $v : '';
	}
	$n = sarp_norm_lugar( $v );
	foreach ( sarp_colombia() as $x ) {
		$d = sarp_norm_lugar( $x['d'] );
		if ( $d === $n || ( 'bogota' === $n && 0 === strpos( $d, 'bogota' ) ) || ( false !== strpos( $n, 'san andres' ) && 0 === strpos( $d, 'san andres' ) ) ) {
			return $x['c'];
		}
	}
	return '';
}
/** Código DANE de 5 dígitos del municipio dentro del departamento (por código o por nombre). */
function sarp_municipio_codigo( $depto, $v ) {
	$v = trim( (string) $v );
	foreach ( sarp_colombia() as $x ) {
		if ( $x['c'] !== (string) $depto ) {
			continue;
		}
		$n = sarp_norm_lugar( $v );
		foreach ( $x['m'] as $m ) {
			if ( $m[0] === $v || sarp_norm_lugar( $m[1] ) === $n || 0 === strpos( sarp_norm_lugar( $m[1] ), $n . ' (' ) ) {
				return $m[0];
			}
		}
	}
	return '';
}
function sarp_municipio_nombre( $codigo ) {
	$dep = substr( (string) $codigo, 0, 2 );
	foreach ( sarp_colombia() as $x ) {
		if ( $x['c'] !== $dep ) {
			continue;
		}
		foreach ( $x['m'] as $m ) {
			if ( $m[0] === (string) $codigo ) {
				return $m[1];
			}
		}
	}
	return '';
}
function sarp_norm_lugar( $s ) {
	return trim( preg_replace( '/\s+/', ' ', strtolower( remove_accents( (string) $s ) ) ) );
}

/**
 * Valida y completa los datos de lugar y radicado de un certificado (en $d, por referencia).
 * Campos: tipo_formacion, departamento, municipio (códigos o nombres), resolucion, mintrabajo, ciudad.
 * Devuelve true o WP_Error.
 */
function sarp_aplicar_resolucion( array &$d ) {
	$s    = sarp_ajustes();
	$dep  = sarp_depto_codigo( $d['departamento'] ?? '' );
	$mun  = $dep ? sarp_municipio_codigo( $dep, $d['municipio'] ?? '' ) : '';
	$tipo = $d['tipo_formacion'] ?? '';
	if ( ! isset( sarp_tipos_formacion()[ $tipo ] ) ) {
		$tipo = sarp_tipo_por_texto( ( $d['programa'] ?? '' ) . ' ' . ( $d['curso'] ?? '' ) );
	}
	$d['tipo_formacion'] = $tipo;
	$d['departamento']   = $dep;
	$d['municipio']      = $mun;
	$r = sarp_resolucion_para( $tipo, $dep );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	if ( $r ) {
		$d['resolucion'] = $r['id'];
		$d['mintrabajo'] = $r['impreso'];
		$d['ciudad']     = $r['sede'];
	} else {
		$d['resolucion'] = '';
		$d['mintrabajo'] = ! empty( $d['mintrabajo'] ) ? $d['mintrabajo'] : $s['mintrabajo'];
		$d['ciudad']     = ! empty( $d['ciudad'] ) ? $d['ciudad'] : $s['ciudad'];
	}
	return true;
}

/** Datos para los formularios (panel, campus y app). */
function sarp_datos_resoluciones_js() {
	$out = array();
	foreach ( sarp_resoluciones() as $k => $r ) {
		$out[] = array_intersect_key( $r, array_flip( array( 'id', 'nombre', 'tipo', 'radicado', 'impreso', 'sede', 'programa', 'deptos' ) ) );
	}
	return array(
		'tipos'        => sarp_tipos_formacion(),
		'resoluciones' => $out,
		'defecto'      => array( 'mintrabajo' => sarp_ajustes()['mintrabajo'], 'ciudad' => sarp_ajustes()['ciudad'], 'programa' => sarp_ajustes()['programa'] ),
	);
}

/** Selectores de departamento y municipio (dependientes; los llena assets/ubicacion.js). */
function sarp_html_ubicacion( $nombre_dep, $nombre_mun, $dep = '', $mun = '', $req = false, $extra = '' ) {
	$opts = '<option value="">— Departamento —</option>';
	foreach ( sarp_colombia() as $x ) {
		$opts .= '<option value="' . esc_attr( $x['c'] ) . '"' . selected( $dep, $x['c'], false ) . '>' . esc_html( $x['d'] ) . '</option>';
	}
	return '<select name="' . esc_attr( $nombre_dep ) . '" data-sar-depto ' . ( $req ? 'required ' : '' ) . $extra . '>' . $opts . '</select>'
		. ' <select name="' . esc_attr( $nombre_mun ) . '" data-sar-municipio data-valor="' . esc_attr( $mun ) . '" ' . ( $req ? 'required ' : '' ) . '><option value="">— Municipio —</option></select>';
}
