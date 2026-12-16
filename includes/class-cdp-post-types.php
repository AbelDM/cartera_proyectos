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
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 25,
			'menu_icon'           => 'dashicons-portfolio',
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => true,
			'can_export'          => true,
			'has_archive'         => false,
			'exclude_from_search' => false,
			'publicly_queryable'  => true,
			'show_in_rest'        => true,
			'capability_type'     => 'post',
			'rewrite'             => array(
				'slug'       => 'proyectos',
				'with_front' => false,
			),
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
				'hierarchical'      => true,
				'labels'            => $linea_labels,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'query_var'         => true,
				'rewrite'           => array(
					'slug'       => 'linea-accion',
					'with_front' => false,
				),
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
				'hierarchical'      => true,
				'labels'            => $lugar_labels,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'query_var'         => true,
				'rewrite'           => array(
					'slug'       => 'lugar-proyecto',
					'with_front' => false,
				),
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
	public function customize_admin_columns( array $columns ): array {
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
	public function render_admin_columns( string $column, int $post_id ): void {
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
				$estado = CDP_Security::sanitize_estado( (string) get_post_meta( $post_id, '_cdp_estado', true ) );
				if ( 'finalizado' === $estado ) {
					echo '<span class="cdp-admin-pill cdp-admin-pill--finalizado">' . esc_html__( 'Finalizado', 'cartera-proyectos' ) . '</span>';
				} else {
					echo '<span class="cdp-admin-pill cdp-admin-pill--activo">' . esc_html__( 'En ejecución', 'cartera-proyectos' ) . '</span>';
				}
				break;

			case 'cdp_temporalidad':
				$inicio = (string) get_post_meta( $post_id, '_cdp_anio_inicio', true );
				$fin    = (string) get_post_meta( $post_id, '_cdp_anio_fin', true );
				if ( '' !== $inicio || '' !== $fin ) {
					echo esc_html( trim( $inicio . ( '' !== $inicio && '' !== $fin ? ' – ' : '' ) . $fin ) );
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
}
