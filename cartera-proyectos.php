<?php
/**
 * Plugin Name:       Cartera de Proyectos
 * Plugin URI:        https://github.com/AbelDM/cartera_proyectos
 * Description:       Gestiona y exhibe un portafolio profesional de proyectos sociales, ambientales e institucionales con filtros AJAX, trazabilidad de aliados y alineamiento visual a los 17 ODS de la ONU.
 * Version:           1.1.1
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
define( 'CDP_VERSION', '1.1.1' );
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
		add_filter( 'plugin_action_links_' . CDP_PLUGIN_BASENAME, array( $this, 'add_plugin_action_links' ) );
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
	public function add_plugin_action_links( array $links ): array {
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
			'por_pagina'                    => 12,
			'eliminar_datos_al_desinstalar' => 0,
			// Configuración de títulos de proyecto.
			'titulo_tamano'                 => 18,
			'titulo_color'                  => '#0F172A',
			'titulo_hover'                  => '#E36414',
			// Configuración flexible de portada.
			'portada_proporcion'            => '16/10',
			'portada_altura'                => 220,
			'portada_ajuste'                => 'cover',
			'portada_fondo'                 => '#F1F5F9',
			// Íconos personalizados para los 17 ODS (mapa numero => URL).
			'ods_icons'                     => array(),
			// Configuración del botón del popup/modal.
			'modal_btn_texto'               => __( 'Ir al sitio / informe del proyecto', 'cartera-proyectos' ),
			'modal_btn_tamano'              => 'md',
			'modal_btn_bg'                  => '#E36414',
			'modal_btn_color'               => '#FFFFFF',
			'modal_btn_icono'               => 'external',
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

		return $merged;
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
