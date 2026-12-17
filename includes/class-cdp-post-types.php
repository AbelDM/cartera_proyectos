<?php
/**
 * Registro del Custom Post Type cdp_proyecto, taxonomías y columnas de administración.
 *
 * @package CarteraProyectos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase CDP_Post_Types.
 */
class CDP_Post_Types {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ), 5 );
		add_action( 'init', array( $this, 'register_taxonomies' ), 6 );
		add_filter( 'manage_cdp_proyecto_posts_columns', array( $this, 'customize_admin_columns' ) );
		add_action( 'manage_cdp_proyecto_posts_custom_column', array( $this, 'render_admin_columns' ), 10, 2 );
		add_action( 'cdp_lugar_add_form_fields', array( $this, 'render_lugar_add_fields' ) );
		add_action( 'cdp_lugar_edit_form_fields', array( $this, 'render_lugar_edit_fields' ) );
		add_action( 'created_cdp_lugar', array( $this, 'save_lugar_coordinates' ) );
		add_action( 'edited_cdp_lugar', array( $this, 'save_lugar_coordinates' ) );
	}

	/**
	 * Registra el Custom Post Type cdp_proyecto.
	 *
	 * @return void
	 */
	public function register_post_type(): void {
		$labels = array(
			'name'                  => _x( 'Cartera de Proyectos', 'Post Type General Name', 'cartera-proyectos' ),
			'singular_name'         => _x( 'Proyecto', 'Post Type Singular Name', 'cartera-proyectos' ),
			'menu_name'             => __( 'Cartera de Proyectos', 'cartera-proyectos' ),
			'name_admin_bar'        => __( 'Proyecto', 'cartera-proyectos' ),
			'archives'              => __( 'Archivo de Proyectos', 'cartera-proyectos' ),
			'attributes'            => __( 'Atributos del Proyecto', 'cartera-proyectos' ),
			'all_items'             => __( 'Todos los Proyectos', 'cartera-proyectos' ),
			'add_new_item'          => __( 'Agregar Nuevo Proyecto', 'cartera-proyectos' ),
			'add_new'               => __( 'Agregar Nuevo', 'cartera-proyectos' ),
			'new_item'              => __( 'Nuevo Proyecto', 'cartera-proyectos' ),
			'edit_item'             => __( 'Editar Proyecto', 'cartera-proyectos' ),
			'update_item'           => __( 'Actualizar Proyecto', 'cartera-proyectos' ),
			'view_item'             => __( 'Ver Proyecto', 'cartera-proyectos' ),
			'view_items'            => __( 'Ver Proyectos', 'cartera-proyectos' ),
			'search_items'          => __( 'Buscar Proyectos', 'cartera-proyectos' ),
			'not_found'             => __( 'No se encontraron proyectos.', 'cartera-proyectos' ),
			'not_found_in_trash'    => __( 'No hay proyectos en la papelera.', 'cartera-proyectos' ),
			'featured_image'        => __( 'Imagen de Portada del Proyecto', 'cartera-proyectos' ),
			'set_featured_image'    => __( 'Establecer imagen de portada', 'cartera-proyectos' ),
			'remove_featured_image' => __( 'Quitar imagen de portada', 'cartera-proyectos' ),
			'use_featured_image'    => __( 'Usar como imagen de portada', 'cartera-proyectos' ),
		);

		$args = array(
			'label'               => __( 'Proyecto', 'cartera-proyectos' ),
			'description'         => __( 'Portafolio de proyectos sociales, ambientales e institucionales.', 'cartera-proyectos' ),
			'labels'              => $labels,
			'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			'taxonomies'          => array( 'cdp_linea_accion', 'cdp_lugar' ),
			'hierarchical'        => false,
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 25,
			'menu_icon'           => 'dashicons-portfolio',
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => false,
			'can_export'          => true,
			'has_archive'         => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'query_var'           => false,
			'show_in_rest'        => true,
			'capability_type'     => 'post',
			'rewrite'             => false,
		);

		register_post_type( 'cdp_proyecto', $args );
	}

	/**
	 * Registra las taxonomías Líneas de Acción y Lugar / Territorio.
	 *
	 * @return void
	 */
	public function register_taxonomies(): void {
		// 1. Taxonomía: Líneas de Acción (cdp_linea_accion).
		$linea_labels = array(
			'name'              => _x( 'Líneas de Acción', 'taxonomy general name', 'cartera-proyectos' ),
			'singular_name'     => _x( 'Línea de Acción', 'taxonomy singular name', 'cartera-proyectos' ),
			'search_items'      => __( 'Buscar Líneas de Acción', 'cartera-proyectos' ),
			'all_items'         => __( 'Todas las Líneas de Acción', 'cartera-proyectos' ),
			'parent_item'       => __( 'Línea de Acción superior', 'cartera-proyectos' ),
			'parent_item_colon' => __( 'Línea de Acción superior:', 'cartera-proyectos' ),
			'edit_item'         => __( 'Editar Línea de Acción', 'cartera-proyectos' ),
			'update_item'       => __( 'Actualizar Línea de Acción', 'cartera-proyectos' ),
			'add_new_item'      => __( 'Agregar Nueva Línea de Acción', 'cartera-proyectos' ),
			'new_item_name'     => __( 'Nombre de nueva Línea de Acción', 'cartera-proyectos' ),
			'menu_name'         => __( 'Líneas de Acción', 'cartera-proyectos' ),
		);

		register_taxonomy(
			'cdp_linea_accion',
			array( 'cdp_proyecto' ),
			array(
				'hierarchical'       => true,
				'labels'             => $linea_labels,
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => true,
				'show_admin_column'  => true,
				'show_in_rest'       => true,
				'query_var'          => false,
				'rewrite'            => false,
			)
		);

		// 2. Taxonomía: Lugar / Territorio (cdp_lugar).
		$lugar_labels = array(
			'name'              => _x( 'Lugares / Territorios', 'taxonomy general name', 'cartera-proyectos' ),
			'singular_name'     => _x( 'Lugar / Territorio', 'taxonomy singular name', 'cartera-proyectos' ),
			'search_items'      => __( 'Buscar Lugares', 'cartera-proyectos' ),
			'all_items'         => __( 'Todos los Lugares', 'cartera-proyectos' ),
			'parent_item'       => __( 'Territorio superior (ej. Departamento)', 'cartera-proyectos' ),
			'parent_item_colon' => __( 'Territorio superior:', 'cartera-proyectos' ),
			'edit_item'         => __( 'Editar Lugar', 'cartera-proyectos' ),
			'update_item'       => __( 'Actualizar Lugar', 'cartera-proyectos' ),
			'add_new_item'      => __( 'Agregar Nuevo Lugar', 'cartera-proyectos' ),
			'new_item_name'     => __( 'Nombre del nuevo Lugar', 'cartera-proyectos' ),
			'menu_name'         => __( 'Lugares / Territorios', 'cartera-proyectos' ),
		);

		register_taxonomy(
			'cdp_lugar',
			array( 'cdp_proyecto' ),
			array(
				'hierarchical'       => true,
				'labels'             => $lugar_labels,
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => true,
				'show_admin_column'  => true,
				'show_in_rest'       => true,
				'query_var'          => false,
				'rewrite'            => false,
			)
		);
	}

	/**
	 * Precarga los 4 términos por defecto de Líneas de Acción al activar el plugin.
	 *
	 * @return void
	 */
	public function seed_default_terms(): void {
		if ( ! taxonomy_exists( 'cdp_linea_accion' ) ) {
			return;
		}

		$default_terms = array(
			'Educación',
			'Infancia sin violencia',
			'Movilización e incidencia',
			'Naturaleza',
		);

		foreach ( $default_terms as $term_name ) {
			if ( ! term_exists( $term_name, 'cdp_linea_accion' ) ) {
				wp_insert_term( $term_name, 'cdp_linea_accion' );
			}
		}

		update_option( 'cdp_default_terms_seeded', 1, false );
	}

	/**
	 * Personaliza las columnas de la tabla de administración de proyectos.
	 *
	 * @param array<string, string> $columns Columnas actuales.
	 * @return array<string, string>
	 */
	public function customize_admin_columns( mixed $columns ): array {
		if ( ! is_array( $columns ) ) {
			return array();
		}
		$new_columns = array();

		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$new_columns['cdp_portada'] = __( 'Portada', 'cartera-proyectos' );
			}

			$new_columns[ $key ] = $label;

			if ( 'title' === $key ) {
				$new_columns['cdp_estado']       = __( 'Estado', 'cartera-proyectos' );
				$new_columns['cdp_temporalidad'] = __( 'Periodo', 'cartera-proyectos' );
				$new_columns['cdp_ods']          = __( 'ODS', 'cartera-proyectos' );
			}
		}

		return $new_columns;
	}

	/**
	 * Renderiza el contenido de las columnas personalizadas en el listado de proyectos.
	 *
	 * @param string $column  Clave de la columna.
	 * @param int    $post_id ID del proyecto.
	 * @return void
	 */
	public function render_admin_columns( mixed $column, mixed $post_id ): void {
		$column  = (string) $column;
		$post_id = absint( $post_id );
		switch ( $column ) {
			case 'cdp_portada':
				if ( has_post_thumbnail( $post_id ) ) {
					echo wp_kses_post(
						get_the_post_thumbnail(
							$post_id,
							array( 64, 44 ),
							array(
								'style' => 'width:64px;height:44px;object-fit:cover;border-radius:6px;display:block;',
								'alt'   => esc_attr( get_the_title( $post_id ) ),
							)
						)
					);
				} else {
					echo '<span style="display:inline-flex;align-items:center;justify-content:center;width:64px;height:44px;background:#f1f5f9;border-radius:6px;color:#94a3b8;font-size:11px;">' . esc_html__( 'Sin img', 'cartera-proyectos' ) . '</span>';
				}
				break;

			case 'cdp_estado':
				$estado_raw = (string) get_post_meta( $post_id, '_cdp_estado', true );
				$anio_fin   = (string) get_post_meta( $post_id, '_cdp_anio_fin', true );
				$estado     = CDP_Security::resolve_effective_estado( $estado_raw, $anio_fin );
				if ( 'finalizado' === $estado ) {
					echo '<span class="cdp-admin-pill cdp-admin-pill--finalizado">' . esc_html__( 'Finalizado', 'cartera-proyectos' ) . '</span>';
				} else {
					echo '<span class="cdp-admin-pill cdp-admin-pill--activo">' . esc_html__( 'En ejecución', 'cartera-proyectos' ) . '</span>';
				}
				break;

			case 'cdp_temporalidad':
				$inicio  = (string) get_post_meta( $post_id, '_cdp_anio_inicio', true );
				$fin     = (string) get_post_meta( $post_id, '_cdp_anio_fin', true );
				$periodo = CDP_Security::format_periodo( $inicio, $fin );
				if ( '' !== $periodo ) {
					echo esc_html( $periodo );
				} else {
					echo '<span style="color:#94a3b8;">—</span>';
				}
				break;

			case 'cdp_ods':
				$ods_selected = get_post_meta( $post_id, '_cdp_ods', true );
				$ods_selected = CDP_Security::sanitize_ods_list( $ods_selected );
				$catalog      = CDP_Metaboxes::get_ods_catalog();

				if ( empty( $ods_selected ) ) {
					echo '<span style="color:#94a3b8;">—</span>';
					break;
				}

				echo '<div class="cdp-admin-ods-mini-list">';
				foreach ( $ods_selected as $ods_num ) {
					if ( ! isset( $catalog[ $ods_num ] ) ) {
						continue;
					}
					$ods = $catalog[ $ods_num ];
					printf(
						'<span class="cdp-admin-ods-mini" style="background-color:%1$s;" title="%2$s">%3$d</span>',
						esc_attr( $ods['color'] ),
						esc_attr( sprintf( 'ODS %d: %s', $ods_num, $ods['nombre'] ) ),
						(int) $ods_num
					);
				}
				echo '</div>';
				break;
		}
	}

	/**
	 * Campos de coordenadas opcionales al crear un término de Lugar / Territorio.
	 *
	 * @return void
	 */
	public function render_lugar_add_fields(): void {
		wp_nonce_field( 'cdp_save_lugar_coords', 'cdp_lugar_coords_nonce' );
		?>
		<div class="form-field">
			<label for="cdp_lugar_lat"><?php esc_html_e( 'Latitud (opcional para el Mapa del Perú)', 'cartera-proyectos' ); ?></label>
			<input type="text" name="cdp_lugar_lat" id="cdp_lugar_lat" value="" placeholder="-3.7491" />
			<p class="description"><?php esc_html_e( 'Si lo dejas vacío, el plugin detectará automáticamente los departamentos y ciudades principales del Perú.', 'cartera-proyectos' ); ?></p>
		</div>
		<div class="form-field">
			<label for="cdp_lugar_lng"><?php esc_html_e( 'Longitud (opcional para el Mapa del Perú)', 'cartera-proyectos' ); ?></label>
			<input type="text" name="cdp_lugar_lng" id="cdp_lugar_lng" value="" placeholder="-73.2538" />
		</div>
		<?php
	}

	/**
	 * Campos de coordenadas opcionales al editar un término de Lugar / Territorio.
	 *
	 * @param WP_Term $term Término actual.
	 * @return void
	 */
	public function render_lugar_edit_fields( mixed $term ): void {
		if ( ! $term instanceof WP_Term ) {
			return;
		}
		wp_nonce_field( 'cdp_save_lugar_coords', 'cdp_lugar_coords_nonce' );
		$lat = (string) get_term_meta( $term->term_id, '_cdp_lat', true );
		$lng = (string) get_term_meta( $term->term_id, '_cdp_lng', true );
		?>
		<tr class="form-field">
			<th scope="row"><label for="cdp_lugar_lat"><?php esc_html_e( 'Latitud (Mapa del Perú)', 'cartera-proyectos' ); ?></label></th>
			<td>
				<input type="text" name="cdp_lugar_lat" id="cdp_lugar_lat" value="<?php echo esc_attr( $lat ); ?>" placeholder="-3.7491" />
				<p class="description"><?php esc_html_e( 'Coordenada decimal opcional (ej. -3.7491 para Iquitos). Si queda vacío se usa el catálogo integrado del Perú.', 'cartera-proyectos' ); ?></p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="cdp_lugar_lng"><?php esc_html_e( 'Longitud (Mapa del Perú)', 'cartera-proyectos' ); ?></label></th>
			<td>
				<input type="text" name="cdp_lugar_lng" id="cdp_lugar_lng" value="<?php echo esc_attr( $lng ); ?>" placeholder="-73.2538" />
			</td>
		</tr>
		<?php
	}

	/**
	 * Guarda las coordenadas sanitizadas de un Lugar / Territorio.
	 *
	 * @param int $term_id ID del término.
	 * @return void
	 */
	public function save_lugar_coordinates( mixed $term_id ): void {
		$term_id = absint( $term_id );
		if ( $term_id <= 0 ) {
			return;
		}
		if ( ! isset( $_POST['cdp_lugar_coords_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['cdp_lugar_coords_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'cdp_save_lugar_coords' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}

		$lat_raw = isset( $_POST['cdp_lugar_lat'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['cdp_lugar_lat'] ) ) ) : '';
		$lng_raw = isset( $_POST['cdp_lugar_lng'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['cdp_lugar_lng'] ) ) ) : '';

		if ( '' !== $lat_raw && is_numeric( $lat_raw ) && (float) $lat_raw >= -90 && (float) $lat_raw <= 90 ) {
			update_term_meta( $term_id, '_cdp_lat', (string) (float) $lat_raw );
		} else {
			delete_term_meta( $term_id, '_cdp_lat' );
		}

		if ( '' !== $lng_raw && is_numeric( $lng_raw ) && (float) $lng_raw >= -180 && (float) $lng_raw <= 180 ) {
			update_term_meta( $term_id, '_cdp_lng', (string) (float) $lng_raw );
		} else {
			delete_term_meta( $term_id, '_cdp_lng' );
		}
	}

	/**
	 * Resuelve las coordenadas [lat, lng] de un término de Lugar en Perú.
	 *
	 * @param WP_Term $term Término de la taxonomía cdp_lugar.
	 * @return array{lat: float, lng: float}|null
	 */
	public static function resolve_lugar_coordinates( WP_Term $term ): ?array {
		$lat = get_term_meta( $term->term_id, '_cdp_lat', true );
		$lng = get_term_meta( $term->term_id, '_cdp_lng', true );

		if ( '' !== (string) $lat && '' !== (string) $lng && is_numeric( $lat ) && is_numeric( $lng ) ) {
			return array(
				'lat' => (float) $lat,
				'lng' => (float) $lng,
			);
		}

		$peru_places = array(
			// Departamentos / Regiones del Perú.
			'amazonas'          => array( -6.2317, -77.8690 ),
			'ancash'            => array( -9.5278, -77.5278 ),
			'apurimac'          => array( -13.6339, -72.8814 ),
			'arequipa'          => array( -16.4090, -71.5375 ),
			'ayacucho'          => array( -13.1631, -74.2236 ),
			'cajamarca'         => array( -7.1617, -78.5128 ),
			'callao'            => array( -12.0566, -77.1181 ),
			'cusco'             => array( -13.5319, -71.9675 ),
			'cuzco'             => array( -13.5319, -71.9675 ),
			'huancavelica'      => array( -12.7861, -74.9764 ),
			'huanuco'           => array( -9.9306, -76.2422 ),
			'ica'               => array( -14.0678, -75.7286 ),
			'junin'             => array( -12.0651, -75.2049 ),
			'la-libertad'       => array( -8.1116, -79.0288 ),
			'lambayeque'        => array( -6.7714, -79.8409 ),
			'lima'              => array( -12.0464, -77.0428 ),
			'loreto'            => array( -3.7491, -73.2538 ),
			'madre-de-dios'     => array( -12.5933, -69.1891 ),
			'moquegua'          => array( -17.1933, -70.9356 ),
			'pasco'             => array( -10.6833, -76.2567 ),
			'piura'             => array( -5.1945, -80.6328 ),
			'puno'              => array( -15.8402, -70.0219 ),
			'san-martin'        => array( -6.4869, -76.3650 ),
			'tacna'             => array( -18.0146, -70.2536 ),
			'tumbes'            => array( -3.5669, -80.4515 ),
			'ucayali'           => array( -8.3791, -74.5539 ),
			// Ciudades y distritos principales de intervención.
			'iquitos'           => array( -3.7491, -73.2538 ),
			'belen'             => array( -3.7655, -73.2494 ),
			'punchana'          => array( -3.7244, -73.2455 ),
			'san-juan-bautista' => array( -3.7845, -73.2852 ),
			'nauta'             => array( -4.5082, -73.5784 ),
			'yurimaguas'        => array( -5.9018, -76.1223 ),
			'requena'           => array( -5.0584, -73.8475 ),
			'contamana'         => array( -7.3490, -75.0124 ),
			'caballococha'      => array( -3.9063, -70.5162 ),
			'pucallpa'          => array( -8.3791, -74.5539 ),
			'tarapoto'          => array( -6.4869, -76.3650 ),
			'moyobamba'         => array( -6.0342, -76.9717 ),
			'chachapoyas'       => array( -6.2317, -77.8690 ),
			'bagua'             => array( -5.6376, -78.5312 ),
			'jaen'              => array( -5.7073, -78.8079 ),
			'trujillo'          => array( -8.1116, -79.0288 ),
			'chiclayo'          => array( -6.7714, -79.8409 ),
			'sullana'           => array( -4.9039, -80.6853 ),
			'talara'            => array( -4.5772, -81.2719 ),
			'chimbote'          => array( -9.0745, -78.5936 ),
			'huaraz'            => array( -9.5278, -77.5278 ),
			'huancayo'          => array( -12.0651, -75.2049 ),
			'satipo'            => array( -11.2522, -74.6386 ),
			'oxapampa'          => array( -10.5775, -75.4017 ),
			'abancay'           => array( -13.6339, -72.8814 ),
			'andahuaylas'       => array( -13.6556, -73.3872 ),
			'juliaca'           => array( -15.4997, -70.1333 ),
			'puerto-maldonado'  => array( -12.5933, -69.1891 ),
			'chincha'           => array( -13.4099, -76.1323 ),
			'nasca'             => array( -14.8310, -74.9389 ),
			'nazca'             => array( -14.8310, -74.9389 ),
			'quillabamba'       => array( -12.8669, -72.6939 ),
			'sicuani'           => array( -14.2694, -71.2261 ),
			'peru'              => array( -9.1900, -75.0152 ),
			'nacional'          => array( -9.1900, -75.0152 ),
		);

		$candidates = array(
			sanitize_title( $term->slug ),
			sanitize_title( remove_accents( $term->name ) ),
		);

		foreach ( $candidates as $key ) {
			if ( isset( $peru_places[ $key ] ) ) {
				return array(
					'lat' => $peru_places[ $key ][0],
					'lng' => $peru_places[ $key ][1],
				);
			}
			foreach ( $peru_places as $place_key => $coords ) {
				if ( '' !== $key && ( str_contains( $key, $place_key ) || str_contains( $place_key, $key ) ) ) {
					return array(
						'lat' => $coords[0],
						'lng' => $coords[1],
					);
				}
			}
		}

		// Si tiene término padre, intentar heredar sus coordenadas.
		if ( $term->parent > 0 ) {
			$parent_term = get_term( (int) $term->parent, 'cdp_lugar' );
			if ( $parent_term instanceof WP_Term ) {
				return self::resolve_lugar_coordinates( $parent_term );
			}
		}

		return null;
	}
}
