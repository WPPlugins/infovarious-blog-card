<?php
/**
 * Click counting for the cards.
 *
 * Posts of this site: the number is added to the post meta "nlink_click_count"
 * (shown in the Posts list). Other URLs: stored per URL in the option
 * "tmt_external_click_counts" (Tools > Card click counts). The same keys as the
 * earlier theme code are used, so existing numbers carry over.
 *
 * @package Infovarious_Blog_Card
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * True if the earlier theme code already counts clicks (it then keeps doing so).
 *
 * @return bool
 */
function ivbc_old_tracker_active() {
	return function_exists( 'tmt_click_ajax' ) || function_exists( 'tmt_click_tracker_script' );
}

/**
 * Whether the plugin counts clicks.
 *
 * @return bool
 */
function ivbc_tracking_enabled() {
	$settings = ivbc_get_settings();
	return ! empty( $settings['count_clicks'] ) && ! ivbc_old_tracker_active();
}

/**
 * Loads the small click script (once, in the footer).
 */
function ivbc_enqueue_tracker() {
	if ( ! ivbc_tracking_enabled() || wp_script_is( 'ivbc-click', 'enqueued' ) ) {
		return;
	}
	wp_enqueue_script( 'ivbc-click', plugins_url( 'assets/click-tracker.js', IVBC_FILE ), array(), IVBC_VERSION, true );
	wp_localize_script( 'ivbc-click', 'IVBCClick', array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ) ) );
}

/**
 * Hands out a fresh nonce for the click script. The nonce is requested by the
 * script after the page has loaded, so a cached page never carries an old one.
 */
function ivbc_nonce_ajax() {
	nocache_headers();
	if ( ! ivbc_tracking_enabled() ) {
		wp_send_json_error( null, 404 );
	}
	wp_send_json_success( array( 'nonce' => wp_create_nonce( 'ivbc_click' ) ) );
}
add_action( 'wp_ajax_nopriv_ivbc_nonce', 'ivbc_nonce_ajax' );
add_action( 'wp_ajax_ivbc_nonce', 'ivbc_nonce_ajax' );

/**
 * Saves one click.
 */
function ivbc_click_ajax() {
	if ( ! ivbc_tracking_enabled() ) {
		wp_die();
	}
	if ( ! check_ajax_referer( 'ivbc_click', 'nonce', false ) ) {
		wp_die( '', '', array( 'response' => 403 ) );
	}
	$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
	if ( 0 === strpos( $key, 'post_' ) ) {
		$post_id = absint( substr( $key, 5 ) );
		if ( $post_id && 'publish' === get_post_status( $post_id ) ) {
			$count = (int) get_post_meta( $post_id, 'nlink_click_count', true );
			update_post_meta( $post_id, 'nlink_click_count', $count + 1 );
		}
	} elseif ( 0 === strpos( $key, 'url_' ) ) {
		$hash = preg_replace( '/[^a-f0-9]/', '', substr( $key, 4 ) );
		$url  = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
		$all  = get_option( 'tmt_external_click_counts', array() );
		$all  = is_array( $all ) ? $all : array();
		$url  = ( $url && strlen( $url ) <= 2000 && in_array( wp_parse_url( $url, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) ) ? $url : '';
		if ( '' !== $url && 32 === strlen( $hash ) && ( isset( $all[ $hash ] ) || count( $all ) < 5000 ) ) {
			if ( ! isset( $all[ $hash ] ) ) {
				$all[ $hash ] = array(
					'url'   => '',
					'count' => 0,
				);
			}
			if ( empty( $all[ $hash ]['url'] ) ) {
				$all[ $hash ]['url'] = $url;
			}
			$all[ $hash ]['count'] = (int) $all[ $hash ]['count'] + 1;
			update_option( 'tmt_external_click_counts', $all, false );
		}
	}
	wp_die();
}
add_action( 'wp_ajax_nopriv_ivbc_click', 'ivbc_click_ajax' );
add_action( 'wp_ajax_ivbc_click', 'ivbc_click_ajax' );

if ( is_admin() ) {
	/**
	 * "Clicks" column in the Posts list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	function ivbc_click_column( $columns ) {
		$columns['click_count'] = __( 'Card clicks', 'infovarious-blog-card' );
		return $columns;
	}
	add_filter( 'manage_posts_columns', 'ivbc_click_column' );

	/**
	 * Column content.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 */
	function ivbc_click_column_content( $column, $post_id ) {
		if ( 'click_count' === $column ) {
			echo esc_html( (string) (int) get_post_meta( $post_id, 'nlink_click_count', true ) );
		}
	}
	add_action( 'manage_posts_custom_column', 'ivbc_click_column_content', 10, 2 );

	/**
	 * Tools page for external links.
	 */
	function ivbc_click_menu() {
		add_management_page( __( 'Card click counts', 'infovarious-blog-card' ), __( 'Card click counts', 'infovarious-blog-card' ), 'manage_options', 'tmt-external-click-counts', 'ivbc_click_page' );
	}
	add_action( 'admin_menu', 'ivbc_click_menu' );

	/**
	 * Renders the page.
	 */
	function ivbc_click_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$counts = get_option( 'tmt_external_click_counts', array() );
		$counts = is_array( $counts ) ? $counts : array();
		uasort(
			$counts,
			function ( $a, $b ) {
				return ( $b['count'] ?? 0 ) <=> ( $a['count'] ?? 0 );
			}
		);
		echo '<div class="wrap"><h1>' . esc_html__( 'Card click counts (other sites)', 'infovarious-blog-card' ) . '</h1>';
		echo '<p>' . esc_html__( 'Clicks on cards that point to your own posts are shown in the Posts list.', 'infovarious-blog-card' ) . '</p>';
		if ( ! $counts ) {
			echo '<p>' . esc_html__( 'No clicks yet.', 'infovarious-blog-card' ) . '</p></div>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>URL</th><th style="width:120px;">' . esc_html__( 'Clicks', 'infovarious-blog-card' ) . '</th></tr></thead><tbody>';
		foreach ( $counts as $row ) {
			$row_url = isset( $row['url'] ) ? $row['url'] : '';
			echo '<tr><td><a href="' . esc_url( $row_url ) . '" target="_blank" rel="noopener">' . esc_html( $row_url ) . '</a></td><td>' . esc_html( (string) ( isset( $row['count'] ) ? (int) $row['count'] : 0 ) ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}
}
