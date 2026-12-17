<?php
/**
 * Meta boxes institucionales, temporalidad, enlaces y selector visual de los 17 ODS.
 *
 * @package CarteraProyectos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase CDP_Metaboxes.
 */
class CDP_Metaboxes {

	/**
	 * Nombre de la acción del nonce para guardado de metadatos.
	 */
	private const NONCE_ACTION = 'cdp_guardar_ficha_proyecto';

	/**
	 * Nombre del campo nonce.
	 */
	private const NONCE_NAME = 'cdp_ficha_nonce';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post_cdp_proyecto', array( $this, 'save_meta_boxes' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Devuelve el catálogo oficial de los 17 Objetivos de Desarrollo Sostenible (ONU)
	 * en español con sus colores HEX institucionales y descripción breve.
	 *
	 * @return array<int, array{numero: int, nombre: string, color: string, descripcion: string}>
	 */
	public static function get_ods_catalog(): array {
		return array(
			1  => array(
				'numero'      => 1,
				'nombre'      => __( 'Fin de la pobreza', 'cartera-proyectos' ),
				'color'       => '#E5243B',
				'descripcion' => __( 'Poner fin a la pobreza en todas sus formas en todo el mundo, garantizando protección social y acceso equitativo a recursos y servicios básicos.', 'cartera-proyectos' ),
			),
			2  => array(
				'numero'      => 2,
				'nombre'      => __( 'Hambre cero', 'cartera-proyectos' ),
				'color'       => '#DDA63A',
				'descripcion' => __( 'Poner fin al hambre, lograr la seguridad alimentaria, mejorar la nutrición infantil y comunitaria y promover la agricultura sostenible.', 'cartera-proyectos' ),
			),
			3  => array(
				'numero'      => 3,
				'nombre'      => __( 'Salud y bienestar', 'cartera-proyectos' ),
				'color'       => '#4C9F38',
				'descripcion' => __( 'Garantizar una vida sana y promover el bienestar físico y emocional para todas las personas en todas las edades.', 'cartera-proyectos' ),
			),
			4  => array(
				'numero'      => 4,
				'nombre'      => __( 'Educación de calidad', 'cartera-proyectos' ),
				'color'       => '#C5192D',
				'descripcion' => __( 'Garantizar una educación inclusiva, equitativa y de calidad, promoviendo oportunidades de aprendizaje durante toda la vida.', 'cartera-proyectos' ),
			),
			5  => array(
				'numero'      => 5,
				'nombre'      => __( 'Igualdad de género', 'cartera-proyectos' ),
				'color'       => '#FF3A21',
				'descripcion' => __( 'Lograr la igualdad entre los géneros y empoderar a todas las mujeres y niñas, eliminando toda forma de discriminación y violencia.', 'cartera-proyectos' ),
			),
			6  => array(
				'numero'      => 6,
				'nombre'      => __( 'Agua limpia y saneamiento', 'cartera-proyectos' ),
				'color'       => '#26BDE2',
				'descripcion' => __( 'Garantizar la disponibilidad de agua segura, su gestión sostenible y el saneamiento digno para todas las comunidades.', 'cartera-proyectos' ),
			),
			7  => array(
				'numero'      => 7,
				'nombre'      => __( 'Energía asequible y no contaminante', 'cartera-proyectos' ),
				'color'       => '#FCC30B',
				'descripcion' => __( 'Garantizar el acceso a una energía asequible, segura, sostenible y moderna que impulse el desarrollo comunitario sin dañar el ambiente.', 'cartera-proyectos' ),
			),
			8  => array(
				'numero'      => 8,
				'nombre'      => __( 'Trabajo decente y crecimiento económico', 'cartera-proyectos' ),
				'color'       => '#A21942',
				'descripcion' => __( 'Promover el crecimiento económico inclusivo y sostenible, el empleo pleno y productivo y el trabajo decente para todos.', 'cartera-proyectos' ),
			),
			9  => array(
				'numero'      => 9,
				'nombre'      => __( 'Industria, innovación e infraestructura', 'cartera-proyectos' ),
				'color'       => '#FD6925',
				'descripcion' => __( 'Construir infraestructuras resilientes, promover la industrialización sostenible y fomentar la innovación tecnológica y social.', 'cartera-proyectos' ),
			),
			10 => array(
				'numero'      => 10,
				'nombre'      => __( 'Reducción de las desigualdades', 'cartera-proyectos' ),
				'color'       => '#DD1367',
				'descripcion' => __( 'Reducir la desigualdad en y entre los países, promoviendo la inclusión social, económica y política de todas las personas.', 'cartera-proyectos' ),
			),
			11 => array(
				'numero'      => 11,
				'nombre'      => __( 'Ciudades y comunidades sostenibles', 'cartera-proyectos' ),
				'color'       => '#FD9D24',
				'descripcion' => __( 'Lograr que las ciudades y los asentamientos humanos sean inclusivos, seguros, resilientes y sostenibles.', 'cartera-proyectos' ),
			),
			12 => array(
				'numero'      => 12,
				'nombre'      => __( 'Producción y consumo responsables', 'cartera-proyectos' ),
				'color'       => '#BF8B2E',
				'descripcion' => __( 'Garantizar modalidades de consumo y producción sostenibles, reduciendo residuos y usando los recursos naturales con responsabilidad.', 'cartera-proyectos' ),
			),
			13 => array(
				'numero'      => 13,
				'nombre'      => __( 'Acción por el clima', 'cartera-proyectos' ),
				'color'       => '#3F7E44',
				'descripcion' => __( 'Adoptar medidas urgentes para combatir el cambio climático y sus efectos, fortaleciendo la resiliencia y educación ambiental.', 'cartera-proyectos' ),
			),
			14 => array(
				'numero'      => 14,
				'nombre'      => __( 'Vida submarina', 'cartera-proyectos' ),
				'color'       => '#0A97D9',
				'descripcion' => __( 'Conservar y utilizar de forma sostenible los océanos, mares, ríos y recursos acuáticos para el desarrollo sostenible.', 'cartera-proyectos' ),
			),
			15 => array(
				'numero'      => 15,
				'nombre'      => __( 'Vida de ecosistemas terrestres', 'cartera-proyectos' ),
				'color'       => '#56C02B',
				'descripcion' => __( 'Proteger, restablecer y promover el uso sostenible de los bosques y ecosistemas terrestres, frenando la pérdida de biodiversidad.', 'cartera-proyectos' ),
			),
			16 => array(
				'numero'      => 16,
				'nombre'      => __( 'Paz, justicia e instituciones sólidas', 'cartera-proyectos' ),
				'color'       => '#00689D',
				'descripcion' => __( 'Promover sociedades pacíficas e inclusivas, proteger a la infancia contra toda violencia y construir instituciones transparentes y eficaces.', 'cartera-proyectos' ),
			),
			17 => array(
				'numero'      => 17,
				'nombre'      => __( 'Alianzas para lograr los objetivos', 'cartera-proyectos' ),
				'color'       => '#19486A',
				'descripcion' => __( 'Fortalecer los medios de implementación y revitalizar las alianzas institucionales, comunitarias e internacionales para el desarrollo sostenible.', 'cartera-proyectos' ),
			),
		);
	}

