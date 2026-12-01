<?php
/**
 * Settings page.
 *
 * @package Infovarious_Blog_Card
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the setting.
 */
function ivbc_register_settings() {
	register_setting(
		'ivbc_group',
		IVBC_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'ivbc_sanitize_settings',
			'default'           => ivbc_default_settings(),
		)
	);
}
add_action( 'admin_init', 'ivbc_register_settings' );

/**
 * Adds the page under Settings.
 */
function ivbc_add_menu() {
	add_options_page(
		__( 'Blog Card', 'infovarious-blog-card' ),
		__( 'Blog Card', 'infovarious-blog-card' ),
		'manage_options',
		'infovarious-blog-card',
		'ivbc_render_page'
	);
}
add_action( 'admin_menu', 'ivbc_add_menu' );

/**
 * Settings link on the plugins list.
 *
 * @param array $links Links.
 * @return array
 */
function ivbc_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=infovarious-blog-card' ) ) . '">' . esc_html__( 'Settings', 'infovarious-blog-card' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( IVBC_FILE ), 'ivbc_action_links' );

/**
 * Tells the site owner when the same shortcodes are still defined elsewhere
 * (for example the old code in the theme's functions.php).
 */
function ivbc_old_code_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$old = array_filter( array( 'show_Linkcard', 'glink_scode', 'nlink_scode', 'tmt_click_ajax', 'tmt_parse_ogp_from_html' ), 'function_exists' );
	if ( ! $old ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>';
	echo esc_html(
		sprintf(
			/* translators: %s: function names */
			__( 'Infovarious Blog Card: the same blog card code is still active in your theme or another plugin (%s). The cards of this plugin are used, but the old code can count clicks twice or add extra output. Remove the old code, then reload.', 'infovarious-blog-card' ),
			implode( ', ', $old )
		)
	);
	echo '</p></div>';
}
add_action( 'admin_notices', 'ivbc_old_code_notice' );

/**
 * Renders the page.
 */
function ivbc_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = ivbc_get_settings();
	$n = IVBC_OPTION;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Blog Card', 'infovarious-blog-card' ); ?></h1>
		<p><?php esc_html_e( 'Use [ivbc_linkcard url="https://..."] or [ivbc_glink url="https://..."] for any page, and [ivbc_nlink url="https://..."] for a post of this site.', 'infovarious-blog-card' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'ivbc_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ivbc_key"><?php esc_html_e( 'thumbnail.ws API key (optional)', 'infovarious-blog-card' ); ?></label></th>
					<td>
						<input type="password" id="ivbc_key" name="<?php echo esc_attr( $n ); ?>[thumbnail_ws_key]" value="<?php echo esc_attr( $s['thumbnail_ws_key'] ); ?>" class="regular-text" autocomplete="off">
						<p class="description"><?php esc_html_e( 'Used only for external pages that have no image of their own. The address of that page is then sent to thumbnail.ws to get a screenshot. Leave empty to use the fallback image instead.', 'infovarious-blog-card' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ivbc_fb"><?php esc_html_e( 'Fallback image URL', 'infovarious-blog-card' ); ?></label></th>
					<td>
						<input type="url" id="ivbc_fb" name="<?php echo esc_attr( $n ); ?>[fallback_image]" value="<?php echo esc_attr( $s['fallback_image'] ); ?>" class="regular-text" placeholder="https://">
						<p class="description"><?php esc_html_e( 'Shown when no image is found. Empty = the image bundled with the plugin.', 'infovarious-blog-card' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ivbc_ign"><?php esc_html_e( 'Ignore images containing', 'infovarious-blog-card' ); ?></label></th>
					<td>
						<textarea id="ivbc_ign" name="<?php echo esc_attr( $n ); ?>[ignore_images]" rows="3" class="large-text code" placeholder="no-image"><?php echo esc_textarea( $s['ignore_images'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One word per line. A page image whose address contains one of these words is treated as "no image" (for example the placeholder picture of another site).', 'infovarious-blog-card' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Texts', 'infovarious-blog-card' ); ?></th>
					<td>
						<p><label><?php esc_html_e( '[sc_Linkcard] badge', 'infovarious-blog-card' ); ?><br><input type="text" name="<?php echo esc_attr( $n ); ?>[label_linkcard]" value="<?php echo esc_attr( $s['label_linkcard'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr__( 'Recommended reading', 'infovarious-blog-card' ); ?>"></label></p>
						<p><label><?php esc_html_e( '[glink] badge', 'infovarious-blog-card' ); ?><br><input type="text" name="<?php echo esc_attr( $n ); ?>[label_glink]" value="<?php echo esc_attr( $s['label_glink'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr__( 'Related article', 'infovarious-blog-card' ); ?>"></label></p>
						<p><label><?php esc_html_e( '[nlink] badge', 'infovarious-blog-card' ); ?><br><input type="text" name="<?php echo esc_attr( $n ); ?>[label_nlink]" value="<?php echo esc_attr( $s['label_nlink'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr__( 'Related article', 'infovarious-blog-card' ); ?>"></label></p>
						<p><label><?php esc_html_e( '[nlink] button', 'infovarious-blog-card' ); ?><br><input type="text" name="<?php echo esc_attr( $n ); ?>[label_nlink_more]" value="<?php echo esc_attr( $s['label_nlink_more'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr__( 'Continue reading', 'infovarious-blog-card' ); ?>"></label></p>
						<p><label><?php esc_html_e( '[sc_Linkcard] and [glink] button', 'infovarious-blog-card' ); ?><br><input type="text" name="<?php echo esc_attr( $n ); ?>[label_readmore]" value="<?php echo esc_attr( $s['label_readmore'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr__( 'Read more', 'infovarious-blog-card' ); ?>"></label></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Options', 'infovarious-blog-card' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[favicon]" value="1" <?php checked( $s['favicon'] ); ?>> <?php esc_html_e( 'Show the site icon next to the address (loads icons from the Google favicon service; off by default)', 'infovarious-blog-card' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[legacy_shortcodes]" value="1" <?php checked( $s['legacy_shortcodes'] ); ?>> <?php esc_html_e( 'Also accept the short shortcode names [sc_Linkcard], [glink] and [nlink] (for content written before this plugin)', 'infovarious-blog-card' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[load_css]" value="1" <?php checked( $s['load_css'] ); ?>> <?php esc_html_e( 'Load the plugin stylesheet (turn off if your theme styles the cards)', 'infovarious-blog-card' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[count_clicks]" value="1" <?php checked( $s['count_clicks'] ); ?>> <?php esc_html_e( 'Count clicks on cards', 'infovarious-blog-card' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[db_cache]" value="1" <?php checked( $s['db_cache'] ); ?>> <?php esc_html_e( 'Keep the cache in the database even if an object cache is installed (fixes cards that stay empty on some hosts)', 'infovarious-blog-card' ); ?></label>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
