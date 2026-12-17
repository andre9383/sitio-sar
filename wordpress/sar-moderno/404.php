<?php
/**
 * Página no encontrada.
 */

defined('ABSPATH') || exit;

get_header();
?>
<section class="relative isolate overflow-hidden bg-profundo text-white">
	<?php echo sar_curvas('portada', 'absolute inset-0 -z-10 h-full w-full', '0 0 1440 720', 0.45, 0.18); ?>
	<div class="mx-auto max-w-6xl px-4 py-24 sm:px-6 sm:py-32">
		<h1 class="max-w-[16ch] text-[clamp(2.4rem,6vw,4.4rem)] font-extrabold"><?php esc_html_e('Esta página no existe o cambió de lugar', 'sar-moderno'); ?></h1>
		<p class="mt-5 max-w-[52ch] text-lg text-white"><?php esc_html_e('Busca el programa que te interesa en el catálogo o escríbenos por WhatsApp.', 'sar-moderno'); ?></p>
		<div class="mt-8 flex flex-wrap gap-3">
			<a href="<?php echo esc_url(get_post_type_archive_link('programa')); ?>" class="inline-flex rounded-full bg-acento px-6 py-3.5 font-bold text-profundo"><?php esc_html_e('Ver programas', 'sar-moderno'); ?></a>
			<a href="<?php echo esc_url(home_url('/')); ?>" class="inline-flex rounded-full border border-white/60 px-6 py-3.5 font-bold"><?php esc_html_e('Ir al inicio', 'sar-moderno'); ?></a>
		</div>
	</div>
</section>
<?php
get_footer();
