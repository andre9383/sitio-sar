<?php
/**
 * Podcast del Instituto SAR.
 *
 * El administrador agrega episodios en Panel del campus › Podcast (título, descripción, imagen, audio o enlace de
 * YouTube o Spotify) y elige dónde se ven: en la página web, en el campus o en ambos.
 * - Página pública: /podcast/ (código corto [sar_podcast]).
 * - Campus: /campus-virtual/?vista=podcast, para estudiantes con sesión.
 */

defined( 'ABSPATH' ) || exit;

function sarp_podcast_lugares() {
	return array(
		'ambos'  => 'Página web y campus',
		'web'    => 'Solo la página web',
		'campus' => 'Solo el campus (estudiantes con sesión)',
	);
}

add_action( 'init', 'sarp_podcast_tipo' );
function sarp_podcast_tipo() {
	register_post_type( 'sar_podcast', array(
		'labels'              => array(
			'name'               => 'Podcast',
			'singular_name'      => 'Episodio',
			'add_new'            => 'Nuevo episodio',
			'add_new_item'       => 'Nuevo episodio',
			'edit_item'          => 'Editar episodio',
			'all_items'          => 'Podcast',
			'search_items'       => 'Buscar episodios',
			'not_found'          => 'Aún no hay episodios. Pulse «Nuevo episodio» para agregar el primero.',
			'not_found_in_trash' => 'No hay episodios en la papelera.',
			'featured_image'     => 'Imagen del episodio',
			'set_featured_image' => 'Elegir imagen',
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => 'sar-campus',
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'supports'            => array( 'title', 'editor', 'thumbnail' ),
		'capability_type'     => array( 'sar_curso', 'sar_cursos' ), // mismos permisos que los cursos
		'map_meta_cap'        => true,
	) );
}
add_filter( 'use_block_editor_for_post_type', function ( $usar, $tipo ) {
	return 'sar_podcast' === $tipo ? false : $usar;
}, 10, 2 );
add_filter( 'enter_title_here', function ( $t, $post ) {
	return 'sar_podcast' === $post->post_type ? 'Título del episodio' : $t;
}, 10, 2 );
add_filter( 'post_updated_messages', function ( $m ) {
	$ver              = ' <a href="' . esc_url( sarp_url_podcast() ) . '">Ver el podcast</a>';
	$m['sar_podcast'] = array( 1 => 'Episodio actualizado.' . $ver, 4 => 'Episodio actualizado.', 6 => 'Episodio publicado.' . $ver, 7 => 'Episodio guardado.', 9 => 'Episodio programado.', 10 => 'Borrador guardado.' );
	return $m;
} );

/* ---------- Página pública ---------- */
/** Crea /podcast/ una sola vez. Si ya hay una página con esa dirección, le agrega el podcast sin borrar su texto. */
add_action( 'init', function () {
	if ( false !== get_option( 'sarp_pagina_podcast' ) || ! add_option( 'sarp_pagina_podcast', 0 ) ) {
		return;
	}
	$p = get_page_by_path( 'podcast' );
	if ( $p ) {
		$id = $p->ID;
		if ( ! has_shortcode( $p->post_content, 'sar_podcast' ) ) {
			wp_update_post( array( 'ID' => $id, 'post_content' => trim( $p->post_content . "\n\n[sar_podcast]" ) ) );
		}
	} else {
		$id = wp_insert_post( array( 'post_title' => 'Podcast', 'post_name' => 'podcast', 'post_content' => '[sar_podcast]', 'post_status' => 'publish', 'post_type' => 'page' ) );
	}
	update_option( 'sarp_pagina_podcast', (int) $id );
}, 30 );

/** Dirección de la página del podcast, o '' si el administrador la quitó. */
function sarp_url_podcast( $args = array() ) {
	$id = (int) get_option( 'sarp_pagina_podcast' );
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		return '';
	}
	return $args ? add_query_arg( $args, get_permalink( $id ) ) : (string) get_permalink( $id );
}

