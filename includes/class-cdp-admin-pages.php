<?php
/**
 * Submenús de administración: Ajustes visuales y página "Acerca del Plugin".
 *
 * @package CarteraProyectos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase CDP_Admin_Pages.
 */
class CDP_Admin_Pages {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_submenus' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Registra los submenús bajo "Cartera de Proyectos".
	 *
	 * @return void
	 */
	public function register_submenus(): void {
		add_submenu_page(
			'edit.php?post_type=cdp_proyecto',
			__( 'Ajustes de Cartera de Proyectos', 'cartera-proyectos' ),
			__( 'Ajustes', 'cartera-proyectos' ),
			'manage_options',
			'cdp-ajustes',
			array( $this, 'render_settings_page' )
		);

		add_submenu_page(
			'edit.php?post_type=cdp_proyecto',
			__( 'Acerca del Plugin — Cartera de Proyectos', 'cartera-proyectos' ),
			__( 'Acerca del Plugin', 'cartera-proyectos' ),
			'edit_posts',
			'cdp-acerca-de',
			array( $this, 'render_about_page' )
		);
	}

	/**
	 * Registra las opciones del plugin usando la Settings API de WordPress.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			'cdp_settings_group',
			CDP_OPTION_SETTINGS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => CDP_Plugin::get_settings(),
			)
		);
	}

	/**
	 * Sanitiza los ajustes guardados desde el formulario de administración.
	 *
	 * @param mixed $input Datos enviados.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( mixed $input ): array {
		if ( ! is_array( $input ) ) {
			return CDP_Plugin::get_settings();
		}

		$radio = isset( $input['radio_bordes'] ) ? absint( $input['radio_bordes'] ) : 14;
		$radio = min( max( $radio, 0 ), 32 );

		return array(
			'color_primario'                => CDP_Security::sanitize_hex_color_safe( (string) ( $input['color_primario'] ?? '' ), '#0F4C5C' ),
			'color_acento'                  => CDP_Security::sanitize_hex_color_safe( (string) ( $input['color_acento'] ?? '' ), '#E36414' ),
			'color_fondo'                   => CDP_Security::sanitize_hex_color_safe( (string) ( $input['color_fondo'] ?? '' ), '#F8FAFC' ),
			'radio_bordes'                  => $radio,
			'por_pagina'                    => CDP_Security::sanitize_per_page( $input['por_pagina'] ?? 12, 12 ),
			'eliminar_datos_al_desinstalar' => ! empty( $input['eliminar_datos_al_desinstalar'] ) ? 1 : 0,
		);
	}

	/**
	 * Renderiza la página de Ajustes visuales y seguridad.
	 *
	 * @return void
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos suficientes para acceder a esta página.', 'cartera-proyectos' ) );
		}

		$settings           = CDP_Plugin::get_settings();
		$htaccess_active    = CDP_Security::is_htaccess_active();
		$file_edit_disabled = defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT;
		?>
		<div class="wrap cdp-admin-page">
			<div class="cdp-admin-hero">
				<div class="cdp-admin-hero__badge"><?php esc_html_e( 'Configuración Visual y Seguridad', 'cartera-proyectos' ); ?></div>
				<h1><?php esc_html_e( 'Ajustes — Cartera de Proyectos', 'cartera-proyectos' ); ?></h1>
				<p><?php esc_html_e( 'Personaliza la identidad cromática del catálogo frontend, el número de proyectos por página y las preferencias de mantenimiento.', 'cartera-proyectos' ); ?></p>
			</div>

			<?php settings_errors(); ?>

			<div class="cdp-admin-layout">
				<div class="cdp-admin-main">
					<form method="post" action="options.php" class="cdp-admin-card">
						<?php settings_fields( 'cdp_settings_group' ); ?>

						<h2><?php esc_html_e( 'Apariencia del Catálogo Frontend', 'cartera-proyectos' ); ?></h2>
						<p class="cdp-card-lead">
							<?php esc_html_e( 'Estos valores alimentan directamente las variables CSS (--cdp-primary, --cdp-accent, --cdp-bg, --cdp-radius) del shortcode.', 'cartera-proyectos' ); ?>
						</p>

						<div class="cdp-settings-grid">
							<div class="cdp-setting-item">
								<label for="cdp_color_primario"><?php esc_html_e( 'Color Primario (--cdp-primary)', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input
										type="color"
										id="cdp_color_primario"
										name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[color_primario]"
										value="<?php echo esc_attr( (string) $settings['color_primario'] ); ?>"
									/>
									<code><?php echo esc_html( (string) $settings['color_primario'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_color_acento"><?php esc_html_e( 'Color de Acento (--cdp-accent)', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input
										type="color"
										id="cdp_color_acento"
										name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[color_acento]"
										value="<?php echo esc_attr( (string) $settings['color_acento'] ); ?>"
									/>
									<code><?php echo esc_html( (string) $settings['color_acento'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_color_fondo"><?php esc_html_e( 'Fondo de Contenedor (--cdp-bg)', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input
										type="color"
										id="cdp_color_fondo"
										name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[color_fondo]"
										value="<?php echo esc_attr( (string) $settings['color_fondo'] ); ?>"
									/>
									<code><?php echo esc_html( (string) $settings['color_fondo'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_radio_bordes"><?php esc_html_e( 'Radio de Bordes (px)', 'cartera-proyectos' ); ?></label>
								<input
									type="number"
									id="cdp_radio_bordes"
									name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[radio_bordes]"
									min="0"
									max="32"
									value="<?php echo esc_attr( (string) $settings['radio_bordes'] ); ?>"
									class="cdp-input"
								/>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_por_pagina"><?php esc_html_e( 'Proyectos por página (defecto)', 'cartera-proyectos' ); ?></label>
								<input
									type="number"
									id="cdp_por_pagina"
									name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[por_pagina]"
									min="1"
									max="<?php echo esc_attr( (string) CDP_MAX_POSTS_PER_PAGE ); ?>"
									value="<?php echo esc_attr( (string) $settings['por_pagina'] ); ?>"
									class="cdp-input"
								/>
								<p class="cdp-field-help">
									<?php
									printf(
										/* translators: %d: máximo de proyectos permitidos por página */
										esc_html__( 'Máximo permitido por seguridad anti-DoS: %d proyectos por consulta.', 'cartera-proyectos' ),
										(int) CDP_MAX_POSTS_PER_PAGE
									);
									?>
								</p>
							</div>
						</div>

						<hr class="cdp-divider" />

						<h2><?php esc_html_e( 'Limpieza al Desinstalar', 'cartera-proyectos' ); ?></h2>
						<label class="cdp-checkbox-row">
							<input
								type="checkbox"
								name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[eliminar_datos_al_desinstalar]"
								value="1"
								<?php checked( ! empty( $settings['eliminar_datos_al_desinstalar'] ) ); ?>
							/>
							<span>
								<strong><?php esc_html_e( 'Eliminar permanentemente todos los proyectos, taxonomías y ajustes al borrar el plugin.', 'cartera-proyectos' ); ?></strong><br />
								<small><?php esc_html_e( 'Mantén esta casilla desmarcada si deseas conservar tus proyectos en la base de datos ante una reinstalación.', 'cartera-proyectos' ); ?></small>
							</span>
						</label>

						<div class="cdp-form-actions">
							<?php submit_button( __( 'Guardar Ajustes', 'cartera-proyectos' ), 'primary', 'submit', false ); ?>
						</div>
					</form>
				</div>

				<aside class="cdp-admin-sidebar">
					<div class="cdp-admin-card">
						<h2><?php esc_html_e( 'Estado de Blindaje y Seguridad', 'cartera-proyectos' ); ?></h2>
						<ul class="cdp-security-list">
							<li>
								<span class="cdp-status-dot <?php echo $htaccess_active ? 'is-ok' : 'is-warn'; ?>"></span>
								<div>
									<strong><?php esc_html_e( 'Protección .htaccess interna', 'cartera-proyectos' ); ?></strong>
									<p>
										<?php
										echo $htaccess_active
											? esc_html__( 'Activo: listado de directorios y acceso directo a PHP bloqueados.', 'cartera-proyectos' )
											: esc_html__( 'No detectado (el servidor podría ser Nginx o sin permisos de escritura; los archivos index.php y ABSPATH siguen activos).', 'cartera-proyectos' );
										?>
									</p>
								</div>
							</li>
							<li>
								<span class="cdp-status-dot is-ok"></span>
								<div>
									<strong><?php esc_html_e( 'Nonces, Capacidades y Anti-DoS', 'cartera-proyectos' ); ?></strong>
									<p><?php esc_html_e( 'Verificación estricta en Meta Boxes y endpoints AJAX públicos con tope de consulta.', 'cartera-proyectos' ); ?></p>
								</div>
							</li>
							<li>
								<span class="cdp-status-dot <?php echo $file_edit_disabled ? 'is-ok' : 'is-warn'; ?>"></span>
								<div>
									<strong><?php esc_html_e( 'Editor de archivos WP (DISALLOW_FILE_EDIT)', 'cartera-proyectos' ); ?></strong>
									<p>
										<?php
										echo $file_edit_disabled
											? esc_html__( 'Deshabilitado correctamente en wp-config.php.', 'cartera-proyectos' )
											: esc_html__( 'Recomendado activar DISALLOW_FILE_EDIT en wp-config.php para producción.', 'cartera-proyectos' );
										?>
									</p>
								</div>
							</li>
						</ul>
					</div>
				</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * Renderiza la página institucional "Acerca del Plugin".
	 *
	 * @return void
	 */
	public function render_about_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'No tienes permisos suficientes para acceder a esta página.', 'cartera-proyectos' ) );
		}

		$shortcode_sample = '[cartera_proyectos columnas="3" mostrar_filtros="si" orden="DESC"]';
		?>
		<div class="wrap cdp-admin-page">
			<div class="cdp-admin-hero cdp-admin-hero--about">
				<div class="cdp-admin-hero__badge">
					<?php
					printf(
						/* translators: %s: versión del plugin */
						esc_html__( 'Cartera de Proyectos · Versión %s', 'cartera-proyectos' ),
						esc_html( CDP_VERSION )
					);
					?>
				</div>
				<h1><?php esc_html_e( 'Acerca de Cartera de Proyectos', 'cartera-proyectos' ); ?></h1>
				<p><?php esc_html_e( 'Herramienta institucional especializada en visibilizar iniciativas sociales, ambientales y comunitarias con trazabilidad de aliados y alineamiento visual a los Objetivos de Desarrollo Sostenible (ODS).', 'cartera-proyectos' ); ?></p>
			</div>

			<div class="cdp-admin-layout">
				<div class="cdp-admin-main">
					<!-- Resumen del Plugin -->
					<section class="cdp-admin-card">
						<h2><?php esc_html_e( 'Resumen del Plugin', 'cartera-proyectos' ); ?></h2>
						<p>
							<?php esc_html_e( 'Cartera de Proyectos nace para ofrecer a organizaciones sociales, ONG, fundaciones, instituciones públicas y programas de cooperación una vitrina digital moderna, rápida y ordenada de su impacto territorial. Permite registrar cada iniciativa con su línea de acción estratégica, territorio de intervención, temporalidad, aliados ejecutores, cooperantes, auspiciadores y su contribución directa a los 17 ODS de las Naciones Unidas.', 'cartera-proyectos' ); ?>
						</p>
					</section>

					<!-- Beneficios Clave -->
					<section class="cdp-admin-card">
						<h2><?php esc_html_e( 'Beneficios Clave', 'cartera-proyectos' ); ?></h2>
						<div class="cdp-benefits-grid">
							<div class="cdp-benefit-item">
								<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
								<div>
									<h3><?php esc_html_e( 'Transparencia Institucional', 'cartera-proyectos' ); ?></h3>
									<p><?php esc_html_e( 'Presenta fichas técnicas completas, claras y verificables para donantes, aliados y ciudadanía.', 'cartera-proyectos' ); ?></p>
								</div>
							</div>

							<div class="cdp-benefit-item">
								<span class="dashicons dashicons-filter" aria-hidden="true"></span>
								<div>
									<h3><?php esc_html_e( 'Filtrado Dinámico en Tiempo Real', 'cartera-proyectos' ); ?></h3>
									<p><?php esc_html_e( 'Búsqueda y filtros instantáneos vía AJAX por Línea de Acción, Territorio y Estado sin recargar la página.', 'cartera-proyectos' ); ?></p>
								</div>
							</div>

							<div class="cdp-benefit-item">
								<span class="dashicons dashicons-networking" aria-hidden="true"></span>
								<div>
									<h3><?php esc_html_e( 'Trazabilidad de Aliados y Financiadores', 'cartera-proyectos' ); ?></h3>
									<p><?php esc_html_e( 'Campos dedicados para Ejecutor, Co-ejecutor, "Con el apoyo de" y "Con el auspicio de".', 'cartera-proyectos' ); ?></p>
								</div>
							</div>

							<div class="cdp-benefit-item">
								<span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span>
								<div>
									<h3><?php esc_html_e( 'Vinculación Visual con los 17 ODS', 'cartera-proyectos' ); ?></h3>
									<p><?php esc_html_e( 'Selector oficial de los 17 ODS de la ONU con sus colores institucionales tanto en tarjeta como en modal.', 'cartera-proyectos' ); ?></p>
								</div>
							</div>

							<div class="cdp-benefit-item">
								<span class="dashicons dashicons-archive" aria-hidden="true"></span>
								<div>
									<h3><?php esc_html_e( 'Memoria Histórica de Proyectos', 'cartera-proyectos' ); ?></h3>
									<p><?php esc_html_e( 'Los proyectos marcados como finalizados permanecen visibles con una insignia elegante de FINALIZADO.', 'cartera-proyectos' ); ?></p>
								</div>
							</div>

							<div class="cdp-benefit-item">
								<span class="dashicons dashicons-performance" aria-hidden="true"></span>
								<div>
									<h3><?php esc_html_e( 'Alto Rendimiento y Blindaje', 'cartera-proyectos' ); ?></h3>
									<p><?php esc_html_e( 'Cero librerías externas pesadas, carga condicional de assets y protección estricta con Nonces, sanitización y .htaccess.', 'cartera-proyectos' ); ?></p>
								</div>
							</div>
						</div>
					</section>

					<!-- Guía Rápida de Uso -->
					<section class="cdp-admin-card">
						<h2><?php esc_html_e( 'Guía Rápida de Uso', 'cartera-proyectos' ); ?></h2>
						<p><?php esc_html_e( 'Copia y pega el siguiente shortcode en cualquier página, entrada o constructor visual (Gutenberg, Elementor, Divi, etc.) para desplegar tu catálogo interactivo:', 'cartera-proyectos' ); ?></p>

						<div class="cdp-shortcode-box">
							<code id="cdp-shortcode-text"><?php echo esc_html( $shortcode_sample ); ?></code>
							<button type="button" class="button button-primary" data-cdp-copy-shortcode="<?php echo esc_attr( $shortcode_sample ); ?>">
								<?php esc_html_e( 'Copiar Shortcode', 'cartera-proyectos' ); ?>
							</button>
						</div>

						<table class="widefat striped cdp-params-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Parámetro', 'cartera-proyectos' ); ?></th>
									<th><?php esc_html_e( 'Valores permitidos', 'cartera-proyectos' ); ?></th>
									<th><?php esc_html_e( 'Descripción', 'cartera-proyectos' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<tr>
									<td><code>columnas</code></td>
									<td><code>2</code>, <code>3</code> (defecto), <code>4</code></td>
									<td><?php esc_html_e( 'Número de columnas de la cuadrícula en pantallas de escritorio.', 'cartera-proyectos' ); ?></td>
								</tr>
								<tr>
									<td><code>mostrar_filtros</code></td>
									<td><code>si</code> (defecto), <code>no</code></td>
									<td><?php esc_html_e( 'Muestra u oculta la barra superior de filtros AJAX y búsqueda.', 'cartera-proyectos' ); ?></td>
								</tr>
								<tr>
									<td><code>orden</code></td>
									<td><code>DESC</code> (defecto), <code>ASC</code></td>
									<td><?php esc_html_e( 'Orden cronológico de publicación de los proyectos.', 'cartera-proyectos' ); ?></td>
								</tr>
								<tr>
									<td><code>por_pagina</code></td>
									<td><code>1</code> a <code>48</code> (defecto: ajuste global)</td>
									<td><?php esc_html_e( 'Cantidad de proyectos visibles por página antes de paginar.', 'cartera-proyectos' ); ?></td>
								</tr>
								<tr>
									<td><code>linea</code> / <code>lugar</code> / <code>estado</code></td>
									<td><?php esc_html_e( 'Slug del término o en_ejecucion / finalizado', 'cartera-proyectos' ); ?></td>
									<td><?php esc_html_e( 'Pre-filtra el catálogo inicial (ideal para páginas temáticas o territoriales).', 'cartera-proyectos' ); ?></td>
								</tr>
							</tbody>
						</table>
					</section>
				</div>

				<!-- Créditos y Autoría (Destacado) -->
				<aside class="cdp-admin-sidebar">
					<div class="cdp-author-card">
						<div class="cdp-author-card__avatar" aria-hidden="true">AD</div>
						<span class="cdp-author-card__label"><?php esc_html_e( 'Autoría y Soporte Oficial', 'cartera-proyectos' ); ?></span>
						<h2>Abel Daza</h2>
						<p class="cdp-author-card__role"><?php esc_html_e( 'Autor del Plugin · Arquitectura & Desarrollo WordPress', 'cartera-proyectos' ); ?></p>

						<div class="cdp-author-card__contact">
							<div class="cdp-author-card__phone-label"><?php esc_html_e( 'Contacto / Soporte Directo', 'cartera-proyectos' ); ?></div>
							<a class="cdp-author-card__phone" href="tel:+51994447715">+51 994447715</a>
						</div>

						<div class="cdp-author-card__actions">
							<a href="https://wa.me/51994447715" target="_blank" rel="noopener noreferrer" class="cdp-btn-whatsapp">
								<span class="dashicons dashicons-format-chat" aria-hidden="true"></span>
								<?php esc_html_e( 'Escribir por WhatsApp', 'cartera-proyectos' ); ?>
							</a>
							<a href="tel:+51994447715" class="cdp-btn-call">
								<span class="dashicons dashicons-phone" aria-hidden="true"></span>
								<?php esc_html_e( 'Llamar ahora', 'cartera-proyectos' ); ?>
							</a>
						</div>
					</div>
				</aside>
			</div>
		</div>
		<?php
	}
}
