<?php
/**
 * Rutina de desinstalación limpia del plugin Cartera de Proyectos.
 *
 * Solo elimina proyectos, taxonomías, metadatos y opciones si el administrador
 * activó explícitamente la opción de limpieza en Ajustes.
 *
 * @package CarteraProyectos
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$cdp_settings = get_option( 'cdp_settings', array() );

if ( ! is_array( $cdp_settings ) || empty( $cdp_settings['eliminar_datos_al_desinstalar'] ) ) {
	return;
}

// 1. Eliminar todas las entradas del CPT cdp_proyecto y sus metadatos.
$cdp_project_ids = get_posts(
	array(
		'post_type'      => 'cdp_proyecto',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	)
);

if ( ! empty( $cdp_project_ids ) ) {
	foreach ( $cdp_project_ids as $cdp_post_id ) {
		wp_delete_post( (int) $cdp_post_id, true );
	}
}

// 2. Eliminar términos de las taxonomías del plugin.
$cdp_taxonomies = array( 'cdp_linea_accion', 'cdp_lugar' );

foreach ( $cdp_taxonomies as $cdp_taxonomy ) {
	$cdp_terms = get_terms(
		array(
			'taxonomy'   => $cdp_taxonomy,
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);

	if ( ! is_wp_error( $cdp_terms ) && ! empty( $cdp_terms ) ) {
		foreach ( $cdp_terms as $cdp_term_id ) {
			wp_delete_term( (int) $cdp_term_id, $cdp_taxonomy );
		}
	}
}

// 3. Eliminar opciones y transients del plugin.
delete_option( 'cdp_settings' );
delete_option( 'cdp_default_terms_seeded' );
delete_option( 'cdp_saved_map_points' );
delete_option( 'cdp_db_version' );
delete_transient( 'cdp_remote_update_info' );

// 4. Eliminar archivo .htaccess generado dentro del directorio del plugin si existe.
$cdp_htaccess = plugin_dir_path( __FILE__ ) . '.htaccess';
if ( file_exists( $cdp_htaccess ) && is_writable( $cdp_htaccess ) ) {
	wp_delete_file( $cdp_htaccess );
}
