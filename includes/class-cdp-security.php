<?php
/**
 * Módulo de seguridad, hardening, sanitización y validación del plugin.
 *
 * @package CarteraProyectos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase CDP_Security.
 */
class CDP_Security {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_notices', array( $this, 'maybe_display_security_notice' ) );
	}

	/**
	 * Genera el archivo .htaccess en la raíz del plugin para bloquear listado de
	 * directorios y acceso HTTP directo a archivos PHP y archivos sensibles.
	 *
	 * @return bool True si el archivo existe o fue escrito correctamente.
	 */
	public static function generate_htaccess(): bool {
		$htaccess_path = CDP_PLUGIN_DIR . '.htaccess';

		// Verificar si el directorio del plugin tiene permisos de escritura sin exponer rutas.
		if ( ! is_dir( CDP_PLUGIN_DIR ) || ! is_writable( CDP_PLUGIN_DIR ) ) {
			return false;
		}

		$rules = array(
			'# BEGIN Cartera de Proyectos Security',
			'# Bloqueo de listado de directorios',
			'Options -Indexes',
			'',
			'# Bloqueo de acceso directo a archivos ocultos (.htaccess, .env, .git, etc.)',
			'<FilesMatch "^\.">',
			'    <IfModule mod_authz_core.c>',
			'        Require all denied',
			'    </IfModule>',
			'    <IfModule !mod_authz_core.c>',
			'        Order allow,deny',
			'        Deny from all',
			'    </IfModule>',
			'</FilesMatch>',
			'',
			'# Bloqueo de acceso HTTP directo a archivos PHP y archivos sensibles internos',
			'<FilesMatch "\.(php|phtml|php5|phps|inc|log|sql|bak|md|json|lock)$">',
			'    <IfModule mod_authz_core.c>',
			'        Require all denied',
			'    </IfModule>',
			'    <IfModule !mod_authz_core.c>',
			'        Order allow,deny',
			'        Deny from all',
			'    </IfModule>',
			'</FilesMatch>',
			'',
			'# Cabeceras defensivas para recursos estaticos (CSS/JS)',
			'<IfModule mod_headers.c>',
			'    Header always set X-Content-Type-Options "nosniff"',
			'</IfModule>',
			'# END Cartera de Proyectos Security',
			'',
		);

		$content = implode( "\n", $rules );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$result = @file_put_contents( $htaccess_path, $content, LOCK_EX );

		return false !== $result;
	}

	/**
	 * Verifica si el archivo .htaccess de protección está presente en el plugin.
	 *
	 * @return bool
	 */
	public static function is_htaccess_active(): bool {
		return file_exists( CDP_PLUGIN_DIR . '.htaccess' );
	}

	/**
	 * Envía cabeceras HTTP de seguridad para respuestas AJAX del plugin.
	 *
	 * @return void
	 */
	public static function send_ajax_security_headers(): void {
		if ( ! headers_sent() ) {
			header( 'X-Content-Type-Options: nosniff' );
			header( 'X-Frame-Options: SAMEORIGIN' );
			header( 'Referrer-Policy: strict-origin-when-cross-origin' );
			header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
		}
	}

	/**
	 * Muestra una recomendación discreta en las pantallas del plugin si el editor
	 * de archivos de plugins de WordPress está habilitado.
	 *
	 * @return void
	 */
	public function maybe_display_security_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || ! str_contains( (string) $screen->id, 'cdp_' ) && ! str_contains( (string) $screen->id, 'cdp-' ) ) {
			return;
		}

		if ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ) {
			return;
		}

		echo '<div class="notice notice-info is-dismissible"><p>';
		echo '<strong>' . esc_html__( 'Recomendación de seguridad (Cartera de Proyectos):', 'cartera-proyectos' ) . '</strong> ';
		echo wp_kses(
			__( 'Para mayor blindaje en producción, agrega <code>define( \'DISALLOW_FILE_EDIT\', true );</code> en tu archivo <code>wp-config.php</code> para deshabilitar el editor de archivos desde el panel de WordPress.', 'cartera-proyectos' ),
			array( 'code' => array() )
		);
		echo '</p></div>';
	}

	/**
	 * Sanitiza el estado del proyecto contra una lista blanca estricta.
	 *
	 * @param string $value Valor recibido.
	 * @return string
	 */
	public static function sanitize_estado( string $value ): string {
		$allowed = array( 'en_ejecucion', 'finalizado' );
		$clean   = sanitize_key( $value );

		return in_array( $clean, $allowed, true ) ? $clean : 'en_ejecucion';
	}

	/**
	 * Sanitiza el comportamiento del botón "VER PROYECTO".
	 *
	 * @param string $value Valor recibido.
	 * @return string
	 */
	public static function sanitize_comportamiento( string $value ): string {
		$allowed = array( 'modal', 'url' );
		$clean   = sanitize_key( $value );

		return in_array( $clean, $allowed, true ) ? $clean : 'modal';
	}

	/**
	 * Sanitiza el año de implementación (4 dígitos entre 1950 y 2100 o vacío).
	 *
	 * @param string $value Valor recibido.
	 * @return string
	 */
	public static function sanitize_anio_inicio( string $value ): string {
		$clean = preg_replace( '/[^0-9]/', '', $value );
		if ( '' === $clean || null === $clean ) {
			return '';
		}

		$year = absint( $clean );
		if ( $year < 1950 || $year > 2100 ) {
			return '';
		}

		return (string) $year;
	}

	/**
	 * Sanitiza el año o texto de finalización (ej. "2026" o "En curso").
	 *
	 * @param string $value Valor recibido.
	 * @return string
	 */
	public static function sanitize_anio_fin( string $value ): string {
		$clean = sanitize_text_field( $value );
		if ( '' === $clean ) {
			return '';
		}

		return mb_substr( $clean, 0, 30 );
	}

	/**
	 * Sanitiza un arreglo de ODS seleccionadas (enteros únicos entre 1 y 17).
	 *
	 * @param mixed $values Lista de ODS recibida.
	 * @return array<int, int>
	 */
	public static function sanitize_ods_list( mixed $values ): array {
		if ( ! is_array( $values ) ) {
			return array();
		}

		$clean = array();
		foreach ( $values as $item ) {
			$num = absint( $item );
			if ( $num >= 1 && $num <= 17 ) {
				$clean[] = $num;
			}
		}

		$clean = array_values( array_unique( $clean ) );
		sort( $clean, SORT_NUMERIC );

		return $clean;
	}

	/**
	 * Sanitiza un color hexadecimal devolviendo un valor de respaldo si es inválido.
	 *
	 * @param string $color   Color recibido.
	 * @param string $default Color por defecto.
	 * @return string
	 */
	public static function sanitize_hex_color_safe( string $color, string $default ): string {
		$sanitized = sanitize_hex_color( $color );

		return is_string( $sanitized ) && '' !== $sanitized ? $sanitized : $default;
	}

	/**
	 * Sanitiza el parámetro posts_per_page imponiendo un tope máximo anti-DoS.
	 *
	 * @param mixed $value   Valor solicitado.
	 * @param int   $default Valor por defecto.
	 * @return int
	 */
	public static function sanitize_per_page( mixed $value, int $default = 12 ): int {
		$num = absint( $value );
		if ( $num < 1 ) {
			$num = $default;
		}

		return min( $num, CDP_MAX_POSTS_PER_PAGE );
	}

	/**
	 * Sanitiza el orden de consulta (ASC o DESC).
	 *
	 * @param string $order Orden recibido.
	 * @return string
	 */
	public static function sanitize_order( string $order ): string {
		$upper = strtoupper( sanitize_text_field( $order ) );

		return 'ASC' === $upper ? 'ASC' : 'DESC';
	}
}