	/**
	 * Encola los estilos y scripts de administración únicamente en pantallas del plugin.
	 *
	 * @param string $hook_suffix Sufijo de la pantalla actual.
	 * @return void
	 */
	public function enqueue_admin_assets( mixed $hook_suffix ): void {
		$hook_suffix = (string) $hook_suffix;
		$screen      = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		$is_project_screen = ( 'cdp_proyecto' === $screen->post_type );
		$is_plugin_page    = str_contains( $hook_suffix, 'cdp-ajustes' ) || str_contains( $hook_suffix, 'cdp-acerca-de' );

		if ( ! $is_project_screen && ! $is_plugin_page ) {
			return;
		}

		if ( $is_project_screen || str_contains( $hook_suffix, 'cdp-ajustes' ) ) {
			wp_enqueue_media();
		}

		wp_enqueue_style(
			'cdp-admin-css',
			CDP_PLUGIN_URL . 'assets/css/cdp-admin.css',
			array(),
			CDP_VERSION
		);

		wp_enqueue_script(
			'cdp-admin-js',
			CDP_PLUGIN_URL . 'assets/js/cdp-admin.js',
			array(),
			CDP_VERSION,
			true
		);

		wp_localize_script(
			'cdp-admin-js',
			'cdpAdminL10n',
			array(
				'copiedText'        => __( '¡Shortcode copiado!', 'cartera-proyectos' ),
				'copyText'          => __( 'Copiar Shortcode', 'cartera-proyectos' ),
				'urlRequired'       => __( 'Has seleccionado redirigir a una URL externa. Por favor ingresa una URL válida (https://...).', 'cartera-proyectos' ),
				'odsCountText'      => __( 'ODS seleccionadas:', 'cartera-proyectos' ),
				'mediaTitleOds'     => __( 'Seleccionar ícono de ODS (SVG, PNG, JPG, WEBP)', 'cartera-proyectos' ),
				'mediaBtnOds'       => __( 'Usar este ícono', 'cartera-proyectos' ),
				'mediaTitleLogos'   => __( 'Seleccionar logo(s) institucional(es)', 'cartera-proyectos' ),
				'mediaBtnLogos'     => __( 'Agregar logo(s)', 'cartera-proyectos' ),
				'mediaTitleGallery' => __( 'Seleccionar fotos de referencia del proyecto', 'cartera-proyectos' ),
				'mediaBtnGallery'   => __( 'Agregar foto(s)', 'cartera-proyectos' ),
				'removeLabel'       => __( 'Quitar', 'cartera-proyectos' ),
				'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
				'adminNonce'        => wp_create_nonce( 'cdp_admin_nonce' ),
				'importingText'     => __( 'Importando datos de la página...', 'cartera-proyectos' ),
				'importedText'      => __( '¡Listo! Se importó título, descripción (solo texto) y enlace.', 'cartera-proyectos' ),
				'selectPageFirst'   => __( 'Primero selecciona una página existente en el desplegable.', 'cartera-proyectos' ),
				'importErrorText'   => __( 'No se pudieron importar los datos de la página.', 'cartera-proyectos' ),
				'leafletCss'        => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
				'leafletJs'         => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
			)
		);
	}

	/**
	 * Registra el meta box principal de ficha técnica del proyecto.
	 *
	 * @return void
	 */
	public function register_meta_boxes(): void {
		add_meta_box(
			'cdp_ficha_tecnica_proyecto',
			__( 'Ficha Técnica del Proyecto (Cartera de Proyectos)', 'cartera-proyectos' ),
			array( $this, 'render_meta_box' ),
			'cdp_proyecto',
			'normal',
			'high'
		);
	}

