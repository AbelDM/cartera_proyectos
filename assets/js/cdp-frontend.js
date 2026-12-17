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
	const modalBtnCfg = config.modalButton || {};
	const projectCache = new Map();

	/**
	 * Devuelve el SVG del ícono configurado para el botón del modal.
	 *
	 * @param {string} iconName
	 * @returns {string}
	 */
	function getModalButtonIconSvg(iconName) {
		switch (iconName) {
			case 'none':
				return '';
			case 'arrow-right':
				return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14"></path><path d="M13 5l7 7-7 7"></path></svg>';
			case 'document':
				return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="13" y2="17"></line></svg>';
			case 'globe':
				return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>';
			case 'download':
				return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>';
			case 'eye':
				return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
			case 'external':
			default:
				return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>';
		}
	}

	/**
	 * Genera el HTML de una fila de logos institucionales.
	 *
	 * @param {string[]} logos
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
				.map(
					(url) =>
						'<span class="cdp-modal__logo-frame"><img src="' +
						escapeHtml(url) +
						'" alt="' +
						escapeHtml(label) +
						'" loading="lazy" /></span>'
				)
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
		const lugarSelect = catalog.querySelector('[data-cdp-lugar]');
		const estadoSelect = catalog.querySelector('[data-cdp-estado]');
		const searchInput = catalog.querySelector('[data-cdp-busqueda]');

		const state = {
			linea: catalog.dataset.linea || '',
			lugar: catalog.dataset.lugar || '',
			estado: catalog.dataset.estado || '',
			busqueda: '',
			orden: catalog.dataset.orden || 'DESC',
			por_pagina: parseInt(catalog.dataset.porPagina || '12', 10),
			pagina: 1,
		};

		let activeController = null;
		let debounceTimer = null;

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
				fetchProjects(false);
			});
		});

		// Filtro por Lugar
		if (lugarSelect) {
			lugarSelect.addEventListener('change', () => {
				state.lugar = lugarSelect.value || '';
				state.pagina = 1;
				fetchProjects(false);
			});
		}

		// Filtro por Estado
		if (estadoSelect) {
			estadoSelect.addEventListener('change', () => {
				state.estado = estadoSelect.value || '';
				state.pagina = 1;
				fetchProjects(false);
			});
		}

		// Búsqueda en vivo con debounce
		if (searchInput) {
			searchInput.addEventListener('input', () => {
				window.clearTimeout(debounceTimer);
				debounceTimer = window.setTimeout(() => {
					state.busqueda = searchInput.value.trim();
					state.pagina = 1;
					fetchProjects(false);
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

				fetchProjects(false);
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
	}

	/**
	 * Controlador del Modal accesible de ficha técnica.
	 */
	function initModal() {
		const modal = document.getElementById('cdp-project-modal');
		if (!modal) {
			return;
		}

		const modalBody = modal.querySelector('[data-cdp-modal-body]');
		const closeTriggers = modal.querySelectorAll('[data-cdp-close-modal]');
		let lastFocusedEl = null;

		function closeModal() {
			modal.hidden = true;
			document.body.classList.remove('cdp-modal-open');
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
						escapeHtml(i18n.periodo || 'Temporalidad') +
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

			modalBody.innerHTML =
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
				'</div>';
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
