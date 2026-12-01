<?php
/**
 * Removes the plugin's settings and cached data.
 *
 * @package Infovarious_Blog_Card
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;
delete_option( 'ivbc_settings' );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- removing the plugin's own transients.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_ivbc\_og\_%' OR option_name LIKE '\_transient\_timeout\_ivbc\_og\_%'" );
wp_clear_scheduled_hook( 'ivbc_fetch_ogp' );