	/**
	 * Obtiene todos los metadatos estructurados y sanitizados de un proyecto.
	 *
	 * @param int $post_id ID del proyecto.
	 * @return array<string, mixed>
	 */
	public static function get_project_meta( int $post_id ): array {
		$estado_guardado = CDP_Security::sanitize_estado( (string) get_post_meta( $post_id, '_cdp_estado', true ) );
		$anio_fin        = CDP_Security::sanitize_anio_fin( (string) get_post_meta( $post_id, '_cdp_anio_fin', true ) );
		$estado_efectivo = CDP_Security::resolve_effective_estado( $estado_guardado, $anio_fin );

		return array(
			'estado'               => $estado_efectivo,
			'estado_guardado'      => $estado_guardado,
			'pagina_relacionada'   => absint( get_post_meta( $post_id, '_cdp_pagina_relacionada', true ) ),
			'url_externa'          => esc_url_raw( (string) get_post_meta( $post_id, '_cdp_url_externa', true ) ),
			'comportamiento_boton' => CDP_Security::sanitize_comportamiento( (string) get_post_meta( $post_id, '_cdp_comportamiento_boton', true ) ),
			'ejecutor'             => sanitize_text_field( (string) get_post_meta( $post_id, '_cdp_ejecutor', true ) ),
			'ejecutor_logos'       => CDP_Security::sanitize_logo_items( get_post_meta( $post_id, '_cdp_ejecutor_logos', true ) ),
			'co_ejecutor'          => sanitize_text_field( (string) get_post_meta( $post_id, '_cdp_co_ejecutor', true ) ),
			'apoyo'                => sanitize_textarea_field( (string) get_post_meta( $post_id, '_cdp_apoyo', true ) ),
			'apoyo_logos'          => CDP_Security::sanitize_logo_items( get_post_meta( $post_id, '_cdp_apoyo_logos', true ) ),
			'auspicio'             => sanitize_textarea_field( (string) get_post_meta( $post_id, '_cdp_auspicio', true ) ),
			'auspicio_logos'       => CDP_Security::sanitize_logo_items( get_post_meta( $post_id, '_cdp_auspicio_logos', true ) ),
			'anio_inicio'          => CDP_Security::sanitize_anio_inicio( (string) get_post_meta( $post_id, '_cdp_anio_inicio', true ) ),
			'anio_fin'             => $anio_fin,
			'ods'                  => CDP_Security::sanitize_ods_list( get_post_meta( $post_id, '_cdp_ods', true ) ),
			'alcance_nacional'     => ! empty( get_post_meta( $post_id, '_cdp_alcance_nacional', true ) ) ? 1 : 0,
			'pais_nombre'          => '' !== trim( (string) get_post_meta( $post_id, '_cdp_pais_nombre', true ) )
				? sanitize_text_field( (string) get_post_meta( $post_id, '_cdp_pais_nombre', true ) )
				: __( 'Perú', 'cartera-proyectos' ),
			'puntos_mapa'          => CDP_Security::sanitize_map_points( get_post_meta( $post_id, '_cdp_puntos_mapa', true ) ),
			'galeria'              => CDP_Security::sanitize_image_urls( get_post_meta( $post_id, '_cdp_galeria', true ) ),
		);
	}

	/**
	 * Resuelve la URL efectiva del proyecto: prioriza la página interna seleccionada
	 * y, si no existe, utiliza la URL manual.
	 *
	 * @param array<string, mixed> $meta Metadatos del proyecto.
	 * @return string
	 */
	public static function resolve_project_url( array $meta ): string {
		$page_id = absint( $meta['pagina_relacionada'] ?? 0 );
		if ( $page_id > 0 && 'publish' === get_post_status( $page_id ) ) {
			$permalink = get_permalink( $page_id );
			if ( is_string( $permalink ) && '' !== $permalink ) {
				return esc_url_raw( $permalink );
			}
		}

		return esc_url_raw( (string) ( $meta['url_externa'] ?? '' ) );
	}

