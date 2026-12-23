<?php
/**
 * Carga el contenido inicial: 9 áreas, 34 programas y la página de créditos de fotografías.
 * Se ejecuta al activar el tema y desde Herramientas › Contenido SAR. Solo crea lo que falta (no duplica).
 */

defined('ABSPATH') || exit;

function sar_instalar_contenido(): array {
	$creado = ['areas' => 0, 'programas' => 0, 'paginas' => 0];
	// Una sola carga a la vez: dos activaciones simultáneas crearon programas repetidos. add_option falla si ya existe.
	if ((int) get_option('sar_instalando') < time() - 300) {
		delete_option('sar_instalando');
	}
	if (!add_option('sar_instalando', time(), '', false)) {
		return $creado;
	}
	$datos = sar_datos();
	$ids    = [];

	foreach ($datos['areas'] as $area) {
		$existente = get_term_by('slug', $area['id'], 'area');
		if ($existente) {
			$ids[$area['id']] = $existente->term_id;
			continue;
		}
		$nuevo = wp_insert_term($area['nombre'], 'area', ['slug' => $area['id'], 'description' => $area['descripcion']]);
		if (is_wp_error($nuevo)) {
			continue;
		}
		$ids[$area['id']] = $nuevo['term_id'];
		update_term_meta($nuevo['term_id'], '_sar_orden', (int) $area['orden']);
		update_term_meta($nuevo['term_id'], '_sar_foto_tema', (string) $area['foto']);
		$creado['areas']++;
	}

	foreach ($datos['programas'] as $p) {
		if (get_page_by_path($p['id'], OBJECT, 'programa')) {
			continue;
		}
		$id = wp_insert_post([
			'post_type'   => 'programa',
			'post_status' => 'publish',
			'post_title'  => $p['nombre'],
			'post_name'   => $p['id'],
			'menu_order'  => (int) $p['orden'],
		], true);
		if (is_wp_error($id)) {
			continue;
		}
		update_post_meta($id, '_sar_tipo', $p['tipo']);
		update_post_meta($id, '_sar_duracion', $p['duracion'] ?? '');
		update_post_meta($id, '_sar_norma', $p['norma'] ?? '');
		update_post_meta($id, '_sar_detalle', $p['detalle'] ?? '');
		if (isset($ids[$p['area']])) {
			wp_set_object_terms($id, [(int) $ids[$p['area']]], 'area');
		}
		$creado['programas']++;
	}

	if (!get_page_by_path('creditos')) {
		$pagina = wp_insert_post([
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => __('Créditos de fotografías', 'sar-moderno'),
			'post_name'   => 'creditos',
		]);
		if ($pagina && !is_wp_error($pagina)) {
			update_post_meta($pagina, '_wp_page_template', 'page-creditos.php');
			$creado['paginas']++;
		}
	}

	flush_rewrite_rules();
	delete_option('sar_instalando');
	return $creado;
}

add_action('after_switch_theme', function () {
	// Los tipos se registran en «init», que en esta petición se ejecutó antes de activar el tema.
	sar_registrar_tipos();
	set_transient('sar_resultado_instalacion', sar_instalar_contenido(), 300);
});

add_action('admin_notices', function () {
	$resultado = get_transient('sar_resultado_instalacion');
	if (!$resultado) {
		return;
	}
	delete_transient('sar_resultado_instalacion');
	printf(
		'<div class="notice notice-success is-dismissible"><p><strong>%s</strong> %s</p><p>%s</p></div>',
		esc_html__('SAR Moderno está activo.', 'sar-moderno'),
		esc_html(sprintf(
			/* translators: 1: áreas, 2: programas, 3: páginas */
			__('Se crearon %1$d áreas, %2$d programas y %3$d páginas.', 'sar-moderno'),
			$resultado['areas'],
			$resultado['programas'],
			$resultado['paginas']
		)),
		wp_kses_post(sprintf(
			/* translators: 1: enlace a programas, 2: enlace al personalizador */
			__('Revisa los <a href="%1$s">programas</a> y completa los datos del instituto en <a href="%2$s">Apariencia › Personalizar › Instituto SAR</a>.', 'sar-moderno'),
			esc_url(admin_url('edit.php?post_type=programa')),
			esc_url(admin_url('customize.php?autofocus[panel]=sar_instituto'))
		))
	);
});

