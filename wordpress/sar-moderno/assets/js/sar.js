/**
 * SAR Moderno: interacciones del tema (sin dependencias salvo GSAP y Lenis, incluidos en el tema).
 * Todo funciona sin JavaScript (se ven todos los programas y todas las secciones); esto solo lo mejora.
 */
(() => {
	"use strict";

	const reducir = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
	const $ = (sel, raiz = document) => raiz.querySelector(sel);
	const $$ = (sel, raiz = document) => [...raiz.querySelectorAll(sel)];
	const sinTildes = (s) => s.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();

	/* ---------- Desplazamiento suave (Lenis) ---------- */
	let lenis = null;
	if (!reducir && window.Lenis) {
		document.documentElement.style.scrollBehavior = "auto";
		lenis = new window.Lenis({ anchors: { offset: -72 }, lerp: 0.12 });
		const bucle = (t) => {
			lenis.raf(t);
			requestAnimationFrame(bucle);
		};
		requestAnimationFrame(bucle);
	}
	const irA = (el) => {
		if (!el) return;
		if (lenis) lenis.scrollTo(el, { offset: -72 });
		else el.scrollIntoView({ behavior: reducir ? "auto" : "smooth", block: "start" });
	};

	/* ---------- Menú móvil ---------- */
	const menu = $("#menu-movil");
	const abrir = $("[data-abrir-menu]");
	if (menu && abrir) {
		const cerrar = () => menu.close();
		abrir.addEventListener("click", () => {
			menu.showModal();
			abrir.setAttribute("aria-expanded", "true");
		});
		menu.addEventListener("close", () => abrir.setAttribute("aria-expanded", "false"));
		$("[data-cerrar-menu]", menu)?.addEventListener("click", cerrar);
		menu.addEventListener("click", (e) => {
			if (e.target === menu || e.target.closest("a")) cerrar(); // clic fuera del panel o en un enlace
		});
	}

	/* ---------- Portada: curvas que se dibujan y siguen el puntero ---------- */
	const portada = $("[data-portada]");
	if (portada) {
		if (!reducir && window.gsap) {
			const lineas = $$(".curva", portada);
			lineas.forEach((l) => {
				const largo = l.getTotalLength();
				l.style.strokeDasharray = largo;
				l.style.strokeDashoffset = largo;
			});
			window.gsap
				.timeline({ defaults: { ease: "power2.out" } })
				.to(lineas, { strokeDashoffset: 0, duration: 2.4, stagger: 0.05 })
				.from($$(".aparece", portada), { y: 24, opacity: 0, duration: 0.8, stagger: 0.1 }, 0.3);
		}

		const curvas = $("[data-capa-curvas]", portada);
		const foto = $("[data-capa-foto]", portada);
		if (!reducir && curvas) {
			let objetivo = { x: 0, y: 0 };
			let actual = { x: 0, y: 0 };
			let animando = false;
			const paso = () => {
				actual.x += (objetivo.x - actual.x) * 0.08;
				actual.y += (objetivo.y - actual.y) * 0.08;
				curvas.style.transform = `translate3d(${actual.x * 28}px, ${actual.y * 18}px, 0)`;
				if (foto) foto.style.transform = `translate3d(${actual.x * -12}px, ${actual.y * -8}px, 0)`;
				animando = Math.abs(objetivo.x - actual.x) + Math.abs(objetivo.y - actual.y) > 0.001;
				if (animando) requestAnimationFrame(paso);
			};
			portada.addEventListener("pointermove", (e) => {
				if (e.pointerType !== "mouse") return;
				const r = portada.getBoundingClientRect();
				objetivo = { x: (e.clientX - r.left) / r.width - 0.5, y: (e.clientY - r.top) / r.height - 0.5 };
				if (!animando) {
					animando = true;
					requestAnimationFrame(paso);
				}
			});
		}
	}

	/* ---------- Cabecera: sombra al desplazarse ---------- */
	const cabecera = $("[data-cabecera]");
	if (cabecera) {
		const marcar = () => cabecera.classList.toggle("is-scrolled", window.scrollY > 8);
		marcar();
		window.addEventListener("scroll", marcar, { passive: true });
	}

	/* ---------- Aparición al hacer scroll ---------- */
	const revelar = $$(".revelar");
	if (revelar.length && "IntersectionObserver" in window) {
		const observador = new IntersectionObserver(
			(entradas) =>
				entradas.forEach((e) => {
					if (e.isIntersecting) {
						e.target.classList.add("visible");
						observador.unobserve(e.target);
					}
				}),
			{ rootMargin: "0px 0px -60px 0px" },
		);
		revelar.forEach((el) => observador.observe(el));
	} else {
		revelar.forEach((el) => el.classList.add("visible"));
	}

	/* ---------- Catálogo filtrable ---------- */
	const catalogo = $("[data-catalogo]");
	if (catalogo) {
		const LIMITE = 9;
		const lista = $("[data-lista]", catalogo);
		const filas = $$("li", lista);
		const buscar = $("[data-buscar]", catalogo);
		const conteo = $("[data-conteo]", catalogo);
		const verTodos = $("[data-ver-todos]", catalogo);
		const vacio = $("[data-vacio]", catalogo);
		const botones = $$("[data-filtro]", catalogo);
		const whatsappBusqueda = $("[data-whatsapp-busqueda]", catalogo);
		const baseWhatsapp = whatsappBusqueda?.href ?? "";
		const plural = (n) => (n === 1 ? "1 programa" : `${n} programas`);

		const estado = { area: catalogo.dataset.areaInicial || "", texto: "", expandido: false };

		const pintar = (animar = true) => {
			const q = sinTildes(estado.texto.trim());
			const coinciden = filas.filter(
				(li) => (!estado.area || li.dataset.area === estado.area) && (!q || sinTildes(li.dataset.texto).includes(q)),
			);
			const recortar = !estado.area && !q && !estado.expandido;
			const visibles = new Set(recortar ? coinciden.slice(0, LIMITE) : coinciden);

			filas.forEach((li) => {
				const mostrar = visibles.has(li);
				const estaba = !li.hidden;
				li.hidden = !mostrar;
				if (mostrar && !estaba && animar && !reducir) {
					li.animate([{ opacity: 0, transform: "translateY(8px)" }, { opacity: 1, transform: "none" }], { duration: 260, easing: "ease-out" });
				}
			});

			lista.toggleAttribute("data-filtrado", !!estado.area);
			botones.forEach((b) => b.setAttribute("aria-pressed", String(b.dataset.filtro === estado.area)));
			conteo.textContent = plural(coinciden.length);

			verTodos.hidden = !recortar || coinciden.length <= LIMITE;
			verTodos.textContent = `Ver los ${coinciden.length} programas`;

			vacio.hidden = coinciden.length > 0;
			if (!coinciden.length) {
				$("[data-vacio-texto]", vacio).textContent = `No encontramos “${estado.texto}” en esta área.`;
				if (whatsappBusqueda) whatsappBusqueda.href = baseWhatsapp + encodeURIComponent(estado.texto + ".");
			}
		};

		botones.forEach((b) =>
			b.addEventListener("click", () => {
				estado.area = b.dataset.filtro;
				pintar();
			}),
		);
		buscar?.addEventListener("input", () => {
			estado.texto = buscar.value;
			pintar();
		});
		verTodos.addEventListener("click", () => {
			estado.expandido = true;
			pintar();
		});
		$("[data-limpiar]", catalogo)?.addEventListener("click", () => {
			estado.area = "";
			estado.texto = "";
			if (buscar) buscar.value = "";
			pintar();
		});

		// La galería de oficios y la columna de fotos de la portada filtran el catálogo sin cambiar de página.
		document.addEventListener("click", (e) => {
			const disparador = e.target.closest("[data-elegir-area]");
			if (!disparador) return;
			e.preventDefault();
			estado.area = disparador.dataset.elegirArea;
			estado.texto = "";
			if (buscar) buscar.value = "";
			pintar();
			irA(catalogo);
		});

		pintar(false);
	}

	/* ---------- Barra del podcast: la onda se mueve mientras suena ---------- */
	const barraPod = $(".n-barrapod");
	const audioPod = barraPod && $("audio", barraPod);
	if (audioPod) {
		["play", "pause", "ended", "error"].forEach((ev) => audioPod.addEventListener(ev, () => barraPod.classList.toggle("suena", ev === "play")));
	}

	/* ---------- Pestañas de minería ---------- */
	const mineria = $("[data-mineria]");
	if (mineria) {
		const pestanas = $$("[data-pestana]", mineria);
		const activar = (clave, enfocar = false) => {
			mineria.dataset.activa = clave;
			pestanas.forEach((p) => {
				const activa = p.dataset.pestana === clave;
				p.setAttribute("aria-selected", String(activa));
				p.tabIndex = activa ? 0 : -1;
				$("#" + p.getAttribute("aria-controls")).hidden = !activa;
				if (activa && enfocar) p.focus();
			});
		};
		pestanas.forEach((p, i) => {
			p.addEventListener("click", () => activar(p.dataset.pestana));
			p.addEventListener("keydown", (e) => {
				if (e.key !== "ArrowRight" && e.key !== "ArrowLeft") return;
				const siguiente = pestanas[(i + (e.key === "ArrowRight" ? 1 : pestanas.length - 1)) % pestanas.length];
				activar(siguiente.dataset.pestana, true);
			});
		});
		activar(mineria.dataset.activa);
	}
})();
