/**
 * Cartera de Proyectos — JavaScript Frontend (ES6+ sin dependencias externas)
 * Filtros AJAX instantáneos, búsqueda con debounce, paginación y modal accesible.
 */
(function () {
	'use strict';

	if (typeof window.cdpFrontendConfig === 'undefined') {
		return;
	}

	const config = window.cdpFrontendConfig;
	const i18n = config.i18n || {};
	const cardBtnCfg = config.cardButton || {};
	const modalBtnCfg = config.modalButton || {};
	const lucideIcons = config.lucideIcons || {};
	const projectCache = new Map();
	let leafletLoadPromise = null;

	/**
	 * Devuelve el SVG open-source Lucide configurado para un botón.
	 *
	 * @param {string} iconName
	 * @returns {string}
	 */
	function getModalButtonIconSvg(iconName) {
		if (!iconName || iconName === 'none') {
			return '';
		}
		if (Object.prototype.hasOwnProperty.call(lucideIcons, iconName)) {
			return lucideIcons[iconName] || '';
		}
		return lucideIcons['external-link'] || '';
	}

	/**
	 * Carga Leaflet CSS y JS bajo demanda solo cuando el usuario abre la vista de mapa.
	 *
	 * @returns {Promise<any>}
	 */
	function ensureLeafletLoaded() {
		if (window.L) {
			return Promise.resolve(window.L);
		}
		if (leafletLoadPromise) {
			return leafletLoadPromise;
		}

		leafletLoadPromise = new Promise((resolve, reject) => {
			const leafletCfg = config.leaflet || {};
			const cssUrl = leafletCfg.cssUrl || 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
			const jsUrl = leafletCfg.jsUrl || 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';

			if (!document.querySelector('link[data-cdp-leaflet-css]')) {
				const link = document.createElement('link');
				link.rel = 'stylesheet';
				link.href = cssUrl;
				link.setAttribute('data-cdp-leaflet-css', '1');
				document.head.appendChild(link);
			}

			const script = document.createElement('script');
			script.src = jsUrl;
			script.async = true;
			script.onload = () => (window.L ? resolve(window.L) : reject(new Error('Leaflet failed')));
			script.onerror = () => reject(new Error('Leaflet network error'));
			document.head.appendChild(script);
		});

		return leafletLoadPromise;
	}

	/**
	 * Detecta imágenes verticales (incluidos SVGs) en tarjetas y activa el diseño horizontal.
	 *
	 * @param {HTMLElement} container
	 */
	function detectPortraitCards(container) {
		if (!container) {
			return;
		}
		container.querySelectorAll('.cdp-card').forEach((card) => {
			const img = card.querySelector('.cdp-card__img');
			if (!img) {
				return;
			}
			const checkOrientation = () => {
				if (img.naturalWidth > 0 && img.naturalHeight > img.naturalWidth) {
					card.classList.add('cdp-card--portrait');
				}
			};
			if (img.complete) {
				checkOrientation();
			} else {
				img.addEventListener('load', checkOrientation, { once: true });
			}
		});
	}

	/**
	 * Genera el HTML de una fila de logos institucionales (con enlace opcional por logo).
	 *
	 * @param {Array<{url: string, link?: string}|string>} logos
	 * @param {string} label
	 * @returns {string}
	 */
	function renderLogosHtml(logos, label) {
		if (!Array.isArray(logos) || logos.length === 0) {
			return '';
		}
		return (
			'<div class="cdp-modal__logos">' +
			logos
				.map((item) => {
					const url = typeof item === 'string' ? item : item && item.url ? item.url : '';
					const link = typeof item === 'object' && item && item.link ? item.link : '';
					if (!url) {
						return '';
					}
					const imgHtml =
						'<img src="' +
						escapeHtml(url) +
						'" alt="' +
						escapeHtml(label) +
						'" loading="lazy" />';
					if (link) {
						return (
							'<a href="' +
							escapeHtml(link) +
							'" target="_blank" rel="noopener noreferrer" class="cdp-modal__logo-frame cdp-modal__logo-frame--link">' +
							imgHtml +
							'</a>'
						);
					}
					return '<span class="cdp-modal__logo-frame">' + imgHtml + '</span>';
				})
				.join('') +
			'</div>'
		);
	}

	/**
	 * Escapa caracteres HTML para inserción segura de texto plano.
	 *
	 * @param {string} value
	 * @returns {string}
	 */
	function escapeHtml(value) {
		const str = String(value ?? '');
		return str
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	/**
	 * Inicializa cada instancia independiente del shortcode [cartera_proyectos].
	 *
	 * @param {HTMLElement} catalog
	 */
	function initCatalog(catalog) {
		const grid = catalog.querySelector('[data-cdp-grid]');
		const stage = catalog.querySelector('.cdp-grid-stage');
		const loader = catalog.querySelector('[data-cdp-loader]');
		const pagination = catalog.querySelector('[data-cdp-pagination]');
		const countEl = catalog.querySelector('[data-cdp-count]');
		const resetBtn = catalog.querySelector('[data-cdp-reset]');

		const pillButtons = catalog.querySelectorAll('[data-cdp-linea]');
		const viewButtons = catalog.querySelectorAll('[data-cdp-view]');
		const lugarSelect = catalog.querySelector('[data-cdp-lugar]');
		const estadoSelect = catalog.querySelector('[data-cdp-estado]');
		const searchInput = catalog.querySelector('[data-cdp-busqueda]');
		const mapStage = catalog.querySelector('[data-cdp-map-stage]');
		const mapCanvas = catalog.querySelector('[data-cdp-map-canvas]');
		const mapSidebar = catalog.querySelector('[data-cdp-map-sidebar]');

		const state = {
			linea: catalog.dataset.linea || '',
			lugar: catalog.dataset.lugar || '',
			estado: catalog.dataset.estado || '',
			busqueda: '',
			orden: catalog.dataset.orden || 'DESC',
			por_pagina: parseInt(catalog.dataset.porPagina || '12', 10),
			pagina: 1,
			view: 'cards',
		};

		let activeController = null;
		let debounceTimer = null;
		let mapInstance = null;
		let mapMarkersLayer = null;
		let currentLocations = [];

		function renderMapSidebar(locations, activeSlug) {
			if (!mapSidebar) {
				return;
			}
			if (!Array.isArray(locations) || locations.length === 0) {
				mapSidebar.innerHTML =
					'<h3 class="cdp-map-sidebar__heading">' +
					escapeHtml(i18n.mapPlacesTitle || 'Lugares de intervención en Perú') +
					'</h3><p class="cdp-map-sidebar__empty">' +
					escapeHtml(i18n.mapEmpty || 'No hay lugares geolocalizados para los filtros actuales.') +
					'</p>';
				return;
			}

			const selectedLoc =
				locations.find((loc) => loc.slug === activeSlug) || locations[0];

			const pillsHtml = locations
				.map(
					(loc) =>
						'<button type="button" class="cdp-map-loc-btn ' +
						(loc.slug === selectedLoc.slug ? 'is-active' : '') +
						'" data-cdp-map-loc="' +
						escapeHtml(loc.slug) +
						'"><span>' +
						escapeHtml(loc.nombre) +
						'</span><span class="cdp-map-loc-count">' +
						escapeHtml(loc.proyectos.length) +
						'</span></button>'
				)
				.join('');

			const btnLabel = cardBtnCfg.text || 'VISTA RÁPIDA';
			const projectsHtml = selectedLoc.proyectos
				.map((proj) => {
					const useExternal = proj.comportamiento_boton === 'url' && proj.url_externa;
					const actionHtml = useExternal
						? '<a href="' +
						  escapeHtml(proj.url_externa) +
						  '" target="_blank" rel="noopener noreferrer" class="cdp-map-project-btn">' +
						  escapeHtml(btnLabel) +
						  '</a>'
						: '<button type="button" class="cdp-map-project-btn" data-cdp-open-modal="' +
						  escapeHtml(proj.id) +
						  '">' +
						  escapeHtml(btnLabel) +
						  '</button>';

					return (
						'<div class="cdp-map-project-item">' +
						(proj.portada ? '<img src="' + escapeHtml(proj.portada) + '" alt="' + escapeHtml(proj.titulo) + '" loading="lazy" />' : '') +
						'<div class="cdp-map-project-info">' +
						'<h4>' +
						escapeHtml(proj.titulo) +
						'</h4>' +
						'<div class="cdp-map-project-meta">' +
						escapeHtml([proj.linea, proj.periodo, proj.estado_label, proj.nota].filter(Boolean).join(' · ')) +
						'</div>' +
						actionHtml +
						'</div>' +
						'</div>'
					);
				})
				.join('');

			mapSidebar.innerHTML =
				'<h3 class="cdp-map-sidebar__heading">' +
				escapeHtml(i18n.mapPlacesTitle || 'Lugares de intervención en Perú') +
				'</h3>' +
				'<div class="cdp-map-loc-pills">' +
				pillsHtml +
				'</div>' +
				'<div class="cdp-map-project-list">' +
				projectsHtml +
				'</div>';
		}

		async function fetchAndRenderMap() {
			if (!mapStage || !mapCanvas) {
				return;
			}
			if (mapSidebar) {
				mapSidebar.innerHTML =
					'<p class="cdp-map-sidebar__empty">' +
					escapeHtml(i18n.loadingMap || 'Cargando mapa del Perú...') +
					'</p>';
			}

			try {
				const L = await ensureLeafletLoaded();

				if (!mapInstance) {
					mapInstance = L.map(mapCanvas, {
						center: [-9.19, -75.0152],
						zoom: 5,
						scrollWheelZoom: true,
					});

					L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
						attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>',
						maxZoom: 19,
					}).addTo(mapInstance);

					mapMarkersLayer = L.layerGroup().addTo(mapInstance);
				}

				const formData = new FormData();
				formData.append('action', 'cdp_mapa_proyectos');
				formData.append('nonce', config.nonce);
				formData.append('linea', state.linea);
				formData.append('lugar', state.lugar);
				formData.append('estado', state.estado);
				formData.append('busqueda', state.busqueda);
				formData.append('orden', state.orden);

				const response = await fetch(config.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData,
				});

				const payload = await response.json();
				if (!payload || !payload.success || !payload.data) {
					throw new Error('Invalid map payload');
				}

				currentLocations = payload.data.locations || [];
				mapMarkersLayer.clearLayers();

				if (countEl) {
					const total = Number(payload.data.total || 0);
					countEl.textContent = total + ' ' + (total === 1 ? 'proyecto' : 'proyectos');
				}

				const bounds = [];
				currentLocations.forEach((loc) => {
					const icon = L.divIcon({
						className: 'cdp-leaflet-pin-wrap',
						html: '<div class="cdp-map-marker">' + escapeHtml(loc.proyectos.length) + '</div>',
						iconSize: [34, 34],
						iconAnchor: [17, 17],
					});

					const marker = L.marker([loc.lat, loc.lng], { icon: icon }).addTo(mapMarkersLayer);
					marker.bindTooltip(escapeHtml(loc.nombre) + ' (' + loc.proyectos.length + ')', {
						direction: 'top',
						offset: [0, -14],
					});
					marker.on('click', () => {
						renderMapSidebar(currentLocations, loc.slug);
					});
					bounds.push([loc.lat, loc.lng]);
				});

				renderMapSidebar(currentLocations, currentLocations[0] ? currentLocations[0].slug : '');

				window.setTimeout(() => {
					mapInstance.invalidateSize();
					if (bounds.length === 1) {
						mapInstance.setView(bounds[0], 11);
					} else if (bounds.length > 1) {
						mapInstance.fitBounds(bounds, { padding: [36, 36], maxZoom: 11 });
					} else {
						mapInstance.setView([-9.19, -75.0152], 5);
					}
				}, 80);
			} catch (error) {
				if (mapSidebar) {
					mapSidebar.innerHTML =
						'<p class="cdp-map-sidebar__empty">' +
						escapeHtml(i18n.errorGeneric || 'No se pudo cargar el mapa.') +
						'</p>';
				}
			}
		}

		if (mapSidebar) {
			mapSidebar.addEventListener('click', (event) => {
				const locBtn = event.target.closest('[data-cdp-map-loc]');
				if (!locBtn) {
					return;
				}
				const slug = locBtn.dataset.cdpMapLoc || '';
				const found = currentLocations.find((item) => item.slug === slug);
				if (found && mapInstance) {
					renderMapSidebar(currentLocations, slug);
					mapInstance.flyTo([found.lat, found.lng], 11, { duration: 0.65 });
				}
			});
		}

		function refreshCurrentView(scrollToTop) {
			updateResetVisibility();
			if (state.view === 'map') {
				fetchAndRenderMap();
			} else {
				fetchProjects(scrollToTop);
			}
		}

		viewButtons.forEach((btn) => {
			btn.addEventListener('click', () => {
				const targetView = btn.dataset.cdpView === 'map' ? 'map' : 'cards';
				if (targetView === state.view) {
					return;
				}
				state.view = targetView;

				viewButtons.forEach((item) => {
					const active = item === btn;
					item.classList.toggle('is-active', active);
					item.setAttribute('aria-pressed', active ? 'true' : 'false');
				});

				const isMap = targetView === 'map';
				if (stage) {
					stage.hidden = isMap;
				}
				if (pagination) {
					pagination.hidden = isMap;
				}
				if (mapStage) {
					mapStage.hidden = !isMap;
				}

				if (isMap) {
					fetchAndRenderMap();
				} else {
					fetchProjects(false);
				}
			});
		});

		function updateResetVisibility() {
			if (!resetBtn) {
				return;
			}
			const hasFilters = Boolean(state.linea || state.lugar || state.estado || state.busqueda);
			resetBtn.hidden = !hasFilters;
		}

		function setLoading(isLoading) {
			if (stage) {
				stage.classList.toggle('is-loading', isLoading);
			}
			if (loader) {
				loader.hidden = !isLoading;
				loader.setAttribute('aria-hidden', isLoading ? 'false' : 'true');
			}
		}

		async function fetchProjects(scrollToTop) {
			if (activeController) {
				activeController.abort();
			}
			activeController = new AbortController();

			setLoading(true);
			updateResetVisibility();

			const formData = new FormData();
			formData.append('action', 'cdp_filtrar');
			formData.append('nonce', config.nonce);
			formData.append('linea', state.linea);
			formData.append('lugar', state.lugar);
			formData.append('estado', state.estado);
			formData.append('busqueda', state.busqueda);
			formData.append('orden', state.orden);
			formData.append('pagina', String(state.pagina));
			formData.append('por_pagina', String(state.por_pagina));

			try {
				const response = await fetch(config.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData,
					signal: activeController.signal,
				});

				if (!response.ok) {
					throw new Error('HTTP ' + response.status);
				}

				const payload = await response.json();
				if (!payload || !payload.success || !payload.data) {
					throw new Error('Invalid response');
				}

				if (grid) {
					grid.innerHTML = payload.data.html || '';
					detectPortraitCards(grid);
				}
				if (pagination) {
					pagination.innerHTML = payload.data.pagination || '';
				}
				if (countEl) {
					const total = Number(payload.data.total || 0);
					countEl.textContent = total + ' ' + (total === 1 ? 'proyecto' : 'proyectos');
				}

				if (scrollToTop) {
					catalog.scrollIntoView({ behavior: 'smooth', block: 'start' });
				}
			} catch (error) {
				if (error && error.name === 'AbortError') {
					return;
				}
				if (grid) {
					grid.innerHTML =
						'<div class="cdp-empty-state"><h3>' +
						escapeHtml(i18n.emptyTitle || 'Error') +
						'</h3><p>' +
						escapeHtml(i18n.errorGeneric || 'No se pudo cargar la información.') +
						'</p></div>';
				}
			} finally {
				setLoading(false);
			}
		}

		// Filtro por Línea de Acción (píldoras)
		pillButtons.forEach((btn) => {
			btn.addEventListener('click', () => {
				pillButtons.forEach((item) => {
					item.classList.remove('is-active');
					item.setAttribute('aria-pressed', 'false');
				});
				btn.classList.add('is-active');
				btn.setAttribute('aria-pressed', 'true');

				state.linea = btn.dataset.cdpLinea || '';
				state.pagina = 1;
				refreshCurrentView(false);
			});
		});

		// Filtro por Lugar
		if (lugarSelect) {
			lugarSelect.addEventListener('change', () => {
				state.lugar = lugarSelect.value || '';
				state.pagina = 1;
				refreshCurrentView(false);
			});
		}

		// Filtro por Estado
		if (estadoSelect) {
			estadoSelect.addEventListener('change', () => {
				state.estado = estadoSelect.value || '';
				state.pagina = 1;
				refreshCurrentView(false);
			});
		}

		// Búsqueda en vivo con debounce
		if (searchInput) {
			searchInput.addEventListener('input', () => {
				window.clearTimeout(debounceTimer);
				debounceTimer = window.setTimeout(() => {
					state.busqueda = searchInput.value.trim();
					state.pagina = 1;
					refreshCurrentView(false);
				}, 320);
			});
		}

		// Botón limpiar filtros
		if (resetBtn) {
			resetBtn.addEventListener('click', () => {
				state.linea = '';
				state.lugar = '';
				state.estado = '';
				state.busqueda = '';
				state.pagina = 1;

				pillButtons.forEach((item) => {
					const isAll = (item.dataset.cdpLinea || '') === '';
					item.classList.toggle('is-active', isAll);
					item.setAttribute('aria-pressed', isAll ? 'true' : 'false');
				});
				if (lugarSelect) {
					lugarSelect.value = '';
				}
				if (estadoSelect) {
					estadoSelect.value = '';
				}
				if (searchInput) {
					searchInput.value = '';
				}

				refreshCurrentView(false);
			});
		}

		// Paginación AJAX delegada
		if (pagination) {
			pagination.addEventListener('click', (event) => {
				const btn = event.target.closest('[data-cdp-page]');
				if (!btn) {
					return;
				}
				const targetPage = parseInt(btn.dataset.cdpPage || '1', 10);
				if (Number.isNaN(targetPage) || targetPage < 1 || targetPage === state.pagina) {
					return;
				}
				state.pagina = targetPage;
				fetchProjects(true);
			});
		}

		updateResetVisibility();
		detectPortraitCards(grid);
	}

	/**
	 * Controlador del Modal accesible de ficha técnica.
	 */
	function initModal() {
		const modal = document.getElementById('cdp-project-modal');
		if (!modal) {
			return;
		}

		const modalDialog = modal.querySelector('.cdp-modal__dialog');
		const modalBody = modal.querySelector('[data-cdp-modal-body]');
		const closeTriggers = modal.querySelectorAll('[data-cdp-close-modal]');
		let lastFocusedEl = null;

		function closeModal() {
			modal.hidden = true;
			document.body.classList.remove('cdp-modal-open');
			if (modalDialog) {
				modalDialog.classList.remove('cdp-modal__dialog--portrait');
			}
			if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
				lastFocusedEl.focus();
			}
		}

		function renderModalData(data) {
			const isFinalizado = data.estado === 'finalizado';
			const statusClass = isFinalizado ? 'cdp-modal__status--finalizado' : 'cdp-modal__status--activo';

			let heroHtml = '';
			if (data.portada) {
				heroHtml =
					'<div class="cdp-modal__hero">' +
					'<img src="' + escapeHtml(data.portada) + '" alt="' + escapeHtml(data.titulo) + '" />' +
					'</div>';
			}

			let tagsHtml = '<span class="cdp-modal__status ' + statusClass + '">' + escapeHtml(data.estado_label) + '</span>';
			if (Array.isArray(data.lineas)) {
				data.lineas.forEach((linea) => {
					tagsHtml += '<span class="cdp-modal__tag">' + escapeHtml(linea) + '</span>';
				});
			}
			if (Array.isArray(data.lugares)) {
				data.lugares.forEach((lugar) => {
					tagsHtml += '<span class="cdp-modal__tag">&#128205; ' + escapeHtml(lugar) + '</span>';
				});
			}

			const metaBoxes = [];
			if (data.periodo) {
				metaBoxes.push(
					'<div class="cdp-modal__meta-box"><span class="cdp-modal__meta-label">' +
						escapeHtml(i18n.periodo || 'Periodo') +
						'</span><span class="cdp-modal__meta-value">' +
						escapeHtml(data.periodo) +
						'</span></div>'
				);
			}
			if (data.ejecutor || (Array.isArray(data.ejecutor_logos) && data.ejecutor_logos.length > 0)) {
				const ejecutorLabel = i18n.ejecutor || 'Ejecutor';
				metaBoxes.push(
					'<div class="cdp-modal__meta-box ' +
						(Array.isArray(data.ejecutor_logos) && data.ejecutor_logos.length > 0 ? 'cdp-modal__meta-box--full' : '') +
						'"><span class="cdp-modal__meta-label">' +
						escapeHtml(ejecutorLabel) +
						'</span>' +
						(data.ejecutor ? '<span class="cdp-modal__meta-value">' + escapeHtml(data.ejecutor) + '</span>' : '') +
						renderLogosHtml(data.ejecutor_logos, ejecutorLabel) +
						'</div>'
				);
			}
			if (data.co_ejecutor) {
				metaBoxes.push(
					'<div class="cdp-modal__meta-box"><span class="cdp-modal__meta-label">' +
						escapeHtml(i18n.coEjecutor || 'Co-ejecutor') +
						'</span><span class="cdp-modal__meta-value">' +
						escapeHtml(data.co_ejecutor) +
						'</span></div>'
				);
			}
			if (data.apoyo || (Array.isArray(data.apoyo_logos) && data.apoyo_logos.length > 0)) {
				const apoyoLabel = i18n.apoyo || 'Con el apoyo de';
				metaBoxes.push(
					'<div class="cdp-modal__meta-box cdp-modal__meta-box--full"><span class="cdp-modal__meta-label">' +
						escapeHtml(apoyoLabel) +
						'</span>' +
						(data.apoyo ? '<span class="cdp-modal__meta-value">' + escapeHtml(data.apoyo) + '</span>' : '') +
						renderLogosHtml(data.apoyo_logos, apoyoLabel) +
						'</div>'
				);
			}
			if (data.auspicio || (Array.isArray(data.auspicio_logos) && data.auspicio_logos.length > 0)) {
				const auspicioLabel = i18n.auspicio || 'Con el auspicio de';
				metaBoxes.push(
					'<div class="cdp-modal__meta-box cdp-modal__meta-box--full"><span class="cdp-modal__meta-label">' +
						escapeHtml(auspicioLabel) +
						'</span>' +
						(data.auspicio ? '<span class="cdp-modal__meta-value">' + escapeHtml(data.auspicio) + '</span>' : '') +
						renderLogosHtml(data.auspicio_logos, auspicioLabel) +
						'</div>'
				);
			}

			const metaGridHtml = metaBoxes.length > 0 ? '<div class="cdp-modal__meta-grid">' + metaBoxes.join('') + '</div>' : '';

			let odsHtml = '';
			if (Array.isArray(data.ods) && data.ods.length > 0) {
				odsHtml += '<h4 class="cdp-modal__section-title">' + escapeHtml(i18n.odsTitle || 'ODS Vinculadas') + '</h4>';
				odsHtml += '<div class="cdp-modal__ods-list">';
				data.ods.forEach((ods) => {
					const tip = 'ODS ' + ods.numero + ': ' + ods.nombre;
					if (ods.icon) {
						odsHtml +=
							'<span class="cdp-modal__ods-icon" title="' +
							escapeHtml(tip) +
							'"><img src="' +
							escapeHtml(ods.icon) +
							'" alt="' +
							escapeHtml(tip) +
							'" loading="lazy" /></span>';
					} else {
						odsHtml +=
							'<span class="cdp-modal__ods-icon cdp-modal__ods-icon--fallback" style="background-color:' +
							escapeHtml(ods.color) +
							';" title="' +
							escapeHtml(tip) +
							'" aria-label="' +
							escapeHtml(tip) +
							'">' +
							escapeHtml(ods.numero) +
							'</span>';
					}
				});
				odsHtml += '</div>';
			}

			let ctaHtml = '';
			if (data.url_externa) {
				const btnSize = ['sm', 'md', 'lg'].includes(modalBtnCfg.size) ? modalBtnCfg.size : 'md';
				const btnText = modalBtnCfg.text || i18n.visitExternal || 'Ir al sitio del proyecto';
				const iconSvg = getModalButtonIconSvg(modalBtnCfg.icon || 'external');
				ctaHtml =
					'<div class="cdp-modal__actions">' +
					'<a href="' +
					escapeHtml(data.url_externa) +
					'" target="_blank" rel="noopener noreferrer" class="cdp-modal__cta cdp-modal__cta--' +
					escapeHtml(btnSize) +
					'">' +
					'<span>' +
					escapeHtml(btnText) +
					'</span>' +
					(iconSvg ? '<span class="cdp-modal__cta-icon">' + iconSvg + '</span>' : '') +
					'</a>' +
					'</div>';
			}

			const isPortrait = Boolean(data.is_portrait && data.portada);
			if (modalDialog) {
				modalDialog.classList.toggle('cdp-modal__dialog--portrait', isPortrait);
			}

			modalBody.innerHTML =
				'<div class="cdp-modal__layout ' +
				(isPortrait ? 'cdp-modal__layout--portrait' : '') +
				'" data-cdp-modal-layout>' +
				heroHtml +
				'<div class="cdp-modal__body">' +
				'<div class="cdp-modal__tags">' +
				tagsHtml +
				'</div>' +
				'<h2 id="cdp-modal-title" class="cdp-modal__title">' +
				escapeHtml(data.titulo) +
				'</h2>' +
				(data.contenido ? '<div class="cdp-modal__description">' + data.contenido + '</div>' : '') +
				metaGridHtml +
				odsHtml +
				ctaHtml +
				'</div>' +
				'</div>';

			// Detección dinámica para SVGs o imágenes verticales al cargar en el popup.
			const heroImg = modalBody.querySelector('.cdp-modal__hero img');
			const layoutEl = modalBody.querySelector('[data-cdp-modal-layout]');
			if (heroImg && layoutEl) {
				const syncPortraitModal = () => {
					if (heroImg.naturalWidth > 0 && heroImg.naturalHeight > heroImg.naturalWidth) {
						layoutEl.classList.add('cdp-modal__layout--portrait');
						if (modalDialog) {
							modalDialog.classList.add('cdp-modal__dialog--portrait');
						}
					}
				};
				if (heroImg.complete) {
					syncPortraitModal();
				} else {
					heroImg.addEventListener('load', syncPortraitModal, { once: true });
				}
			}
		}

		async function openProjectModal(projectId, triggerEl) {
			lastFocusedEl = triggerEl || document.activeElement;
			modal.hidden = false;
			document.body.classList.add('cdp-modal-open');

			const closeBtn = modal.querySelector('.cdp-modal__close');
			if (closeBtn) {
				closeBtn.focus();
			}

			if (projectCache.has(projectId)) {
				renderModalData(projectCache.get(projectId));
				return;
			}

			modalBody.innerHTML =
				'<div class="cdp-modal__loading"><span class="cdp-spinner"></span><span>' +
				escapeHtml(i18n.loadingDetail || 'Cargando ficha técnica...') +
				'</span></div>';

			const formData = new FormData();
			formData.append('action', 'cdp_obtener_proyecto');
			formData.append('nonce', config.nonce);
			formData.append('project_id', String(projectId));

			try {
				const response = await fetch(config.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData,
				});

				if (!response.ok) {
					throw new Error('HTTP ' + response.status);
				}

				const payload = await response.json();
				if (!payload || !payload.success || !payload.data) {
					throw new Error('Invalid payload');
				}

				projectCache.set(projectId, payload.data);
				renderModalData(payload.data);
			} catch (error) {
				modalBody.innerHTML =
					'<div class="cdp-modal__error"><p>' +
					escapeHtml(i18n.errorGeneric || 'No se pudo cargar la ficha técnica.') +
					'</p></div>';
			}
		}

		// Delegación global para botones VER PROYECTO
		document.addEventListener('click', (event) => {
			const trigger = event.target.closest('[data-cdp-open-modal]');
			if (!trigger) {
				return;
			}
			const projectId = parseInt(trigger.dataset.cdpOpenModal || '0', 10);
			if (projectId > 0) {
				event.preventDefault();
				openProjectModal(projectId, trigger);
			}
		});

		closeTriggers.forEach((el) => {
			el.addEventListener('click', closeModal);
		});

		document.addEventListener('keydown', (event) => {
			if (event.key === 'Escape' && !modal.hidden) {
				closeModal();
			}
		});
	}

	document.addEventListener('DOMContentLoaded', () => {
		document.querySelectorAll('[data-cdp-catalog]').forEach(initCatalog);
		initModal();
	});
})();
