<?php
/**
 * Utilidades para las plantillas.
 */

defined('ABSPATH') || exit;

/** Datos iniciales del instituto (generados desde la versión Next.js). */
function sar_datos(): array {
	static $datos = null;
	if ($datos === null) {
		$datos = array_merge(require SAR_DIR . '/inc/datos-iniciales.php', require SAR_DIR . '/inc/textos.php');
	}
	return $datos;
}

/** Valor por defecto de cada ajuste del Personalizador. */
function sar_valores_por_defecto(): array {
	$d = sar_datos();
	return [
		'whatsapp'         => $d['contacto']['whatsapp'],
		'telefono'         => $d['contacto']['telefono'],
		'correo'           => $d['contacto']['correo'],
		'horario'          => $d['contacto']['horario'],
		'url_campus'       => $d['contacto']['campus'],
		'url_certificados' => $d['contacto']['certificados'],
		'url_pqrsd'        => $d['contacto']['pqrsd'],
		'resoluciones'     => implode("\n", $d['resoluciones']),
		'portada_titulo'   => 'Formación técnica para trabajar seguro',
		'portada_texto'    => 'Programas técnicos laborales, certificación en minería autorizada por el Ministerio de Trabajo y {cursos} cursos de seguridad industrial y oficios, en Yopal, Ubaté y Duitama.',
		'portada_imagen'   => '',
		'sedes'            => implode("\n", array_map(
			fn($s) => implode(' | ', [$s['ciudad'], $s['region'], $s['direccion'], $s['principal'] ? 'principal' : '']),
			$d['sedes']
		)),
		'cursos_virtuales' => implode("\n", $d['cursosVirtuales']),
		'preguntas'        => implode("\n", array_map(fn($q) => $q['p'] . ' | ' . $q['r'], $d['preguntas'])),
	];
}

/** Lee un ajuste del instituto (Apariencia › Personalizar › Instituto SAR). */
function sar_opcion(string $clave): string {
	// Con el plugin «SAR Plataforma» activo, el campus y la verificación apuntan a sus páginas, salvo que el panel diga otra cosa.
	if ($clave === 'url_campus' && function_exists('sarp_url_campus') && !get_theme_mod('sar_url_campus')) {
		return sarp_url_campus();
	}
	if ($clave === 'url_certificados' && function_exists('sarp_url_verificar') && !get_theme_mod('sar_url_certificados')) {
		return sarp_url_verificar();
	}
	if ($clave === 'url_pqrsd' && !get_theme_mod('sar_url_pqrsd') && ($p = get_page_by_path('pqrs'))) {
		return get_permalink($p);
	}
	$defecto = sar_valores_por_defecto()[$clave] ?? '';
	$valor   = get_theme_mod("sar_{$clave}", $defecto);
	return is_scalar($valor) ? trim((string) $valor) : $defecto; // la foto de la portada se guarda como número
}

/** Divide un campo de varias líneas en una lista sin líneas vacías. */
function sar_lineas(string $texto): array {
	return array_values(array_filter(array_map('trim', preg_split('/\R/', $texto)), 'strlen'));
}

function sar_resoluciones(): array {
	return sar_lineas(sar_opcion('resoluciones'));
}

function sar_cursos_virtuales(): array {
	return sar_lineas(sar_opcion('cursos_virtuales'));
}

/** Sedes: una por línea con el formato «Ciudad | Región | Dirección | principal». */
function sar_sedes(): array {
	return array_map(function ($linea) {
		$partes = array_map('trim', explode('|', $linea)) + ['', '', '', ''];
		return [
			'ciudad'    => $partes[0],
			'region'    => $partes[1],
			'direccion' => !in_array($partes[2], ['', 'Dirección por confirmar'], true) ? $partes[2] : __('Te enviamos la dirección exacta por WhatsApp', 'sar-moderno'),
			'principal' => strtolower($partes[3]) === 'principal',
		];
	}, sar_lineas(sar_opcion('sedes')));
}

/** Preguntas frecuentes: una por línea con el formato «Pregunta | Respuesta». */
function sar_preguntas(): array {
	$lista = [];
	foreach (sar_lineas(sar_opcion('preguntas')) as $linea) {
		[$p, $r] = array_map('trim', explode('|', $linea, 2)) + ['', ''];
		if ($p !== '' && $r !== '') {
			$lista[] = ['p' => $p, 'r' => $r];
		}
	}
	return $lista;
}

