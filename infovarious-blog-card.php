<?php
/**
 * Plugin Name:       Infovarious Blog Card
 * Description:       Blog card shortcodes [ivbc_linkcard], [ivbc_glink] and [ivbc_nlink] with click counting. Shows a card for an internal post or for any external page (title, description and image from its Open Graph tags, fetched in the background and cached).
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            infovarious
 * Author URI:        https://infovarious.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       infovarious-blog-card
 *
 * @package Infovarious_Blog_Card
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IVBC_VERSION', '1.0.0' );
define( 'IVBC_FILE', __FILE__ );
define( 'IVBC_OPTION', 'ivbc_settings' );

require_once plugin_dir_path( __FILE__ ) . 'includes/functions.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/clicks.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/shortcodes.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/clicks.php';

if ( is_admin() ) {
	require_once plugin_dir_path( __FILE__ ) . 'includes/admin.php';
}
