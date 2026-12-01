<?php
/**
 * Shortcodes [ivbc_linkcard], [ivbc_glink] and [ivbc_nlink].
 *
 * @package Infovarious_Blog_Card
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Text shown on the cards. Empty settings fall back to the defaults.
 *
 * @param string $which linkcard|glink|readmore|nlink|nlink_more.
 * @return string
 */
function ivbc_label( $which ) {
	$settings = ivbc_get_settings();
	$key      = ( 'nlink_more' === $which ) ? 'label_nlink_more' : 'label_' . $which;
	if ( ! empty( $settings[ $key ] ) ) {
		return $settings[ $key ];
	}
	switch ( $which ) {
		case 'linkcard':
			return __( 'Recommended reading', 'infovarious-blog-card' );
		case 'glink':
		case 'nlink':
			return __( 'Related article', 'infovarious-blog-card' );
		case 'nlink_more':
			return __( 'Continue reading', 'infovarious-blog-card' );
		default:
			return __( 'Read more', 'infovarious-blog-card' );
	}
}

/**
 * Bookmark icon used in the badge.
 *
 * @param int $size Pixel size.
 * @return string
 */
function ivbc_badge_icon( $size ) {
	return '<svg xmlns="http://www.w3.org/2000/svg" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 384 512" aria-hidden="true" focusable="false" style="vertical-align:-2px;margin-right:4px;"><path fill="currentColor" d="M0 48C0 21.5 21.5 0 48 0l288 0c26.5 0 48 21.5 48 48l0 440c0 9-5 17.2-13 21.3s-17.6 3.4-24.9-1.8L192 397.5 37.9 507.5c-7.3 5.2-16.9 5.9-24.9 1.8S0 497 0 488L0 48z"/></svg>';
}

/**
 * Small favicon next to the URL.
 *
 * @param string $url URL.
 * @return string
 */
function ivbc_favicon_html( $url ) {
	$settings = ivbc_get_settings();
	if ( empty( $settings['favicon'] ) ) {
		return '';
	}
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( empty( $host ) ) {
		return '';
	}
	return '<span class="favicon"><img src="' . esc_url( 'https://www.google.com/s2/favicons?domain=' . rawurlencode( $host ) ) . '" width="16" height="16" alt="" loading="lazy" decoding="async"></span> ';
}

/**
 * Date and category line for posts of this site.
 *
 * @param int    $post_id Post ID.
 * @param string $prefix  CSS class prefix (blogcard or blog-card).
 * @return string
 */
function ivbc_meta_html( $post_id, $prefix ) {
	if ( ! $post_id ) {
		return '';
	}
	$date  = get_the_date( 'Y.m.d', $post_id );
	$names = array();
	foreach ( (array) get_the_category( $post_id ) as $cat ) {
		$names[] = esc_html( $cat->name );
	}
	if ( ! $date && ! $names ) {
		return '';
	}
	$sep  = ( 'blogcard' === $prefix ) ? '_' : '-';
	$html = '<div class="' . esc_attr( $prefix . $sep ) . 'meta">';
	if ( $date ) {
		$html .= '<span class="' . esc_attr( $prefix . $sep ) . 'date">&#x1F4C5; ' . esc_html( $date ) . '</span>';
	}
	if ( $date && $names ) {
		$html .= ' | ';
	}
	if ( $names ) {
		$html .= '<span class="' . esc_attr( $prefix . $sep ) . 'cat">&#x1F4C2; ' . implode( ', ', $names ) . '</span>';
	}
	return $html . '</div>';
}

/**
 * Image tag shared by both cards. Lazy loading is off so the card does not
 * jump when other lazy-load plugins are active.
 *
 * @param string $src    Image URL.
 * @param int    $width  Width.
 * @param int    $height Height.
 * @param string $style  Inline style.
 * @return string
 */
function ivbc_img_html( $src, $width, $height, $style ) {
	return '<img src="' . esc_url( $src ) . '" width="' . (int) $width . '" height="' . (int) $height . '" loading="eager" decoding="sync" alt="" data-no-lazy="1" data-skip-lazy="1" class="no-lazy" style="' . esc_attr( $style ) . '">';
}

