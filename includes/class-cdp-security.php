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
		add_filter( 'upload_mimes', array( $this, 'allow_svg_uploads_for_admins' ) );
		add_filter( 'wp_check_filetype_and_ext', array( $this, 'fix_svg_filetype_check' ), 10, 4 );
		add_filter( 'wp_handle_upload_prefilter', array( $this, 'sanitize_uploaded_svg' ) );
	}

	/**
	 * Permite la subida de archivos SVG únicamente a usuarios con capacidad manage_options
	 * para íconos de ODS, portadas vectoriales y logos institucionales.
	 *
	 * @param array<string, string> $mimes Tipos MIME permitidos.
	 * @return array<string, string>
	 */
	public function allow_svg_uploads_for_admins( mixed $mimes ): array {
		if ( ! is_array( $mimes ) ) {
			$mimes = array();
		}
		if ( current_user_can( 'manage_options' ) ) {
			$mimes['svg'] = 'image/svg+xml';
		}

		return $mimes;
	}

	/**
	 * Asegura la detección correcta de extensión y tipo MIME para archivos SVG en WordPress.
	 *
	 * @param mixed $data     Datos detectados del archivo.
	 * @param mixed $file     Ruta temporal del archivo.
	 * @param mixed $filename Nombre original del archivo.
	 * @param mixed $mimes    Tipos MIME permitidos.
	 * @return mixed
	 */
	public function fix_svg_filetype_check( mixed $data, mixed $file, mixed $filename, mixed $mimes = null ): mixed {
		if ( ! is_array( $data ) || ! is_string( $filename ) || ! current_user_can( 'manage_options' ) ) {
			return $data;
		}

		$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		if ( 'svg' === $ext ) {
			$data['ext']  = 'svg';
			$data['type'] = 'image/svg+xml';
		}

		return $data;
	}

	/**
	 * Sanitiza archivos SVG subidos removiendo etiquetas peligrosas (<script>, foreignObject)
	 * y atributos de eventos inline (on*) para prevenir XSS almacenado.
	 *
	 * @param mixed $file Información del archivo subido.
	 * @return mixed
	 */
	public function sanitize_uploaded_svg( mixed $file ): mixed {
		if ( ! is_array( $file ) || empty( $file['name'] ) || empty( $file['tmp_name'] ) ) {
			return $file;
		}

		$ext = strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) );
		if ( 'svg' !== $ext ) {
			return $file;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$file['error'] = __( 'Solo los administradores pueden subir archivos SVG.', 'cartera-proyectos' );
			return $file;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$svg = @file_get_contents( (string) $file['tmp_name'] );
		if ( false === $svg || ! str_contains( strtolower( $svg ), '<svg' ) ) {
			$file['error'] = __( 'El archivo SVG no es válido.', 'cartera-proyectos' );
			return $file;
		}

		// Eliminar bloques peligrosos y manejadores de eventos.
		$svg = preg_replace( '#<\s*(script|foreignObject|iframe|object|embed)[^>]*>.*?<\s*/\s*\1\s*>#is', '', $svg );
		$svg = preg_replace( '#<\s*(script|foreignObject|iframe|object|embed)[^>]*/>#is', '', (string) $svg );
		$svg = preg_replace( '/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', (string) $svg );
		$svg = preg_replace( '/(?:xlink:)?href\s*=\s*(?:"\s*javascript:[^"]*"|\'\s*javascript:[^\']*\')/i', '', (string) $svg );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		@file_put_contents( (string) $file['tmp_name'], (string) $svg, LOCK_EX );

		return $file;
	}

	/**
	 * Sanitiza una lista de logos con enlace opcional (retrocompatible con arreglos de URLs simples).
	 *
	 * @param mixed $items Lista de logos (strings o arreglos ['url' => ..., 'link' => ...]).
	 * @return array<int, array{url: string, link: string}>
	 */
	public static function sanitize_logo_items( mixed $items ): array {
		if ( ! is_array( $items ) ) {
			return array();
		}

		$clean = array();
		$seen  = array();

		foreach ( $items as $item ) {
			$url  = '';
			$link = '';

			if ( is_string( $item ) ) {
				$url = esc_url_raw( trim( $item ) );
			} elseif ( is_array( $item ) ) {
				$url  = esc_url_raw( trim( (string) ( $item['url'] ?? '' ) ) );
				$link = esc_url_raw( trim( (string) ( $item['link'] ?? '' ) ) );
			}

			if ( '' === $url ) {
				continue;
			}

			$dedupe_key = $url . '|' . $link;
			if ( isset( $seen[ $dedupe_key ] ) ) {
				continue;
			}
			$seen[ $dedupe_key ] = true;

			$clean[] = array(
				'url'  => $url,
				'link' => $link,
			);
		}

		return $clean;
	}

	/**
	 * Sanitiza una lista simple de URLs de imágenes (ej. galería de fotos de referencia).
	 *
	 * @param mixed $urls Lista de URLs recibida.
	 * @return array<int, string>
	 */
	public static function sanitize_image_urls( mixed $urls ): array {
		if ( ! is_array( $urls ) ) {
			return array();
		}

		$clean = array();
		foreach ( $urls as $url ) {
			$sanitized = esc_url_raw( trim( (string) $url ) );
			if ( '' !== $sanitized ) {
				$clean[] = $sanitized;
			}
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * Sanitiza una lista de puntos de intervención manuales en el mapa.
	 *
	 * @param mixed $points Lista de puntos recibida.
	 * @return array<int, array{nombre: string, lat: float, lng: float, nota: string, dirigido_a: string, fotos: array<int, string>}>
	 */
	public static function sanitize_map_points( mixed $points ): array {
		if ( ! is_array( $points ) ) {
			return array();
		}

		$clean = array();
		foreach ( $points as $point ) {
			if ( ! is_array( $point ) ) {
				continue;
			}

			$nombre     = sanitize_text_field( (string) ( $point['nombre'] ?? '' ) );
			$lat_raw    = trim( (string) ( $point['lat'] ?? '' ) );
			$lng_raw    = trim( (string) ( $point['lng'] ?? '' ) );
			$nota       = sanitize_text_field( (string) ( $point['nota'] ?? '' ) );
			$dirigido_a = sanitize_text_field( (string) ( $point['dirigido_a'] ?? '' ) );

			$raw_fotos = $point['fotos'] ?? array();
			if ( is_string( $raw_fotos ) ) {
				$raw_fotos = '' !== trim( $raw_fotos ) ? explode( ',', $raw_fotos ) : array();
			}
			$fotos = self::sanitize_image_urls( $raw_fotos );

			if ( '' === $lat_raw || '' === $lng_raw || ! is_numeric( $lat_raw ) || ! is_numeric( $lng_raw ) ) {
				continue;
			}

			$lat = (float) $lat_raw;
			$lng = (float) $lng_raw;

			if ( $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
				continue;
			}

			$clean[] = array(
				'nombre'     => '' !== $nombre ? $nombre : __( 'Punto de intervención', 'cartera-proyectos' ),
				'lat'        => round( $lat, 6 ),
				'lng'        => round( $lng, 6 ),
				'nota'       => $nota,
				'dirigido_a' => $dirigido_a,
				'fotos'      => $fotos,
			);
		}

		return $clean;
	}

	/**
	 * Formatea el periodo de ejecución de forma flexible (meses, mismo año o rango).
	 *
	 * @param string $inicio Inicio o periodo único (ej. "2024", "Marzo 2025", "Ene – Jun 2025").
	 * @param string $fin    Fin opcional (ej. "2026", "En curso" o vacío).
	 * @return string
	 */
	public static function format_periodo( string $inicio, string $fin ): string {
		$inicio = trim( $inicio );
		$fin    = trim( $fin );

		if ( '' === $inicio && '' === $fin ) {
			return '';
		}

		if ( '' === $fin || mb_strtolower( $inicio ) === mb_strtolower( $fin ) ) {
			return $inicio;
		}

		if ( '' === $inicio ) {
			return $fin;
		}

		return $inicio . ' – ' . $fin;
	}

	/**
	 * Determina si una cadena de fecha/año de finalización es estrictamente menor a la fecha actual.
	 * Soporta años (ej. "2024"), mes y año (ej. "Marzo 2025", "03/2025", "2025-03")
	 * y fechas completas (ej. "2025-05-15", "15/05/2025", "15 de mayo de 2025").
	 *
	 * @param string $fecha_fin Valor del campo de finalización del proyecto.
	 * @return bool True si la fecha de finalización ya pasó.
	 */
	public static function is_fecha_fin_pasada( string $fecha_fin ): bool {
		$raw = trim( $fecha_fin );
		if ( '' === $raw ) {
			return false;
		}

		$normalized = mb_strtolower( remove_accents( $raw ) );

		// Textos explícitos que indican continuidad.
		if ( preg_match( '/\b(en\s+curso|vigente|actualidad|presente|indefinido|continuo)\b/u', $normalized ) ) {
			return false;
		}

		$today_y = (int) wp_date( 'Y' );
		$today_m = (int) wp_date( 'n' );
		$today_d = (int) wp_date( 'j' );

		$months = array(
			'enero'      => 1,
			'ene'        => 1,
			'january'    => 1,
			'jan'        => 1,
			'febrero'    => 2,
			'feb'        => 2,
			'february'   => 2,
			'marzo'      => 3,
			'mar'        => 3,
			'march'      => 3,
			'abril'      => 4,
			'abr'        => 4,
			'april'      => 4,
			'apr'        => 4,
			'mayo'       => 5,
			'may'        => 5,
			'junio'      => 6,
			'jun'        => 6,
			'june'       => 6,
			'julio'      => 7,
			'jul'        => 7,
			'july'       => 7,
			'agosto'     => 8,
			'ago'        => 8,
			'august'     => 8,
			'aug'        => 8,
			'septiembre' => 9,
			'setiembre'  => 9,
			'sept'       => 9,
			'sep'        => 9,
			'set'        => 9,
			'september'  => 9,
			'octubre'    => 10,
			'oct'        => 10,
			'october'    => 10,
			'noviembre'  => 11,
			'nov'        => 11,
			'november'   => 11,
			'diciembre'  => 12,
			'dic'        => 12,
			'december'   => 12,
			'dec'        => 12,
		);

		$month_pattern = implode( '|', array_keys( $months ) );

		// 1. Fecha completa ISO: YYYY-MM-DD o YYYY/MM/DD.
		if ( preg_match( '/\b(19\d{2}|20\d{2}|21\d{2})[-\/](0?[1-9]|1[0-2])[-\/](0?[1-9]|[12]\d|3[01])\b/', $normalized, $m ) ) {
			$y = (int) $m[1];
			$mo = (int) $m[2];
			$d = (int) $m[3];
			return ( $y < $today_y ) || ( $y === $today_y && $mo < $today_m ) || ( $y === $today_y && $mo === $today_m && $d < $today_d );
		}

		// 2. Fecha completa DMY: DD/MM/YYYY o DD-MM-YYYY.
		if ( preg_match( '/\b(0?[1-9]|[12]\d|3[01])[-\/](0?[1-9]|1[0-2])[-\/](19\d{2}|20\d{2}|21\d{2})\b/', $normalized, $m ) ) {
			$d  = (int) $m[1];
			$mo = (int) $m[2];
			$y  = (int) $m[3];
			return ( $y < $today_y ) || ( $y === $today_y && $mo < $today_m ) || ( $y === $today_y && $mo === $today_m && $d < $today_d );
		}

		// 3. Fecha textual con día: "15 de mayo de 2025" o "15 mayo 2025".
		if ( preg_match( '/\b(0?[1-9]|[12]\d|3[01])\s+(?:de\s+)?(' . $month_pattern . ')\b\.?(?:\s+(?:de\s+|del\s+)?)?(19\d{2}|20\d{2}|21\d{2})\b/u', $normalized, $m ) ) {
			$d  = (int) $m[1];
			$mo = $months[ $m[2] ] ?? 12;
			$y  = (int) $m[3];
			return ( $y < $today_y ) || ( $y === $today_y && $mo < $today_m ) || ( $y === $today_y && $mo === $today_m && $d < $today_d );
		}

		// 4. Mes y año numérico: YYYY-MM o MM/YYYY.
		if ( preg_match( '/\b(19\d{2}|20\d{2}|21\d{2})[-\/](0?[1-9]|1[0-2])\b/', $normalized, $m ) ) {
			$y  = (int) $m[1];
			$mo = (int) $m[2];
			return ( $y < $today_y ) || ( $y === $today_y && $mo < $today_m );
		}
		if ( preg_match( '/\b(0?[1-9]|1[0-2])[-\/](19\d{2}|20\d{2}|21\d{2})\b/', $normalized, $m ) ) {
			$mo = (int) $m[1];
			$y  = (int) $m[2];
			return ( $y < $today_y ) || ( $y === $today_y && $mo < $today_m );
		}

		// 5. Mes textual y año: "Marzo 2025", "Dic de 2024".
		if ( preg_match_all( '/\b(' . $month_pattern . ')\b\.?(?:\s+(?:de\s+|del\s+)?)?(19\d{2}|20\d{2}|21\d{2})\b/u', $normalized, $matches, PREG_SET_ORDER ) ) {
			$last = end( $matches );
			$mo   = $months[ $last[1] ] ?? 12;
			$y    = (int) $last[2];
			return ( $y < $today_y ) || ( $y === $today_y && $mo < $today_m );
		}

		// 6. Solo año (4 dígitos): si es menor al año actual, está finalizado.
		if ( preg_match_all( '/\b(19\d{2}|20\d{2}|21\d{2})\b/', $normalized, $year_matches ) ) {
			$last_year = (int) end( $year_matches[1] );
			return $last_year < $today_y;
		}

		return false;
	}

	/**
	 * Resuelve el estado efectivo del proyecto combinando el estado guardado
	 * y la fecha/año de finalización (si es menor a la actual, se marca como finalizado).
	 *
	 * @param string $estado_guardado Estado almacenado en meta (_cdp_estado).
	 * @param string $anio_fin        Fecha o año de finalización (_cdp_anio_fin).
	 * @return string 'finalizado' o 'en_ejecucion'.
	 */
	public static function resolve_effective_estado( string $estado_guardado, string $anio_fin ): string {
		$clean = self::sanitize_estado( $estado_guardado );
		if ( 'finalizado' === $clean ) {
			return 'finalizado';
		}

		if ( self::is_fecha_fin_pasada( $anio_fin ) ) {
			return 'finalizado';
		}

		return $clean;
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
	 * Sanitiza la fecha/año de inicio o periodo único (flexible: ej. "2024", "Marzo 2025", "Ene - Jun 2025").
	 *
	 * @param string $value Valor recibido.
	 * @return string
	 */
	public static function sanitize_anio_inicio( string $value ): string {
		$clean = sanitize_text_field( $value );
		if ( '' === $clean ) {
			return '';
		}

		return mb_substr( $clean, 0, 40 );
	}

	/**
	 * Sanitiza la fecha/año de finalización (ej. "2026", "Dic 2025", "En curso" o vacío).
	 *
	 * @param string $value Valor recibido.
	 * @return string
	 */
	public static function sanitize_anio_fin( string $value ): string {
		$clean = sanitize_text_field( $value );
		if ( '' === $clean ) {
			return '';
		}

		return mb_substr( $clean, 0, 40 );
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
