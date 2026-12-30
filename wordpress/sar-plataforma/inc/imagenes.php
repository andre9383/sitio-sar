<?php
/**
 * Panel › Imágenes: cambiar cualquier foto de la página web, del campus y de los cursos desde un solo lugar.
 *
 * - No se toca ningún archivo del tema ni del plugin: la foto nueva queda en la Biblioteca de medios y se anota en el
 *   mismo dato que ya usa cada pantalla (imagen destacada, foto del área, ajuste del tema) o en la opción
 *   «sarp_imagenes» para las que antes eran fijas.
 * - El navegador recorta la foto a la medida del espacio antes de subirla (assets/imagenes.js), así que el diseño no cambia.
 * - «Volver a la original» quita esa anotación y reaparece la foto incluida.
 *
 * Cada espacio tiene una clave: web:portada, campus:ingreso, area:12, post:95 o cont:120:0:a1b2c3d4 (imagen 0 del texto
 * de la lección 120; el final es la huella de su dirección, para no cambiar otra si la lección se editó mientras tanto).
 *
 * El formato del certificado queda por fuera a propósito: es el documento institucional.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Fotos elegidas para los espacios que antes eran fijos ---------- */
/** Id de la foto elegida para un espacio fijo, o 0 si usa la original. */
function sarp_img_elegida( $clave ) {
	$o  = get_option( 'sarp_imagenes', array() );
	$id = is_array( $o ) ? (int) ( $o[ $clave ] ?? 0 ) : 0;
	return $id && wp_attachment_is_image( $id ) ? $id : 0;
}
function sarp_img_elegir( $clave, $id ) {
	$o = get_option( 'sarp_imagenes', array() );
	$o = is_array( $o ) ? $o : array();
	if ( $id ) {
		$o[ $clave ] = (int) $id;
	} else {
		unset( $o[ $clave ] );
	}
	update_option( 'sarp_imagenes', $o );
}
// El tema (3.3.0 o posterior) pregunta por aquí: institucion, podcast, contacto y logo_blanco.
add_filter( 'sar_foto_elegida', function ( $id, $clave ) {
	$propia = sarp_img_elegida( 'web:' . $clave );
	return $propia ? $propia : $id;
}, 10, 2 );

/** Logo del panel y del ingreso: el mismo que se elige para la página web. */
function sarp_url_logo() {
	$id  = (int) get_theme_mod( 'custom_logo' );
	$url = $id ? wp_get_attachment_image_url( $id, 'full' ) : '';
	return $url ? $url : SARP_URL . 'assets/logo-sar.png';
}

