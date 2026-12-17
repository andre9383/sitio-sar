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

/**
 * Resoluciones (radicados) vigentes, editables por el administrador en Campus SAR › Resoluciones o desde la app.
 * Cada una: id, nombre, tipo (tipo de formación o ''), radicado, sede, programa, deptos (códigos DANE; vacío = todo
 * el país), cursos (IDs de cursos), areas (nombres de áreas del catálogo), activa. Se guardan en la opción
 * sarp_resoluciones_lista; la primera vez se arman con las 4 de fábrica y las correcciones antiguas de Ajustes.
 */
function sarp_resoluciones() {
	$lista = get_option( 'sarp_resoluciones_lista', null );
	if ( ! is_array( $lista ) ) {
		$lista = array();
		$gua   = get_option( 'sarp_resoluciones', array() );
		foreach ( sarp_resoluciones_fabrica() as $k => $r ) {
			if ( isset( $gua[ $k ] ) && is_array( $gua[ $k ] ) ) {
				foreach ( array( 'radicado', 'sede', 'programa' ) as $c ) {
					if ( ! empty( $gua[ $k ][ $c ] ) ) {
						$r[ $c ] = $gua[ $k ][ $c ];
					}
				}
				if ( isset( $gua[ $k ]['deptos'] ) && is_array( $gua[ $k ]['deptos'] ) ) {
					$r['deptos'] = array_values( $gua[ $k ]['deptos'] );
				}
			}
			$lista[] = array_merge( $r, array( 'id' => $k ) );
		}
	}
	$out = array();
	foreach ( $lista as $r ) {
		$r = sarp_resolucion_normal( $r );
		if ( $r['id'] ) {
			$out[ $r['id'] ] = $r;
		}
	}
	return $out;
}

/** Deja una resolución con todos sus campos y tipos de dato correctos. */
function sarp_resolucion_normal( $r ) {
	$r    = is_array( $r ) ? $r : array();
	$tipo = (string) ( $r['tipo'] ?? '' );
	$n    = array(
		'id'       => substr( preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) ( $r['id'] ?? '' ) ) ), 0, 36 ),
		'nombre'   => sarp_txt( $r['nombre'] ?? '', 120 ),
		'tipo'     => ( isset( sarp_tipos_formacion()[ $tipo ] ) && 'otro' !== $tipo ) ? $tipo : '',
		'radicado' => sarp_txt( preg_replace( '/[^A-Za-z0-9 \-]/', '', (string) ( $r['radicado'] ?? '' ) ), 60 ),
		'sede'     => sarp_txt( $r['sede'] ?? '', 80 ),
		'programa' => mb_strtoupper( sarp_txt( $r['programa'] ?? '', 150 ) ),
		'deptos'   => array(),
		'cursos'   => array(),
		'areas'    => array(),
		'activa'   => ! isset( $r['activa'] ) || ! empty( $r['activa'] ),
	);
	foreach ( (array) ( $r['deptos'] ?? array() ) as $c ) {
		$c = sarp_depto_codigo( $c );
		if ( $c && ! in_array( $c, $n['deptos'], true ) ) {
			$n['deptos'][] = $c;
		}
	}
	foreach ( (array) ( $r['cursos'] ?? array() ) as $c ) {
		$c = (string) absint( $c );
		if ( '0' !== $c && ! in_array( $c, $n['cursos'], true ) ) {
			$n['cursos'][] = $c;
		}
	}
	foreach ( (array) ( $r['areas'] ?? array() ) as $a ) {
		$a = sarp_txt( $a, 120 );
		if ( '' !== $a && ! in_array( $a, $n['areas'], true ) ) {
			$n['areas'][] = $a;
		}
	}
	$n['impreso'] = sarp_radicado_impreso( $n['radicado'] );
	return $n;
}

/**
 * Crea o actualiza una resolución (si trae un id existente) y la guarda. Devuelve la resolución o WP_Error.
 */
