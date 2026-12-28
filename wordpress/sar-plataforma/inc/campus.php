<?php
/**
 * Campus virtual del estudiante: código corto [sar_campus].
 * Vistas: ingreso / solicitud de acceso, mis cursos, ficha del curso, lección (lectura, video, evaluación, taller),
 * certificados y perfil. Cada acción se valida en el servidor (sesión, matrícula, nonce y permisos).
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Matrículas y progreso ---------- */
function sarp_matricula( $uid, $curso_id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'matriculas' ) . ' WHERE user_id=%d AND curso_id=%d', $uid, $curso_id ) ); // phpcs:ignore
}
function sarp_matriculas_usuario( $uid ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'matriculas' ) . " WHERE user_id=%d AND estado<>'suspendida' ORDER BY inicio DESC", $uid ) ); // phpcs:ignore
}
function sarp_matricular( $uid, $curso_id, $empresa_id = 0 ) {
	global $wpdb;
	if ( 'sar_curso' !== get_post_type( $curso_id ) ) {
		return false;
	}
	$m = sarp_matricula( $uid, $curso_id );
	if ( $m ) {
		if ( 'suspendida' === $m->estado ) {
			$wpdb->update( sarp_t( 'matriculas' ), array( 'estado' => 'activa' ), array( 'id' => $m->id ) );
		}
		if ( $empresa_id && (int) $m->empresa_id !== (int) $empresa_id ) {
			$wpdb->update( sarp_t( 'matriculas' ), array( 'empresa_id' => (int) $empresa_id ), array( 'id' => $m->id ) );
		}
		// El certificado se crea (o se actualiza) con los datos de la inscripción, sin escribirlos a mano.
		sarp_cert_de_inscripcion( $uid, $curso_id, $empresa_id ? $empresa_id : (int) $m->empresa_id );
		return (int) $m->id;
	}
	$wpdb->insert( sarp_t( 'matriculas' ), array(
		'user_id'    => (int) $uid,
		'curso_id'   => (int) $curso_id,
		'empresa_id' => (int) $empresa_id,
		'estado'     => 'activa',
		'inicio'     => current_time( 'mysql' ),
		'creado_por' => get_current_user_id(),
	) );
	$mid = (int) $wpdb->insert_id;
	sarp_cert_de_inscripcion( $uid, $curso_id, $empresa_id );
	return $mid;
}
function sarp_progreso_curso( $uid, $curso_id ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'progreso' ) . ' WHERE user_id=%d AND curso_id=%d', $uid, $curso_id ) ); // phpcs:ignore
	$out  = array();
	foreach ( $rows as $r ) {
		$out[ (int) $r->leccion_id ] = $r;
	}
	return $out;
}
function sarp_leccion_completa( $leccion_id, $p ) {
	if ( ! $p ) {
		return false;
	}
	$t = sarp_tipo( $leccion_id );
	return in_array( $t, array( 'evaluacion', 'taller' ), true ) ? 'aprobado' === $p->estado : true;
}
function sarp_guardar_progreso( $uid, $leccion_id, $datos ) {
	global $wpdb;
	$t     = sarp_t( 'progreso' );
	$curso = (int) get_post_meta( $leccion_id, '_sar_curso', true );
	$id    = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE user_id=%d AND leccion_id=%d", $uid, $leccion_id ) ); // phpcs:ignore
	$datos = array_merge( $datos, array( 'actualizado' => current_time( 'mysql' ) ) );
	if ( $id ) {
		$wpdb->update( $t, $datos, array( 'id' => $id ) );
	} else {
		$wpdb->insert( $t, array_merge( array( 'user_id' => $uid, 'leccion_id' => $leccion_id, 'curso_id' => $curso ), $datos ) );
	}
	sarp_recalcular( $uid, $curso );
}

/** Recalcula el avance; al llegar al 100 % la matrícula queda completada y se crea la solicitud de certificado. */
function sarp_recalcular( $uid, $curso_id ) {
	global $wpdb;
	$m = sarp_matricula( $uid, $curso_id );
	if ( ! $m ) {
		return;
	}
	$ls    = sarp_lecciones( $curso_id );
	$p     = sarp_progreso_curso( $uid, $curso_id );
	$hecho = 0;
	$notas = array();
	$final = null;
	foreach ( $ls as $l ) {
		$pl = $p[ $l->ID ] ?? null;
		if ( sarp_leccion_completa( $l->ID, $pl ) ) {
			$hecho++;
		}
		if ( $pl && 'evaluacion' === sarp_tipo( $l->ID ) && null !== $pl->nota ) {
			$notas[] = (int) $pl->nota;
			if ( get_post_meta( $l->ID, '_sar_final', true ) ) {
				$final = (int) $pl->nota;
			}
		}
	}
	$pct  = $ls ? (int) floor( 100 * $hecho / count( $ls ) ) : 0;
	$nota = null !== $final ? $final : ( $notas ? (int) round( array_sum( $notas ) / count( $notas ) ) : null );
	$upd  = array( 'progreso' => $pct, 'nota_final' => $nota );
	if ( $ls && 100 === $pct && 'activa' === $m->estado ) {
		$upd['estado']     = 'completada';
		$upd['completada'] = current_time( 'mysql' );
		$upd['certificado_id'] = sarp_solicitar_certificado( $uid, $curso_id, $m, $nota );
	}
	$wpdb->update( sarp_t( 'matriculas' ), $upd, array( 'id' => $m->id ) );
}

function sarp_puede_ver( $curso_id ) {
	if ( current_user_can( SARP_CAP ) ) {
		return true;
	}
	$m = sarp_matricula( get_current_user_id(), $curso_id );
	return $m && in_array( $m->estado, array( 'activa', 'completada' ), true );
}

