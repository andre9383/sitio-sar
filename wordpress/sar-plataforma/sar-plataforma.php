<?php
/**
 * Plugin Name:       SAR Plataforma (Campus virtual y certificados)
 * Description:       Campus virtual del Instituto SAR con cuentas aprobadas por el administrador, matrícula individual o por empresa, editor de cursos (lecturas, videos, evaluaciones y talleres) y el certificado institucional oficial con código QR de verificación, que el estudiante descarga solo cuando el administrador lo aprueba.
 * Version:           3.12.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Ingeniería & Servicios SAR
 * Text Domain:       sar-plataforma
 * License:           GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

define( 'SARP_VERSION', '3.12.0' );
define( 'SARP_FILE', __FILE__ );
define( 'SARP_DIR', plugin_dir_path( __FILE__ ) );
define( 'SARP_URL', plugin_dir_url( __FILE__ ) );
define( 'SARP_CAP', 'sar_gestionar_campus' ); // Administrar estudiantes, cursos y certificados.
define( 'SARP_CAP_ADMIN', 'sar_administrar_campus' ); // Además: códigos de aprobación (radicados) y eliminar estudiantes.

foreach ( array( 'util', 'resoluciones', 'instalar', 'privado', 'seguridad', 'contenido', 'fotos', 'podcast', 'imagenes', 'cargar-cursos', 'cuentas', 'campus', 'certificados', 'gestor', 'panel', 'admin', 'admin-estudiantes', 'admin-certificados', 'admin-resoluciones', 'api', 'asistente' ) as $sarp_f ) {
	require_once SARP_DIR . "inc/{$sarp_f}.php";
}

register_activation_hook( __FILE__, 'sarp_activar' );
register_deactivation_hook( __FILE__, 'sarp_desactivar' );
