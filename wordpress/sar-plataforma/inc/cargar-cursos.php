<?php
/**
 * Carga de cursos desde paquetes JSON (los genera herramientas/curso_a_campus.py a partir del borrador con fuentes).
 *
 * - Llena el curso del catálogo que tiene el mismo título, o lo crea en borrador si no existe.
 * - Las lecciones nuevas quedan en borrador: el administrador las revisa en el campus y luego las publica.
 * - Volver a cargar el paquete actualiza las lecciones por su clave (M01-L01…), así se conserva el avance de los
 *   estudiantes. Una lección editada a mano en WordPress no se sobrescribe.
 * - Lo que no tiene fuente va dentro de un bloque «sar-revision»: el estudiante nunca lo recibe.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Textos por verificar ---------- */

/** Quita los elementos con la clase sar-revision, contando los anidados. Si el HTML quedó sin cerrar, quita hasta el final. */
function sarp_ocultar_revision( $html ) {
	$html = (string) $html;
	while ( preg_match( '~<([a-z][a-z0-9]*)\b[^>]*\bclass\s*=\s*["\'][^"\']*\bsar-revision\b[^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$ini   = $m[0][1];
		$pos   = $ini + strlen( $m[0][0] );
		$nivel = 1;
		while ( $nivel && preg_match( '~<(/?)' . $m[1][0] . '\b[^>]*>~i', $html, $t, PREG_OFFSET_CAPTURE, $pos ) ) {
			$nivel += '/' === $t[1][0] ? -1 : 1;
			$pos    = $t[0][1] + strlen( $t[0][0] );
		}
		$html = substr( $html, 0, $ini ) . ( $nivel ? '' : substr( $html, $pos ) );
	}
	return $html;
}

/** Cuántos textos por verificar tiene una lección. */
function sarp_contar_revision( $html ) {
	return substr_count( (string) $html, 'sar-rev-etq' );
}

/* ---------- Paquetes ---------- */

/** Paquetes incluidos en el plugin: [ nombre => datos ]. */
function sarp_paquetes() {
	$out = array();
	foreach ( (array) glob( SARP_DIR . 'datos/cursos/*.json' ) as $f ) {
		$d = json_decode( (string) file_get_contents( $f ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_wp_error( sarp_validar_paquete( $d ) ) ) {
			$out[ basename( $f, '.json' ) ] = $d;
		}
	}
	return $out;
}

function sarp_validar_paquete( $d ) {
	if ( ! is_array( $d ) || empty( $d['titulo'] ) || ! is_string( $d['titulo'] ) || empty( $d['modulos'] ) || ! is_array( $d['modulos'] ) ) {
		return new WP_Error( 'sarp_paquete', 'El archivo no es un paquete de curso.' );
	}
	$claves = array();
	foreach ( $d['modulos'] as $m ) {
		if ( ! is_array( $m ) || empty( $m['titulo'] ) || empty( $m['lecciones'] ) || ! is_array( $m['lecciones'] ) ) {
			return new WP_Error( 'sarp_paquete', 'Hay un módulo sin título o sin lecciones.' );
		}
		foreach ( $m['lecciones'] as $l ) {
			$clave = is_array( $l ) ? (string) ( $l['clave'] ?? '' ) : '';
			if ( ! preg_match( '/^[A-Z0-9-]{1,40}$/', $clave ) || isset( $claves[ $clave ] ) ) {
				return new WP_Error( 'sarp_paquete', 'Hay una lección sin clave o con la clave repetida.' );
			}
			$claves[ $clave ] = 1;
			if ( empty( $l['titulo'] ) || ! isset( sarp_tipos_leccion()[ $l['tipo'] ?? '' ] ) ) {
				return new WP_Error( 'sarp_paquete', 'La lección ' . $clave . ' no tiene título o su tipo no existe.' );
			}
			if ( 'evaluacion' === $l['tipo'] ) {
				foreach ( (array) ( $l['preguntas'] ?? array() ) as $q ) {
					$n = is_array( $q['opciones'] ?? null ) ? count( $q['opciones'] ) : 0;
					if ( empty( $q['pregunta'] ) || $n < 2 || ! is_int( $q['correcta'] ?? null ) || $q['correcta'] < 0 || $q['correcta'] >= $n ) {
						return new WP_Error( 'sarp_paquete', 'La evaluación ' . $clave . ' tiene una pregunta incompleta.' );
					}
				}
			}
		}
	}
	return true;
}

/**
 * Carga o actualiza un curso.
 *
 * @return array|WP_Error curso (ID), nuevas, actualizadas, respetadas (editadas a mano), sobrantes (ya no están en el paquete).
 */
function sarp_cargar_paquete( array $d ) {
	$ok = sarp_validar_paquete( $d );
	if ( is_wp_error( $ok ) ) {
		return $ok;
	}
	$curso   = sarp_curso_por_titulo( $d['titulo'] );
	$resumen = sarp_txt( $d['resumen'] ?? '', 600 );
	if ( ! $curso ) {
		$curso = wp_insert_post( wp_slash( array( 'post_type' => 'sar_curso', 'post_status' => 'draft', 'post_title' => sarp_txt( $d['titulo'], 200 ), 'post_name' => sanitize_title( $d['slug'] ?? '' ) ) ), true );
		if ( is_wp_error( $curso ) ) {
			return $curso;
		}
		update_post_meta( $curso, '_sar_inscripcion', 'abierta' );
	}
	// Datos del curso: solo se llena lo que está vacío; lo que ya escribió el administrador se respeta.
	$post = get_post( $curso );
	$upd  = array();
	if ( '' !== $resumen && '' === trim( $post->post_excerpt ) ) {
		$upd['post_excerpt'] = $resumen;
	}
	if ( '' !== $resumen && '' === trim( $post->post_content ) ) {
		$upd['post_content'] = '<p>' . esc_html( $resumen ) . '</p>';
	}
	if ( $upd ) {
		wp_update_post( wp_slash( array( 'ID' => $curso ) + $upd ) );
	}
	$foto  = preg_match( '#^(diapositivas/)?[a-z0-9-]+\.(jpg|webp)$#', (string) ( $d['portada'] ?? '' ) ) ? SARP_URL . 'assets/cursos/' . $d['portada'] : '';
	$metas = array(
		'_sar_area'       => sarp_txt( $d['area'] ?? '', 120 ),
		'_sar_nivel'      => sarp_txt( $d['nivel'] ?? '', 60 ),
		'_sar_horas'      => absint( $d['horas'] ?? 0 ) ? absint( $d['horas'] ) : '',
		'_sar_aprenderas' => sanitize_textarea_field( implode( "\n", (array) ( $d['aprenderas'] ?? array() ) ) ),
		'_sar_portada'    => $foto,
		'_sar_sin_fuentes' => empty( $d['sin_fuentes'] ) ? '' : '1',
		'_sar_programa'   => 'SEGURIDAD Y SALUD EN EL TRABAJO', // igual que los cursos iniciales; si no, saldría «TRABAJO EN ALTURAS»
	);
	foreach ( $metas as $k => $v ) {
		if ( '' !== $v && '' === (string) get_post_meta( $curso, $k, true ) ) {
			update_post_meta( $curso, $k, $v );
		}
	}

	$actuales = array();
	foreach ( sarp_lecciones( $curso, array( 'publish', 'draft', 'pending', 'private' ) ) as $l ) {
		$clave = (string) get_post_meta( $l->ID, '_sar_clave', true );
		if ( '' !== $clave ) {
			$actuales[ $clave ] = $l;
		}
	}
	$r     = array( 'curso' => $curso, 'nuevas' => 0, 'actualizadas' => 0, 'respetadas' => 0, 'sobrantes' => 0 );
	$orden = 0;
	foreach ( $d['modulos'] as $m ) {
		foreach ( $m['lecciones'] as $l ) {
			$orden++;
			$clave = $l['clave'];
			$ant   = $actuales[ $clave ] ?? null;
			unset( $actuales[ $clave ] );
			if ( $ant && get_post_meta( $ant->ID, '_sar_huella', true ) !== sarp_huella_leccion( $ant->ID ) ) {
				$r['respetadas']++;
				continue;
			}
			$datos = array(
				'post_type'    => 'sar_leccion',
				'post_status'  => $ant ? $ant->post_status : 'draft',
				'post_title'   => sarp_txt( $l['titulo'], 200 ),
				'post_content' => wp_kses_post( str_replace( '{{ASSETS}}', SARP_URL . 'assets/cursos/', (string) ( $l['contenido'] ?? '' ) ) ),
				'menu_order'   => $orden,
			);
			$id = $ant ? wp_update_post( wp_slash( array( 'ID' => $ant->ID ) + $datos ), true ) : wp_insert_post( wp_slash( $datos ), true );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			update_post_meta( $id, '_sar_curso', $curso );
			update_post_meta( $id, '_sar_clave', $clave );
			update_post_meta( $id, '_sar_modulo', sarp_txt( $m['titulo'], 150 ) );
			update_post_meta( $id, '_sar_tipo', $l['tipo'] );
			update_post_meta( $id, '_sar_minutos', min( 600, absint( $l['minutos'] ?? 0 ) ) );
			if ( 'evaluacion' === $l['tipo'] ) {
				$preg = array_map( function ( $q ) {
					return array(
						'pregunta'    => sarp_txt( $q['pregunta'], 500 ),
						'opciones'    => array_map( function ( $o ) {
							return sarp_txt( $o, 300 );
						}, array_values( $q['opciones'] ) ),
						'correcta'    => (int) $q['correcta'],
						'explicacion' => sarp_txt( $q['explicacion'] ?? '', 500 ),
					);
				}, array_values( (array) ( $l['preguntas'] ?? array() ) ) );
				update_post_meta( $id, '_sar_preguntas', wp_slash( wp_json_encode( $preg, JSON_UNESCAPED_UNICODE ) ) );
				update_post_meta( $id, '_sar_nota_minima', max( 1, min( 100, absint( $l['nota_minima'] ?? 80 ) ) ) );
				update_post_meta( $id, '_sar_final', ! empty( $l['final'] ) ? 1 : 0 );
			}
			update_post_meta( $id, '_sar_huella', sarp_huella_leccion( $id ) );
			$r[ $ant ? 'actualizadas' : 'nuevas' ]++;
		}
	}
	$r['sobrantes'] = count( $actuales );
	return $r;
}

/** Huella de lo que se cargó: si cambia, alguien editó la lección en WordPress. */
function sarp_huella_leccion( $id ) {
	$l = get_post( $id );
	return md5( $l->post_title . "\n" . $l->post_content . "\n" . get_post_meta( $id, '_sar_preguntas', true ) );
}

/** Publica las lecciones cargadas de un curso. Exige las horas, porque salen en el certificado. */
function sarp_publicar_paquete( $curso, $revisado = false ) {
	if ( ! absint( get_post_meta( $curso, '_sar_horas', true ) ) ) {
		return new WP_Error( 'sarp_horas', 'Escriba la intensidad en horas antes de publicar: ese dato sale en el certificado.' );
	}
	if ( get_post_meta( $curso, '_sar_sin_fuentes', true ) && ! $revisado ) {
		return new WP_Error( 'sarp_revision', 'Este curso viene del PowerPoint y no tiene fuentes. Marque que lo revisó completo antes de publicar.' );
	}
	$n = 0;
	foreach ( sarp_lecciones( $curso, 'draft' ) as $l ) {
		if ( '' !== (string) get_post_meta( $l->ID, '_sar_clave', true ) ) {
			wp_update_post( array( 'ID' => $l->ID, 'post_status' => 'publish' ) );
			$n++;
		}
	}
	if ( 'publish' !== get_post_status( $curso ) ) {
		wp_update_post( array( 'ID' => $curso, 'post_status' => 'publish' ) );
	}
	return $n;
}

/* ---------- Página «Cargar cursos» ---------- */
function sarp_p_cargar_cursos() {
	sarp_p_titulo( 'Cargar cursos' );
	$url = admin_url( 'admin-post.php' );
	echo '<div class="sarp-card"><h2>Cursos listos para cargar</h2>'
		. '<p>Al cargar un curso, sus lecciones quedan en <b>borrador</b>: los estudiantes todavía no las ven. Ábralo en el campus para revisarlo y publíquelo cuando esté listo.</p>'
		. '<p>Los textos marcados <b>Por verificar</b> no tienen fuente. Solo los ve usted: aunque publique el curso, el estudiante no los recibe.</p>';
	echo '<form method="post" action="' . esc_url( $url ) . '" style="margin:0 0 14px">';
	wp_nonce_field( 'sarp_cargar_todos' );
	echo '<input type="hidden" name="action" value="sarp_cargar_todos"><button class="button button-primary">Cargar en borrador todos los que faltan</button></form>';
	echo '<table class="widefat striped"><thead><tr><th>Curso</th><th>Lecciones</th><th>Por verificar</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>';
	foreach ( sarp_paquetes() as $nombre => $d ) {
		$ls    = array_merge( ...array_column( $d['modulos'], 'lecciones' ) );
		$curso = sarp_curso_por_titulo( $d['titulo'] );
		$mias  = $curso ? array_filter( sarp_lecciones( $curso, array( 'publish', 'draft' ) ), function ( $l ) {
			return '' !== (string) get_post_meta( $l->ID, '_sar_clave', true );
		} ) : array();
		$borr = count( array_filter( $mias, function ( $l ) {
			return 'draft' === $l->post_status;
		} ) );
		$rev  = array_sum( array_map( function ( $l ) {
			return sarp_contar_revision( $l->post_content );
		}, $mias ) );
		if ( ! $mias ) {
			$rev = array_sum( array_map( function ( $l ) {
				return sarp_contar_revision( $l['contenido'] ?? '' );
			}, $ls ) );
		}
		$estado = ! $mias ? 'Sin cargar' : ( $borr ? sprintf( 'En borrador (%d de %d lecciones)', $borr, count( $mias ) ) : 'Publicado' );
		echo '<tr><td><b>' . esc_html( $d['titulo'] ) . '</b></td><td>' . count( $ls ) . '</td><td>' . (int) $rev . '</td><td>' . esc_html( $estado ) . '</td><td>';
		echo '<form method="post" action="' . esc_url( $url ) . '" style="display:inline-block;margin:0 8px 6px 0">';
		wp_nonce_field( 'sarp_cargar_curso' );
		echo '<input type="hidden" name="action" value="sarp_cargar_curso"><input type="hidden" name="paquete" value="' . esc_attr( $nombre ) . '"><button class="button' . ( $mias ? '' : ' button-primary' ) . '">' . ( $mias ? 'Volver a cargar' : 'Cargar en borrador' ) . '</button></form>';
		if ( $mias ) {
			echo '<a class="button" target="_blank" href="' . esc_url( sarp_url_campus( array( 'curso' => $curso ) ) ) . '">Revisar en el campus</a> <a class="button" href="' . esc_url( get_edit_post_link( $curso ) ) . '">Editar</a>';
		}
		if ( $borr ) {
			echo '<form method="post" action="' . esc_url( $url ) . '" style="margin-top:6px">';
			wp_nonce_field( 'sarp_publicar_curso' );
			printf( '<input type="hidden" name="action" value="sarp_publicar_curso"><input type="hidden" name="curso" value="%d"><label>Intensidad (horas) <input type="number" min="1" max="2000" class="small-text" name="horas" value="%s" required></label> %s<button class="button button-primary">Publicar lecciones</button></form>', (int) $curso, esc_attr( get_post_meta( $curso, '_sar_horas', true ) ), get_post_meta( $curso, '_sar_sin_fuentes', true ) ? '<br><label><input type="checkbox" name="revisado" value="1" required> Lo revisé completo y apruebo su contenido (viene del PowerPoint, sin fuentes)</label><br>' : '' );
		}
		echo '</td></tr>';
	}
	echo '</tbody></table></div>';
	echo '<div class="sarp-card"><h2>Cargar un paquete nuevo</h2><p>Para cursos que no vienen con esta versión del plugin: suba el archivo .json que genera el convertidor.</p><form method="post" enctype="multipart/form-data" action="' . esc_url( $url ) . '">';
	wp_nonce_field( 'sarp_cargar_curso' );
	echo '<input type="hidden" name="action" value="sarp_cargar_curso"><label class="screen-reader-text" for="sarp_archivo">Paquete del curso (.json)</label><input type="file" id="sarp_archivo" name="archivo" accept=".json,application/json" required> <button class="button">Cargar en borrador</button></form></div></div>';
}

add_action( 'admin_post_sarp_cargar_curso', function () {
	sarp_exigir( 'sarp_cargar_curso' );
	$d = null;
	if ( isset( $_POST['paquete'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$d = sarp_paquetes()[ sanitize_file_name( wp_unslash( $_POST['paquete'] ) ) ] ?? null; // phpcs:ignore WordPress.Security.NonceVerification
	} elseif ( ! empty( $_FILES['archivo']['tmp_name'] ) && is_uploaded_file( $_FILES['archivo']['tmp_name'] ) && $_FILES['archivo']['size'] <= 2 * MB_IN_BYTES ) { // phpcs:ignore
		$d = json_decode( (string) file_get_contents( $_FILES['archivo']['tmp_name'] ), true ); // phpcs:ignore
	}
	$r = is_array( $d ) ? sarp_cargar_paquete( $d ) : new WP_Error( 'sarp_paquete', 'No se pudo leer el paquete del curso (máximo 2 MB).' );
	if ( is_wp_error( $r ) ) {
		sarp_admin_volver( 'sar-cargar-cursos', array( 'err' => $r->get_error_message() ) );
	}
	$msg = sprintf( '%s: %d lecciones nuevas y %d actualizadas.', get_the_title( $r['curso'] ), $r['nuevas'], $r['actualizadas'] );
	if ( $r['respetadas'] ) {
		$msg .= sprintf( ' %d no se cambiaron porque usted las editó aquí.', $r['respetadas'] );
	}
	if ( $r['sobrantes'] ) {
		$msg .= sprintf( ' %d ya no están en el paquete; revíselas y bórrelas si no las necesita.', $r['sobrantes'] );
	}
	sarp_admin_volver( 'sar-cargar-cursos', array( 'msg' => $msg ) );
} );

add_action( 'admin_post_sarp_cargar_todos', function () {
	sarp_exigir( 'sarp_cargar_todos' );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore
	}
	$n      = 0;
	$fallos = array();
	foreach ( sarp_paquetes() as $d ) {
		$curso = sarp_curso_por_titulo( $d['titulo'] );
		$ya    = $curso ? array_filter( sarp_lecciones( $curso, array( 'publish', 'draft', 'pending', 'private' ) ) ) : array();
		if ( $ya ) { // Ya tiene lecciones: no se toca. Si el hosting corta la carga, se repite y sigue donde iba.
			continue;
		}
		$r = sarp_cargar_paquete( $d );
		if ( is_wp_error( $r ) ) {
			$fallos[] = $d['titulo'] . ': ' . $r->get_error_message();
		} else {
			$n++;
		}
	}
	sarp_admin_volver( 'sar-cargar-cursos', $fallos ? array( 'err' => sprintf( 'Se cargaron %d cursos. Fallaron: %s', $n, implode( ' | ', $fallos ) ) ) : array( 'msg' => sprintf( 'Se cargaron %d cursos en borrador.', $n ) ) );
} );

add_action( 'admin_post_sarp_publicar_curso', function () {
	sarp_exigir( 'sarp_publicar_curso' );
	$curso = absint( $_POST['curso'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'sar_curso' !== get_post_type( $curso ) ) {
		sarp_admin_volver( 'sar-cargar-cursos', array( 'err' => 'El curso no existe.' ) );
	}
	$horas = min( 2000, absint( $_POST['horas'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $horas ) {
		update_post_meta( $curso, '_sar_horas', $horas );
	}
	$n = sarp_publicar_paquete( $curso, ! empty( $_POST['revisado'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	sarp_admin_volver( 'sar-cargar-cursos', is_wp_error( $n ) ? array( 'err' => $n->get_error_message() ) : array( 'msg' => sprintf( 'Se publicaron %d lecciones de «%s».', $n, get_the_title( $curso ) ) ) );
} );
