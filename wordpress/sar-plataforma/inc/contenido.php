<?php
/**
 * Cursos y lecciones editables desde el panel: tipos de contenido, campos y constructor de evaluaciones.
 *
 * - Curso (sar_curso): título, descripción, imagen, nivel, horas, código, programa, vigencia y si acepta inscripciones.
 * - Lección (sar_leccion): pertenece a un curso y a un módulo. Tipos: lectura, video, evaluación y taller.
 *   El contenido se escribe con el editor de WordPress (textos, imágenes, videos de YouTube/Vimeo, archivos, etc.).
 */

defined( 'ABSPATH' ) || exit;

function sarp_tipos_leccion() {
	return array(
		'lectura'    => 'Lectura',
		'video'      => 'Video',
		'evaluacion' => 'Evaluación',
		'taller'     => 'Taller (entrega del estudiante)',
	);
}

add_action( 'init', 'sarp_tipos_contenido' );
function sarp_tipos_contenido() {
	$caps = array( 'sar_curso', 'sar_cursos' );
	register_post_type( 'sar_curso', array(
		'labels'              => array(
			'name'          => 'Cursos',
			'singular_name' => 'Curso',
			'add_new'       => 'Nuevo curso',
			'add_new_item'  => 'Nuevo curso',
			'edit_item'     => 'Editar curso',
			'all_items'     => 'Cursos',
			'search_items'  => 'Buscar cursos',
			'not_found'     => 'No hay cursos.',
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => 'sar-campus',
		'show_in_rest'        => false, // fuera de la API REST: el contenido solo se ve dentro del campus
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
		'capability_type'     => $caps,
		'map_meta_cap'        => true,
		'menu_icon'           => 'dashicons-welcome-learn-more',
	) );
	register_post_type( 'sar_leccion', array(
		'labels'              => array(
			'name'          => 'Lecciones',
			'singular_name' => 'Lección',
			'add_new'       => 'Nueva lección',
			'add_new_item'  => 'Nueva lección',
			'edit_item'     => 'Editar lección',
			'all_items'     => 'Lecciones',
			'search_items'  => 'Buscar lecciones',
			'not_found'     => 'No hay lecciones.',
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => 'sar-campus',
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'supports'            => array( 'title', 'editor', 'revisions' ),
		'capability_type'     => $caps,
		'map_meta_cap'        => true,
	) );
}

// Editor clásico para cursos y lecciones: botón «Añadir medios», pegar enlaces de YouTube y tablas sencillas.
add_filter( 'use_block_editor_for_post_type', function ( $usar, $tipo ) {
	return in_array( $tipo, array( 'sar_curso', 'sar_leccion' ), true ) ? false : $usar;
}, 10, 2 );

/* ---------- Caché ---------- */
// El catálogo y la web guardan copias de sus páginas (LiteSpeed Cache): al cambiar un curso o un programa, por ejemplo su foto, se renuevan.
add_action( 'wp_after_insert_post', function ( $id, $post, $era, $antes ) {
	if ( in_array( $post->post_type, array( 'sar_curso', 'programa' ), true ) && ( 'publish' === $post->post_status || ( $antes && 'publish' === $antes->post_status ) ) ) {
		do_action( 'litespeed_purge_all', 'Curso SAR' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
	}
}, 10, 4 );

/* ---------- Lectura de datos ---------- */
function sarp_cursos( $solo_abiertos = false ) {
	$q = get_posts( array( 'post_type' => 'sar_curso', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	if ( $solo_abiertos ) {
		$q = array_values( array_filter( $q, function ( $c ) {
			return 'cerrada' !== get_post_meta( $c->ID, '_sar_inscripcion', true );
		} ) );
	}
	return $q;
}

/** Lecciones publicadas de un curso, en orden. */
function sarp_lecciones( $curso_id, $estado = 'publish' ) {
	return get_posts( array(
		'post_type'   => 'sar_leccion',
		'post_status' => $estado,
		'numberposts' => -1,
		'meta_key'    => '_sar_curso', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'  => (int) $curso_id, // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'     => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
	) );
}

/** Lecciones agrupadas por módulo: [ ['titulo'=>..., 'lecciones'=>[...]], ... ] */
function sarp_modulos( $curso_id ) {
	$mods = array();
	// El administrador también ve los borradores, para revisar un curso antes de publicarlo.
	foreach ( sarp_lecciones( $curso_id, current_user_can( SARP_CAP ) ? array( 'publish', 'draft' ) : 'publish' ) as $l ) {
		$m = get_post_meta( $l->ID, '_sar_modulo', true );
		$m = $m ? $m : 'Contenido del curso';
		$n = count( $mods );
		if ( ! $n || $mods[ $n - 1 ]['titulo'] !== $m ) {
			$mods[] = array( 'titulo' => $m, 'lecciones' => array() );
			$n++;
		}
		$mods[ $n - 1 ]['lecciones'][] = $l;
	}
	return $mods;
}

function sarp_tipo( $leccion_id ) {
	$t = get_post_meta( $leccion_id, '_sar_tipo', true );
	return isset( sarp_tipos_leccion()[ $t ] ) ? $t : 'lectura';
}

/** Preguntas de una evaluación: [ ['pregunta','opciones'=>[], 'correcta'=>int, 'explicacion'] ] */
function sarp_preguntas( $leccion_id ) {
	$p = json_decode( (string) get_post_meta( $leccion_id, '_sar_preguntas', true ), true );
	return is_array( $p ) ? $p : array();
}

function sarp_curso_meta( $id ) {
	$g = function ( $k, $d = '' ) use ( $id ) {
		$v = get_post_meta( $id, '_sar_' . $k, true );
		return '' === $v ? $d : $v;
	};
	$portada = get_the_post_thumbnail_url( $id, 'large' );
	return array(
		'nivel'       => $g( 'nivel', 'Todos los niveles' ),
		'horas'       => $g( 'horas', '' ),
		'codigo'      => $g( 'codigo', '' ),
		'programa'    => $g( 'programa', sarp_ajustes()['programa'] ),
		'nombre_cert' => $g( 'nombre_cert', '' ),
		'vigencia'    => $g( 'vigencia', '' ),
		'tipo_formacion' => $g( 'tipo_formacion', sarp_tipo_por_texto( $g( 'programa', '' ) . ' ' . get_the_title( $id ) ) ),
		'inscripcion' => $g( 'inscripcion', 'abierta' ),
		'aprenderas'  => array_filter( array_map( 'trim', explode( "\n", $g( 'aprenderas', '' ) ) ) ),
		'portada'     => $portada ? $portada : ( sarp_foto_curso( $id ) ?: $g( 'portada', SARP_URL . 'assets/cursos/portada-generica.jpg' ) ),
	);
}

/* ---------- Campos del curso ---------- */
add_action( 'add_meta_boxes_sar_curso', function () {
	add_meta_box( 'sarp_curso_datos', 'Datos del curso y del certificado', 'sarp_mb_curso', 'sar_curso', 'normal', 'high' );
	add_meta_box( 'sarp_curso_lecciones', 'Contenido del curso (módulos y lecciones)', 'sarp_mb_curso_lecciones', 'sar_curso', 'normal', 'high' );
} );

function sarp_mb_curso( $post ) {
	wp_nonce_field( 'sarp_curso_' . $post->ID, 'sarp_curso_nonce' );
	$m = sarp_curso_meta( $post->ID );
	$f = function ( $name, $label, $val, $help = '', $type = 'text' ) {
		printf( '<p><label for="sarp_%1$s"><b>%2$s</b></label><br><input type="%5$s" class="widefat" id="sarp_%1$s" name="sarp[%1$s]" value="%3$s">%4$s</p>',
			esc_attr( $name ), esc_html( $label ), esc_attr( $val ), $help ? '<span class="description">' . esc_html( $help ) . '</span>' : '', esc_attr( $type ) );
	};
	echo '<div class="sarp-cols">';
	echo '<div>';
	$f( 'nivel', 'Nivel', $m['nivel'], 'Ejemplo: Principiante, Intermedio, Avanzado, Reentrenamiento.' );
	$f( 'horas', 'Intensidad (horas)', $m['horas'], 'Se usa en el certificado (ejemplo: 8).', 'number' );
	$f( 'codigo', 'Código del curso', $m['codigo'], 'Ejemplo: 4272. Aparece en el certificado junto al nombre del curso.' );
	echo '</div><div>';
	$f( 'nombre_cert', 'Nombre del curso en el certificado', $m['nombre_cert'], 'Si se deja vacío se usa el título. Ejemplo: REENTRENAMIENTO ALTURAS.' );
	$f( 'programa', 'Programa de formación (certificado)', $m['programa'], 'Lo que va después de «PROGRAMA DE FORMACION :». Ejemplo: TRABAJO EN ALTURAS' );
	$f( 'vigencia', 'Vigencia del certificado (meses)', $m['vigencia'], 'Vacío = la vigencia general de los ajustes.', 'number' );
	echo '<p><label for="sarp_tipo_formacion"><b>Radicado MinTrabajo (tipo de formación)</b></label><br><select id="sarp_tipo_formacion" name="sarp[tipo_formacion]" class="widefat">';
	foreach ( sarp_tipos_formacion() as $k => $v ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $k ), selected( $m['tipo_formacion'], $k, false ), esc_html( $v ) );
	}
	echo '</select><span class="description">El radicado exacto se elige según el departamento del estudiante (minería: Cundinamarca → Ubaté, Boyacá → Socotá / Paipa).</span></p>';
	echo '</div></div>';
	printf( '<p><label for="sarp_aprenderas"><b>Lo que aprenderá</b> (una idea por línea)</label><textarea class="widefat" rows="4" id="sarp_aprenderas" name="sarp[aprenderas]">%s</textarea></p>', esc_textarea( implode( "\n", $m['aprenderas'] ) ) );
	printf( '<p><label><input type="checkbox" name="sarp[inscripcion]" value="abierta" %s> Aparece en el formulario de registro (los estudiantes pueden solicitar este curso)</label></p>', checked( 'abierta', $m['inscripcion'], false ) );
	echo '<p class="description">La imagen del curso ya viene con una foto profesional; para cambiarla, elija otra en «Imagen destacada»' . ( current_user_can( SARP_CAP_ADMIN ) ? ' o en <a href="' . esc_url( admin_url( 'admin.php?page=sar-imagenes&curso=' . (int) $post->ID ) ) . '">Imágenes de este curso</a>, donde también están las de sus lecciones' : '' ) . '. La descripción larga se escribe en el editor de arriba.</p>';
}

function sarp_mb_curso_lecciones( $post ) {
	if ( 'auto-draft' === $post->post_status ) {
		echo '<p>Guarde el curso (borrador o publicado) para empezar a agregar lecciones.</p>';
		return;
	}
	$nueva = admin_url( 'post-new.php?post_type=sar_leccion&sar_curso=' . $post->ID );
	$tipos = sarp_tipos_leccion();
	echo '<p>Arrastre las lecciones para cambiar el orden. Las lecciones con el mismo «módulo» seguido se agrupan.</p>';
	echo '<table class="widefat striped sarp-lecciones" data-nonce="' . esc_attr( wp_create_nonce( 'sarp_orden' ) ) . '"><thead><tr><th style="width:24px"></th><th>Lección</th><th>Módulo</th><th>Tipo</th><th>Estado</th></tr></thead><tbody>';
	$ls = sarp_lecciones( $post->ID, array( 'publish', 'draft', 'pending', 'private' ) );
	foreach ( $ls as $l ) {
		$t = sarp_tipo( $l->ID );
		$extra = '';
		if ( 'evaluacion' === $t ) {
			$extra = ' · ' . count( sarp_preguntas( $l->ID ) ) . ' preguntas' . ( get_post_meta( $l->ID, '_sar_final', true ) ? ' · <b>final</b>' : '' );
		}
		printf( '<tr data-id="%d"><td class="sarp-drag" title="Arrastrar">⋮⋮</td><td><a href="%s"><b>%s</b></a></td><td>%s</td><td>%s%s</td><td>%s</td></tr>',
			(int) $l->ID, esc_url( get_edit_post_link( $l->ID ) ), esc_html( $l->post_title ), esc_html( get_post_meta( $l->ID, '_sar_modulo', true ) ),
			esc_html( $tipos[ $t ] ), wp_kses_post( $extra ), 'publish' === $l->post_status ? 'Publicada' : 'Borrador' );
	}
	if ( ! $ls ) {
		echo '<tr><td colspan="5">Este curso aún no tiene lecciones.</td></tr>';
	}
	echo '</tbody></table>';
	echo '<p><a class="button button-primary" href="' . esc_url( $nueva ) . '">+ Agregar lección</a> <span class="sarp-orden-msg"></span></p>';
}

add_action( 'save_post_sar_curso', function ( $id ) {
	if ( ! isset( $_POST['sarp_curso_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sarp_curso_nonce'] ), 'sarp_curso_' . $id ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$in = isset( $_POST['sarp'] ) && is_array( $_POST['sarp'] ) ? wp_unslash( $_POST['sarp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	update_post_meta( $id, '_sar_nivel', sarp_txt( $in['nivel'] ?? '', 60 ) );
	update_post_meta( $id, '_sar_horas', '' === ( $in['horas'] ?? '' ) ? '' : min( 2000, absint( $in['horas'] ) ) );
	update_post_meta( $id, '_sar_codigo', sarp_txt( $in['codigo'] ?? '', 30 ) );
	update_post_meta( $id, '_sar_nombre_cert', sarp_txt( $in['nombre_cert'] ?? '', 200 ) );
	update_post_meta( $id, '_sar_programa', sarp_txt( $in['programa'] ?? '', 150 ) );
	update_post_meta( $id, '_sar_vigencia', '' === ( $in['vigencia'] ?? '' ) ? '' : min( 120, absint( $in['vigencia'] ) ) );
	update_post_meta( $id, '_sar_aprenderas', sanitize_textarea_field( $in['aprenderas'] ?? '' ) );
	update_post_meta( $id, '_sar_inscripcion', ! empty( $in['inscripcion'] ) ? 'abierta' : 'cerrada' );
	update_post_meta( $id, '_sar_tipo_formacion', isset( sarp_tipos_formacion()[ $in['tipo_formacion'] ?? '' ] ) ? $in['tipo_formacion'] : 'otro' );
} );

/* Reordenar lecciones (arrastrar y soltar). */
add_action( 'wp_ajax_sarp_orden', function () {
	check_ajax_referer( 'sarp_orden', 'nonce' );
	$ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
	foreach ( array_values( $ids ) as $i => $id ) {
		if ( 'sar_leccion' === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
			wp_update_post( array( 'ID' => $id, 'menu_order' => $i + 1 ) );
		}
	}
	wp_send_json_success();
} );

/* ---------- Campos de la lección ---------- */
add_action( 'add_meta_boxes_sar_leccion', function () {
	add_meta_box( 'sarp_leccion', 'Configuración de la lección', 'sarp_mb_leccion', 'sar_leccion', 'normal', 'high' );
} );

function sarp_mb_leccion( $post ) {
	wp_nonce_field( 'sarp_leccion_' . $post->ID, 'sarp_leccion_nonce' );
	$curso = (int) get_post_meta( $post->ID, '_sar_curso', true );
	if ( ! $curso && isset( $_GET['sar_curso'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$curso = absint( $_GET['sar_curso'] ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	$tipo    = sarp_tipo( $post->ID );
	$modulo  = get_post_meta( $post->ID, '_sar_modulo', true );
	$modulos = array();
	if ( $curso ) {
		foreach ( sarp_lecciones( $curso, array( 'publish', 'draft' ) ) as $l ) {
			$modulos[ get_post_meta( $l->ID, '_sar_modulo', true ) ] = 1;
		}
	}
	echo '<div class="sarp-cols"><div>';
	echo '<p><label for="sarp_l_curso"><b>Curso</b></label><br><select id="sarp_l_curso" name="sarpl[curso]" class="widefat" required><option value="">— Elija el curso —</option>';
	foreach ( get_posts( array( 'post_type' => 'sar_curso', 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $c ) {
		printf( '<option value="%d" %s>%s</option>', (int) $c->ID, selected( $curso, $c->ID, false ), esc_html( $c->post_title ) );
	}
	echo '</select></p>';
	printf( '<p><label for="sarp_l_modulo"><b>Módulo</b></label><br><input id="sarp_l_modulo" class="widefat" name="sarpl[modulo]" list="sarp_modulos" value="%s" placeholder="Ejemplo: Módulo 1. Conceptos básicos"><datalist id="sarp_modulos">', esc_attr( $modulo ) );
	foreach ( array_keys( $modulos ) as $m ) {
		if ( $m ) {
			printf( '<option value="%s">', esc_attr( $m ) );
		}
	}
	echo '</datalist></p></div><div>';
	echo '<p><label for="sarp_l_tipo"><b>Tipo de lección</b></label><br><select id="sarp_l_tipo" name="sarpl[tipo]" class="widefat">';
	foreach ( sarp_tipos_leccion() as $k => $v ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $k ), selected( $tipo, $k, false ), esc_html( $v ) );
	}
	echo '</select></p>';
	printf( '<p><label for="sarp_l_min"><b>Duración estimada (minutos)</b></label><br><input type="number" min="1" max="600" id="sarp_l_min" name="sarpl[minutos]" value="%s" class="small-text"></p>', esc_attr( (int) get_post_meta( $post->ID, '_sar_minutos', true ) ?: '' ) );
	echo '</div></div>';

	// Video.
	printf( '<div class="sarp-tipo sarp-tipo-video"><p><label for="sarp_l_video"><b>Enlace del video</b></label><br><input type="url" id="sarp_l_video" class="widefat" name="sarpl[video]" value="%s" placeholder="https://www.youtube.com/watch?v=… · https://vimeo.com/… · o un .mp4 de la biblioteca de medios"></p><p class="description">Pegue el enlace de YouTube o Vimeo (puede ser «no listado») o el enlace de un archivo MP4 subido a Medios. Debajo del video se muestra el texto del editor.</p></div>',
		esc_attr( get_post_meta( $post->ID, '_sar_video', true ) ) );

	// Evaluación.
	$preg = sarp_preguntas( $post->ID );
	echo '<div class="sarp-tipo sarp-tipo-evaluacion">';
	printf( '<p><label><b>Nota mínima para aprobar (%%)</b> <input type="number" min="1" max="100" class="small-text" name="sarpl[nota_minima]" value="%d"></label> &nbsp; <label><b>Intentos permitidos</b> <input type="number" min="0" max="50" class="small-text" name="sarpl[intentos]" value="%d"> <span class="description">(0 = sin límite)</span></label> &nbsp; <label><input type="checkbox" name="sarpl[final]" value="1" %s> <b>Evaluación final del curso</b></label></p>',
		(int) ( get_post_meta( $post->ID, '_sar_nota_minima', true ) ? get_post_meta( $post->ID, '_sar_nota_minima', true ) : sarp_ajustes()['nota_minima'] ),
		(int) get_post_meta( $post->ID, '_sar_intentos', true ), checked( 1, (int) get_post_meta( $post->ID, '_sar_final', true ), false ) );
	echo '<p class="description">Las respuestas correctas nunca se envían al navegador del estudiante: la nota se calcula en el servidor.</p>';
	echo '<div id="sarp-preguntas"></div><p><button type="button" class="button" id="sarp-add-q">+ Agregar pregunta</button></p>';
	printf( '<input type="hidden" name="sarpl[preguntas]" id="sarp-preguntas-json" value="%s">', esc_attr( wp_json_encode( $preg, JSON_UNESCAPED_UNICODE ) ) );
	echo '</div>';

	// Taller.
	echo '<div class="sarp-tipo sarp-tipo-taller">';
	printf( '<p><label><input type="checkbox" name="sarpl[archivo]" value="1" %s> El estudiante puede adjuntar un archivo (PDF, Word, Excel, JPG o PNG)</label></p>', checked( 1, (int) get_post_meta( $post->ID, '_sar_archivo', true ) || 'auto-draft' === $post->post_status, false ) );
	echo '<p class="description">Escriba en el editor las instrucciones del taller. El estudiante responde con texto y/o un archivo, y el instructor lo califica en <b>Campus SAR › Talleres por revisar</b>.</p></div>';
}

add_action( 'save_post_sar_leccion', function ( $id ) {
	if ( ! isset( $_POST['sarp_leccion_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sarp_leccion_nonce'] ), 'sarp_leccion_' . $id ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$in   = isset( $_POST['sarpl'] ) && is_array( $_POST['sarpl'] ) ? wp_unslash( $_POST['sarpl'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$tipo = isset( sarp_tipos_leccion()[ $in['tipo'] ?? '' ] ) ? $in['tipo'] : 'lectura';
	$curso = absint( $in['curso'] ?? 0 );
	if ( $curso && 'sar_curso' === get_post_type( $curso ) ) {
		$antes = (int) get_post_meta( $id, '_sar_curso', true );
		update_post_meta( $id, '_sar_curso', $curso );
		// Una lección nueva va al final del curso.
		if ( $antes !== $curso && ! get_post_field( 'menu_order', $id ) ) {
			remove_all_actions( 'save_post_sar_leccion' );
			wp_update_post( array( 'ID' => $id, 'menu_order' => count( sarp_lecciones( $curso, array( 'publish', 'draft' ) ) ) + 1 ) );
		}
	}
	update_post_meta( $id, '_sar_modulo', sarp_txt( $in['modulo'] ?? '', 150 ) );
	update_post_meta( $id, '_sar_tipo', $tipo );
	update_post_meta( $id, '_sar_minutos', min( 600, absint( $in['minutos'] ?? 0 ) ) );
	update_post_meta( $id, '_sar_video', esc_url_raw( $in['video'] ?? '', array( 'http', 'https' ) ) );
	update_post_meta( $id, '_sar_nota_minima', max( 1, min( 100, absint( $in['nota_minima'] ?? 80 ) ) ) );
	update_post_meta( $id, '_sar_intentos', min( 50, absint( $in['intentos'] ?? 0 ) ) );
	update_post_meta( $id, '_sar_final', ! empty( $in['final'] ) ? 1 : 0 );
	update_post_meta( $id, '_sar_archivo', ! empty( $in['archivo'] ) ? 1 : 0 );
	// Preguntas: se valida cada una (texto, 2 a 8 opciones, respuesta correcta dentro del rango).
	$raw   = json_decode( (string) ( $in['preguntas'] ?? '[]' ), true );
	$clean = array();
	foreach ( is_array( $raw ) ? $raw : array() as $q ) {
		$p    = sarp_txt( $q['pregunta'] ?? '', 500 );
		$opts = array_values( array_filter( array_map( function ( $o ) {
			return sarp_txt( $o, 300 );
		}, is_array( $q['opciones'] ?? null ) ? array_slice( $q['opciones'], 0, 8 ) : array() ), 'strlen' ) );
		$ok = (int) ( $q['correcta'] ?? -1 );
		if ( $p && count( $opts ) >= 2 && $ok >= 0 && $ok < count( $opts ) ) {
			$clean[] = array( 'pregunta' => $p, 'opciones' => $opts, 'correcta' => $ok, 'explicacion' => sarp_txt( $q['explicacion'] ?? '', 500 ) );
		}
	}
	update_post_meta( $id, '_sar_preguntas', wp_slash( wp_json_encode( array_slice( $clean, 0, 100 ), JSON_UNESCAPED_UNICODE ) ) );
} );

/* Columnas del listado de lecciones. */
add_filter( 'manage_sar_leccion_posts_columns', function ( $c ) {
	return array_slice( $c, 0, 2, true ) + array( 'sar_curso' => 'Curso', 'sar_modulo' => 'Módulo', 'sar_tipo' => 'Tipo' ) + $c;
} );
add_action( 'manage_sar_leccion_posts_custom_column', function ( $col, $id ) {
	if ( 'sar_curso' === $col ) {
		$c = (int) get_post_meta( $id, '_sar_curso', true );
		echo $c ? '<a href="' . esc_url( get_edit_post_link( $c ) ) . '">' . esc_html( get_the_title( $c ) ) . '</a>' : '—';
	} elseif ( 'sar_modulo' === $col ) {
		echo esc_html( get_post_meta( $id, '_sar_modulo', true ) );
	} elseif ( 'sar_tipo' === $col ) {
		echo esc_html( sarp_tipos_leccion()[ sarp_tipo( $id ) ] );
	}
}, 10, 2 );
add_filter( 'manage_sar_curso_posts_columns', function ( $c ) {
	return array_slice( $c, 0, 2, true ) + array( 'sar_lecc' => 'Lecciones', 'sar_est' => 'Estudiantes' ) + $c;
} );
add_action( 'manage_sar_curso_posts_custom_column', function ( $col, $id ) {
	global $wpdb;
	if ( 'sar_lecc' === $col ) {
		echo (int) count( sarp_lecciones( $id ) );
	} elseif ( 'sar_est' === $col ) {
		echo (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . sarp_t( 'matriculas' ) . ' WHERE curso_id=%d', $id ) ); // phpcs:ignore
	}
}, 10, 2 );

/* Al ver «Volver al curso» después de editar una lección. */
add_action( 'edit_form_top', function ( $post ) {
	if ( 'sar_leccion' === $post->post_type ) {
		$c = (int) get_post_meta( $post->ID, '_sar_curso', true );
		if ( ! $c && isset( $_GET['sar_curso'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$c = absint( $_GET['sar_curso'] ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( $c ) {
			echo '<p><a href="' . esc_url( get_edit_post_link( $c ) ) . '">← Volver al curso «' . esc_html( get_the_title( $c ) ) . '»</a></p>';
		}
	}
} );

/* ---------- Catálogo del campus original (Moodle): 50 cursos en 6 áreas ---------- */
function sarp_catalogo() {
	static $c = null;
	if ( null === $c ) {
		$f = SARP_DIR . 'datos/catalogo-campus-moodle.json';
		$c = file_exists( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$c = is_array( $c ) ? $c : array();
	}
	return $c;
}
function sarp_curso_por_titulo( $titulo ) {
	$q = get_posts( array( 'post_type' => 'sar_curso', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'title' => $titulo, 'numberposts' => 1, 'fields' => 'ids' ) );
	return $q ? (int) $q[0] : 0;
}
/** Área de un curso (meta _sar_area); los cursos sin área van a «Otros cursos». */
function sarp_area_curso( $id ) {
	$a = (string) get_post_meta( $id, '_sar_area', true );
	return '' !== $a ? $a : 'Otros cursos';
}
/** Cursos publicados agrupados por área, en el orden del catálogo. */
function sarp_cursos_por_area( $solo_abiertos = false ) {
	$out = array();
	foreach ( array_keys( sarp_catalogo() ) as $a ) {
		$out[ $a ] = array();
	}
	foreach ( sarp_cursos( $solo_abiertos ) as $c ) {
		$out[ sarp_area_curso( $c->ID ) ][] = $c;
	}
	return array_filter( $out );
}
/** Crea o publica los cursos del catálogo que falten. Devuelve cuántos cambió. */
function sarp_publicar_catalogo() {
	$n = 0;
	foreach ( sarp_catalogo() as $area => $titulos ) {
		foreach ( $titulos as $i => $t ) {
			$id = sarp_curso_por_titulo( $t );
			if ( $id && ! get_post_meta( $id, '_sar_portada', true ) && ! has_post_thumbnail( $id ) ) {
				update_post_meta( $id, '_sar_portada', sarp_foto_sugerida( $t, $area ) );
			}
			if ( $id ) {
				if ( 'publish' !== get_post_status( $id ) ) {
					wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
					update_post_meta( $id, '_sar_inscripcion', 'abierta' );
					$n++;
				}
				if ( ! get_post_meta( $id, '_sar_area', true ) ) {
					update_post_meta( $id, '_sar_area', $area );
				}
				continue;
			}
			$id = wp_insert_post( array( 'post_type' => 'sar_curso', 'post_status' => 'publish', 'post_title' => $t, 'post_content' => '', 'menu_order' => $i ), true );
			if ( ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_sar_area', $area );
				update_post_meta( $id, '_sar_portada', sarp_foto_sugerida( $t, $area ) );
				update_post_meta( $id, '_sar_nombre_cert', mb_strtoupper( $t ) );
				update_post_meta( $id, '_sar_inscripcion', 'abierta' );
				$n++;
			}
		}
	}
	// Los cursos de ejemplo con contenido también se ubican en su área.
	$ejemplos = array(
		'Fundamentos del riesgo locativo'                => 'Riesgos laborales por fuente',
		'Orden, aseo, señalización e higiene'            => 'Riesgos laborales por fuente',
		'Jerarquía de controles de riesgos'              => 'Gestión del SG-SST',
		'Taller de inspección de condiciones locativas'  => 'Gestión del SG-SST',
	);
	foreach ( $ejemplos as $t => $area ) {
		$id = sarp_curso_por_titulo( $t );
		if ( $id && ! get_post_meta( $id, '_sar_area', true ) ) {
			update_post_meta( $id, '_sar_area', $area );
		}
	}
	return $n;
}
/** Foto de portada por tema del curso (fotos del material del instituto en assets/cursos/). */
function sarp_foto_sugerida( $titulo, $area ) {
	$t     = remove_accents( mb_strtolower( $titulo ) );
	$clave = array( 'quimico' => 'derrame', 'orden y aseo' => 'limpieza', 'almacenamiento' => 'bodega', 'proteccion' => 'epp', 'epi' => 'epp', 'energias' => 'aislamiento', 'maquinaria' => 'montacargas', 'mecanico' => 'guarda', 'alturas' => 'caida', 'inspecciones' => 'medicion', 'fisico' => 'ventilacion', 'mercancias' => 'cisterna', 'electrico' => 'cortina', 'locativo' => 'pared', 'alto riesgo' => 'confinamiento', 'contingencias' => 'senales', 'emergencias' => 'senales' );
	foreach ( $clave as $k => $f ) {
		if ( false !== strpos( $t, $k ) ) {
			return SARP_URL . 'assets/cursos/' . $f . '.jpg';
		}
	}
	$por_area = array( 'Riesgos laborales por fuente' => 'aislamiento', 'Tareas de alto riesgo y operación segura' => 'caida', 'Gestión del SG-SST' => 'admin', 'Seguridad vial' => 'montacargas', 'Emergencias y primeros auxilios' => 'senales', 'Bienestar, psicosocial y ética' => 'office' );
	return SARP_URL . 'assets/cursos/' . ( $por_area[ $area ] ?? 'portada-generica' ) . '.jpg';
}
// Sitios donde el plugin ya estaba activo: publica el catálogo una vez.
add_action( 'init', function () {
	if ( '1' !== get_option( 'sarp_catalogo_v2' ) && post_type_exists( 'sar_curso' ) ) {
		update_option( 'sarp_catalogo_v2', '1', false );
		sarp_publicar_catalogo();
	}
}, 99 );
