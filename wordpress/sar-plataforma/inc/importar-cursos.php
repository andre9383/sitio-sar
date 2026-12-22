<?php
/**
 * Importar cursos: carga un archivo de curso (módulos, lecciones y evaluaciones) en la ficha que ya existe en el catálogo.
 *
 * - El archivo lo genera herramientas/convertir_curso.py. Los cursos listos también vienen dentro del plugin (datos/cursos/).
 * - Las lecciones nuevas quedan en borrador hasta que el administrador las publica.
 * - Al importar de nuevo se actualizan las mismas lecciones (se conserva el avance) y se respetan las que se editaron a mano.
 */

defined( 'ABSPATH' ) || exit;

const SARP_IMPORTAR_MAX = 5242880; // 5 MB.

/** Cursos incluidos en el plugin: [ slug => ruta ]. */
function sarp_cursos_incluidos() {
	$out = array();
	foreach ( (array) glob( SARP_DIR . 'datos/cursos/*.json' ) as $f ) {
		$out[ basename( $f, '.json' ) ] = $f;
	}
	return $out;
}

/** Valida y limpia un archivo de curso. Devuelve el curso o WP_Error. */
function sarp_importar_leer( $json ) {
	$d = json_decode( (string) $json, true );
	if ( ! is_array( $d ) || 'sar-curso/1' !== ( $d['formato'] ?? '' ) ) {
		return new WP_Error( 'formato', 'El archivo no es un curso del campus SAR.' );
	}
	$s = function ( $v, $n ) {
		return is_scalar( $v ) ? sarp_txt( (string) $v, $n ) : '';
	};
	$titulo = $s( $d['titulo'] ?? '', 200 );
	if ( '' === $titulo ) {
		return new WP_Error( 'titulo', 'El curso no tiene título.' );
	}
	$assets = SARP_URL . 'assets/cursos/';
	$curso  = array(
		'slug'       => sanitize_title( $s( $d['slug'] ?? $titulo, 200 ) ),
		'titulo'     => $titulo,
		'area'       => $s( $d['area'] ?? '', 150 ),
		'nivel'      => $s( $d['nivel'] ?? '', 60 ),
		'horas'      => absint( $s( $d['horas'] ?? '', 6 ) ),
		'codigo'     => $s( $d['codigo_curso'] ?? '', 30 ),
		'programa'   => $s( $d['programa'] ?? '', 150 ),
		'resumen'    => $s( $d['resumen'] ?? '', 600 ),
		'aprenderas' => array(),
		'portada'    => esc_url_raw( str_replace( '{{ASSETS}}', $assets, $s( $d['portada'] ?? '', 500 ) ) ),
		'lecciones'  => array(),
	);
	foreach ( array_slice( is_array( $d['aprenderas'] ?? null ) ? $d['aprenderas'] : array(), 0, 20 ) as $a ) {
		$curso['aprenderas'][] = $s( $a, 200 );
	}
	$claves = array();
	foreach ( is_array( $d['modulos'] ?? null ) ? $d['modulos'] : array() as $m ) {
		foreach ( is_array( $m['lecciones'] ?? null ) ? $m['lecciones'] : array() as $l ) {
			$x = array(
				'clave'     => $s( $l['clave'] ?? '', 40 ),
				'modulo'    => $s( $m['titulo'] ?? '', 150 ),
				'titulo'    => $s( $l['titulo'] ?? '', 200 ),
				'tipo'      => $s( $l['tipo'] ?? '', 20 ),
				'minutos'   => min( 600, absint( $l['minutos'] ?? 0 ) ),
				'contenido' => wp_kses_post( str_replace( '{{ASSETS}}', $assets, is_string( $l['contenido'] ?? null ) ? $l['contenido'] : '' ) ),
				'video'     => esc_url_raw( $s( $l['video'] ?? '', 500 ), array( 'http', 'https' ) ),
				'archivo'   => ! empty( $l['archivo'] ) ? 1 : 0,
			);
			if ( '' === $x['clave'] || '' === $x['titulo'] || ! isset( sarp_tipos_leccion()[ $x['tipo'] ] ) ) {
				return new WP_Error( 'leccion', sprintf( 'Hay una lección sin clave, sin título o de un tipo desconocido (%s).', $x['titulo'] ? $x['titulo'] : 'sin título' ) );
			}
			if ( isset( $claves[ $x['clave'] ] ) ) {
				return new WP_Error( 'clave', 'La clave de lección ' . $x['clave'] . ' está repetida.' );
			}
			$claves[ $x['clave'] ] = 1;
			if ( 'evaluacion' === $x['tipo'] ) {
				$x['nota_minima'] = max( 1, min( 100, absint( $l['nota_minima'] ?? 80 ) ) );
				$x['intentos']    = min( 50, absint( $l['intentos'] ?? 0 ) );
				$x['final']       = ! empty( $l['final'] ) ? 1 : 0;
				$x['preguntas']   = sarp_limpiar_preguntas( $l['preguntas'] ?? array() );
				// Una pregunta descartada en silencio cambiaría la nota: se rechaza el archivo.
				if ( ! $x['preguntas'] || count( $x['preguntas'] ) !== count( (array) ( $l['preguntas'] ?? array() ) ) ) {
					return new WP_Error( 'preguntas', 'La evaluación «' . $x['titulo'] . '» tiene preguntas incompletas.' );
				}
			}
			$curso['lecciones'][] = $x;
		}
	}
	if ( ! $curso['lecciones'] ) {
		return new WP_Error( 'vacio', 'El curso no tiene lecciones.' );
	}
	return $curso;
}