	/**
	 * Renderiza el panel con pestañas de los campos personalizados del proyecto.
	 *
	 * @param WP_Post $post Objeto post actual.
	 * @return void
	 */
	public function render_meta_box( WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$meta    = self::get_project_meta( $post->ID );
		$catalog = self::get_ods_catalog();
		?>
		<div class="cdp-metabox-wrap" data-cdp-metabox>
			<div class="cdp-tabs-nav" role="tablist" aria-label="<?php esc_attr_e( 'Secciones de la ficha técnica', 'cartera-proyectos' ); ?>">
				<button type="button" class="cdp-tab-btn is-active" role="tab" aria-selected="true" data-cdp-tab="general">
					<span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
					<?php esc_html_e( 'Estado y Enlace', 'cartera-proyectos' ); ?>
				</button>
				<button type="button" class="cdp-tab-btn" role="tab" aria-selected="false" data-cdp-tab="institucional">
					<span class="dashicons dashicons-groups" aria-hidden="true"></span>
					<?php esc_html_e( 'Actores y Temporalidad', 'cartera-proyectos' ); ?>
				</button>
				<button type="button" class="cdp-tab-btn" role="tab" aria-selected="false" data-cdp-tab="ods">
					<span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span>
					<?php esc_html_e( 'ODS Vinculadas', 'cartera-proyectos' ); ?>
					<span class="cdp-tab-counter" data-cdp-ods-counter><?php echo esc_html( (string) count( $meta['ods'] ) ); ?></span>
				</button>
				<button type="button" class="cdp-tab-btn" role="tab" aria-selected="false" data-cdp-tab="mapa">
					<span class="dashicons dashicons-location-alt" aria-hidden="true"></span>
					<?php esc_html_e( 'Puntos en Mapa', 'cartera-proyectos' ); ?>
					<span class="cdp-tab-counter" data-cdp-points-counter><?php echo esc_html( (string) count( $meta['puntos_mapa'] ) ); ?></span>
				</button>
			</div>

			<!-- Pestaña 1: Estado y Enlace -->
			<div class="cdp-tab-panel is-active" role="tabpanel" data-cdp-panel="general">
				<div class="cdp-field-grid">
					<div class="cdp-field">
						<label for="cdp_estado"><?php esc_html_e( 'Estado del Proyecto', 'cartera-proyectos' ); ?></label>
						<select id="cdp_estado" name="cdp_estado" class="cdp-input">
							<option value="en_ejecucion" <?php selected( $meta['estado'], 'en_ejecucion' ); ?>>
								<?php esc_html_e( 'En ejecución', 'cartera-proyectos' ); ?>
							</option>
							<option value="finalizado" <?php selected( $meta['estado'], 'finalizado' ); ?>>
								<?php esc_html_e( 'Finalizado', 'cartera-proyectos' ); ?>
							</option>
						</select>
						<p class="cdp-field-help">
							<?php esc_html_e( 'Los proyectos finalizados siguen visibles en el catálogo con una insignia destacada de FINALIZADO.', 'cartera-proyectos' ); ?>
						</p>
					</div>

					<div class="cdp-field">
						<label for="cdp_comportamiento_boton"><?php esc_html_e( 'Comportamiento del botón "VER PROYECTO"', 'cartera-proyectos' ); ?></label>
						<select id="cdp_comportamiento_boton" name="cdp_comportamiento_boton" class="cdp-input" data-cdp-behavior-select>
							<option value="modal" <?php selected( $meta['comportamiento_boton'], 'modal' ); ?>>
								<?php esc_html_e( 'Abrir Modal con Ficha Técnica completa', 'cartera-proyectos' ); ?>
							</option>
							<option value="url" <?php selected( $meta['comportamiento_boton'], 'url' ); ?>>
								<?php esc_html_e( 'Redirigir directamente a la URL personalizable (nueva pestaña)', 'cartera-proyectos' ); ?>
							</option>
						</select>
						<p class="cdp-field-help">
							<?php esc_html_e( 'Si eliges modo Modal y agregas una URL externa, el modal incluirá un botón adicional hacia ese enlace.', 'cartera-proyectos' ); ?>
						</p>
					</div>
				</div>

				<?php
				$wp_pages = get_pages(
					array(
						'post_status' => 'publish',
						'sort_column' => 'post_title',
						'sort_order'  => 'ASC',
					)
				);
				?>
				<div class="cdp-field-grid">
					<div class="cdp-field">
						<label for="cdp_pagina_relacionada"><?php esc_html_e( 'Página existente del proyecto (opcional)', 'cartera-proyectos' ); ?></label>
						<select id="cdp_pagina_relacionada" name="cdp_pagina_relacionada" class="cdp-input" data-cdp-page-select>
							<option value="0"><?php esc_html_e( '— Ninguna (usar URL manual) —', 'cartera-proyectos' ); ?></option>
							<?php if ( is_array( $wp_pages ) ) : ?>
								<?php foreach ( $wp_pages as $wp_page ) : ?>
									<option value="<?php echo esc_attr( (string) $wp_page->ID ); ?>" <?php selected( (int) $meta['pagina_relacionada'], (int) $wp_page->ID ); ?>>
										<?php echo esc_html( $wp_page->post_title ); ?>
									</option>
								<?php endforeach; ?>
							<?php endif; ?>
						</select>
						<p class="cdp-field-help">
							<?php esc_html_e( 'Selecciona una página ya creada en tu WordPress para enlazarla automáticamente o importar su título, descripción, extracto e imagen.', 'cartera-proyectos' ); ?>
						</p>
						<div class="cdp-import-row">
							<button type="button" class="button button-secondary" data-cdp-import-page>
								<span class="dashicons dashicons-download" aria-hidden="true" style="vertical-align:text-bottom;margin-right:3px;"></span>
								<?php esc_html_e( 'Importar datos desde esta página', 'cartera-proyectos' ); ?>
							</button>
							<span class="cdp-import-status" data-cdp-import-status hidden></span>
						</div>
					</div>

					<div class="cdp-field">
						<label for="cdp_url_externa"><?php esc_html_e( 'URL Manual ("Ver más")', 'cartera-proyectos' ); ?></label>
						<input
							type="url"
							id="cdp_url_externa"
							name="cdp_url_externa"
							class="cdp-input"
							value="<?php echo esc_url( $meta['url_externa'] ); ?>"
							placeholder="https://ejemplo.org/proyecto-detalle"
							data-cdp-url-input
						/>
						<p class="cdp-field-help">
							<?php esc_html_e( 'Se utiliza si no seleccionaste una página existente (landing externa, informe o micrositio).', 'cartera-proyectos' ); ?>
						</p>
						<p class="cdp-field-warning" data-cdp-url-warning hidden></p>
					</div>
				</div>

				<div class="cdp-section-heading" style="margin-top:16px;"><?php esc_html_e( 'Imágenes de Referencia del Proyecto (Popup — opcional)', 'cartera-proyectos' ); ?></div>
				<div class="cdp-gallery-picker" data-cdp-gallery-picker>
					<div class="cdp-logos-picker__header">
						<span class="cdp-logos-picker__label"><?php esc_html_e( 'Sube fotos de campo, actividades o evidencias para mostrar una galería interactiva dentro del popup.', 'cartera-proyectos' ); ?></span>
						<button type="button" class="button button-secondary" data-cdp-add-gallery>
							<?php esc_html_e( '+ Subir / Seleccionar fotos', 'cartera-proyectos' ); ?>
						</button>
					</div>
					<div class="cdp-gallery-picker__grid" data-cdp-gallery-list>
						<?php foreach ( $meta['galeria'] as $img_url ) : ?>
							<div class="cdp-gallery-thumb" data-cdp-gallery-item>
								<img src="<?php echo esc_url( $img_url ); ?>" alt="" />
								<input type="hidden" name="cdp_galeria[]" value="<?php echo esc_url( $img_url ); ?>" />
								<button type="button" class="cdp-logo-thumb__remove" data-cdp-remove-gallery aria-label="<?php esc_attr_e( 'Quitar foto', 'cartera-proyectos' ); ?>">&times;</button>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<!-- Pestaña 2: Actores y Temporalidad -->
			<div class="cdp-tab-panel" role="tabpanel" data-cdp-panel="institucional">
				<div class="cdp-section-heading"><?php esc_html_e( 'Periodo del Proyecto', 'cartera-proyectos' ); ?></div>
				<div class="cdp-field-grid">
					<div class="cdp-field">
						<label for="cdp_anio_inicio"><?php esc_html_e( 'Inicio / Periodo (meses o año)', 'cartera-proyectos' ); ?></label>
						<input
							type="text"
							id="cdp_anio_inicio"
							name="cdp_anio_inicio"
							class="cdp-input"
							maxlength="40"
							value="<?php echo esc_attr( $meta['anio_inicio'] ); ?>"
							placeholder="<?php esc_attr_e( 'Ej. 2024, Marzo 2025 o Ene – Jun 2025', 'cartera-proyectos' ); ?>"
						/>
						<p class="cdp-field-help"><?php esc_html_e( 'Si el proyecto se ejecutó en un solo año o pocos meses, puedes escribirlo aquí y dejar Fin vacío.', 'cartera-proyectos' ); ?></p>
					</div>

					<div class="cdp-field">
						<label for="cdp_anio_fin"><?php esc_html_e( 'Finalización (opcional)', 'cartera-proyectos' ); ?></label>
						<input
							type="text"
							id="cdp_anio_fin"
							name="cdp_anio_fin"
							class="cdp-input"
							maxlength="40"
							value="<?php echo esc_attr( $meta['anio_fin'] ); ?>"
							placeholder="<?php esc_attr_e( 'Ej. 2026, Dic 2025 o En curso', 'cartera-proyectos' ); ?>"
						/>
					</div>
				</div>

				<div class="cdp-section-heading"><?php esc_html_e( 'Actores e Institucionalidad', 'cartera-proyectos' ); ?></div>
				<div class="cdp-field-grid">
					<div class="cdp-field">
						<label for="cdp_ejecutor"><?php esc_html_e( 'Ejecutor (texto / referencia)', 'cartera-proyectos' ); ?></label>
						<input
							type="text"
							id="cdp_ejecutor"
							name="cdp_ejecutor"
							class="cdp-input"
							value="<?php echo esc_attr( $meta['ejecutor'] ); ?>"
							placeholder="<?php esc_attr_e( 'Ej. Organización principal ejecutora', 'cartera-proyectos' ); ?>"
						/>
						<?php $this->render_logos_uploader( 'cdp_ejecutor_logos', __( 'Logo(s) de Ejecutor', 'cartera-proyectos' ), $meta['ejecutor_logos'] ); ?>
					</div>

					<div class="cdp-field">
						<label for="cdp_co_ejecutor"><?php esc_html_e( 'Co-ejecutor (opcional)', 'cartera-proyectos' ); ?></label>
						<input
							type="text"
							id="cdp_co_ejecutor"
							name="cdp_co_ejecutor"
							class="cdp-input"
							value="<?php echo esc_attr( $meta['co_ejecutor'] ); ?>"
							placeholder="<?php esc_attr_e( 'Ej. Entidad co-ejecutora aliada', 'cartera-proyectos' ); ?>"
						/>
					</div>
				</div>

				<div class="cdp-field-grid">
					<div class="cdp-field">
						<label for="cdp_apoyo"><?php esc_html_e( 'Con el apoyo de (texto opcional)', 'cartera-proyectos' ); ?></label>
						<textarea
							id="cdp_apoyo"
							name="cdp_apoyo"
							rows="2"
							class="cdp-input"
							placeholder="<?php esc_attr_e( 'Aliados técnicos, gobiernos locales o entidades cooperantes...', 'cartera-proyectos' ); ?>"
						><?php echo esc_textarea( $meta['apoyo'] ); ?></textarea>
						<?php $this->render_logos_uploader( 'cdp_apoyo_logos', __( 'Logo(s) — Con el apoyo de', 'cartera-proyectos' ), $meta['apoyo_logos'] ); ?>
					</div>

					<div class="cdp-field">
						<label for="cdp_auspicio"><?php esc_html_e( 'Con el auspicio de (texto opcional)', 'cartera-proyectos' ); ?></label>
						<textarea
							id="cdp_auspicio"
							name="cdp_auspicio"
							rows="2"
							class="cdp-input"
							placeholder="<?php esc_attr_e( 'Financiadores, agencias de cooperación o auspiciadores...', 'cartera-proyectos' ); ?>"
						><?php echo esc_textarea( $meta['auspicio'] ); ?></textarea>
						<?php $this->render_logos_uploader( 'cdp_auspicio_logos', __( 'Logo(s) — Con el auspicio de', 'cartera-proyectos' ), $meta['auspicio_logos'] ); ?>
					</div>
				</div>
			</div>

			<!-- Pestaña 3: ODS Vinculadas -->
			<div class="cdp-tab-panel" role="tabpanel" data-cdp-panel="ods">
				<div class="cdp-ods-toolbar">
					<p class="cdp-ods-summary">
						<?php esc_html_e( 'Selecciona uno o más Objetivos de Desarrollo Sostenible (ONU) alineados a este proyecto.', 'cartera-proyectos' ); ?>
					</p>
					<button type="button" class="button button-secondary cdp-ods-clear" data-cdp-ods-clear>
						<?php esc_html_e( 'Limpiar selección', 'cartera-proyectos' ); ?>
					</button>
				</div>

				<div class="cdp-ods-grid">
					<?php foreach ( $catalog as $ods_num => $ods ) : ?>
						<?php $is_checked = in_array( $ods_num, $meta['ods'], true ); ?>
						<label
							class="cdp-ods-card <?php echo $is_checked ? 'is-selected' : ''; ?>"
							style="--cdp-ods-color: <?php echo esc_attr( $ods['color'] ); ?>;"
						>
							<input
								type="checkbox"
								name="cdp_ods[]"
								value="<?php echo esc_attr( (string) $ods_num ); ?>"
								class="cdp-ods-checkbox"
								<?php checked( $is_checked ); ?>
							/>
							<span class="cdp-ods-num"><?php echo esc_html( (string) $ods_num ); ?></span>
							<span class="cdp-ods-name"><?php echo esc_html( $ods['nombre'] ); ?></span>
							<span class="cdp-ods-check" aria-hidden="true">&#10003;</span>
						</label>
					<?php endforeach; ?>
				</div>
			</div>

			<!-- Pestaña 4: Puntos de Intervención Manuales en el Mapa del Perú -->
			<div class="cdp-tab-panel" role="tabpanel" data-cdp-panel="mapa" data-cdp-map-points-wrap>
				<div class="cdp-national-box">
					<label for="cdp_alcance_nacional">
						<input
							type="checkbox"
							id="cdp_alcance_nacional"
							name="cdp_alcance_nacional"
							value="1"
							<?php checked( ! empty( $meta['alcance_nacional'] ) ); ?>
						/>
						<?php esc_html_e( 'Alcance Nacional (mostrar todo el país en el mapa)', 'cartera-proyectos' ); ?>
					</label>
					<input
						type="text"
						id="cdp_pais_nombre"
						name="cdp_pais_nombre"
						class="cdp-input"
						value="<?php echo esc_attr( (string) $meta['pais_nombre'] ); ?>"
						placeholder="<?php esc_attr_e( 'Ej. Perú', 'cartera-proyectos' ); ?>"
					/>
				</div>

				<div class="cdp-ods-toolbar">
					<p class="cdp-ods-summary">
						<?php esc_html_e( 'Haz clic directamente sobre el mapa del Perú para marcar uno o varios puntos exactos de intervención de este proyecto (o agrégalos manualmente). Si no agregas puntos aquí, el mapa usará los términos de Lugares / Territorios.', 'cartera-proyectos' ); ?>
					</p>
					<button type="button" class="button button-secondary" data-cdp-add-point>
						<?php esc_html_e( '+ Agregar punto manual', 'cartera-proyectos' ); ?>
					</button>
				</div>

				<div class="cdp-admin-map-canvas" data-cdp-admin-map></div>

				<?php $saved_points = self::get_saved_map_points(); ?>
				<?php if ( ! empty( $saved_points ) ) : ?>
					<div class="cdp-saved-points-box">
						<span class="cdp-saved-points-box__label"><?php esc_html_e( 'Lugares de intervención guardados (haz clic para agregar a este proyecto):', 'cartera-proyectos' ); ?></span>
						<div class="cdp-saved-points-chips">
							<?php foreach ( $saved_points as $sp ) : ?>
								<button
									type="button"
									class="cdp-saved-point-chip"
									data-cdp-reuse-point
									data-nombre="<?php echo esc_attr( $sp['nombre'] ); ?>"
									data-lat="<?php echo esc_attr( (string) $sp['lat'] ); ?>"
									data-lng="<?php echo esc_attr( (string) $sp['lng'] ); ?>"
									data-nota="<?php echo esc_attr( $sp['nota'] ); ?>"
									data-dirigido="<?php echo esc_attr( (string) ( $sp['dirigido_a'] ?? '' ) ); ?>"
								>
									<span class="dashicons dashicons-location" aria-hidden="true"></span>
									<span><?php echo esc_html( $sp['nombre'] ); ?></span>
								</button>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<div class="cdp-points-list" data-cdp-points-list>
					<?php foreach ( $meta['puntos_mapa'] as $point ) : ?>
						<?php
						$pt_fotos    = is_array( $point['fotos'] ?? null ) ? $point['fotos'] : array();
						$pt_dirigido = (string) ( $point['dirigido_a'] ?? '' );
						?>
						<div class="cdp-point-row" data-cdp-point-item>
							<div class="cdp-point-row__top">
								<input type="text" name="cdp_point_nombre[]" value="<?php echo esc_attr( $point['nombre'] ); ?>" placeholder="<?php esc_attr_e( 'Nombre del lugar / comunidad', 'cartera-proyectos' ); ?>" class="cdp-input" />
								<input type="text" name="cdp_point_lat[]" value="<?php echo esc_attr( (string) $point['lat'] ); ?>" placeholder="Lat (ej. -3.7491)" class="cdp-input" data-cdp-point-lat />
								<input type="text" name="cdp_point_lng[]" value="<?php echo esc_attr( (string) $point['lng'] ); ?>" placeholder="Lng (ej. -73.2538)" class="cdp-input" data-cdp-point-lng />
								<button type="button" class="button button-link-delete" data-cdp-remove-point aria-label="<?php esc_attr_e( 'Quitar punto', 'cartera-proyectos' ); ?>">&times;</button>
							</div>
							<div class="cdp-point-row__mid">
								<input type="text" name="cdp_point_dirigido[]" value="<?php echo esc_attr( $pt_dirigido ); ?>" placeholder="<?php esc_attr_e( 'Dirigido a (ej. Niñas, niños, familias, docentes...)', 'cartera-proyectos' ); ?>" class="cdp-input" />
								<input type="text" name="cdp_point_nota[]" value="<?php echo esc_attr( $point['nota'] ); ?>" placeholder="<?php esc_attr_e( 'Nota opcional (sede, escuela, comunidad...)', 'cartera-proyectos' ); ?>" class="cdp-input" />
							</div>
							<div class="cdp-point-row__photos" data-cdp-point-photos-wrap>
								<input type="hidden" name="cdp_point_fotos[]" value="<?php echo esc_attr( implode( ',', $pt_fotos ) ); ?>" data-cdp-point-fotos-input />
								<button type="button" class="button button-small" data-cdp-point-add-photos>
									<?php esc_html_e( '+ Foto(s) del lugar (opcional)', 'cartera-proyectos' ); ?>
								</button>
								<div class="cdp-point-photos-preview" data-cdp-point-photos-list>
									<?php foreach ( $pt_fotos as $foto_url ) : ?>
										<span class="cdp-point-photo-thumb" data-photo-url="<?php echo esc_url( $foto_url ); ?>">
											<img src="<?php echo esc_url( $foto_url ); ?>" alt="" />
											<button type="button" class="cdp-point-photo-del" data-cdp-point-del-photo>&times;</button>
										</span>
									<?php endforeach; ?>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Valida permisos, nonces y guarda los metadatos sanitizados del proyecto.
	 *
	 * @param int     $post_id ID del post.
	 * @param WP_Post $post    Objeto post.
	 * @return void
	 */
	public function save_meta_boxes( mixed $post_id, mixed $post = null ): void {
		$post_id = absint( $post_id );
		if ( $post_id <= 0 || ! $post instanceof WP_Post ) {
			return;
		}
		// 1. Verificar existencia y validez del nonce.
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		// 2. Evitar guardado en autoguardado o revisiones.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || 'cdp_proyecto' !== $post->post_type ) {
			return;
		}

		// 3. Verificar capacidades del usuario actual.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// 4. Sanitizar y guardar cada campo.
		$estado = isset( $_POST['cdp_estado'] )
			? CDP_Security::sanitize_estado( (string) wp_unslash( $_POST['cdp_estado'] ) )
			: 'en_ejecucion';
		update_post_meta( $post_id, '_cdp_estado', $estado );

		$comportamiento = isset( $_POST['cdp_comportamiento_boton'] )
			? CDP_Security::sanitize_comportamiento( (string) wp_unslash( $_POST['cdp_comportamiento_boton'] ) )
			: 'modal';
		update_post_meta( $post_id, '_cdp_comportamiento_boton', $comportamiento );

		$pagina_relacionada = isset( $_POST['cdp_pagina_relacionada'] )
			? absint( $_POST['cdp_pagina_relacionada'] )
			: 0;
		update_post_meta( $post_id, '_cdp_pagina_relacionada', $pagina_relacionada );

		$url_externa = isset( $_POST['cdp_url_externa'] )
			? esc_url_raw( trim( (string) wp_unslash( $_POST['cdp_url_externa'] ) ) )
			: '';
		update_post_meta( $post_id, '_cdp_url_externa', $url_externa );

		$ejecutor = isset( $_POST['cdp_ejecutor'] )
			? sanitize_text_field( (string) wp_unslash( $_POST['cdp_ejecutor'] ) )
			: '';
		update_post_meta( $post_id, '_cdp_ejecutor', $ejecutor );

		$co_ejecutor = isset( $_POST['cdp_co_ejecutor'] )
			? sanitize_text_field( (string) wp_unslash( $_POST['cdp_co_ejecutor'] ) )
			: '';
		update_post_meta( $post_id, '_cdp_co_ejecutor', $co_ejecutor );

		$apoyo = isset( $_POST['cdp_apoyo'] )
			? sanitize_textarea_field( (string) wp_unslash( $_POST['cdp_apoyo'] ) )
			: '';
		update_post_meta( $post_id, '_cdp_apoyo', $apoyo );

		$auspicio = isset( $_POST['cdp_auspicio'] )
			? sanitize_textarea_field( (string) wp_unslash( $_POST['cdp_auspicio'] ) )
			: '';
		update_post_meta( $post_id, '_cdp_auspicio', $auspicio );

		$anio_inicio = isset( $_POST['cdp_anio_inicio'] )
			? CDP_Security::sanitize_anio_inicio( (string) wp_unslash( $_POST['cdp_anio_inicio'] ) )
			: '';
		update_post_meta( $post_id, '_cdp_anio_inicio', $anio_inicio );

		$anio_fin = isset( $_POST['cdp_anio_fin'] )
			? CDP_Security::sanitize_anio_fin( (string) wp_unslash( $_POST['cdp_anio_fin'] ) )
			: '';
		update_post_meta( $post_id, '_cdp_anio_fin', $anio_fin );

		$raw_ods = isset( $_POST['cdp_ods'] ) && is_array( $_POST['cdp_ods'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['cdp_ods'] ) )
			: array();
		$ods     = CDP_Security::sanitize_ods_list( $raw_ods );
		update_post_meta( $post_id, '_cdp_ods', $ods );

		$logo_fields = array(
			'cdp_ejecutor_logos' => '_cdp_ejecutor_logos',
			'cdp_apoyo_logos'    => '_cdp_apoyo_logos',
			'cdp_auspicio_logos' => '_cdp_auspicio_logos',
		);

		foreach ( $logo_fields as $post_key => $meta_key ) {
			$urls_key  = $post_key . '_url';
			$links_key = $post_key . '_link';

			$raw_urls  = isset( $_POST[ $urls_key ] ) && is_array( $_POST[ $urls_key ] )
				? array_map( 'esc_url_raw', wp_unslash( $_POST[ $urls_key ] ) )
				: array();
			$raw_links = isset( $_POST[ $links_key ] ) && is_array( $_POST[ $links_key ] )
				? array_map( 'esc_url_raw', wp_unslash( $_POST[ $links_key ] ) )
				: array();

			$items = array();
			foreach ( $raw_urls as $idx => $logo_url ) {
				$items[] = array(
					'url'  => (string) $logo_url,
					'link' => isset( $raw_links[ $idx ] ) ? (string) $raw_links[ $idx ] : '',
				);
			}

			update_post_meta( $post_id, $meta_key, CDP_Security::sanitize_logo_items( $items ) );
		}

		// Guardar alcance nacional y puntos manuales de intervención en el mapa.
		$alcance_nacional = ! empty( $_POST['cdp_alcance_nacional'] ) ? 1 : 0;
		update_post_meta( $post_id, '_cdp_alcance_nacional', $alcance_nacional );

		$pais_nombre = isset( $_POST['cdp_pais_nombre'] )
			? sanitize_text_field( (string) wp_unslash( $_POST['cdp_pais_nombre'] ) )
			: __( 'Perú', 'cartera-proyectos' );
		if ( '' === $pais_nombre ) {
			$pais_nombre = __( 'Perú', 'cartera-proyectos' );
		}
		update_post_meta( $post_id, '_cdp_pais_nombre', $pais_nombre );

		$p_nombres = isset( $_POST['cdp_point_nombre'] ) && is_array( $_POST['cdp_point_nombre'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['cdp_point_nombre'] ) )
			: array();
		$p_lats    = isset( $_POST['cdp_point_lat'] ) && is_array( $_POST['cdp_point_lat'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['cdp_point_lat'] ) )
			: array();
		$p_lngs    = isset( $_POST['cdp_point_lng'] ) && is_array( $_POST['cdp_point_lng'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['cdp_point_lng'] ) )
			: array();
		$p_notas     = isset( $_POST['cdp_point_nota'] ) && is_array( $_POST['cdp_point_nota'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['cdp_point_nota'] ) )
			: array();
		$p_dirigidos = isset( $_POST['cdp_point_dirigido'] ) && is_array( $_POST['cdp_point_dirigido'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['cdp_point_dirigido'] ) )
			: array();
		$p_fotos     = isset( $_POST['cdp_point_fotos'] ) && is_array( $_POST['cdp_point_fotos'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['cdp_point_fotos'] ) )
			: array();

		$raw_points = array();
		$count_pts  = max( count( $p_nombres ), count( $p_lats ), count( $p_lngs ) );
		for ( $i = 0; $i < $count_pts; $i++ ) {
			$raw_points[] = array(
				'nombre'     => $p_nombres[ $i ] ?? '',
				'lat'        => $p_lats[ $i ] ?? '',
				'lng'        => $p_lngs[ $i ] ?? '',
				'nota'       => $p_notas[ $i ] ?? '',
				'dirigido_a' => $p_dirigidos[ $i ] ?? '',
				'fotos'      => $p_fotos[ $i ] ?? '',
			);
		}
		$clean_points = CDP_Security::sanitize_map_points( $raw_points );
		update_post_meta( $post_id, '_cdp_puntos_mapa', $clean_points );
		if ( ! empty( $clean_points ) ) {
			self::merge_saved_map_points( $clean_points );
		}

		// Guardar galería de imágenes de referencia del popup.
		$raw_galeria = isset( $_POST['cdp_galeria'] ) && is_array( $_POST['cdp_galeria'] )
			? array_map( 'esc_url_raw', wp_unslash( $_POST['cdp_galeria'] ) )
			: array();
		update_post_meta( $post_id, '_cdp_galeria', CDP_Security::sanitize_image_urls( $raw_galeria ) );
	}

