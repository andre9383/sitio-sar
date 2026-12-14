<?php
/**
 * Endurecimiento básico (ver AUDITORIA.md, sección 2).
 *
 * IMPORTANTE: esto NO limpia un sitio ya comprometido. Antes de activar el tema en el sitio actual hay que
 * eliminar el usuario sospechoso, cambiar todas las contraseñas, borrar el código inyectado y actualizar todo.
 */

defined('ABSPATH') || exit;

// No anunciar la versión de WordPress.
remove_action('wp_head', 'wp_generator');
add_filter('the_generator', '__return_empty_string');

// Desactivar XML-RPC, muy usado para ataques de fuerza bruta.
add_filter('xmlrpc_enabled', '__return_false');
add_filter('wp_headers', function (array $cabeceras) {
	unset($cabeceras['X-Pingback']);
	return $cabeceras;
});

// No exponer la lista de usuarios a visitantes anónimos (hoy se ve en /wp-json/wp/v2/users).
add_filter('rest_endpoints', function (array $rutas) {
	if (!is_user_logged_in()) {
		foreach (array_keys($rutas) as $ruta) {
			if (preg_match('#^/wp/v2/users#', $ruta)) {
				unset($rutas[$ruta]);
			}
		}
	}
	return $rutas;
});

// Evitar descubrir nombres de usuario con ?author=1.
add_action('template_redirect', function () {
	if (!is_user_logged_in() && (isset($_GET['author']) || is_author())) {
		wp_safe_redirect(home_url('/'), 301);
		exit;
	}
}, 1);

// Mensaje de error de acceso que no revela si el usuario existe.
if (!function_exists('sarp_ajustes')) { // con el plugin SAR Plataforma, él decide qué avisos de acceso se muestran
	add_filter('login_errors', fn() => __('Usuario o contraseña incorrectos.', 'sar-moderno'));
}

// Cabeceras de seguridad.
add_action('send_headers', function () {
	if (is_admin()) {
		return;
	}
	header('X-Content-Type-Options: nosniff');
	header('X-Frame-Options: SAMEORIGIN');
	header('Referrer-Policy: strict-origin-when-cross-origin');
	header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
	if (is_ssl()) {
		header('Strict-Transport-Security: max-age=31536000');
	}
});
