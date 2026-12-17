<?php
/**
 * Endpoints AJAX públicos y autenticados para filtrado dinámico y modal de ficha técnica.
 *
 * @package CarteraProyectos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase CDP_Ajax.
 */
class CDP_Ajax {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_cdp_filtrar', array( $this, 'handle_filter_projects' ) );
		add_action( 'wp_ajax_nopriv_cdp_filtrar', array( $this, 'handle_filter_projects' ) );

		add_action( 'wp_ajax_cdp_obtener_proyecto', array( $this, 'handle_get_project_detail' ) );
		add_action( 'wp_ajax_nopriv_cdp_obtener_proyecto', array( $this, 'handle_get_project_detail' ) );

		add_action( 'wp_ajax_cdp_mapa_proyectos', array( $this, 'handle_map_projects' ) );
		add_action( 'wp_ajax_nopriv_cdp_mapa_proyectos', array( $this, 'handle_map_projects' ) );

		add_action( 'wp_ajax_cdp_compartir', array( $this, 'handle_share_project' ) );
		add_action( 'wp_ajax_nopriv_cdp_compartir', array( $this, 'handle_share_project' ) );

		add_action( 'wp_ajax_cdp_registrar_vista', array( $this, 'handle_track_view' ) );
		add_action( 'wp_ajax_nopriv_cdp_registrar_vista', array( $this, 'handle_track_view' ) );