/** Foto de la página de ingreso al campus: array( dirección, descripción ), o null. */
function sarp_foto_ingreso() {
	$id = sarp_img_elegida( 'campus:ingreso' );
	if ( $id ) {
		return array( wp_get_attachment_image_url( $id, 'full' ), (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	}
	return is_file( SARP_DIR . 'assets/portadas/campus.webp' ) ? array( SARP_URL . 'assets/portadas/campus.webp', 'Estudiante con audífonos toma apuntes frente al computador' ) : null;
}

/* ---------- Espacios ---------- */
/** El tema instalado permite cambiar las fotos que antes eran fijas. */
function sarp_img_tema_al_dia() {
	return defined( 'SAR_VERSION' ) && version_compare( SAR_VERSION, '3.3.0', '>=' );
}

/** Espacios fijos: nombre, dónde se ve, ancho y alto de salida, modo (foto | logo), consejo y dirección para verlo. */
function sarp_img_fijos() {
	$pag = function ( $slug, $ancla ) {
		return function_exists( 'sar_url_pagina' ) ? sar_url_pagina( $slug, $ancla ) : home_url( '/' );
	};
	$f = array();
	if ( defined( 'SAR_VERSION' ) ) {
		$f['web:portada']     = array( 'Foto principal de la portada', 'Lo primero que se ve al abrir la página web', 2400, 1350, 'foto', 'El título va sobre el lado izquierdo: deje lo importante hacia la derecha.', home_url( '/' ) );
		$f['web:institucion'] = array( 'Institución', 'Portada, sección «Institución», y encabezado de la página Institución', 1600, 1067, 'foto', '', $pag( 'institucion', '#inicio' ) );
		$f['web:podcast']     = array( 'Podcast', 'Portada, sección «Podcast», y encabezado de la página del podcast', 1600, 1067, 'foto', 'En la portada se ve un poco más angosta arriba y abajo.', sarp_url_podcast() );
		$f['web:contacto']    = array( 'Contáctanos', 'Final de la portada y encabezado de la página Contáctanos', 1600, 1067, 'foto', '', $pag( 'contactanos', '#sedes' ) );
		$f['web:logo']        = array( 'Logo de la parte de arriba', 'Página web, campus, panel e ingreso', 684, 294, 'logo', 'Mejor un PNG con fondo transparente o blanco.', home_url( '/' ) );
		$f['web:logo_blanco'] = array( 'Logo del pie de página', 'Final de todas las páginas, sobre fondo verde oscuro', 684, 294, 'logo', 'Use la versión blanca del logo en PNG con fondo transparente.', home_url( '/' ) );
	}
	$f['web:icono']      = array( 'Ícono de la pestaña', 'El dibujo pequeño junto al nombre de la página en el navegador', 512, 512, 'logo', 'Use solo el símbolo, sin letras pequeñas.', home_url( '/' ) );
	$f['campus:ingreso'] = array( 'Ingreso al campus', 'Fondo de la página donde el estudiante escribe su documento y contraseña', 1600, 1000, 'foto', 'Se ve oscurecida detrás del texto.', sarp_url_campus() );
	return $f;
}

/** Datos de un espacio a partir de su clave, o null si no existe o la persona no puede cambiarlo. */
function sarp_img_espacio( $clave ) {
	$p = explode( ':', (string) $clave );
	$e = array( 'clave' => $clave, 'nombre' => '', 'donde' => '', 'w' => 1600, 'h' => 1067, 'modo' => 'foto', 'consejo' => '', 'ver' => '', 'url' => '', 'propia' => false, 'aviso' => '', 'fijo' => false );
	if ( in_array( $p[0], array( 'web', 'campus' ), true ) ) {
		$f = sarp_img_fijos()[ $clave ] ?? null;
		if ( ! $f || ! current_user_can( 'web' === $p[0] ? 'manage_options' : SARP_CAP_ADMIN ) ) {
			return null;
		}
		list( $e['nombre'], $e['donde'], $e['w'], $e['h'], $e['modo'], $e['consejo'], $e['ver'] ) = $f;
		$ajuste = array( 'web:portada' => 'sar_portada_imagen', 'web:logo' => 'custom_logo' )[ $clave ] ?? '';
		if ( $ajuste ) {
			$id = (int) get_theme_mod( $ajuste );
		} else {
			$id = 'web:icono' === $clave ? (int) get_option( 'site_icon' ) : sarp_img_elegida( $clave );
		}
		$e['propia'] = $id && wp_attachment_is_image( $id );
		$e['url']    = $e['propia'] ? sarp_img_mini( $id ) : '';
		if ( ! $e['url'] ) {
			if ( 'web:portada' === $clave ) {
				$e['url'] = sar_foto_portada()['url'] ?? '';
			} elseif ( 'web:logo' === $clave || 'web:logo_blanco' === $clave ) {
				$e['url'] = SAR_URI . '/assets/img/logo-sar' . ( 'web:logo' === $clave ? '' : '-blanco' ) . '.png';
			} elseif ( 'campus:ingreso' === $clave ) {
				$e['url'] = sarp_foto_ingreso()[0] ?? '';
			} elseif ( 'web:icono' !== $clave ) {
				$e['url'] = sar_foto_pro( $p[1] )['url'] ?? '';
			}
		}
		$e['fijo'] = in_array( $clave, array( 'web:institucion', 'web:podcast', 'web:contacto', 'web:logo_blanco' ), true ) && ! sarp_img_tema_al_dia();
	} elseif ( 'area' === $p[0] ) {
		$t = get_term( absint( $p[1] ?? 0 ), 'area' );
		if ( ! $t instanceof WP_Term || ! function_exists( 'sar_foto_area' ) || ! current_user_can( 'manage_options' ) ) {
			return null;
		}
		$id          = (int) get_term_meta( $t->term_id, '_sar_imagen_id', true );
		$e['nombre'] = $t->name;
		$e['donde']  = 'Área: galería de la portada y página del área';
		$e['propia'] = $id && wp_attachment_is_image( $id );
		$e['url']    = $e['propia'] ? sarp_img_mini( $id ) : ( sar_foto_area( $t )['url'] ?? '' );
		$e['ver']    = get_term_link( $t );
	} elseif ( 'post' === $p[0] ) {
		$post = get_post( absint( $p[1] ?? 0 ) );
		if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
			return null;
		}
		$campus = in_array( $post->post_type, array( 'sar_curso', 'sar_podcast' ), true );
		if ( ! current_user_can( $campus ? SARP_CAP_ADMIN : 'manage_options' ) ) {
			return null;
		}
		$e['nombre'] = $post->post_title;
		$e['propia'] = has_post_thumbnail( $post );
		$e['url']    = $e['propia'] ? sarp_img_mini( (int) get_post_thumbnail_id( $post ) ) : '';
		if ( 'sar_curso' === $post->post_type ) {
			$e['donde'] = 'Portada del curso: catálogo, página del curso y cursos de la portada web';
			$e['h']     = 1000;
			$e['url']   = $e['url'] ? $e['url'] : sarp_curso_meta( $post->ID )['portada'];
			$e['ver']   = sarp_url_campus( array( 'curso' => $post->ID ) );
		} elseif ( 'sar_podcast' === $post->post_type ) {
			$e['donde'] = 'Episodio del podcast';
			$e['h']     = 900;
			$e['url']   = $e['url'] ? $e['url'] : sarp_podcast_meta( $post->ID )['foto'];
			$e['ver']   = sarp_url_podcast( array( 'episodio' => $post->ID ) );
		} elseif ( 'programa' === $post->post_type && function_exists( 'sar_foto_programa' ) ) {
			$e['donde'] = 'Programa: tarjeta y página del programa';
			$e['url']   = $e['url'] ? $e['url'] : ( sar_foto_programa( $post )['url'] ?? '' );
			$e['ver']   = get_permalink( $post );
		} elseif ( 'post' === $post->post_type ) {
			$e['donde'] = 'Publicación: tarjeta y encabezado';
			$e['ver']   = get_permalink( $post );
		} else {
			return null;
		}
		$e['ver'] = 'publish' === $post->post_status || 'sar_curso' === $post->post_type ? $e['ver'] : '';
	} elseif ( 'cont' === $p[0] ) {
		$post = get_post( absint( $p[1] ?? 0 ) );
		$img  = $post && in_array( $post->post_type, array( 'sar_curso', 'sar_leccion' ), true ) ? ( sarp_img_del_texto( $post->post_content )[ (int) ( $p[2] ?? -1 ) ] ?? null ) : null;
		if ( ! $img || ! hash_equals( $img['huella'], (string) ( $p[3] ?? '' ) ) || ! current_user_can( SARP_CAP_ADMIN ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return null;
		}
		$orig        = get_post_meta( $post->ID, '_sar_img_orig', true );
		$e['nombre'] = $post->post_title;
		$e['donde']  = $img['alt'];
		$e['w']      = 1600;
		$e['h']      = 0; // sin recorte: conserva la forma de la foto
		$e['modo']   = 'libre';
		$e['propia'] = is_array( $orig ) && isset( $orig[ $img['src'] ] );
		// Lo que ve el estudiante: algunas ilustraciones antiguas se muestran cambiadas (ver fotos.php).
		$e['url']    = sarp_img_del_texto( sarp_fotos_leccion( $img['tag'] ) )[0]['src'] ?? $img['src'];
		$e['ver']    = sarp_url_campus( 'sar_leccion' === $post->post_type ? array( 'leccion' => $post->ID ) : array( 'curso' => $post->ID ) );
		if ( ! $e['propia'] && ( false !== stripos( $img['alt'], 'Inspecci' ) || preg_match( '#assets/cursos/(pared|montacargas)\.jpg#', $img['src'] ) ) ) {
			$e['aviso'] = 'Esta foto es un ejercicio: el texto de la lección describe los peligros que se ven en ella. Si la cambia, corrija también ese texto.';
		} elseif ( ! $e['propia'] && false !== strpos( $img['src'], '/diapositivas/' ) ) {
			$e['aviso'] = 'Es una diapositiva y puede tener información del curso. Revise que la imagen nueva diga lo mismo.';
		}
	} else {
		return null;
	}
	return $e;
}

/** Vista previa liviana de una foto de la Biblioteca. */
function sarp_img_mini( $id ) {
	$u = wp_get_attachment_image_url( $id, 'medium_large' );
	return $u ? $u : (string) wp_get_attachment_url( $id );
}

/** Imágenes de un texto, en orden: tag, src, alt y huella de la dirección. */
function sarp_img_del_texto( $html ) {
	$r = array();
	if ( preg_match_all( '#<img\b[^>]*>#i', (string) $html, $m ) ) {
		foreach ( $m[0] as $tag ) {
			$t = new WP_HTML_Tag_Processor( $tag );
			$t->next_tag( 'img' );
			$src = (string) $t->get_attribute( 'src' );
			$alt = $t->get_attribute( 'alt' );
			$r[] = array( 'tag' => $tag, 'src' => $src, 'alt' => is_string( $alt ) ? $alt : '', 'huella' => substr( md5( $src ), 0, 8 ) );
		}
	}
	return $r;
}

/** Etiqueta con la foto nueva: conserva el ancho y las clases que tenía, para que ocupe el mismo espacio. */
function sarp_img_etiqueta( $tag, $id, $alt ) {
	$t = new WP_HTML_Tag_Processor( $tag );
	$t->next_tag( 'img' );
	$meta  = wp_get_attachment_metadata( $id );
	$w     = (int) ( $meta['width'] ?? 0 );
	$h     = (int) ( $meta['height'] ?? 0 );
	$ancho = (int) $t->get_attribute( 'width' );
	$t->set_attribute( 'src', wp_get_attachment_url( $id ) );
	$t->set_attribute( 'alt', $alt );
	$t->remove_attribute( 'srcset' );
	$t->remove_attribute( 'sizes' );
	if ( $ancho && $w && $h ) {
		$t->set_attribute( 'height', (string) (int) round( $ancho * $h / $w ) );
	} else {
		$t->remove_attribute( 'width' );
		$t->remove_attribute( 'height' );
	}
	$clase = trim( preg_replace( '/\b(wp-image-\d+|sar-foto-alta)\b/', '', (string) $t->get_attribute( 'class' ) ) . ' wp-image-' . (int) $id . ( $h > $w ? ' sar-foto-alta' : '' ) ); // una foto vertical no ocupa más de una pantalla (campus.css)
	$t->set_attribute( 'class', $clase );
	return $t->get_updated_html();
}

/** Cambia (id) o devuelve (0) la imagen de un texto. Queda una revisión de la lección, como en cualquier edición. */
function sarp_img_cambiar_texto( $post, $n, $id, $alt ) {
	$img  = sarp_img_del_texto( $post->post_content )[ $n ];
	$orig = get_post_meta( $post->ID, '_sar_img_orig', true );
	$orig = is_array( $orig ) ? $orig : array();
	$de   = $orig[ $img['src'] ] ?? $img['tag'];
	if ( $id ) {
		$nueva = sarp_img_etiqueta( $img['tag'], $id, $alt );
		$orig[ wp_get_attachment_url( $id ) ] = $de;
	} else {
		$nueva = $de;
	}
	$i    = -1;
	$html = preg_replace_callback( '#<img\b[^>]*>#i', function ( $m ) use ( &$i, $n, $nueva ) {
		return ++$i === $n ? $nueva : $m[0];
	}, $post->post_content );
	// Solo cambia una etiqueta <img> de un texto ya guardado: el filtro de HTML podría quitar videos u otros elementos de la lección.
	$kses = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
	if ( $kses ) {
		kses_remove_filters();
	}
	$r = wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => $html ) ), true );
	if ( $kses ) {
		kses_init_filters();
	}
	if ( ! is_wp_error( $r ) ) {
		update_post_meta( $post->ID, '_sar_img_orig', wp_slash( $orig ) );
	}
	return $r;
}

