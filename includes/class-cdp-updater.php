<?php
/**
 * Sistema de actualizaciones automáticas desde GitHub (wp-plugins-updates).
 *
 * Compatible con WordPress 5.8+ (Update URI: github.com) y versiones anteriores.
 * Consulta el manifiesto JSON en:
 * https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/cartera-proyectos/info.json
 *
 * @package CarteraProyectos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase CDP_Updater.
 */
class CDP_Updater {

	/**
	 * Clave del transient para cachear la respuesta remota.
	 */
	private const CACHE_KEY = 'cdp_remote_update_info';

	/**
	 * Tiempo de vida de la caché (1 hora en segundos).
	 */
	private const CACHE_TTL = 3600;

	/**
	 * Slug del plugin.
	 *
	 * @var string
	 */
	private string $plugin_slug = 'cartera-proyectos';

	/**
	 * URL del manifiesto JSON remoto.
	 *
	 * @var string
	 */
	private string $update_url;

	/**
	 * Constructor.
	 *
	 * @param string $update_url URL del archivo info.json en GitHub.
	 */
	public function __construct( string $update_url ) {
		$this->update_url = $update_url;

		// Hook oficial de WordPress 5.8+ para Update URI (github.com).
		add_filter( 'update_plugins_github.com', array( $this, 'filter_update_plugins_hostname' ), 10, 4 );

		// Hook clásico de respaldo para comprobación de actualizaciones.
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );

		// Modal "Ver detalles de la versión" en WP Admin.
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );

		// Limpieza automática de caché al actualizar o al forzar comprobación en WP.
		add_action( 'upgrader_process_complete', array( $this, 'purge_cache' ), 10, 2 );
		add_action( 'delete_site_transient_update_plugins', array( $this, 'delete_local_cache' ) );

		// Enlace directo "Buscar actualizaciones" en la lista de plugins.
		add_filter( 'plugin_action_links_' . CDP_PLUGIN_BASENAME, array( $this, 'add_check_update_link' ) );
		add_action( 'admin_init', array( $this, 'handle_manual_update_check' ) );
	}

	/**
	 * Obtiene y cachea el manifiesto JSON remoto de actualización.
	 *
	 * @param bool $force_refresh Si es true, omite la caché local y añade anti-caché CDN.
	 * @return object|false
	 */
	private function get_remote_info( bool $force_refresh = false ): object|false {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( false !== $cached ) {
				return 'error' === $cached ? false : $cached;
			}
		}

		$request_url = $force_refresh
			? add_query_arg( 'nocache', (string) time(), $this->update_url )
			: $this->update_url;

		$response = wp_remote_get(
			$request_url,
			array(
				'timeout'   => 12,
				'sslverify' => true,
				'headers'   => array(
					'Accept'        => 'application/json',
					'Cache-Control' => 'no-cache',
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			set_transient( self::CACHE_KEY, 'error', 5 * MINUTE_IN_SECONDS );
			return false;
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body );

		if ( ! is_object( $data ) || empty( $data->version ) || empty( $data->download_url ) ) {
			set_transient( self::CACHE_KEY, 'error', 5 * MINUTE_IN_SECONDS );
			return false;
		}

		$download_url = esc_url_raw( (string) $data->download_url, array( 'https' ) );
		if ( '' === $download_url ) {
			set_transient( self::CACHE_KEY, 'error', 5 * MINUTE_IN_SECONDS );
			return false;
		}
		$data->download_url = $download_url;

		set_transient( self::CACHE_KEY, $data, self::CACHE_TTL );

		return $data;
	}

	/**
	 * Determina si la petición actual está forzando comprobación de actualizaciones.
	 *
	 * @return bool
	 */
	private function is_force_check(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Parámetros nativos de WP Admin Updates.
		return isset( $_GET['force-check'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['force-check'] ) );
	}

	/**
	 * Hook oficial de WordPress 5.8+ para Update URI (github.com).
	 * Usa tipos defensivos (mixed) para evitar conflictos con otros plugins en github.com.
	 *
	 * @param mixed $update      Datos actuales de actualización.
	 * @param mixed $plugin_data Cabeceras del plugin.
	 * @param mixed $plugin_file Archivo basename del plugin.
	 * @param mixed $locales     Locales instalados.
	 * @return mixed
	 */
	public function filter_update_plugins_hostname( mixed $update, mixed $plugin_data, mixed $plugin_file, mixed $locales = array() ): mixed {
		if ( ! is_string( $plugin_file ) || CDP_PLUGIN_BASENAME !== $plugin_file ) {
			return $update;
		}

		$remote = $this->get_remote_info( $this->is_force_check() );
		if ( ! $remote ) {
			return $update;
		}

		$requires_wp  = isset( $remote->requires ) ? (string) $remote->requires : '6.0';
		$requires_php = isset( $remote->requires_php ) ? (string) $remote->requires_php : '8.1';
		$tested_wp    = isset( $remote->tested ) ? (string) $remote->tested : '';

		$is_newer      = version_compare( CDP_VERSION, (string) $remote->version, '<' );
		$wp_compatible = version_compare( get_bloginfo( 'version' ), $requires_wp, '>=' );
		$php_ok        = version_compare( PHP_VERSION, $requires_php, '>=' );

		if ( ! $is_newer || ! $wp_compatible || ! $php_ok ) {
			return false;
		}

		return array(
			'id'           => $this->update_url,
			'slug'         => $this->plugin_slug,
			'version'      => (string) $remote->version,
			'url'          => isset( $remote->homepage ) ? esc_url_raw( (string) $remote->homepage ) : '',
			'package'      => (string) $remote->download_url,
			'icons'        => isset( $remote->icons ) ? (array) $remote->icons : array(),
			'tested'       => $tested_wp,
			'requires_php' => $requires_php,
			'requires'     => $requires_wp,
		);
	}

	/**
	 * Inyecta información de nueva versión en el transient nativo de WordPress.
	 *
	 * @param mixed $transient Objeto transient de actualizaciones de plugins.
	 * @return mixed
	 */
	public function check_for_update( mixed $transient ): mixed {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$remote = $this->get_remote_info( $this->is_force_check() );
		if ( ! $remote ) {
			return $transient;
		}

		$requires_wp  = isset( $remote->requires ) ? (string) $remote->requires : '6.0';
		$requires_php = isset( $remote->requires_php ) ? (string) $remote->requires_php : '8.1';
		$tested_wp    = isset( $remote->tested ) ? (string) $remote->tested : '';

		$item = (object) array(
			'id'           => $this->update_url,
			'slug'         => $this->plugin_slug,
			'plugin'       => CDP_PLUGIN_BASENAME,
			'new_version'  => (string) $remote->version,
			'url'          => isset( $remote->homepage ) ? esc_url_raw( (string) $remote->homepage ) : '',
			'package'      => (string) $remote->download_url,
			'icons'        => isset( $remote->icons ) ? (array) $remote->icons : array(),
			'tested'       => $tested_wp,
			'requires_php' => $requires_php,
			'requires'     => $requires_wp,
		);

		$is_newer      = version_compare( CDP_VERSION, (string) $remote->version, '<' );
		$wp_compatible = version_compare( get_bloginfo( 'version' ), $requires_wp, '>=' );
		$php_ok        = version_compare( PHP_VERSION, $requires_php, '>=' );

		if ( $is_newer && $wp_compatible && $php_ok ) {
			$transient->response[ CDP_PLUGIN_BASENAME ] = $item;
			unset( $transient->no_update[ CDP_PLUGIN_BASENAME ] );
		} else {
			unset( $transient->response[ CDP_PLUGIN_BASENAME ] );
			$transient->no_update[ CDP_PLUGIN_BASENAME ] = $item;
		}

		return $transient;
	}

	/**
	 * Proporciona los detalles del plugin para el modal "Ver detalles de la versión" en WP Admin.
	 *
	 * @param mixed  $result Respuesta actual.
	 * @param string $action Acción solicitada.
	 * @param object $args   Argumentos de consulta.
	 * @return mixed
	 */
	public function plugin_info( mixed $result, mixed $action, mixed $args ): mixed {
		if ( 'plugin_information' !== $action ) {
			return $result;
		}

		if ( ! is_object( $args ) || empty( $args->slug ) || $this->plugin_slug !== $args->slug ) {
			return $result;
		}

		$remote = $this->get_remote_info();
		if ( ! $remote ) {
			return $result;
		}

		$info                = new stdClass();
		$info->name          = isset( $remote->name ) ? sanitize_text_field( (string) $remote->name ) : 'Cartera de Proyectos';
		$info->slug          = $this->plugin_slug;
		$info->version       = (string) $remote->version;
		$info->author        = isset( $remote->author ) ? wp_kses_post( (string) $remote->author ) : 'Abel Daza';
		$info->homepage      = isset( $remote->homepage ) ? esc_url_raw( (string) $remote->homepage ) : '';
		$info->download_link = (string) $remote->download_url;
		$info->trunk         = (string) $remote->download_url;
		$info->requires      = isset( $remote->requires ) ? (string) $remote->requires : '6.0';
		$info->tested        = isset( $remote->tested ) ? (string) $remote->tested : '';
		$info->requires_php  = isset( $remote->requires_php ) ? (string) $remote->requires_php : '8.1';
		$info->last_updated  = isset( $remote->last_updated ) ? sanitize_text_field( (string) $remote->last_updated ) : '';
		$info->icons         = isset( $remote->icons ) ? (array) $remote->icons : array();

		$sections = array();
		if ( isset( $remote->sections ) && is_object( $remote->sections ) ) {
			if ( ! empty( $remote->sections->description ) ) {
				$sections['description'] = wp_kses_post( (string) $remote->sections->description );
			}
			if ( ! empty( $remote->sections->changelog ) ) {
				$sections['changelog'] = wp_kses_post( (string) $remote->sections->changelog );
			}
		}
		$info->sections = $sections;

		return $info;
	}

	/**
	 * Agrega un enlace "Buscar actualizaciones" en la fila del plugin en WP Admin.
	 *
	 * @param array<int, string> $links Enlaces existentes.
	 * @return array<int, string>
	 */
	public function add_check_update_link( mixed $links ): array {
		if ( ! is_array( $links ) ) {
			$links = array();
		}
		if ( ! current_user_can( 'update_plugins' ) ) {
			return $links;
		}

		$url = wp_nonce_url(
			admin_url( 'plugins.php?cdp_check_updates=1' ),
			'cdp_manual_update_check'
		);

		$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Buscar actualizaciones', 'cartera-proyectos' ) . '</a>';

		return $links;
	}

	/**
	 * Procesa la comprobación manual de actualizaciones desde la pantalla de Plugins.
	 *
	 * @return void
	 */
	public function handle_manual_update_check(): void {
		if ( ! isset( $_GET['cdp_check_updates'] ) || '1' !== sanitize_text_field( wp_unslash( $_GET['cdp_check_updates'] ) ) ) {
			return;
		}

		if ( ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		check_admin_referer( 'cdp_manual_update_check' );

		delete_transient( self::CACHE_KEY );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();

		wp_safe_redirect( admin_url( 'plugins.php?cdp_checked=1' ) );
		exit;
	}

	/**
	 * Limpia la caché local cuando WordPress elimina el transient de plugins.
	 *
	 * @return void
	 */
	public function delete_local_cache(): void {
		delete_transient( self::CACHE_KEY );
	}

	/**
	 * Limpia la caché de actualización cuando WordPress finaliza la instalación/actualización.
	 *
	 * @param WP_Upgrader          $upgrader Instancia del actualizador.
	 * @param array<string, mixed> $options  Opciones de la operación.
	 * @return void
	 */
	public function purge_cache( mixed $upgrader, mixed $options ): void {
		if ( is_array( $options ) && isset( $options['action'], $options['type'] ) && 'update' === $options['action'] && 'plugin' === $options['type'] ) {
			delete_transient( self::CACHE_KEY );
		}
	}
}