/** Huella de lo que quedó guardado: si cambia, alguien editó la lección a mano. */
function sarp_importar_huella( $id ) {
	$p = get_post( $id );
	$m = array( $p->post_title, $p->post_content );
	foreach ( array( 'modulo', 'tipo', 'minutos', 'video', 'archivo', 'nota_minima', 'intentos', 'final', 'preguntas' ) as $k ) {
		$m[] = (string) get_post_meta( $id, '_sar_' . $k, true );
	}
	return md5( implode( "\x1f", $m ) );
}

/** Lecciones del curso que vinieron de una importación: [ clave => id ]. */
function sarp_importadas( $curso_id ) {
	$out = array();
	foreach ( sarp_lecciones( $curso_id, array( 'publish', 'draft', 'pending', 'private' ) ) as $l ) {
		$k = (string) get_post_meta( $l->ID, '_sar_import_clave', true );
		if ( '' !== $k ) {
			$out[ $k ] = $l->ID;
		}
	}
	return $out;
}

/** Guarda el curso. Devuelve [ curso_id, nuevas, actualizadas, respetadas => [títulos] ] o WP_Error. */
function sarp_importar_guardar( $c ) {
	$id = sarp_curso_por_titulo( $c['titulo'] );
	if ( ! $id ) {
		$id = wp_insert_post( wp_slash( array( 'post_type' => 'sar_curso', 'post_status' => 'draft', 'post_title' => $c['titulo'], 'post_name' => $c['slug'] ) ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, '_sar_inscripcion', 'abierta' );
		update_post_meta( $id, '_sar_nombre_cert', wp_slash( mb_strtoupper( $c['titulo'] ) ) );
	}
	// En la ficha solo se llenan los campos vacíos: lo que el administrador ya escribió no se toca.
	$post = get_post( $id );
	$edit = array( 'ID' => $id );
	if ( '' === trim( $post->post_excerpt ) ) {
		$edit['post_excerpt'] = $c['resumen'];
	}
	if ( '' === trim( $post->post_content ) && $c['resumen'] ) {
		$edit['post_content'] = '<p>' . esc_html( $c['resumen'] ) . '</p>';
	}
	if ( count( $edit ) > 1 ) {
		wp_update_post( wp_slash( $edit ) );
	}
	$metas = array( 'area' => $c['area'], 'nivel' => $c['nivel'], 'horas' => $c['horas'] ? $c['horas'] : '', 'codigo' => $c['codigo'], 'programa' => $c['programa'], 'aprenderas' => implode( "\n", $c['aprenderas'] ), 'portada' => $c['portada'] );
	foreach ( $metas as $k => $v ) {
		if ( '' !== (string) $v && '' === (string) get_post_meta( $id, '_sar_' . $k, true ) ) {
			update_post_meta( $id, '_sar_' . $k, wp_slash( $v ) );
		}
	}

	$ya  = sarp_importadas( $id );
	$res = array( 'curso_id' => $id, 'nuevas' => 0, 'actualizadas' => 0, 'respetadas' => array() );
	// Las lecciones creadas a mano conservan su lugar; las importadas nuevas van después.
	$base = count( sarp_lecciones( $id, array( 'publish', 'draft', 'pending', 'private' ) ) ) - count( $ya );
	foreach ( $c['lecciones'] as $i => $l ) {
		$lid = $ya[ $l['clave'] ] ?? 0;
		if ( $lid && sarp_importar_huella( $lid ) !== get_post_meta( $lid, '_sar_import_huella', true ) ) {
			$res['respetadas'][] = get_the_title( $lid );
			continue;
		}
		$datos = array( 'post_title' => $l['titulo'], 'post_content' => $l['contenido'] );
		if ( $lid ) {
			$r = wp_update_post( wp_slash( $datos + array( 'ID' => $lid ) ), true );
		} else {
			$r = wp_insert_post( wp_slash( $datos + array( 'post_type' => 'sar_leccion', 'post_status' => 'draft', 'menu_order' => $base + $i + 1 ) ), true );
		}
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$res[ $lid ? 'actualizadas' : 'nuevas' ]++;
		$lid = (int) $r;
		$m   = array( 'curso' => $id, 'modulo' => $l['modulo'], 'tipo' => $l['tipo'], 'minutos' => $l['minutos'], 'video' => $l['video'], 'archivo' => $l['archivo'], 'import_clave' => $l['clave'] );
		if ( 'evaluacion' === $l['tipo'] ) {
			$m += array( 'nota_minima' => $l['nota_minima'], 'intentos' => $l['intentos'], 'final' => $l['final'], 'preguntas' => wp_json_encode( $l['preguntas'], JSON_UNESCAPED_UNICODE ) );
		}
		foreach ( $m as $k => $v ) {
			update_post_meta( $lid, '_sar_' . $k, wp_slash( $v ) );
		}
		update_post_meta( $lid, '_sar_import_huella', sarp_importar_huella( $lid ) );
	}
	return $res;
}

/* ---------- Acciones del panel ---------- */
function sarp_importar_transient() {
	return 'sarp_importar_' . get_current_user_id();
}
add_action( 'admin_post_sarp_importar_ver', function () {
	sarp_exigir( 'sarp_importar_ver' );
	$slug = isset( $_POST['incluido'] ) ? sanitize_title( wp_unslash( $_POST['incluido'] ) ) : '';
	$inc  = sarp_cursos_incluidos();
	if ( $slug && isset( $inc[ $slug ] ) ) {
		$json = file_get_contents( $inc[ $slug ] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	} else {
		$f = $_FILES['archivo'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $f || UPLOAD_ERR_OK !== (int) $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) ) {
			sarp_admin_volver( 'sar-importar', array( 'err' => 'Elija el archivo del curso (.json).' ) );
		}
		if ( (int) $f['size'] > SARP_IMPORTAR_MAX ) {
			sarp_admin_volver( 'sar-importar', array( 'err' => 'El archivo pesa más de 5 MB.' ) );
		}
		$json = file_get_contents( $f['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	$c = sarp_importar_leer( $json );
	if ( is_wp_error( $c ) ) {
		sarp_admin_volver( 'sar-importar', array( 'err' => $c->get_error_message() ) );
	}
	set_transient( sarp_importar_transient(), $c, HOUR_IN_SECONDS );
	sarp_admin_volver( 'sar-importar', array( 'ver' => 1 ) );
} );
add_action( 'admin_post_sarp_importar', function () {
	sarp_exigir( 'sarp_importar' );
	$c = get_transient( sarp_importar_transient() );
	if ( ! is_array( $c ) ) {
		sarp_admin_volver( 'sar-importar', array( 'err' => 'La vista previa venció. Elija el curso de nuevo.' ) );
	}
	$r = sarp_importar_guardar( $c );
	if ( is_wp_error( $r ) ) {
		sarp_admin_volver( 'sar-importar', array( 'err' => $r->get_error_message() ) );
	}
	delete_transient( sarp_importar_transient() );
	$msg = sprintf( '%d lecciones nuevas y %d actualizadas.', $r['nuevas'], $r['actualizadas'] );
	if ( $r['respetadas'] ) {
		$msg .= ' No se tocaron, porque alguien las editó: ' . implode( ', ', $r['respetadas'] ) . '.';
	}
	sarp_admin_volver( 'sar-importar', array( 'curso' => $r['curso_id'], 'msg' => rawurlencode( $msg ) ) );
} );
add_action( 'admin_post_sarp_importar_publicar', function () {
	sarp_exigir( 'sarp_importar_publicar' );
	$id = absint( $_POST['curso'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( 'sar_curso' !== get_post_type( $id ) || ! current_user_can( 'publish_sar_cursos' ) ) {
		wp_die( 'Sin permiso.', 403 );
	}
	$n = 0;
	foreach ( sarp_importadas( $id ) as $lid ) {
		if ( 'draft' === get_post_status( $lid ) ) {
			wp_update_post( array( 'ID' => $lid, 'post_status' => 'publish' ) );
			$n++;
		}
	}
	if ( 'publish' !== get_post_status( $id ) ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
	}
	sarp_admin_volver( 'sar-importar', array( 'curso' => $id, 'msg' => rawurlencode( sprintf( 'Se publicaron %d lecciones. Los estudiantes matriculados ya las ven.', $n ) ) ) );
} );

/* ---------- Pantalla ---------- */
function sarp_importar_form( $accion, $dentro ) {
	echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( $accion );
	echo '<input type="hidden" name="action" value="' . esc_attr( $accion ) . '">' . $dentro . '</form>'; // phpcs:ignore WordPress.Security.EscapeOutput
}
function sarp_p_importar() {
	sarp_p_titulo( 'Importar cursos' );
	// phpcs:disable WordPress.Security.NonceVerification
	$c     = isset( $_GET['ver'] ) ? get_transient( sarp_importar_transient() ) : null;
	$curso = absint( $_GET['curso'] ?? 0 );
	// phpcs:enable
	if ( is_array( $c ) ) {
		sarp_importar_previa( $c );
	} elseif ( $curso && 'sar_curso' === get_post_type( $curso ) ) {
		sarp_importar_resultado( $curso );
	}
	echo '<div class="sarp-card"><h2>Cursos listos para importar</h2>';
	echo '<p>Estos cursos vienen con el plugin. Primero verá una vista previa; nada se publica sin su aprobación.</p><table class="widefat striped"><thead><tr><th>Curso</th><th>Contenido</th><th>Estado</th><th></th></tr></thead><tbody>';
	foreach ( sarp_cursos_incluidos() as $slug => $f ) {
		$x = sarp_importar_leer( file_get_contents( $f ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( is_wp_error( $x ) ) {
			continue;
		}
		$id    = sarp_curso_por_titulo( $x['titulo'] );
		$imp   = $id ? sarp_importadas( $id ) : array();
		$borr  = count( array_filter( $imp, function ( $l ) {
			return 'publish' !== get_post_status( $l );
		} ) );
		$est   = ! $imp ? 'Sin importar' : ( $borr ? $borr . ' lecciones por publicar' : 'Publicado' );
		echo '<tr><td><b>' . esc_html( $x['titulo'] ) . '</b></td><td>' . count( $x['lecciones'] ) . ' lecciones</td><td>' . ( $imp ? '<a href="' . esc_url( admin_url( 'admin.php?page=sar-importar&curso=' . $id ) ) . '">' . esc_html( $est ) . '</a>' : esc_html( $est ) ) . '</td><td>';
		sarp_importar_form( 'sarp_importar_ver', '<input type="hidden" name="incluido" value="' . esc_attr( $slug ) . '"><button class="button">Ver e importar</button>' );
		echo '</td></tr>';
	}
	echo '</tbody></table></div><div class="sarp-card"><h2>Importar desde un archivo</h2>';
	sarp_importar_form( 'sarp_importar_ver', '<p><label for="sarp-archivo"><b>Archivo del curso (.json, máximo 5 MB)</b></label><br><input type="file" id="sarp-archivo" name="archivo" accept=".json,application/json" required></p><p><button class="button">Ver el curso</button></p>' );
	echo '</div></div>';
}
function sarp_importar_previa( $c ) {
	$id     = sarp_curso_por_titulo( $c['titulo'] );
	$propias = $id ? count( sarp_lecciones( $id, array( 'publish', 'draft', 'pending', 'private' ) ) ) - count( sarp_importadas( $id ) ) : 0;
	$horas  = $id ? get_post_meta( $id, '_sar_horas', true ) : '';
	echo '<div class="sarp-card"><h2>Vista previa: ' . esc_html( $c['titulo'] ) . '</h2><p>' . esc_html( $c['resumen'] ) . '</p><ul style="list-style:disc;margin-left:18px">';
	echo '<li>' . ( $id ? 'Se llenará la ficha que ya existe en el catálogo.' : 'Se creará una ficha nueva, en borrador.' ) . '</li>';
	if ( $propias ) {
		echo '<li>El curso ya tiene ' . (int) $propias . ' lecciones creadas a mano. Se conservan y las importadas van después.</li>';
	}
	if ( ! $c['horas'] && ! $horas ) {
		echo '<li><b>Faltan las horas del curso.</b> Salen en el certificado: escríbalas en la ficha antes de matricular estudiantes.</li>';
	}
	echo '</ul><table class="widefat striped"><thead><tr><th>Lección</th><th>Módulo</th><th>Tipo</th><th>Minutos</th></tr></thead><tbody>';
	foreach ( $c['lecciones'] as $l ) {
		$extra = 'evaluacion' === $l['tipo'] ? ' · ' . count( $l['preguntas'] ) . ' preguntas · mínimo ' . $l['nota_minima'] . ' %' . ( $l['final'] ? ' · final' : '' ) : '';
		echo '<tr><td><details><summary>' . esc_html( $l['titulo'] ) . '</summary><div style="max-width:70ch">' . wp_kses_post( $l['contenido'] );
		foreach ( $l['preguntas'] ?? array() as $q ) {
			echo '<p><b>' . esc_html( $q['pregunta'] ) . '</b></p><ul style="list-style:disc;margin-left:18px">';
			foreach ( $q['opciones'] as $i => $o ) {
				echo '<li>' . ( $i === $q['correcta'] ? '<b>' . esc_html( $o ) . ' (correcta)</b>' : esc_html( $o ) ) . '</li>';
			}
			echo '</ul>';
		}
		echo '</div></details></td><td>' . esc_html( $l['modulo'] ) . '</td><td>' . esc_html( sarp_tipos_leccion()[ $l['tipo'] ] . $extra ) . '</td><td>' . (int) $l['minutos'] . '</td></tr>';
	}
	echo '</tbody></table><p></p>';
	sarp_importar_form( 'sarp_importar', '<button class="button button-primary">Importar en borrador</button> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=sar-importar' ) ) . '">Cancelar</a>' );
	echo '</div>';
}
function sarp_importar_resultado( $id ) {
	$borr = array_filter( sarp_importadas( $id ), function ( $l ) {
		return 'publish' !== get_post_status( $l );
	} );
	echo '<div class="sarp-card"><h2>' . esc_html( get_the_title( $id ) ) . '</h2>';
	if ( ! get_post_meta( $id, '_sar_horas', true ) ) {
		echo '<p><b>Faltan las horas del curso.</b> Salen en el certificado: escríbalas en la ficha antes de matricular estudiantes.</p>';
	}
	echo '<p><a class="button" href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">Revisar la ficha y las lecciones</a></p>';
	if ( $borr ) {
		sarp_importar_form( 'sarp_importar_publicar', '<input type="hidden" name="curso" value="' . (int) $id . '"><p><button class="button button-primary">Publicar las ' . count( $borr ) . ' lecciones</button></p>' );
	} else {
		echo '<p>Todas las lecciones importadas están publicadas.</p>';
	}
	echo '</div>';
}
