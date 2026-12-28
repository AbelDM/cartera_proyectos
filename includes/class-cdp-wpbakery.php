<?php
/**
 * Integración nativa con WPBakery Page Builder y shortcode [cartera_proyectos_slider].
 * Renderiza un slider minimalista de proyectos acoplable desde el constructor visual WPBakery.
 *
 * @package CarteraProyectos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase CDP_WPBakery.
 */
class CDP_WPBakery {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_shortcode( 'cartera_proyectos_slider', array( $this, 'render_slider_shortcode' ) );
		add_action( 'vc_before_init', array( $this, 'register_wpbakery_element' ) );
	}

	/**
	 * Registra el elemento "Slider de Proyectos (Minimalista)" en WPBakery Page Builder.
	 *
	 * @return void
	 */
	public function register_wpbakery_element(): void {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}

		$lineas_options = array(
			__( 'Todas las líneas de acción', 'cartera-proyectos' ) => '',
		);
		$lineas_terms   = get_terms(
			array(
				'taxonomy'   => 'cdp_linea_accion',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);
		if ( ! is_wp_error( $lineas_terms ) && ! empty( $lineas_terms ) ) {
			foreach ( $lineas_terms as $term ) {
				if ( $term instanceof WP_Term ) {
					$lineas_options[ $term->name ] = $term->slug;
				}
			}
		}

		$lugares_options = array(
			__( 'Todos los lugares', 'cartera-proyectos' ) => '',
		);
		$lugares_terms   = get_terms(
			array(
				'taxonomy'   => 'cdp_lugar',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);
		if ( ! is_wp_error( $lugares_terms ) && ! empty( $lugares_terms ) ) {
			foreach ( $lugares_terms as $term ) {
				if ( $term instanceof WP_Term ) {
					$lugares_options[ $term->name ] = $term->slug;
				}
			}
		}

		vc_map(
			array(
				'name'        => __( 'Slider de Proyectos (Minimalista)', 'cartera-proyectos' ),
				'base'        => 'cartera_proyectos_slider',
				'category'    => __( 'Cartera de Proyectos', 'cartera-proyectos' ),
				'description' => __( 'Carrusel minimalista y responsivo de proyectos con apertura en popup o enlace directo.', 'cartera-proyectos' ),
				'icon'        => CDP_PLUGIN_URL . 'assets/images/plugin-icon.svg',
				'params'      => array(
					// Grupo: Contenido y Filtros.
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Línea de Acción', 'cartera-proyectos' ),
						'param_name'  => 'linea',
						'value'       => $lineas_options,
						'std'         => '',
						'admin_label' => true,
						'description' => __( 'Filtra el slider por una línea de acción específica o muestra todas.', 'cartera-proyectos' ),
					),
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Lugar / Territorio', 'cartera-proyectos' ),
						'param_name'  => 'lugar',
						'value'       => $lugares_options,
						'std'         => '',
						'description' => __( 'Opcionalmente limita los proyectos a un territorio.', 'cartera-proyectos' ),
					),
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Estado del Proyecto', 'cartera-proyectos' ),
						'param_name'  => 'estado',
						'value'       => array(
							__( 'Todos', 'cartera-proyectos' )        => '',
							__( 'En ejecución', 'cartera-proyectos' ) => 'en_ejecucion',
							__( 'Finalizados', 'cartera-proyectos' )  => 'finalizado',
						),
						'std'         => '',
						'admin_label' => true,
					),
					array(
						'type'        => 'textfield',
						'heading'     => __( 'Cantidad de proyectos', 'cartera-proyectos' ),
						'param_name'  => 'limite',
						'value'       => '8',
						'description' => __( 'Número máximo de proyectos a cargar en el slider (1 a 24).', 'cartera-proyectos' ),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Orden', 'cartera-proyectos' ),
						'param_name' => 'orden',
						'value'      => array(
							__( 'Más recientes primero (DESC)', 'cartera-proyectos' ) => 'DESC',
							__( 'Más antiguos primero (ASC)', 'cartera-proyectos' )   => 'ASC',
						),
						'std'        => 'DESC',
					),

					// Grupo: Diseño Minimalista.
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Tarjetas visibles en Escritorio', 'cartera-proyectos' ),
						'param_name' => 'slides_desktop',
						'group'      => __( 'Diseño', 'cartera-proyectos' ),
						'value'      => array(
							'1' => '1',
							'2' => '2',
							'3' => '3',
							'4' => '4',
						),
						'std'        => '3',
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Tarjetas visibles en Tablet', 'cartera-proyectos' ),
						'param_name' => 'slides_tablet',
						'group'      => __( 'Diseño', 'cartera-proyectos' ),
						'value'      => array(
							'1' => '1',
							'2' => '2',
							'3' => '3',
						),
						'std'        => '2',
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Mostrar lugar / territorio', 'cartera-proyectos' ),
						'param_name' => 'mostrar_lugar',
						'group'      => __( 'Diseño', 'cartera-proyectos' ),
						'value'      => array(
							__( 'Sí', 'cartera-proyectos' ) => 'si',
							__( 'No', 'cartera-proyectos' ) => 'no',
						),
						'std'        => 'si',
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Mostrar periodo y estado', 'cartera-proyectos' ),
						'param_name' => 'mostrar_periodo',
						'group'      => __( 'Diseño', 'cartera-proyectos' ),
						'value'      => array(
							__( 'Sí', 'cartera-proyectos' ) => 'si',
							__( 'No', 'cartera-proyectos' ) => 'no',
						),
						'std'        => 'si',
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Mostrar resumen breve', 'cartera-proyectos' ),
						'param_name' => 'mostrar_extracto',
						'group'      => __( 'Diseño', 'cartera-proyectos' ),
						'value'      => array(
							__( 'Sí', 'cartera-proyectos' ) => 'si',
							__( 'No', 'cartera-proyectos' ) => 'no',
						),
						'std'        => 'no',
					),
					array(
						'type'        => 'textfield',
						'heading'     => __( 'Texto del enlace / botón', 'cartera-proyectos' ),
						'param_name'  => 'texto_boton',
						'group'       => __( 'Diseño', 'cartera-proyectos' ),
						'value'       => __( 'Ver proyecto', 'cartera-proyectos' ),
						'description' => __( 'Texto minimalista de acción en la base de cada tarjeta.', 'cartera-proyectos' ),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Acción al hacer clic', 'cartera-proyectos' ),
						'param_name' => 'accion_clic',
						'group'      => __( 'Diseño', 'cartera-proyectos' ),
						'value'      => array(
							__( 'Según cada proyecto (Recomendado)', 'cartera-proyectos' ) => 'auto',
							__( 'Abrir Popup de Ficha Técnica', 'cartera-proyectos' )      => 'modal',
							__( 'Ir directo al enlace del proyecto', 'cartera-proyectos' ) => 'url',
						),
						'std'        => 'auto',
					),

					// Grupo: Controles del Slider.
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Reproducción automática (Autoplay)', 'cartera-proyectos' ),
						'param_name' => 'autoplay',
						'group'      => __( 'Controles', 'cartera-proyectos' ),
						'value'      => array(
							__( 'Activado', 'cartera-proyectos' )    => 'si',
							__( 'Desactivado', 'cartera-proyectos' ) => 'no',
						),
						'std'        => 'si',
					),
					array(
						'type'        => 'textfield',
						'heading'     => __( 'Velocidad Autoplay (ms)', 'cartera-proyectos' ),
						'param_name'  => 'velocidad',
						'group'       => __( 'Controles', 'cartera-proyectos' ),
						'value'       => '4500',
						'description' => __( 'Tiempo entre desplazamientos automáticos en milisegundos (mínimo 2000).', 'cartera-proyectos' ),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Mostrar flechas de navegación', 'cartera-proyectos' ),
						'param_name' => 'mostrar_flechas',
						'group'      => __( 'Controles', 'cartera-proyectos' ),
						'value'      => array(
							__( 'Sí', 'cartera-proyectos' ) => 'si',
							__( 'No', 'cartera-proyectos' ) => 'no',
						),
						'std'        => 'si',
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Mostrar puntos indicadores', 'cartera-proyectos' ),
						'param_name' => 'mostrar_puntos',
						'group'      => __( 'Controles', 'cartera-proyectos' ),
						'value'      => array(
							__( 'Sí', 'cartera-proyectos' ) => 'si',
							__( 'No', 'cartera-proyectos' ) => 'no',
						),
						'std'        => 'si',
					),
					array(
						'type'        => 'textfield',
						'heading'     => __( 'Clase CSS adicional', 'cartera-proyectos' ),
						'param_name'  => 'el_class',
						'group'       => __( 'Controles', 'cartera-proyectos' ),
						'value'       => '',
						'description' => __( 'Agrega clases CSS personalizadas si deseas aplicar estilos extra.', 'cartera-proyectos' ),
					),

					// Grupo: Opciones de diseño estándar de WPBakery.
					array(
						'type'       => 'css_editor',
						'heading'    => __( 'Opciones de diseño (CSS)', 'cartera-proyectos' ),
						'param_name' => 'css',
						'group'      => __( 'Opciones de diseño', 'cartera-proyectos' ),
					),
				),
			)
		);
	}

	/**
	 * Renderiza el shortcode [cartera_proyectos_slider] (compatible con WPBakery y editor clásico/bloques).
	 *
	 * @param array<string, mixed>|string $atts Atributos del shortcode.
	 * @return string
	 */
	public function render_slider_shortcode( mixed $atts = array() ): string {
		if ( ! is_array( $atts ) ) {
			$atts = array();
		}

		CDP_Shortcode::ensure_frontend_assets();

		$atts = shortcode_atts(
			array(
				'linea'            => '',
				'lugar'            => '',
				'estado'           => '',
				'limite'           => '8',
				'orden'            => 'DESC',
				'slides_desktop'   => '3',
				'slides_tablet'    => '2',
				'mostrar_lugar'    => 'si',
				'mostrar_periodo'  => 'si',
				'mostrar_extracto' => 'no',
				'texto_boton'      => __( 'Ver proyecto', 'cartera-proyectos' ),
				'accion_clic'      => 'auto',
				'autoplay'         => 'si',
				'velocidad'        => '4500',
				'mostrar_flechas'  => 'si',
				'mostrar_puntos'   => 'si',
				'el_class'         => '',
				'css'              => '',
			),
			$atts,
			'cartera_proyectos_slider'
		);

		$linea          = sanitize_title( (string) $atts['linea'] );
		$lugar          = sanitize_title( (string) $atts['lugar'] );
		$estado         = '' !== (string) $atts['estado'] ? CDP_Security::sanitize_estado( (string) $atts['estado'] ) : '';
		$limite         = min( max( absint( $atts['limite'] ), 1 ), 24 );
		$orden          = CDP_Security::sanitize_order( (string) $atts['orden'] );
		$slides_desktop = in_array( (int) $atts['slides_desktop'], array( 1, 2, 3, 4 ), true ) ? (int) $atts['slides_desktop'] : 3;
		$slides_tablet  = in_array( (int) $atts['slides_tablet'], array( 1, 2, 3 ), true ) ? (int) $atts['slides_tablet'] : 2;
		$show_lugar     = ! in_array( strtolower( (string) $atts['mostrar_lugar'] ), array( 'no', '0', 'false' ), true );
		$show_periodo   = ! in_array( strtolower( (string) $atts['mostrar_periodo'] ), array( 'no', '0', 'false' ), true );
		$show_extracto  = in_array( strtolower( (string) $atts['mostrar_extracto'] ), array( 'si', 'sí', '1', 'true' ), true );
		$texto_boton    = sanitize_text_field( (string) $atts['texto_boton'] );
		if ( '' === $texto_boton ) {
			$texto_boton = __( 'Ver proyecto', 'cartera-proyectos' );
		}
		$accion_clic  = in_array( (string) $atts['accion_clic'], array( 'auto', 'modal', 'url' ), true ) ? (string) $atts['accion_clic'] : 'auto';
		$autoplay     = ! in_array( strtolower( (string) $atts['autoplay'] ), array( 'no', '0', 'false' ), true );
		$velocidad    = max( 2000, absint( $atts['velocidad'] ) );
		$show_flechas = ! in_array( strtolower( (string) $atts['mostrar_flechas'] ), array( 'no', '0', 'false' ), true );
		$show_puntos  = ! in_array( strtolower( (string) $atts['mostrar_puntos'] ), array( 'no', '0', 'false' ), true );

		$settings   = CDP_Plugin::get_settings();
		$link_target = in_array( (string) ( $settings['modal_btn_target'] ?? '_blank' ), array( '_blank', '_self' ), true )
			? (string) $settings['modal_btn_target']
			: '_blank';

		$query = CDP_Shortcode::build_projects_query(
			array(
				'linea'      => $linea,
				'lugar'      => $lugar,
				'estado'     => $estado,
				'busqueda'   => '',
				'orden'      => $orden,
				'pagina'     => 1,
				'por_pagina' => $limite,
			)
		);

		$extra_classes = array( 'cdp-slider-wrap' );
		if ( '' !== trim( (string) $atts['el_class'] ) ) {
			foreach ( preg_split( '/\s+/', trim( (string) $atts['el_class'] ) ) as $cls ) {
				$clean_cls = sanitize_html_class( (string) $cls );
				if ( '' !== $clean_cls ) {
					$extra_classes[] = $clean_cls;
				}
			}
		}

		if ( '' !== (string) $atts['css'] && function_exists( 'vc_shortcode_custom_css_class' ) ) {
			$vc_css_class = vc_shortcode_custom_css_class( (string) $atts['css'], ' ' );
			if ( is_string( $vc_css_class ) && '' !== trim( $vc_css_class ) ) {
				$extra_classes[] = sanitize_html_class( trim( $vc_css_class ) );
			}
		}

		$slider_id = wp_unique_id( 'cdp-slider-' );

		ob_start();
		?>
		<section
			id="<?php echo esc_attr( $slider_id ); ?>"
			class="<?php echo esc_attr( implode( ' ', $extra_classes ) ); ?>"
			data-cdp-slider
			data-autoplay="<?php echo $autoplay ? '1' : '0'; ?>"
			data-speed="<?php echo esc_attr( (string) $velocidad ); ?>"
			style="--cdp-slides-desktop: <?php echo esc_attr( (string) $slides_desktop ); ?>; --cdp-slides-tablet: <?php echo esc_attr( (string) $slides_tablet ); ?>;"
			aria-label="<?php esc_attr_e( 'Carrusel de proyectos', 'cartera-proyectos' ); ?>"
		>
			<?php if ( ! $query->have_posts() ) : ?>
				<div class="cdp-slider-empty">
					<p><?php esc_html_e( 'No hay proyectos disponibles para mostrar en el slider.', 'cartera-proyectos' ); ?></p>
				</div>
			<?php else : ?>
				<div class="cdp-slider-viewport">
					<?php if ( $show_flechas ) : ?>
						<button
							type="button"
							class="cdp-slider-nav cdp-slider-nav--prev"
							data-cdp-slider-prev
							aria-label="<?php esc_attr_e( 'Proyecto anterior', 'cartera-proyectos' ); ?>"
						>
							<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
						</button>
					<?php endif; ?>

					<div class="cdp-slider-track" data-cdp-slider-track tabindex="0">
						<?php
						while ( $query->have_posts() ) :
							$query->the_post();
							$post = get_post();
							if ( ! $post instanceof WP_Post ) {
								continue;
							}
							$post_id       = $post->ID;
							$meta          = CDP_Metaboxes::get_project_meta( $post_id );
							$is_finalizado = ( 'finalizado' === $meta['estado'] );
							$periodo       = CDP_Security::format_periodo( $meta['anio_inicio'], $meta['anio_fin'] );
							$resolved_url  = CDP_Metaboxes::resolve_project_url( $meta );
							$thumb_url     = get_the_post_thumbnail_url( $post_id, 'large' );

							$lugar_label = '';
							if ( $show_lugar ) {
								$lugares_terms = get_the_terms( $post_id, 'cdp_lugar' );
								$lugar_names   = array();
								if ( ! is_wp_error( $lugares_terms ) && ! empty( $lugares_terms ) ) {
									foreach ( $lugares_terms as $term ) {
										$lugar_names[] = $term->name;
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
								$lugar_label = implode( ', ', array_values( array_unique( $lugar_names ) ) );
							}

							$excerpt = '';
							if ( $show_extracto ) {
								$excerpt = has_excerpt( $post_id )
									? get_the_excerpt( $post_id )
									: wp_trim_words( wp_strip_all_tags( (string) $post->post_content ), 18, '...' );
							}

							$use_url = false;
							if ( 'url' === $accion_clic && '' !== $resolved_url ) {
								$use_url = true;
							} elseif ( 'auto' === $accion_clic && 'url' === $meta['comportamiento_boton'] && '' !== $resolved_url ) {
								$use_url = true;
							}
							?>
							<article class="cdp-slider-card <?php echo $is_finalizado ? 'cdp-slider-card--finalizado' : ''; ?>">
								<div class="cdp-slider-card__media">
									<?php if ( $thumb_url ) : ?>
										<img
											src="<?php echo esc_url( $thumb_url ); ?>"
											alt="<?php echo esc_attr( get_the_title( $post_id ) ); ?>"
											class="cdp-slider-card__img"
											loading="lazy"
											decoding="async"
										/>
									<?php else : ?>
										<div class="cdp-slider-card__placeholder" aria-hidden="true">
											<svg viewBox="0 0 64 64" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.5">
												<rect x="8" y="14" width="48" height="36" rx="4"></rect>
												<circle cx="24" cy="27" r="4"></circle>
												<path d="M12 44l14-12 10 8 8-6 8 10"></path>
											</svg>
										</div>
									<?php endif; ?>

									<?php if ( '' !== $lugar_label ) : ?>
										<span class="cdp-slider-card__location" title="<?php echo esc_attr( $lugar_label ); ?>">
											<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
												<path d="M12 21s7-6.2 7-11.5a7 7 0 1 0-14 0C5 14.8 12 21 12 21z"></path>
												<circle cx="12" cy="9.5" r="2.5"></circle>
											</svg>
											<span><?php echo esc_html( $lugar_label ); ?></span>
										</span>
									<?php endif; ?>
								</div>

								<div class="cdp-slider-card__body">
									<?php if ( $show_periodo ) : ?>
										<div class="cdp-slider-card__meta">
											<?php if ( '' !== $periodo ) : ?>
												<span class="cdp-slider-card__period"><?php echo esc_html( $periodo ); ?></span>
											<?php endif; ?>
											<span class="cdp-slider-card__status <?php echo $is_finalizado ? 'is-finalizado' : 'is-activo'; ?>">
												<?php echo $is_finalizado ? esc_html__( 'Finalizado', 'cartera-proyectos' ) : esc_html__( 'En ejecución', 'cartera-proyectos' ); ?>
											</span>
										</div>
									<?php endif; ?>

									<h3 class="cdp-slider-card__title">
										<?php echo esc_html( get_the_title( $post_id ) ); ?>
									</h3>

									<?php if ( '' !== $excerpt ) : ?>
										<p class="cdp-slider-card__excerpt"><?php echo esc_html( $excerpt ); ?></p>
									<?php endif; ?>

									<div class="cdp-slider-card__footer">
										<?php if ( $use_url ) : ?>
											<a
												href="<?php echo esc_url( $resolved_url ); ?>"
												target="<?php echo esc_attr( $link_target ); ?>"
												<?php echo '_blank' === $link_target ? 'rel="noopener noreferrer"' : ''; ?>
												class="cdp-slider-card__action"
												data-cdp-track-view="<?php echo esc_attr( (string) $post_id ); ?>"
											>
												<span><?php echo esc_html( $texto_boton ); ?></span>
												<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
											</a>
										<?php else : ?>
											<button
												type="button"
												class="cdp-slider-card__action"
												data-cdp-open-modal="<?php echo esc_attr( (string) $post_id ); ?>"
											>
												<span><?php echo esc_html( $texto_boton ); ?></span>
												<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
											</button>
										<?php endif; ?>
									</div>
								</div>
							</article>
						<?php endwhile; ?>
						<?php wp_reset_postdata(); ?>
					</div>

					<?php if ( $show_flechas ) : ?>
						<button
							type="button"
							class="cdp-slider-nav cdp-slider-nav--next"
							data-cdp-slider-next
							aria-label="<?php esc_attr_e( 'Siguiente proyecto', 'cartera-proyectos' ); ?>"
						>
							<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
						</button>
					<?php endif; ?>
				</div>

				<?php if ( $show_puntos ) : ?>
					<div class="cdp-slider-dots" data-cdp-slider-dots aria-label="<?php esc_attr_e( 'Indicadores del carrusel', 'cartera-proyectos' ); ?>"></div>
				<?php endif; ?>
			<?php endif; ?>
		</section>
		<?php
		CDP_Shortcode::ensure_modal_shell();

		return (string) ob_get_clean();
	}
}