/**
 * [ivbc_linkcard url="" title="" excerpt=""]
 *
 * @param array $atts Attributes.
 * @return string
 */
function ivbc_shortcode_linkcard( $atts ) {
	$atts = shortcode_atts(
		array(
			'url'     => '',
			'title'   => '',
			'excerpt' => '',
		),
		$atts,
		'ivbc_linkcard'
	);

	$raw_url = html_entity_decode( (string) $atts['url'], ENT_QUOTES, 'UTF-8' );
	$url     = esc_url( $raw_url );
	if ( '' === $url ) {
		return '';
	}

	$fallback = ivbc_fallback_image_url();
	$post_id  = ivbc_url_to_postid( $url );

	if ( $post_id ) {
		$title       = get_the_title( $post_id );
		$description = ivbc_post_excerpt( $post_id );
		$thumb       = '';
		if ( has_post_thumbnail( $post_id ) ) {
			$img = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), 'medium' );
			if ( ! empty( $img[0] ) ) {
				$thumb = $img[0];
			}
		}
		$thumb = $thumb ? $thumb : $fallback;
		$meta  = ivbc_meta_html( $post_id, 'blogcard' );
	} else {
		$data        = ivbc_get_ogp( $raw_url );
		$title       = $atts['title'] ? $atts['title'] : $url;
		$description = $atts['excerpt'];
		$thumb       = $fallback;
		$meta        = '';
		if ( is_array( $data ) && empty( $data['error'] ) ) {
			$title       = ! empty( $data['title'] ) ? $data['title'] : $title;
			$description = ! empty( $data['description'] ) ? $data['description'] : $description;
			$thumb       = ! empty( $data['image'] ) ? $data['image'] : $thumb;
		}
	}

	$click_key = $post_id ? 'post_' . $post_id : 'url_' . md5( $raw_url );
	$external  = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 512 512" aria-hidden="true" focusable="false" style="opacity:1;float:right;"><path fill="#5072fa" d="M422.002,6.017C315.33,20.736,213.205,220.861,162.939,313.486c-12.641,23.297,9.422,35.406,22.422,13.125c9.344-16.016,32.109-62.5,44.422-60.094c58.797,9.797,90.156-28.547,67.891-52.672c74.797,1.531,111.875-39.609,90.656-64.609c22.313,7.063,55.078,6.031,83.766-9.609C533.33,106.22,529.627-8.827,422.002,6.017z"/></svg>';

	$html  = '<div class="blogcard ex">';
	$html .= '<span class="blogcard-badge">' . ivbc_badge_icon( 13 ) . esc_html( ivbc_label( 'linkcard' ) ) . '</span>';
	$html .= '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" class="tmt-click-track" data-click-key="' . esc_attr( $click_key ) . '">';
	$html .= '<div class="blogcard_thumbnail">' . ivbc_img_html( $thumb, 250, 250, 'width:250px;height:250px;object-fit:cover;display:block;' ) . '</div>';
	$html .= '<div class="blogcard_content">';
	$html .= '<div class="blogcard_title">' . esc_html( $title ) . '</div>';
	$html .= '<div class="blogcard_excerpt">' . esc_html( $description ) . '</div>';
	$html .= '<div class="blogcard_link">' . ivbc_favicon_html( $url ) . 'URL: ' . esc_html( $url ) . ' ' . $external . '</div>';
	$html .= $meta;
	$html .= '<p class="readmore_right"><span class="readmore_btn">' . esc_html( ivbc_label( 'readmore' ) ) . '</span></p>';
	$html .= '</div>';
	$html .= '<div style="clear:both;"></div>';
	$html .= '</a></div>';

	return $html;
}

/**
 * [ivbc_glink url="" g_title="" g_dsc="" g_sitename=""]
 *
 * @param array $atts Attributes.
 * @return string
 */
