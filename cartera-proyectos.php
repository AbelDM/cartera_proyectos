<?php
/**
 * Plugin Name:       Cartera de Proyectos
 * Plugin URI:        https://github.com/AbelDM/cartera_proyectos
 * Description:       Gestiona y exhibe un portafolio profesional de proyectos sociales, ambientales e institucionales con filtros AJAX, trazabilidad de aliados y alineamiento visual a los 17 ODS de la ONU.
 * Version:           1.11.0
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            Abel Daza
 * Author URI:        https://wa.me/51994447715
 * Update URI:        https://github.com/AbelDM/wp-plugins-updates
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cartera-proyectos
 * Domain Path:       /languages
 *
 * @package CarteraProyectos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Constantes globales del plugin.
 */
define( 'CDP_VERSION', '1.11.0' );
define( 'CDP_PLUGIN_FILE', __FILE__ );
define( 'CDP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CDP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CDP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'CDP_OPTION_SETTINGS', 'cdp_settings' );
define( 'CDP_MAX_POSTS_PER_PAGE', 48 );
define( 'CDP_UPDATE_URL', 'https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/cartera-proyectos/info.json' );

/**
 * Carga de dependencias del plugin.
 */
require_once CDP_PLUGIN_DIR . 'includes/class-cdp-security.php';
require_once CDP_PLUGIN_DIR . 'includes/class-cdp-post-types.php';
require_once CDP_PLUGIN_DIR . 'includes/class-cdp-metaboxes.php';
require_once CDP_PLUGIN_DIR . 'includes/class-cdp-admin-pages.php';
require_once CDP_PLUGIN_DIR . 'includes/class-cdp-shortcode.php';
require_once CDP_PLUGIN_DIR . 'includes/class-cdp-wpbakery.php';
require_once CDP_PLUGIN_DIR . 'includes/class-cdp-ajax.php';
require_once CDP_PLUGIN_DIR . 'includes/class-cdp-updater.php';

/**
 * Clase principal de arranque (Singleton) de Cartera de Proyectos.
 */
final class CDP_Plugin {

	/**
	 * Instancia única de la clase.
	 *
	 * @var CDP_Plugin|null
	 */
	private static ?CDP_Plugin $instance = null;

	/**
	 * Instancia de seguridad.
	 *
	 * @var CDP_Security
	 */
	public CDP_Security $security;

	/**
	 * Instancia de CPT y taxonomías.
	 *
	 * @var CDP_Post_Types
	 */
	public CDP_Post_Types $post_types;

	/**
	 * Instancia de meta boxes.
	 *
	 * @var CDP_Metaboxes
	 */
	public CDP_Metaboxes $metaboxes;

	/**
	 * Instancia de páginas de administración.
	 *
	 * @var CDP_Admin_Pages
	 */
	public CDP_Admin_Pages $admin_pages;

	/**
	 * Instancia de shortcode.
	 *
	 * @var CDP_Shortcode
	 */
	public CDP_Shortcode $shortcode;

	/**
	 * Instancia de integración WPBakery Page Builder (slider minimalista).
	 *
	 * @var CDP_WPBakery
	 */
	public CDP_WPBakery $wpbakery;

	/**
	 * Instancia de endpoints AJAX.
	 *
	 * @var CDP_Ajax
	 */
	public CDP_Ajax $ajax;

	/**
	 * Instancia de actualizaciones automáticas.
	 *
	 * @var CDP_Updater
	 */
	public CDP_Updater $updater;

	/**
	 * Obtiene la instancia única del plugin.
	 *
	 * @return CDP_Plugin
	 */
	public static function get_instance(): CDP_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor privado para patrón Singleton.
	 */
	private function __construct() {
		$this->security    = new CDP_Security();
		$this->post_types  = new CDP_Post_Types();
		$this->metaboxes   = new CDP_Metaboxes();
		$this->admin_pages = new CDP_Admin_Pages();
		$this->shortcode   = new CDP_Shortcode();
		$this->wpbakery    = new CDP_WPBakery();
		$this->ajax        = new CDP_Ajax();
		$this->updater     = new CDP_Updater( CDP_UPDATE_URL );

		$this->register_hooks();
	}

	/**
	 * Registra los hooks globales del plugin.
	 *
	 * @return void
	 */
	private function register_hooks(): void {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'maybe_flush_rewrites_on_upgrade' ), 20 );
		add_filter( 'plugin_action_links_' . CDP_PLUGIN_BASENAME, array( $this, 'add_plugin_action_links' ) );
	}

	/**
	 * Limpia las reglas de reescritura una sola vez tras actualizar versión
	 * para liberar el slug /proyectos/ hacia páginas propias del sitio.
	 *
	 * @return void
	 */
	public function maybe_flush_rewrites_on_upgrade(): void {
		$stored_version = (string) get_option( 'cdp_db_version', '' );
		if ( CDP_VERSION !== $stored_version ) {
			flush_rewrite_rules( false );
			update_option( 'cdp_db_version', CDP_VERSION, false );
		}
	}

	/**
	 * Carga el dominio de traducciones del plugin.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'cartera-proyectos',
			false,
			dirname( CDP_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Agrega enlaces rápidos en el listado de plugins de WordPress.
	 *
	 * @param array<int, string> $links Enlaces actuales.
	 * @return array<int, string>
	 */
	public function add_plugin_action_links( mixed $links ): array {
		if ( ! is_array( $links ) ) {
			$links = array();
		}
		$settings_url = admin_url( 'edit.php?post_type=cdp_proyecto&page=cdp-ajustes' );
		$about_url    = admin_url( 'edit.php?post_type=cdp_proyecto&page=cdp-acerca-de' );

		$custom_links = array(
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Ajustes', 'cartera-proyectos' ) . '</a>',
			'<a href="' . esc_url( $about_url ) . '">' . esc_html__( 'Acerca de', 'cartera-proyectos' ) . '</a>',
		);

		return array_merge( $custom_links, $links );
	}

	/**
	 * Obtiene la configuración guardada con valores por defecto seguros.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$defaults = array(
			'color_primario'                => '#0F4C5C',
			'color_acento'                  => '#E36414',
			'color_fondo'                   => '#F8FAFC',
			'radio_bordes'                  => 14,
			'columnas'                      => 2,
			'por_pagina'                    => 12,
			'mostrar_filtros'               => 'si',
			'orden'                         => 'DESC',
			'eliminar_datos_al_desinstalar' => 0,
			// Configuración de títulos de proyecto (tarjetas y popup).
			'titulo_tamano'                 => 18,
			'titulo_peso'                   => '700',
			'titulo_color'                  => '#0F172A',
			'titulo_hover'                  => '#E36414',
			// Configuración flexible de portada y orientación vertical.
			'portada_proporcion'            => '16/10',
			'portada_altura'                => 220,
			'portada_ajuste'                => 'cover',
			'portada_fondo'                 => '#F1F5F9',
			'portada_posicion_vertical'     => 'left',
			// Íconos personalizados y tamaños de los 17 ODS.
			'ods_icons'                     => array(),
			'ods_tamano_tarjeta'            => 34,
			'ods_tamano_popup'              => 56,
			// Colores personalizados por Línea de Acción (term_id => hex).
			'linea_colores'                 => array(),
			// Tamaño de logos institucionales en popup.
			'logo_altura_popup'             => 40,
			// Configuración del botón de la tarjeta (por defecto: VISTA RÁPIDA).
			'card_btn_texto'                => __( 'VISTA RÁPIDA', 'cartera-proyectos' ),
			'card_btn_tamano'               => 'md',
			'card_btn_bg'                   => '#0F4C5C',
			'card_btn_hover_bg'             => '#E36414',
			'card_btn_color'                => '#FFFFFF',
			'card_btn_icono'                => 'eye',
			'card_btn_icono_color'          => '#FFFFFF',
			// Configuración del botón del popup/modal y estilos dedicados del popup.
			'popup_portada_proporcion'      => '16/10',
			'popup_portada_altura'          => 280,
			'popup_portada_ajuste'          => 'cover',
			'popup_titulo_tamano'           => 22,
			'popup_titulo_peso'             => '700',
			'popup_titulo_color'            => '#0F172A',
			'popup_subtitulo_tamano'        => 15,
			'popup_subtitulo_peso'          => '400',
			'popup_subtitulo_color'         => '#0F4C5C',
			'popup_texto_tamano'            => 15,
			'popup_texto_color'             => '#334155',
			'modal_btn_texto'               => __( 'Ir al sitio / informe del proyecto', 'cartera-proyectos' ),
			'modal_btn_tamano'              => 'md',
			'modal_btn_peso'                => '400',
			'modal_btn_target'              => '_blank',
			'modal_btn_bg'                  => '#E36414',
			'modal_btn_color'               => '#FFFFFF',
			'modal_btn_icono'               => 'external-link',
			'modal_btn_icono_color'         => '#FFFFFF',
		);

		$saved = get_option( CDP_OPTION_SETTINGS, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$merged = wp_parse_args( $saved, $defaults );
		if ( ! is_array( $merged['ods_icons'] ) ) {
			$merged['ods_icons'] = array();
		}
		if ( ! is_array( $merged['linea_colores'] ) ) {
			$merged['linea_colores'] = array();
		}

		return $merged;
	}

	/**
	 * Devuelve el color hexadecimal asignado a una Línea de Acción (configurado o paleta diferenciada).
	 *
	 * @param WP_Term $term Término de la taxonomía cdp_linea_accion.
	 * @return string
	 */
	public static function get_linea_color( WP_Term $term ): string {
		$settings = self::get_settings();
		$custom   = is_array( $settings['linea_colores'] ?? null ) ? $settings['linea_colores'] : array();

		if ( ! empty( $custom[ $term->term_id ] ) ) {
			return CDP_Security::sanitize_hex_color_safe( (string) $custom[ $term->term_id ], '#0F4C5C' );
		}

		$slug_defaults = array(
			'educacion'                 => '#1D4ED8',
			'infancia-sin-violencia'    => '#BE185D',
			'movilizacion-e-incidencia' => '#B45309',
			'naturaleza'                => '#15803D',
		);

		$slug = sanitize_title( $term->slug );
		if ( isset( $slug_defaults[ $slug ] ) ) {
			return $slug_defaults[ $slug ];
		}

		$palette = array( '#0F4C5C', '#7C3AED', '#0E7490', '#C2410C', '#047857', '#4338CA', '#9D174D', '#0369A1' );
		return $palette[ abs( (int) $term->term_id ) % count( $palette ) ];
	}

	/**
	 * Catálogo open-source de íconos SVG estilo Lucide (licencia ISC) para botones.
	 *
	 * @return array<string, array{label: string, svg: string}>
	 */
	public static function get_lucide_icons(): array {
		return array(
			'eye'           => array(
				'label' => __( 'Vista rápida', 'cartera-proyectos' ),
				'svg'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>',
			),
			'external-link' => array(
				'label' => __( 'Enlace externo', 'cartera-proyectos' ),
				'svg'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>',
			),
			'arrow-right'   => array(
				'label' => __( 'Flecha derecha', 'cartera-proyectos' ),
				'svg'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>',
			),
			'arrow-up-right' => array(
				'label' => __( 'Flecha diagonal', 'cartera-proyectos' ),
				'svg'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 7h10v10"/><path d="M7 17 17 7"/></svg>',
			),
			'file-text'     => array(
				'label' => __( 'Informe / Ficha', 'cartera-proyectos' ),
				'svg'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>',
			),
			'globe'         => array(
				'label' => __( 'Sitio Web', 'cartera-proyectos' ),
				'svg'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>',
			),
			'download'      => array(
				'label' => __( 'Descargar', 'cartera-proyectos' ),
				'svg'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>',
			),
			'folder-open'   => array(
				'label' => __( 'Portafolio', 'cartera-proyectos' ),
				'svg'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 14 1.5-2.9A2 2 0 0 1 9.24 10H20a2 2 0 0 1 1.94 2.5l-1.54 6a2 2 0 0 1-1.95 1.5H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h3.9a2 2 0 0 1 1.69.9l.81 1.2a2 2 0 0 0 1.67.9H18a2 2 0 0 1 2 2v2"/></svg>',
			),
			'map-pin'       => array(
				'label' => __( 'Ubicación', 'cartera-proyectos' ),
				'svg'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>',
			),
			'sparkles'      => array(
				'label' => __( 'Impacto', 'cartera-proyectos' ),
				'svg'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/></svg>',
			),
			'plus-circle'   => array(
				'label' => __( 'Ver más', 'cartera-proyectos' ),
				'svg'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 12h8"/><path d="M12 8v8"/></svg>',
			),
			'none'          => array(
				'label' => __( 'Sin ícono', 'cartera-proyectos' ),
				'svg'   => '',
			),
		);
	}

	/**
	 * Rutina de activación del plugin.
	 *
	 * @return void
	 */
	public static function activate(): void {
		if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
			deactivate_plugins( CDP_PLUGIN_BASENAME );
			wp_die(
				esc_html__( 'Cartera de Proyectos requiere PHP 8.1 o superior para funcionar de manera segura.', 'cartera-proyectos' ),
				esc_html__( 'Versión de PHP incompatible', 'cartera-proyectos' ),
				array( 'back_link' => true )
			);
		}

		$post_types = new CDP_Post_Types();
		$post_types->register_post_type();
		$post_types->register_taxonomies();
		$post_types->seed_default_terms();

		if ( false === get_option( CDP_OPTION_SETTINGS, false ) ) {
			add_option( CDP_OPTION_SETTINGS, self::get_settings(), '', false );
		}

		CDP_Security::generate_htaccess();

		flush_rewrite_rules();
	}

	/**
	 * Rutina de desactivación del plugin.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}

register_activation_hook( __FILE__, array( 'CDP_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'CDP_Plugin', 'deactivate' ) );

/**
 * Inicializa el plugin cuando todos los plugins han sido cargados.
 *
 * @return CDP_Plugin
 */
function cdp_iniciar_plugin(): CDP_Plugin {
	return CDP_Plugin::get_instance();
}
add_action( 'plugins_loaded', 'cdp_iniciar_plugin' );
