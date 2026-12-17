<?php
/**
 * Campus SAR › Resoluciones: el administrador crea, corrige, desactiva o borra los radicados MinTrabajo
 * y los asigna a cursos, a áreas completas o a un tipo de formación, con los departamentos donde aplican.
 */

defined( 'ABSPATH' ) || exit;

function sarp_p_resoluciones() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$lista  = sarp_resoluciones();
	$editar = isset( $_GET['editar'] ) ? sanitize_key( wp_unslash( $_GET['editar'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' !== $editar ) {
		$prev = get_transient( 'sarp_res_form_' . get_current_user_id() );
		delete_transient( 'sarp_res_form_' . get_current_user_id() );
		sarp_p_titulo( 'nueva' === $editar ? 'Nueva resolución' : 'Editar resolución', '<a class="page-title-action" href="' . esc_url( admin_url( 'admin.php?page=sar-resoluciones' ) ) . '">← Volver a la lista</a>' );
		sarp_form_resolucion( is_array( $prev ) ? $prev : ( 'nueva' === $editar ? array() : ( $lista[ $editar ] ?? array() ) ) );
		echo '</div>';
		return;
	}
	sarp_p_titulo( 'Resoluciones MinTrabajo', '<a class="page-title-action" href="' . esc_url( admin_url( 'admin.php?page=sar-resoluciones&editar=nueva' ) ) . '">+ Agregar resolución</a>' );
	echo '<div class="sarp-card"><p>Cada certificado toma solo su radicado en este orden: <b>1)</b> la resolución que el administrador elija a mano en el certificado, <b>2)</b> la asignada al <b>curso</b>, <b>3)</b> la asignada al <b>área</b> del curso, <b>4)</b> la del <b>tipo de formación</b> (alturas, minería…). Siempre se respeta el departamento donde aplica. Se imprime así: «08SE 2025 220000 0000 11365» → «-08SE20252200000000-11365».</p></div>';
	echo '<table class="widefat striped sarp-res"><thead><tr><th>Resolución</th><th>Radicado</th><th>Sede</th><th>Se aplica a</th><th>Departamentos</th><th>Estado</th><th></th></tr></thead><tbody>';
	if ( ! $lista ) {
		echo '<tr><td colspan="7">No hay resoluciones. Agregue la primera.</td></tr>';
	}
	foreach ( $lista as $k => $r ) {
		echo '<tr><td><b>' . esc_html( $r['nombre'] ) . '</b><br><small>Programa: ' . esc_html( $r['programa'] ? $r['programa'] : '—' ) . '</small></td>';
		echo '<td>' . esc_html( $r['radicado'] ) . '<br><small>Se imprime: <code>' . esc_html( $r['impreso'] ) . '</code></small></td>';
		echo '<td>' . esc_html( $r['sede'] ) . '</td><td>' . esc_html( sarp_resolucion_alcance( $r ) ) . '</td>';
		echo '<td>' . esc_html( $r['deptos'] ? implode( ', ', array_map( 'sarp_depto_nombre', $r['deptos'] ) ) : 'Todo el país' ) . '</td>';
		echo '<td>' . ( $r['activa'] ? '<span class="sarp-chip is-ok">Activa</span>' : '<span class="sarp-chip">Inactiva</span>' ) . '</td>';
		echo '<td><a class="button" href="' . esc_url( admin_url( 'admin.php?page=sar-resoluciones&editar=' . $k ) ) . '">Editar</a></td></tr>';
	}
	echo '</tbody></table></div>';
}

/** Texto corto: a qué cursos, áreas o tipo se aplica. */
function sarp_resolucion_alcance( $r ) {
	$p = array();
	if ( $r['cursos'] ) {
		$n = array();
		foreach ( $r['cursos'] as $id ) {
			$n[] = get_the_title( (int) $id );
		}
		$p[] = 'Cursos: ' . implode( ', ', array_filter( $n ) );
	}
	if ( $r['areas'] ) {
		$p[] = 'Áreas: ' . implode( ', ', $r['areas'] );
	}
	if ( $r['tipo'] ) {
		$p[] = 'Tipo: ' . sarp_tipos_formacion()[ $r['tipo'] ];
	}
	return $p ? implode( ' · ', $p ) : 'Solo cuando se elige a mano';
}

function sarp_form_resolucion( $r ) {
	$r = sarp_resolucion_normal( $r );
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="sarp-card sarp-res-form">';
	wp_nonce_field( 'sarp_resolucion' );
	echo '<input type="hidden" name="action" value="sarp_resolucion"><input type="hidden" name="id" value="' . esc_attr( $r['id'] ) . '">';
	echo '<table class="form-table" role="presentation">';
	printf( '<tr><th><label for="r-nombre">Nombre *</label></th><td><input class="regular-text" id="r-nombre" name="nombre" value="%s" maxlength="120" required><p class="description">Para reconocerla. Ejemplo: Espacios confinados · sede Yopal</p></td></tr>', esc_attr( $r['nombre'] ) );
	printf( '<tr><th><label for="r-radicado">Número del radicado *</label></th><td><input class="regular-text" id="r-radicado" name="radicado" value="%s" maxlength="60" required placeholder="08SE 2025 220000 0000 11365"><p class="description">Con espacios, como aparece en el oficio del Ministerio. Se imprime: <code id="r-impreso">%s</code></p></td></tr>', esc_attr( $r['radicado'] ), esc_html( $r['impreso'] ) );
	printf( '<tr><th><label for="r-sede">Sede que se imprime *</label></th><td><input id="r-sede" name="sede" value="%s" maxlength="80" required placeholder="Yopal Casanare"><p class="description">Va después de la fecha de vencimiento en el certificado.</p></td></tr>', esc_attr( $r['sede'] ) );
	printf( '<tr><th><label for="r-programa">Programa de formación</label></th><td><input class="regular-text" id="r-programa" name="programa" value="%s" maxlength="150" style="text-transform:uppercase"><p class="description">Opcional. Si se escribe, llena el campo «Programa» del certificado.</p></td></tr>', esc_attr( $r['programa'] ) );
	echo '<tr><th colspan="2"><h2>¿A qué se aplica?</h2><p class="description" style="font-weight:normal">Marque cursos, áreas completas o un tipo de formación (puede combinar). Si no marca nada, la resolución solo se usa cuando el administrador la elige a mano en un certificado.</p></th></tr>';
	echo '<tr><th>Cursos</th><td><input type="search" class="regular-text" placeholder="Buscar curso…" data-filtrar=".sarp-res-cursos label"><div class="sarp-res-cursos">';
	$por_area = array();
	foreach ( sarp_cursos_resoluciones() as $c ) {
		$por_area[ $c['area'] ][] = $c;
	}
	foreach ( $por_area as $area => $cs ) {
		echo '<fieldset><legend>' . esc_html( $area ) . '</legend>';
		foreach ( $cs as $c ) {
			printf( '<label><input type="checkbox" name="cursos[]" value="%s" %s> %s</label>', esc_attr( $c['id'] ), checked( in_array( $c['id'], $r['cursos'], true ), true, false ), esc_html( $c['titulo'] ) );
		}
		echo '</fieldset>';
	}
	echo '</div></td></tr>';
	echo '<tr><th>Áreas completas</th><td><div class="sarp-res-areas">';
	foreach ( array_unique( array_merge( sarp_areas_cursos(), $r['areas'] ) ) as $a ) {
		printf( '<label><input type="checkbox" name="areas[]" value="%s" %s> %s</label>', esc_attr( $a ), checked( in_array( $a, $r['areas'], true ), true, false ), esc_html( $a ) );
	}
	echo '</div><p class="description">Se aplica a todos los cursos de esa área, también a los que se creen después.</p></td></tr>';
	echo '<tr><th><label for="r-tipo">Tipo de formación</label></th><td><select id="r-tipo" name="tipo"><option value="">— Ninguno —</option>';
	foreach ( sarp_tipos_formacion() as $tk => $tv ) {
		if ( 'otro' !== $tk ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $tk ), selected( $r['tipo'], $tk, false ), esc_html( $tv ) );
		}
	}
	echo '</select></td></tr>';
	echo '<tr><th><label for="r-deptos">Departamentos donde aplica</label></th><td><select id="r-deptos" name="deptos[]" multiple size="8" style="min-width:280px">';
	foreach ( sarp_colombia() as $x ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $x['c'] ), in_array( $x['c'], $r['deptos'], true ) ? 'selected' : '', esc_html( $x['d'] ) );
	}
	echo '</select><p class="description">Sin ninguno marcado = <b>todo el país</b>. Para marcar varios use Ctrl (o Cmd en Mac). Si el estudiante está en otro departamento, el certificado no se aprueba y se avisa.</p></td></tr>';
	printf( '<tr><th>Estado</th><td><label><input type="checkbox" name="activa" value="1" %s> Activa (se aplica en certificados nuevos)</label></td></tr>', checked( $r['activa'] || ! $r['id'], true, false ) );
	echo '</table>';
	submit_button( $r['id'] ? 'Guardar cambios' : 'Crear resolución', 'primary', 'guardar', false );
	if ( $r['id'] ) {
		echo ' <button type="submit" name="borrar" value="1" class="button button-link-delete" onclick="return confirm(\'¿Borrar esta resolución? Los certificados ya emitidos no cambian.\')">Borrar resolución</button>';
	}
	echo '</form>';
}

