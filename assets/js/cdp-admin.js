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

		// 3. Validación reactiva entre comportamiento del botón y URL externa
		const behaviorSelect = wrap.querySelector('[data-cdp-behavior-select]');
		const urlInput = wrap.querySelector('[data-cdp-url-input]');
		const urlWarning = wrap.querySelector('[data-cdp-url-warning]');

		function validateUrlRequirement() {
			if (!behaviorSelect || !urlInput || !urlWarning) {
				return;
			}

			const needsUrl = behaviorSelect.value === 'url';
			const value = urlInput.value.trim();
			const isValidUrl = value === '' ? false : /^https?:\/\/.+/i.test(value);

			if (needsUrl && !isValidUrl) {
				urlWarning.textContent =
					l10n.urlRequired ||
					'Has seleccionado redirigir a una URL externa. Por favor ingresa una URL válida (https://...).';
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
			validateUrlRequirement();
		}
	}

	/**
	 * Actualiza el código HEX mostrado junto a los selectores de color en Ajustes.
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