function ivbc_shortcode_glink( $atts ) {
	$atts = shortcode_atts(
		array(
			'url'        => '',
			'g_title'    => '',
			'g_dsc'      => '',
			'g_sitename' => '',
		),
		$atts,
		'ivbc_glink'
	);

	$raw_url = html_entity_decode( (string) $atts['url'], ENT_QUOTES, 'UTF-8' );
	$url     = esc_url( $raw_url );
	if ( '' === $url ) {
		return '';
	}

	$thumb   = ivbc_fallback_image_url();
	$post_id = ivbc_url_to_postid( $url );

	if ( $post_id && has_post_thumbnail( $post_id ) ) {
		$img = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), 'medium' );
		if ( ! empty( $img[0] ) ) {
			$thumb = $img[0];
		}
	} elseif ( ! $post_id ) {
		$data = ivbc_get_ogp( $raw_url );
		if ( is_array( $data ) && empty( $data['error'] ) && ! empty( $data['image'] ) ) {
			$thumb = $data['image'];
		}
	}

	$click_key = $post_id ? 'post_' . $post_id : 'url_' . md5( $raw_url );
	$title     = '' !== $atts['g_title'] ? $atts['g_title'] : $raw_url;

	$html  = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" class="blog-card-link-wrapper tmt-click-track" data-click-key="' . esc_attr( $click_key ) . '">';
	$html .= '<div class="blog-card">';
	$html .= '<span class="blog-card-badge">' . ivbc_badge_icon( 12 ) . esc_html( ivbc_label( 'glink' ) ) . '</span>';
	$html .= '<div class="blog-card-thumbnail">' . ivbc_img_html( $thumb, 120, 120, 'width:100%;height:100%;object-fit:cover;display:block;' ) . '</div>';
	$html .= '<div class="blog-card-content">';
	$html .= '<div class="blog-card-title">' . esc_html( $title ) . '</div>';
	$html .= '<div class="blog-card-excerpt">' . esc_html( $atts['g_dsc'] ) . '</div>';
	$html .= '<div class="blog-card-link">' . ivbc_favicon_html( $url ) . esc_html( $url ) . '</div>';
	$html .= ivbc_meta_html( $post_id, 'blog-card' );
	$html .= '<div class="blog-card-sitename">' . esc_html( $atts['g_sitename'] );
	$html .= '<p class="readmore_right"><span class="readmore_btn">' . esc_html( ivbc_label( 'readmore' ) ) . '</span></p>';
	$html .= '</div></div></div></a>';

	return $html;
}

/**
 * [ivbc_nlink url="" title="" excerpt=""] - card for a post of this site only.
 *
 * @param array $atts Attributes.
 * @return string
 */
function ivbc_shortcode_nlink( $atts ) {
	$atts = shortcode_atts(
		array(
			'url'     => '',
			'title'   => '',
			'excerpt' => '',
		),
		$atts,
		'ivbc_nlink'
	);

	$url = esc_url( html_entity_decode( (string) $atts['url'], ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $url ) {
		return '';
	}
	$post_id = ivbc_url_to_postid( $url );
	$post    = $post_id ? get_post( $post_id ) : null;
	if ( ! $post ) {
		return '<a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a>';
	}

	$title = '' !== $atts['title'] ? $atts['title'] : get_the_title( $post_id );
	if ( '' !== $atts['excerpt'] ) {
		$excerpt = $atts['excerpt'];
	} else {
		$source  = '' !== $post->post_excerpt ? $post->post_excerpt : $post->post_content;
		$source  = str_replace( '&nbsp;', ' ', wp_strip_all_tags( strip_shortcodes( preg_replace( '/<!--more-->.+/is', '', $source ) ) ) );
		$excerpt = wp_html_excerpt( trim( $source ), 90 );
	}

	$img_src = ivbc_fallback_image_url();
	if ( has_post_thumbnail( $post_id ) ) {
		$img = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), array( 120, 200 ) );
		if ( ! empty( $img[0] ) ) {
			$img_src = $img[0];
		}
	}
	$img_tag = '<img src="' . esc_url( $img_src ) . '" alt="' . esc_attr( $title ) . '" width="120" height="200" loading="lazy" decoding="async">';

	$names = array();
	foreach ( (array) get_the_category( $post_id ) as $cat ) {
		$names[] = $cat->name;
	}

	$html  = '<div><a href="' . esc_url( $url ) . '" class="tmt-blog-card tmt-click-track" data-click-key="' . esc_attr( 'post_' . $post_id ) . '" target="_blank" rel="noopener">';
	$html .= '<div class="tmt-blog-card-box">';
	$html .= '<span class="tmt-blog-card-badge">' . ivbc_badge_icon( 12 ) . esc_html( ivbc_label( 'nlink' ) ) . '</span>';
	$html .= '<div class="tmt-blog-card-thumbnail">' . $img_tag . '</div>';
	$html .= '<div class="tmt-blog-card-content">';
	$html .= '<div class="tmt-blog-card-title">' . esc_html( $title ) . '</div>';
	$html .= '<div class="tmt-blog-card-excerpt">' . esc_html( $excerpt ) . '</div>';
	$html .= '<div class="tmt-blog-card-meta"><span class="tmt-blog-card-date">&#x1F4C5; ' . esc_html( get_the_date( 'Y.m.d', $post_id ) ) . '</span> | <span class="tmt-blog-card-cat">&#x1F4C2; ' . esc_html( implode( ', ', $names ) ) . '</span></div>';
	$html .= '</div></div>';
	$html .= '<span class="tmt-blog-card-readmore">' . esc_html( ivbc_label( 'nlink_more' ) ) . '</span>';
	$html .= '<div class="ivbc-clear"></div></a></div>';

	return $html;
}


