<?php
/**
 * Deinstallieren: Einstellungen, geplante Auffrischung und Hinweise entfernen, auf allen Websites eines Netzwerks. Bei
 * FallDirekt bleibt die Freigabe bestehen, bis die Kanzlei sie im Portal trennt.
 *
 * @package FallDirekt
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Daten des Plugins auf der aktuellen Website löschen.
 */
function falldirekt_uninstall_site(): void {
	delete_option( 'falldirekt_settings' );
	delete_option( 'falldirekt_version' );
	wp_clear_scheduled_hook( 'falldirekt_refresh' );
	global $wpdb;
	// Hinweise je Nutzer (falldirekt_notice_<id>) liegen höchstens eine Minute als Transient vor.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_falldirekt_' ) . '%', $wpdb->esc_like( '_transient_timeout_falldirekt_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- einmalige Bereinigung beim Deinstallieren.
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $falldirekt_site_id ) {
		switch_to_blog( (int) $falldirekt_site_id );
		falldirekt_uninstall_site();
		restore_current_blog();
	}
} else {
	falldirekt_uninstall_site();
}
