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

	document.addEventListener('DOMContentLoaded', () => {
		initMetabox();
		initSettingsPage();
		initShortcodeCopy();
	});
})();
