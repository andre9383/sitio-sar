<?php
/**
 * Descripción, datos estructurados y títulos.
 * Si el sitio usa Yoast SEO o Rank Math, el tema les deja la descripción a ellos.
 */

defined('ABSPATH') || exit;

function sar_hay_plugin_seo(): bool {
	return defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION');
}

function sar_descripcion(): string {
	if (is_singular('programa')) {
		$id       = get_queried_object_id();
		$p        = sar_programa($id);
		$detalles = implode(', ', array_filter([$p['tipo'], $p['duracion'], $p['norma']]));
		return sprintf(
			/* translators: 1: programa, 2: tipo, duración y norma */
			__('%1$s: %2$s. Formación presencial en horarios de mañana, tarde y noche en Yopal, Ubaté y Duitama.', 'sar-moderno'),
			get_the_title($id),
			$detalles
		);
	}
	if (is_tax('area')) {
		$termino = get_queried_object();
		return wp_strip_all_tags($termino->description ?: $termino->name);
	}
	return __('Técnicos laborales, certificación en minería subterránea y a cielo abierto autorizada por MinTrabajo, trabajo en alturas y más de 30 cursos. Horarios de mañana, tarde y noche.', 'sar-moderno');
}

add_action('wp_head', function () {
	if (!sar_hay_plugin_seo()) {
		printf("<meta name=\"description\" content=\"%s\">\n", esc_attr(sar_descripcion()));
		printf("<meta property=\"og:title\" content=\"%s\">\n", esc_attr(wp_get_document_title()));
		printf("<meta property=\"og:description\" content=\"%s\">\n", esc_attr(sar_descripcion()));
		echo "<meta property=\"og:locale\" content=\"es_CO\">\n<meta property=\"og:type\" content=\"website\">\n";
		$foto = is_singular('programa') ? sar_foto_area(sar_area_de(get_queried_object_id())) : sar_foto_portada();
		if ($foto) {
			printf("<meta property=\"og:image\" content=\"%s\">\n", esc_url($foto['url']));
		}
	}

	if (is_front_page()) {
		$datos = [
			'@context'  => 'https://schema.org',
			'@type'     => 'EducationalOrganization',
			'name'      => get_bloginfo('name'),
			'url'       => home_url('/'),
			'email'     => sar_opcion('correo'),
			'telephone' => '+57 ' . sar_opcion('telefono'),
			'address'   => array_map(fn($s) => array_filter([
				'@type'           => 'PostalAddress',
				'addressLocality' => $s['ciudad'],
				'addressRegion'   => $s['region'],
				'addressCountry'  => 'CO',
				'streetAddress'   => $s['principal'] ? $s['direccion'] : null,
			]), sar_sedes()),
		];
		printf("<script type=\"application/ld+json\">%s</script>\n", wp_json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
	}

	if (is_singular('programa')) {
		$id    = get_queried_object_id();
		$p     = sar_programa($id);
		$curso = array_filter([
			'@context'    => 'https://schema.org',
			'@type'       => 'Course',
			'name'        => get_the_title($id),
			'description' => sar_descripcion(),
			'provider'    => ['@type' => 'EducationalOrganization', 'name' => get_bloginfo('name'), 'sameAs' => home_url('/')],
			'educationalCredentialAwarded' => $p['tipo'],
		]);
		printf("<script type=\"application/ld+json\">%s</script>\n", wp_json_encode($curso, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
	}
}, 5);

add_filter('document_title_separator', fn() => '|');
