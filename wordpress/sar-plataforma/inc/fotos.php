<?php
/**
 * Fotos profesionales de los cursos.
 *
 * - Portada: cada curso tiene su propia foto (datos/portadas.json: nombre del curso => archivo de assets/portadas).
 *   Si el administrador elige una «Imagen destacada», esa manda.
 * - Lecciones: las ilustraciones y fotos de baja calidad de los primeros cursos se cambian al mostrarlas, sin tocar
 *   lo guardado. No se cambian las fotos de los ejercicios de «encuentra los peligros»: las respuestas dependen de ellas.
 *
 * Las fotos son de la colección gratuita de Adobe Stock y van en el archivo instalable, no en el repositorio público.
 * Si falta un archivo, se usa la imagen anterior.
 */

defined( 'ABSPATH' ) || exit;

/** Foto profesional de un curso, o '' si no tiene. */
function sarp_foto_curso( $curso_id ) {
	static $mapa = null;
	if ( null === $mapa ) {
		$mapa = json_decode( (string) file_get_contents( SARP_DIR . 'datos/portadas.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$mapa = is_array( $mapa ) ? $mapa : array();
	}
	$c = get_post( $curso_id );
	if ( ! $c ) {
		return '';
	}
	$f = $mapa[ sanitize_title( remove_accents( $c->post_title ) ) ] ?? ( $mapa[ $c->post_name ] ?? '' );
	return $f && is_file( SARP_DIR . 'assets/portadas/' . $f ) ? SARP_URL . 'assets/portadas/' . $f : '';
}

/** Cambia las imágenes poco profesionales de una lección por fotos reales, con su descripción. */
function sarp_fotos_leccion( $html ) {
	$fotos = array(
		'caida.jpg'     => array( '879069008.webp', 'Escalera industrial con pasamanos amarillo a ambos lados' ),
		'bodega.jpg'    => array( '239552155.webp', 'Dos trabajadores con casco cargan cajas en una bodega' ),
		'soldadura.jpg' => array( '387642685.webp', 'Soldador con careta trabaja entre chispas' ),
		'epp.jpg'       => array( '129563049.webp', 'Casco, gafas, guantes y botas de seguridad' ),
		'eleccion.jpg'  => array( '373197951.webp', 'Dos trabajadores con casco y chaleco reflectivo en una planta' ),
		'office.jpg'    => array( '188791564.webp', 'Persona trapea un piso de baldosa' ),
	);
	return (string) preg_replace_callback( '#<img\b[^>]*assets/cursos/(caida|bodega|soldadura|epp|eleccion|office)\.jpg[^>]*>#i', function ( $m ) use ( $fotos ) {
		$archivo = strtolower( $m[1] ) . '.jpg';
		// La oficina de la inspección es un ejercicio: el estudiante busca los peligros en esa foto.
		if ( ( 'office.jpg' === $archivo && false !== stripos( $m[0], 'Inspecci' ) ) || ! is_file( SARP_DIR . 'assets/portadas/' . $fotos[ $archivo ][0] ) ) {
			return $m[0];
		}
		return '<img src="' . esc_url( SARP_URL . 'assets/portadas/' . $fotos[ $archivo ][0] ) . '" alt="' . esc_attr( $fotos[ $archivo ][1] ) . '" loading="lazy">';
	}, $html );
}