/** Programas publicados con el mismo nombre que otro más antiguo: ID => nombre. */
function sar_programas_repetidos(): array {
	$vistos    = [];
	$repetidos = [];
	foreach (get_posts(['post_type' => 'programa', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC']) as $p) {
		$clave = sanitize_title($p->post_title);
		if (isset($vistos[$clave])) {
			$repetidos[$p->ID] = $p->post_title;
		}
		$vistos[$clave] = true;
	}
	return $repetidos;
}

/* Herramientas › Contenido SAR: vuelve a crear lo que falte (por ejemplo, si se borró un programa por error). */
add_action('admin_menu', function () {
	add_management_page(
		__('Contenido SAR', 'sar-moderno'),
		__('Contenido SAR', 'sar-moderno'),
		'manage_options',
		'sar-contenido',
		function () {
			$resultado = null;
			if (isset($_POST['sar_instalar']) && check_admin_referer('sar_instalar')) {
				$resultado = sar_instalar_contenido();
			}
			$quitados = null;
			if (isset($_POST['sar_quitar']) && check_admin_referer('sar_quitar')) {
				$quitados = count(array_filter(array_map('wp_trash_post', array_keys(sar_programas_repetidos()))));
			}
			$repetidos = sar_programas_repetidos();
			?>
			<div class="wrap">
				<h1><?php esc_html_e('Contenido SAR', 'sar-moderno'); ?></h1>
				<p><?php esc_html_e('Crea las áreas, los programas y la página de créditos que falten. No modifica ni duplica lo que ya existe.', 'sar-moderno'); ?></p>
				<?php if ($resultado) : ?>
					<div class="notice notice-success"><p><?php echo esc_html(sprintf(__('Listo: %1$d áreas, %2$d programas y %3$d páginas nuevas.', 'sar-moderno'), $resultado['areas'], $resultado['programas'], $resultado['paginas'])); ?></p></div>
				<?php endif; ?>
				<form method="post">
					<?php wp_nonce_field('sar_instalar'); ?>
					<p><button class="button button-primary" name="sar_instalar" value="1"><?php esc_html_e('Crear el contenido que falte', 'sar-moderno'); ?></button></p>
				</form>
				<h2><?php esc_html_e('Programas repetidos', 'sar-moderno'); ?></h2>
				<?php if (null !== $quitados) : ?>
					<div class="notice notice-success"><p><?php echo esc_html(sprintf(__('Listo: %d programas repetidos pasaron a la papelera.', 'sar-moderno'), $quitados)); ?></p></div>
				<?php endif; ?>
				<?php if ($repetidos) : ?>
					<p><?php echo esc_html(sprintf(__('Hay %d programas con el mismo nombre que otro. Se conserva el más antiguo de cada uno; los demás van a la papelera, de donde se pueden recuperar durante 30 días.', 'sar-moderno'), count($repetidos))); ?></p>
					<ul style="list-style:disc;padding-left:1.5em">
						<?php foreach ($repetidos as $id => $nombre) : ?>
							<li><a href="<?php echo esc_url(get_edit_post_link($id)); ?>"><?php echo esc_html($nombre); ?></a></li>
						<?php endforeach; ?>
					</ul>
					<form method="post">
						<?php wp_nonce_field('sar_quitar'); ?>
						<p><button class="button button-primary" name="sar_quitar" value="1"><?php esc_html_e('Enviar los repetidos a la papelera', 'sar-moderno'); ?></button></p>
					</form>
				<?php else : ?>
					<p><?php esc_html_e('No hay programas repetidos.', 'sar-moderno'); ?></p>
				<?php endif; ?>
			</div>
			<?php
		}
	);
});
