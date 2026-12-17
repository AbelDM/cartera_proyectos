/**
 * Cartera de Proyectos — JavaScript de Administración (ES6+)
 * Pestañas de metabox, selector visual de 17 ODS, validaciones y copiado de shortcode.
 */
(function () {
	'use strict';

	const l10n = window.cdpAdminL10n || {};

	/**
	 * Inicializa el sistema de pestañas y el selector visual de ODS en el editor del proyecto.
	 */
	function initMetabox() {
		const wrap = document.querySelector('[data-cdp-metabox]');
		if (!wrap) {
			return;
		}

		// 1. Pestañas
		const tabBtns = wrap.querySelectorAll('[data-cdp-tab]');
		const tabPanels = wrap.querySelectorAll('[data-cdp-panel]');

		tabBtns.forEach((btn) => {
			btn.addEventListener('click', () => {
				const target = btn.dataset.cdpTab;

				tabBtns.forEach((item) => {
					const active = item === btn;
					item.classList.toggle('is-active', active);
					item.setAttribute('aria-selected', active ? 'true' : 'false');
				});

				tabPanels.forEach((panel) => {
					panel.classList.toggle('is-active', panel.dataset.cdpPanel === target);
				});
			});
		});

		// 2. Selector visual de ODS
		const checkboxes = wrap.querySelectorAll('.cdp-ods-checkbox');
		const counterEl = wrap.querySelector('[data-cdp-ods-counter]');
		const clearBtn = wrap.querySelector('[data-cdp-ods-clear]');

		function updateOdsState() {
			let selectedCount = 0;
			checkboxes.forEach((cb) => {
				const card = cb.closest('.cdp-ods-card');
				if (card) {
					card.classList.toggle('is-selected', cb.checked);
				}
				if (cb.checked) {
					selectedCount += 1;
				}
			});

			if (counterEl) {
				counterEl.textContent = String(selectedCount);
			}
		}

		checkboxes.forEach((cb) => {
			cb.addEventListener('change', updateOdsState);
		});

		if (clearBtn) {
			clearBtn.addEventListener('click', () => {
				checkboxes.forEach((cb) => {
					cb.checked = false;
				});
				updateOdsState();
			});
		}

		// 3. Validación reactiva entre comportamiento del botón, página existente y URL externa
		const behaviorSelect = wrap.querySelector('[data-cdp-behavior-select]');
		const pageSelect = wrap.querySelector('[data-cdp-page-select]');
		const urlInput = wrap.querySelector('[data-cdp-url-input]');
		const urlWarning = wrap.querySelector('[data-cdp-url-warning]');

		function validateUrlRequirement() {
			if (!behaviorSelect || !urlInput || !urlWarning) {
				return;
			}

			const needsUrl = behaviorSelect.value === 'url';
			const hasPage = pageSelect && parseInt(pageSelect.value || '0', 10) > 0;
			const value = urlInput.value.trim();
			const isValidUrl = value === '' ? false : /^https?:\/\/.+/i.test(value);

			if (needsUrl && !hasPage && !isValidUrl) {
				urlWarning.textContent =
					l10n.urlRequired ||
					'Has seleccionado redirigir a una URL externa. Selecciona una página existente o ingresa una URL válida (https://...).';
				urlWarning.hidden = false;
				urlInput.classList.add('has-error');
			} else {
				urlWarning.hidden = true;
				urlInput.classList.remove('has-error');
			}
		}

		if (behaviorSelect && urlInput) {
			behaviorSelect.addEventListener('change', validateUrlRequirement);
			urlInput.addEventListener('input', validateUrlRequirement);
			if (pageSelect) {
				pageSelect.addEventListener('change', validateUrlRequirement);
			}
			validateUrlRequirement();
		}

		// 4. Puntos manuales de intervención en el Mapa del Perú (Pestaña Mapa)
		initAdminMapPoints(wrap);

		// 5. Importador de datos desde página existente de WordPress
		initPageImporter(wrap);

		// 6. Galería de fotos de referencia del proyecto (Popup)
		initGalleryPicker(wrap);
	}

	/**
	 * Importa título, descripción, extracto, URL e imagen destacada desde una página existente.
	 *
	 * @param {HTMLElement} wrap
	 */
	function initPageImporter(wrap) {
		const pageSelect = wrap.querySelector('[data-cdp-page-select]');
		const importBtn = wrap.querySelector('[data-cdp-import-page]');
		const statusEl = wrap.querySelector('[data-cdp-import-status]');
		const urlInput = wrap.querySelector('[data-cdp-url-input]');

		if (!pageSelect || !importBtn) {
			return;
		}

		function showStatus(message, isError) {
			if (!statusEl) {
				return;
			}
			statusEl.textContent = message;
			statusEl.classList.toggle('is-error', Boolean(isError));
			statusEl.hidden = false;
		}

		importBtn.addEventListener('click', async () => {
			const pageId = parseInt(pageSelect.value || '0', 10);
			if (!pageId) {
				showStatus(l10n.selectPageFirst || 'Primero selecciona una página existente.', true);
				return;
			}

			importBtn.disabled = true;
			showStatus(l10n.importingText || 'Importando datos de la página...', false);

			const formData = new FormData();
			formData.append('action', 'cdp_importar_pagina');
			formData.append('nonce', l10n.adminNonce || '');
			formData.append('page_id', String(pageId));

			try {
				const response = await fetch(l10n.ajaxUrl || window.ajaxurl || '', {
					method: 'POST',
					credentials: 'same-origin',
					body: formData,
				});

				const payload = await response.json();
				if (!payload || !payload.success || !payload.data) {
					throw new Error('Invalid response');
				}

				const data = payload.data;

				// 1. Editor de bloques (Gutenberg): solo título y descripción en texto plano.
				if (window.wp && window.wp.data && window.wp.data.dispatch) {
					const editorDispatch = window.wp.data.dispatch('core/editor');
					if (editorDispatch && typeof editorDispatch.editPost === 'function') {
						const edits = {};
						if (data.title) {
							edits.title = data.title;
						}
						if (data.description) {
							edits.content = data.description;
						}
						editorDispatch.editPost(edits);
					}
				}

				// 2. Editor Clásico (respaldo)
				const classicTitle = document.getElementById('title');
				if (classicTitle && data.title) {
					classicTitle.value = data.title;
					classicTitle.dispatchEvent(new Event('input', { bubbles: true }));
				}
				if (data.description) {
					if (window.tinymce && window.tinymce.get('content')) {
						window.tinymce.get('content').setContent(data.description.replace(/\n\n/g, '<br><br>'));
					} else {
						const classicContent = document.getElementById('content');
						if (classicContent) {
							classicContent.value = data.description;
						}
					}
				}

				if (urlInput && data.url) {
					urlInput.value = data.url;
					urlInput.dispatchEvent(new Event('input', { bubbles: true }));
				}

				showStatus(
					l10n.importedText || '¡Listo! Se importó título, descripción (solo texto) y enlace.',
					false
				);
			} catch (error) {
				showStatus(
					l10n.importErrorText || 'No se pudieron importar los datos de la página.',
					true
				);
			} finally {
				importBtn.disabled = false;
			}
		});
	}

	/**
	 * Selector múltiple de fotos de referencia para el popup del proyecto.
	 *
	 * @param {HTMLElement} wrap
	 */
	function initGalleryPicker(wrap) {
		const picker = wrap.querySelector('[data-cdp-gallery-picker]');
		if (!picker) {
			return;
		}
		const addBtn = picker.querySelector('[data-cdp-add-gallery]');
		const listEl = picker.querySelector('[data-cdp-gallery-list]');
		if (!addBtn || !listEl) {
			return;
		}

		addBtn.addEventListener('click', (event) => {
			event.preventDefault();
			if (typeof window.wp === 'undefined' || !window.wp.media) {
				return;
			}

			const frame = window.wp.media({
				title: l10n.mediaTitleGallery || 'Seleccionar fotos de referencia',
				button: { text: l10n.mediaBtnGallery || 'Agregar foto(s)' },
				library: { type: 'image' },
				multiple: true,
			});

			frame.on('select', () => {
				frame.state().get('selection').each((attachment) => {
					const data = attachment.toJSON();
					if (!data || !data.url) {
						return;
					}

					const item = document.createElement('div');
					item.className = 'cdp-gallery-thumb';
					item.setAttribute('data-cdp-gallery-item', '');

					const img = document.createElement('img');
					img.src = data.url;
					img.alt = data.alt || '';

					const hidden = document.createElement('input');
					hidden.type = 'hidden';
					hidden.name = 'cdp_galeria[]';
					hidden.value = data.url;

					const removeBtn = document.createElement('button');
					removeBtn.type = 'button';
					removeBtn.className = 'cdp-logo-thumb__remove';
					removeBtn.setAttribute('data-cdp-remove-gallery', '');
					removeBtn.setAttribute('aria-label', l10n.removeLabel || 'Quitar');
					removeBtn.textContent = '×';

					item.appendChild(img);
					item.appendChild(hidden);
					item.appendChild(removeBtn);
					listEl.appendChild(item);
				});
			});

			frame.open();
		});

		listEl.addEventListener('click', (event) => {
			const btn = event.target.closest('[data-cdp-remove-gallery]');
			if (!btn) {
				return;
			}
			const thumb = btn.closest('[data-cdp-gallery-item]');
			if (thumb) {
				thumb.remove();
			}
		});
	}

	/**
	 * Inicializa el selector interactivo de puntos de intervención en el mapa (OpenStreetMap + Leaflet).
	 *
	 * @param {HTMLElement} wrap
	 */
	function initAdminMapPoints(wrap) {
		const mapPanel = wrap.querySelector('[data-cdp-map-points-wrap]');
		const mapCanvas = wrap.querySelector('[data-cdp-admin-map]');
		const pointsList = wrap.querySelector('[data-cdp-points-list]');
		const addBtn = wrap.querySelector('[data-cdp-add-point]');
		const counterEl = wrap.querySelector('[data-cdp-points-counter]');
		const mapTabBtn = wrap.querySelector('[data-cdp-tab="mapa"]');

		if (!mapPanel || !pointsList) {
			return;
		}

		let adminMap = null;
		let markersLayer = null;

		function updatePointsCounter() {
			if (counterEl) {
				counterEl.textContent = String(pointsList.querySelectorAll('[data-cdp-point-item]').length);
			}
		}

		function syncMarkers() {
			if (!adminMap || !markersLayer || !window.L) {
				return;
			}
			markersLayer.clearLayers();
			pointsList.querySelectorAll('[data-cdp-point-item]').forEach((row) => {
				const latVal = parseFloat((row.querySelector('[data-cdp-point-lat]') || {}).value || '');
				const lngVal = parseFloat((row.querySelector('[data-cdp-point-lng]') || {}).value || '');
				const nameVal = (row.querySelector('input[name="cdp_point_nombre[]"]') || {}).value || 'Punto de intervención';
				if (!Number.isNaN(latVal) && !Number.isNaN(lngVal)) {
					window.L.marker([latVal, lngVal]).addTo(markersLayer).bindTooltip(nameVal);
				}
			});
		}

		function syncPointPhotosInput(photosWrap) {
			if (!photosWrap) {
				return;
			}
			const hidden = photosWrap.querySelector('[data-cdp-point-fotos-input]');
			const thumbs = photosWrap.querySelectorAll('.cdp-point-photo-thumb');
			if (!hidden) {
				return;
			}
			const urls = [];
			thumbs.forEach((th) => {
				if (th.dataset.photoUrl) {
					urls.push(th.dataset.photoUrl);
				}
			});
			hidden.value = urls.join(',');
		}

		function createPointRow(nombre, lat, lng, nota, dirigidoA) {
			const row = document.createElement('div');
			row.className = 'cdp-point-row';
			row.setAttribute('data-cdp-point-item', '');

			const top = document.createElement('div');
			top.className = 'cdp-point-row__top';

			const nameInput = document.createElement('input');
			nameInput.type = 'text';
			nameInput.name = 'cdp_point_nombre[]';
			nameInput.value = nombre || '';
			nameInput.placeholder = 'Nombre del lugar / comunidad';
			nameInput.className = 'cdp-input';

			const latInput = document.createElement('input');
			latInput.type = 'text';
			latInput.name = 'cdp_point_lat[]';
			latInput.value = lat !== '' && lat !== undefined ? String(lat) : '';
			latInput.placeholder = 'Lat (ej. -3.7491)';
			latInput.className = 'cdp-input';
			latInput.setAttribute('data-cdp-point-lat', '');

			const lngInput = document.createElement('input');
			lngInput.type = 'text';
			lngInput.name = 'cdp_point_lng[]';
			lngInput.value = lng !== '' && lng !== undefined ? String(lng) : '';
			lngInput.placeholder = 'Lng (ej. -73.2538)';
			lngInput.className = 'cdp-input';
			lngInput.setAttribute('data-cdp-point-lng', '');

			const removeBtn = document.createElement('button');
			removeBtn.type = 'button';
			removeBtn.className = 'button button-link-delete';
			removeBtn.setAttribute('data-cdp-remove-point', '');
			removeBtn.textContent = '×';

			top.appendChild(nameInput);
			top.appendChild(latInput);
			top.appendChild(lngInput);
			top.appendChild(removeBtn);

			const mid = document.createElement('div');
			mid.className = 'cdp-point-row__mid';

			const dirigidoInput = document.createElement('input');
			dirigidoInput.type = 'text';
			dirigidoInput.name = 'cdp_point_dirigido[]';
			dirigidoInput.value = dirigidoA || '';
			dirigidoInput.placeholder = 'Dirigido a (ej. Niñas, niños, familias, docentes...)';
			dirigidoInput.className = 'cdp-input';

			const notaInput = document.createElement('input');
			notaInput.type = 'text';
			notaInput.name = 'cdp_point_nota[]';
			notaInput.value = nota || '';
			notaInput.placeholder = 'Nota opcional (sede, escuela, comunidad...)';
			notaInput.className = 'cdp-input';

			mid.appendChild(dirigidoInput);
			mid.appendChild(notaInput);

			const photosWrap = document.createElement('div');
			photosWrap.className = 'cdp-point-row__photos';
			photosWrap.setAttribute('data-cdp-point-photos-wrap', '');

			const hiddenFotos = document.createElement('input');
			hiddenFotos.type = 'hidden';
			hiddenFotos.name = 'cdp_point_fotos[]';
			hiddenFotos.value = '';
			hiddenFotos.setAttribute('data-cdp-point-fotos-input', '');

			const addPhotosBtn = document.createElement('button');
			addPhotosBtn.type = 'button';
			addPhotosBtn.className = 'button button-small';
			addPhotosBtn.setAttribute('data-cdp-point-add-photos', '');
			addPhotosBtn.textContent = '+ Foto(s) del lugar (opcional)';

			const previewList = document.createElement('div');
			previewList.className = 'cdp-point-photos-preview';
			previewList.setAttribute('data-cdp-point-photos-list', '');

			photosWrap.appendChild(hiddenFotos);
			photosWrap.appendChild(addPhotosBtn);
			photosWrap.appendChild(previewList);

			row.appendChild(top);
			row.appendChild(mid);
			row.appendChild(photosWrap);
			pointsList.appendChild(row);

			updatePointsCounter();
			syncMarkers();
			return nameInput;
		}

		if (addBtn) {
			addBtn.addEventListener('click', () => {
				const input = createPointRow('', '', '', '', '');
				input.focus();
			});
		}

		// Reutilizar lugares de intervención guardados previamente en otros proyectos.
		mapPanel.querySelectorAll('[data-cdp-reuse-point]').forEach((chip) => {
			chip.addEventListener('click', () => {
				const nombre = chip.dataset.nombre || '';
				const lat = chip.dataset.lat || '';
				const lng = chip.dataset.lng || '';
				const nota = chip.dataset.nota || '';
				const dirigido = chip.dataset.dirigido || '';

				let exists = false;
				pointsList.querySelectorAll('[data-cdp-point-item]').forEach((row) => {
					const rLat = ((row.querySelector('[data-cdp-point-lat]') || {}).value || '').trim();
					const rLng = ((row.querySelector('[data-cdp-point-lng]') || {}).value || '').trim();
					if (rLat === lat && rLng === lng) {
						exists = true;
					}
				});

				if (!exists) {
					createPointRow(nombre, lat, lng, nota, dirigido);
					chip.classList.add('is-added');
					window.setTimeout(() => chip.classList.remove('is-added'), 900);
				}
			});
		});

		pointsList.addEventListener('click', (event) => {
			const addPhotosBtn = event.target.closest('[data-cdp-point-add-photos]');
			if (addPhotosBtn) {
				event.preventDefault();
				if (typeof window.wp === 'undefined' || !window.wp.media) {
					return;
				}
				const photosWrap = addPhotosBtn.closest('[data-cdp-point-photos-wrap]');
				const previewList = photosWrap ? photosWrap.querySelector('[data-cdp-point-photos-list]') : null;
				if (!photosWrap || !previewList) {
					return;
				}
				const frame = window.wp.media({
					title: 'Seleccionar foto(s) del lugar de intervención',
					button: { text: 'Agregar foto(s)' },
					library: { type: 'image' },
					multiple: true,
				});
				frame.on('select', () => {
					frame.state().get('selection').each((attachment) => {
						const data = attachment.toJSON();
						if (!data || !data.url) {
							return;
						}
						const thumb = document.createElement('span');
						thumb.className = 'cdp-point-photo-thumb';
						thumb.dataset.photoUrl = data.url;
						const img = document.createElement('img');
						img.src = data.url;
						img.alt = '';
						const del = document.createElement('button');
						del.type = 'button';
						del.className = 'cdp-point-photo-del';
						del.setAttribute('data-cdp-point-del-photo', '');
						del.textContent = '×';
						thumb.appendChild(img);
						thumb.appendChild(del);
						previewList.appendChild(thumb);
					});
					syncPointPhotosInput(photosWrap);
				});
				frame.open();
				return;
			}

			const delPhotoBtn = event.target.closest('[data-cdp-point-del-photo]');
			if (delPhotoBtn) {
				const photosWrap = delPhotoBtn.closest('[data-cdp-point-photos-wrap]');
				const thumb = delPhotoBtn.closest('.cdp-point-photo-thumb');
				if (thumb) {
					thumb.remove();
					syncPointPhotosInput(photosWrap);
				}
				return;
			}

			const btn = event.target.closest('[data-cdp-remove-point]');
			if (!btn) {
				return;
			}
			const row = btn.closest('[data-cdp-point-item]');
			if (row) {
				row.remove();
				updatePointsCounter();
				syncMarkers();
			}
		});

		pointsList.addEventListener('input', () => {
			syncMarkers();
		});

		function loadAdminLeaflet() {
			if (!mapCanvas) {
				return;
			}
			const initMap = () => {
				if (!adminMap && window.L) {
					adminMap = window.L.map(mapCanvas, {
						center: [-9.19, -75.0152],
						zoom: 5,
					});
					window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
						attribution: '&copy; OpenStreetMap',
						maxZoom: 19,
					}).addTo(adminMap);
					markersLayer = window.L.layerGroup().addTo(adminMap);

					adminMap.on('click', (e) => {
						const lat = e.latlng.lat.toFixed(6);
						const lng = e.latlng.lng.toFixed(6);
						const idx = pointsList.querySelectorAll('[data-cdp-point-item]').length + 1;
						const input = createPointRow('Punto ' + idx, lat, lng, '');
						input.focus();
						input.select();
					});
				}
				if (adminMap) {
					window.setTimeout(() => {
						adminMap.invalidateSize();
						syncMarkers();
					}, 120);
				}
			};

			if (window.L) {
				initMap();
				return;
			}

			if (!document.querySelector('link[data-cdp-admin-leaflet]')) {
				const link = document.createElement('link');
				link.rel = 'stylesheet';
				link.href = l10n.leafletCss || 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
				link.setAttribute('data-cdp-admin-leaflet', '1');
				document.head.appendChild(link);
			}

			const script = document.createElement('script');
			script.src = l10n.leafletJs || 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
			script.async = true;
			script.onload = initMap;
			document.head.appendChild(script);
		}

		if (mapTabBtn) {
			mapTabBtn.addEventListener('click', loadAdminLeaflet);
		}
	}

	/**
	 * Actualiza el código HEX mostrado junto a los selectores de color y gestiona pestañas en Ajustes.
	 */
	function initSettingsPage() {
		document.querySelectorAll('.cdp-color-row input[type="color"]').forEach((input) => {
			input.addEventListener('input', () => {
				const codeEl = input.parentElement ? input.parentElement.querySelector('code') : null;
				if (codeEl) {
					codeEl.textContent = input.value.toUpperCase();
				}
			});
		});

		const settingsShell = document.querySelector('[data-cdp-settings-tabs]');
		if (settingsShell) {
			const tabBtns = settingsShell.querySelectorAll('[data-cdp-stab]');
			const panels = settingsShell.querySelectorAll('[data-cdp-spanel]');
			tabBtns.forEach((btn) => {
				btn.addEventListener('click', () => {
					const target = btn.dataset.cdpStab;
					tabBtns.forEach((item) => {
						const active = item === btn;
						item.classList.toggle('is-active', active);
						item.setAttribute('aria-selected', active ? 'true' : 'false');
					});
					panels.forEach((panel) => {
						panel.classList.toggle('is-active', panel.dataset.cdpSpanel === target);
					});
				});
			});
		}
	}

	/**
	 * Botón de copiado rápido del shortcode en la página "Acerca del Plugin".
	 */
	function initShortcodeCopy() {
		const copyBtn = document.querySelector('[data-cdp-copy-shortcode]');
		if (!copyBtn) {
			return;
		}

		copyBtn.addEventListener('click', async () => {
			const text = copyBtn.dataset.cdpCopyShortcode || '';
			if (!text) {
				return;
			}

			try {
				if (navigator.clipboard && navigator.clipboard.writeText) {
					await navigator.clipboard.writeText(text);
				} else {
					const temp = document.createElement('textarea');
					temp.value = text;
					temp.setAttribute('readonly', '');
					temp.style.position = 'absolute';
					temp.style.left = '-9999px';
					document.body.appendChild(temp);
					temp.select();
					document.execCommand('copy');
					document.body.removeChild(temp);
				}

				const originalText = l10n.copyText || 'Copiar Shortcode';
				copyBtn.textContent = l10n.copiedText || '¡Shortcode copiado!';
				window.setTimeout(() => {
					copyBtn.textContent = originalText;
				}, 2200);
			} catch (error) {
				// Silencioso si el navegador bloquea el portapapeles.
			}
		});
	}

	/**
	 * Selector múltiple de logos (Ejecutor, Apoyo, Auspicio) mediante WordPress Media Library.
	 */
	function initLogosPickers() {
		document.querySelectorAll('[data-cdp-logos-picker]').forEach((picker) => {
			const addBtn = picker.querySelector('[data-cdp-add-logos]');
			const listEl = picker.querySelector('[data-cdp-logos-list]');
			const fieldName = picker.dataset.fieldName || '';

			if (!addBtn || !listEl || !fieldName) {
				return;
			}

			addBtn.addEventListener('click', (event) => {
				event.preventDefault();
				if (typeof window.wp === 'undefined' || !window.wp.media) {
					return;
				}

				const frame = window.wp.media({
					title: l10n.mediaTitleLogos || 'Seleccionar logo(s)',
					button: { text: l10n.mediaBtnLogos || 'Agregar logo(s)' },
					library: { type: 'image' },
					multiple: true,
				});

				frame.on('select', () => {
					const selection = frame.state().get('selection');
					selection.each((attachment) => {
						const data = attachment.toJSON();
						if (!data || !data.url) {
							return;
						}

						const row = document.createElement('div');
						row.className = 'cdp-logo-row';
						row.setAttribute('data-cdp-logo-item', '');

						const thumb = document.createElement('div');
						thumb.className = 'cdp-logo-thumb';

						const img = document.createElement('img');
						img.src = data.url;
						img.alt = data.alt || '';

						const hidden = document.createElement('input');
						hidden.type = 'hidden';
						hidden.name = fieldName + '_url[]';
						hidden.value = data.url;

						const removeBtn = document.createElement('button');
						removeBtn.type = 'button';
						removeBtn.className = 'cdp-logo-thumb__remove';
						removeBtn.setAttribute('data-cdp-remove-logo', '');
						removeBtn.setAttribute('aria-label', l10n.removeLabel || 'Quitar');
						removeBtn.textContent = '×';

						thumb.appendChild(img);
						thumb.appendChild(hidden);
						thumb.appendChild(removeBtn);

						const linkInput = document.createElement('input');
						linkInput.type = 'url';
						linkInput.name = fieldName + '_link[]';
						linkInput.value = '';
						linkInput.placeholder = 'Enlace opcional al hacer clic (https://...)';
						linkInput.className = 'cdp-logo-link-input';

						row.appendChild(thumb);
						row.appendChild(linkInput);
						listEl.appendChild(row);
					});
				});

				frame.open();
			});

			listEl.addEventListener('click', (event) => {
				const btn = event.target.closest('[data-cdp-remove-logo]');
				if (!btn) {
					return;
				}
				const thumb = btn.closest('[data-cdp-logo-item]');
				if (thumb) {
					thumb.remove();
				}
			});
		});
	}

	/**
	 * Gestor de subida manual de íconos para los 17 ODS en la página de Ajustes.
	 */
	function initOdsIconUploaders() {
		document.querySelectorAll('[data-cdp-ods-uploader]').forEach((row) => {
			const uploadBtn = row.querySelector('[data-cdp-ods-upload]');
			const removeBtn = row.querySelector('[data-cdp-ods-remove]');
			const inputEl = row.querySelector('[data-cdp-ods-input]');
			const previewEl = row.querySelector('[data-cdp-ods-preview]');

			if (!uploadBtn || !inputEl || !previewEl) {
				return;
			}

			uploadBtn.addEventListener('click', (event) => {
				event.preventDefault();
				if (typeof window.wp === 'undefined' || !window.wp.media) {
					return;
				}

				const frame = window.wp.media({
					title: l10n.mediaTitleOds || 'Seleccionar ícono de ODS',
					button: { text: l10n.mediaBtnOds || 'Usar este ícono' },
					library: { type: 'image' },
					multiple: false,
				});

				frame.on('select', () => {
					const attachment = frame.state().get('selection').first();
					if (!attachment) {
						return;
					}
					const data = attachment.toJSON();
					if (!data || !data.url) {
						return;
					}

					inputEl.value = data.url;
					previewEl.innerHTML = '';
					const img = document.createElement('img');
					img.src = data.url;
					img.alt = 'ODS ' + (inputEl.dataset.odsNum || '');
					previewEl.appendChild(img);

					if (removeBtn) {
						removeBtn.hidden = false;
					}
				});

				frame.open();
			});

			if (removeBtn) {
				removeBtn.addEventListener('click', () => {
					inputEl.value = '';
					previewEl.innerHTML = '';
					const span = document.createElement('span');
					span.textContent = inputEl.dataset.odsNum || '';
					previewEl.appendChild(span);
					removeBtn.hidden = true;
				});
			}
		});
	}

	/**
	 * Actualiza el estado visual del selector gráfico de íconos Lucide.
	 */
	function initIconPickers() {
		document.querySelectorAll('[data-cdp-icon-picker]').forEach((grid) => {
			const radios = grid.querySelectorAll('input[type="radio"]');
			radios.forEach((radio) => {
				radio.addEventListener('change', () => {
					grid.querySelectorAll('.cdp-icon-option').forEach((opt) => {
						opt.classList.remove('is-selected');
					});
					const parentLabel = radio.closest('.cdp-icon-option');
					if (parentLabel) {
						parentLabel.classList.add('is-selected');
					}
				});
			});
		});
	}

	document.addEventListener('DOMContentLoaded', () => {
		initMetabox();
		initLogosPickers();
		initOdsIconUploaders();
		initIconPickers();
		initSettingsPage();
		initShortcodeCopy();
	});
})();
