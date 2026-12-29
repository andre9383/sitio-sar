<?php
/**
 * Barra del podcast en la portada: reproductor a la izquierda y texto a la derecha.
 * Suena el episodio con archivo de audio más reciente. Si ninguno tiene audio propio (YouTube, Spotify), enlaza al
 * más nuevo; sin episodios, anuncia el podcast y lleva a su página.
 */

defined('ABSPATH') || exit;

if (!function_exists('sarp_podcast_episodios') || !sar_url_podcast()) {
	return;
}
$episodios = sarp_podcast_episodios('web', 20);
$episodio  = $episodios[0] ?? null;
$con_audio = false;
foreach ($episodios as $e) {
	if ('audio' === sarp_podcast_medio(sarp_podcast_meta($e->ID)['medio'])[0]) {
		$episodio  = $e;
		$con_audio = true;
		break;
	}
}
$url = $episodio ? add_query_arg('episodio', $episodio->ID, sar_url_podcast()) : sar_url_podcast();
?>
<section class="b-contenedor n-barrapod<?php echo $con_audio ? ' n-barrapod--audio' : ''; ?>" aria-labelledby="t-barrapod">
	<div class="n-barrapod__caja revelar">
		<div class="n-barrapod__rep">
			<?php if ($con_audio) : ?>
				<?php echo sarp_podcast_reproductor($episodio); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php else : ?>
				<a class="b-boton b-boton--sol" href="<?php echo esc_url($url); ?>"><?php echo sar_icono('microfono', 'b-ico'); ?><?php echo $episodio ? esc_html__('Escuchar el episodio', 'sar-moderno') : esc_html__('Conocer el podcast', 'sar-moderno'); ?></a>
			<?php endif; ?>
		</div>
		<div class="n-barrapod__txt">
			<h2 id="t-barrapod"><?php esc_html_e('Escucha nuestro podcast', 'sar-moderno'); ?></h2>
			<p><?php if ($episodio) : ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($episodio->post_title); ?></a><?php else : ?><?php esc_html_e('Muy pronto, el primer episodio', 'sar-moderno'); ?><?php endif; ?></p>
		</div>
		<?php echo sar_icono('microfono', 'n-barrapod__ico'); ?>
	</div>
</section>
