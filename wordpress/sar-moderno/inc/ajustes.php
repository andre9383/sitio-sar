<?php
/**
 * Datos del instituto editables en Apariencia › Personalizar › Instituto SAR.
 */

defined('ABSPATH') || exit;

add_action('customize_register', function (WP_Customize_Manager $wp) {
	$defecto = sar_valores_por_defecto();

	$wp->add_panel('sar_instituto', [
		'title'       => __('Instituto SAR', 'sar-moderno'),
		'description' => __('Datos de contacto, portada, sedes, cursos virtuales y preguntas frecuentes.', 'sar-moderno'),
		'priority'    => 20,
	]);

	$secciones = [
		'sar_contacto' => __('Contacto', 'sar-moderno'),
		'sar_portada'  => __('Portada', 'sar-moderno'),
		'sar_listas'   => __('Sedes, cursos virtuales y preguntas', 'sar-moderno'),
	];
	foreach ($secciones as $id => $titulo) {
		$wp->add_section($id, ['title' => $titulo, 'panel' => 'sar_instituto']);
	}

	$campos = [
		// clave, sección, etiqueta, tipo, descripción
		['whatsapp', 'sar_contacto', __('WhatsApp (con indicativo, sin espacios)', 'sar-moderno'), 'text', __('Ej.: 573166188769', 'sar-moderno')],
		['telefono', 'sar_contacto', __('Teléfono', 'sar-moderno'), 'text', ''],
		['correo', 'sar_contacto', __('Correo', 'sar-moderno'), 'email', ''],
		['horario', 'sar_contacto', __('Horario de atención', 'sar-moderno'), 'text', ''],
		['url_campus', 'sar_contacto', __('Enlace al campus virtual', 'sar-moderno'), 'url', ''],
		['url_certificados', 'sar_contacto', __('Enlace a la consulta de certificados', 'sar-moderno'), 'url', ''],
		['url_pqrsd', 'sar_contacto', __('Enlace a PQRSD', 'sar-moderno'), 'url', ''],
		['resoluciones', 'sar_contacto', __('Resoluciones de funcionamiento (una por línea)', 'sar-moderno'), 'textarea', ''],
		['portada_titulo', 'sar_portada', __('Título', 'sar-moderno'), 'text', ''],
		['portada_texto', 'sar_portada', __('Texto', 'sar-moderno'), 'textarea', __('{cursos} se reemplaza por el número de cursos publicados.', 'sar-moderno')],
		['sedes', 'sar_listas', __('Sedes', 'sar-moderno'), 'textarea', __('Una por línea: Ciudad | Región | Dirección | principal', 'sar-moderno')],
		['cursos_virtuales', 'sar_listas', __('Cursos virtuales (uno por línea)', 'sar-moderno'), 'textarea', ''],
		['preguntas', 'sar_listas', __('Preguntas frecuentes', 'sar-moderno'), 'textarea', __('Una por línea: Pregunta | Respuesta', 'sar-moderno')],
	];

	$limpiar = [
		'text'     => 'sanitize_text_field',
		'email'    => 'sanitize_email',
		'url'      => 'esc_url_raw',
		'textarea' => 'sanitize_textarea_field',
	];

	foreach ($campos as [$clave, $seccion, $etiqueta, $tipo, $descripcion]) {
		$wp->add_setting("sar_{$clave}", [
			'default'           => $defecto[$clave],
			'sanitize_callback' => $limpiar[$tipo],
		]);
		$wp->add_control("sar_{$clave}", [
			'label'       => $etiqueta,
			'description' => $descripcion,
			'section'     => $seccion,
			'type'        => $tipo,
		]);
	}

	$wp->add_setting('sar_portada_imagen', ['default' => '', 'sanitize_callback' => 'absint']);
	$wp->add_control(new WP_Customize_Media_Control($wp, 'sar_portada_imagen', [
		'label'       => __('Foto de fondo', 'sar-moderno'),
		'description' => __('Usa una foto de 1600 px de ancho o más. Escribe el crédito en el «Pie de foto» del archivo.', 'sar-moderno'),
		'section'     => 'sar_portada',
		'mime_type'   => 'image',
	]));
});