/** Aplica la foto (id) o vuelve a la original (0). Devuelve true o WP_Error. */
function sarp_img_aplicar( $clave, $id, $alt = '' ) {
	$p = explode( ':', $clave );
	if ( 'web:portada' === $clave || 'web:logo' === $clave ) {
		// Como texto: el tema 3.2 y anteriores descartan el número y seguirían mostrando la foto de siempre.
		$ajuste = 'web:logo' === $clave ? 'custom_logo' : 'sar_portada_imagen';
		$id ? set_theme_mod( $ajuste, (string) (int) $id ) : remove_theme_mod( $ajuste );
	} elseif ( 'web:icono' === $clave ) {
		update_option( 'site_icon', (int) $id );
	} elseif ( 'web' === $p[0] || 'campus' === $p[0] ) {
		sarp_img_elegir( $clave, $id );
	} elseif ( 'area' === $p[0] ) {
		update_term_meta( (int) $p[1], '_sar_imagen_id', (int) $id );
	} elseif ( 'post' === $p[0] ) {
		$id ? set_post_thumbnail( (int) $p[1], $id ) : delete_post_thumbnail( (int) $p[1] );
	} elseif ( 'cont' === $p[0] ) {
		$r = sarp_img_cambiar_texto( get_post( (int) $p[1] ), (int) $p[2], $id, $alt );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
	}
	// La web guarda copias de sus páginas (LiteSpeed Cache): sin renovarlas se seguiría viendo la foto anterior.
	do_action( 'litespeed_purge_all', 'Imagen SAR' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
	return true;
}

/* ---------- Guardar ---------- */
add_action( 'wp_ajax_sarp_imagen', function () {
	if ( ! check_ajax_referer( 'sarp_imagen', 'nonce', false ) ) {
		wp_send_json_error( 'La sesión venció. Actualice la página e inténtelo de nuevo.', 403 );
	}
	$clave = sanitize_text_field( wp_unslash( $_POST['clave'] ?? '' ) );
	$e     = sarp_img_espacio( $clave );
	if ( ! $e || ! current_user_can( 'upload_files' ) ) {
		wp_send_json_error( 'No se encontró esa imagen. Actualice la página: el texto pudo cambiar mientras tanto.', 404 );
	}
	if ( $e['fijo'] ) {
		wp_send_json_error( 'Para cambiar esta foto instale primero el tema 3.3.0.', 409 );
	}
	$id  = 0;
	$alt = sarp_txt( wp_unslash( $_POST['alt'] ?? '' ), 200 );
	if ( 'original' !== ( $_POST['hacer'] ?? '' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$id = media_handle_upload( 'archivo', 0, array( 'post_title' => $e['nombre'] ), array(
			'test_form' => false,
			'mimes'     => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ),
		) );
		if ( is_wp_error( $id ) ) {
			wp_send_json_error( 'No se pudo guardar la foto: ' . $id->get_error_message(), 400 );
		}
		if ( ! wp_attachment_is_image( $id ) || ! wp_get_attachment_metadata( $id ) ) {
			wp_delete_attachment( $id, true );
			wp_send_json_error( 'El archivo no es una foto válida.', 400 );
		}
		update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $alt ? $alt : ( 'libre' === $e['modo'] ? '' : $e['nombre'] ) ) );
	}
	$r = sarp_img_aplicar( $clave, $id, $alt );
	if ( is_wp_error( $r ) ) {
		wp_send_json_error( 'No se pudo guardar el cambio: ' . $r->get_error_message(), 500 );
	}
	// La huella de una imagen de lección cambia con la foto: se devuelve la tarjeta con su clave nueva.
	$p = explode( ':', $clave );
	if ( 'cont' === $p[0] ) {
		clean_post_cache( (int) $p[1] );
		$clave = "cont:{$p[1]}:{$p[2]}:" . sarp_img_del_texto( get_post( (int) $p[1] )->post_content )[ (int) $p[2] ]['huella'];
	}
	wp_send_json_success( array( 'tarjeta' => sarp_img_tarjeta( sarp_img_espacio( $clave ) ) ) );
} );