function sarp_resolucion_guardar( array $d ) {
	$lista = sarp_resoluciones();
	$id    = preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) ( $d['id'] ?? '' ) ) );
	if ( $id && ! isset( $lista[ $id ] ) ) {
		return new WP_Error( 'no_existe', 'La resolución no existe.' );
	}
	if ( ! $id ) {
		$id = 'r' . substr( md5( uniqid( '', true ) ), 0, 8 );
	}
	$r       = sarp_resolucion_normal( array_merge( $d, array( 'id' => $id ) ) );
	$grupos  = preg_split( '/\s+/', trim( $r['radicado'] ) );
	if ( ! $r['nombre'] ) {
		return new WP_Error( 'nombre', 'Escriba un nombre para la resolución (por ejemplo: Espacios confinados · sede Yopal).' );
	}
	if ( count( array_filter( $grupos, 'strlen' ) ) < 2 ) {
		return new WP_Error( 'radicado', 'Escriba el número del radicado con espacios, como aparece en el oficio (por ejemplo: 08SE 2025 220000 0000 11365).' );
	}
	if ( ! $r['sede'] ) {
		return new WP_Error( 'sede', 'Escriba la sede (ciudad) que se imprime en el certificado.' );
	}
	$lista[ $id ] = $r;
	sarp_resoluciones_guardar_lista( $lista );
	return $r;
}
function sarp_resolucion_borrar( $id ) {
	$lista = sarp_resoluciones();
	if ( ! isset( $lista[ $id ] ) ) {
		return new WP_Error( 'no_existe', 'La resolución no existe.' );
	}
	unset( $lista[ $id ] );
	sarp_resoluciones_guardar_lista( $lista );
	return true;
}
function sarp_resoluciones_guardar_lista( array $lista ) {
	$g = array();
	foreach ( $lista as $r ) {
		unset( $r['impreso'] );
		$g[] = $r;
	}
	update_option( 'sarp_resoluciones_lista', $g, false );
}

/** ID de una resolución a partir de su ID o de su nombre (columna «resolucion» del Excel). '' si no existe. */
function sarp_resolucion_id_por_texto( $v ) {
	$v = trim( (string) $v );
	if ( '' === $v ) {
		return '';
	}
	foreach ( sarp_resoluciones() as $k => $r ) {
		if ( strtolower( $v ) === $k || sarp_norm_lugar( $v ) === sarp_norm_lugar( $r['nombre'] ) || preg_replace( '/\s+/', '', $v ) === preg_replace( '/\s+/', '', $r['radicado'] ) ) {
			return $k;
		}
	}
	return '';
}

/** Áreas de cursos que existen (catálogo + las escritas en los cursos). */
function sarp_areas_cursos() {
	$a = array_keys( sarp_catalogo() );
	foreach ( sarp_cursos() as $c ) {
		$a[] = sarp_area_curso( $c->ID );
	}
	return array_values( array_unique( array_filter( $a ) ) );
}

/** Cursos para elegir en el editor de resoluciones y para reconocer el curso de un certificado. */
function sarp_cursos_resoluciones() {
	static $l = null;
	if ( null === $l ) {
		$l = array();
		foreach ( sarp_cursos() as $c ) {
			$m   = sarp_curso_meta( $c->ID );
			$l[] = array(
				'id'          => (string) $c->ID,
				'titulo'      => $c->post_title,
				'nombre_cert' => $m['nombre_cert'] ? $m['nombre_cert'] : mb_strtoupper( $c->post_title ),
				'area'        => sarp_area_curso( $c->ID ),
			);
		}
	}
	return $l;
}
/** Curso del catálogo por ID o por el nombre escrito en el certificado. */
function sarp_curso_por_texto( $v ) {
	$v = trim( (string) $v );
	if ( '' === $v ) {
		return null;
	}
	$n = sarp_norm_lugar( $v );
	foreach ( sarp_cursos_resoluciones() as $c ) {
		if ( $c['id'] === $v ) {
			return $c;
		}
	}
	foreach ( sarp_cursos_resoluciones() as $c ) {
		if ( sarp_norm_lugar( $c['nombre_cert'] ) === $n || sarp_norm_lugar( $c['titulo'] ) === $n ) {
			return $c;
		}
	}
	return null;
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
 * Radicado que corresponde a un certificado (igual que resolucionPara() de assets/ubicacion.js).
 * Orden: 1) la resolución elegida a mano ($x['resolucion']), 2) la asignada al curso, 3) la del área del curso,
 * 4) la del tipo de formación; en cada paso se respeta el departamento (código DANE de 2 dígitos).
 * Devuelve el radicado (con 'por' = manual|curso|area|tipo), null si no lleva radicado especial, o WP_Error.
 */