/* ---------- Recursos ---------- */
add_action( 'wp_enqueue_scripts', function () {
	$id = (int) get_option( 'sarp_pagina_campus' );
	$v  = (int) get_option( 'sarp_pagina_certificados' );
	if ( ( $id && is_page( $id ) ) || ( $v && is_page( $v ) ) || ( is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'sar_campus' ) ) ) {
		wp_enqueue_style( 'sarp-fuentes', SARP_URL . 'assets/fuentes.css', array(), SARP_VERSION );
		wp_enqueue_style( 'sarp-campus', SARP_URL . 'assets/campus.css', array(), SARP_VERSION );
		wp_enqueue_script( 'sarp-campus', SARP_URL . 'assets/campus.js', array(), SARP_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		// Departamentos y municipios para el formulario de registro.
		if ( isset( $_GET['vista'] ) && 'registro' === $_GET['vista'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_enqueue_script( 'sarp-colombia', SARP_URL . 'assets/colombia-datos.js', array(), SARP_VERSION, true );
			wp_enqueue_script( 'sarp-ubicacion', SARP_URL . 'assets/ubicacion.js', array( 'sarp-colombia' ), SARP_VERSION, true );
		}
	}
} );
/**
 * Instalador de la app: viaja dentro del plugin, en una carpeta cerrada y con un nombre al azar.
 * No está en el repositorio (es público): se agrega al armar el zip de entrega.
 */
function sarp_archivo_apk() {
	$f = glob( SARP_DIR . 'privado/sar-administrador-*.bin' );
	return $f ? end( $f ) : '';
}
// Descarga: /campus-virtual/?vista=app&descargar=1. Solo administradores; los demás ven el ingreso o el campus.
add_action( 'template_redirect', function () {
	$id = (int) get_option( 'sarp_pagina_campus' );
	if ( ! $id || ! is_page( $id ) || ! isset( $_GET['vista'], $_GET['descargar'] ) || 'app' !== $_GET['vista'] || ! current_user_can( SARP_CAP_ADMIN ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$apk = sarp_archivo_apk();
	if ( ! $apk ) {
		return; // La página de la app explica que falta el instalador.
	}
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: application/vnd.android.package-archive' );
	header( 'Content-Disposition: attachment; filename="SAR-Administrador.apk"' );
	header( 'Content-Length: ' . filesize( $apk ) );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $apk ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
} );
function sarp_cargar_generador_certificado() {
	wp_enqueue_script( 'sarp-jspdf', SARP_URL . 'assets/vendor/jspdf.umd.min.js', array(), '2.5.1', true );
	wp_enqueue_script( 'sarp-qr', SARP_URL . 'assets/vendor/qrcode.min.js', array(), '2.0.4', true );
	wp_enqueue_script( 'sarp-certificado', SARP_URL . 'assets/certificado.js', array( 'sarp-jspdf', 'sarp-qr' ), SARP_VERSION, true );
	wp_localize_script( 'sarp-certificado', 'SARP_CERT', array(
		'fondo'     => SARP_URL . 'assets/fondo-certificado.jpg?v=' . SARP_VERSION,
		'verificar' => sarp_url_verificar(),
	) );
}

/* ---------- Código corto ---------- */
add_shortcode( 'sar_campus', 'sarp_campus' );
function sarp_campus() {
	// phpcs:disable WordPress.Security.NonceVerification -- solo lectura de parámetros de navegación
	$vista   = isset( $_GET['vista'] ) ? sanitize_key( $_GET['vista'] ) : '';
	$curso   = isset( $_GET['curso'] ) ? absint( $_GET['curso'] ) : 0;
	$leccion = isset( $_GET['leccion'] ) ? absint( $_GET['leccion'] ) : 0;
	// phpcs:enable
	ob_start();
	echo '<div class="sarc" data-sarc>';
	echo sarp_aviso_html(); // phpcs:ignore WordPress.Security.EscapeOutput
	if ( ! is_user_logged_in() ) {
		if ( 'catalogo' === $vista ) {
			sarp_v_catalogo();
		} elseif ( 'podcast' === $vista ) {
			sarp_v_podcast();
		} elseif ( 'registro' === $vista && sarp_ajustes()['registro_abierto'] ) {
			sarp_v_registro();
		} elseif ( 'enviado' === $vista ) {
			sarp_v_enviado();
		} else {
			sarp_v_ingreso();
		}
	} else {
		sarp_v_barra();
		if ( $leccion ) {
			sarp_v_leccion( $leccion );
		} elseif ( $curso ) {
			sarp_v_curso( $curso );
		} elseif ( 'perfil' === $vista ) {
			sarp_v_perfil();
		} elseif ( 'certificados' === $vista ) {
			sarp_v_certificados();
		} elseif ( 'catalogo' === $vista ) {
			sarp_v_catalogo();
		} elseif ( 'podcast' === $vista ) {
			sarp_v_podcast();
		} elseif ( 'app' === $vista && current_user_can( SARP_CAP_ADMIN ) ) {
			sarp_v_app();
		} else {
			sarp_v_inicio();
		}
		if ( $curso || $leccion ) {
			sarp_ia_montar( $curso, $leccion );
		}
	}
	echo '</div>';
	return ob_get_clean();
}

function sarp_icono( $n ) {
	$i = array(
		'lectura'    => '<path d="M4 5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2V5z"/><path d="M8 7h6M8 11h6"/>',
		'video'      => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10 9l5 3-5 3V9z"/>',
		'evaluacion' => '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/>',
		'taller'     => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4 2.6-2.6z"/>',
		'ok'         => '<path d="M20 6L9 17l-5-5"/>',
		'cert'       => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/>',
		'salir'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
		'flecha'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'reloj'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'candado'    => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		'play'       => '<path d="M7 4.5v15l13-7.5z" fill="currentColor" stroke="none"/>',
		'microfono'  => '<path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2M12 19v3"/>',
		'usuario'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
	);
	return '<svg class="sarc-i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $i[ $n ] ?? '' ) . '</svg>';
}

/* ---------- Catálogo público: todos los cursos por área ---------- */
function sarp_v_catalogo() {
	$areas = sarp_cursos_por_area();
	$uid   = get_current_user_id();
	$total = array_sum( array_map( 'count', $areas ) );
	?>
	<section class="sarc-catalogo">
		<div class="sarc-head sarc-anim">
			<h1>Cursos virtuales y diplomados</h1>
			<p><?php echo (int) $total; ?> cursos del Instituto SAR, organizados por área. Para estudiar, solicite acceso: el instituto aprueba su cuenta y lo matricula en el curso, de forma individual o por su empresa.</p>
			<nav class="sarc-areas" aria-label="Áreas">
				<?php foreach ( array_keys( $areas ) as $i => $a ) : ?><a href="#area-<?php echo (int) $i; ?>"><?php echo esc_html( $a ); ?> <small><?php echo (int) count( $areas[ $a ] ); ?></small></a><?php endforeach; ?>
			</nav>
		</div>
		<?php $k = 0; foreach ( $areas as $a => $lista ) : ?>
			<h2 class="sarc-h2" id="area-<?php echo (int) $k++; ?>"><?php echo esc_html( $a ); ?></h2>
			<ul class="sarc-cat">
				<?php foreach ( $lista as $c ) :
					$n    = count( sarp_lecciones( $c->ID ) );
					$m    = $uid ? sarp_matricula( $uid, $c->ID ) : null;
					$meta = sarp_curso_meta( $c->ID );
					?>
					<li class="sarc-cat__item sarc-anim">
						<span class="sarc-cat__img"><img src="<?php echo esc_url( $meta['portada'] ); ?>" alt="" loading="lazy" decoding="async"></span>
						<span class="sarc-cat__txt">
							<b><?php echo esc_html( $c->post_title ); ?></b>
							<small><?php echo $n ? esc_html( $n . ' lecciones' . ( $meta['horas'] ? ' · ' . $meta['horas'] . ' h' : '' ) ) : 'Contenido en preparación'; ?></small>
						</span>
						<?php if ( $m ) : ?>
							<a class="sarc-btn sarc-btn--primario sarc-btn--peq" href="<?php echo esc_url( sarp_url_campus( array( 'curso' => $c->ID ) ) ); ?>">Entrar</a>
						<?php elseif ( ! $uid && 'cerrada' !== $meta['inscripcion'] ) : ?>
							<a class="sarc-btn sarc-btn--suave sarc-btn--peq" href="<?php echo esc_url( sarp_url_campus( array( 'vista' => 'registro', 'curso' => $c->ID ) ) ); ?>">Inscribirme</a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endforeach; ?>
		<?php if ( ! $uid ) : ?>
			<p class="sarc-centro"><a class="sarc-btn sarc-btn--primario" href="<?php echo esc_url( sarp_url_campus() ); ?>">Ya tengo cuenta: ingresar</a></p>
		<?php endif; ?>
	</section>
	<?php
}

/** Podcast dentro del campus: con sesión se ven también los episodios que son solo para estudiantes. */
function sarp_v_podcast() {
	echo '<div class="sarc-head sarc-anim"><h1>Podcast SAR</h1><p>Conversaciones cortas sobre trabajo seguro, oficios y formación, para escuchar camino al turno.</p>';
	if ( current_user_can( 'edit_sar_cursos' ) ) {
		echo '<p><a class="sarc-btn sarc-btn--primario sarc-btn--peq" href="' . esc_url( admin_url( 'post-new.php?post_type=sar_podcast' ) ) . '">Nuevo episodio</a> <a class="sarc-btn sarc-btn--suave sarc-btn--peq" href="' . esc_url( admin_url( 'edit.php?post_type=sar_podcast' ) ) . '">Administrar episodios</a></p>';
	}
	echo '</div>' . sarp_podcast_vista( is_user_logged_in() ? 'campus' : 'web', sarp_url_campus( array( 'vista' => 'podcast' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
}

/* ---------- Vistas sin sesión ---------- */
function sarp_v_ingreso() {
	$reg = sarp_ajustes()['registro_abierto'];
	?>
	<?php $foto = is_file( SARP_DIR . 'assets/portadas/campus.webp' ) ? SARP_URL . 'assets/portadas/campus.webp' : ''; ?>
	<section class="sarc-acceso<?php echo $foto ? ' sarc-acceso--foto' : ''; ?>">
		<?php if ( $foto ) : ?><img class="sarc-acceso__foto" src="<?php echo esc_url( $foto ); ?>" alt="Estudiante con audífonos toma apuntes frente al computador" fetchpriority="high"><?php endif; ?>
		<div class="sarc-acceso__intro sarc-anim">
			<h1>Aprenda a trabajar seguro, a su ritmo</h1>
			<p>Ingrese con su número de documento y la contraseña aprobada por el Instituto SAR. Solo verá los cursos en los que está inscrito, de forma individual o por su empresa.</p>
			<ul class="sarc-checks">
				<li><?php echo sarp_icono( 'ok' ); // phpcs:ignore ?> Lecturas, videos, evaluaciones y talleres</li>
				<li><?php echo sarp_icono( 'ok' ); // phpcs:ignore ?> Avance guardado en su cuenta</li>
				<li><?php echo sarp_icono( 'ok' ); // phpcs:ignore ?> Certificado oficial con código QR de verificación</li>
			</ul>
		</div>
		<form class="sarc-card sarc-form sarc-anim" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<h2>Ingresar</h2>
			<input type="hidden" name="action" value="sarp_ingreso">
			<?php wp_nonce_field( 'sarp_ingreso', '_sarp' ); ?>
			<?php $ir = isset( $_GET['vista'] ) && 'app' === $_GET['vista'] ? 'app' : wp_unslash( $_GET['ir'] ?? '' ); // phpcs:ignore WordPress.Security -- se comprueba en sarp_panel_destino() ?>
			<?php if ( $ir && is_string( $ir ) ) : ?>
				<input type="hidden" name="ir" value="<?php echo esc_attr( $ir ); ?>">
			<?php endif; ?>
			<label for="sarc-u">Número de documento o correo</label>
			<input id="sarc-u" name="usuario" autocomplete="username" required maxlength="100">
			<label for="sarc-p">Contraseña</label>
			<div class="sarc-pass"><input id="sarc-p" type="password" name="clave" autocomplete="current-password" required maxlength="100"><button type="button" class="sarc-ver" aria-label="Mostrar contraseña">Ver</button></div>
			<label class="sarc-check"><input type="checkbox" name="recordar" value="1"> Mantener la sesión abierta</label>
			<button class="sarc-btn sarc-btn--primario sarc-btn--bloque" type="submit">Ingresar al campus</button>
			<p class="sarc-mini"><a href="<?php echo esc_url( wp_lostpassword_url( sarp_url_campus() ) ); ?>">¿Olvidó su contraseña?</a></p>
			<?php if ( $reg ) : ?>
				<hr><p class="sarc-mini">¿Aún no tiene cuenta? <a class="sarc-link-fuerte" href="<?php echo esc_url( sarp_url_campus( array( 'vista' => 'registro' ) ) ); ?>">Solicitar acceso</a></p>
			<?php endif; ?>
			<p class="sarc-mini"><a href="<?php echo esc_url( sarp_url_campus( array( 'vista' => 'catalogo' ) ) ); ?>">Ver todos los cursos (<?php echo (int) count( sarp_cursos() ); ?>)</a></p>
			<div class="sarc-admin-acceso">
				<?php echo sarp_icono( 'candado' ); // phpcs:ignore ?>
				<span><b>Administradores e instructores</b> Ingresan en este mismo formulario con su usuario de administrador para gestionar cursos, estudiantes y certificados.</span>
			</div>
		</form>
	</section>
	<?php
}

/** App del administrador: abrirla si está instalada o descargarla. En el computador muestra un QR para el celular. */
function sarp_v_app() {
	wp_enqueue_script( 'sarp-qr', SARP_URL . 'assets/vendor/qrcode.min.js', array(), '2.0.4', true );
	$url      = sarp_url_campus( array( 'vista' => 'app' ) );
	$descarga = sarp_url_campus( array( 'vista' => 'app', 'descargar' => 1 ) );
	?>
	<section class="sarc-app">
		<div class="sarc-head sarc-anim">
			<span class="sarc-eyebrow">Administradores</span>
			<h1>App SAR Administrador</h1>
			<p>Cree y apruebe certificados, cargue su archivo de Excel y administre estudiantes desde su celular Android. Todo queda guardado en esta misma plataforma.</p>
		</div>
		<?php if ( isset( $_GET['instalar'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="sarc-aviso sarc-aviso--info">La app no está instalada en este celular, o es una versión anterior. Descárguela aquí.</div>
		<?php endif; ?>
		<?php if ( ! sarp_archivo_apk() ) : ?>
			<div class="sarc-aviso sarc-aviso--error">Este paquete del plugin no trae el instalador de la app. Vuelva a subir el zip completo del plugin.</div>
		<?php endif; ?>
		<div class="sarc-app__grid">
			<div class="sarc-card sarc-anim">
				<p class="sarc-acciones"><a class="sarc-btn sarc-btn--primario" href="<?php echo esc_url( $url ); ?>" data-abrir-app hidden>Abrir la app</a> <a class="sarc-btn sarc-btn--suave" href="<?php echo esc_url( $descarga ); ?>">Descargar la app</a></p>
				<ol>
					<li>Si tiene una versión anterior, desinstálela primero.</li>
					<li>Pulse <b>Descargar la app</b> y abra el archivo <b>SAR-Administrador.apk</b>.</li>
					<li>Si Android lo pide, permita instalar aplicaciones de esta fuente y pulse <b>Instalar</b>.</li>
					<li>Ingrese con su usuario y contraseña de administrador.</li>
				</ol>
				<p class="sarc-mini">Es solo para administradores. Los estudiantes y los instructores ingresan al campus desde el navegador.</p>
			</div>
			<div class="sarc-card sarc-app__qr sarc-anim"><b>¿Está en un computador?</b><div data-qr="<?php echo esc_attr( $url ); ?>"></div><small>Escanee este código con la cámara del celular e ingrese con su usuario de administrador.</small></div>
		</div>
		<p><a href="<?php echo esc_url( sarp_url_campus() ); ?>">← Volver al campus</a></p>
	</section>
	<?php
}

function sarp_v_registro() {
	?>
	<section class="sarc-registro">
		<div class="sarc-head sarc-anim">
			<span class="sarc-eyebrow">Solicitud de acceso</span>
			<h1>Cree su cuenta del campus</h1>
			<p>El Instituto SAR revisa cada solicitud. Cuando el administrador la apruebe, podrá ingresar al curso en el que se inscribió (o al que le asigne su empresa).</p>
		</div>
		<form class="sarc-card sarc-form sarc-grid2 sarc-anim" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="sarp_registro">
			<input type="hidden" name="sarp_t" value="<?php echo esc_attr( time() ); ?>">
			<?php wp_nonce_field( 'sarp_registro', '_sarp' ); ?>
			<div class="sarc-hp" aria-hidden="true"><label>Sitio web <input name="sarp_web" tabindex="-1" autocomplete="off"></label></div>
			<div class="sarc-col2"><label for="r-n">Nombres y apellidos completos *</label><input id="r-n" name="nombre" required maxlength="150" autocomplete="name"></div>
			<div><label for="r-t">Tipo de documento *</label><select id="r-t" name="tipo_doc">
				<?php foreach ( sarp_tipos_documento() as $k => $v ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $k . ' · ' . ucfirst( $v ) ); ?></option>
				<?php endforeach; ?>
			</select></div>
			<div><label for="r-d">Número de documento *</label><input id="r-d" name="documento" required maxlength="20" inputmode="numeric" pattern="[A-Za-z0-9]{5,20}"><small>Será su usuario para ingresar.</small></div>
			<div><label for="r-c">Correo electrónico *</label><input id="r-c" type="email" name="correo" required maxlength="150" autocomplete="email"></div>
			<div><label for="r-tel">Celular</label><input id="r-tel" name="telefono" maxlength="20" inputmode="tel" autocomplete="tel"></div>
			<div class="sarc-col2 sarc-ubicacion"><label for="r-dep">Departamento y municipio donde trabaja *</label><?php echo sarp_html_ubicacion( 'departamento', 'municipio', '', '', true, 'id="r-dep"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<div><label for="r-e">Empresa (si viene por una empresa)</label><input id="r-e" name="empresa" maxlength="150" autocomplete="organization"></div>
			<div><label for="r-nit">NIT de la empresa</label><input id="r-nit" name="nit" maxlength="30"></div>
			<div class="sarc-col2"><label for="r-cu">Curso al que se inscribe</label><select id="r-cu" name="curso"><option value="0">— Lo asigna el Instituto o mi empresa —</option>
				<?php $pre = isset( $_GET['curso'] ) ? absint( $_GET['curso'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification ?>
				<?php foreach ( sarp_cursos_por_area( true ) as $area => $lista ) : ?>
					<optgroup label="<?php echo esc_attr( $area ); ?>">
					<?php foreach ( $lista as $c ) : ?>
						<option value="<?php echo (int) $c->ID; ?>" <?php selected( $pre, $c->ID ); ?>><?php echo esc_html( $c->post_title ); ?></option>
					<?php endforeach; ?>
					</optgroup>
				<?php endforeach; ?>
			</select><small><a href="<?php echo esc_url( sarp_url_campus( array( 'vista' => 'catalogo' ) ) ); ?>">Ver el catálogo completo de cursos</a></small></div>
			<div><label for="r-p1">Contraseña *</label><div class="sarc-pass"><input id="r-p1" type="password" name="clave" required minlength="8" maxlength="100" autocomplete="new-password"><button type="button" class="sarc-ver" aria-label="Mostrar contraseña">Ver</button></div><small>Mínimo 8 caracteres, con letras y números.</small></div>
			<div><label for="r-p2">Repita la contraseña *</label><input id="r-p2" type="password" name="clave2" required minlength="8" maxlength="100" autocomplete="new-password"></div>
			<label class="sarc-check sarc-col2"><input type="checkbox" name="acepto" value="1" required> Autorizo al Instituto SAR el tratamiento de mis datos personales para fines académicos y de certificación (Ley 1581 de 2012).</label>
			<div class="sarc-col2 sarc-acciones"><button class="sarc-btn sarc-btn--primario" type="submit">Enviar solicitud</button> <a class="sarc-btn sarc-btn--suave" href="<?php echo esc_url( sarp_url_campus() ); ?>">Ya tengo cuenta</a></div>
		</form>
	</section>
	<?php
}

function sarp_v_enviado() {
	echo '<section class="sarc-card sarc-centro sarc-anim"><div class="sarc-sello">' . sarp_icono( 'reloj' ) . '</div><h1>Solicitud recibida</h1><p>El administrador del campus revisará sus datos. Le avisaremos por correo cuando su cuenta esté aprobada y pueda ingresar a su curso.</p><p><a class="sarc-btn sarc-btn--suave" href="' . esc_url( sarp_url_campus() ) . '">Volver al ingreso</a></p></section>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/* ---------- Vistas con sesión ---------- */
function sarp_v_barra() {
	$u = wp_get_current_user();
	?>
	<nav class="sarc-barra" aria-label="Campus">
		<a class="sarc-barra__marca" href="<?php echo esc_url( sarp_url_campus() ); ?>"><span>Campus</span> SAR</a>
		<div class="sarc-barra__links">
			<a href="<?php echo esc_url( sarp_url_campus() ); ?>">Mis cursos</a>
			<a href="<?php echo esc_url( sarp_url_campus( array( 'vista' => 'certificados' ) ) ); ?>">Mis certificados</a>
			<a href="<?php echo esc_url( sarp_url_campus( array( 'vista' => 'catalogo' ) ) ); ?>">Catálogo</a>
			<a href="<?php echo esc_url( sarp_url_campus( array( 'vista' => 'podcast' ) ) ); ?>">Podcast</a>
			<a href="<?php echo esc_url( sarp_url_campus( array( 'vista' => 'perfil' ) ) ); ?>"><?php echo sarp_icono( 'usuario' ); // phpcs:ignore ?> <?php echo esc_html( $u->first_name ? $u->first_name : $u->display_name ); ?></a>
			<?php if ( current_user_can( SARP_CAP ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=sar-certificados' ) ); ?>">Administrar certificados</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=sar-campus' ) ); ?>">Panel del campus</a>
			<?php endif; ?>
			<?php if ( current_user_can( SARP_CAP_ADMIN ) ) : ?>
				<a href="<?php echo esc_url( sarp_url_campus( array( 'vista' => 'app' ) ) ); ?>">App para celular</a>
			<?php endif; ?>
			<a class="sarc-salir" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sarp_salir' ), 'sarp_salir' ) ); ?>"><?php echo sarp_icono( 'salir' ); // phpcs:ignore ?> Salir</a>
		</div>
	</nav>
	<?php
}

function sarp_tarjeta_curso( $c, $m = null ) {
	$meta = sarp_curso_meta( $c->ID );
	$pct  = $m ? (int) $m->progreso : 0;
	$url  = sarp_url_campus( array( 'curso' => $c->ID ) );
	$est  = $m && 'completada' === $m->estado ? '<span class="sarc-chip sarc-chip--ok">Completado</span>' : '';
	printf(
		'<article class="sarc-curso sarc-anim"><a href="%1$s" class="sarc-curso__img" tabindex="-1" aria-hidden="true"><img src="%2$s" alt="" loading="lazy"></a><div class="sarc-curso__cuerpo"><div class="sarc-curso__meta"><span>%3$s</span>%4$s%5$s</div><h3><a href="%1$s">%6$s</a></h3><p>%7$s</p>%8$s<a class="sarc-btn sarc-btn--primario sarc-btn--peq" href="%1$s">%9$s %10$s</a></div></article>',
		esc_url( $url ), esc_url( $meta['portada'] ), esc_html( $meta['nivel'] ), $meta['horas'] ? '<span>' . esc_html( $meta['horas'] ) . ' horas</span>' : '', $est, // phpcs:ignore
		esc_html( $c->post_title ), esc_html( wp_trim_words( $c->post_excerpt ? $c->post_excerpt : wp_strip_all_tags( $c->post_content ), 22 ) ),
		$m ? '<div class="sarc-progreso" role="progressbar" aria-valuenow="' . $pct . '" aria-valuemin="0" aria-valuemax="100" aria-label="Avance"><span style="--p:' . $pct . '%"></span></div><p class="sarc-mini">' . $pct . ' % completado</p>' : '', // phpcs:ignore
		$m && $pct ? 'Continuar' : 'Ver curso', sarp_icono( 'flecha' ) // phpcs:ignore
	);
}

function sarp_v_inicio() {
	$u     = wp_get_current_user();
	$mats  = sarp_matriculas_usuario( $u->ID );
	$admin = current_user_can( SARP_CAP );
	echo '<header class="sarc-head sarc-anim"><h1>Hola, ' . esc_html( $u->first_name ? $u->first_name : $u->display_name ) . '</h1>';
	if ( $mats ) {
		$hechos = count( array_filter( $mats, function ( $m ) {
			return 'completada' === $m->estado;
		} ) );
		echo '<div class="sarc-stats"><div><b data-contar="' . count( $mats ) . '">' . count( $mats ) . '</b><span>cursos inscritos</span></div><div><b data-contar="' . (int) $hechos . '">' . (int) $hechos . '</b><span>completados</span></div></div>';
	}
	echo '</header>';
	if ( $admin ) {
		echo '<div class="sarc-aviso sarc-aviso--info">Está viendo el campus como administrador: puede abrir cualquier curso para revisarlo. Las evaluaciones se califican pero no se guardan.</div>';
	}
	echo '<h2 class="sarc-h2">Mis cursos</h2><div class="sarc-cursos">';
	foreach ( $mats as $m ) {
		$c = get_post( $m->curso_id );
		if ( $c && 'publish' === $c->post_status ) {
			sarp_tarjeta_curso( $c, $m );
		}
	}
	echo '</div>';
	if ( ! $mats && ! $admin ) {
		echo '<div class="sarc-card sarc-centro"><h3>Aún no tiene cursos asignados</h3><p>El administrador del Instituto SAR le asignará el curso en el que se inscribió. Si cree que es un error, comuníquese con el Instituto.</p></div>';
	}
	if ( $admin ) {
		echo '<h2 class="sarc-h2">Todos los cursos (vista de administrador)</h2><div class="sarc-cursos">';
		foreach ( sarp_cursos() as $c ) {
			sarp_tarjeta_curso( $c );
		}
		echo '</div>';
	}
}

function sarp_v_curso( $curso_id ) {
	$c = get_post( $curso_id );
	if ( ! $c || 'sar_curso' !== $c->post_type || ( 'publish' !== $c->post_status && ! current_user_can( SARP_CAP ) ) || ! sarp_puede_ver( $curso_id ) ) {
		echo '<div class="sarc-card sarc-centro">' . sarp_icono( 'candado' ) . '<h2>No tiene acceso a este curso</h2><p>Solo puede ver los cursos en los que el administrador lo inscribió.</p><a class="sarc-btn sarc-btn--suave" href="' . esc_url( sarp_url_campus() ) . '">Volver a mis cursos</a></div>'; // phpcs:ignore
		return;
	}
	$uid  = get_current_user_id();
	$meta = sarp_curso_meta( $curso_id );
	$m    = sarp_matricula( $uid, $curso_id );
	$p    = sarp_progreso_curso( $uid, $curso_id );
	$mods = sarp_modulos( $curso_id );
	$sig  = null;
	foreach ( $mods as $mod ) {
		foreach ( $mod['lecciones'] as $l ) {
			if ( ! $sig && ! sarp_leccion_completa( $l->ID, $p[ $l->ID ] ?? null ) ) {
				$sig = $l;
			}
		}
	}
	$pct = $m ? (int) $m->progreso : 0;
	?>
	<section class="sarc-hero" style="--img:url('<?php echo esc_url( $meta['portada'] ); ?>')">
		<div class="sarc-hero__txt sarc-anim">
			<a class="sarc-volver" href="<?php echo esc_url( sarp_url_campus() ); ?>">← Mis cursos</a>
			<span class="sarc-eyebrow"><?php echo esc_html( $meta['nivel'] . ( $meta['horas'] ? ' · ' . $meta['horas'] . ' horas' : '' ) ); ?></span>
			<h1><?php echo esc_html( $c->post_title ); ?></h1>
			<?php if ( $c->post_excerpt ) : ?><p><?php echo esc_html( $c->post_excerpt ); ?></p><?php endif; ?>
			<?php if ( $m ) : ?>
				<div class="sarc-progreso sarc-progreso--grande" role="progressbar" aria-valuenow="<?php echo (int) $pct; ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Avance del curso"><span style="--p:<?php echo (int) $pct; ?>%"></span></div>
				<p class="sarc-mini"><?php echo (int) $pct; ?> % completado</p>
			<?php endif; ?>
			<?php if ( $sig ) : ?>
				<a class="sarc-btn sarc-btn--primario" href="<?php echo esc_url( sarp_url_campus( array( 'leccion' => $sig->ID ) ) ); ?>"><?php echo $pct ? 'Continuar: ' : 'Empezar: '; ?><?php echo esc_html( $sig->post_title ); ?></a>
			<?php elseif ( $m && 'completada' === $m->estado ) : ?>
				<a class="sarc-btn sarc-btn--primario" href="<?php echo esc_url( sarp_url_campus( array( 'vista' => 'certificados' ) ) ); ?>"><?php echo sarp_icono( 'cert' ); // phpcs:ignore ?> Ver mi certificado</a>
			<?php endif; ?>
		</div>
	</section>
	<div class="sarc-dos">
		<div>
			<?php if ( $meta['aprenderas'] ) : ?>
				<div class="sarc-card sarc-anim"><h2 class="sarc-h3">Lo que aprenderá</h2><ul class="sarc-checks sarc-checks--2"><?php foreach ( $meta['aprenderas'] as $a ) : ?><li><?php echo sarp_icono( 'ok' ); // phpcs:ignore ?> <?php echo esc_html( $a ); ?></li><?php endforeach; ?></ul></div>
			<?php endif; ?>
			<h2 class="sarc-h2">Contenido del curso</h2>
			<?php
			$n = 0;
			foreach ( $mods as $i => $mod ) :
				$tot = count( $mod['lecciones'] );
				$ok  = count( array_filter( $mod['lecciones'], function ( $l ) use ( $p ) {
					return sarp_leccion_completa( $l->ID, $p[ $l->ID ] ?? null );
				} ) );
				?>
				<details class="sarc-modulo sarc-anim" <?php echo ( $sig && in_array( $sig, $mod['lecciones'], true ) ) || ( ! $sig && 0 === $i ) ? 'open' : ''; ?>>
					<summary><span class="sarc-modulo__n"><?php echo (int) ( $i + 1 ); ?></span><span class="sarc-modulo__t"><?php echo esc_html( $mod['titulo'] ); ?><small><?php echo (int) $ok . ' de ' . (int) $tot; ?> completadas</small></span></summary>
					<ol class="sarc-lista">
						<?php foreach ( $mod['lecciones'] as $l ) : $n++; $t = sarp_tipo( $l->ID ); $hecha = sarp_leccion_completa( $l->ID, $p[ $l->ID ] ?? null ); ?>
							<li class="<?php echo $hecha ? 'is-hecha' : ''; ?>"><a href="<?php echo esc_url( sarp_url_campus( array( 'leccion' => $l->ID ) ) ); ?>"><span class="sarc-lista__i"><?php echo sarp_icono( $hecha ? 'ok' : $t ); // phpcs:ignore ?></span><span><?php echo esc_html( $l->post_title ); ?><small><?php echo esc_html( sarp_tipos_leccion()[ $t ] ); ?><?php echo get_post_meta( $l->ID, '_sar_minutos', true ) ? ' · ' . (int) get_post_meta( $l->ID, '_sar_minutos', true ) . ' min' : ''; ?></small></span></a></li>
						<?php endforeach; ?>
					</ol>
				</details>
			<?php endforeach; ?>
			<?php if ( ! $mods ) : ?><p>Este curso aún no tiene lecciones publicadas.</p><?php endif; ?>
		</div>
		<aside class="sarc-card sarc-lateral sarc-anim">
			<h2 class="sarc-h3">Acerca del curso</h2>
			<div class="sarc-contenido" lang="es"><?php echo wp_kses_post( wpautop( $c->post_content ) ); ?></div>
			<dl class="sarc-datos">
				<?php if ( $meta['horas'] ) : ?><dt>Intensidad</dt><dd><?php echo esc_html( $meta['horas'] ); ?> horas</dd><?php endif; ?>
				<dt>Lecciones</dt><dd><?php echo (int) $n; ?></dd>
				<dt>Certificado</dt><dd>Al completar el curso y ser aprobado por el Instituto SAR</dd>
			</dl>
		</aside>
	</div>
	<?php
}

/** Inserta el video de una lección (YouTube, Vimeo o archivo). */
function sarp_video_html( $url ) {
	if ( ! $url ) {
		return '';
	}
	if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
		$src = 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&modestbranding=1';
	} elseif ( preg_match( '~vimeo\.com/(?:video/)?(\d+)(?:/([a-z0-9]+))?~', $url, $m ) ) {
		$src = 'https://player.vimeo.com/video/' . $m[1] . ( ! empty( $m[2] ) ? '?h=' . $m[2] : '' );
	} elseif ( preg_match( '~\.(mp4|webm|ogv)(\?.*)?$~i', $url ) ) {
		return '<div class="sarc-video"><video controls preload="metadata" controlslist="nodownload" src="' . esc_url( $url ) . '"></video></div>';
	} else {
		$o = wp_oembed_get( $url );
		return $o ? '<div class="sarc-video">' . $o . '</div>' : '<p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">Abrir el video</a></p>';
	}
	return '<div class="sarc-video"><iframe src="' . esc_url( $src ) . '" title="Video de la lección" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>';
}

function sarp_v_leccion( $leccion_id ) {
	$l = get_post( $leccion_id );
	if ( ! $l || 'sar_leccion' !== $l->post_type ) {
		echo '<div class="sarc-card sarc-centro"><h2>Lección no encontrada</h2></div>';
		return;
	}
	$curso_id = (int) get_post_meta( $l->ID, '_sar_curso', true );
	if ( ( 'publish' !== $l->post_status && ! current_user_can( SARP_CAP ) ) || ! sarp_puede_ver( $curso_id ) ) {
		sarp_v_curso( $curso_id ); // muestra el mensaje de acceso
		return;
	}
	$uid   = get_current_user_id();
	$tipo  = sarp_tipo( $l->ID );
	$p     = sarp_progreso_curso( $uid, $curso_id );
	$pl    = $p[ $l->ID ] ?? null;
	$mods  = sarp_modulos( $curso_id );
	$todas = array();
	foreach ( $mods as $mod ) {
		foreach ( $mod['lecciones'] as $x ) {
			$todas[] = $x;
		}
	}
	$pos  = array_search( $l->ID, wp_list_pluck( $todas, 'ID' ), true );
	$prev = false !== $pos && $pos > 0 ? $todas[ $pos - 1 ] : null;
	$next = false !== $pos && $pos < count( $todas ) - 1 ? $todas[ $pos + 1 ] : null;
	$m    = sarp_matricula( $uid, $curso_id );

	// Abrir una lectura o un video la marca como vista.
	if ( $m && 'activa' === $m->estado && in_array( $tipo, array( 'lectura', 'video' ), true ) && ! $pl ) {
		sarp_guardar_progreso( $uid, $l->ID, array( 'estado' => 'visto' ) );
		$pl = (object) array( 'estado' => 'visto' );
	}
	?>
	<div class="sarc-reproductor">
		<aside class="sarc-temario" aria-label="Temario">
			<a class="sarc-volver" href="<?php echo esc_url( sarp_url_campus( array( 'curso' => $curso_id ) ) ); ?>">← <?php echo esc_html( get_the_title( $curso_id ) ); ?></a>
			<?php if ( $m ) : ?><div class="sarc-progreso" aria-hidden="true"><span style="--p:<?php echo (int) $m->progreso; ?>%"></span></div><?php endif; ?>
			<?php foreach ( $mods as $mod ) : ?>
				<p class="sarc-temario__mod"><?php echo esc_html( $mod['titulo'] ); ?></p>
				<ol>
					<?php foreach ( $mod['lecciones'] as $x ) : $h = sarp_leccion_completa( $x->ID, $p[ $x->ID ] ?? null ); ?>
						<li class="<?php echo $x->ID === $l->ID ? 'is-actual' : ''; ?> <?php echo $h ? 'is-hecha' : ''; ?>"><a href="<?php echo esc_url( sarp_url_campus( array( 'leccion' => $x->ID ) ) ); ?>" <?php echo $x->ID === $l->ID ? 'aria-current="page"' : ''; ?>><?php echo sarp_icono( $h ? 'ok' : sarp_tipo( $x->ID ) ); // phpcs:ignore ?> <?php echo esc_html( $x->post_title ); ?></a></li>
					<?php endforeach; ?>
				</ol>
			<?php endforeach; ?>
		</aside>
		<article class="sarc-leccion sarc-anim">
			<span class="sarc-eyebrow"><?php echo esc_html( sarp_tipos_leccion()[ $tipo ] . ' · ' . get_post_meta( $l->ID, '_sar_modulo', true ) ); ?></span>
			<h1><?php echo esc_html( $l->post_title ); ?></h1>
			<?php
			if ( 'video' === $tipo ) {
				echo sarp_video_html( get_post_meta( $l->ID, '_sar_video', true ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			$contenido = $l->post_content;
			if ( current_user_can( SARP_CAP ) ) {
				$rev = sarp_contar_revision( $contenido );
				if ( 'publish' !== $l->post_status || $rev ) {
					echo '<div class="sarc-aviso sarc-aviso--info">' . ( 'publish' !== $l->post_status ? 'Lección en borrador: los estudiantes no la ven. ' : '' ) . ( $rev ? 'Tiene ' . (int) $rev . ' textos por verificar (recuadros amarillos). El estudiante no los recibe.' : '' ) . '</div>';
				}
			} else {
				$contenido = sarp_ocultar_revision( $contenido );
			}
			$html = sarp_fotos_leccion( apply_filters( 'the_content', $contenido ) );
			// Los cursos cargados desde PowerPoint traen los renglones de la diapositiva como párrafos sueltos.
			if ( get_post_meta( $l->ID, '_sar_clave', true ) ) {
				$html = sarp_ordenar_texto( $html );
			}
			echo '<div class="sarc-contenido" lang="es">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( 'evaluacion' === $tipo ) {
				sarp_v_evaluacion( $l, $pl, $m );
			} elseif ( 'taller' === $tipo ) {
				sarp_v_taller( $l, $pl, $m );
			}
			?>
			<nav class="sarc-pasos">
				<?php if ( $prev ) : ?><a class="sarc-btn sarc-btn--suave" href="<?php echo esc_url( sarp_url_campus( array( 'leccion' => $prev->ID ) ) ); ?>">← Anterior</a><?php else : ?><span></span><?php endif; ?>
				<?php if ( $next ) : ?><a class="sarc-btn sarc-btn--primario" href="<?php echo esc_url( sarp_url_campus( array( 'leccion' => $next->ID ) ) ); ?>">Siguiente: <?php echo esc_html( $next->post_title ); ?> →</a>
				<?php else : ?><a class="sarc-btn sarc-btn--primario" href="<?php echo esc_url( sarp_url_campus( array( 'curso' => $curso_id ) ) ); ?>">Volver al curso</a><?php endif; ?>
			</nav>
		</article>
	</div>
	<?php
}

function sarp_v_evaluacion( $l, $pl, $m ) {
	$preg  = sarp_preguntas( $l->ID );
	$min   = (int) get_post_meta( $l->ID, '_sar_nota_minima', true );
	$min   = $min ? $min : (int) sarp_ajustes()['nota_minima'];
	$max   = (int) get_post_meta( $l->ID, '_sar_intentos', true );
	$usado = $pl ? (int) $pl->intentos : 0;
	// Resultado del último envío (de esta sesión o del progreso guardado).
	$res = get_transient( 'sarp_res_' . get_current_user_id() . '_' . $l->ID );
	if ( ! $res && $pl && $pl->respuesta ) {
		$res = json_decode( $pl->respuesta, true );
	}
	echo '<div class="sarc-eval">';
	echo '<div class="sarc-eval__info"><span>' . count( $preg ) . ' preguntas</span><span>Para aprobar: ' . (int) $min . ' %</span>' . ( $max ? '<span>Intentos: ' . (int) $usado . ' de ' . (int) $max . '</span>' : '' ) . ( get_post_meta( $l->ID, '_sar_final', true ) ? '<span class="sarc-chip">Evaluación final</span>' : '' ) . '</div>';
	if ( is_array( $res ) && isset( $res['nota'] ) ) {
		$ap = (int) $res['nota'] >= $min;
		echo '<div id="resultado" class="sarc-resultado ' . ( $ap ? 'is-ok' : 'is-mal' ) . '"><div class="sarc-anillo" style="--p:' . (int) $res['nota'] . '"><b>' . (int) $res['nota'] . '%</b></div><div><h3>' . ( $ap ? '¡Aprobado!' : 'Aún no aprueba' ) . '</h3><p>' . (int) ( $res['buenas'] ?? 0 ) . ' de ' . (int) ( $res['total'] ?? count( $preg ) ) . ' respuestas correctas.' . ( $ap ? '' : ' Repase el material y vuelva a intentarlo.' ) . '</p></div></div>';
		if ( ! empty( $res['repaso'] ) ) {
			echo '<div class="sarc-repaso"><h4>Para repasar</h4><ul>';
			foreach ( (array) $res['repaso'] as $r ) {
				echo '<li><b>' . esc_html( $r['p'] ?? '' ) . '</b>' . ( ! empty( $r['e'] ) ? '<br>' . esc_html( $r['e'] ) : '' ) . '</li>';
			}
			echo '</ul></div>';
		}
	}
	$aprobado = $pl && 'aprobado' === $pl->estado;
	$agotado  = $max && $usado >= $max && ! $aprobado;
	if ( ! $preg ) {
		echo '<p>Esta evaluación aún no tiene preguntas.</p></div>';
		return;
	}
	if ( $agotado ) {
		echo '<div class="sarc-aviso sarc-aviso--error">Usó todos los intentos permitidos. Comuníquese con su instructor para habilitar un nuevo intento.</div></div>';
		return;
	}
	if ( $m && 'completada' === $m->estado && $aprobado ) {
		echo '</div>';
		return;
	}
	?>
	<form class="sarc-form sarc-quiz" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="sarp_evaluar">
		<input type="hidden" name="leccion" value="<?php echo (int) $l->ID; ?>">
		<?php wp_nonce_field( 'sarp_evaluar_' . $l->ID, '_sarp' ); ?>
		<?php foreach ( $preg as $i => $q ) : ?>
			<fieldset class="sarc-pregunta">
				<legend><span><?php echo (int) ( $i + 1 ); ?></span> <?php echo esc_html( $q['pregunta'] ); ?></legend>
				<?php foreach ( $q['opciones'] as $j => $o ) : ?>
					<label class="sarc-opcion"><input type="radio" name="r[<?php echo (int) $i; ?>]" value="<?php echo (int) $j; ?>" required> <span><?php echo esc_html( $o ); ?></span></label>
				<?php endforeach; ?>
			</fieldset>
		<?php endforeach; ?>
		<button class="sarc-btn sarc-btn--primario" type="submit"><?php echo $res ? 'Enviar de nuevo' : 'Enviar respuestas'; ?></button>
	</form>
	</div>
	<?php
}

function sarp_v_taller( $l, $pl, $m ) {
	$estados = array(
		'enviado'   => array( 'Entregado · pendiente de revisión del instructor', 'info' ),
		'aprobado'  => array( 'Aprobado por el instructor', 'ok' ),
		'reprobado' => array( 'Devuelto para corregir', 'error' ),
	);
	echo '<div class="sarc-taller">';
	if ( $pl && isset( $estados[ $pl->estado ] ) ) {
		echo '<div class="sarc-aviso sarc-aviso--' . esc_attr( $estados[ $pl->estado ][1] ) . '"><b>' . esc_html( $estados[ $pl->estado ][0] ) . '</b>' . ( $pl->comentario ? '<br>Comentario: ' . esc_html( $pl->comentario ) : '' ) . '</div>';
	}
	if ( $pl && 'aprobado' === $pl->estado ) {
		echo '</div>';
		return;
	}
	$archivo = (int) get_post_meta( $l->ID, '_sar_archivo', true );
	$max     = (int) sarp_ajustes()['max_archivo_mb'];
	?>
	<form class="sarc-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="sarp_taller">
		<input type="hidden" name="leccion" value="<?php echo (int) $l->ID; ?>">
		<?php wp_nonce_field( 'sarp_taller_' . $l->ID, '_sarp' ); ?>
		<label for="sarc-resp">Su respuesta</label>
		<textarea id="sarc-resp" name="respuesta" rows="8" maxlength="20000"><?php echo $pl ? esc_textarea( (string) $pl->respuesta ) : ''; ?></textarea>
		<?php if ( $archivo ) : ?>
			<label for="sarc-arch">Adjuntar archivo (PDF, Word, Excel, JPG o PNG; máximo <?php echo (int) $max; ?> MB)</label>
			<input id="sarc-arch" type="file" name="archivo" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
			<?php if ( $pl && $pl->archivo ) : ?><p class="sarc-mini">Ya adjuntó un archivo. Si sube otro, reemplaza el anterior.</p><?php endif; ?>
		<?php endif; ?>
		<button class="sarc-btn sarc-btn--primario" type="submit"><?php echo $pl ? 'Enviar de nuevo' : 'Entregar taller'; ?></button>
	</form>
	</div>
	<?php
}

/* ---------- Acciones del estudiante ---------- */
function sarp_leccion_para_accion( $accion ) {
	if ( ! is_user_logged_in() ) {
		sarp_volver( sarp_url_campus() );
	}
	$lid = isset( $_POST['leccion'] ) ? absint( $_POST['leccion'] ) : 0;
	if ( ! $lid || ! isset( $_POST['_sarp'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_sarp'] ), $accion . '_' . $lid ) ) {
		sarp_aviso( 'La página expiró. Intente de nuevo.', 'error' );
		sarp_volver();
	}
	$l = get_post( $lid );
	$c = (int) get_post_meta( $lid, '_sar_curso', true );
	if ( ! $l || 'sar_leccion' !== $l->post_type || 'publish' !== $l->post_status || ! sarp_puede_ver( $c ) ) {
		wp_die( 'No autorizado.', 403 );
	}
	if ( ! sarp_limite( 'accion_' . get_current_user_id(), 60, 10 * MINUTE_IN_SECONDS ) ) {
		sarp_aviso( 'Demasiados envíos seguidos. Espere unos minutos.', 'error' );
		sarp_volver( sarp_url_campus( array( 'leccion' => $lid ) ) );
	}
	return $l;
}

add_action( 'admin_post_sarp_evaluar', function () {
	$l     = sarp_leccion_para_accion( 'sarp_evaluar' );
	$uid   = get_current_user_id();
	$preg  = sarp_preguntas( $l->ID );
	$r     = isset( $_POST['r'] ) && is_array( $_POST['r'] ) ? array_map( 'intval', wp_unslash( $_POST['r'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$m     = sarp_matricula( $uid, (int) get_post_meta( $l->ID, '_sar_curso', true ) );
	$pl    = sarp_progreso_curso( $uid, (int) get_post_meta( $l->ID, '_sar_curso', true ) )[ $l->ID ] ?? null;
	$max   = (int) get_post_meta( $l->ID, '_sar_intentos', true );
	$min   = (int) get_post_meta( $l->ID, '_sar_nota_minima', true );
	$min   = $min ? $min : (int) sarp_ajustes()['nota_minima'];
	$volver = sarp_url_campus( array( 'leccion' => $l->ID ) ) . '#resultado';
	if ( $pl && 'aprobado' === $pl->estado && $m && 'completada' === $m->estado ) {
		sarp_volver( $volver );
	}
	if ( $max && $pl && (int) $pl->intentos >= $max && 'aprobado' !== $pl->estado ) {
		sarp_volver( $volver );
	}
	$buenas = 0;
	$repaso = array();
	foreach ( $preg as $i => $q ) {
		if ( isset( $r[ $i ] ) && (int) $r[ $i ] === (int) $q['correcta'] ) {
			$buenas++;
		} else {
			$repaso[] = array( 'p' => $q['pregunta'], 'e' => $q['explicacion'] );
		}
	}
	$nota = $preg ? (int) round( 100 * $buenas / count( $preg ) ) : 0;
	$res  = array( 'nota' => $nota, 'buenas' => $buenas, 'total' => count( $preg ), 'repaso' => $repaso );
	set_transient( 'sarp_res_' . $uid . '_' . $l->ID, $res, 10 * MINUTE_IN_SECONDS );
	if ( $m && 'activa' === $m->estado ) {
		$mejor = $pl && null !== $pl->nota ? max( (int) $pl->nota, $nota ) : $nota;
		sarp_guardar_progreso( $uid, $l->ID, array(
			'estado'    => $mejor >= $min ? 'aprobado' : 'reprobado',
			'nota'      => $mejor,
			'intentos'  => ( $pl ? (int) $pl->intentos : 0 ) + 1,
			'respuesta' => wp_json_encode( $res, JSON_UNESCAPED_UNICODE ),
		) );
		$m2 = sarp_matricula( $uid, $m->curso_id );
		if ( $m2 && 'completada' === $m2->estado ) {
			sarp_aviso( '¡Felicitaciones! Completó el curso. Su certificado quedó en revisión: el Instituto SAR lo aprobará y podrá descargarlo en «Certificados».', 'ok' );
		}
	}
	sarp_volver( $volver );
} );

add_action( 'admin_post_sarp_taller', function () {
	$l    = sarp_leccion_para_accion( 'sarp_taller' );
	$uid  = get_current_user_id();
	$c    = (int) get_post_meta( $l->ID, '_sar_curso', true );
	$m    = sarp_matricula( $uid, $c );
	$pl   = sarp_progreso_curso( $uid, $c )[ $l->ID ] ?? null;
	$txt  = sanitize_textarea_field( wp_unslash( $_POST['respuesta'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$txt  = mb_substr( $txt, 0, 20000 );
	$volver = sarp_url_campus( array( 'leccion' => $l->ID ) );
	if ( ! $m || 'activa' !== $m->estado ) {
		sarp_aviso( 'Vista de administrador: los talleres no se guardan.', 'info' );
		sarp_volver( $volver );
	}
	if ( $pl && 'aprobado' === $pl->estado ) {
		sarp_volver( $volver );
	}
	$archivo = $pl ? $pl->archivo : '';
	if ( ! empty( $_FILES['archivo']['name'] ) && get_post_meta( $l->ID, '_sar_archivo', true ) ) {
		$nuevo = sarp_subir_archivo( $_FILES['archivo'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( is_wp_error( $nuevo ) ) {
			sarp_aviso( $nuevo->get_error_message(), 'error' );
			sarp_volver( $volver );
		}
		if ( $archivo ) {
			wp_delete_file( trailingslashit( sarp_carpeta_privada() ) . basename( $archivo ) );
		}
		$archivo = $nuevo;
	}
	if ( '' === trim( $txt ) && ! $archivo ) {
		sarp_aviso( 'Escriba su respuesta o adjunte un archivo.', 'error' );
		sarp_volver( $volver );
	}
	sarp_guardar_progreso( $uid, $l->ID, array( 'estado' => 'enviado', 'respuesta' => $txt, 'archivo' => $archivo, 'comentario' => '' ) );
	sarp_avisar_admin( 'Taller entregado para revisión', wp_get_current_user()->display_name . ' entregó «' . $l->post_title . "».\n\nRevisar: " . admin_url( 'admin.php?page=sar-talleres' ) );
	sarp_aviso( 'Taller entregado. El instructor lo revisará.', 'ok' );
	sarp_volver( $volver );
} );

/** Guarda un archivo de taller en la carpeta privada, con nombre aleatorio y tipo verificado. */
function sarp_subir_archivo( $f ) {
	if ( ! is_array( $f ) || ! empty( $f['error'] ) || empty( $f['tmp_name'] ) || ! is_uploaded_file( $f['tmp_name'] ) ) {
		return new WP_Error( 'up', 'No se pudo recibir el archivo.' );
	}
	$max = (int) sarp_ajustes()['max_archivo_mb'] * MB_IN_BYTES;
	if ( (int) $f['size'] > $max ) {
		return new WP_Error( 'up', 'El archivo supera el tamaño máximo permitido.' );
	}
	$permitidos = array(
		'pdf'  => 'application/pdf',
		'doc'  => 'application/msword',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'xls'  => 'application/vnd.ms-excel',
		'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		'jpg|jpeg' => 'image/jpeg',
		'png'  => 'image/png',
	);
	$chk = wp_check_filetype_and_ext( $f['tmp_name'], sanitize_file_name( $f['name'] ), $permitidos );
	if ( empty( $chk['ext'] ) || empty( $chk['type'] ) ) {
		return new WP_Error( 'up', 'Tipo de archivo no permitido. Use PDF, Word, Excel, JPG o PNG.' );
	}
	$nombre = get_current_user_id() . '-' . wp_generate_password( 24, false ) . '.' . $chk['ext'];
	$dest   = trailingslashit( sarp_carpeta_privada() ) . $nombre;
	if ( ! move_uploaded_file( $f['tmp_name'], $dest ) ) {
		return new WP_Error( 'up', 'No se pudo guardar el archivo.' );
	}
	chmod( $dest, 0640 ); // phpcs:ignore
	return $nombre;
}

/** Descarga de un archivo de taller: solo el dueño o el personal del campus. */
add_action( 'admin_post_sarp_archivo', function () {
	global $wpdb;
	$id = isset( $_GET['p'] ) ? absint( $_GET['p'] ) : 0;
	check_admin_referer( 'sarp_archivo_' . $id );
	$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'progreso' ) . ' WHERE id=%d', $id ) ); // phpcs:ignore
	if ( ! $r || ! $r->archivo || ( (int) $r->user_id !== get_current_user_id() && ! current_user_can( SARP_CAP ) ) ) {
		wp_die( 'No autorizado.', 403 );
	}
	$ruta = trailingslashit( sarp_carpeta_privada() ) . basename( $r->archivo );
	if ( ! is_file( $ruta ) ) {
		wp_die( 'El archivo ya no existe.', 404 );
	}
	$ext = strtolower( pathinfo( $ruta, PATHINFO_EXTENSION ) );
	nocache_headers();
	header( 'Content-Type: application/octet-stream' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Content-Disposition: attachment; filename="taller-' . (int) $r->user_id . '-' . (int) $r->leccion_id . '.' . $ext . '"' );
	header( 'Content-Length: ' . filesize( $ruta ) );
	readfile( $ruta ); // phpcs:ignore
	exit;
} );

/* ---------- Certificados y perfil del estudiante ---------- */
function sarp_v_certificados() {
	global $wpdb;
	$u   = wp_get_current_user();
	$doc = get_user_meta( $u->ID, 'sar_documento', true );
	$doc = $doc ? $doc : $u->user_login;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sarp_t( 'diplomas' ) . " WHERE user_id=%d OR (numero_documento=%s AND numero_documento<>'') ORDER BY fecha_expedicion DESC, id DESC", $u->ID, $doc ) ); // phpcs:ignore
	echo '<header class="sarc-head sarc-anim"><span class="sarc-eyebrow">Mis certificados</span><h1>Certificados</h1><p>El certificado se habilita para descarga cuando el Instituto SAR confirma sus datos. Cada certificado tiene un código QR que permite verificarlo en línea.</p></header>';
	if ( ! $rows ) {
		echo '<div class="sarc-card sarc-centro"><div class="sarc-sello">' . sarp_icono( 'cert' ) . '</div><h3>Aún no tiene certificados</h3><p>Complete su curso para solicitar el certificado.</p></div>'; // phpcs:ignore
		return;
	}
	sarp_cargar_generador_certificado();
	echo '<div class="sarc-certs">';
	$hoy = current_time( 'Y-m-d' );
	foreach ( $rows as $r ) {
		$ok = 'aprobado' === $r->estado;
		$vig = $r->fecha_vencimiento ? ( $r->fecha_vencimiento >= $hoy ? 'Vigente hasta ' . sarp_dmy( $r->fecha_vencimiento ) : 'Vencido el ' . sarp_dmy( $r->fecha_vencimiento ) ) : '';
		echo '<article class="sarc-cert sarc-anim"><div class="sarc-cert__sello">' . sarp_icono( 'cert' ) . '</div><div class="sarc-cert__txt">'; // phpcs:ignore
		echo '<h3>' . esc_html( trim( $r->curso . ' ' . $r->codigo_curso ) ) . '</h3>';
		echo '<p class="sarc-mini">' . ( $ok ? 'Código <b>' . esc_html( $r->codigo ) . '</b> · Activado ' . esc_html( sarp_dmy( $r->fecha_expedicion ) ) . ( $vig ? ' · ' . esc_html( $vig ) : '' ) : ( 'en_curso' === $r->estado ? 'Curso en progreso: sus datos ya quedaron registrados en el certificado' : 'En revisión por el Instituto SAR' ) ) . '</p></div>';
		if ( $ok ) {
			printf( '<button type="button" class="sarc-btn sarc-btn--primario sarc-btn--peq" data-sar-cert="%s">Descargar PDF</button>', esc_attr( wp_json_encode( sarp_cert_publico( $r ) ) ) );
		} elseif ( 'en_curso' === $r->estado ) {
			echo '<span class="sarc-chip">Se expide al terminar el curso</span>';
		} else {
			echo '<span class="sarc-chip">' . ( 'anulado' === $r->estado ? 'Anulado' : 'Pendiente de aprobación' ) . '</span>';
		}
		echo '</article>';
	}
	echo '</div>';
}

function sarp_v_perfil() {
	$u = wp_get_current_user();
	?>
	<header class="sarc-head sarc-anim"><span class="sarc-eyebrow">Mi cuenta</span><h1><?php echo esc_html( $u->display_name ); ?></h1></header>
	<div class="sarc-dos">
		<div class="sarc-card sarc-anim">
			<h2 class="sarc-h3">Mis datos</h2>
			<dl class="sarc-datos">
				<dt><?php echo current_user_can( SARP_CAP ) ? 'Usuario' : 'Documento'; ?></dt><dd><?php echo esc_html( trim( get_user_meta( $u->ID, 'sar_tipo_doc', true ) . ' ' . $u->user_login ) ); ?></dd>
				<dt>Correo</dt><dd><?php echo esc_html( $u->user_email ); ?></dd>
				<?php $e = sarp_empresa( (int) get_user_meta( $u->ID, 'sar_empresa_id', true ) ); ?>
				<?php if ( $e ) : ?><dt>Empresa</dt><dd><?php echo esc_html( $e->nombre ); ?></dd><?php endif; ?>
				<?php $lug = trim( sarp_municipio_nombre( get_user_meta( $u->ID, 'sar_municipio', true ) ) . ', ' . sarp_depto_nombre( get_user_meta( $u->ID, 'sar_departamento', true ) ), ', ' ); ?>
				<?php if ( $lug ) : ?><dt>Lugar</dt><dd><?php echo esc_html( $lug ); ?></dd><?php endif; ?>
			</dl>
			<p class="sarc-mini">Para corregir sus datos comuníquese con el Instituto SAR: así su certificado sale correcto.</p>
		</div>
		<form class="sarc-card sarc-form sarc-anim" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<h2 class="sarc-h3">Cambiar contraseña</h2>
			<input type="hidden" name="action" value="sarp_clave">
			<?php wp_nonce_field( 'sarp_clave' ); ?>
			<label for="pc-a">Contraseña actual</label><input id="pc-a" type="password" name="actual" required autocomplete="current-password">
			<label for="pc-n">Nueva contraseña</label><input id="pc-n" type="password" name="nueva" required minlength="8" autocomplete="new-password">
			<button class="sarc-btn sarc-btn--primario" type="submit">Guardar</button>
		</form>
	</div>
	<?php
}

/* ---------- Texto de las lecciones ---------- */
/**
 * Ordena, solo al mostrarlos, los párrafos sueltos que quedan al pasar una diapositiva a texto: une frases partidas,
 * convierte los renglones cortos seguidos en lista y los rótulos en subtítulo. No cambia palabras ni su orden, no
 * modifica la lección guardada y no toca lo que está dentro de recuadros, tablas o listas.
 */
function sarp_ordenar_texto( $html ) {
	$cajas  = 'div|blockquote|table|details|section|aside|figure|ul|ol';
	$partes = preg_split( '~(<p>[^<]*</p>|</?(?:' . $cajas . ')\b[^>]*>)~i', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! $partes ) {
		return $html;
	}
	$out   = '';
	$grupo = array();
	$nivel = 0;
	foreach ( $partes as $x ) {
		if ( 0 === $nivel && preg_match( '~^<p>([^<]*)</p>$~i', $x, $m ) ) {
			$t = trim( $m[1] );
			if ( '' !== $t ) {
				$grupo[] = $t;
			}
			continue;
		}
		if ( '' === trim( $x ) ) {
			$out .= $grupo ? '' : $x;
			continue;
		}
		$out  .= sarp_ordenar_grupo( $grupo ) . $x;
		$grupo = array();
		if ( preg_match( '~^<(/?)(?:' . $cajas . ')\b~i', $x, $m ) ) {
			$nivel = max( 0, $nivel + ( $m[1] ? -1 : 1 ) );
		}
	}
	return $out . sarp_ordenar_grupo( $grupo );
}

/** Párrafos seguidos (sin otras etiquetas dentro) => HTML ordenado. */
function sarp_ordenar_grupo( array $ps ) {
	$txt   = function ( $t ) {
		return html_entity_decode( $t, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	};
	$largo = function ( $t ) use ( $txt ) {
		return mb_strlen( $txt( $t ) );
	};
	$minus = function ( $t ) use ( $txt ) {
		return (bool) preg_match( '/^\p{Ll}/u', $txt( $t ) );
	};
	$cierra = function ( $t ) use ( $txt ) {
		return (bool) preg_match( '/[.:;?!…]["»”)]*$/u', $txt( $t ) );
	};
	$rotulo = function ( $t ) use ( $txt, $largo ) {
		return $largo( $t ) <= 80 && preg_match( '/\p{Lu}{4}/u', $txt( $t ) ) && ! preg_match( '/\p{Ll}/u', $txt( $t ) );
	};

	// 1. Frase partida: sigue en minúscula y la anterior no cerró (si hay varias seguidas en minúscula, es una lista).
	$j = array();
	foreach ( $ps as $i => $t ) {
		$n = count( $j ) - 1;
		if ( $n >= 0 && $minus( $t ) && ! $minus( $ps[ $i - 1 ] ) && ! ( isset( $ps[ $i + 1 ] ) && $minus( $ps[ $i + 1 ] ) ) && ! $cierra( $j[ $n ] ) && ! $rotulo( $j[ $n ] ) ) {
			$j[ $n ] .= ' ' . $t;
		} else {
			$j[] = $t;
		}
	}

	// 2. Renglones cortos seguidos => lista; rótulos => subtítulo.
	$todo_rotulos = count( $j ) > 1 && count( array_filter( $j, $rotulo ) ) === count( $j );
	$corto        = function ( $t ) use ( $largo, $rotulo, $txt, $todo_rotulos ) {
		return $largo( $t ) <= 110 && ( $todo_rotulos || ! $rotulo( $t ) ) && ! preg_match( '/[:?]$/u', $txt( $t ) );
	};
	$out = '';
	$n   = count( $j );
	for ( $i = 0; $i < $n; $i++ ) {
		$fin = $i;
		while ( $fin < $n && $corto( $j[ $fin ] ) ) {
			$fin++;
		}
		$tramo  = array_slice( $j, $i, $fin - $i );
		$sin    = count( array_filter( $tramo, function ( $t ) use ( $cierra ) {
			return ! $cierra( $t );
		} ) );
		if ( count( $tramo ) > 1 && ( $sin * 2 >= count( $tramo ) || ( count( $tramo ) > 2 && max( array_map( $largo, $tramo ) ) <= 90 ) ) ) {
			$out .= '<ul><li>' . implode( '</li><li>', $tramo ) . "</li></ul>\n";
			$i    = $fin - 1;
		} elseif ( $rotulo( $j[ $i ] ) || ( $i + 1 < $n && $largo( $j[ $i ] ) <= 60 && ( ! $cierra( $j[ $i ] ) || preg_match( '/\?$/', $j[ $i ] ) ) ) ) {
			$out .= '<h4>' . $j[ $i ] . "</h4>\n";
		} else {
			$out .= '<p>' . $j[ $i ] . "</p>\n";
		}
	}
	return $out;
}