		add_action( 'wp_ajax_cdp_importar_pagina', array( $this, 'handle_import_page_data' ) );
	}

	/**
	 * Filtra proyectos en tiempo real sin recargar la página.
	 *
	 * @return void
	 */
	public function handle_filter_projects(): void {
		CDP_Security::send_ajax_security_headers();

		if ( ! check_ajax_referer( 'cdp_frontend_nonce', 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Solicitud no autorizada o sesión expirada.', 'cartera-proyectos' ) ),
				403
			);
		}

		$linea      = isset( $_POST['linea'] ) ? sanitize_title( (string) wp_unslash( $_POST['linea'] ) ) : '';
		$lugar      = isset( $_POST['lugar'] ) ? sanitize_title( (string) wp_unslash( $_POST['lugar'] ) ) : '';
		$estado_raw = isset( $_POST['estado'] ) ? sanitize_key( (string) wp_unslash( $_POST['estado'] ) ) : '';
		$estado     = '' !== $estado_raw ? CDP_Security::sanitize_estado( $estado_raw ) : '';
		$busqueda   = isset( $_POST['busqueda'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['busqueda'] ) ) : '';
		$orden      = isset( $_POST['orden'] ) ? CDP_Security::sanitize_order( (string) wp_unslash( $_POST['orden'] ) ) : 'DESC';
		$pagina     = isset( $_POST['pagina'] ) ? max( 1, absint( $_POST['pagina'] ) ) : 1;
		$por_pagina = isset( $_POST['por_pagina'] ) ? CDP_Security::sanitize_per_page( wp_unslash( $_POST['por_pagina'] ) ) : 12;

		$query = CDP_Shortcode::build_projects_query(
			array(
				'linea'      => $linea,
				'lugar'      => $lugar,
				'estado'     => $estado,
				'busqueda'   => $busqueda,
				'orden'      => $orden,
				'pagina'     => $pagina,
				'por_pagina' => $por_pagina,
			)
		);

		$cards_html = '';
		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$current_post = get_post();
				if ( $current_post instanceof WP_Post ) {
					$cards_html .= CDP_Shortcode::render_project_card( $current_post );
				}
			}
			wp_reset_postdata();
		} else {
			$cards_html = CDP_Shortcode::render_empty_state();
		}

		wp_send_json_success(
			array(
				'html'       => $cards_html,
				'pagination' => CDP_Shortcode::render_pagination( $pagina, (int) $query->max_num_pages ),
				'total'      => (int) $query->found_posts,
				'page'       => $pagina,
				'max_pages'  => (int) $query->max_num_pages,
			)
		);
	}

	/**
	 * Devuelve la ficha técnica completa y sanitizada de un proyecto para el modal.
	 *
	 * @return void
	 */
	public function handle_get_project_detail(): void {
		CDP_Security::send_ajax_security_headers();

		if ( ! check_ajax_referer( 'cdp_frontend_nonce', 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Solicitud no autorizada o sesión expirada.', 'cartera-proyectos' ) ),
				403
			);
		}

		$project_id = isset( $_POST['project_id'] ) ? absint( $_POST['project_id'] ) : 0;
		if ( $project_id <= 0 ) {
			wp_send_json_error(
				array( 'message' => __( 'Proyecto no válido.', 'cartera-proyectos' ) ),
				400
			);
		}

		$post = get_post( $project_id );
		if ( ! $post instanceof WP_Post || 'cdp_proyecto' !== $post->post_type || 'publish' !== $post->post_status ) {
			wp_send_json_error(
				array( 'message' => __( 'El proyecto solicitado no se encuentra disponible.', 'cartera-proyectos' ) ),
				404
			);
		}

		$meta      = CDP_Metaboxes::get_project_meta( $post->ID );
		$catalog   = CDP_Metaboxes::get_ods_catalog();
		$settings  = CDP_Plugin::get_settings();
		$ods_icons = is_array( $settings['ods_icons'] ?? null ) ? $settings['ods_icons'] : array();

		$lineas_terms  = get_the_terms( $post->ID, 'cdp_linea_accion' );
		$lugares_terms = get_the_terms( $post->ID, 'cdp_lugar' );

		$lineas = array();
		if ( ! is_wp_error( $lineas_terms ) && ! empty( $lineas_terms ) ) {
			foreach ( $lineas_terms as $term ) {
				if ( $term instanceof WP_Term ) {
					$lineas[] = array(
						'nombre' => $term->name,
						'color'  => CDP_Plugin::get_linea_color( $term ),
					);
				}
			}
		}

		$lugares = array();
		if ( ! is_wp_error( $lugares_terms ) && ! empty( $lugares_terms ) ) {
			foreach ( $lugares_terms as $term ) {
				$lugares[] = $term->name;
			}
		}

		$ods_items = array();
		foreach ( $meta['ods'] as $ods_num ) {
			if ( isset( $catalog[ $ods_num ] ) ) {
				$item         = $catalog[ $ods_num ];
				$item['icon'] = ! empty( $ods_icons[ $ods_num ] ) ? esc_url_raw( (string) $ods_icons[ $ods_num ] ) : '';
				$ods_items[]  = $item;
			}
		}

		$periodo = CDP_Security::format_periodo( $meta['anio_inicio'], $meta['anio_fin'] );

		$content_html = wp_kses_post( apply_filters( 'the_content', (string) $post->post_content ) );
		if ( '' === trim( wp_strip_all_tags( $content_html ) ) && has_excerpt( $post->ID ) ) {
			$content_html = '<p>' . esc_html( get_the_excerpt( $post->ID ) ) . '</p>';
		}

		$thumb_id    = get_post_thumbnail_id( $post->ID );
		$thumb_url   = get_the_post_thumbnail_url( $post->ID, 'large' );
		$is_portrait = false;
		if ( $thumb_id ) {
			$img_meta = wp_get_attachment_image_src( (int) $thumb_id, 'full' );
			if ( is_array( $img_meta ) && ! empty( $img_meta[1] ) && ! empty( $img_meta[2] ) && (int) $img_meta[2] > (int) $img_meta[1] ) {
				$is_portrait = true;
			}
		}

		// Incrementar contador de vistas del proyecto al abrir el popup.
		$vistas = absint( get_post_meta( $post->ID, '_cdp_vistas', true ) ) + 1;
		update_post_meta( $post->ID, '_cdp_vistas', $vistas );
		$compartidos = absint( get_post_meta( $post->ID, '_cdp_compartidos', true ) );

		wp_send_json_success(
			array(
				'id'             => $post->ID,
				'titulo'         => get_the_title( $post->ID ),
				'portada'        => $thumb_url ? esc_url_raw( $thumb_url ) : '',
				'is_portrait'    => $is_portrait,
				'vistas'         => $vistas,
				'compartidos'    => $compartidos,
				'estado'         => $meta['estado'],
				'estado_label' => 'finalizado' === $meta['estado']
					? __( 'FINALIZADO', 'cartera-proyectos' )
					: __( 'En ejecución', 'cartera-proyectos' ),
				'contenido'      => $content_html,
				'ejecutor'       => $meta['ejecutor'],
				'ejecutor_logos' => $meta['ejecutor_logos'],
				'co_ejecutor'    => $meta['co_ejecutor'],
				'apoyo'          => $meta['apoyo'],
				'apoyo_logos'    => $meta['apoyo_logos'],
				'auspicio'       => $meta['auspicio'],
				'auspicio_logos' => $meta['auspicio_logos'],
				'anio_inicio'    => $meta['anio_inicio'],
				'anio_fin'     => $meta['anio_fin'],
				'periodo'      => $periodo,
				'lineas'       => $lineas,
				'lugares'      => $lugares,
				'ods'            => $ods_items,
				'galeria'        => $meta['galeria'],
				'url_externa'    => CDP_Metaboxes::resolve_project_url( $meta ),
			)
		);
	}

	/**
	 * Devuelve los proyectos agrupados por lugar con coordenadas para el Mapa del Perú.
	 *
	 * @return void
	 */
	public function handle_map_projects(): void {
		CDP_Security::send_ajax_security_headers();

		if ( ! check_ajax_referer( 'cdp_frontend_nonce', 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Solicitud no autorizada o sesión expirada.', 'cartera-proyectos' ) ),
				403
			);
		}

		$linea      = isset( $_POST['linea'] ) ? sanitize_title( (string) wp_unslash( $_POST['linea'] ) ) : '';
		$lugar      = isset( $_POST['lugar'] ) ? sanitize_title( (string) wp_unslash( $_POST['lugar'] ) ) : '';
		$estado_raw = isset( $_POST['estado'] ) ? sanitize_key( (string) wp_unslash( $_POST['estado'] ) ) : '';
		$estado     = '' !== $estado_raw ? CDP_Security::sanitize_estado( $estado_raw ) : '';
		$busqueda   = isset( $_POST['busqueda'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['busqueda'] ) ) : '';
		$orden      = isset( $_POST['orden'] ) ? CDP_Security::sanitize_order( (string) wp_unslash( $_POST['orden'] ) ) : 'DESC';

		$query = CDP_Shortcode::build_projects_query(
			array(
				'linea'      => $linea,
				'lugar'      => $lugar,
				'estado'     => $estado,
				'busqueda'   => $busqueda,
				'orden'      => $orden,
				'pagina'     => 1,
				'por_pagina' => CDP_MAX_POSTS_PER_PAGE,
			)
		);

		$projects = array();

		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$post = get_post();
				if ( ! $post instanceof WP_Post ) {
					continue;
				}

				$meta          = CDP_Metaboxes::get_project_meta( $post->ID );
				$manual_points = is_array( $meta['puntos_mapa'] ?? null ) ? $meta['puntos_mapa'] : array();
				$lugares_terms = get_the_terms( $post->ID, 'cdp_lugar' );
				$lineas_terms  = get_the_terms( $post->ID, 'cdp_linea_accion' );
				$linea_name    = ( ! is_wp_error( $lineas_terms ) && ! empty( $lineas_terms ) ) ? $lineas_terms[0]->name : '';
				$thumb_url     = get_the_post_thumbnail_url( $post->ID, 'medium' );
				$periodo       = CDP_Security::format_periodo( $meta['anio_inicio'], $meta['anio_fin'] );
				$resolved_url  = CDP_Metaboxes::resolve_project_url( $meta );

				$puntos = array();
				if ( ! empty( $manual_points ) ) {
					foreach ( $manual_points as $point ) {
						$puntos[] = array(
							'nombre'     => (string) $point['nombre'],
							'lat'        => (float) $point['lat'],
							'lng'        => (float) $point['lng'],
							'nota'       => (string) ( $point['nota'] ?? '' ),
							'dirigido_a' => (string) ( $point['dirigido_a'] ?? '' ),
							'fotos'      => is_array( $point['fotos'] ?? null ) ? $point['fotos'] : array(),
						);
					}
				} elseif ( ! is_wp_error( $lugares_terms ) && ! empty( $lugares_terms ) ) {
					foreach ( $lugares_terms as $term ) {
						$coords = CDP_Post_Types::resolve_lugar_coordinates( $term );
						if ( null === $coords ) {
							continue;
						}
						$puntos[] = array(
							'nombre'     => $term->name,
							'lat'        => $coords['lat'],
							'lng'        => $coords['lng'],
							'nota'       => '',
							'dirigido_a' => '',
							'fotos'      => array(),
						);
					}
				}

				$regiones = array();
				if ( ! is_wp_error( $lugares_terms ) && ! empty( $lugares_terms ) ) {
					foreach ( $lugares_terms as $r_term ) {
						$regiones[] = $r_term->name;
					}
					$regiones = array_values( array_unique( $regiones ) );
				}

				$projects[] = array(
					'id'                   => $post->ID,
					'titulo'               => get_the_title( $post->ID ),
					'portada'              => $thumb_url ? esc_url_raw( $thumb_url ) : '',
					'estado'               => $meta['estado'],
					'estado_label'         => 'finalizado' === $meta['estado']
						? __( 'FINALIZADO', 'cartera-proyectos' )
						: __( 'En ejecución', 'cartera-proyectos' ),
					'linea'                => $linea_name,
					'periodo'              => $periodo,
					'url_externa'          => $resolved_url,
					'comportamiento_boton' => $meta['comportamiento_boton'],
					'alcance_nacional'     => ! empty( $meta['alcance_nacional'] ),
					'pais_nombre'          => (string) ( $meta['pais_nombre'] ?? __( 'Perú', 'cartera-proyectos' ) ),
					'regiones'             => $regiones,
					'puntos'               => $puntos,
				);
			}
			wp_reset_postdata();
		}

		wp_send_json_success(
			array(
				'projects' => $projects,
				'total'    => (int) $query->found_posts,
			)
		);
	}

	/**
	 * Importa título, descripción, extracto, enlace e imagen destacada desde una página
	 * existente de WordPress (solo usuarios autenticados con capacidad edit_posts).
	 *
	 * @return void
	 */
	public function handle_import_page_data(): void {
		CDP_Security::send_ajax_security_headers();

		if ( ! check_ajax_referer( 'cdp_admin_nonce', 'nonce', false ) || ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permisos insuficientes.', 'cartera-proyectos' ) ),
				403
			);
		}

		$page_id = isset( $_POST['page_id'] ) ? absint( $_POST['page_id'] ) : 0;
		$page    = $page_id > 0 ? get_post( $page_id ) : null;

		if ( ! $page instanceof WP_Post || 'page' !== $page->post_type || 'publish' !== $page->post_status ) {
			wp_send_json_error(
				array( 'message' => __( 'La página seleccionada no existe o no está publicada.', 'cartera-proyectos' ) ),
				404
			);
		}

		$raw_content = (string) $page->post_content;
		// Eliminar bloques <style>/<script> y todos los shortcodes de WordPress o maquetadores visuales.
		$no_code     = preg_replace( '#<\s*(style|script)[^>]*>.*?<\s*/\s*\1\s*>#is', ' ', $raw_content );
		$no_sc       = strip_shortcodes( (string) $no_code );
		$no_sc       = preg_replace( '/\[[^\]]+\]/', ' ', $no_sc );
		$plain_only  = wp_strip_all_tags( (string) $no_sc, true );
		$plain_only  = html_entity_decode( $plain_only, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$plain_only  = trim( (string) preg_replace( '/\s+/', ' ', $plain_only ) );

		// Usar el extracto explícito si existe; de lo contrario, un resumen breve de ~55 palabras limpias.
		if ( has_excerpt( $page->ID ) ) {
			$brief = trim( wp_strip_all_tags( get_the_excerpt( $page->ID ), true ) );
		} else {
			$brief = wp_trim_words( $plain_only, 55, '...' );
		}

		wp_send_json_success(
			array(
				'id'          => $page->ID,
				'title'       => get_the_title( $page->ID ),
				'description' => $brief,
				'url'         => esc_url_raw( (string) get_permalink( $page->ID ) ),
			)
		);
	}

	/**
	 * Incrementa el contador de compartidos de un proyecto vía AJAX.
	 *
	 * @return void
	 */
	public function handle_share_project(): void {
		CDP_Security::send_ajax_security_headers();

		if ( ! check_ajax_referer( 'cdp_frontend_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Solicitud no autorizada.', 'cartera-proyectos' ) ), 403 );
		}

		$project_id = isset( $_POST['project_id'] ) ? absint( $_POST['project_id'] ) : 0;
		$post       = $project_id > 0 ? get_post( $project_id ) : null;
		if ( ! $post instanceof WP_Post || 'cdp_proyecto' !== $post->post_type || 'publish' !== $post->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Proyecto no válido.', 'cartera-proyectos' ) ), 404 );
		}

		$shares = absint( get_post_meta( $post->ID, '_cdp_compartidos', true ) ) + 1;
		update_post_meta( $post->ID, '_cdp_compartidos', $shares );

		wp_send_json_success(
			array(
				'id'          => $post->ID,
				'compartidos' => $shares,
			)
		);
	}

	/**
	 * Incrementa el contador de vistas cuando se abre un proyecto por enlace directo.
	 *
	 * @return void
	 */
	public function handle_track_view(): void {
		CDP_Security::send_ajax_security_headers();

		if ( ! check_ajax_referer( 'cdp_frontend_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Solicitud no autorizada.', 'cartera-proyectos' ) ), 403 );
		}

		$project_id = isset( $_POST['project_id'] ) ? absint( $_POST['project_id'] ) : 0;
		$post       = $project_id > 0 ? get_post( $project_id ) : null;
		if ( ! $post instanceof WP_Post || 'cdp_proyecto' !== $post->post_type || 'publish' !== $post->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Proyecto no válido.', 'cartera-proyectos' ) ), 404 );
		}

		$vistas = absint( get_post_meta( $post->ID, '_cdp_vistas', true ) ) + 1;
		update_post_meta( $post->ID, '_cdp_vistas', $vistas );

		wp_send_json_success(
			array(
				'id'     => $post->ID,
				'vistas' => $vistas,
			)
		);
	}
}