	/**
	 * Devuelve la biblioteca global de puntos de intervención guardados para reutilizar.
	 * Si aún no se sincronizaron proyectos previos, los recopila automáticamente una sola vez.
	 *
	 * @return array<int, array{nombre: string, lat: float, lng: float, nota: string, dirigido_a: string, fotos: array<int, string>}>
	 */
	public static function get_saved_map_points(): array {
		$saved  = get_option( 'cdp_saved_map_points', array() );
		$clean  = CDP_Security::sanitize_map_points( $saved );
		$synced = (int) get_option( 'cdp_saved_points_synced', 0 );

		if ( 0 === $synced ) {
			$project_ids = get_posts(
				array(
					'post_type'      => 'cdp_proyecto',
					'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
					'posts_per_page' => 200,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);

			$collected = $clean;
			foreach ( $project_ids as $pid ) {
				$pts = CDP_Security::sanitize_map_points( get_post_meta( (int) $pid, '_cdp_puntos_mapa', true ) );
				if ( ! empty( $pts ) ) {
					$collected = array_merge( $collected, $pts );
				}
			}

			update_option( 'cdp_saved_points_synced', 1, false );
			if ( ! empty( $collected ) ) {
				self::merge_saved_map_points( $collected );
				$clean = CDP_Security::sanitize_map_points( get_option( 'cdp_saved_map_points', array() ) );
			}
		}

		return $clean;
	}

	/**
	 * Fusiona nuevos puntos de intervención en la biblioteca global evitando duplicados.
	 *
	 * @param array<int, array<string, mixed>> $new_points Puntos nuevos.
	 * @return void
	 */
	public static function merge_saved_map_points( array $new_points ): void {
		$existing = CDP_Security::sanitize_map_points( get_option( 'cdp_saved_map_points', array() ) );
		$index    = array();

		foreach ( $existing as $pt ) {
			$key           = strtolower( trim( $pt['nombre'] ) ) . '|' . round( (float) $pt['lat'], 4 ) . '|' . round( (float) $pt['lng'], 4 );
			$index[ $key ] = $pt;
		}

		foreach ( CDP_Security::sanitize_map_points( $new_points ) as $pt ) {
			$key = strtolower( trim( $pt['nombre'] ) ) . '|' . round( (float) $pt['lat'], 4 ) . '|' . round( (float) $pt['lng'], 4 );
			// Guardar en la biblioteca global el punto reutilizable (nombre, coordenadas y referencia).
			$index[ $key ] = array(
				'nombre'     => $pt['nombre'],
				'lat'        => $pt['lat'],
				'lng'        => $pt['lng'],
				'nota'       => $pt['nota'],
				'dirigido_a' => $pt['dirigido_a'],
				'fotos'      => array(),
			);
		}

		update_option( 'cdp_saved_map_points', array_values( $index ), false );
	}

	/**
	 * Renderiza el selector visual múltiple de logos con enlace opcional por logo.
	 *
	 * @param string                                      $field_name Nombre base del campo POST.
	 * @param string                                      $label      Etiqueta descriptiva.
	 * @param array<int, array{url: string, link: string}> $logos      Lista de logos guardados.
	 * @return void
	 */
	private function render_logos_uploader( string $field_name, string $label, array $logos ): void {
		?>
		<div class="cdp-logos-picker" data-cdp-logos-picker data-field-name="<?php echo esc_attr( $field_name ); ?>">
			<div class="cdp-logos-picker__header">
				<span class="cdp-logos-picker__label"><?php echo esc_html( $label ); ?></span>
				<button type="button" class="button button-small" data-cdp-add-logos>
					<?php esc_html_e( '+ Subir / Seleccionar logo(s)', 'cartera-proyectos' ); ?>
				</button>
			</div>
			<div class="cdp-logos-picker__list" data-cdp-logos-list>
				<?php foreach ( $logos as $logo ) : ?>
					<div class="cdp-logo-row" data-cdp-logo-item>
						<div class="cdp-logo-thumb">
							<img src="<?php echo esc_url( $logo['url'] ); ?>" alt="" />
							<input type="hidden" name="<?php echo esc_attr( $field_name ); ?>_url[]" value="<?php echo esc_url( $logo['url'] ); ?>" />
							<button type="button" class="cdp-logo-thumb__remove" data-cdp-remove-logo aria-label="<?php esc_attr_e( 'Quitar logo', 'cartera-proyectos' ); ?>">&times;</button>
						</div>
						<input
							type="url"
							name="<?php echo esc_attr( $field_name ); ?>_link[]"
							value="<?php echo esc_url( $logo['link'] ); ?>"
							placeholder="<?php esc_attr_e( 'Enlace opcional al hacer clic (https://...)', 'cartera-proyectos' ); ?>"
							class="cdp-logo-link-input"
						/>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
