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

		$columnas = isset( $input['columnas'] ) ? absint( $input['columnas'] ) : 2;
		if ( ! in_array( $columnas, array( 1, 2, 3, 4 ), true ) ) {
			$columnas = 2;
		}

		$mostrar_filtros = isset( $input['mostrar_filtros'] ) && 'no' === sanitize_key( (string) $input['mostrar_filtros'] ) ? 'no' : 'si';
		$orden           = CDP_Security::sanitize_order( (string) ( $input['orden'] ?? 'DESC' ) );

		$logo_altura_popup = isset( $input['logo_altura_popup'] ) ? absint( $input['logo_altura_popup'] ) : 40;
		$logo_altura_popup = min( max( $logo_altura_popup, 20 ), 120 );

		$titulo_tamano = isset( $input['titulo_tamano'] ) ? absint( $input['titulo_tamano'] ) : 18;
		$titulo_tamano = min( max( $titulo_tamano, 12 ), 40 );

		$titulo_peso = isset( $input['titulo_peso'] ) ? sanitize_text_field( (string) $input['titulo_peso'] ) : '700';
		if ( ! in_array( $titulo_peso, array( '400', '500', '600', '700', '800', '900' ), true ) ) {
			$titulo_peso = '700';
		}

		$portada_proporcion = isset( $input['portada_proporcion'] ) ? sanitize_text_field( (string) $input['portada_proporcion'] ) : '16/10';
		if ( ! in_array( $portada_proporcion, array( '16/10', '16/9', '4/3', '1/1', '3/4', 'custom', 'auto' ), true ) ) {
			$portada_proporcion = '16/10';
		}

		$portada_altura = isset( $input['portada_altura'] ) ? absint( $input['portada_altura'] ) : 220;
		$portada_altura = min( max( $portada_altura, 100 ), 600 );

		$portada_ajuste = isset( $input['portada_ajuste'] ) ? sanitize_key( (string) $input['portada_ajuste'] ) : 'cover';
		if ( ! in_array( $portada_ajuste, array( 'cover', 'contain' ), true ) ) {
			$portada_ajuste = 'cover';
		}

		$portada_posicion_vertical = isset( $input['portada_posicion_vertical'] ) ? sanitize_key( (string) $input['portada_posicion_vertical'] ) : 'left';
		if ( ! in_array( $portada_posicion_vertical, array( 'left', 'right' ), true ) ) {
			$portada_posicion_vertical = 'left';
		}

		$ods_icons = array();
		if ( isset( $input['ods_icons'] ) && is_array( $input['ods_icons'] ) ) {
			for ( $i = 1; $i <= 17; $i++ ) {
				if ( ! empty( $input['ods_icons'][ $i ] ) ) {
					$clean_url = esc_url_raw( trim( (string) $input['ods_icons'][ $i ] ) );
					if ( '' !== $clean_url ) {
						$ods_icons[ $i ] = $clean_url;
					}
				}
			}
		}

		$ods_tamano_tarjeta = isset( $input['ods_tamano_tarjeta'] ) ? absint( $input['ods_tamano_tarjeta'] ) : 34;
		$ods_tamano_tarjeta = min( max( $ods_tamano_tarjeta, 20 ), 72 );

		$ods_tamano_popup = isset( $input['ods_tamano_popup'] ) ? absint( $input['ods_tamano_popup'] ) : 56;
		$ods_tamano_popup = min( max( $ods_tamano_popup, 28 ), 100 );

		$linea_colores = array();
		if ( isset( $input['linea_colores'] ) && is_array( $input['linea_colores'] ) ) {
			foreach ( $input['linea_colores'] as $term_id => $hex ) {
				$tid       = absint( $term_id );
				$clean_hex = sanitize_hex_color( (string) $hex );
				if ( $tid > 0 && is_string( $clean_hex ) && '' !== $clean_hex ) {
					$linea_colores[ $tid ] = $clean_hex;
				}
			}
		}

		$allowed_icons = array_keys( CDP_Plugin::get_lucide_icons() );

		$card_btn_texto = isset( $input['card_btn_texto'] ) ? sanitize_text_field( (string) $input['card_btn_texto'] ) : '';
		if ( '' === $card_btn_texto ) {
			$card_btn_texto = __( 'VISTA RÁPIDA', 'cartera-proyectos' );
		}

		$card_btn_tamano = isset( $input['card_btn_tamano'] ) ? sanitize_key( (string) $input['card_btn_tamano'] ) : 'md';
		if ( ! in_array( $card_btn_tamano, array( 'sm', 'md', 'lg' ), true ) ) {
			$card_btn_tamano = 'md';
		}

		$card_btn_icono = isset( $input['card_btn_icono'] ) ? sanitize_key( (string) $input['card_btn_icono'] ) : 'eye';
		if ( ! in_array( $card_btn_icono, $allowed_icons, true ) ) {
			$card_btn_icono = 'eye';
		}

		$modal_btn_texto = isset( $input['modal_btn_texto'] ) ? sanitize_text_field( (string) $input['modal_btn_texto'] ) : '';
		if ( '' === $modal_btn_texto ) {
			$modal_btn_texto = __( 'Ir al sitio / informe del proyecto', 'cartera-proyectos' );
		}

		$modal_btn_tamano = isset( $input['modal_btn_tamano'] ) ? sanitize_key( (string) $input['modal_btn_tamano'] ) : 'md';
		if ( ! in_array( $modal_btn_tamano, array( 'sm', 'md', 'lg' ), true ) ) {
			$modal_btn_tamano = 'md';
		}

		$modal_btn_peso = isset( $input['modal_btn_peso'] ) ? sanitize_text_field( (string) $input['modal_btn_peso'] ) : '400';
		if ( ! in_array( $modal_btn_peso, array( '400', '500', '600', '700', '800' ), true ) ) {
			$modal_btn_peso = '400';
		}

		$modal_btn_target = isset( $input['modal_btn_target'] ) ? sanitize_text_field( (string) $input['modal_btn_target'] ) : '_blank';
		if ( ! in_array( $modal_btn_target, array( '_blank', '_self' ), true ) ) {
			$modal_btn_target = '_blank';
		}

		$modal_btn_icono = isset( $input['modal_btn_icono'] ) ? sanitize_key( (string) $input['modal_btn_icono'] ) : 'external-link';
		if ( ! in_array( $modal_btn_icono, $allowed_icons, true ) ) {
			$modal_btn_icono = 'external-link';
		}

		// Ajustes dedicados del Popup de Proyectos.
		$popup_portada_proporcion = isset( $input['popup_portada_proporcion'] ) ? sanitize_text_field( (string) $input['popup_portada_proporcion'] ) : '16/10';
		if ( ! in_array( $popup_portada_proporcion, array( '16/10', '16/9', '4/3', '1/1', '3/4', 'custom', 'auto' ), true ) ) {
			$popup_portada_proporcion = '16/10';
		}

		$popup_portada_altura = isset( $input['popup_portada_altura'] ) ? absint( $input['popup_portada_altura'] ) : 280;
		$popup_portada_altura = min( max( $popup_portada_altura, 120 ), 640 );

		$popup_portada_ajuste = isset( $input['popup_portada_ajuste'] ) ? sanitize_key( (string) $input['popup_portada_ajuste'] ) : 'cover';
		if ( ! in_array( $popup_portada_ajuste, array( 'cover', 'contain' ), true ) ) {
			$popup_portada_ajuste = 'cover';
		}

		$popup_titulo_tamano = isset( $input['popup_titulo_tamano'] ) ? absint( $input['popup_titulo_tamano'] ) : 22;
		$popup_titulo_tamano = min( max( $popup_titulo_tamano, 14 ), 42 );

		$popup_titulo_peso = isset( $input['popup_titulo_peso'] ) ? sanitize_text_field( (string) $input['popup_titulo_peso'] ) : '700';
		if ( ! in_array( $popup_titulo_peso, array( '400', '500', '600', '700', '800', '900' ), true ) ) {
			$popup_titulo_peso = '700';
		}

		$popup_subtitulo_tamano = isset( $input['popup_subtitulo_tamano'] ) ? absint( $input['popup_subtitulo_tamano'] ) : 15;
		$popup_subtitulo_tamano = min( max( $popup_subtitulo_tamano, 11 ), 28 );

		$popup_subtitulo_peso = isset( $input['popup_subtitulo_peso'] ) ? sanitize_text_field( (string) $input['popup_subtitulo_peso'] ) : '400';
		if ( ! in_array( $popup_subtitulo_peso, array( '400', '500', '600', '700', '800' ), true ) ) {
			$popup_subtitulo_peso = '400';
		}

		$popup_texto_tamano = isset( $input['popup_texto_tamano'] ) ? absint( $input['popup_texto_tamano'] ) : 15;
		$popup_texto_tamano = min( max( $popup_texto_tamano, 12 ), 24 );

		return array(
			'color_primario'                => CDP_Security::sanitize_hex_color_safe( (string) ( $input['color_primario'] ?? '' ), '#0F4C5C' ),
			'color_acento'                  => CDP_Security::sanitize_hex_color_safe( (string) ( $input['color_acento'] ?? '' ), '#E36414' ),
			'color_fondo'                   => CDP_Security::sanitize_hex_color_safe( (string) ( $input['color_fondo'] ?? '' ), '#F8FAFC' ),
			'radio_bordes'                  => $radio,
			'columnas'                      => $columnas,
			'por_pagina'                    => CDP_Security::sanitize_per_page( $input['por_pagina'] ?? 12, 12 ),
			'mostrar_filtros'               => $mostrar_filtros,
			'orden'                         => $orden,
			'logo_altura_popup'             => $logo_altura_popup,
			'eliminar_datos_al_desinstalar' => ! empty( $input['eliminar_datos_al_desinstalar'] ) ? 1 : 0,
			'titulo_tamano'                 => $titulo_tamano,
			'titulo_peso'                   => $titulo_peso,
			'titulo_color'                  => CDP_Security::sanitize_hex_color_safe( (string) ( $input['titulo_color'] ?? '' ), '#0F172A' ),
			'titulo_hover'                  => CDP_Security::sanitize_hex_color_safe( (string) ( $input['titulo_hover'] ?? '' ), '#E36414' ),
			'portada_proporcion'            => $portada_proporcion,
			'portada_altura'                => $portada_altura,
			'portada_ajuste'                => $portada_ajuste,
			'portada_fondo'                 => CDP_Security::sanitize_hex_color_safe( (string) ( $input['portada_fondo'] ?? '' ), '#F1F5F9' ),
			'portada_posicion_vertical'     => $portada_posicion_vertical,
			'ods_icons'                     => $ods_icons,
			'ods_tamano_tarjeta'            => $ods_tamano_tarjeta,
			'ods_tamano_popup'              => $ods_tamano_popup,
			'linea_colores'                 => $linea_colores,
			'card_btn_texto'                => $card_btn_texto,
			'card_btn_tamano'               => $card_btn_tamano,
			'card_btn_bg'                   => CDP_Security::sanitize_hex_color_safe( (string) ( $input['card_btn_bg'] ?? '' ), '#0F4C5C' ),
			'card_btn_hover_bg'             => CDP_Security::sanitize_hex_color_safe( (string) ( $input['card_btn_hover_bg'] ?? '' ), '#E36414' ),
			'card_btn_color'                => CDP_Security::sanitize_hex_color_safe( (string) ( $input['card_btn_color'] ?? '' ), '#FFFFFF' ),
			'card_btn_icono'                => $card_btn_icono,
			'card_btn_icono_color'          => CDP_Security::sanitize_hex_color_safe( (string) ( $input['card_btn_icono_color'] ?? '' ), '#FFFFFF' ),
			'popup_portada_proporcion'      => $popup_portada_proporcion,
			'popup_portada_altura'          => $popup_portada_altura,
			'popup_portada_ajuste'          => $popup_portada_ajuste,
			'popup_titulo_tamano'           => $popup_titulo_tamano,
			'popup_titulo_peso'             => $popup_titulo_peso,
			'popup_titulo_color'            => CDP_Security::sanitize_hex_color_safe( (string) ( $input['popup_titulo_color'] ?? '' ), '#0F172A' ),
			'popup_subtitulo_tamano'        => $popup_subtitulo_tamano,
			'popup_subtitulo_peso'          => $popup_subtitulo_peso,
			'popup_subtitulo_color'         => CDP_Security::sanitize_hex_color_safe( (string) ( $input['popup_subtitulo_color'] ?? '' ), '#0F4C5C' ),
			'popup_texto_tamano'            => $popup_texto_tamano,
			'popup_texto_color'             => CDP_Security::sanitize_hex_color_safe( (string) ( $input['popup_texto_color'] ?? '' ), '#334155' ),
			'modal_btn_texto'               => $modal_btn_texto,
			'modal_btn_tamano'              => $modal_btn_tamano,
			'modal_btn_peso'                => $modal_btn_peso,
			'modal_btn_target'              => $modal_btn_target,
			'modal_btn_bg'                  => CDP_Security::sanitize_hex_color_safe( (string) ( $input['modal_btn_bg'] ?? '' ), '#E36414' ),
			'modal_btn_color'               => CDP_Security::sanitize_hex_color_safe( (string) ( $input['modal_btn_color'] ?? '' ), '#FFFFFF' ),
			'modal_btn_icono'               => $modal_btn_icono,
			'modal_btn_icono_color'         => CDP_Security::sanitize_hex_color_safe( (string) ( $input['modal_btn_icono_color'] ?? '' ), '#FFFFFF' ),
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
		$lucide_icons       = CDP_Plugin::get_lucide_icons();
		$ods_catalog        = CDP_Metaboxes::get_ods_catalog();
		$ods_icons          = is_array( $settings['ods_icons'] ?? null ) ? $settings['ods_icons'] : array();
		?>
		<div class="wrap cdp-admin-page cdp-settings-compact">
			<div class="cdp-admin-hero cdp-admin-hero--compact">
				<div>
					<div class="cdp-admin-hero__badge">
						<?php
						printf(
							/* translators: %s: versión del plugin */
							esc_html__( 'Cartera de Proyectos · v%s', 'cartera-proyectos' ),
							esc_html( CDP_VERSION )
						);
						?>
					</div>
					<h1><?php esc_html_e( 'Ajustes del Catálogo', 'cartera-proyectos' ); ?></h1>
				</div>
				<p><?php esc_html_e( 'Configura apariencia, botones, íconos ODS y seguridad en pestañas rápidas.', 'cartera-proyectos' ); ?></p>
			</div>

			<?php settings_errors(); ?>

			<form method="post" action="options.php" class="cdp-settings-shell" data-cdp-settings-tabs>
				<?php settings_fields( 'cdp_settings_group' ); ?>

				<div class="cdp-settings-tabs-bar" role="tablist" aria-label="<?php esc_attr_e( 'Secciones de ajustes', 'cartera-proyectos' ); ?>">
					<button type="button" class="cdp-stab-btn is-active" role="tab" aria-selected="true" data-cdp-stab="general">
						<span class="dashicons dashicons-admin-appearance" aria-hidden="true"></span>
						<?php esc_html_e( 'General y Portada', 'cartera-proyectos' ); ?>
					</button>
					<button type="button" class="cdp-stab-btn" role="tab" aria-selected="false" data-cdp-stab="botones">
						<span class="dashicons dashicons-button" aria-hidden="true"></span>
						<?php esc_html_e( 'Tarjetas y Botón', 'cartera-proyectos' ); ?>
					</button>
					<button type="button" class="cdp-stab-btn" role="tab" aria-selected="false" data-cdp-stab="popup">
						<span class="dashicons dashicons-external" aria-hidden="true"></span>
						<?php esc_html_e( 'Popup de Proyectos', 'cartera-proyectos' ); ?>
					</button>
					<button type="button" class="cdp-stab-btn" role="tab" aria-selected="false" data-cdp-stab="ods">
						<span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span>
						<?php esc_html_e( 'Íconos ODS', 'cartera-proyectos' ); ?>
					</button>
					<button type="button" class="cdp-stab-btn" role="tab" aria-selected="false" data-cdp-stab="seguridad">
						<span class="dashicons dashicons-shield-alt" aria-hidden="true"></span>
						<?php esc_html_e( 'Seguridad y Datos', 'cartera-proyectos' ); ?>
					</button>
				</div>

				<!-- PESTAÑA 1: GENERAL Y PORTADA -->
				<div class="cdp-stab-panel is-active" role="tabpanel" data-cdp-spanel="general">
					<div class="cdp-compact-section">
						<h3><?php esc_html_e( 'Identidad Visual y Cuadrícula', 'cartera-proyectos' ); ?></h3>
						<div class="cdp-settings-grid cdp-settings-grid--3">
							<div class="cdp-setting-item">
								<label for="cdp_color_primario"><?php esc_html_e( 'Color Primario', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_color_primario" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[color_primario]" value="<?php echo esc_attr( (string) $settings['color_primario'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['color_primario'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_color_acento"><?php esc_html_e( 'Color de Acento', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_color_acento" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[color_acento]" value="<?php echo esc_attr( (string) $settings['color_acento'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['color_acento'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_color_fondo"><?php esc_html_e( 'Fondo del Catálogo', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_color_fondo" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[color_fondo]" value="<?php echo esc_attr( (string) $settings['color_fondo'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['color_fondo'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_columnas"><?php esc_html_e( 'Tarjetas por fila', 'cartera-proyectos' ); ?></label>
								<select id="cdp_columnas" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[columnas]" class="cdp-input">
									<option value="1" <?php selected( (int) $settings['columnas'], 1 ); ?>><?php esc_html_e( '1 tarjeta por fila', 'cartera-proyectos' ); ?></option>
									<option value="2" <?php selected( (int) $settings['columnas'], 2 ); ?>><?php esc_html_e( '2 tarjetas por fila (defecto)', 'cartera-proyectos' ); ?></option>
									<option value="3" <?php selected( (int) $settings['columnas'], 3 ); ?>><?php esc_html_e( '3 tarjetas por fila', 'cartera-proyectos' ); ?></option>
									<option value="4" <?php selected( (int) $settings['columnas'], 4 ); ?>><?php esc_html_e( '4 tarjetas por fila', 'cartera-proyectos' ); ?></option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_por_pagina"><?php esc_html_e( 'Proyectos por página', 'cartera-proyectos' ); ?></label>
								<input type="number" id="cdp_por_pagina" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[por_pagina]" min="1" max="<?php echo esc_attr( (string) CDP_MAX_POSTS_PER_PAGE ); ?>" value="<?php echo esc_attr( (string) $settings['por_pagina'] ); ?>" class="cdp-input" />
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_mostrar_filtros"><?php esc_html_e( 'Mostrar barra de filtros', 'cartera-proyectos' ); ?></label>
								<select id="cdp_mostrar_filtros" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[mostrar_filtros]" class="cdp-input">
									<option value="si" <?php selected( $settings['mostrar_filtros'], 'si' ); ?>><?php esc_html_e( 'Sí (mostrar filtros y mapa)', 'cartera-proyectos' ); ?></option>
									<option value="no" <?php selected( $settings['mostrar_filtros'], 'no' ); ?>><?php esc_html_e( 'No (ocultar barra de filtros)', 'cartera-proyectos' ); ?></option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_orden"><?php esc_html_e( 'Orden de proyectos', 'cartera-proyectos' ); ?></label>
								<select id="cdp_orden" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[orden]" class="cdp-input">
									<option value="DESC" <?php selected( $settings['orden'], 'DESC' ); ?>><?php esc_html_e( 'DESC — Más recientes primero', 'cartera-proyectos' ); ?></option>
									<option value="ASC" <?php selected( $settings['orden'], 'ASC' ); ?>><?php esc_html_e( 'ASC — Más antiguos primero', 'cartera-proyectos' ); ?></option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_radio_bordes"><?php esc_html_e( 'Radio de Bordes (px)', 'cartera-proyectos' ); ?></label>
								<input type="number" id="cdp_radio_bordes" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[radio_bordes]" min="0" max="32" value="<?php echo esc_attr( (string) $settings['radio_bordes'] ); ?>" class="cdp-input" />
							</div>
						</div>
					</div>

					<div class="cdp-compact-section">
						<h3><?php esc_html_e( 'Tamaño Estándar de Portada (Tarjetas y Popup)', 'cartera-proyectos' ); ?></h3>
						<div class="cdp-settings-grid cdp-settings-grid--3">
							<div class="cdp-setting-item">
								<label for="cdp_portada_proporcion"><?php esc_html_e( 'Proporción Estándar', 'cartera-proyectos' ); ?></label>
								<select id="cdp_portada_proporcion" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[portada_proporcion]" class="cdp-input">
									<option value="16/10" <?php selected( $settings['portada_proporcion'], '16/10' ); ?>><?php esc_html_e( 'Estándar 16:10 (recomendado)', 'cartera-proyectos' ); ?></option>
									<option value="16/9" <?php selected( $settings['portada_proporcion'], '16/9' ); ?>><?php esc_html_e( 'Panorámica 16:9', 'cartera-proyectos' ); ?></option>
									<option value="4/3" <?php selected( $settings['portada_proporcion'], '4/3' ); ?>><?php esc_html_e( 'Clásica 4:3', 'cartera-proyectos' ); ?></option>
									<option value="1/1" <?php selected( $settings['portada_proporcion'], '1/1' ); ?>><?php esc_html_e( 'Cuadrada 1:1', 'cartera-proyectos' ); ?></option>
									<option value="3/4" <?php selected( $settings['portada_proporcion'], '3/4' ); ?>><?php esc_html_e( 'Vertical 3:4', 'cartera-proyectos' ); ?></option>
									<option value="custom" <?php selected( $settings['portada_proporcion'], 'custom' ); ?>><?php esc_html_e( 'Altura fija personalizada (px)', 'cartera-proyectos' ); ?></option>
									<option value="auto" <?php selected( $settings['portada_proporcion'], 'auto' ); ?>><?php esc_html_e( 'Automático (tamaño natural)', 'cartera-proyectos' ); ?></option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_portada_altura"><?php esc_html_e( 'Altura fija (px)', 'cartera-proyectos' ); ?></label>
								<input type="number" id="cdp_portada_altura" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[portada_altura]" min="100" max="600" value="<?php echo esc_attr( (string) $settings['portada_altura'] ); ?>" class="cdp-input" />
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_portada_ajuste"><?php esc_html_e( 'Ajuste de imagen', 'cartera-proyectos' ); ?></label>
								<select id="cdp_portada_ajuste" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[portada_ajuste]" class="cdp-input">
									<option value="cover" <?php selected( $settings['portada_ajuste'], 'cover' ); ?>><?php esc_html_e( 'Cubrir sin vacíos (cover)', 'cartera-proyectos' ); ?></option>
									<option value="contain" <?php selected( $settings['portada_ajuste'], 'contain' ); ?>><?php esc_html_e( 'Mostrar completa (contain)', 'cartera-proyectos' ); ?></option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_portada_posicion_vertical"><?php esc_html_e( 'Imagen vertical (alta)', 'cartera-proyectos' ); ?></label>
								<select id="cdp_portada_posicion_vertical" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[portada_posicion_vertical]" class="cdp-input">
									<option value="left" <?php selected( $settings['portada_posicion_vertical'], 'left' ); ?>><?php esc_html_e( 'Izquierda · Info derecha', 'cartera-proyectos' ); ?></option>
									<option value="right" <?php selected( $settings['portada_posicion_vertical'], 'right' ); ?>><?php esc_html_e( 'Derecha · Info izquierda', 'cartera-proyectos' ); ?></option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_portada_fondo"><?php esc_html_e( 'Color de Fondo de Portada', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_portada_fondo" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[portada_fondo]" value="<?php echo esc_attr( (string) $settings['portada_fondo'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['portada_fondo'] ); ?></code>
								</div>
							</div>
						</div>
					</div>

					<?php
					$lineas_terms = get_terms(
						array(
							'taxonomy'   => 'cdp_linea_accion',
							'hide_empty' => false,
							'orderby'    => 'name',
							'order'      => 'ASC',
						)
					);
					if ( ! is_wp_error( $lineas_terms ) && ! empty( $lineas_terms ) ) :
						?>
						<div class="cdp-compact-section">
							<h3><?php esc_html_e( 'Colores por Línea de Acción', 'cartera-proyectos' ); ?></h3>
							<div class="cdp-settings-grid cdp-settings-grid--4">
								<?php foreach ( $lineas_terms as $linea_term ) : ?>
									<?php $term_color = CDP_Plugin::get_linea_color( $linea_term ); ?>
									<div class="cdp-setting-item">
										<label for="cdp_linea_color_<?php echo esc_attr( (string) $linea_term->term_id ); ?>"><?php echo esc_html( $linea_term->name ); ?></label>
										<div class="cdp-color-row">
											<input
												type="color"
												id="cdp_linea_color_<?php echo esc_attr( (string) $linea_term->term_id ); ?>"
												name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[linea_colores][<?php echo esc_attr( (string) $linea_term->term_id ); ?>]"
												value="<?php echo esc_attr( $term_color ); ?>"
											/>
											<code><?php echo esc_html( strtoupper( $term_color ) ); ?></code>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<!-- PESTAÑA 2: TÍTULOS Y BOTONES -->
				<div class="cdp-stab-panel" role="tabpanel" data-cdp-spanel="botones">
					<div class="cdp-compact-section">
						<h3><?php esc_html_e( 'Títulos de Proyectos (Tarjetas y Popup)', 'cartera-proyectos' ); ?></h3>
						<div class="cdp-settings-grid cdp-settings-grid--4">
							<div class="cdp-setting-item">
								<label for="cdp_titulo_tamano"><?php esc_html_e( 'Tamaño (px)', 'cartera-proyectos' ); ?></label>
								<input type="number" id="cdp_titulo_tamano" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[titulo_tamano]" min="12" max="40" value="<?php echo esc_attr( (string) $settings['titulo_tamano'] ); ?>" class="cdp-input" />
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_titulo_peso"><?php esc_html_e( 'Grosor', 'cartera-proyectos' ); ?></label>
								<select id="cdp_titulo_peso" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[titulo_peso]" class="cdp-input">
									<option value="400" <?php selected( $settings['titulo_peso'], '400' ); ?>>400 (Normal)</option>
									<option value="500" <?php selected( $settings['titulo_peso'], '500' ); ?>>500 (Medium)</option>
									<option value="600" <?php selected( $settings['titulo_peso'], '600' ); ?>>600 (SemiBold)</option>
									<option value="700" <?php selected( $settings['titulo_peso'], '700' ); ?>>700 (Bold)</option>
									<option value="800" <?php selected( $settings['titulo_peso'], '800' ); ?>>800 (ExtraBold)</option>
									<option value="900" <?php selected( $settings['titulo_peso'], '900' ); ?>>900 (Black)</option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_titulo_color"><?php esc_html_e( 'Color base', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_titulo_color" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[titulo_color]" value="<?php echo esc_attr( (string) $settings['titulo_color'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['titulo_color'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_titulo_hover"><?php esc_html_e( 'Color Hover', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_titulo_hover" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[titulo_hover]" value="<?php echo esc_attr( (string) $settings['titulo_hover'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['titulo_hover'] ); ?></code>
								</div>
							</div>
						</div>
					</div>

					<div class="cdp-compact-section">
						<h3><?php esc_html_e( 'Botón de la Tarjeta (Por defecto: VISTA RÁPIDA)', 'cartera-proyectos' ); ?></h3>
						<div class="cdp-settings-grid cdp-settings-grid--3">
							<div class="cdp-setting-item">
								<label for="cdp_card_btn_texto"><?php esc_html_e( 'Texto', 'cartera-proyectos' ); ?></label>
								<input type="text" id="cdp_card_btn_texto" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[card_btn_texto]" value="<?php echo esc_attr( (string) $settings['card_btn_texto'] ); ?>" class="cdp-input" />
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_card_btn_tamano"><?php esc_html_e( 'Tamaño', 'cartera-proyectos' ); ?></label>
								<select id="cdp_card_btn_tamano" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[card_btn_tamano]" class="cdp-input">
									<option value="sm" <?php selected( $settings['card_btn_tamano'], 'sm' ); ?>><?php esc_html_e( 'Pequeño', 'cartera-proyectos' ); ?></option>
									<option value="md" <?php selected( $settings['card_btn_tamano'], 'md' ); ?>><?php esc_html_e( 'Mediano', 'cartera-proyectos' ); ?></option>
									<option value="lg" <?php selected( $settings['card_btn_tamano'], 'lg' ); ?>><?php esc_html_e( 'Grande', 'cartera-proyectos' ); ?></option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_card_btn_bg"><?php esc_html_e( 'Fondo', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_card_btn_bg" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[card_btn_bg]" value="<?php echo esc_attr( (string) $settings['card_btn_bg'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['card_btn_bg'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_card_btn_hover_bg"><?php esc_html_e( 'Fondo Hover', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_card_btn_hover_bg" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[card_btn_hover_bg]" value="<?php echo esc_attr( (string) $settings['card_btn_hover_bg'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['card_btn_hover_bg'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_card_btn_color"><?php esc_html_e( 'Color Texto', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_card_btn_color" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[card_btn_color]" value="<?php echo esc_attr( (string) $settings['card_btn_color'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['card_btn_color'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_card_btn_icono_color"><?php esc_html_e( 'Color Ícono', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_card_btn_icono_color" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[card_btn_icono_color]" value="<?php echo esc_attr( (string) $settings['card_btn_icono_color'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['card_btn_icono_color'] ); ?></code>
								</div>
							</div>
						</div>
						<div class="cdp-setting-item cdp-setting-item--full">
							<label><?php esc_html_e( 'Ícono de Tarjeta (Lucide Open Source)', 'cartera-proyectos' ); ?></label>
							<?php $this->render_visual_icon_picker( CDP_OPTION_SETTINGS . '[card_btn_icono]', (string) $settings['card_btn_icono'], $lucide_icons ); ?>
						</div>
					</div>
				</div>

				<!-- PESTAÑA 3: POPUP DE PROYECTOS (CONFIGURACIÓN EXCLUSIVA) -->
				<div class="cdp-stab-panel" role="tabpanel" data-cdp-spanel="popup">
					<div class="cdp-compact-section">
						<h3><?php esc_html_e( 'Portada y Elementos del Popup', 'cartera-proyectos' ); ?></h3>
						<div class="cdp-settings-grid cdp-settings-grid--4">
							<div class="cdp-setting-item">
								<label for="cdp_popup_portada_proporcion"><?php esc_html_e( 'Tamaño / Proporción Portada', 'cartera-proyectos' ); ?></label>
								<select id="cdp_popup_portada_proporcion" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[popup_portada_proporcion]" class="cdp-input">
									<option value="16/10" <?php selected( $settings['popup_portada_proporcion'], '16/10' ); ?>>Estándar 16:10</option>
									<option value="16/9" <?php selected( $settings['popup_portada_proporcion'], '16/9' ); ?>>Panorámica 16:9</option>
									<option value="4/3" <?php selected( $settings['popup_portada_proporcion'], '4/3' ); ?>>Clásica 4:3</option>
									<option value="1/1" <?php selected( $settings['popup_portada_proporcion'], '1/1' ); ?>>Cuadrada 1:1</option>
									<option value="3/4" <?php selected( $settings['popup_portada_proporcion'], '3/4' ); ?>>Vertical 3:4</option>
									<option value="custom" <?php selected( $settings['popup_portada_proporcion'], 'custom' ); ?>>Altura fija (px)</option>
									<option value="auto" <?php selected( $settings['popup_portada_proporcion'], 'auto' ); ?>>Automático</option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_popup_portada_altura"><?php esc_html_e( 'Altura fija Portada (px)', 'cartera-proyectos' ); ?></label>
								<input type="number" id="cdp_popup_portada_altura" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[popup_portada_altura]" min="120" max="640" value="<?php echo esc_attr( (string) $settings['popup_portada_altura'] ); ?>" class="cdp-input" />
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_popup_portada_ajuste"><?php esc_html_e( 'Ajuste de Portada', 'cartera-proyectos' ); ?></label>
								<select id="cdp_popup_portada_ajuste" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[popup_portada_ajuste]" class="cdp-input">
									<option value="cover" <?php selected( $settings['popup_portada_ajuste'], 'cover' ); ?>>Cubrir (cover)</option>
									<option value="contain" <?php selected( $settings['popup_portada_ajuste'], 'contain' ); ?>>Completa (contain)</option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_logo_altura_popup"><?php esc_html_e( 'Altura Logos Aliados (px)', 'cartera-proyectos' ); ?></label>
								<input type="number" id="cdp_logo_altura_popup" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[logo_altura_popup]" min="20" max="120" value="<?php echo esc_attr( (string) $settings['logo_altura_popup'] ); ?>" class="cdp-input" />
							</div>
						</div>
					</div>

					<div class="cdp-compact-section">
						<h3><?php esc_html_e( 'Tipografía del Popup (Título, Subtítulos y Texto)', 'cartera-proyectos' ); ?></h3>
						<div class="cdp-settings-grid cdp-settings-grid--4">
							<div class="cdp-setting-item">
								<label for="cdp_popup_titulo_tamano"><?php esc_html_e( 'Tamaño Título (px)', 'cartera-proyectos' ); ?></label>
								<input type="number" id="cdp_popup_titulo_tamano" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[popup_titulo_tamano]" min="14" max="42" value="<?php echo esc_attr( (string) $settings['popup_titulo_tamano'] ); ?>" class="cdp-input" />
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_popup_titulo_peso"><?php esc_html_e( 'Grosor Título', 'cartera-proyectos' ); ?></label>
								<select id="cdp_popup_titulo_peso" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[popup_titulo_peso]" class="cdp-input">
									<option value="400" <?php selected( $settings['popup_titulo_peso'], '400' ); ?>>400 (Normal)</option>
									<option value="500" <?php selected( $settings['popup_titulo_peso'], '500' ); ?>>500 (Medium)</option>
									<option value="600" <?php selected( $settings['popup_titulo_peso'], '600' ); ?>>600 (SemiBold)</option>
									<option value="700" <?php selected( $settings['popup_titulo_peso'], '700' ); ?>>700 (Bold)</option>
									<option value="800" <?php selected( $settings['popup_titulo_peso'], '800' ); ?>>800 (ExtraBold)</option>
									<option value="900" <?php selected( $settings['popup_titulo_peso'], '900' ); ?>>900 (Black)</option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_popup_titulo_color"><?php esc_html_e( 'Color Título', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_popup_titulo_color" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[popup_titulo_color]" value="<?php echo esc_attr( (string) $settings['popup_titulo_color'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['popup_titulo_color'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_popup_subtitulo_tamano"><?php esc_html_e( 'Tamaño Subtítulos (px)', 'cartera-proyectos' ); ?></label>
								<input type="number" id="cdp_popup_subtitulo_tamano" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[popup_subtitulo_tamano]" min="11" max="28" value="<?php echo esc_attr( (string) $settings['popup_subtitulo_tamano'] ); ?>" class="cdp-input" />
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_popup_subtitulo_peso"><?php esc_html_e( 'Grosor Subtítulos (ODS, etc.)', 'cartera-proyectos' ); ?></label>
								<select id="cdp_popup_subtitulo_peso" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[popup_subtitulo_peso]" class="cdp-input">
									<option value="400" <?php selected( $settings['popup_subtitulo_peso'], '400' ); ?>>400 (Normal · defecto)</option>
									<option value="500" <?php selected( $settings['popup_subtitulo_peso'], '500' ); ?>>500 (Medium)</option>
									<option value="600" <?php selected( $settings['popup_subtitulo_peso'], '600' ); ?>>600 (SemiBold)</option>
									<option value="700" <?php selected( $settings['popup_subtitulo_peso'], '700' ); ?>>700 (Bold)</option>
									<option value="800" <?php selected( $settings['popup_subtitulo_peso'], '800' ); ?>>800 (ExtraBold)</option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_popup_subtitulo_color"><?php esc_html_e( 'Color Subtítulos', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_popup_subtitulo_color" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[popup_subtitulo_color]" value="<?php echo esc_attr( (string) $settings['popup_subtitulo_color'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['popup_subtitulo_color'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_popup_texto_tamano"><?php esc_html_e( 'Tamaño Descripción (px)', 'cartera-proyectos' ); ?></label>
								<input type="number" id="cdp_popup_texto_tamano" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[popup_texto_tamano]" min="12" max="24" value="<?php echo esc_attr( (string) $settings['popup_texto_tamano'] ); ?>" class="cdp-input" />
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_popup_texto_color"><?php esc_html_e( 'Color Descripción', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_popup_texto_color" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[popup_texto_color]" value="<?php echo esc_attr( (string) $settings['popup_texto_color'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['popup_texto_color'] ); ?></code>
								</div>
							</div>
						</div>
					</div>

					<div class="cdp-compact-section">
						<h3><?php esc_html_e( 'Botón VER MÁS del Popup (Modal)', 'cartera-proyectos' ); ?></h3>
						<div class="cdp-settings-grid cdp-settings-grid--3">
							<div class="cdp-setting-item">
								<label for="cdp_modal_btn_texto"><?php esc_html_e( 'Texto', 'cartera-proyectos' ); ?></label>
								<input type="text" id="cdp_modal_btn_texto" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[modal_btn_texto]" value="<?php echo esc_attr( (string) $settings['modal_btn_texto'] ); ?>" class="cdp-input" />
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_modal_btn_tamano"><?php esc_html_e( 'Tamaño', 'cartera-proyectos' ); ?></label>
								<select id="cdp_modal_btn_tamano" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[modal_btn_tamano]" class="cdp-input">
									<option value="sm" <?php selected( $settings['modal_btn_tamano'], 'sm' ); ?>><?php esc_html_e( 'Pequeño', 'cartera-proyectos' ); ?></option>
									<option value="md" <?php selected( $settings['modal_btn_tamano'], 'md' ); ?>><?php esc_html_e( 'Mediano', 'cartera-proyectos' ); ?></option>
									<option value="lg" <?php selected( $settings['modal_btn_tamano'], 'lg' ); ?>><?php esc_html_e( 'Grande', 'cartera-proyectos' ); ?></option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_modal_btn_peso"><?php esc_html_e( 'Grosor de Fuente', 'cartera-proyectos' ); ?></label>
								<select id="cdp_modal_btn_peso" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[modal_btn_peso]" class="cdp-input">
									<option value="400" <?php selected( $settings['modal_btn_peso'], '400' ); ?>>400 (Normal)</option>
									<option value="500" <?php selected( $settings['modal_btn_peso'], '500' ); ?>>500 (Medium)</option>
									<option value="600" <?php selected( $settings['modal_btn_peso'], '600' ); ?>>600 (SemiBold)</option>
									<option value="700" <?php selected( $settings['modal_btn_peso'], '700' ); ?>>700 (Bold)</option>
									<option value="800" <?php selected( $settings['modal_btn_peso'], '800' ); ?>>800 (ExtraBold)</option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_modal_btn_target"><?php esc_html_e( 'Abrir enlace en (Target)', 'cartera-proyectos' ); ?></label>
								<select id="cdp_modal_btn_target" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[modal_btn_target]" class="cdp-input">
									<option value="_blank" <?php selected( $settings['modal_btn_target'] ?? '_blank', '_blank' ); ?>><?php esc_html_e( 'Nueva pestaña (_blank)', 'cartera-proyectos' ); ?></option>
									<option value="_self" <?php selected( $settings['modal_btn_target'] ?? '_blank', '_self' ); ?>><?php esc_html_e( 'Misma pestaña (_self)', 'cartera-proyectos' ); ?></option>
								</select>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_modal_btn_bg"><?php esc_html_e( 'Fondo', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_modal_btn_bg" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[modal_btn_bg]" value="<?php echo esc_attr( (string) $settings['modal_btn_bg'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['modal_btn_bg'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_modal_btn_color"><?php esc_html_e( 'Color Texto', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_modal_btn_color" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[modal_btn_color]" value="<?php echo esc_attr( (string) $settings['modal_btn_color'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['modal_btn_color'] ); ?></code>
								</div>
							</div>

							<div class="cdp-setting-item">
								<label for="cdp_modal_btn_icono_color"><?php esc_html_e( 'Color Ícono', 'cartera-proyectos' ); ?></label>
								<div class="cdp-color-row">
									<input type="color" id="cdp_modal_btn_icono_color" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[modal_btn_icono_color]" value="<?php echo esc_attr( (string) $settings['modal_btn_icono_color'] ); ?>" />
									<code><?php echo esc_html( (string) $settings['modal_btn_icono_color'] ); ?></code>
								</div>
							</div>
						</div>
						<div class="cdp-setting-item cdp-setting-item--full">
							<label><?php esc_html_e( 'Ícono del Popup (Lucide Open Source)', 'cartera-proyectos' ); ?></label>
							<?php $this->render_visual_icon_picker( CDP_OPTION_SETTINGS . '[modal_btn_icono]', (string) $settings['modal_btn_icono'], $lucide_icons ); ?>
						</div>
					</div>
				</div>

				<!-- PESTAÑA 3: ÍCONOS ODS -->
				<div class="cdp-stab-panel" role="tabpanel" data-cdp-spanel="ods">
					<div class="cdp-compact-section">
						<h3><?php esc_html_e( 'Tamaños y Subida Manual de los 17 ODS (SVG, PNG, JPG, WEBP)', 'cartera-proyectos' ); ?></h3>
						<div class="cdp-settings-grid" style="margin-bottom:14px;">
							<div class="cdp-setting-item">
								<label for="cdp_ods_tamano_tarjeta"><?php esc_html_e( 'Tamaño en Tarjetas (px)', 'cartera-proyectos' ); ?></label>
								<input type="number" id="cdp_ods_tamano_tarjeta" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[ods_tamano_tarjeta]" min="20" max="72" value="<?php echo esc_attr( (string) $settings['ods_tamano_tarjeta'] ); ?>" class="cdp-input" />
							</div>
							<div class="cdp-setting-item">
								<label for="cdp_ods_tamano_popup"><?php esc_html_e( 'Tamaño en Popup (px)', 'cartera-proyectos' ); ?></label>
								<input type="number" id="cdp_ods_tamano_popup" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[ods_tamano_popup]" min="28" max="100" value="<?php echo esc_attr( (string) $settings['ods_tamano_popup'] ); ?>" class="cdp-input" />
							</div>
						</div>

						<div class="cdp-ods-icons-manager cdp-ods-icons-manager--3">
							<?php foreach ( $ods_catalog as $ods_num => $ods ) : ?>
								<?php $icon_url = ! empty( $ods_icons[ $ods_num ] ) ? (string) $ods_icons[ $ods_num ] : ''; ?>
								<div class="cdp-ods-icon-row" data-cdp-ods-uploader>
									<div class="cdp-ods-icon-preview" style="--cdp-ods-color: <?php echo esc_attr( $ods['color'] ); ?>;" data-cdp-ods-preview>
										<?php if ( '' !== $icon_url ) : ?>
											<img src="<?php echo esc_url( $icon_url ); ?>" alt="<?php echo esc_attr( 'ODS ' . $ods_num ); ?>" />
										<?php else : ?>
											<span><?php echo esc_html( (string) $ods_num ); ?></span>
										<?php endif; ?>
									</div>
									<div class="cdp-ods-icon-info">
										<strong><?php echo esc_html( sprintf( 'ODS %d: %s', $ods_num, $ods['nombre'] ) ); ?></strong>
										<input type="hidden" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[ods_icons][<?php echo esc_attr( (string) $ods_num ); ?>]" value="<?php echo esc_url( $icon_url ); ?>" data-cdp-ods-input data-ods-num="<?php echo esc_attr( (string) $ods_num ); ?>" />
										<div class="cdp-ods-icon-actions">
											<button type="button" class="button button-small" data-cdp-ods-upload><?php esc_html_e( 'Subir', 'cartera-proyectos' ); ?></button>
											<button type="button" class="button button-small button-link-delete" data-cdp-ods-remove <?php echo '' === $icon_url ? 'hidden' : ''; ?>><?php esc_html_e( 'Quitar', 'cartera-proyectos' ); ?></button>
										</div>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</div>

				<!-- PESTAÑA 4: SEGURIDAD Y DATOS -->
				<div class="cdp-stab-panel" role="tabpanel" data-cdp-spanel="seguridad">
					<div class="cdp-compact-section">
						<h3><?php esc_html_e( 'Estado de Blindaje y Seguridad', 'cartera-proyectos' ); ?></h3>
						<ul class="cdp-security-list">
							<li>
								<span class="cdp-status-dot <?php echo $htaccess_active ? 'is-ok' : 'is-warn'; ?>"></span>
								<div>
									<strong><?php esc_html_e( 'Protección .htaccess interna', 'cartera-proyectos' ); ?></strong>
									<p><?php echo $htaccess_active ? esc_html__( 'Activo: listado de directorios y acceso directo a PHP bloqueados.', 'cartera-proyectos' ) : esc_html__( 'No detectado (Nginx o sin permisos de escritura; index.php y ABSPATH siguen activos).', 'cartera-proyectos' ); ?></p>
								</div>
							</li>
							<li>
								<span class="cdp-status-dot is-ok"></span>
								<div>
									<strong><?php esc_html_e( 'Nonces, Capacidades y Anti-DoS', 'cartera-proyectos' ); ?></strong>
									<p><?php esc_html_e( 'Verificación estricta en Meta Boxes, sanitización SVG y endpoints AJAX con tope de consulta.', 'cartera-proyectos' ); ?></p>
								</div>
							</li>
							<li>
								<span class="cdp-status-dot <?php echo $file_edit_disabled ? 'is-ok' : 'is-warn'; ?>"></span>
								<div>
									<strong><?php esc_html_e( 'Editor de archivos WP (DISALLOW_FILE_EDIT)', 'cartera-proyectos' ); ?></strong>
									<p><?php echo $file_edit_disabled ? esc_html__( 'Deshabilitado correctamente en wp-config.php.', 'cartera-proyectos' ) : esc_html__( 'Recomendado activar DISALLOW_FILE_EDIT en wp-config.php para producción.', 'cartera-proyectos' ); ?></p>
								</div>
							</li>
						</ul>
					</div>

					<div class="cdp-compact-section">
						<h3><?php esc_html_e( 'Limpieza al Desinstalar', 'cartera-proyectos' ); ?></h3>
						<label class="cdp-checkbox-row">
							<input type="checkbox" name="<?php echo esc_attr( CDP_OPTION_SETTINGS ); ?>[eliminar_datos_al_desinstalar]" value="1" <?php checked( ! empty( $settings['eliminar_datos_al_desinstalar'] ) ); ?> />
							<span>
								<strong><?php esc_html_e( 'Eliminar permanentemente todos los proyectos, taxonomías y ajustes al borrar el plugin.', 'cartera-proyectos' ); ?></strong><br />
								<small><?php esc_html_e( 'Mantén desmarcada esta opción si deseas conservar tus proyectos ante una reinstalación.', 'cartera-proyectos' ); ?></small>
							</span>
						</label>
					</div>
				</div>

				<div class="cdp-settings-footer">
					<span class="cdp-settings-footer__hint"><?php esc_html_e( 'Los cambios de todas las pestañas se guardan con un solo clic.', 'cartera-proyectos' ); ?></span>
					<?php submit_button( __( 'Guardar Ajustes', 'cartera-proyectos' ), 'primary', 'submit', false ); ?>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Renderiza un selector gráfico interactivo de íconos Lucide (open source).
	 *
	 * @param string                                          $input_name Nombre del campo radio.
	 * @param string                                          $selected   Clave de ícono seleccionada.
	 * @param array<string, array{label: string, svg: string}> $icons      Catálogo de íconos Lucide.
	 * @return void
	 */
	private function render_visual_icon_picker( string $input_name, string $selected, array $icons ): void {
		?>
		<div class="cdp-icon-picker-grid" data-cdp-icon-picker>
			<?php foreach ( $icons as $icon_key => $icon_data ) : ?>
				<?php $is_active = ( $selected === $icon_key ); ?>
				<label class="cdp-icon-option <?php echo $is_active ? 'is-selected' : ''; ?>" title="<?php echo esc_attr( $icon_data['label'] ); ?>">
					<input
						type="radio"
						name="<?php echo esc_attr( $input_name ); ?>"
						value="<?php echo esc_attr( $icon_key ); ?>"
						<?php checked( $is_active ); ?>
					/>
					<span class="cdp-icon-option__glyph">
						<?php
						if ( '' !== $icon_data['svg'] ) {
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG estático de catálogo Lucide interno.
							echo $icon_data['svg'];
						} else {
							echo '<span class="cdp-icon-option__none">&Oslash;</span>';
						}
						?>
					</span>
					<span class="cdp-icon-option__label"><?php echo esc_html( $icon_data['label'] ); ?></span>
				</label>
			<?php endforeach; ?>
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

		$shortcode_sample = '[cartera_proyectos]';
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
