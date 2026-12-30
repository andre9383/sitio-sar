/* Panel › Imágenes: elegir una foto, encuadrarla en la medida del espacio y guardarla.
   La foto se recorta y se reduce en el navegador: sirve cualquier foto del celular, sin importar su tamaño o forma. */
( function () {
	'use strict';
	const $ = ( id ) => document.getElementById( id );
	const dlg = $( 'sarp-rec' );
	if ( ! dlg ) return;
	const img = $( 'sarp-rec-img' ), marco = $( 'sarp-rec-marco' ), zoom = $( 'sarp-rec-zoom' ), ok = $( 'sarp-rec-ok' ),
		archivo = $( 'sarp-rec-archivo' ), alt = $( 'sarp-rec-alt' ), msg = $( 'sarp-rec-msg' ), listo = $( 'sarp-img-listo' );
	// En el celular el menú se desliza: se deja a la vista la opción actual.
	const act = document.querySelector( '.sarp-lado a[aria-current]' );
	if ( act ) act.parentNode.scrollLeft = act.offsetLeft - act.parentNode.offsetLeft - 40;
	let d = null, tarjeta = null, foto = null, base = 1, x = 0, y = 0, blobUrl = '', bib = null, ocupado = false, tListo = 0;

	const decir = ( t, nota ) => { msg.textContent = t || ''; msg.classList.toggle( 'is-nota', !! nota ); };
	const aviso = ( t ) => { listo.textContent = t; clearTimeout( tListo ); tListo = setTimeout( () => { listo.textContent = ''; }, 6000 ); };
	const escala = () => base * parseFloat( zoom.value );
	const limitar = ( v, a, b ) => Math.min( Math.max( v, Math.min( a, b ) ), Math.max( a, b ) );

	function limpiar() {
		foto = null;
		if ( blobUrl ) URL.revokeObjectURL( blobUrl );
		blobUrl = '';
		img.removeAttribute( 'src' );
		archivo.value = '';
		alt.value = '';
		$( 'sarp-rec-editor' ).hidden = true;
		ok.hidden = true;
		decir( '' );
	}

	function abrir( art ) {
		tarjeta = art;
		d = JSON.parse( art.dataset.img );
		limpiar();
		$( 'sarp-rec-t' ).textContent = 'Cambiar foto: ' + d.nombre;
		$( 'sarp-rec-consejo' ).textContent = [ d.aviso, d.consejo ].filter( Boolean ).join( '\n' );
		dlg.showModal();
	}

	/* ---------- Encuadre ---------- */
	function pintar() {
		const s = escala(), W = marco.clientWidth, H = marco.clientHeight, w = foto.w * s, h = foto.h * s;
		x = limitar( x, 0, W - w );
		y = limitar( y, 0, H - h );
		img.style.transform = `translate(${ x }px,${ y }px) scale(${ s })`;
	}
	function acercar( z, cx, cy ) {
		const antes = escala();
		zoom.value = z;
		const r = escala() / antes;
		x = cx - ( cx - x ) * r;
		y = cy - ( cy - y ) * r;
		pintar();
	}
	function medir( conservar ) {
		if ( ! foto ) return;
		const [ rw, rh ] = d.h ? [ d.w, d.h ] : [ foto.w, foto.h ];
		const antes = conservar ? { cx: ( marco.clientWidth / 2 - x ) / escala(), cy: ( marco.clientHeight / 2 - y ) / escala() } : null;
		const disp = $( 'sarp-rec-editor' ).clientWidth, alto = window.innerHeight * 0.5;
		const W = Math.min( disp, alto * rw / rh );
		marco.style.width = W + 'px';
		marco.style.height = W * rh / rw + 'px';
		const fx = marco.clientWidth / foto.w, fy = marco.clientHeight / foto.h;
		base = d.modo === 'logo' ? Math.min( fx, fy ) : Math.max( fx, fy );
		const c = antes || { cx: foto.w / 2, cy: foto.h / 2 };
		x = marco.clientWidth / 2 - c.cx * escala();
		y = marco.clientHeight / 2 - c.cy * escala();
		pintar();
	}

	function cargar( src, texto ) {
		decir( 'Abriendo la foto…', true );
		const i = new Image();
		i.onload = () => {
			if ( ! i.naturalWidth || ! i.naturalHeight ) return i.onerror();
			foto = { el: i, w: i.naturalWidth, h: i.naturalHeight };
			img.src = src;
			img.style.width = foto.w + 'px';
			img.style.height = foto.h + 'px';
			zoom.value = 1;
			const libre = d.modo === 'libre';
			marco.classList.toggle( 'es-logo', d.modo === 'logo' );
			marco.classList.toggle( 'is-oscura', d.clave === 'web:logo_blanco' );
			marco.classList.toggle( 'es-libre', libre );
			$( 'sarp-rec-zoomp' ).style.display = $( 'sarp-rec-guia' ).style.display = libre ? 'none' : '';
			$( 'sarp-rec-editor' ).hidden = false;
			ok.hidden = false;
			if ( texto ) alt.value = texto;
			medir( false );
			const util = libre ? foto.w : Math.min( foto.w, foto.h * d.w / d.h );
			decir( d.modo !== 'logo' && util < Math.min( 900, d.w * 0.5 ) ? 'Esta foto es pequeña y puede verse borrosa. Si tiene una más grande, úsela.' : '', true );
			ok.scrollIntoView( { block: 'nearest' } );
		};
		i.onerror = () => { limpiar(); decir( 'El navegador no pudo abrir esta foto. Use una en formato JPG, PNG o WebP. Si es de un iPhone (HEIC), envíesela por WhatsApp y guárdela: queda en JPG.' ); };
		i.src = src;
	}

	archivo.addEventListener( 'change', () => {
		const f = archivo.files[ 0 ];
		if ( ! f ) return;
		if ( blobUrl ) URL.revokeObjectURL( blobUrl );
		blobUrl = URL.createObjectURL( f );
		cargar( blobUrl );
	} );
	$( 'sarp-rec-bib' ).addEventListener( 'click', () => {
		// La Biblioteca se abre aparte: un <dialog> modal la taparía.
		dlg.close();
		if ( ! bib ) {
			bib = wp.media( { title: 'Elegir una foto', library: { type: 'image' }, multiple: false, button: { text: 'Usar esta foto' } } );
			bib.on( 'select', () => {
				const a = bib.state().get( 'selection' ).first().toJSON();
				dlg.showModal();
				cargar( new URL( a.url, location.href ).pathname + new URL( a.url, location.href ).search, a.alt );
			} );
			bib.on( 'open', () => bib.content.mode( 'browse' ) );
			bib.on( 'escape', () => dlg.showModal() );
		}
		bib.open();
	} );

	/* ---------- Mover y acercar ---------- */
	const dedos = new Map();
	let sep = 0;
	const punto = ( e ) => { const r = marco.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; };
	marco.addEventListener( 'pointerdown', ( e ) => {
		if ( ! foto || d.modo === 'libre' ) return;
		marco.setPointerCapture( e.pointerId );
		dedos.set( e.pointerId, punto( e ) );
		sep = 0;
	} );
	marco.addEventListener( 'pointermove', ( e ) => {
		const a = dedos.get( e.pointerId );
		if ( ! a ) return;
		const b = punto( e );
		dedos.set( e.pointerId, b );
		if ( dedos.size === 1 ) {
			x += b.x - a.x;
			y += b.y - a.y;
			pintar();
		} else if ( dedos.size === 2 ) {
			const [ p, q ] = [ ...dedos.values() ], n = Math.hypot( p.x - q.x, p.y - q.y );
			if ( sep ) acercar( limitar( zoom.value * n / sep, 1, 4 ), ( p.x + q.x ) / 2, ( p.y + q.y ) / 2 );
			sep = n;
		}
	} );
	[ 'pointerup', 'pointercancel' ].forEach( ( t ) => marco.addEventListener( t, ( e ) => { dedos.delete( e.pointerId ); sep = 0; } ) );
	let previo = 1;
	zoom.addEventListener( 'pointerdown', () => { previo = parseFloat( zoom.value ); } );
	zoom.addEventListener( 'keydown', () => { previo = parseFloat( zoom.value ); } );
	zoom.addEventListener( 'input', () => {
		const z = parseFloat( zoom.value );
		zoom.value = previo;
		acercar( z, marco.clientWidth / 2, marco.clientHeight / 2 );
		previo = z;
	} );
	marco.addEventListener( 'keydown', ( e ) => {
		if ( ! foto || d.modo === 'libre' ) return;
		const m = { ArrowLeft: [ -12, 0 ], ArrowRight: [ 12, 0 ], ArrowUp: [ 0, -12 ], ArrowDown: [ 0, 12 ] }[ e.key ];
		if ( m ) { x += m[ 0 ]; y += m[ 1 ]; pintar(); } else if ( e.key === '+' || e.key === '-' ) { acercar( limitar( +zoom.value + ( e.key === '+' ? 0.1 : -0.1 ), 1, 4 ), marco.clientWidth / 2, marco.clientHeight / 2 ); } else return;
		e.preventDefault();
	} );
	window.addEventListener( 'resize', () => medir( true ) );

	/* ---------- Guardar ---------- */
	function recortar() {
		const s = escala(), logo = d.modo === 'logo';
		let W, H;
		if ( d.h ) {
			// Nunca menos de 1600 px en la portada: el tema solo muestra allí fotos de ese ancho.
			W = logo ? d.w : Math.round( Math.min( d.w, Math.max( marco.clientWidth / s, d.clave === 'web:portada' ? 1600 : 800 ) ) );
			H = Math.round( W * d.h / d.w );
		} else {
			const k = Math.min( 1, d.w / foto.w, 2400 / foto.h );
			W = Math.max( 1, Math.round( foto.w * k ) );
			H = Math.max( 1, Math.round( foto.h * k ) );
		}
		const c = document.createElement( 'canvas' );
		c.width = W;
		c.height = H;
		const g = c.getContext( '2d' ), k = W / marco.clientWidth;
		if ( ! logo ) { g.fillStyle = '#fff'; g.fillRect( 0, 0, W, H ); }
		g.imageSmoothingQuality = 'high';
		if ( d.h ) g.drawImage( foto.el, x * k, y * k, foto.w * s * k, foto.h * s * k );
		else g.drawImage( foto.el, 0, 0, W, H );
		return new Promise( ( si, no ) => c.toBlob( ( b ) => b ? si( b ) : no( new Error( 'canvas' ) ), logo ? 'image/png' : 'image/jpeg', 0.88 ) );
	}
	async function enviar( datos ) {
		const f = new FormData();
		f.append( 'action', 'sarp_imagen' );
		f.append( 'nonce', SARP_IMG.nonce );
		for ( const k in datos ) f.append( k, ...[].concat( datos[ k ] ) );
		let r, j;
		try { r = await fetch( SARP_IMG.ajax, { method: 'POST', body: f, credentials: 'same-origin' } ); } catch ( e ) { throw new Error( 'No hay conexión. Revise el internet e inténtelo de nuevo.' ); }
		try { j = await r.json(); } catch ( e ) { j = null; }
		if ( ! j || typeof j !== 'object' ) throw new Error( r.status === 413 ? 'El servidor no aceptó la foto por su tamaño.' : 'La sesión venció o el servidor no respondió. Actualice la página e inténtelo de nuevo.' );
		if ( ! j.success ) throw new Error( j.data || 'No se pudo guardar.' );
		return j.data;
	}
	function reemplazar( art, html, texto ) {
		const t = document.createElement( 'template' );
		t.innerHTML = html.trim();
		const n = t.content.firstElementChild, mas = art.querySelector( '.sarp-img__mas' );
		if ( mas ) n.querySelector( '.sarp-img__botones' ).append( mas );
		n.classList.add( 'is-nueva' );
		document.querySelectorAll( '.is-nueva' ).forEach( ( e ) => e.classList.remove( 'is-nueva' ) );
		art.replaceWith( n );
		n.querySelector( '[data-cambiar]' )?.focus( { preventScroll: true } );
		aviso( texto );
	}
	ok.addEventListener( 'click', async () => {
		if ( ocupado || ! foto ) return;
		ocupado = true;
		ok.disabled = true;
		ok.textContent = 'Guardando…';
		try {
			const art = tarjeta, logo = d.modo === 'logo', b = await recortar();
			const nombre = ( d.nombre.normalize( 'NFD' ).replace( /[^\w ]/g, '' ).trim().replace( /\s+/g, '-' ).toLowerCase().slice( 0, 50 ) || 'foto' ) + ( logo ? '.png' : '.jpg' );
			const r = await enviar( { clave: d.clave, alt: alt.value, archivo: [ b, nombre ] } );
			dlg.close();
			reemplazar( art, r.tarjeta, 'Listo: la foto ya cambió.' );
		} catch ( e ) {
			decir( e.message === 'canvas' ? 'No se pudo preparar la foto. Pruebe con otra.' : e.message );
		}
		ocupado = false;
		ok.disabled = false;
		ok.textContent = 'Guardar foto';
	} );
	dlg.addEventListener( 'cancel', ( e ) => { if ( ocupado ) e.preventDefault(); } );

	document.addEventListener( 'click', async ( e ) => {
		const art = e.target.closest( '.sarp-img' );
		if ( ! art ) return;
		if ( e.target.closest( '[data-cambiar]' ) ) abrir( art );
		const v = e.target.closest( '[data-original]' );
		if ( v && confirm( v.textContent === 'Quitar' ? '¿Quitar esta imagen?' : '¿Volver a la foto original? La suya no se borra: queda guardada en «Usar una que ya está en la página».' ) ) {
			v.disabled = true;
			try {
				const r = await enviar( { clave: JSON.parse( art.dataset.img ).clave, hacer: 'original' } );
				reemplazar( art, r.tarjeta, v.textContent === 'Quitar' ? 'Listo: se quitó la imagen.' : 'Listo: volvió la foto original.' );
			} catch ( x2 ) {
				v.disabled = false;
				aviso( x2.message );
			}
		}
	} );

	/* ---------- Buscar ---------- */
	const q = $( 'sarp-img-q' ), plano = ( t ) => t.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
	if ( q ) q.addEventListener( 'input', () => {
		const t = plano( q.value.trim() );
		let hay = false;
		document.querySelectorAll( '.sarp-img-grupo' ).forEach( ( g ) => {
			let n = 0;
			g.querySelectorAll( '.sarp-img' ).forEach( ( a ) => { a.hidden = ! plano( a.querySelector( 'h3' ).textContent ).includes( t ); n += a.hidden ? 0 : 1; } );
			g.hidden = ! n;
			hay = hay || n > 0;
		} );
		document.querySelector( '.sarp-img-nada' ).hidden = hay;
	} );
}() );
