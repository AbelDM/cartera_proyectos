<?php
/**
 * Renderizado del shortcode [cartera_proyectos], barra de filtros, tarjetas y modal.
 *
 * @package CarteraProyectos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase CDP_Shortcode.
 */
class CDP_Shortcode {

	/**
	 * Bandera para asegurar que el modal accesible se imprima una sola vez por página.
	 *
	 * @var bool
	 */
	private static bool $modal_rendered = false;

	/**
	 * Bandera para evitar encolar/inyectar estilos inline duplicados en una misma carga.
	 *
	 * @var bool
	 */
	private static bool $assets_enqueued = false;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_shortcode( 'cartera_proyectos', array( $this, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ) );
	}

	/**
	 * Registra (sin encolar todavía) los assets frontend para carga condicional ligera.
	 *
	 * @return void
	 */
	public function register_frontend_assets(): void {
		wp_register_style(
			'cdp-frontend-css',
			CDP_PLUGIN_URL . 'assets/css/cdp-frontend.css',
			array(),
			CDP_VERSION
		);

		wp_register_script(
			'cdp-frontend-js',
			CDP_PLUGIN_URL . 'assets/js/cdp-frontend.js',
			array(),
			CDP_VERSION,
			true
		);
	}

	/**
	 * Encola los assets frontend e inyecta las variables CSS configuradas en Ajustes.
	 * Reutilizable desde [cartera_proyectos] y [cartera_proyectos_slider] (WPBakery).
	 *
	 * @return void
	 */
	public static function ensure_frontend_assets(): void {
		if ( self::$assets_enqueued ) {
			return;
		}
		self::$assets_enqueued = true;

		$settings = CDP_Plugin::get_settings();

		wp_enqueue_style( 'cdp-frontend-css' );

		$cover_mode   = (string) $settings['portada_proporcion'];
		$cover_aspect = in_array( $cover_mode, array( '16/10', '16/9', '4/3', '1/1', '3/4' ), true ) ? $cover_mode : 'auto';
		$cover_height = 'custom' === $cover_mode ? ( (int) $settings['portada_altura'] ) . 'px' : 'auto';

		$popup_cover_mode   = (string) ( $settings['popup_portada_proporcion'] ?? '16/10' );
		$popup_cover_aspect = in_array( $popup_cover_mode, array( '16/10', '16/9', '4/3', '1/1', '3/4' ), true ) ? $popup_cover_mode : 'auto';
		$popup_cover_height = 'custom' === $popup_cover_mode ? ( (int) ( $settings['popup_portada_altura'] ?? 280 ) ) . 'px' : 'auto';

		$custom_css = sprintf(
			':root { --cdp-primary: %1$s; --cdp-accent: %2$s; --cdp-bg: %3$s; --cdp-radius: %4$dpx; --cdp-title-size: %5$dpx; --cdp-title-weight: %6$s; --cdp-title-color: %7$s; --cdp-title-hover: %8$s; --cdp-cover-aspect: %9$s; --cdp-cover-height: %10$s; --cdp-cover-fit: %11$s; --cdp-cover-bg: %12$s; --cdp-ods-card-size: %13$dpx; --cdp-ods-modal-size: %14$dpx; --cdp-modal-logo-height: %15$dpx; --cdp-card-btn-bg: %16$s; --cdp-card-btn-hover-bg: %17$s; --cdp-card-btn-color: %18$s; --cdp-card-btn-icon-color: %19$s; --cdp-modal-btn-bg: %20$s; --cdp-modal-btn-color: %21$s; --cdp-modal-btn-icon-color: %22$s; --cdp-modal-btn-weight: %23$s; --cdp-popup-cover-aspect: %24$s; --cdp-popup-cover-height: %25$s; --cdp-popup-cover-fit: %26$s; --cdp-popup-title-size: %27$dpx; --cdp-popup-title-weight: %28$s; --cdp-popup-title-color: %29$s; --cdp-popup-subtitle-size: %30$dpx; --cdp-popup-subtitle-weight: %31$s; --cdp-popup-subtitle-color: %32$s; --cdp-popup-text-size: %33$dpx; --cdp-popup-text-color: %34$s; }',
			esc_attr( (string) $settings['color_primario'] ),
			esc_attr( (string) $settings['color_acento'] ),
			esc_attr( (string) $settings['color_fondo'] ),
			(int) $settings['radio_bordes'],
			(int) $settings['titulo_tamano'],
			esc_attr( (string) $settings['titulo_peso'] ),
			esc_attr( (string) $settings['titulo_color'] ),
			esc_attr( (string) $settings['titulo_hover'] ),
			esc_attr( $cover_aspect ),
			esc_attr( $cover_height ),
			esc_attr( (string) $settings['portada_ajuste'] ),
			esc_attr( (string) $settings['portada_fondo'] ),
			(int) $settings['ods_tamano_tarjeta'],
			(int) $settings['ods_tamano_popup'],
			(int) $settings['logo_altura_popup'],
			esc_attr( (string) $settings['card_btn_bg'] ),
			esc_attr( (string) $settings['card_btn_hover_bg'] ),
			esc_attr( (string) $settings['card_btn_color'] ),
			esc_attr( (string) $settings['card_btn_icono_color'] ),
			esc_attr( (string) $settings['modal_btn_bg'] ),
			esc_attr( (string) $settings['modal_btn_color'] ),
			esc_attr( (string) $settings['modal_btn_icono_color'] ),
			esc_attr( (string) ( $settings['modal_btn_peso'] ?? '400' ) ),
			esc_attr( $popup_cover_aspect ),
			esc_attr( $popup_cover_height ),
			esc_attr( (string) ( $settings['popup_portada_ajuste'] ?? 'cover' ) ),
			(int) ( $settings['popup_titulo_tamano'] ?? 22 ),
			esc_attr( (string) ( $settings['popup_titulo_peso'] ?? '700' ) ),
			esc_attr( (string) ( $settings['popup_titulo_color'] ?? '#0F172A' ) ),
			(int) ( $settings['popup_subtitulo_tamano'] ?? 15 ),
			esc_attr( (string) ( $settings['popup_subtitulo_peso'] ?? '400' ) ),
			esc_attr( (string) ( $settings['popup_subtitulo_color'] ?? '#0F4C5C' ) ),
			(int) ( $settings['popup_texto_tamano'] ?? 15 ),
			esc_attr( (string) ( $settings['popup_texto_color'] ?? '#334155' ) )
		);
		wp_add_inline_style( 'cdp-frontend-css', $custom_css );

		wp_enqueue_script( 'cdp-frontend-js' );

		$lucide_map = array();
		foreach ( CDP_Plugin::get_lucide_icons() as $key => $icon_data ) {
			$lucide_map[ $key ] = $icon_data['svg'];
		}

		$ods_icons_saved = is_array( $settings['ods_icons'] ?? null ) ? $settings['ods_icons'] : array();
		$ods_catalog_js  = CDP_Metaboxes::get_ods_catalog();
		foreach ( $ods_catalog_js as $ods_num => $ods_item ) {
			$ods_catalog_js[ $ods_num ]['icon'] = ! empty( $ods_icons_saved[ $ods_num ] )
				? esc_url_raw( (string) $ods_icons_saved[ $ods_num ] )
				: '';
		}

		wp_localize_script(
			'cdp-frontend-js',
			'cdpFrontendConfig',
			array(
				'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
				'nonce'            => wp_create_nonce( 'cdp_frontend_nonce' ),
				'portraitPosition' => (string) $settings['portada_posicion_vertical'],
				'lucideIcons'      => $lucide_map,
				'odsCatalog'       => $ods_catalog_js,
				'leaflet'          => array(
					'cssUrl' => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
					'jsUrl'  => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
				),
				'cardButton'       => array(
					'text' => (string) $settings['card_btn_texto'],
					'size' => (string) $settings['card_btn_tamano'],
					'icon' => (string) $settings['card_btn_icono'],
				),
				'modalButton'      => array(
					'text'      => (string) $settings['modal_btn_texto'],
					'size'      => (string) $settings['modal_btn_tamano'],
					'icon'      => (string) $settings['modal_btn_icono'],
					'iconColor' => (string) $settings['modal_btn_icono_color'],
					'target'    => in_array( (string) ( $settings['modal_btn_target'] ?? '_blank' ), array( '_blank', '_self' ), true )
						? (string) $settings['modal_btn_target']
						: '_blank',
				),
				'i18n'             => array(
					'loading'        => __( 'Cargando proyectos...', 'cartera-proyectos' ),
					'loadingDetail'  => __( 'Cargando ficha técnica...', 'cartera-proyectos' ),
					'loadingMap'     => __( 'Cargando mapa del Perú...', 'cartera-proyectos' ),
					'mapEmpty'       => __( 'No se encontraron proyectos para los filtros actuales.', 'cartera-proyectos' ),
					'mapSidebarHint' => __( 'Selecciona un proyecto para ver sus puntos de intervención en el mapa.', 'cartera-proyectos' ),
					'mapPlacesTitle' => __( 'Proyectos en el mapa', 'cartera-proyectos' ),
					'mapNoPoints'    => __( 'Este proyecto aún no tiene puntos de mapa asignados.', 'cartera-proyectos' ),
					'galleryTitle'   => __( 'Imágenes de Referencia', 'cartera-proyectos' ),
					'errorGeneric'   => __( 'No se pudo cargar la información. Inténtalo nuevamente.', 'cartera-proyectos' ),
					'emptyTitle'     => __( 'Sin resultados', 'cartera-proyectos' ),
					'emptyMessage'   => __( 'No encontramos proyectos que coincidan con los filtros seleccionados.', 'cartera-proyectos' ),
					'projectsFound'  => __( 'proyectos encontrados', 'cartera-proyectos' ),
					'projectFound'   => __( 'proyecto encontrado', 'cartera-proyectos' ),
					'visitExternal'  => (string) $settings['modal_btn_texto'],
					'closeModal'     => __( 'Cerrar ficha técnica', 'cartera-proyectos' ),
					'ejecutor'       => __( 'Ejecutor', 'cartera-proyectos' ),
					'ejecutores'     => __( 'Ejecutores', 'cartera-proyectos' ),
					'coEjecutor'     => __( 'Co-ejecutor', 'cartera-proyectos' ),
					'shareLabel'     => __( 'Compartir', 'cartera-proyectos' ),
					'shareCopied'    => __( '¡Enlace copiado!', 'cartera-proyectos' ),
					'viewsLabel'     => __( 'Vistas', 'cartera-proyectos' ),
					'apoyo'          => __( 'Con el apoyo de', 'cartera-proyectos' ),
					'auspicio'       => __( 'Con el auspicio de', 'cartera-proyectos' ),
					'periodo'        => __( 'Periodo', 'cartera-proyectos' ),
					'odsTitle'       => __( 'Objetivos de Desarrollo Sostenible (ODS) Vinculados', 'cartera-proyectos' ),
					'description'    => __( 'Descripción del Proyecto', 'cartera-proyectos' ),
				),
			)
		);
	}

	/**
	 * Renderiza el catálogo interactivo [cartera_proyectos].
	 *
	 * @param array<string, mixed>|string $atts Atributos del shortcode.
	 * @return string
	 */
	public function render_shortcode( mixed $atts = array() ): string {
		if ( ! is_array( $atts ) ) {
			$atts = array();
		}
		self::ensure_frontend_assets();

		$settings = CDP_Plugin::get_settings();

		$atts = shortcode_atts(
			array(
				'columnas'        => (string) ( $settings['columnas'] ?? 2 ),
				'mostrar_filtros' => (string) ( $settings['mostrar_filtros'] ?? 'si' ),
				'orden'           => (string) ( $settings['orden'] ?? 'DESC' ),
				'por_pagina'      => (string) $settings['por_pagina'],
				'linea'           => '',
				'lugar'           => '',
				'estado'          => '',
			),
			$atts,
			'cartera_proyectos'
		);

		$columnas        = in_array( (int) $atts['columnas'], array( 1, 2, 3, 4 ), true ) ? (int) $atts['columnas'] : 2;
		$mostrar_filtros = ! in_array( strtolower( (string) $atts['mostrar_filtros'] ), array( 'no', '0', 'false' ), true );
		$orden           = CDP_Security::sanitize_order( (string) $atts['orden'] );
		$por_pagina      = CDP_Security::sanitize_per_page( $atts['por_pagina'], (int) $settings['por_pagina'] );
		$linea_inicial   = sanitize_title( (string) $atts['linea'] );
		$lugar_inicial   = sanitize_title( (string) $atts['lugar'] );
		$estado_inicial  = '' !== $atts['estado'] ? CDP_Security::sanitize_estado( (string) $atts['estado'] ) : '';

		$query = self::build_projects_query(
			array(
				'linea'      => $linea_inicial,
				'lugar'      => $lugar_inicial,
				'estado'     => $estado_inicial,
				'busqueda'   => '',
				'orden'      => $orden,
				'pagina'     => 1,
				'por_pagina' => $por_pagina,
			)
		);

		$lineas = get_terms(
			array(
				'taxonomy'   => 'cdp_linea_accion',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		$lugares = get_terms(
			array(
				'taxonomy'   => 'cdp_lugar',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		$instance_id  = wp_unique_id( 'cdp-catalog-' );
		$cover_mode   = (string) $settings['portada_proporcion'];
		$cover_class  = 'auto' === $cover_mode ? 'cdp-cover-mode--auto' : ( 'custom' === $cover_mode ? 'cdp-cover-mode--custom' : 'cdp-cover-mode--ratio' );
		$portrait_pos = 'right' === (string) $settings['portada_posicion_vertical'] ? 'cdp-portrait-pos--right' : 'cdp-portrait-pos--left';

		ob_start();
		?>
		<section
			id="<?php echo esc_attr( $instance_id ); ?>"
			class="cdp-catalog <?php echo esc_attr( $cover_class . ' ' . $portrait_pos ); ?>"
			data-cdp-catalog
			data-orden="<?php echo esc_attr( $orden ); ?>"
			data-por-pagina="<?php echo esc_attr( (string) $por_pagina ); ?>"
			data-linea="<?php echo esc_attr( $linea_inicial ); ?>"
			data-lugar="<?php echo esc_attr( $lugar_inicial ); ?>"
			data-estado="<?php echo esc_attr( $estado_inicial ); ?>"
		>
			<?php if ( $mostrar_filtros ) : ?>
				<div class="cdp-filters" role="search" aria-label="<?php esc_attr_e( 'Filtros de Cartera de Proyectos', 'cartera-proyectos' ); ?>">
					<div class="cdp-filters-top">
						<!-- Píldoras de Líneas de Acción -->
						<div class="cdp-filter-pills-wrap">
							<span class="cdp-control-label"><?php esc_html_e( 'Filtrar por Líneas de acción', 'cartera-proyectos' ); ?></span>
							<div class="cdp-filter-pills" role="group" aria-label="<?php esc_attr_e( 'Filtrar por Líneas de acción', 'cartera-proyectos' ); ?>">
								<button
									type="button"
									class="cdp-pill <?php echo '' === $linea_inicial ? 'is-active' : ''; ?>"
									data-cdp-linea=""
									aria-pressed="<?php echo '' === $linea_inicial ? 'true' : 'false'; ?>"
								>
									<?php esc_html_e( 'Todas', 'cartera-proyectos' ); ?>
								</button>
								<?php if ( ! is_wp_error( $lineas ) && ! empty( $lineas ) ) : ?>
									<?php foreach ( $lineas as $linea ) : ?>
										<?php
										$is_active   = ( $linea_inicial === $linea->slug );
										$linea_color = CDP_Plugin::get_linea_color( $linea );
										?>
										<button
											type="button"
											class="cdp-pill <?php echo $is_active ? 'is-active' : ''; ?>"
											data-cdp-linea="<?php echo esc_attr( $linea->slug ); ?>"
											aria-pressed="<?php echo $is_active ? 'true' : 'false'; ?>"
											style="--cdp-pill-color: <?php echo esc_attr( $linea_color ); ?>;"
										>
											<span class="cdp-pill__dot" style="background-color: <?php echo esc_attr( $linea_color ); ?>;" aria-hidden="true"></span>
											<span><?php echo esc_html( $linea->name ); ?></span>
										</button>
									<?php endforeach; ?>
								<?php endif; ?>
							</div>
						</div>

						<!-- Selector de vista: Tarjetas vs Mapa del Perú -->
						<div class="cdp-view-switcher" role="group" aria-label="<?php esc_attr_e( 'Cambiar vista del catálogo', 'cartera-proyectos' ); ?>">
							<button type="button" class="cdp-view-btn is-active" data-cdp-view="cards" aria-pressed="true">
								<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
								<span><?php esc_html_e( 'Tarjetas', 'cartera-proyectos' ); ?></span>
							</button>
							<button type="button" class="cdp-view-btn" data-cdp-view="map" aria-pressed="false">
								<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.106 5.553a2 2 0 0 0 1.788 0l3.659-1.83A1 1 0 0 1 21 4.619v12.764a1 1 0 0 1-.553.894l-4.553 2.277a2 2 0 0 1-1.788 0l-4.212-2.106a2 2 0 0 0-1.788 0l-3.659 1.83A1 1 0 0 1 3 19.381V6.618a1 1 0 0 1 .553-.894l4.553-2.277a2 2 0 0 1 1.788 0z"/><path d="M15 5.764v15"/><path d="M9 3.236v15"/></svg>
								<span><?php esc_html_e( 'Ver proyectos en mapa', 'cartera-proyectos' ); ?></span>
							</button>
						</div>
					</div>

					<!-- Controles compactos: Lugar, Estado, Búsqueda y contador -->
					<div class="cdp-filter-controls">
						<div class="cdp-control-group">
							<label class="cdp-control-label" for="<?php echo esc_attr( $instance_id ); ?>-lugar">
								<?php esc_html_e( 'Lugar / Territorio', 'cartera-proyectos' ); ?>
							</label>
							<select id="<?php echo esc_attr( $instance_id ); ?>-lugar" class="cdp-select" data-cdp-lugar>
								<option value=""><?php esc_html_e( 'Todos los lugares', 'cartera-proyectos' ); ?></option>
								<?php
								if ( ! is_wp_error( $lugares ) && ! empty( $lugares ) ) {
									self::render_hierarchical_term_options( $lugares, $lugar_inicial );
								}
								?>
							</select>
						</div>

						<div class="cdp-control-group">
							<label class="cdp-control-label" for="<?php echo esc_attr( $instance_id ); ?>-estado">
								<?php esc_html_e( 'Estado', 'cartera-proyectos' ); ?>
							</label>
							<select id="<?php echo esc_attr( $instance_id ); ?>-estado" class="cdp-select" data-cdp-estado>
								<option value="" <?php selected( $estado_inicial, '' ); ?>><?php esc_html_e( 'Todos los estados', 'cartera-proyectos' ); ?></option>
								<option value="en_ejecucion" <?php selected( $estado_inicial, 'en_ejecucion' ); ?>><?php esc_html_e( 'En ejecución', 'cartera-proyectos' ); ?></option>
								<option value="finalizado" <?php selected( $estado_inicial, 'finalizado' ); ?>><?php esc_html_e( 'Finalizados', 'cartera-proyectos' ); ?></option>
							</select>
						</div>

						<div class="cdp-control-group cdp-control-group--search">
							<label class="cdp-control-label" for="<?php echo esc_attr( $instance_id ); ?>-busqueda">
								<?php esc_html_e( 'Buscar proyecto', 'cartera-proyectos' ); ?>
							</label>
							<input
								type="search"
								id="<?php echo esc_attr( $instance_id ); ?>-busqueda"
								class="cdp-search-input"
								placeholder="<?php esc_attr_e( 'Palabra clave...', 'cartera-proyectos' ); ?>"
								data-cdp-busqueda
							/>
						</div>

						<div class="cdp-filters-meta">
							<span class="cdp-results-count" data-cdp-count aria-live="polite">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %d: número de proyectos encontrados */
										_n( '%d proyecto', '%d proyectos', (int) $query->found_posts, 'cartera-proyectos' ),
										(int) $query->found_posts
									)
								);
								?>
							</span>
							<button type="button" class="cdp-reset-btn" data-cdp-reset hidden>
								<?php esc_html_e( 'Limpiar', 'cartera-proyectos' ); ?>
							</button>
						</div>
					</div>
				</div>
			<?php endif; ?>

			<!-- Contenedor de resultados con estado de carga -->
			<div class="cdp-grid-stage">
				<div class="cdp-loader" data-cdp-loader aria-hidden="true" hidden>
					<span class="cdp-spinner"></span>
					<span><?php esc_html_e( 'Actualizando proyectos...', 'cartera-proyectos' ); ?></span>
				</div>

				<div class="cdp-grid cdp-grid--cols-<?php echo esc_attr( (string) $columnas ); ?>" data-cdp-grid>
					<?php
					if ( $query->have_posts() ) {
						while ( $query->have_posts() ) {
							$query->the_post();
							$current_post = get_post();
							if ( $current_post instanceof WP_Post ) {
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- El HTML interno está completamente escapado en render_project_card().
								echo self::render_project_card( $current_post );
							}
						}
						wp_reset_postdata();
					} else {
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML escapado en render_empty_state().
						echo self::render_empty_state();
					}
					?>
				</div>
			</div>

			<!-- Vista Alternativa: Mapa Interactivo del Perú -->
			<div class="cdp-map-stage" data-cdp-map-stage hidden>
				<div class="cdp-map-layout">
					<div class="cdp-map-canvas-wrap">
						<div class="cdp-map-canvas" data-cdp-map-canvas aria-label="<?php esc_attr_e( 'Mapa interactivo de proyectos en el Perú', 'cartera-proyectos' ); ?>"></div>
					</div>
					<aside class="cdp-map-sidebar" data-cdp-map-sidebar>
						<div class="cdp-map-sidebar__empty"><?php esc_html_e( 'Cargando mapa del Perú...', 'cartera-proyectos' ); ?></div>
					</aside>
				</div>
			</div>

			<!-- Paginación AJAX -->
			<nav class="cdp-pagination" data-cdp-pagination aria-label="<?php esc_attr_e( 'Paginación de proyectos', 'cartera-proyectos' ); ?>">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML escapado en render_pagination().
				echo self::render_pagination( 1, (int) $query->max_num_pages );
				?>
			</nav>
		</section>
		<?php
		self::ensure_modal_shell();

		return (string) ob_get_clean();
	}

	/**
	 * Construye la consulta WP_Query segura para los proyectos.
	 *
	 * @param array<string, mixed> $args Parámetros de filtrado.
	 * @return WP_Query
	 */
	public static function build_projects_query( array $args ): WP_Query {
		$linea      = sanitize_title( (string) ( $args['linea'] ?? '' ) );
		$lugar      = sanitize_title( (string) ( $args['lugar'] ?? '' ) );
		$estado     = '' !== (string) ( $args['estado'] ?? '' ) ? CDP_Security::sanitize_estado( (string) $args['estado'] ) : '';
		$busqueda   = sanitize_text_field( (string) ( $args['busqueda'] ?? '' ) );
		$orden      = CDP_Security::sanitize_order( (string) ( $args['orden'] ?? 'DESC' ) );
		$pagina     = max( 1, absint( $args['pagina'] ?? 1 ) );
		$por_pagina = CDP_Security::sanitize_per_page( $args['por_pagina'] ?? 12 );

		$query_args = array(
			'post_type'      => 'cdp_proyecto',
			'post_status'    => 'publish',
			'posts_per_page' => $por_pagina,
			'paged'          => $pagina,
			'orderby'        => 'date',
			'order'          => $orden,
		);

		if ( '' !== $busqueda ) {
			$query_args['s'] = $busqueda;
		}

		$tax_query = array();
		if ( '' !== $linea ) {
			$tax_query[] = array(
				'taxonomy' => 'cdp_linea_accion',
				'field'    => 'slug',
				'terms'    => $linea,
			);
		}
		if ( '' !== $lugar ) {
			$tax_query[] = array(
				'taxonomy' => 'cdp_lugar',
				'field'    => 'slug',
				'terms'    => $lugar,
			);
		}
		if ( ! empty( $tax_query ) ) {
			$tax_query['relation']   = 'AND';
			$query_args['tax_query'] = $tax_query;
		}

		if ( '' !== $estado ) {
			// Evaluar el estado efectivo (incluye auto-finalizado por fecha de finalización pasada).
			$probe_args                   = $query_args;
			$probe_args['fields']         = 'ids';
			$probe_args['posts_per_page'] = -1;
			$probe_args['paged']          = 1;
			$probe_args['no_found_rows']  = true;

			$probe_ids    = get_posts( $probe_args );
			$matching_ids = array();

			foreach ( $probe_ids as $candidate_id ) {
				$cid        = absint( $candidate_id );
				$raw_estado = (string) get_post_meta( $cid, '_cdp_estado', true );
				$raw_fin    = (string) get_post_meta( $cid, '_cdp_anio_fin', true );
				if ( CDP_Security::resolve_effective_estado( $raw_estado, $raw_fin ) === $estado ) {
					$matching_ids[] = $cid;
				}
			}

			$query_args['post__in'] = ! empty( $matching_ids ) ? $matching_ids : array( 0 );
		}

		return new WP_Query( $query_args );
	}

	/**
	 * Renderiza el HTML de una tarjeta de proyecto.
	 *
	 * @param WP_Post $post Objeto post del proyecto.
	 * @return string
	 */
	public static function render_project_card( WP_Post $post ): string {
		$post_id   = $post->ID;
		$meta      = CDP_Metaboxes::get_project_meta( $post_id );
		$catalog   = CDP_Metaboxes::get_ods_catalog();
		$settings  = CDP_Plugin::get_settings();
		$ods_icons = is_array( $settings['ods_icons'] ?? null ) ? $settings['ods_icons'] : array();

		$lugares = get_the_terms( $post_id, 'cdp_lugar' );

		// Mostrar todos los lugares de intervención cuando hay 2 o más (taxonomía, puntos manuales o alcance nacional).
		$lugar_names = array();
		if ( ! is_wp_error( $lugares ) && ! empty( $lugares ) ) {
			foreach ( $lugares as $lugar_term ) {
				$lugar_names[] = $lugar_term->name;
			}
		} elseif ( ! empty( $meta['puntos_mapa'] ) && is_array( $meta['puntos_mapa'] ) ) {
			foreach ( $meta['puntos_mapa'] as $pt ) {
				if ( ! empty( $pt['nombre'] ) ) {
					$lugar_names[] = (string) $pt['nombre'];
				}
			}
		} elseif ( ! empty( $meta['alcance_nacional'] ) ) {
			$lugar_names[] = (string) ( $meta['pais_nombre'] ?? __( 'Perú', 'cartera-proyectos' ) );
		}
		$lugar_names = array_values( array_unique( $lugar_names ) );
		$lugar_label = implode( ', ', $lugar_names );

		$vistas      = absint( get_post_meta( $post_id, '_cdp_vistas', true ) );
		$compartidos = absint( get_post_meta( $post_id, '_cdp_compartidos', true ) );

		$is_finalizado = ( 'finalizado' === $meta['estado'] );
		$periodo       = CDP_Security::format_periodo( $meta['anio_inicio'], $meta['anio_fin'] );

		$excerpt = has_excerpt( $post_id )
			? get_the_excerpt( $post_id )
			: wp_trim_words( wp_strip_all_tags( (string) $post->post_content ), 24, '...' );

		$thumb_id    = get_post_thumbnail_id( $post_id );
		$thumb_url   = get_the_post_thumbnail_url( $post_id, 'large' );
		$is_portrait = false;
		if ( $thumb_id ) {
			$img_meta = wp_get_attachment_image_src( (int) $thumb_id, 'full' );
			if ( is_array( $img_meta ) && ! empty( $img_meta[1] ) && ! empty( $img_meta[2] ) && (int) $img_meta[2] > (int) $img_meta[1] ) {
				$is_portrait = true;
			}
		}

		$resolved_url   = CDP_Metaboxes::resolve_project_url( $meta );
		$use_url        = ( 'url' === $meta['comportamiento_boton'] && '' !== $resolved_url );
		$card_btn_text  = (string) ( $settings['card_btn_texto'] ?? __( 'VISTA RÁPIDA', 'cartera-proyectos' ) );
		$card_btn_size  = in_array( (string) ( $settings['card_btn_tamano'] ?? 'md' ), array( 'sm', 'md', 'lg' ), true ) ? (string) $settings['card_btn_tamano'] : 'md';
		$lucide_icons   = CDP_Plugin::get_lucide_icons();
		$card_icon_key  = (string) ( $settings['card_btn_icono'] ?? 'eye' );
		$card_icon_svg  = isset( $lucide_icons[ $card_icon_key ]['svg'] ) ? $lucide_icons[ $card_icon_key ]['svg'] : '';

		$card_classes = array( 'cdp-card' );
		if ( $is_finalizado ) {
			$card_classes[] = 'cdp-card--finalizado';
		}
		if ( $is_portrait ) {
			$card_classes[] = 'cdp-card--portrait';
		}

		ob_start();
		?>
		<article class="<?php echo esc_attr( implode( ' ', $card_classes ) ); ?>">
			<div class="cdp-card__media">
				<?php if ( $thumb_url ) : ?>
					<img
						src="<?php echo esc_url( $thumb_url ); ?>"
						alt="<?php echo esc_attr( get_the_title( $post_id ) ); ?>"
						class="cdp-card__img"
						loading="lazy"
						decoding="async"
					/>
				<?php else : ?>
					<div class="cdp-card__placeholder" aria-hidden="true">
						<svg viewBox="0 0 64 64" width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.6">
							<rect x="8" y="14" width="48" height="36" rx="4"></rect>
							<circle cx="24" cy="27" r="4"></circle>
							<path d="M12 44l14-12 10 8 8-6 8 10"></path>
						</svg>
					</div>
				<?php endif; ?>

				<?php if ( '' !== $lugar_label ) : ?>
					<div class="cdp-card__badges-top">
						<span></span>
						<span class="cdp-badge cdp-badge--lugar" title="<?php echo esc_attr( $lugar_label ); ?>">
							<svg class="cdp-icon-pin" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
								<path d="M12 21s7-6.2 7-11.5a7 7 0 1 0-14 0C5 14.8 12 21 12 21z"></path>
								<circle cx="12" cy="9.5" r="2.5"></circle>
							</svg>
							<span><?php echo esc_html( $lugar_label ); ?></span>
						</span>
					</div>
				<?php endif; ?>
			</div>

			<div class="cdp-card__body">
				<h3 class="cdp-card__title"><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>

				<?php if ( '' !== $excerpt ) : ?>
					<p class="cdp-card__excerpt"><?php echo esc_html( $excerpt ); ?></p>
				<?php endif; ?>

				<div class="cdp-card__meta">
					<?php if ( '' !== $periodo ) : ?>
						<span class="cdp-meta-item">
							<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
								<rect x="3" y="4" width="18" height="18" rx="2"></rect>
								<line x1="16" y1="2" x2="16" y2="6"></line>
								<line x1="8" y1="2" x2="8" y2="6"></line>
								<line x1="3" y1="10" x2="21" y2="10"></line>
							</svg>
							<?php echo esc_html( $periodo ); ?>
						</span>
					<?php endif; ?>

					<span class="cdp-meta-item cdp-meta-status <?php echo $is_finalizado ? 'cdp-meta-status--finalizado' : 'cdp-meta-status--activo'; ?>">
						<?php
						printf(
							/* translators: %s: estado del proyecto */
							esc_html__( 'Estado: %s', 'cartera-proyectos' ),
							$is_finalizado
								? esc_html__( 'Finalizado', 'cartera-proyectos' )
								: esc_html__( 'En ejecución', 'cartera-proyectos' )
						);
						?>
					</span>

					<?php if ( '' !== $meta['ejecutor'] ) : ?>
						<span class="cdp-meta-item">
							<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
								<path d="M3 21h18"></path>
								<path d="M5 21V7l7-4 7 4v14"></path>
								<path d="M9 21v-6h6v6"></path>
							</svg>
							<?php echo esc_html( $meta['ejecutor'] ); ?>
						</span>
					<?php endif; ?>
				</div>

				<?php if ( ! empty( $meta['ods'] ) ) : ?>
					<div class="cdp-card__ods" aria-label="<?php esc_attr_e( 'ODS vinculadas', 'cartera-proyectos' ); ?>">
						<?php foreach ( $meta['ods'] as $ods_num ) : ?>
							<?php
							if ( ! isset( $catalog[ $ods_num ] ) ) {
								continue;
							}
							$ods      = $catalog[ $ods_num ];
							$ods_tip  = sprintf( 'ODS %d: %s', $ods_num, $ods['nombre'] );
							$icon_url = ! empty( $ods_icons[ $ods_num ] ) ? (string) $ods_icons[ $ods_num ] : '';
							?>
							<?php if ( '' !== $icon_url ) : ?>
								<button
									type="button"
									class="cdp-ods-icon"
									data-cdp-ods-info="<?php echo esc_attr( (string) $ods_num ); ?>"
									title="<?php echo esc_attr( $ods_tip ); ?>"
									aria-label="<?php echo esc_attr( $ods_tip ); ?>"
								>
									<img
										src="<?php echo esc_url( $icon_url ); ?>"
										alt="<?php echo esc_attr( $ods_tip ); ?>"
										loading="lazy"
										decoding="async"
									/>
								</button>
							<?php else : ?>
								<button
									type="button"
									class="cdp-ods-icon cdp-ods-icon--fallback"
									data-cdp-ods-info="<?php echo esc_attr( (string) $ods_num ); ?>"
									style="background-color: <?php echo esc_attr( $ods['color'] ); ?>;"
									title="<?php echo esc_attr( $ods_tip ); ?>"
									aria-label="<?php echo esc_attr( $ods_tip ); ?>"
								>
									<?php echo esc_html( (string) $ods_num ); ?>
								</button>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="cdp-card__footer">
					<div class="cdp-card__stats">
						<span class="cdp-stat-item" title="<?php esc_attr_e( 'Vistas del proyecto', 'cartera-proyectos' ); ?>">
							<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
							<span data-cdp-views-count="<?php echo esc_attr( (string) $post_id ); ?>"><?php echo esc_html( (string) $vistas ); ?></span>
						</span>

						<button
							type="button"
							class="cdp-stat-btn"
							data-cdp-share-btn="<?php echo esc_attr( (string) $post_id ); ?>"
							data-cdp-share-title="<?php echo esc_attr( get_the_title( $post_id ) ); ?>"
							data-cdp-share-url="<?php echo esc_url( '' !== $resolved_url ? $resolved_url : '' ); ?>"
							title="<?php esc_attr_e( 'Compartir proyecto', 'cartera-proyectos' ); ?>"
						>
							<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>
							<span data-cdp-shares-count="<?php echo esc_attr( (string) $post_id ); ?>"><?php echo esc_html( (string) $compartidos ); ?></span>
						</button>
					</div>

					<?php if ( $use_url ) : ?>
						<a
							href="<?php echo esc_url( $resolved_url ); ?>"
							target="_blank"
							rel="noopener noreferrer"
							class="cdp-btn-proyecto cdp-btn-proyecto--<?php echo esc_attr( $card_btn_size ); ?>"
							data-cdp-track-view="<?php echo esc_attr( (string) $post_id ); ?>"
						>
							<span><?php echo esc_html( $card_btn_text ); ?></span>
							<?php if ( '' !== $card_icon_svg ) : ?>
								<span class="cdp-btn-proyecto__icon">
									<?php
									// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG estático del catálogo Lucide interno.
									echo $card_icon_svg;
									?>
								</span>
							<?php endif; ?>
						</a>
					<?php else : ?>
						<button
							type="button"
							class="cdp-btn-proyecto cdp-btn-proyecto--<?php echo esc_attr( $card_btn_size ); ?>"
							data-cdp-open-modal="<?php echo esc_attr( (string) $post_id ); ?>"
						>
							<span><?php echo esc_html( $card_btn_text ); ?></span>
							<?php if ( '' !== $card_icon_svg ) : ?>
								<span class="cdp-btn-proyecto__icon">
									<?php
									// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG estático del catálogo Lucide interno.
									echo $card_icon_svg;
									?>
								</span>
							<?php endif; ?>
						</button>
					<?php endif; ?>
				</div>
			</div>
		</article>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renderiza el estado vacío cuando no hay resultados.
	 *
	 * @return string
	 */
	public static function render_empty_state(): string {
		return sprintf(
			'<div class="cdp-empty-state"><h3>%1$s</h3><p>%2$s</p></div>',
			esc_html__( 'No se encontraron proyectos', 'cartera-proyectos' ),
			esc_html__( 'Prueba ajustando la línea de acción, el lugar o el término de búsqueda.', 'cartera-proyectos' )
		);
	}

	/**
	 * Renderiza los botones de paginación AJAX.
	 *
	 * @param int $current_page Página actual.
	 * @param int $max_pages    Total de páginas.
	 * @return string
	 */
	public static function render_pagination( int $current_page, int $max_pages ): string {
		if ( $max_pages <= 1 ) {
			return '';
		}

		$html = '<div class="cdp-pagination__list">';

		if ( $current_page > 1 ) {
			$html .= sprintf(
				'<button type="button" class="cdp-page-btn" data-cdp-page="%1$d">&laquo; %2$s</button>',
				$current_page - 1,
				esc_html__( 'Anterior', 'cartera-proyectos' )
			);
		}

		for ( $i = 1; $i <= $max_pages; $i++ ) {
			$is_current = ( $i === $current_page );
			$html      .= sprintf(
				'<button type="button" class="cdp-page-btn %1$s" data-cdp-page="%2$d" %3$s>%2$d</button>',
				$is_current ? 'is-current' : '',
				$i,
				$is_current ? 'aria-current="page"' : ''
			);
		}

		if ( $current_page < $max_pages ) {
			$html .= sprintf(
				'<button type="button" class="cdp-page-btn" data-cdp-page="%1$d">%2$s &raquo;</button>',
				$current_page + 1,
				esc_html__( 'Siguiente', 'cartera-proyectos' )
			);
		}

		$html .= '</div>';

		return $html;
	}

	/**
	 * Imprime opciones jerárquicas para el desplegable de Lugares / Territorios.
	 *
	 * @param array<int, WP_Term> $terms    Lista de términos.
	 * @param string              $selected Slug seleccionado.
	 * @param int                 $parent   ID del padre actual.
	 * @param int                 $depth    Nivel de profundidad.
	 * @return void
	 */
	private static function render_hierarchical_term_options( array $terms, string $selected, int $parent = 0, int $depth = 0 ): void {
		foreach ( $terms as $term ) {
			if ( (int) $term->parent !== $parent ) {
				continue;
			}

			$prefix = str_repeat( '— ', $depth );
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr( $term->slug ),
				selected( $selected, $term->slug, false ),
				esc_html( $prefix . $term->name )
			);

			self::render_hierarchical_term_options( $terms, $selected, (int) $term->term_id, $depth + 1 );
		}
	}

	/**
	 * Garantiza que el modal de ficha técnica se imprima una sola vez por página.
	 *
	 * @return void
	 */
	public static function ensure_modal_shell(): void {
		if ( ! self::$modal_rendered ) {
			self::$modal_rendered = true;
			self::render_modal_shell();
		}
	}

	/**
	 * Renderiza la estructura base accesible del modal de ficha técnica.
	 *
	 * @return void
	 */
	private static function render_modal_shell(): void {
		$settings     = CDP_Plugin::get_settings();
		$portrait_pos = 'right' === (string) $settings['portada_posicion_vertical'] ? 'cdp-portrait-pos--right' : 'cdp-portrait-pos--left';
		?>
		<div
			id="cdp-project-modal"
			class="cdp-modal <?php echo esc_attr( $portrait_pos ); ?>"
			role="dialog"
			aria-modal="true"
			aria-labelledby="cdp-modal-title"
			hidden
		>
			<div class="cdp-modal__backdrop" data-cdp-close-modal></div>
			<div class="cdp-modal__dialog" role="document">
				<button
					type="button"
					class="cdp-modal__close"
					data-cdp-close-modal
					aria-label="<?php esc_attr_e( 'Cerrar ficha técnica', 'cartera-proyectos' ); ?>"
				>
					&times;
				</button>
				<div class="cdp-modal__content" data-cdp-modal-body></div>
			</div>
		</div>
		<?php
	}
}