function sarp_resolucion_para( $tipo, $depto, $x = array() ) {
	$depto = (string) $depto;
	$todas = sarp_resoluciones();
	$lista = array_filter( $todas, function ( $r ) {
		return $r['activa'];
	} );
	$cabe  = function ( $r ) use ( $depto ) {
		return ! $r['deptos'] || ( $depto && in_array( $depto, $r['deptos'], true ) );
	};
	$donde = function ( $cand ) {
		$d = array();
		foreach ( $cand as $r ) {
			foreach ( $r['deptos'] as $c ) {
				$d[] = sarp_depto_nombre( $c );
			}
		}
		return implode( ' y ', array_unique( array_filter( $d ) ) );
	};
	$elegida = (string) ( $x['resolucion'] ?? '' );
	if ( '' !== $elegida && 'auto' !== $elegida ) {
		if ( ! isset( $todas[ $elegida ] ) ) {
			return new WP_Error( 'no_existe', 'La resolución elegida ya no existe. Elija otra o deje «Automática».' );
		}
		$r = $todas[ $elegida ];
		if ( $cabe( $r ) ) {
			return array_merge( $r, array( 'por' => 'manual' ) );
		}
		return new WP_Error( 'fuera', $depto ? 'La resolución «' . $r['nombre'] . '» no aplica en ' . sarp_depto_nombre( $depto ) . '. Solo aplica en ' . $donde( array( $r ) ) . '.' : 'Elija el departamento: la resolución «' . $r['nombre'] . '» solo aplica en ' . $donde( array( $r ) ) . '.' );
	}
	$curso = sarp_curso_por_texto( $x['curso'] ?? '' );
	$area  = (string) ( $x['area'] ?? ( $curso ? $curso['area'] : '' ) );
	$niv   = array();
	if ( $curso ) {
		$niv[] = array( 'curso', array_filter( $lista, function ( $r ) use ( $curso ) {
			return in_array( $curso['id'], $r['cursos'], true );
		} ), 'para el curso «' . $curso['titulo'] . '»' );
	}
	if ( '' !== $area ) {
		$niv[] = array( 'area', array_filter( $lista, function ( $r ) use ( $area ) {
			foreach ( $r['areas'] as $a ) {
				if ( sarp_norm_lugar( $a ) === sarp_norm_lugar( $area ) ) {
					return true;
				}
			}
			return false;
		} ), 'para el área «' . $area . '»' );
	}
	if ( $tipo && 'otro' !== $tipo && isset( sarp_tipos_formacion()[ $tipo ] ) ) {
		$niv[] = array( 'tipo', array_filter( $lista, function ( $r ) use ( $tipo ) {
			return $r['tipo'] === $tipo;
		} ), 'de ' . mb_strtolower( sarp_tipos_formacion()[ $tipo ] ) );
	}
	foreach ( $niv as $n ) {
		list( $por, $cand, $que ) = $n;
		if ( ! $cand ) {
			continue;
		}
		foreach ( $cand as $r ) {
			if ( $cabe( $r ) ) {
				return array_merge( $r, array( 'por' => $por ) );
			}
		}
		if ( ! $depto ) {
			return new WP_Error( 'sin_depto', 'Elija el departamento: el radicado ' . $que . ' solo aplica en ' . $donde( $cand ) . '.' );
		}
		return new WP_Error( 'fuera', 'El Instituto no tiene radicado ' . $que . ' en ' . sarp_depto_nombre( $depto ) . '. Solo aplica en ' . $donde( $cand ) . '.' );
	}
	return null;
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
	// Resolución elegida a mano: campo «resolucion_elegida» del formulario, o la guardada como «m:id».
	if ( array_key_exists( 'resolucion_elegida', $d ) ) {
		$eleg = (string) $d['resolucion_elegida'];
	} else {
		$eleg = 0 === strpos( (string) ( $d['resolucion'] ?? '' ), 'm:' ) ? substr( $d['resolucion'], 2 ) : '';
	}
	unset( $d['resolucion_elegida'] );
	$r = sarp_resolucion_para( $tipo, $dep, array( 'resolucion' => $eleg, 'curso' => ! empty( $d['curso_id'] ) ? $d['curso_id'] : ( $d['curso'] ?? '' ) ) );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	if ( $r ) {
		$d['resolucion'] = ( 'manual' === $r['por'] ? 'm:' : '' ) . $r['id'];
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
	foreach ( sarp_resoluciones() as $r ) {
		$out[] = $r;
	}
	return array(
		'tipos'        => sarp_tipos_formacion(),
		'resoluciones' => $out,
		'cursos'       => sarp_cursos_resoluciones(),
		'areas'        => sarp_areas_cursos(),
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
