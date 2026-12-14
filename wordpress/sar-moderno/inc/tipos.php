<?php
/**
 * Tipo de contenido «Programa» y taxonomía «Área», con sus campos en el panel.
 */

defined('ABSPATH') || exit;

add_action('init', 'sar_registrar_tipos');

function sar_registrar_tipos(): void {
	register_post_type('programa', [
		'labels' => [
			'name'               => __('Programas', 'sar-moderno'),
			'singular_name'      => __('Programa', 'sar-moderno'),
			'add_new'            => __('Añadir programa', 'sar-moderno'),
			'add_new_item'       => __('Añadir programa', 'sar-moderno'),
			'edit_item'          => __('Editar programa', 'sar-moderno'),
			'new_item'           => __('Nuevo programa', 'sar-moderno'),
			'view_item'          => __('Ver programa', 'sar-moderno'),
			'search_items'       => __('Buscar programas', 'sar-moderno'),
			'not_found'          => __('No hay programas.', 'sar-moderno'),
			'all_items'          => __('Todos los programas', 'sar-moderno'),
			'menu_name'          => __('Programas', 'sar-moderno'),
		],
		'public'        => true,
		'has_archive'   => 'programas',
		'rewrite'       => ['slug' => 'programas', 'with_front' => false],
		'menu_icon'     => 'dashicons-welcome-learn-more',
		'menu_position' => 5,
		// «Editor»: plan de estudios. «Atributos de página»: orden en el catálogo.
		'supports'      => ['title', 'editor', 'excerpt', 'thumbnail', 'page-attributes'],
		'show_in_rest'  => true,
	]);

	register_taxonomy('area', 'programa', [
		'labels' => [
			'name'          => __('Áreas', 'sar-moderno'),
			'singular_name' => __('Área', 'sar-moderno'),
			'add_new_item'  => __('Añadir área', 'sar-moderno'),
			'edit_item'     => __('Editar área', 'sar-moderno'),
			'search_items'  => __('Buscar áreas', 'sar-moderno'),
			'all_items'     => __('Todas las áreas', 'sar-moderno'),
			'menu_name'     => __('Áreas', 'sar-moderno'),
		],
		'hierarchical'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => ['slug' => 'areas', 'with_front' => false],
	]);

	foreach (['_sar_tipo', '_sar_duracion', '_sar_norma', '_sar_detalle'] as $clave) {
		register_post_meta('programa', $clave, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => fn() => current_user_can('edit_posts'),
		]);
	}
}

/* ---------- Campos del programa ---------- */

add_action('add_meta_boxes', function () {
	add_meta_box('sar_ficha', __('Ficha del programa', 'sar-moderno'), 'sar_caja_ficha', 'programa', 'side', 'high');
});

function sar_caja_ficha(WP_Post $post): void {
	$p = sar_programa($post->ID);
	wp_nonce_field('sar_guardar_ficha', 'sar_ficha_nonce');
	?>
	<p>
		<label for="sar_tipo"><strong><?php esc_html_e('Tipo', 'sar-moderno'); ?></strong></label><br>
		<select id="sar_tipo" name="sar_tipo" class="widefat">
			<?php foreach (SAR_TIPOS as $tipo) : ?>
				<option value="<?php echo esc_attr($tipo); ?>" <?php selected($p['tipo'], $tipo); ?>><?php echo esc_html($tipo); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p>
		<label for="sar_duracion"><strong><?php esc_html_e('Duración', 'sar-moderno'); ?></strong></label><br>
		<input id="sar_duracion" name="sar_duracion" class="widefat" value="<?php echo esc_attr($p['duracion']); ?>" placeholder="<?php esc_attr_e('Ej.: 40 h, 12 meses', 'sar-moderno'); ?>">
	</p>
	<p>
		<label for="sar_norma"><strong><?php esc_html_e('Norma', 'sar-moderno'); ?></strong></label><br>
		<input id="sar_norma" name="sar_norma" class="widefat" value="<?php echo esc_attr($p['norma']); ?>" placeholder="<?php esc_attr_e('Ej.: Resolución 4272 de 2021', 'sar-moderno'); ?>">
	</p>
	<p>
		<label for="sar_detalle"><strong><?php esc_html_e('Nota breve', 'sar-moderno'); ?></strong></label><br>
		<input id="sar_detalle" name="sar_detalle" class="widefat" value="<?php echo esc_attr($p['detalle']); ?>">
	</p>
	<p class="description"><?php esc_html_e('El contenido principal se muestra como «Plan de estudios». Si lo dejas vacío, la página ofrece pedirlo por WhatsApp.', 'sar-moderno'); ?></p>
	<?php
}

add_action('save_post_programa', function (int $id) {
	if (!isset($_POST['sar_ficha_nonce']) || !wp_verify_nonce(sanitize_key($_POST['sar_ficha_nonce']), 'sar_guardar_ficha')) {
		return;
	}
	if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $id)) {
		return;
	}
	$tipo = sanitize_text_field(wp_unslash($_POST['sar_tipo'] ?? ''));
	update_post_meta($id, '_sar_tipo', in_array($tipo, SAR_TIPOS, true) ? $tipo : 'Curso');
	foreach (['duracion', 'norma', 'detalle'] as $campo) {
		update_post_meta($id, "_sar_{$campo}", sanitize_text_field(wp_unslash($_POST["sar_{$campo}"] ?? '')));
	}
});