/* ---------- Pantalla ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'sar-campus', 'Imágenes', 'Imágenes', SARP_CAP_ADMIN, 'sar-imagenes', 'sarp_p_imagenes' );
}, 10 ); // después de crear el menú «Campus SAR» (admin.php)

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( $hook, 'sar-imagenes' ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'sarp-imagenes', SARP_URL . 'assets/imagenes.css', array(), SARP_VERSION );
	wp_enqueue_script( 'sarp-imagenes', SARP_URL . 'assets/imagenes.js', array( 'media-editor' ), SARP_VERSION, true );
	wp_localize_script( 'sarp-imagenes', 'SARP_IMG', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'sarp_imagen' ) ) );
} );

function sarp_img_tarjeta( $e, $extra = '' ) {
	$datos = array( 'clave' => $e['clave'], 'nombre' => $e['nombre'], 'w' => $e['w'], 'h' => $e['h'], 'modo' => $e['modo'], 'consejo' => $e['consejo'], 'aviso' => $e['aviso'] );
	$forma = $e['h'] ? 'style="aspect-ratio:' . (int) $e['w'] . '/' . (int) $e['h'] . '"' : '';
	$h     = '<article class="sarp-img" data-img="' . esc_attr( wp_json_encode( $datos ) ) . '">'
		. '<div class="sarp-img__foto sarp-img__foto--' . esc_attr( $e['modo'] ) . ( 'web:logo_blanco' === $e['clave'] ? ' is-oscura' : '' ) . '" ' . $forma . '>'
		. ( $e['url'] ? '<img src="' . esc_url( $e['url'] ) . '" alt="" loading="lazy" decoding="async">' : '<span>Sin imagen</span>' ) . '</div>'
		. '<div class="sarp-img__txt"><h3>' . esc_html( $e['nombre'] ) . '</h3>' . ( $e['donde'] ? '<p>' . esc_html( $e['donde'] ) . '</p>' : '' );
	if ( $e['propia'] ) {
		$h .= '<span class="sarp-img__estado">Cambiada</span>';
	}
	if ( $e['aviso'] ) {
		$h .= '<p class="sarp-img__aviso">' . esc_html( $e['aviso'] ) . '</p>';
	}
	$h .= '</div><div class="sarp-img__botones">';
	if ( $e['fijo'] ) {
		$h .= '<p class="sarp-img__aviso">Instale el tema 3.3.0 para poder cambiarla.</p>';
	} else {
		$h .= '<button type="button" class="button button-primary" data-cambiar aria-label="' . esc_attr( 'Cambiar foto: ' . $e['nombre'] ) . '">Cambiar foto</button>';
		if ( $e['propia'] ) {
			$h .= '<button type="button" class="button" data-original>' . ( in_array( $e['clave'], array( 'web:icono' ), true ) || ( 0 === strpos( $e['clave'], 'post:' ) && 'post' === get_post_type( (int) substr( $e['clave'], 5 ) ) ) ? 'Quitar' : 'Volver a la original' ) . '</button>';
		}
	}
	if ( $e['ver'] ) {
		$h .= '<a href="' . esc_url( $e['ver'] ) . '" target="_blank" rel="noopener">Ver en la página</a>';
	}
	return $h . $extra . '</div></article>';
}

/** Grupo de tarjetas. $claves: lista de claves, o clave => enlace adicional. */
function sarp_img_grupo( $titulo, $claves, $nota = '', $extras = array() ) {
	$h = '';
	foreach ( $claves as $c ) {
		$e  = sarp_img_espacio( $c );
		$h .= $e ? sarp_img_tarjeta( $e, $extras[ $c ] ?? '' ) : '';
	}
	if ( $h ) {
		echo '<section class="sarp-img-grupo"><h2>' . esc_html( $titulo ) . '</h2>' . ( $nota ? '<p class="description">' . esc_html( $nota ) . '</p>' : '' ) . '<div class="sarp-img-lista">' . $h . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/** Claves de las imágenes escritas dentro de un curso o lección. */
function sarp_img_claves_texto( $post ) {
	$r = array();
	foreach ( sarp_img_del_texto( $post->post_content ) as $n => $i ) {
		$r[] = "cont:{$post->ID}:{$n}:{$i['huella']}";
	}
	return $r;
}

/** Cuántas imágenes tiene el texto de las lecciones de cada curso: id del curso => cantidad. */
function sarp_img_conteo() {
	global $wpdb;
	$r = array();
	foreach ( $wpdb->get_results( "SELECT m.meta_value AS curso, SUM((LENGTH(p.post_content)-LENGTH(REPLACE(p.post_content,'<img','')))/4) AS n FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_sar_curso' WHERE p.post_type='sar_leccion' AND p.post_status IN ('publish','draft') GROUP BY m.meta_value" ) as $f ) { // phpcs:ignore
		$r[ (int) $f->curso ] = (int) $f->n;
	}
	return $r;
}

function sarp_p_imagenes() {
	// phpcs:disable WordPress.Security.NonceVerification -- solo elige qué se muestra
	$web   = current_user_can( 'manage_options' );
	$curso = get_post( absint( $_GET['curso'] ?? 0 ) );
	$curso = $curso && 'sar_curso' === $curso->post_type ? $curso : null;
	$secs  = ( $web ? array( 'web' => 'Página web', 'programas' => 'Áreas y programas' ) : array() ) + array( 'campus' => 'Campus y cursos', 'podcast' => $web ? 'Podcast y publicaciones' : 'Podcast' );
	$sec   = sanitize_key( $_GET['seccion'] ?? '' );
	$sec   = $curso ? 'campus' : ( isset( $secs[ $sec ] ) ? $sec : array_key_first( $secs ) );
	// phpcs:enable
	$base = admin_url( 'admin.php?page=sar-imagenes' );
	sarp_p_titulo( $curso ? $curso->post_title : 'Imágenes', $curso ? '<a class="button" href="' . esc_url( add_query_arg( 'seccion', 'campus', $base ) ) . '">← Todos los cursos</a>' : '' );
	echo '<ul class="subsubsub">';
	foreach ( $secs as $k => $t ) {
		echo '<li><a href="' . esc_url( add_query_arg( 'seccion', $k, $base ) ) . '"' . ( $k === $sec ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $t ) . '</a></li>';
	}
	echo '</ul><p class="sarp-img-ayuda">Busque la imagen, pulse <b>Cambiar foto</b> y elija una de su celular o computador. Cada cambio afecta solo a esa imagen y puede deshacerlo cuando quiera.</p>';

	if ( $curso ) {
		sarp_img_grupo( 'Portada del curso', array( 'post:' . $curso->ID ) );
		sarp_img_grupo( 'Presentación del curso', sarp_img_claves_texto( $curso ) );
		$hay = false;
		foreach ( sarp_modulos( $curso->ID ) as $m ) {
			$claves = array();
			foreach ( $m['lecciones'] as $l ) {
				$claves = array_merge( $claves, sarp_img_claves_texto( $l ) );
			}
			$hay = $hay || $claves;
			sarp_img_grupo( $m['titulo'], $claves );
		}
		if ( ! $hay ) {
			echo '<div class="sarp-card"><p style="margin:0">Las lecciones de este curso no tienen imágenes. Para poner una, abra la lección y use «Añadir medios».</p></div>';
		}
	} elseif ( 'web' === $sec ) {
		$fijos = array_keys( sarp_img_fijos() );
		if ( ! defined( 'SAR_VERSION' ) ) {
			echo '<div class="notice notice-warning inline"><p>El tema «SAR Moderno» no está activo: aquí solo aparecen las imágenes que no dependen de él.</p></div>';
		}
		sarp_img_grupo( 'Fotos', array_values( array_intersect( $fijos, array( 'web:portada', 'web:institucion', 'web:podcast', 'web:contacto' ) ) ) );
		sarp_img_grupo( 'Logos e ícono', array_values( array_intersect( $fijos, array( 'web:logo', 'web:logo_blanco', 'web:icono' ) ) ), 'El logo del certificado no cambia: hace parte del formato institucional.' );
	} else {
		echo '<p class="sarp-img-buscar"><label for="sarp-img-q">Buscar por nombre</label><input type="search" id="sarp-img-q" autocomplete="off"></p><p class="sarp-img-nada" hidden>No hay imágenes con ese nombre.</p>';
		if ( 'programas' === $sec ) {
			if ( function_exists( 'sar_areas' ) ) {
				sarp_img_grupo( 'Áreas de formación', array_map( function ( $t ) {
					return 'area:' . $t->term_id;
				}, sar_areas() ) );
			}
			$ids = post_type_exists( 'programa' ) ? get_posts( array( 'post_type' => 'programa', 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ) ) : array();
			sarp_img_grupo( 'Programas', array_map( 'sarp_img_clave_post', $ids ), 'Son los programas de la página web. Los cursos del campus se cambian en «Campus y cursos».' );
		} elseif ( 'campus' === $sec ) {
			sarp_img_grupo( 'Campus', array( 'campus:ingreso' ) );
			$conteo = sarp_img_conteo();
			$extras = array();
			$ids    = get_posts( array( 'post_type' => 'sar_curso', 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ) );
			foreach ( $ids as $id ) {
				$n = $conteo[ $id ] ?? 0;
				if ( $n ) {
					$extras[ 'post:' . $id ] = '<a class="sarp-img__mas" href="' . esc_url( add_query_arg( 'curso', $id, $base ) ) . '">Imágenes de sus lecciones (' . $n . ')</a>';
				}
			}
			sarp_img_grupo( 'Cursos', array_map( 'sarp_img_clave_post', $ids ), 'La foto grande es la portada del curso.', $extras );
		} else {
			$ids = get_posts( array( 'post_type' => 'sar_podcast', 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'fields' => 'ids' ) );
			sarp_img_grupo( 'Episodios del podcast', array_map( 'sarp_img_clave_post', $ids ) );
			if ( $web ) {
				$ids2 = array_diff( get_posts( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 60, 'fields' => 'ids' ) ), array_map( function ( $s ) {
					return get_page_by_path( $s, OBJECT, 'post' )->ID ?? 0;
				}, array( 'hola-mundo', 'hello-world' ) ) );
				sarp_img_grupo( 'Publicaciones', array_map( 'sarp_img_clave_post', $ids2 ), 'Las imágenes dentro del texto se cambian al editar la publicación.' );
				$ids = array_merge( $ids, $ids2 );
			}
			if ( ! $ids ) {
				echo '<div class="sarp-card"><p style="margin:0">Todavía no hay episodios ni publicaciones.</p></div>';
			}
		}
	}
	sarp_img_dialogo();
	echo '</div>';
}
function sarp_img_clave_post( $id ) {
	return 'post:' . (int) $id;
}

function sarp_img_dialogo() {
	?>
	<dialog class="sarp-rec" id="sarp-rec" aria-labelledby="sarp-rec-t">
		<form method="dialog" class="sarp-rec__cab"><h2 id="sarp-rec-t">Cambiar foto</h2><button class="button" value="cerrar">Cerrar</button></form>
		<div class="sarp-rec__elegir">
			<label class="button button-primary sarp-rec__archivo">Elegir foto de este equipo<input type="file" accept="image/jpeg,image/png,image/webp" id="sarp-rec-archivo"></label>
			<button type="button" class="button" id="sarp-rec-bib">Usar una que ya está en la página</button>
		</div>
		<p class="sarp-rec__consejo" id="sarp-rec-consejo"></p>
		<div class="sarp-rec__editor" id="sarp-rec-editor" hidden>
			<div class="sarp-rec__marco" id="sarp-rec-marco" tabindex="0" role="application" aria-label="Encuadre de la foto. Muévala con las flechas del teclado y acérquela con más y menos."><img alt="" id="sarp-rec-img" draggable="false"></div>
			<p class="sarp-rec__guia" id="sarp-rec-guia">Mueva la foto con el dedo o el mouse. Lo que queda dentro del recuadro es lo que se verá.</p>
			<p class="sarp-rec__zoom" id="sarp-rec-zoomp"><label for="sarp-rec-zoom">Acercar</label><input type="range" id="sarp-rec-zoom" min="1" max="4" step="0.01" value="1"></p>
			<p><label for="sarp-rec-alt"><b>¿Qué se ve en la foto?</b> (opcional, ayuda a personas ciegas y a Google)</label><input type="text" class="widefat" id="sarp-rec-alt" maxlength="200" autocomplete="off"></p>
		</div>
		<p class="sarp-rec__msg" id="sarp-rec-msg" role="alert"></p>
		<p class="sarp-rec__pie"><button type="button" class="button button-primary" id="sarp-rec-ok" hidden>Guardar foto</button></p>
	</dialog>
	<div class="sarp-img-listo" id="sarp-img-listo" role="status"></div>
	<?php
}

/* ---------- Accesos desde la página y desde el curso ---------- */
add_action( 'admin_bar_menu', function ( $barra ) {
	if ( is_admin() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$url = admin_url( 'admin.php?page=sar-imagenes' );
	$id  = (int) get_option( 'sarp_pagina_campus' );
	if ( $id && is_page( $id ) ) {
		$c   = absint( $_GET['curso'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		$l   = absint( $_GET['leccion'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		$c   = $l ? (int) get_post_meta( $l, '_sar_curso', true ) : $c;
		$url = add_query_arg( $c ? array( 'curso' => $c ) : array( 'seccion' => 'campus' ), $url );
	} elseif ( is_singular( 'programa' ) || is_tax( 'area' ) || is_post_type_archive( 'programa' ) ) {
		$url = add_query_arg( 'seccion', 'programas', $url );
	}
	$barra->add_node( array( 'id' => 'sarp-imagenes', 'title' => 'Cambiar imágenes', 'href' => $url ) );
}, 91 );