add_action( 'admin_post_sarp_resolucion', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sin permiso.', 403 );
	}
	check_admin_referer( 'sarp_resolucion' );
	$in = wp_unslash( $_POST );
	$id = sanitize_key( $in['id'] ?? '' );
	if ( ! empty( $in['borrar'] ) && $id ) {
		$ok = sarp_resolucion_borrar( $id );
		sarp_admin_volver( 'sar-resoluciones', is_wp_error( $ok ) ? array( 'err' => $ok->get_error_message() ) : array( 'msg' => 'Resolución borrada.' ) );
	}
	$datos = array(
		'id'       => $id,
		'nombre'   => $in['nombre'] ?? '',
		'radicado' => $in['radicado'] ?? '',
		'sede'     => $in['sede'] ?? '',
		'programa' => $in['programa'] ?? '',
		'tipo'     => $in['tipo'] ?? '',
		'deptos'   => (array) ( $in['deptos'] ?? array() ),
		'cursos'   => (array) ( $in['cursos'] ?? array() ),
		'areas'    => (array) ( $in['areas'] ?? array() ),
		'activa'   => ! empty( $in['activa'] ),
	);
	$r = sarp_resolucion_guardar( $datos );
	if ( is_wp_error( $r ) ) {
		set_transient( 'sarp_res_form_' . get_current_user_id(), $datos, 120 ); // el formulario vuelve con lo escrito
		sarp_admin_volver( 'sar-resoluciones', array( 'editar' => $id ? $id : 'nueva', 'err' => $r->get_error_message() ) );
	}
	sarp_admin_volver( 'sar-resoluciones', array( 'msg' => 'Resolución guardada: ' . $r['nombre'] . '.' ) );
} );