/** Enlace de WhatsApp con un mensaje ya escrito. */
function sar_whatsapp(string $mensaje): string {
	$numero = preg_replace('/\D/', '', sar_opcion('whatsapp'));
	return 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensaje);
}

function sar_tel(): string {
	return 'tel:+57' . preg_replace('/\D/', '', sar_opcion('telefono'));
}

/**
 * Foto incluida en el tema (assets/img/fotos), con su crédito.
 * Devuelve: url, ancho, alt, autor, licencia, fuente.
 */
function sar_foto_tema(string $archivo): ?array {
	$meta = sar_datos()['fotos'][$archivo] ?? null;
	if (!$archivo || !$meta) {
		return null;
	}
	return ['url' => SAR_URI . '/assets/img/fotos/' . $archivo] + $meta;
}

/** Foto de la Biblioteca de medios, con el pie de foto como crédito. */
function sar_foto_adjunto(int $id): ?array {
	$url = wp_get_attachment_image_url($id, 'full');
	if (!$url) {
		return null;
	}
	$meta = wp_get_attachment_metadata($id) ?: [];
	return [
		'url'      => $url,
		'ancho'    => (int) ($meta['width'] ?? 0),
		'alt'      => (string) get_post_meta($id, '_wp_attachment_image_alt', true),
		'autor'    => wp_strip_all_tags((string) wp_get_attachment_caption($id)),
		'licencia' => '',
		'fuente'   => '',
		'id'       => $id,
	];
}

/** Foto elegida en el panel (Imágenes, plugin SAR Plataforma) para un espacio que trae una foto fija, o null. */
function sar_foto_elegida(string $clave): ?array {
	$id = (int) apply_filters('sar_foto_elegida', 0, $clave);
	return $id ? sar_foto_adjunto($id) : null;
}

/** Foto profesional incluida en el tema (lista en inc/fotos-pro.php), o null si el archivo no está. */
function sar_foto_pro(string $clave): ?array {
	if ($elegida = sar_foto_elegida($clave)) {
		return $elegida;
	}
	static $lista = null;
	$lista ??= require SAR_DIR . '/inc/fotos-pro.php';
	$ruta = '/assets/img/fotos/pro/' . $clave . '.webp';
	if (!isset($lista[$clave]) || !is_file(SAR_DIR . $ruta)) {
		return null;
	}
	return [
		'url'      => SAR_URI . $ruta,
		'ancho'    => $clave === 'portada' ? 2400 : (str_starts_with($clave, 'programa-') ? 1200 : 1600),
		'alt'      => $lista[$clave][0],
		'autor'    => '',
		'licencia' => 'Adobe Stock',
		'fuente'   => 'https://stock.adobe.com/' . $lista[$clave][1],
	];
}

/** Atributos src y srcset de una foto: en pantallas o recuadros pequeños se carga la versión liviana. */
function sar_src(array $foto, string $tamanos = '100vw'): string {
	$src = 'src="' . esc_url($foto['url']) . '"';
	if (!empty($foto['id'])) {
		$juego = wp_get_attachment_image_srcset((int) $foto['id'], 'full');
		return $src . ($juego ? sprintf(' srcset="%s" sizes="%s"', esc_attr($juego), esc_attr($tamanos)) : '');
	}
	$ruta = str_replace(SAR_URI, '', $foto['url']);
	if (!str_starts_with($ruta, '/assets/img/fotos/pro/')) {
		return $src;
	}
	$chica = str_replace('.webp', '-m.webp', $ruta);
	return $src . sprintf(' srcset="%s %dw, %s %dw" sizes="%s"', esc_url(SAR_URI . $chica), str_contains($ruta, '/portada') ? 1200 : 760, esc_url($foto['url']), $foto['ancho'], esc_attr($tamanos));
}

/** Foto propia de un programa: imagen destacada, foto incluida para ese programa o, si no hay, la de su área. */
function sar_foto_programa($programa): ?array {
	$post = get_post($programa);
	if (!$post) {
		return null;
	}
	$foto = has_post_thumbnail($post) ? sar_foto_adjunto((int) get_post_thumbnail_id($post)) : null;
	return $foto ?? sar_foto_pro('programa-' . $post->post_name) ?? sar_foto_area(sar_area_de($post));
}

