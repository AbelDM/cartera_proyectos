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
	const odsCatalog = config.odsCatalog || {};
	const projectCache = new Map();

	/**
	 * Formatea una lista de regiones en español natural (ej. "en Loreto y Lima").
	 *
	 * @param {string[]} regiones
	 * @returns {string}
	 */
	function formatRegionesPhrase(regiones) {
		if (!Array.isArray(regiones) || regiones.length === 0) {
			return '';
		}
		if (regiones.length === 1) {
			return ' en ' + regiones[0];
		}
		const last = regiones[regiones.length - 1];
		const rest = regiones.slice(0, -1).join(', ');
		return ' en ' + rest + ' y ' + last;
	}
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
		let currentMapProjects = [];
		let selectedMapProjectId = null;
		let activePointMarkers = new Map();

		// Contorno simplificado del territorio del Perú para proyectos de alcance nacional.
		const PERU_POLYGON = [
			[-0.03, -75.25],
			[-1.20, -74.50],
			[-2.20, -72.80],
			[-2.75, -70.60],
			[-4.22, -69.95],
			[-5.10, -72.80],
			[-7.10, -73.85],
			[-9.40, -70.60],
			[-10.95, -69.57],
			[-12.50, -68.67],
			[-14.60, -69.10],
			[-16.10, -69.10],
			[-17.50, -69.47],
			[-18.35, -70.38],
			[-17.20, -71.85],
			[-16.30, -73.60],
			[-15.20, -75.35],
			[-13.85, -76.40],
			[-12.05, -77.15],
			[-10.10, -78.15],
			[-8.10, -79.10],
			[-6.80, -80.00],
			[-5.10, -81.15],
			[-4.65, -81.33],
			[-3.40, -80.32],
			[-4.05, -80.10],
			[-4.55, -79.20],
			[-4.95, -78.95],
			[-3.10, -77.80],
			[-1.40, -75.70],
		];

		function buildMapPopupAction(project) {
			if (project.url_externa) {
				return (
					'<a href="' +
					escapeHtml(project.url_externa) +
					'" target="_blank" rel="noopener noreferrer" class="cdp-map-project-btn">VER PROYECTO</a>'
				);
			}
			return (
				'<button type="button" class="cdp-map-project-btn" data-cdp-open-modal="' +
				escapeHtml(project.id) +
				'">VER PROYECTO</button>'
			);
		}

		function plotProjectPointsOnMap(project) {
			if (!mapInstance || !mapMarkersLayer || !window.L) {
				return;
			}
			mapMarkersLayer.clearLayers();

			const hasPoints = project && Array.isArray(project.puntos) && project.puntos.length > 0;
			const isNational = Boolean(project && project.alcance_nacional);

			if (!project || (!hasPoints && !isNational)) {
				mapInstance.flyTo([-9.19, -75.0152], 5, { duration: 0.6 });
				return;
			}

			const bounds = [];
			const actionBtnHtml = buildMapPopupAction(project);

			if (isNational) {
				const countryName = project.pais_nombre || 'Perú';
				const primaryColor =
					getComputedStyle(document.documentElement).getPropertyValue('--cdp-primary').trim() || '#0f4c5c';

				const polygon = window.L.polygon(PERU_POLYGON, {
					color: primaryColor,
					weight: 2.5,
					fillColor: primaryColor,
					fillOpacity: 0.16,
				}).addTo(mapMarkersLayer);

				const nationalPopup =
					'<div class="cdp-leaflet-popup">' +
					'<strong>' +
					escapeHtml(countryName) +
					' — Alcance Nacional</strong>' +
					'<p>' +
					escapeHtml(project.titulo) +
					'</p>' +
					actionBtnHtml +
					'</div>';

				polygon.bindPopup(nationalPopup);

				const countryIcon = window.L.divIcon({
					className: 'cdp-leaflet-pin-wrap',
					html: '<div class="cdp-map-marker is-active">&#127758;</div>',
					iconSize: [34, 34],
					iconAnchor: [17, 17],
				});

				const centerMarker = window.L.marker([-9.19, -75.0152], { icon: countryIcon }).addTo(mapMarkersLayer);
				centerMarker.bindTooltip(escapeHtml(countryName) + ' (Alcance Nacional)', {
					direction: 'top',
					offset: [0, -14],
				});
				centerMarker.bindPopup(nationalPopup);

				PERU_POLYGON.forEach((coord) => bounds.push(coord));
			}

			if (hasPoints) {
				activePointMarkers = new Map();
				project.puntos.forEach((pt, idx) => {
					const icon = window.L.divIcon({
						className: 'cdp-leaflet-pin-wrap',
						html: '<div class="cdp-map-marker is-active">' + escapeHtml(idx + 1) + '</div>',
						iconSize: [34, 34],
						iconAnchor: [17, 17],
					});

					let pointPhotosHtml = '';
					if (Array.isArray(pt.fotos) && pt.fotos.length > 0) {
						pointPhotosHtml =
							'<div class="cdp-leaflet-popup__photos">' +
							pt.fotos
								.map(
									(fUrl, fIdx) =>
										'<button type="button" class="cdp-leaflet-popup__photo-btn" data-cdp-point-photo="' +
										escapeHtml(fUrl) +
										'" data-cdp-point-photo-idx="' +
										escapeHtml(fIdx) +
										'" data-cdp-point-photos-json="' +
										escapeHtml(JSON.stringify(pt.fotos)) +
										'" data-cdp-point-title="' +
										escapeHtml(pt.nombre) +
										'"><img src="' +
										escapeHtml(fUrl) +
										'" alt="' +
										escapeHtml(pt.nombre) +
										'" loading="lazy" /></button>'
								)
								.join('') +
							'</div>';
					}

					const popupHtml =
						'<div class="cdp-leaflet-popup">' +
						'<strong>' +
						escapeHtml(pt.nombre) +
						'</strong>' +
						(pt.dirigido_a
							? '<p class="cdp-leaflet-popup__target"><span>Dirigido a:</span> ' + escapeHtml(pt.dirigido_a) + '</p>'
							: '') +
						(pt.nota ? '<p>' + escapeHtml(pt.nota) + '</p>' : '') +
						pointPhotosHtml +
						actionBtnHtml +
						'</div>';

					const marker = window.L.marker([pt.lat, pt.lng], { icon: icon }).addTo(mapMarkersLayer);
					marker.bindTooltip(escapeHtml((idx + 1) + '. ' + pt.nombre), {
						direction: 'top',
						offset: [0, -14],
					});
					marker.bindPopup(popupHtml);
					activePointMarkers.set(idx, { marker: marker, pt: pt });
					bounds.push([pt.lat, pt.lng]);
				});
			} else {
				activePointMarkers = new Map();
			}

			window.setTimeout(() => {
				mapInstance.invalidateSize();
				if (isNational) {
					mapInstance.fitBounds(PERU_POLYGON, { padding: [24, 24], maxZoom: 6 });
				} else if (bounds.length === 1) {
					mapInstance.flyTo(bounds[0], 12, { duration: 0.7 });
				} else if (bounds.length > 1) {
					mapInstance.fitBounds(bounds, { padding: [45, 45], maxZoom: 13 });
				}
			}, 60);
		}

		function renderMapProjectsSidebar(projects) {
			if (!mapSidebar) {
				return;
			}
			if (!Array.isArray(projects) || projects.length === 0) {
				mapSidebar.innerHTML =
					'<h3 class="cdp-map-sidebar__heading">' +
					escapeHtml(i18n.mapPlacesTitle || 'Proyectos en el mapa') +
					'</h3><p class="cdp-map-sidebar__empty">' +
					escapeHtml(i18n.mapEmpty || 'No se encontraron proyectos para los filtros actuales.') +
					'</p>';
				return;
			}

			const btnLabel = cardBtnCfg.text || 'VISTA RÁPIDA';
			const itemsHtml = projects
				.map((proj) => {
					const isSelected = selectedMapProjectId === proj.id;
					const ptsCount = Array.isArray(proj.puntos) ? proj.puntos.length : 0;
					const regionSuffix = formatRegionesPhrase(proj.regiones);
					let ptsBadge = i18n.mapNoPoints || 'Sin lugares asignados';
					if (proj.alcance_nacional && ptsCount > 0) {
						ptsBadge =
							(proj.pais_nombre || 'Perú') +
							' · ' +
							ptsCount +
							(ptsCount === 1 ? ' lugar de intervención' : ' lugares de intervención') +
							regionSuffix;
					} else if (proj.alcance_nacional) {
						ptsBadge = 'Alcance Nacional (' + (proj.pais_nombre || 'Perú') + ')';
					} else if (ptsCount > 0) {
						ptsBadge =
							ptsCount +
							(ptsCount === 1 ? ' lugar de intervención' : ' lugares de intervención') +
							regionSuffix;
					}

					const useExternal = proj.comportamiento_boton === 'url' && proj.url_externa;
					const actionHtml = useExternal
						? '<a href="' +
						  escapeHtml(proj.url_externa) +
						  '" target="_blank" rel="noopener noreferrer" class="cdp-map-project-btn" data-cdp-stop-select>' +
						  escapeHtml(btnLabel) +
						  '</a>'
						: '<button type="button" class="cdp-map-project-btn" data-cdp-open-modal="' +
						  escapeHtml(proj.id) +
						  '" data-cdp-stop-select>' +
						  escapeHtml(btnLabel) +
						  '</button>';

					let pointsListHtml = '';
					if (isSelected && ptsCount > 0) {
						pointsListHtml =
							'<ol class="cdp-map-points-list">' +
							proj.puntos
								.map(
									(pt, idx) =>
										'<li><button type="button" class="cdp-map-point-jump" data-cdp-jump-point="' +
										escapeHtml(idx) +
										'" data-cdp-stop-select><span class="cdp-map-point-num">' +
										escapeHtml(idx + 1) +
										'</span><span>' +
										escapeHtml(pt.nombre) +
										'</span></button></li>'
								)
								.join('') +
							'</ol>';
					}

					return (
						'<div class="cdp-map-project-item ' +
						(isSelected ? 'is-selected' : '') +
						'" data-cdp-map-project="' +
						escapeHtml(proj.id) +
						'" role="button" tabindex="0" aria-expanded="' +
						(isSelected ? 'true' : 'false') +
						'">' +
						'<div class="cdp-map-project-main">' +
						(proj.portada ? '<img src="' + escapeHtml(proj.portada) + '" alt="' + escapeHtml(proj.titulo) + '" loading="lazy" />' : '') +
						'<div class="cdp-map-project-info">' +
						'<h4>' +
						escapeHtml(proj.titulo) +
						'</h4>' +
						'<div class="cdp-map-project-meta">' +
						escapeHtml([proj.linea, proj.periodo, proj.estado_label].filter(Boolean).join(' · ')) +
						'</div>' +
						'<div class="cdp-map-project-footer">' +
						'<span class="cdp-map-points-pill">&#128205; ' +
						escapeHtml(ptsBadge) +
						'</span>' +
						actionHtml +
						'</div>' +
						'</div>' +
						'</div>' +
						pointsListHtml +
						'</div>'
					);
				})
				.join('');

			mapSidebar.innerHTML =
				'<h3 class="cdp-map-sidebar__heading">' +
				escapeHtml(i18n.mapPlacesTitle || 'Proyectos en el mapa') +
				'</h3>' +
				'<p class="cdp-map-sidebar__hint">' +
				escapeHtml(i18n.mapSidebarHint || 'Selecciona un proyecto para ver sus lugares de intervención en el mapa.') +
				'</p>' +
				'<div class="cdp-map-project-list">' +
				itemsHtml +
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

				currentMapProjects = payload.data.projects || [];
				selectedMapProjectId = null;
				mapMarkersLayer.clearLayers();

				if (countEl) {
					const total = Number(payload.data.total || 0);
					countEl.textContent = total + ' ' + (total === 1 ? 'proyecto' : 'proyectos');
				}

				renderMapProjectsSidebar(currentMapProjects);

				window.setTimeout(() => {
					mapInstance.invalidateSize();
					mapInstance.setView([-9.19, -75.0152], 5);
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
			const handleProjectSelect = (target) => {
				if (target.closest('[data-cdp-stop-select]')) {
					return;
				}
				const card = target.closest('[data-cdp-map-project]');
				if (!card) {
					return;
				}
				const projId = parseInt(card.dataset.cdpMapProject || '0', 10);
				if (selectedMapProjectId === projId) {
					selectedMapProjectId = null;
					activePointMarkers = new Map();
					if (mapMarkersLayer) {
						mapMarkersLayer.clearLayers();
					}
					if (mapInstance) {
						mapInstance.closePopup();
						mapInstance.flyTo([-9.19, -75.0152], 5, { duration: 0.6 });
					}
					renderMapProjectsSidebar(currentMapProjects);
					return;
				}
				const found = currentMapProjects.find((item) => item.id === projId);
				if (found) {
					selectedMapProjectId = found.id;
					renderMapProjectsSidebar(currentMapProjects);
					plotProjectPointsOnMap(found);
				}
			};

			mapSidebar.addEventListener('click', (event) => {
				const jumpBtn = event.target.closest('[data-cdp-jump-point]');
				if (jumpBtn) {
					const ptIdx = parseInt(jumpBtn.dataset.cdpJumpPoint || '-1', 10);
					const entry = activePointMarkers.get(ptIdx);
					if (entry && mapInstance) {
						mapInstance.flyTo([entry.pt.lat, entry.pt.lng], 13, { duration: 0.65 });
						entry.marker.openPopup();
					}
					return;
				}
				handleProjectSelect(event.target);
			});

			mapSidebar.addEventListener('keydown', (event) => {
				if (event.key === 'Enter' || event.key === ' ') {
					const card = event.target.closest('[data-cdp-map-project]');
					if (card && !event.target.closest('[data-cdp-stop-select]')) {
						event.preventDefault();
						handleProjectSelect(event.target);
					}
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
					const nombre = typeof linea === 'string' ? linea : linea && linea.nombre ? linea.nombre : '';
					const color = typeof linea === 'object' && linea && linea.color ? linea.color : '';
					if (nombre) {
						tagsHtml +=
							'<span class="cdp-modal__tag cdp-modal__tag--linea" ' +
							(color ? 'style="background-color:' + escapeHtml(color) + ';color:#ffffff;"' : '') +
							'>' +
							escapeHtml(nombre) +
							'</span>';
					}
				});
			}
			if (Array.isArray(data.lugares)) {
				data.lugares.forEach((lugar) => {
					tagsHtml += '<span class="cdp-modal__tag">&#128205; ' + escapeHtml(lugar) + '</span>';
				});
			}

			// Bloque institucional compacto y elegante: fila rápida (Periodo + Co-ejecutor) + tarjetas de actores/logos.
			const quickItems = [];
			if (data.periodo) {
				quickItems.push(
					'<div class="cdp-modal__quick-item">' +
						'<span class="cdp-modal__meta-label">' +
						escapeHtml(i18n.periodo || 'Periodo') +
						'</span>' +
						'<span class="cdp-modal__quick-val">' +
						escapeHtml(data.periodo) +
						'</span>' +
						'</div>'
				);
			}
			if (data.co_ejecutor) {
				quickItems.push(
					'<div class="cdp-modal__quick-item">' +
						'<span class="cdp-modal__meta-label">' +
						escapeHtml(i18n.coEjecutor || 'Co-ejecutor') +
						'</span>' +
						'<span class="cdp-modal__quick-val">' +
						escapeHtml(data.co_ejecutor) +
						'</span>' +
						'</div>'
				);
			}

			const actorCards = [];
			if (data.ejecutor || (Array.isArray(data.ejecutor_logos) && data.ejecutor_logos.length > 0)) {
				const logoCount = Array.isArray(data.ejecutor_logos) ? data.ejecutor_logos.length : 0;
				const textHasMultiple =
					typeof data.ejecutor === 'string' &&
					/(,|;|\n|\s+\/\s+|\s+y\s+)/i.test(data.ejecutor.trim());
				const ejecutorLabel =
					logoCount > 1 || textHasMultiple
						? i18n.ejecutores || 'Ejecutores'
						: i18n.ejecutor || 'Ejecutor';
				actorCards.push(
					'<div class="cdp-modal__actor-card">' +
						'<span class="cdp-modal__meta-label">' +
						escapeHtml(ejecutorLabel) +
						'</span>' +
						(data.ejecutor ? '<span class="cdp-modal__meta-value">' + escapeHtml(data.ejecutor) + '</span>' : '') +
						renderLogosHtml(data.ejecutor_logos, ejecutorLabel) +
						'</div>'
				);
			}
			if (data.apoyo || (Array.isArray(data.apoyo_logos) && data.apoyo_logos.length > 0)) {
				const apoyoLabel = i18n.apoyo || 'Con el apoyo de';
				actorCards.push(
					'<div class="cdp-modal__actor-card">' +
						'<span class="cdp-modal__meta-label">' +
						escapeHtml(apoyoLabel) +
						'</span>' +
						(data.apoyo ? '<span class="cdp-modal__meta-value">' + escapeHtml(data.apoyo) + '</span>' : '') +
						renderLogosHtml(data.apoyo_logos, apoyoLabel) +
						'</div>'
				);
			}
			if (data.auspicio || (Array.isArray(data.auspicio_logos) && data.auspicio_logos.length > 0)) {
				const auspicioLabel = i18n.auspicio || 'Con el auspicio de';
				actorCards.push(
					'<div class="cdp-modal__actor-card">' +
						'<span class="cdp-modal__meta-label">' +
						escapeHtml(auspicioLabel) +
						'</span>' +
						(data.auspicio ? '<span class="cdp-modal__meta-value">' + escapeHtml(data.auspicio) + '</span>' : '') +
						renderLogosHtml(data.auspicio_logos, auspicioLabel) +
						'</div>'
				);
			}

			let metaGridHtml = '';
			if (quickItems.length > 0 || actorCards.length > 0) {
				metaGridHtml =
					'<div class="cdp-modal__institutional">' +
					(quickItems.length > 0 ? '<div class="cdp-modal__quick-bar">' + quickItems.join('') + '</div>' : '') +
					(actorCards.length > 0 ? '<div class="cdp-modal__actors-grid">' + actorCards.join('') + '</div>' : '') +
					'</div>';
			}

			let odsHtml = '';
			if (Array.isArray(data.ods) && data.ods.length > 0) {
				odsHtml += '<h4 class="cdp-modal__section-title">' + escapeHtml(i18n.odsTitle || 'ODS Vinculadas') + '</h4>';
				odsHtml += '<div class="cdp-modal__ods-list">';
				data.ods.forEach((ods) => {
					const tip = 'ODS ' + ods.numero + ': ' + ods.nombre;
					if (ods.icon) {
						odsHtml +=
							'<button type="button" class="cdp-modal__ods-icon" data-cdp-ods-info="' +
							escapeHtml(ods.numero) +
							'" title="' +
							escapeHtml(tip) +
							'" aria-label="' +
							escapeHtml(tip) +
							'"><img src="' +
							escapeHtml(ods.icon) +
							'" alt="' +
							escapeHtml(tip) +
							'" loading="lazy" /></button>';
					} else {
						odsHtml +=
							'<button type="button" class="cdp-modal__ods-icon cdp-modal__ods-icon--fallback" data-cdp-ods-info="' +
							escapeHtml(ods.numero) +
							'" style="background-color:' +
							escapeHtml(ods.color) +
							';" title="' +
							escapeHtml(tip) +
							'" aria-label="' +
							escapeHtml(tip) +
							'">' +
							escapeHtml(ods.numero) +
							'</button>';
					}
				});
				odsHtml += '</div>';
			}

			let galleryHtml = '';
			if (Array.isArray(data.galeria) && data.galeria.length > 0) {
				galleryHtml += '<h4 class="cdp-modal__section-title">' + escapeHtml(i18n.galleryTitle || 'Imágenes de Referencia') + '</h4>';
				galleryHtml += '<div class="cdp-modal__gallery">';
				data.galeria.forEach((imgUrl, idx) => {
					galleryHtml +=
						'<button type="button" class="cdp-modal__gallery-btn" data-cdp-lightbox-idx="' +
						escapeHtml(idx) +
						'">' +
						'<img src="' +
						escapeHtml(imgUrl) +
						'" alt="' +
						escapeHtml(data.titulo) +
						'" loading="lazy" />' +
						'</button>';
				});
				galleryHtml += '</div>';
			}

			const modalStatsHtml =
				'<div class="cdp-card__stats">' +
				'<span class="cdp-stat-item" title="' +
				escapeHtml(i18n.viewsLabel || 'Vistas') +
				'"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>' +
				'<span data-cdp-views-count="' +
				escapeHtml(data.id) +
				'">' +
				escapeHtml(data.vistas || 0) +
				'</span></span>' +
				'<button type="button" class="cdp-stat-btn" data-cdp-share-btn="' +
				escapeHtml(data.id) +
				'" data-cdp-share-title="' +
				escapeHtml(data.titulo) +
				'" data-cdp-share-url="' +
				escapeHtml(data.url_externa || '') +
				'" title="' +
				escapeHtml(i18n.shareLabel || 'Compartir') +
				'"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>' +
				'<span data-cdp-shares-count="' +
				escapeHtml(data.id) +
				'">' +
				escapeHtml(data.compartidos || 0) +
				'</span></button>' +
				'</div>';

			let ctaBtnHtml = '';
			if (data.url_externa) {
				const btnSize = ['sm', 'md', 'lg'].includes(modalBtnCfg.size) ? modalBtnCfg.size : 'md';
				const btnText = modalBtnCfg.text || i18n.visitExternal || 'Ir al sitio del proyecto';
				const btnTarget = modalBtnCfg.target === '_self' ? '_self' : '_blank';
				const targetAttr = btnTarget === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : ' target="_self"';
				const iconSvg = getModalButtonIconSvg(modalBtnCfg.icon || 'external-link');
				ctaBtnHtml =
					'<a href="' +
					escapeHtml(data.url_externa) +
					'"' +
					targetAttr +
					' class="cdp-modal__cta cdp-modal__cta--' +
					escapeHtml(btnSize) +
					'">' +
					'<span>' +
					escapeHtml(btnText) +
					'</span>' +
					(iconSvg ? '<span class="cdp-modal__cta-icon">' + iconSvg + '</span>' : '') +
					'</a>';
			}

			const ctaHtml = '<div class="cdp-modal__actions">' + modalStatsHtml + ctaBtnHtml + '</div>';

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
				galleryHtml +
				odsHtml +
				ctaHtml +
				'</div>' +
				'</div>';

			// Lightbox para las imágenes de referencia del popup.
			if (Array.isArray(data.galeria) && data.galeria.length > 0) {
				modalBody.querySelectorAll('[data-cdp-lightbox-idx]').forEach((btn) => {
					btn.addEventListener('click', () => {
						const startIdx = parseInt(btn.dataset.cdpLightboxIdx || '0', 10);
						openLightbox(data.galeria, startIdx, data.titulo);
					});
				});
			}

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
				if (typeof payload.data.vistas !== 'undefined') {
					document.querySelectorAll('[data-cdp-views-count="' + projectId + '"]').forEach((el) => {
						el.textContent = String(payload.data.vistas);
					});
				}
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
			if (
				event.key === 'Escape' &&
				!modal.hidden &&
				!document.getElementById('cdp-lightbox') &&
				!document.getElementById('cdp-ods-popover')
			) {
				closeModal();
			}
		});
	}

	/**
	 * Popover informativo al hacer clic en cualquier ícono de ODS (en tarjetas o popup).
	 *
	 * @param {number|string} odsNum
	 */
	function openOdsPopover(odsNum) {
		const ods = odsCatalog[odsNum] || odsCatalog[String(odsNum)];
		if (!ods) {
			return;
		}

		const existing = document.getElementById('cdp-ods-popover');
		if (existing) {
			existing.remove();
		}

		const pop = document.createElement('div');
		pop.id = 'cdp-ods-popover';
		pop.className = 'cdp-ods-popover';
		pop.setAttribute('role', 'dialog');
		pop.setAttribute('aria-modal', 'true');
		const odsIconHtml = ods.icon
			? '<div class="cdp-ods-popover__icon"><img src="' +
			  escapeHtml(ods.icon) +
			  '" alt="ODS ' +
			  escapeHtml(ods.numero) +
			  '" /></div>'
			: '<div class="cdp-ods-popover__icon cdp-ods-popover__icon--fallback" style="background-color:' +
			  escapeHtml(ods.color) +
			  ';">' +
			  escapeHtml(ods.numero) +
			  '</div>';

		pop.innerHTML =
			'<div class="cdp-ods-popover__backdrop"></div>' +
			'<div class="cdp-ods-popover__card">' +
			'<div class="cdp-ods-popover__header" style="background-color:' +
			escapeHtml(ods.color) +
			';">' +
			'<span class="cdp-ods-popover__badge">ODS ' +
			escapeHtml(ods.numero) +
			'</span>' +
			'<button type="button" class="cdp-ods-popover__close" aria-label="Cerrar">&times;</button>' +
			'</div>' +
			'<div class="cdp-ods-popover__body">' +
			'<div class="cdp-ods-popover__top">' +
			odsIconHtml +
			'<h4>' +
			escapeHtml(ods.nombre) +
			'</h4>' +
			'</div>' +
			'<p>' +
			escapeHtml(ods.descripcion || '') +
			'</p>' +
			'</div>' +
			'</div>';

		const closePop = () => {
			document.removeEventListener('keydown', onEsc);
			pop.remove();
		};
		const onEsc = (e) => {
			if (e.key === 'Escape') {
				e.stopPropagation();
				closePop();
			}
		};

		const backdrop = pop.querySelector('.cdp-ods-popover__backdrop');
		const closeBtn = pop.querySelector('.cdp-ods-popover__close');
		if (backdrop) backdrop.addEventListener('click', closePop);
		if (closeBtn) closeBtn.addEventListener('click', closePop);
		document.addEventListener('keydown', onEsc);
		document.body.appendChild(pop);
	}

	/**
	 * Gestión global de compartir (Web Share API / Portapapeles), conteo de vistas y clics en ODS.
	 */
	function initEngagement() {
		document.addEventListener('click', async (event) => {
			const odsBtn = event.target.closest('[data-cdp-ods-info]');
			if (odsBtn) {
				event.preventDefault();
				event.stopPropagation();
				openOdsPopover(odsBtn.dataset.cdpOdsInfo || '');
				return;
			}

			const mapPhotoBtn = event.target.closest('[data-cdp-point-photo]');
			if (mapPhotoBtn) {
				event.preventDefault();
				event.stopPropagation();
				try {
					const photos = JSON.parse(mapPhotoBtn.dataset.cdpPointPhotosJson || '[]');
					const idx = parseInt(mapPhotoBtn.dataset.cdpPointPhotoIdx || '0', 10);
					const title = mapPhotoBtn.dataset.cdpPointTitle || '';
					openLightbox(photos, idx, title);
				} catch (e) {
					// Fallback a foto única
					openLightbox([mapPhotoBtn.dataset.cdpPointPhoto], 0, mapPhotoBtn.dataset.cdpPointTitle || '');
				}
				return;
			}
			const shareBtn = event.target.closest('[data-cdp-share-btn]');
			if (shareBtn) {
				event.preventDefault();
				event.stopPropagation();

				const projectId = parseInt(shareBtn.dataset.cdpShareBtn || '0', 10);
				const shareTitle = shareBtn.dataset.cdpShareTitle || document.title;
				const shareUrl = shareBtn.dataset.cdpShareUrl || window.location.href;

				try {
					if (navigator.share) {
						await navigator.share({ title: shareTitle, url: shareUrl });
					} else if (navigator.clipboard && navigator.clipboard.writeText) {
						await navigator.clipboard.writeText(shareUrl);
						shareBtn.classList.add('is-copied');
						shareBtn.setAttribute('data-copied-tip', i18n.shareCopied || '¡Enlace copiado!');
						window.setTimeout(() => {
							shareBtn.classList.remove('is-copied');
						}, 1800);
					}
				} catch (err) {
					if (err && err.name === 'AbortError') {
						return;
					}
				}

				if (projectId > 0) {
					const fd = new FormData();
					fd.append('action', 'cdp_compartir');
					fd.append('nonce', config.nonce);
					fd.append('project_id', String(projectId));
					try {
						const res = await fetch(config.ajaxUrl, {
							method: 'POST',
							credentials: 'same-origin',
							body: fd,
						});
						const json = await res.json();
						if (json && json.success && json.data) {
							document.querySelectorAll('[data-cdp-shares-count="' + projectId + '"]').forEach((el) => {
								el.textContent = String(json.data.compartidos);
							});
							if (projectCache.has(projectId)) {
								projectCache.get(projectId).compartidos = json.data.compartidos;
							}
						}
					} catch (e) {
						// Silencioso.
					}
				}
				return;
			}

			const trackLink = event.target.closest('[data-cdp-track-view]');
			if (trackLink) {
				const projectId = parseInt(trackLink.dataset.cdpTrackView || '0', 10);
				if (projectId > 0) {
					const fd = new FormData();
					fd.append('action', 'cdp_registrar_vista');
					fd.append('nonce', config.nonce);
					fd.append('project_id', String(projectId));
					fetch(config.ajaxUrl, {
						method: 'POST',
						credentials: 'same-origin',
						body: fd,
						keepalive: true,
					})
						.then((r) => r.json())
						.then((json) => {
							if (json && json.success && json.data) {
								document.querySelectorAll('[data-cdp-views-count="' + projectId + '"]').forEach((el) => {
									el.textContent = String(json.data.vistas);
								});
							}
						})
						.catch(() => {});
				}
			}
		});
	}

	/**
	 * Lightbox ligero y accesible para las fotos de referencia del popup.
	 *
	 * @param {string[]} images
	 * @param {number} startIndex
	 * @param {string} title
	 */
	function openLightbox(images, startIndex, title) {
		if (!Array.isArray(images) || images.length === 0) {
			return;
		}
		const existing = document.getElementById('cdp-lightbox');
		if (existing) {
			existing.remove();
		}

		let currentIndex = Math.max(0, Math.min(startIndex, images.length - 1));

		const overlay = document.createElement('div');
		overlay.id = 'cdp-lightbox';
		overlay.className = 'cdp-lightbox';
		overlay.setAttribute('role', 'dialog');
		overlay.setAttribute('aria-modal', 'true');

		const closeLightbox = () => {
			document.removeEventListener('keydown', onKeyDown);
			overlay.remove();
		};

		const renderSlide = () => {
			overlay.innerHTML =
				'<div class="cdp-lightbox__backdrop"></div>' +
				'<div class="cdp-lightbox__inner">' +
				'<button type="button" class="cdp-lightbox__close" aria-label="Cerrar">&times;</button>' +
				(images.length > 1 ? '<button type="button" class="cdp-lightbox__nav cdp-lightbox__prev" aria-label="Anterior">&#8249;</button>' : '') +
				'<img src="' +
				escapeHtml(images[currentIndex]) +
				'" alt="' +
				escapeHtml(title) +
				'" class="cdp-lightbox__img" />' +
				(images.length > 1 ? '<button type="button" class="cdp-lightbox__nav cdp-lightbox__next" aria-label="Siguiente">&#8250;</button>' : '') +
				'<div class="cdp-lightbox__counter">' +
				(currentIndex + 1) +
				' / ' +
				images.length +
				'</div>' +
				'</div>';

			const closeBtn = overlay.querySelector('.cdp-lightbox__close');
			const backdrop = overlay.querySelector('.cdp-lightbox__backdrop');
			const prevBtn = overlay.querySelector('.cdp-lightbox__prev');
			const nextBtn = overlay.querySelector('.cdp-lightbox__next');

			if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
			if (backdrop) backdrop.addEventListener('click', closeLightbox);
			if (prevBtn) {
				prevBtn.addEventListener('click', () => {
					currentIndex = (currentIndex - 1 + images.length) % images.length;
					renderSlide();
				});
			}
			if (nextBtn) {
				nextBtn.addEventListener('click', () => {
					currentIndex = (currentIndex + 1) % images.length;
					renderSlide();
				});
			}
		};

		const onKeyDown = (event) => {
			if (event.key === 'Escape') {
				closeLightbox();
			} else if (event.key === 'ArrowLeft' && images.length > 1) {
				currentIndex = (currentIndex - 1 + images.length) % images.length;
				renderSlide();
			} else if (event.key === 'ArrowRight' && images.length > 1) {
				currentIndex = (currentIndex + 1) % images.length;
				renderSlide();
			}
		};

		document.addEventListener('keydown', onKeyDown);
		renderSlide();
		document.body.appendChild(overlay);
	}

	/**
	 * Inicializa cada instancia del Slider Minimalista de Proyectos (WPBakery / Shortcode).
	 *
	 * @param {HTMLElement} sliderEl
	 */
	function initSlider(sliderEl) {
		const track = sliderEl.querySelector('[data-cdp-slider-track]');
		if (!track) {
			return;
		}

		const prevBtn = sliderEl.querySelector('[data-cdp-slider-prev]');
		const nextBtn = sliderEl.querySelector('[data-cdp-slider-next]');
		const dotsWrap = sliderEl.querySelector('[data-cdp-slider-dots]');
		const cards = Array.from(track.querySelectorAll('.cdp-slider-card'));

		if (cards.length === 0) {
			return;
		}

		const autoplayEnabled = sliderEl.dataset.autoplay === '1';
		const autoplaySpeed = Math.max(2000, parseInt(sliderEl.dataset.speed || '4500', 10));
		let autoplayTimer = null;
		let isPaused = false;
		let pageCount = 1;
		let activePage = 0;

		function getVisibleSlidesCount() {
			const val = parseInt(getComputedStyle(sliderEl).getPropertyValue('--cdp-slides-visible'), 10);
			return Number.isFinite(val) && val > 0 ? val : 1;
		}

		function getStepWidth() {
			const first = cards[0];
			if (!first) {
				return track.clientWidth;
			}
			const style = getComputedStyle(track);
			const gap = parseFloat(style.columnGap || style.gap || '20') || 20;
			return (first.getBoundingClientRect().width + gap) * getVisibleSlidesCount();
		}

		function scrollToPage(pageIdx) {
			const clamped = ((pageIdx % pageCount) + pageCount) % pageCount;
			activePage = clamped;
			const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
			const target = clamped === pageCount - 1 ? maxScroll : Math.min(maxScroll, clamped * getStepWidth());
			track.scrollTo({ left: target, behavior: 'smooth' });
			updateDotsUI();
		}

		function updateDotsUI() {
			if (!dotsWrap) {
				return;
			}
			dotsWrap.querySelectorAll('.cdp-slider-dot').forEach((dot, idx) => {
				const isCurrent = idx === activePage;
				dot.classList.toggle('is-active', isCurrent);
				dot.setAttribute('aria-current', isCurrent ? 'true' : 'false');
			});
		}

		function rebuildPagination() {
			const visible = getVisibleSlidesCount();
			pageCount = Math.max(1, Math.ceil(cards.length / visible));
			activePage = Math.min(activePage, pageCount - 1);

			const showControls = pageCount > 1;
			if (prevBtn) {
				prevBtn.hidden = !showControls;
			}
			if (nextBtn) {
				nextBtn.hidden = !showControls;
			}

			if (dotsWrap) {
				dotsWrap.innerHTML = '';
				if (showControls) {
					for (let i = 0; i < pageCount; i += 1) {
						const dot = document.createElement('button');
						dot.type = 'button';
						dot.className = 'cdp-slider-dot' + (i === activePage ? ' is-active' : '');
						dot.setAttribute('aria-label', 'Página ' + (i + 1));
						dot.setAttribute('aria-current', i === activePage ? 'true' : 'false');
						dot.addEventListener('click', () => scrollToPage(i));
						dotsWrap.appendChild(dot);
					}
				}
			}
		}

		function syncActivePageFromScroll() {
			if (pageCount <= 1) {
				return;
			}
			const maxScroll = Math.max(1, track.scrollWidth - track.clientWidth);
			const ratio = track.scrollLeft / maxScroll;
			activePage = Math.min(pageCount - 1, Math.max(0, Math.round(ratio * (pageCount - 1))));
			updateDotsUI();
		}

		let scrollSyncTimer = null;
		track.addEventListener('scroll', () => {
			window.clearTimeout(scrollSyncTimer);
			scrollSyncTimer = window.setTimeout(syncActivePageFromScroll, 90);
		}, { passive: true });

		if (prevBtn) {
			prevBtn.addEventListener('click', () => scrollToPage(activePage - 1));
		}
		if (nextBtn) {
			nextBtn.addEventListener('click', () => scrollToPage(activePage + 1));
		}

		track.addEventListener('keydown', (event) => {
			if (event.key === 'ArrowRight') {
				event.preventDefault();
				scrollToPage(activePage + 1);
			} else if (event.key === 'ArrowLeft') {
				event.preventDefault();
				scrollToPage(activePage - 1);
			}
		});

		function startAutoplay() {
			if (!autoplayEnabled || pageCount <= 1) {
				return;
			}
			stopAutoplay();
			autoplayTimer = window.setInterval(() => {
				if (!isPaused) {
					scrollToPage(activePage + 1);
				}
			}, autoplaySpeed);
		}

		function stopAutoplay() {
			if (autoplayTimer) {
				window.clearInterval(autoplayTimer);
				autoplayTimer = null;
			}
		}

		sliderEl.addEventListener('mouseenter', () => { isPaused = true; });
		sliderEl.addEventListener('mouseleave', () => { isPaused = false; });
		sliderEl.addEventListener('focusin', () => { isPaused = true; });
		sliderEl.addEventListener('focusout', () => { isPaused = false; });
		sliderEl.addEventListener('touchstart', () => { isPaused = true; }, { passive: true });
		sliderEl.addEventListener('touchend', () => { isPaused = false; }, { passive: true });

		let resizeTimer = null;
		window.addEventListener('resize', () => {
			window.clearTimeout(resizeTimer);
			resizeTimer = window.setTimeout(() => {
				rebuildPagination();
				startAutoplay();
			}, 160);
		});

		rebuildPagination();
		startAutoplay();
	}

	document.addEventListener('DOMContentLoaded', () => {
		document.querySelectorAll('[data-cdp-catalog]').forEach(initCatalog);
		document.querySelectorAll('[data-cdp-slider]').forEach(initSlider);
		initModal();
		initEngagement();
	});
})();