/* ---------- Datos ---------- */
/** Episodios publicados que se ven en «web» o «campus», del más nuevo al más antiguo. */
function sarp_podcast_episodios( $donde = 'web', $cuantos = -1 ) {
	return get_posts( array(
		'post_type'   => 'sar_podcast',
		'post_status' => 'publish',
		'numberposts' => $cuantos,
		'meta_query'  => array( array( 'key' => '_sar_donde', 'value' => array( 'ambos', $donde ), 'compare' => 'IN' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
}

function sarp_podcast_meta( $id ) {
	$g = function ( $k ) use ( $id ) {
		return (string) get_post_meta( $id, '_sar_' . $k, true );
	};
	$foto = get_the_post_thumbnail_url( $id, 'large' );
	if ( ! $foto ) {
		$propia = 'assets/portadas/' . ( $id % 2 ? 'podcast.webp' : 'microfono.webp' );
		$foto   = is_file( SARP_DIR . $propia ) ? SARP_URL . $propia : '';
	}
	return array(
		'medio'    => $g( 'medio' ),
		'numero'   => $g( 'numero' ),
		'invitado' => $g( 'invitado' ),
		'duracion' => $g( 'duracion' ),
		'donde'    => isset( sarp_podcast_lugares()[ $g( 'donde' ) ] ) ? $g( 'donde' ) : 'ambos',
		'foto'     => $foto,
	);
}

/** Qué es el enlace del episodio: audio, youtube, spotify, otro o '' (con el dato que necesita el reproductor). */
function sarp_podcast_medio( $url ) {
	if ( ! $url ) {
		return array( '', '' );
	}
	if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
		return array( 'youtube', 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&autoplay=1' );
	}
	if ( preg_match( '~open\.spotify\.com/(?:intl-[a-z]+/)?(?:embed/)?(episode|show)/([A-Za-z0-9]+)~', $url, $m ) ) {
		return array( 'spotify', 'https://open.spotify.com/embed/' . $m[1] . '/' . $m[2] );
	}
	if ( preg_match( '~\.(mp3|m4a|aac|ogg|oga|opus|wav)(\?.*)?$~i', $url ) ) {
		return array( 'audio', $url );
	}
	return array( 'otro', $url );
}

/* ---------- Presentación ---------- */
function sarp_podcast_recursos() {
	wp_enqueue_style( 'sarp-podcast', SARP_URL . 'assets/podcast.css', array(), SARP_VERSION );
	wp_enqueue_script( 'sarp-podcast', SARP_URL . 'assets/podcast.js', array(), SARP_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', function () {
	$id = (int) get_option( 'sarp_pagina_podcast' );
	if ( is_front_page() || ( $id && is_page( $id ) ) || is_page( (int) get_option( 'sarp_pagina_campus' ) ) ) {
		sarp_podcast_recursos();
	}
} );

/** Reproductor: sin JavaScript queda el control normal del navegador o el enlace. Los de otros sitios cargan al pulsar. */
function sarp_podcast_reproductor( $ep ) {
	list( $tipo, $dato ) = sarp_podcast_medio( sarp_podcast_meta( $ep->ID )['medio'] );
	$nombre = esc_attr( $ep->post_title );
	if ( 'audio' === $tipo ) {
		return '<div class="sarp-pod__audio" data-pod-audio data-titulo="' . $nombre . '"><audio controls preload="none" src="' . esc_url( $dato ) . '"></audio></div>';
	}
	if ( 'youtube' === $tipo || 'spotify' === $tipo ) {
		$url = sarp_podcast_meta( $ep->ID )['medio'];
		return '<div class="sarp-pod__ext" data-pod-ext="' . esc_url( $dato ) . '" data-tipo="' . esc_attr( $tipo ) . '" data-titulo="' . $nombre . '"><a class="sarp-pod__boton" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . sarp_icono( 'play' ) . ( 'youtube' === $tipo ? 'Ver el episodio' : 'Escuchar en Spotify' ) . '</a></div>';
	}
	return 'otro' === $tipo ? '<a class="sarp-pod__boton" href="' . esc_url( $dato ) . '" target="_blank" rel="noopener">' . sarp_icono( 'play' ) . 'Escuchar el episodio</a>' : '';
}

function sarp_podcast_tarjetas( $episodios, $base = '' ) {
	sarp_podcast_recursos();
	$base = $base ? $base : sarp_url_podcast();
	$h    = '<ul class="sarp-pod">';
	foreach ( $episodios as $i => $ep ) {
		$m    = sarp_podcast_meta( $ep->ID );
		$url  = add_query_arg( 'episodio', $ep->ID, $base );
		$sub  = implode( ' · ', array_filter( array( $m['numero'] ? 'Episodio ' . $m['numero'] : '', get_the_date( '', $ep ), $m['duracion'] ) ) );
		$txt  = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $ep->post_content ) ), 24 );
		$h   .= '<li class="sarp-pod__ep sarc-anim revelar" style="--d:' . (int) ( $i % 3 ) * 80 . 'ms;--retraso:' . (int) ( $i % 3 ) * 80 . 'ms">'
			. '<a class="sarp-pod__foto" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . ( $m['foto'] ? '<img src="' . esc_url( $m['foto'] ) . '" alt="" loading="lazy" decoding="async">' : sarp_icono( 'microfono' ) ) . '</a>'
			. '<div class="sarp-pod__txt"><p class="sarp-pod__sub">' . esc_html( $sub ) . '</p><h3><a href="' . esc_url( $url ) . '">' . esc_html( $ep->post_title ) . '</a></h3>'
			. ( $m['invitado'] ? '<p class="sarp-pod__inv">Con ' . esc_html( $m['invitado'] ) . '</p>' : '' )
			. ( $txt ? '<p>' . esc_html( $txt ) . '</p>' : '' ) . sarp_podcast_reproductor( $ep ) . '</div></li>';
	}
	return $h . '</ul>';
}

/** Lista de episodios o, con ?episodio=ID, uno solo. La usan la página pública y el campus. */
function sarp_podcast_vista( $donde, $base ) {
	$id = isset( $_GET['episodio'] ) ? absint( $_GET['episodio'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$eps = sarp_podcast_episodios( $donde );
	if ( $id ) {
		$ep = get_post( $id );
		if ( $ep && in_array( $id, wp_list_pluck( $eps, 'ID' ), true ) ) {
			$m   = sarp_podcast_meta( $id );
			$sub = implode( ' · ', array_filter( array( $m['numero'] ? 'Episodio ' . $m['numero'] : '', get_the_date( '', $ep ), $m['duracion'], $m['invitado'] ? 'Con ' . $m['invitado'] : '' ) ) );
			$h   = '<article class="sarp-pod-uno"><p><a class="sarp-pod-uno__volver" href="' . esc_url( $base ) . '">← Todos los episodios</a></p>'
				. '<div class="sarp-pod-uno__cab">' . ( $m['foto'] ? '<img src="' . esc_url( $m['foto'] ) . '" alt="">' : '' )
				. '<div><p class="sarp-pod__sub">' . esc_html( $sub ) . '</p><h2>' . esc_html( $ep->post_title ) . '</h2>' . sarp_podcast_reproductor( $ep ) . '</div></div>'
				. '<div class="sarp-pod-uno__txt">' . wp_kses_post( wpautop( strip_shortcodes( $ep->post_content ) ) ) . '</div></article>';
			$otros = array_slice( array_filter( $eps, function ( $e ) use ( $id ) {
				return $e->ID !== $id;
			} ), 0, 3 );
			return $h . ( $otros ? '<h2 class="sarp-pod__mas">Más episodios</h2>' . sarp_podcast_tarjetas( $otros, $base ) : '' );
		}
		status_header( 404 );
	}
	if ( $eps ) {
		return sarp_podcast_tarjetas( $eps, $base );
	}
	$h = '<div class="sarp-pod-vacio">' . sarp_icono( 'microfono' ) . '<div><h2>Estamos preparando el primer episodio</h2><p>Aquí podrá escuchar conversaciones sobre trabajo seguro, oficios y formación.</p>';
	if ( current_user_can( 'edit_sar_cursos' ) ) {
		$h .= '<a class="sarp-pod__boton" href="' . esc_url( admin_url( 'post-new.php?post_type=sar_podcast' ) ) . '">Agregar el primer episodio</a>';
	}
	return $h . '</div></div>';
}

add_shortcode( 'sar_podcast', function () {
	sarp_podcast_recursos();
	$h = '';
	if ( current_user_can( 'edit_sar_cursos' ) && sarp_podcast_episodios( 'web', 1 ) ) {
		$h = '<p class="sarp-pod-admin"><a class="sarp-pod__boton" href="' . esc_url( admin_url( 'edit.php?post_type=sar_podcast' ) ) . '">Administrar episodios</a></p>';
	}
	return '<div class="sarp-pod-pagina">' . $h . sarp_podcast_vista( 'web', sarp_url_podcast() ) . '</div>';
} );

/** Título de la pestaña del navegador cuando se abre un episodio. */
add_filter( 'document_title_parts', function ( $t ) {
	$id  = isset( $_GET['episodio'] ) ? absint( $_GET['episodio'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$pag = (int) get_option( 'sarp_pagina_podcast' );
	if ( $id && $pag && is_page( $pag ) && 'sar_podcast' === get_post_type( $id ) && 'publish' === get_post_status( $id ) && 'campus' !== sarp_podcast_meta( $id )['donde'] ) {
		$t['title'] = get_the_title( $id ) . ' · Podcast';
	}
	return $t;
} );

/* ---------- Panel: formulario del episodio ---------- */
add_action( 'add_meta_boxes_sar_podcast', function () {
	add_meta_box( 'sarp_podcast', 'Audio y datos del episodio', 'sarp_mb_podcast', 'sar_podcast', 'normal', 'high' );
} );
function sarp_mb_podcast( $post ) {
	wp_nonce_field( 'sarp_podcast_' . $post->ID, 'sarp_podcast_nonce' );
	wp_enqueue_media();
	$m   = sarp_podcast_meta( $post->ID );
	$max = size_format( wp_max_upload_size() );
	?>
	<p><label for="sarp_medio"><b>Audio del episodio</b></label></p>
	<p class="sarp-pod-campo"><input type="url" class="widefat" id="sarp_medio" name="sarp[medio]" value="<?php echo esc_attr( $m['medio'] ); ?>" placeholder="https://…"> <button type="button" class="button button-primary" data-sarp-audio>Subir o elegir audio</button></p>
	<p class="description">Suba un archivo de audio (MP3 o M4A, hasta <?php echo esc_html( $max ); ?> en este servidor) o pegue el enlace del episodio en YouTube o Spotify. Si el audio pesa más, use YouTube o Spotify.</p>
	<div data-sarp-prueba><?php if ( 'audio' === sarp_podcast_medio( $m['medio'] )[0] ) : ?><audio controls preload="none" src="<?php echo esc_url( $m['medio'] ); ?>" style="width:100%"></audio><?php endif; ?></div>
	<div class="sarp-cols"><div>
		<p><label for="sarp_numero"><b>Número de episodio</b></label><br><input type="number" min="0" max="9999" class="widefat" id="sarp_numero" name="sarp[numero]" value="<?php echo esc_attr( $m['numero'] ); ?>"></p>
		<p><label for="sarp_duracion"><b>Duración</b></label><br><input class="widefat" id="sarp_duracion" name="sarp[duracion]" value="<?php echo esc_attr( $m['duracion'] ); ?>" placeholder="Ejemplo: 12 min"><span class="description">Se llena sola cuando sube el audio.</span></p>
	</div><div>
		<p><label for="sarp_invitado"><b>Quién participa</b></label><br><input class="widefat" id="sarp_invitado" name="sarp[invitado]" value="<?php echo esc_attr( $m['invitado'] ); ?>" placeholder="Nombre y cargo"></p>
		<p><label for="sarp_donde"><b>Dónde se publica</b></label><br><select class="widefat" id="sarp_donde" name="sarp[donde]">
			<?php foreach ( sarp_podcast_lugares() as $k => $v ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m['donde'], $k ); ?>><?php echo esc_html( $v ); ?></option><?php endforeach; ?>
		</select></p>
	</div></div>
	<p class="description">La descripción se escribe en el editor de arriba. La foto se elige en «Imagen del episodio»; si no elige una, se usa una foto de estudio.</p>
	<?php
}

add_action( 'save_post_sar_podcast', function ( $id ) {
	if ( ! isset( $_POST['sarp_podcast_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sarp_podcast_nonce'] ), 'sarp_podcast_' . $id ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$in = isset( $_POST['sarp'] ) && is_array( $_POST['sarp'] ) ? wp_unslash( $_POST['sarp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	update_post_meta( $id, '_sar_medio', esc_url_raw( trim( (string) ( $in['medio'] ?? '' ) ), array( 'https', 'http' ) ) );
	update_post_meta( $id, '_sar_numero', '' === ( $in['numero'] ?? '' ) ? '' : min( 9999, absint( $in['numero'] ) ) );
	update_post_meta( $id, '_sar_duracion', sarp_txt( $in['duracion'] ?? '', 40 ) );
	update_post_meta( $id, '_sar_invitado', sarp_txt( $in['invitado'] ?? '', 150 ) );
	update_post_meta( $id, '_sar_donde', isset( sarp_podcast_lugares()[ $in['donde'] ?? '' ] ) ? $in['donde'] : 'ambos' );
} );

/* Lista del panel */
add_filter( 'manage_sar_podcast_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'Episodio', 'sarp_audio' => 'Audio', 'sarp_donde' => 'Dónde se ve', 'date' => 'Fecha' );
} );
add_action( 'manage_sar_podcast_posts_custom_column', function ( $col, $id ) {
	$m = sarp_podcast_meta( $id );
	if ( 'sarp_donde' === $col ) {
		echo esc_html( sarp_podcast_lugares()[ $m['donde'] ] );
	} elseif ( 'sarp_audio' === $col ) {
		$t = array( 'audio' => 'Archivo de audio', 'youtube' => 'YouTube', 'spotify' => 'Spotify', 'otro' => 'Enlace', '' => 'Falta el audio' );
		echo esc_html( $t[ sarp_podcast_medio( $m['medio'] )[0] ] . ( $m['duracion'] ? ' · ' . $m['duracion'] : '' ) );
	}
}, 10, 2 );
