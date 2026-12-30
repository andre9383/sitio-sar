<?php
/**
 * Archivos privados: los que adjuntan los estudiantes en los talleres y el instalador de la app del administrador.
 *
 * Se guardan cifrados (AES-256-GCM) en uploads/sar-privado, con otro nombre, y solo los entrega el campus después de
 * revisar los permisos. Así no dependen de que el servidor obedezca .htaccess: LiteSpeed puede ignorarlo.
 * La clave está en la opción «sarp_clave_archivos»: va en la copia de seguridad de la base de datos, no en los archivos.
 */

defined( 'ABSPATH' ) || exit;

const SARP_PRIVADO_APK = 'SAR-Administrador.apk';

function sarp_privado_clave() {
	static $clave = '';
	if ( '' === $clave ) {
		$k = (string) get_option( 'sarp_clave_archivos' );
		if ( '' === $k ) {
			global $wpdb;
			add_option( 'sarp_clave_archivos', base64_encode( random_bytes( 32 ) ), '', false ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
			// Si dos visitas la crean a la vez, vale la que quedó en la base de datos.
			$k = (string) $wpdb->get_var( "SELECT option_value FROM $wpdb->options WHERE option_name='sarp_clave_archivos'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		$clave = (string) base64_decode( $k, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}
	return 32 === strlen( $clave ) ? $clave : '';
}
function sarp_privado_puede() {
	return function_exists( 'openssl_encrypt' ) && in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true ) && '' !== sarp_privado_clave();
}

/** Dónde queda el archivo cifrado. El nombre del disco no se puede deducir del nombre original. */
function sarp_privado_ruta( $nombre ) {
	return trailingslashit( sarp_carpeta_privada() ) . hash_hmac( 'sha256', basename( $nombre ), sarp_privado_clave() ) . '.sar';
}
/** Dónde quedaba sin cifrar (versiones anteriores a la 3.11.4). */
function sarp_privado_ruta_vieja( $nombre ) {
	return trailingslashit( sarp_carpeta_privada() ) . basename( $nombre );
}

/** Cifra y guarda. Lo vuelve a leer antes de darlo por bueno. No borra el origen. */
function sarp_privado_guardar( $origen, $nombre ) {
	$nombre = basename( $nombre );
	if ( ! sarp_privado_puede() ) {
		return false;
	}
	wp_raise_memory_limit( 'admin' );
	$datos = is_readable( $origen ) ? file_get_contents( $origen ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( false === $datos ) {
		return false;
	}
	$iv    = random_bytes( 12 );
	$sello = '';
	$c     = openssl_encrypt( $datos, 'aes-256-gcm', sarp_privado_clave(), OPENSSL_RAW_DATA, $iv, $sello, $nombre );
	$ruta  = sarp_privado_ruta( $nombre );
	$temp  = $ruta . '.' . wp_generate_password( 8, false ) . '.tmp';
	$todo  = 'SAR1' . $iv . $sello . $c;
	if ( false === $c || strlen( $todo ) !== file_put_contents( $temp, $todo ) || sarp_privado_descifrar( $temp, $nombre ) !== $datos || ! rename( $temp, $ruta ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( file_exists( $temp ) ) {
			wp_delete_file( $temp );
		}
		return false;
	}
	chmod( $ruta, 0640 ); // phpcs:ignore
	return true;
}
function sarp_privado_descifrar( $ruta, $nombre ) {
	$t = file_get_contents( $ruta ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( false === $t || strlen( $t ) < 32 || 0 !== strpos( $t, 'SAR1' ) ) {
		return false;
	}
	return openssl_decrypt( substr( $t, 32 ), 'aes-256-gcm', sarp_privado_clave(), OPENSSL_RAW_DATA, substr( $t, 4, 12 ), substr( $t, 16, 16 ), basename( $nombre ) );
}

/** Contenido del archivo, o false si no existe o no se puede leer. */
function sarp_privado_leer( $nombre ) {
	wp_raise_memory_limit( 'admin' );
	$ruta = sarp_privado_ruta( $nombre );
	if ( is_file( $ruta ) ) {
		return sarp_privado_descifrar( $ruta, $nombre );
	}
	$vieja = sarp_privado_ruta_vieja( $nombre );
	return is_file( $vieja ) ? file_get_contents( $vieja ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
}
function sarp_privado_borrar( $nombre ) {
	foreach ( array( sarp_privado_ruta( $nombre ), sarp_privado_ruta_vieja( $nombre ) ) as $ruta ) {
		if ( is_file( $ruta ) ) {
			wp_delete_file( $ruta );
		}
	}
}

/** Entrega un archivo como descarga. Quien llama ya revisó el permiso. */
function sarp_privado_entregar( $datos, $tipo, $descarga ) {
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: ' . $tipo );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Content-Disposition: attachment; filename="' . $descarga . '"' );
	header( 'Content-Length: ' . strlen( $datos ) );
	echo $datos; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}

/* ---------- Instalador de la app ---------- */
/** El zip del plugin lo trae en privado/*.bin (no está en el repositorio, que es público). Aquí pasa cifrado a la carpeta privada. */
function sarp_apk_ordenar() {
	foreach ( (array) glob( SARP_DIR . 'privado/sar-administrador-*.bin' ) as $f ) {
		if ( sarp_privado_guardar( $f, SARP_PRIVADO_APK ) ) {
			wp_delete_file( $f );
		}
	}
}
function sarp_apk_hay() {
	return is_file( sarp_privado_ruta( SARP_PRIVADO_APK ) ) || (bool) glob( SARP_DIR . 'privado/sar-administrador-*.bin' );
}
function sarp_apk_leer() {
	sarp_apk_ordenar(); // por si se volvió a subir el mismo plugin
	$datos = sarp_privado_leer( SARP_PRIVADO_APK );
	$f     = false === $datos ? glob( SARP_DIR . 'privado/sar-administrador-*.bin' ) : array();
	return $f ? file_get_contents( end( $f ) ) : $datos; // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/* ---------- Paso a cifrado de lo que ya estaba guardado ---------- */
/** Corre al actualizar el plugin, por tandas de 10 segundos. El original se borra solo si la copia cifrada se leyó bien. */
add_action( 'init', function () {
	if ( get_option( 'sarp_privado_ok' ) === SARP_VERSION || ! sarp_privado_puede() || get_transient( 'sarp_privado_turno' ) ) {
		return;
	}
	set_transient( 'sarp_privado_turno', 1, 2 * MINUTE_IN_SECONDS );
	$fin = time() + 10;
	sarp_apk_ordenar();
	$dir = trailingslashit( sarp_carpeta_privada() );
	foreach ( (array) scandir( $dir ) as $f ) {
		if ( ! is_file( $dir . $f ) || '.' === $f[0] || preg_match( '~\.(?:php|sar|tmp)$~', $f ) ) {
			continue;
		}
		if ( time() >= $fin ) {
			delete_transient( 'sarp_privado_turno' );
			return; // sigue en la próxima visita
		}
		if ( sarp_privado_guardar( $dir . $f, $f ) ) {
			wp_delete_file( $dir . $f );
		}
	}
	update_option( 'sarp_privado_ok', SARP_VERSION );
	delete_transient( 'sarp_privado_turno' );
}, 45 );