/**
 * Shortcode tags in use: the prefixed ones, plus the short legacy names
 * when the "legacy shortcode names" option is on.
 *
 * @return array tag => callback.
 */
function ivbc_shortcode_map() {
	$map      = array(
		'ivbc_linkcard' => 'ivbc_shortcode_linkcard',
		'ivbc_glink'    => 'ivbc_shortcode_glink',
		'ivbc_nlink'    => 'ivbc_shortcode_nlink',
	);
	$settings = ivbc_get_settings();
	if ( ! empty( $settings['legacy_shortcodes'] ) ) {
		$map['sc_Linkcard'] = 'ivbc_shortcode_linkcard';
		$map['glink']       = 'ivbc_shortcode_glink';
		$map['nlink']       = 'ivbc_shortcode_nlink';
	}
	return $map;
}

/**
 * Registers the shortcodes. Runs on init, after a theme's functions.php,
 * so these versions are the ones used. An admin notice (see admin.php) asks
 * to remove old copies of the same code.
 */
function ivbc_register_shortcodes() {
	foreach ( ivbc_shortcode_map() as $tag => $callback ) {
		add_shortcode( $tag, $callback );
	}
}
add_action( 'init', 'ivbc_register_shortcodes', 20 );

/**
 * Whether the content contains one of the card shortcodes.
 *
 * @param string $content Post content.
 * @return bool
 */
function ivbc_content_has_card( $content ) {
	foreach ( array_keys( ivbc_shortcode_map() ) as $tag ) {
		if ( has_shortcode( $content, $tag ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Loads the stylesheet only when a card is on the page.
 */
function ivbc_enqueue_style() {
	$settings = ivbc_get_settings();
	if ( empty( $settings['load_css'] ) ) {
		return;
	}
	wp_register_style( 'ivbc-card', plugins_url( 'assets/blog-card.css', IVBC_FILE ), array(), IVBC_VERSION );
	global $post;
	if ( is_a( $post, 'WP_Post' ) && ivbc_content_has_card( $post->post_content ) ) {
		wp_enqueue_style( 'ivbc-card' );
	}
}
add_action( 'wp_enqueue_scripts', 'ivbc_enqueue_style' );

/**
 * Cards can also come from widgets or builders; enqueue on demand then.
 *
 * @param string $output Shortcode output.
 * @param string $tag    Shortcode tag.
 * @return string
 */
function ivbc_late_style( $output, $tag ) {
	if ( array_key_exists( $tag, ivbc_shortcode_map() ) ) {
		ivbc_enqueue_tracker();
		$settings = ivbc_get_settings();
		if ( ! empty( $settings['load_css'] ) && ! wp_style_is( 'ivbc-card', 'enqueued' ) ) {
			wp_register_style( 'ivbc-card', plugins_url( 'assets/blog-card.css', IVBC_FILE ), array(), IVBC_VERSION );
			wp_enqueue_style( 'ivbc-card' );
		}
	}
	return $output;
}
add_filter( 'do_shortcode_tag', 'ivbc_late_style', 10, 2 );
