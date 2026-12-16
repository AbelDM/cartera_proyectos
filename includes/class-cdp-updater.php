<?php
/**
 * Sistema de actualizaciones automáticas desde GitHub (wp-plugins-updates).
 *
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
	 * Tiempo de vida de la caché (6 horas).
	 */
	private const CACHE_TTL = 6 * HOUR_IN_SECONDS;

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

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
		add_action( 'upgrader_process_complete', array( $this, 'purge_cache' ), 10, 2 );
	}

	/**
	 * Obtiene y cachea el manifiesto JSON remoto de actualización.
	 *
	 * @param bool $force_refresh Si es true, omite la caché local.
	 * @return object|false
	 */
	private function get_remote_info( bool $force_refresh = false ): object|false {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( false !== $cached ) {
				return 'error' === $cached ? false : $cached;
			}
		}

		$response = wp_remote_get(
			$this->update_url,
			array(
				'timeout'   => 10,
				'sslverify' => true,
				'headers'   => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			set_transient( self::CACHE_KEY, 'error', 15 * MINUTE_IN_SECONDS );
			return false;
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body );

		if ( ! is_object( $data ) || empty( $data->version ) || empty( $data->download_url ) ) {
			set_transient( self::CACHE_KEY, 'error', 15 * MINUTE_IN_SECONDS );
			return false;
		}

		// Validar que la URL de descarga sea HTTPS válida.
		$download_url = esc_url_raw( (string) $data->download_url, array( 'https' ) );
		if ( '' === $download_url ) {
			set_transient( self::CACHE_KEY, 'error', 15 * MINUTE_IN_SECONDS );
			return false;
		}
		$data->download_url = $download_url;

		set_transient( self::CACHE_KEY, $data, self::CACHE_TTL );

		return $data;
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

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Parámetro nativo de WP Admin Updates.
		$force_check = isset( $_GET['force-check'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['force-check'] ) );
		$remote      = $this->get_remote_info( $force_check );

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
	public function plugin_info( mixed $result, string $action, object $args ): mixed {
		if ( 'plugin_information' !== $action ) {
			return $result;
		}

		if ( empty( $args->slug ) || $this->plugin_slug !== $args->slug ) {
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
	 * Limpia la caché de actualización cuando WordPress finaliza la instalación/actualización.
	 *
	 * @param WP_Upgrader          $upgrader Instancia del actualizador.
	 * @param array<string, mixed> $options  Opciones de la operación.
	 * @return void
	 */
	public function purge_cache( WP_Upgrader $upgrader, array $options ): void {
		if ( isset( $options['action'], $options['type'] ) && 'update' === $options['action'] && 'plugin' === $options['type'] ) {
			delete_transient( self::CACHE_KEY );
		}
	}
}
