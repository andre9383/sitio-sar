<?php
/**
 * Encabezado: logo, menú, botón de WhatsApp y menú móvil.
 */

defined('ABSPATH') || exit;

$sar_enlaces = [
	sar_url_pagina('institucion', '#inicio')         => __('Institución', 'sar-moderno'),
	home_url('/#programas')                          => __('Carreras técnicas', 'sar-moderno'),
	home_url('/#virtual')                            => __('Cursos y diplomados', 'sar-moderno'),
	sar_url_podcast()                                => __('Podcast', 'sar-moderno'),
	sar_opcion('url_certificados')                   => __('Certificados', 'sar-moderno'),
	sar_opcion('url_pqrsd')                          => __('PQRSD', 'sar-moderno'),
	sar_url_pagina('contactanos', '#sedes')          => __('Contáctanos', 'sar-moderno'),
];
unset($sar_enlaces['']); // sin el plugin no hay podcast

?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#06281a">
	<?php wp_head(); ?>
</head>
<body <?php body_class('min-h-dvh'); ?>>
<?php wp_body_open(); ?>
<a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-acento focus:px-4 focus:py-2 focus:text-profundo"><?php esc_html_e('Saltar al contenido', 'sar-moderno'); ?></a>

<header class="b-cabecera sticky top-0 z-40" data-cabecera>
	<div class="b-contenedor n-barra">
		<a href="<?php echo esc_url(home_url('/')); ?>" class="block shrink-0" aria-label="<?php echo esc_attr(get_bloginfo('name') . ', ' . __('inicio', 'sar-moderno')); ?>">
			<?php
			$sar_logo = get_theme_mod('custom_logo');
			if ($sar_logo) {
				echo wp_get_attachment_image($sar_logo, 'full', false, ['class' => 'h-11 w-auto', 'alt' => get_bloginfo('name')]);
			} else {
				printf('<img src="%s" alt="%s" width="342" height="147" class="h-11 w-auto">', esc_url(SAR_URI . '/assets/img/logo-sar.png'), esc_attr__('Ingeniería & Servicios SAR', 'sar-moderno'));
			}
			?>
		</a>

		<nav aria-label="<?php esc_attr_e('Principal', 'sar-moderno'); ?>" class="n-nav">
			<?php sar_menu('n-nav__lista', 'n-nav__enlace', $sar_enlaces); ?>
		</nav>

		<div class="flex items-center gap-2">
			<a href="<?php echo esc_url(sar_opcion('url_campus')); ?>" class="b-cabecera__campus">
				<?php echo sar_icono('birrete', 'size-4'); ?>
				<?php esc_html_e('Campus', 'sar-moderno'); ?>
			</a>
			<a href="<?php echo esc_url(sar_whatsapp(__('Hola, quiero información sobre los programas del Instituto SAR.', 'sar-moderno'))); ?>" target="_blank" rel="noopener"
				class="b-cabecera__wa hidden items-center gap-2 sm:inline-flex">
				<?php echo sar_icono('whatsapp', 'size-4'); ?>
				<?php esc_html_e('WhatsApp', 'sar-moderno'); ?>
			</a>
			<button type="button" data-abrir-menu aria-controls="menu-movil" aria-expanded="false"
				class="inline-flex size-11 items-center justify-center rounded-full text-profundo hover:bg-marca-claro n-hamburguesa"
				aria-label="<?php esc_attr_e('Abrir menú', 'sar-moderno'); ?>">
				<?php echo sar_icono('menu', 'size-6'); ?>
			</button>
		</div>
	</div>
</header>

<dialog id="menu-movil" class="menu-movil m-0 ml-auto h-dvh max-h-none w-[85vw] max-w-sm bg-white p-6 text-profundo backdrop:bg-black/50">
	<div class="flex items-center justify-between">
		<p class="font-display text-2xl font-bold"><?php esc_html_e('Menú', 'sar-moderno'); ?></p>
		<button type="button" data-cerrar-menu class="inline-flex size-11 items-center justify-center rounded-full hover:bg-marca-claro" aria-label="<?php esc_attr_e('Cerrar menú', 'sar-moderno'); ?>">
			<?php echo sar_icono('cerrar', 'size-6'); ?>
		</button>
	</div>
	<nav aria-label="<?php esc_attr_e('Móvil', 'sar-moderno'); ?>" class="mt-6">
		<?php sar_menu('flex flex-col [&>li]:border-b [&>li]:border-linea', 'block py-4 text-lg', $sar_enlaces); ?>
	</nav>
</dialog>

<main id="contenido">