/** Entradas del blog para mostrar, sin la de ejemplo que trae WordPress. */
function sar_noticias(int $cuantas = 3): array {
	$ejemplo = array_filter(array_map(fn($s) => get_page_by_path($s, OBJECT, 'post'), ['hola-mundo', 'hello-world']));
	return get_posts(['numberposts' => $cuantas, 'post__not_in' => wp_list_pluck($ejemplo, 'ID')]);
}

/** Dirección del podcast (plugin SAR Plataforma), o cadena vacía si no está disponible. */
function sar_url_podcast(): string {
	return function_exists('sarp_url_podcast') ? sarp_url_podcast() : '';
}

/** Foto de un área: la elegida en el panel o, si no hay, la incluida en el tema. */
function sar_foto_area($termino): ?array {
	if (!$termino instanceof WP_Term) {
		return null;
	}
	$id = (int) get_term_meta($termino->term_id, '_sar_imagen_id', true);
	if ($id && ($foto = sar_foto_adjunto($id))) {
		return $foto;
	}
	return sar_foto_pro('area-' . $termino->slug) ?? sar_foto_tema((string) get_term_meta($termino->term_id, '_sar_foto_tema', true));
}

/** Las fotos de 1600 px o más se usan a pantalla completa; las demás, en tamaños donde se ven nítidas. */
function sar_alta_resolucion(?array $foto): bool {
	return $foto && (int) $foto['ancho'] >= 1600;
}

/** Foto de fondo de la portada (Personalizador) o la incluida en el tema. */
function sar_foto_portada(): ?array {
	$id = (int) sar_opcion('portada_imagen');
	if ($id && ($foto = sar_foto_adjunto($id))) {
		return $foto;
	}
	if ($foto = sar_foto_pro('portada')) {
		return $foto;
	}
	$portada = sar_datos()['portada'];
	return $portada ? sar_foto_tema($portada[0]) : null;
}

/** Créditos de una foto en una línea, o cadena vacía si no hay autor. */
function sar_credito(?array $foto): string {
	if (!$foto || empty($foto['autor'])) {
		return '';
	}
	return trim($foto['autor'] . (empty($foto['licencia']) ? '' : ', ' . $foto['licencia']));
}

/** Áreas ordenadas como en el panel. */
function sar_areas(): array {
	$terminos = get_terms([
		'taxonomy'   => 'area',
		'hide_empty' => false,
		'meta_key'   => '_sar_orden',
		'orderby'    => 'meta_value_num',
		'order'      => 'ASC',
	]);
	return is_wp_error($terminos) ? [] : $terminos;
}

/** Programas publicados, en el orden del panel (atributo «Orden»). */
function sar_programas(array $args = []): array {
	return get_posts(array_merge([
		'post_type'      => 'programa',
		'posts_per_page' => -1,
		'orderby'        => ['menu_order' => 'ASC', 'title' => 'ASC'],
		'no_found_rows'  => true,
	], $args));
}

/** Área principal de un programa. */
function sar_area_de($programa): ?WP_Term {
	$terminos = get_the_terms($programa, 'area');
	return ($terminos && !is_wp_error($terminos)) ? $terminos[0] : null;
}

/** Campos del programa. */
function sar_programa(int $id): array {
	return [
		'tipo'     => (string) get_post_meta($id, '_sar_tipo', true) ?: 'Curso',
		'duracion' => (string) get_post_meta($id, '_sar_duracion', true),
		'norma'    => (string) get_post_meta($id, '_sar_norma', true),
		'detalle'  => (string) get_post_meta($id, '_sar_detalle', true),
	];
}

const SAR_TIPOS = ['Técnico laboral', 'Certificación MinTrabajo', 'Curso', 'Diplomado'];

/** Clases de la etiqueta de cada tipo de programa. */
function sar_clase_tipo(string $tipo): string {
	return [
		'Técnico laboral'          => 'bg-marca text-white',
		'Certificación MinTrabajo' => 'bg-acento text-profundo',
		'Diplomado'                => 'bg-profundo text-white',
	][$tipo] ?? 'bg-secondary text-profundo';
}

