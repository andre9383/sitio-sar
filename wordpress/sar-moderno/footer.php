<?php
/**
 * Pie de página y barra fija de contacto en móvil.
 */

defined('ABSPATH') || exit;

$sar_creditos = get_page_by_path('creditos');
?>
</main>

<footer class="bg-profundo pb-24 text-white/80 sm:pb-0">
	<div class="mx-auto grid n-ancho gap-10 px-4 py-16 sm:px-6 md:grid-cols-3">
		<div>
			<img src="<?php echo esc_url(sar_foto_elegida('logo_blanco')['url'] ?? SAR_URI . '/assets/img/logo-sar-blanco.png'); ?>" alt="<?php esc_attr_e('Ingeniería & Servicios SAR', 'sar-moderno'); ?>" width="342" height="147" class="h-11 w-auto" loading="lazy">
			<p class="mt-4 max-w-[36ch] text-sm">
				<?php
				printf(
					/* translators: %s: resoluciones */
					esc_html__('Institución privada de Educación para el Trabajo y el Desarrollo Humano. %s, Secretaría de Educación de Yopal.', 'sar-moderno'),
					esc_html(implode(' y ', sar_resoluciones()))
				);
				?>
			</p>
		</div>
		<ul class="space-y-3 text-sm">
			<li class="flex gap-2"><?php echo sar_icono('telefono', 'size-4 mt-0.5 shrink-0'); ?><a href="<?php echo esc_attr(sar_tel()); ?>"><?php echo esc_html(sar_opcion('telefono')); ?></a></li>
			<li class="flex gap-2"><?php echo sar_icono('correo', 'size-4 mt-0.5 shrink-0'); ?><a href="mailto:<?php echo esc_attr(sar_opcion('correo')); ?>"><?php echo esc_html(sar_opcion('correo')); ?></a></li>
			<li class="flex gap-2"><?php echo sar_icono('reloj', 'size-4 mt-0.5 shrink-0'); ?><?php echo esc_html(sar_opcion('horario')); ?></li>
		</ul>
		<?php if (has_nav_menu('pie')) : ?>
			<?php wp_nav_menu(['theme_location' => 'pie', 'container' => false, 'menu_class' => 'space-y-3 text-sm [&_a:hover]:text-acento', 'depth' => 1]); ?>
		<?php else : ?>
			<ul class="space-y-3 text-sm">
				<li><a class="hover:text-acento" href="<?php echo esc_url(sar_url_pagina('institucion', '#inicio')); ?>"><?php esc_html_e('Institución', 'sar-moderno'); ?></a></li>
				<li><a class="hover:text-acento" href="<?php echo esc_url(sar_url_pagina('contactanos', '#sedes')); ?>"><?php esc_html_e('Contáctanos', 'sar-moderno'); ?></a></li>
				<li><a class="hover:text-acento" href="<?php echo esc_url(sar_opcion('url_pqrsd')); ?>"><?php esc_html_e('Peticiones, quejas y reclamos (PQRSD)', 'sar-moderno'); ?></a></li>
				<li><a class="hover:text-acento" href="<?php echo esc_url(sar_opcion('url_campus')); ?>"><?php esc_html_e('Campus virtual', 'sar-moderno'); ?></a></li>
				<?php if (sar_url_podcast()) : ?><li><a class="hover:text-acento" href="<?php echo esc_url(sar_url_podcast()); ?>"><?php esc_html_e('Podcast', 'sar-moderno'); ?></a></li><?php endif; ?>
				<?php if (sar_noticias(1) && ($sar_blog = sar_url_pagina('publicaciones'))) : ?><li><a class="hover:text-acento" href="<?php echo esc_url($sar_blog); ?>"><?php esc_html_e('Publicaciones', 'sar-moderno'); ?></a></li><?php endif; ?>
				<li><a class="hover:text-acento" href="<?php echo esc_url(sar_opcion('url_certificados')); ?>"><?php esc_html_e('Verificar certificado', 'sar-moderno'); ?></a></li>
				<?php if ($sar_creditos) : ?>
					<li><a class="hover:text-acento" href="<?php echo esc_url(get_permalink($sar_creditos)); ?>"><?php esc_html_e('Créditos de fotografías', 'sar-moderno'); ?></a></li>
				<?php endif; ?>
			</ul>
		<?php endif; ?>
	</div>
	<p class="border-t border-white/10 px-4 py-6 text-center text-sm text-white/80">
		© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?>
	</p>
</footer>

<?php /* Barra fija en móvil: la zona del pulgar es la más tocada en pantallas pequeñas. */ ?>
<div class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-[1fr_auto] gap-2 border-t border-linea bg-fondo/95 p-3 backdrop-blur sm:hidden">
	<a href="<?php echo esc_url(sar_whatsapp(__('Hola, quiero información sobre los programas del Instituto SAR.', 'sar-moderno'))); ?>" target="_blank" rel="noopener"
		class="flex items-center justify-center gap-2 rounded-full n-wa-movil py-3.5 font-bold">
		<?php echo sar_icono('whatsapp'); ?>
		<?php esc_html_e('Escribir por WhatsApp', 'sar-moderno'); ?>
	</a>
	<a href="<?php echo esc_attr(sar_tel()); ?>" aria-label="<?php esc_attr_e('Llamar al instituto', 'sar-moderno'); ?>" class="flex size-[52px] items-center justify-center rounded-full bg-profundo text-white">
		<?php echo sar_icono('telefono'); ?>
	</a>
</div>

<?php wp_footer(); ?>
</body>
</html>