/* Columnas útiles en la lista de programas */
add_filter('manage_programa_posts_columns', function (array $columnas) {
	$nuevas = [];
	foreach ($columnas as $clave => $nombre) {
		$nuevas[$clave] = $nombre;
		if ($clave === 'title') {
			$nuevas['sar_tipo']     = __('Tipo', 'sar-moderno');
			$nuevas['sar_duracion'] = __('Duración', 'sar-moderno');
		}
	}
	return $nuevas;
});

add_action('manage_programa_posts_custom_column', function (string $columna, int $id) {
	if (in_array($columna, ['sar_tipo', 'sar_duracion'], true)) {
		$valor = get_post_meta($id, '_' . $columna, true);
		echo $valor ? esc_html($valor) : '<span aria-hidden="true">—</span>';
	}
}, 10, 2);

/* ---------- Campos del área: orden y foto ---------- */

function sar_campos_area(?WP_Term $termino = null): void {
	$orden  = $termino ? (int) get_term_meta($termino->term_id, '_sar_orden', true) : 0;
	$imagen = $termino ? (int) get_term_meta($termino->term_id, '_sar_imagen_id', true) : 0;
	$vista  = $imagen ? wp_get_attachment_image_url($imagen, 'medium') : '';
	wp_nonce_field('sar_guardar_area', 'sar_area_nonce');
	?>
	<tr class="form-field">
		<th scope="row"><label for="sar_orden"><?php esc_html_e('Orden', 'sar-moderno'); ?></label></th>
		<td><input type="number" id="sar_orden" name="sar_orden" value="<?php echo esc_attr((string) $orden); ?>" min="0" style="width:6rem">
			<p class="description"><?php esc_html_e('Posición en la galería «¿En qué quieres formarte?» y en los filtros.', 'sar-moderno'); ?></p></td>
	</tr>
	<tr class="form-field">
		<th scope="row"><?php esc_html_e('Foto del área', 'sar-moderno'); ?></th>
		<td>
			<input type="hidden" id="sar_imagen_id" name="sar_imagen_id" value="<?php echo esc_attr((string) $imagen); ?>">
			<img id="sar_imagen_vista" src="<?php echo esc_url($vista); ?>" alt="" style="max-width:240px;border-radius:8px;<?php echo $vista ? '' : 'display:none'; ?>">
			<p>
				<button type="button" class="button" id="sar_imagen_elegir"><?php esc_html_e('Elegir foto', 'sar-moderno'); ?></button>
				<button type="button" class="button-link-delete" id="sar_imagen_quitar" <?php echo $imagen ? '' : 'hidden'; ?>><?php esc_html_e('Quitar', 'sar-moderno'); ?></button>
			</p>
			<p class="description"><?php esc_html_e('Usa fotos de 1600 px de ancho o más para que se vean nítidas en pantalla completa. Escribe el crédito del autor en el «Pie de foto» del archivo. Sin foto, se usa la incluida en el tema o un fondo de curvas de nivel.', 'sar-moderno'); ?></p>
		</td>
	</tr>
	<?php
}

add_action('area_add_form_fields', function () {
	echo '<table class="form-table" role="presentation">';
	sar_campos_area();
	echo '</table>';
});
add_action('area_edit_form_fields', 'sar_campos_area');

$sar_guardar_area = function (int $term_id) {
	if (!isset($_POST['sar_area_nonce']) || !wp_verify_nonce(sanitize_key($_POST['sar_area_nonce']), 'sar_guardar_area')) {
		return;
	}
	if (!current_user_can('manage_categories')) {
		return;
	}
	update_term_meta($term_id, '_sar_orden', absint($_POST['sar_orden'] ?? 0));
	update_term_meta($term_id, '_sar_imagen_id', absint($_POST['sar_imagen_id'] ?? 0));
};
add_action('created_area', $sar_guardar_area);
add_action('edited_area', $sar_guardar_area);

/* Selector de la Biblioteca de medios en las pantallas de áreas */
add_action('admin_enqueue_scripts', function () {
	$pantalla = get_current_screen();
	if (!$pantalla || $pantalla->taxonomy !== 'area') {
		return;
	}
	wp_enqueue_media();
	wp_add_inline_script('media-editor', <<<'JS'
		document.addEventListener('DOMContentLoaded', () => {
			const elegir = document.getElementById('sar_imagen_elegir');
			if (!elegir) return;
			const campo = document.getElementById('sar_imagen_id');
			const vista = document.getElementById('sar_imagen_vista');
			const quitar = document.getElementById('sar_imagen_quitar');
			let marco;
			elegir.addEventListener('click', () => {
				marco ??= wp.media({ title: 'Foto del área', library: { type: 'image' }, multiple: false });
				marco.off('select').on('select', () => {
					const adjunto = marco.state().get('selection').first().toJSON();
					campo.value = adjunto.id;
					vista.src = (adjunto.sizes?.medium || adjunto).url;
					vista.style.display = '';
					quitar.hidden = false;
				});
				marco.open();
			});
			quitar.addEventListener('click', () => {
				campo.value = '';
				vista.style.display = 'none';
				quitar.hidden = true;
			});
		});
	JS);
});