/** Cantidad de cursos (sin técnicos laborales ni minería), para el texto de portada. */
function sar_conteo_cursos(): int {
	$excluir = array_filter(array_map(fn($slug) => get_term_by('slug', $slug, 'area'), ['tecnicos', 'mineria']));
	return count(sar_programas([
		'fields'    => 'ids',
		'tax_query' => $excluir ? [[
			'taxonomy' => 'area',
			'terms'    => array_map(fn($t) => $t->term_id, $excluir),
			'operator' => 'NOT IN',
		]] : [],
	]));
}

/** Íconos (Lucide, licencia ISC) en línea. */
function sar_icono(string $nombre, string $clase = 'size-5'): string {
	$trazos = [
		'whatsapp'   => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
		'lupa'       => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
		'birrete'    => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
		'check'      => '<path d="M20 6 9 17l-5-5"/>',
		'qr'         => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/>',
		'reloj'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'telefono'   => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
		'menu'       => '<path d="M4 12h16M4 6h16M4 18h16"/>',
		'cerrar'     => '<path d="M18 6 6 18M6 6l12 12"/>',
		'buscar'     => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
		'ubicacion'  => '<path d="M20 10c0 4.99-5.54 10.19-7.4 11.8a1 1 0 0 1-1.2 0C9.54 20.19 4 14.99 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
		'reloj'      => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
		'escudo'     => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
		'correo'     => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
		'microfono'  => '<path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2M12 19v3"/>',
		'edificio'   => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
		'casco'      => '<path d="M10 10V5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v5"/><path d="M14 6a6 6 0 0 1 6 6v3M4 15v-3a6 6 0 0 1 6-6"/><rect x="2" y="15" width="20" height="4" rx="1"/>',
		'calendario' => '<path d="M8 2v4M16 2v4M3 10h18"/><rect width="18" height="18" x="3" y="4" rx="2"/>',
		'flecha'     => '<path d="m9 18 6-6-6-6"/>',
		'mas'        => '<path d="M5 12h14M12 5v14"/>',
	];
	return sprintf(
		'<svg class="%s" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">%s</svg>',
		esc_attr($clase),
		$trazos[$nombre] ?? ''
	);
}

/** Curvas de nivel en SVG (las mismas de la versión Next.js). */
function sar_curvas(string $cual, string $clase, string $viewbox = '0 0 1440 720', float $fuerte = 0.5, float $suave = 0.2, bool $animadas = false, string $color = '#7cc68d'): string {
	static $curvas = null;
	$curvas ??= require SAR_DIR . '/inc/curvas.php';
	$caminos = '';
	foreach ($curvas[$cual] as $i => $d) {
		$resaltada = $i % 4 === 3;
		$caminos  .= sprintf(
			'<path%s d="%s" fill="none" stroke="%s" stroke-opacity="%s" stroke-width="%s"/>',
			$animadas ? ' class="curva"' : '',
			esc_attr($d),
			esc_attr($color),
			$resaltada ? $fuerte : $suave,
			$resaltada ? '1.6' : '1'
		);
	}
	return sprintf('<svg aria-hidden="true" class="%s" viewBox="%s" preserveAspectRatio="xMidYMid slice">%s</svg>', esc_attr($clase), esc_attr($viewbox), $caminos);
}

/** Texto de la portada con {cursos} reemplazado por el número real. */
function sar_texto_portada(): string {
	return str_replace('{cursos}', (string) sar_conteo_cursos(), sar_opcion('portada_texto'));
}

/** Menú del panel si existe; si no, los enlaces a las secciones de la portada. */
function sar_menu(string $clase_ul, string $clase_a, array $enlaces): void {
	if (has_nav_menu('principal')) {
		wp_nav_menu([
			'theme_location' => 'principal',
			'container'      => false,
			'menu_class'     => $clase_ul,
			'depth'          => 1,
			'link_class'     => $clase_a, // ver filtro nav_menu_link_attributes en este archivo
		]);
		return;
	}
	echo '<ul class="' . esc_attr($clase_ul) . '">';
	foreach ($enlaces as $ancla => $texto) {
		printf('<li><a class="%s" href="%s">%s</a></li>', esc_attr($clase_a), esc_url(preg_match('#^https?://#', $ancla) ? $ancla : home_url('/' . $ancla)), esc_html($texto));
	}
	echo '</ul>';
}

add_filter('nav_menu_link_attributes', function ($atributos, $item, $args) {
	if (!empty($args->link_class)) {
		$atributos['class'] = $args->link_class;
	}
	return $atributos;
}, 10, 3);
