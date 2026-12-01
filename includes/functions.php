<?php
/**
 * Settings, cache and Open Graph helpers.
 *
 * @package Infovarious_Blog_Card
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default settings.
 *
 * @return array
 */
function ivbc_default_settings() {
	return array(
		'thumbnail_ws_key' => '',
		'fallback_image'   => '',
		'ignore_images'    => '',
		'favicon'          => 0,
		'legacy_shortcodes' => 0,
		'load_css'         => 1,
		'db_cache'         => 1,
		'label_linkcard'   => '',
		'label_glink'      => '',
		'label_readmore'   => '',
		'label_nlink'      => '',
		'label_nlink_more' => '',
		'count_clicks'     => 1,
	);
}

/**
 * Cleans the settings.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function ivbc_sanitize_settings( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$defaults = ivbc_default_settings();
	$output   = $defaults;

	$output['thumbnail_ws_key'] = isset( $input['thumbnail_ws_key'] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $input['thumbnail_ws_key'] ) : '';
	$output['fallback_image']   = isset( $input['fallback_image'] ) ? esc_url_raw( trim( (string) $input['fallback_image'] ) ) : '';
	$output['ignore_images']    = isset( $input['ignore_images'] ) ? sanitize_textarea_field( (string) $input['ignore_images'] ) : '';
	foreach ( array( 'favicon', 'legacy_shortcodes', 'load_css', 'db_cache', 'count_clicks' ) as $flag ) {
		$output[ $flag ] = empty( $input[ $flag ] ) ? 0 : 1;
	}
	foreach ( array( 'label_linkcard', 'label_glink', 'label_readmore', 'label_nlink', 'label_nlink_more' ) as $label ) {
		$output[ $label ] = isset( $input[ $label ] ) ? sanitize_text_field( (string) $input[ $label ] ) : '';
	}
	return $output;
}

/**
 * Saved settings.
 *
 * @return array
 */
function ivbc_get_settings() {
	$saved = get_option( IVBC_OPTION, null );
	if ( null === $saved ) {
		return ivbc_default_settings(); // Nothing saved yet: all defaults, favicon and legacy shortcode names are off.
	}
	return ivbc_sanitize_settings( wp_parse_args( is_array( $saved ) ? $saved : array(), ivbc_default_settings() ) );
}

/**
 * Image shown when a page has no usable image.
 *
 * @return string
 */
function ivbc_fallback_image_url() {
	$settings = ivbc_get_settings();
	$url      = $settings['fallback_image'] ? $settings['fallback_image'] : plugins_url( 'assets/no-image.svg', IVBC_FILE );

	/**
	 * Filters the fallback image URL.
	 *
	 * @param string $url Image URL.
	 */
	return (string) apply_filters( 'ivbc_fallback_image', $url );
}

/**
 * Reads a cached value. Optionally bypasses a persistent object cache, which
 * can make transients disappear on some hosts.
 *
 * @param string $key Cache key.
 * @return mixed
 */
function ivbc_cache_get( $key ) {
	$settings = ivbc_get_settings();
	$previous = wp_using_ext_object_cache( $settings['db_cache'] ? false : wp_using_ext_object_cache() );
	$value    = get_transient( $key );
	wp_using_ext_object_cache( $previous );
	return $value;
}

/**
 * Saves a cached value.
 *
 * @param string $key   Cache key.
 * @param mixed  $value Value.
 * @param int    $ttl   Seconds.
 */
function ivbc_cache_set( $key, $value, $ttl ) {
	$settings = ivbc_get_settings();
	$previous = wp_using_ext_object_cache( $settings['db_cache'] ? false : wp_using_ext_object_cache() );
	set_transient( $key, $value, $ttl );
	wp_using_ext_object_cache( $previous );
}

/**
 * Cache key for an external URL.
 *
 * @param string $url URL.
 * @return string
 */
function ivbc_cache_key( $url ) {
	return 'ivbc_og_' . md5( $url );
}

/**
 * Reads the cache written by the earlier theme code (ogp_cache_ / glink_thumb_),
 * so cards do not start empty after switching to the plugin.
 *
 * @param string $url URL.
 * @return array|null Same shape as the plugin's own cache, or null.
 */
function ivbc_legacy_cache( $url ) {
	$hash   = md5( $url );
	$legacy = ivbc_cache_get( 'ogp_cache_' . $hash );
	if ( is_array( $legacy ) && empty( $legacy['error'] ) ) {
		return array(
			'title'       => isset( $legacy['title'] ) ? (string) $legacy['title'] : '',
			'description' => isset( $legacy['description'] ) ? (string) $legacy['description'] : '',
			'image'       => isset( $legacy['image'] ) ? (string) $legacy['image'] : '',
			'error'       => false,
		);
	}
	$legacy = ivbc_cache_get( 'glink_thumb_' . $hash );
	if ( is_array( $legacy ) && empty( $legacy['error'] ) && ! empty( $legacy['thumbnail'] ) ) {
		return array(
			'title'       => '',
			'description' => '',
			'image'       => (string) $legacy['thumbnail'],
			'error'       => false,
		);
	}
	return null;
}

/**
 * Encodes the path of a URL that contains Japanese or other multibyte characters,
 * without encoding it twice.
 *
 * @param string $url URL.
 * @return string
 */
function ivbc_encode_url( $url ) {
	if ( '' === $url ) {
		return '';
	}
	$parts = wp_parse_url( $url );
	if ( ! $parts ) {
		return $url;
	}
	$scheme   = isset( $parts['scheme'] ) ? $parts['scheme'] . '://' : '';
	$host     = isset( $parts['host'] ) ? $parts['host'] : '';
	$port     = isset( $parts['port'] ) ? ':' . $parts['port'] : '';
	$path     = isset( $parts['path'] ) ? $parts['path'] : '';
	$query    = ! empty( $parts['query'] ) ? '?' . $parts['query'] : '';
	$fragment = ! empty( $parts['fragment'] ) ? '#' . $parts['fragment'] : '';

	$path = implode( '/', array_map( 'rawurlencode', explode( '/', rawurldecode( $path ) ) ) );

	return $scheme . $host . $port . $path . $query . $fragment;
}

/**
 * Makes an image URL from an Open Graph tag absolute.
 *
 * @param string $image_url Value of the tag.
 * @param string $page_url  URL of the page the tag came from.
 * @return string
 */
function ivbc_absolute_image_url( $image_url, $page_url ) {
	$image_url = trim( $image_url );
	if ( '' === $image_url ) {
		return '';
	}
	$scheme = wp_parse_url( $page_url, PHP_URL_SCHEME );
	$host   = wp_parse_url( $page_url, PHP_URL_HOST );

	if ( 0 === strpos( $image_url, '//' ) ) {
		$image_url = ( $scheme ? $scheme : 'https' ) . ':' . $image_url;
	} elseif ( 0 === strpos( $image_url, '/' ) ) {
		if ( $scheme && $host ) {
			$image_url = $scheme . '://' . $host . $image_url;
		}
	} elseif ( ! preg_match( '#^[a-z][a-z0-9+.\-]*://#i', $image_url ) && $scheme && $host ) {
		$path      = (string) wp_parse_url( $page_url, PHP_URL_PATH );
		$dir       = substr( $path, 0, (int) strrpos( $path, '/' ) + 1 );
		$image_url = $scheme . '://' . $host . ( '' === $dir ? '/' : $dir ) . $image_url;
	}

	return esc_url_raw( ivbc_encode_url( $image_url ) );
}

/**
 * User agent used when fetching other sites.
 *
 * @return string
 */
function ivbc_user_agent() {
	// A browser-like name is used because some sites refuse unknown clients.
	$agent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 InfovariousBlogCard/' . IVBC_VERSION;

	/**
	 * Filters the user agent used to fetch other sites.
	 *
	 * @param string $agent User agent.
	 */
	return (string) apply_filters( 'ivbc_user_agent', $agent );
}

/**
 * Converts HTML to UTF-8 using the HTTP header or the page's own charset declaration.
 *
 * @param string $html         HTML.
 * @param string $content_type Content-Type header value.
 * @return string
 */
function ivbc_to_utf8( $html, $content_type ) {
	if ( '' === $html || ! function_exists( 'mb_convert_encoding' ) ) {
		return $html;
	}
	$charset = '';
	if ( preg_match( '/charset=([\w\-]+)/i', (string) $content_type, $m ) ) {
		$charset = $m[1];
	} elseif ( preg_match( '/<meta[^>]+charset=["\']?\s*([\w\-]+)/i', substr( $html, 0, 4096 ), $m ) ) {
		$charset = $m[1];
	}
	$charset = strtoupper( trim( $charset ) );
	if ( '' === $charset ) {
		return mb_check_encoding( $html, 'UTF-8' ) ? $html : mb_convert_encoding( $html, 'UTF-8', 'SJIS-win,EUC-JP,JIS,ISO-8859-1' );
	}
	if ( 'UTF-8' === $charset || 'UTF8' === $charset ) {
		return $html;
	}
	if ( in_array( $charset, array( 'SHIFT_JIS', 'SHIFT-JIS', 'X-SJIS', 'WINDOWS-31J', 'MS_KANJI' ), true ) ) {
		$charset = 'SJIS-win';
	}
	$converted = @mb_convert_encoding( $html, 'UTF-8', $charset ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- unknown charset names only produce a warning.
	return false === $converted ? $html : $converted;
}

/**
 * Reads the title, description and image of an HTML page.
 *
 * @param string $html HTML (UTF-8).
 * @return array title, description, image.
 */
function ivbc_parse_ogp( $html ) {
	$result = array(
		'title'       => '',
		'description' => '',
		'image'       => '',
	);
	if ( '' === trim( $html ) ) {
		return $result;
	}

	$meta   = array();
	$plain  = '';
	$title  = '';
	$image2 = '';

	if ( class_exists( 'DOMDocument' ) ) {
		$previous = libxml_use_internal_errors( true );
		$doc      = new DOMDocument();
		$doc->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		foreach ( $doc->getElementsByTagName( 'meta' ) as $tag ) {
			$key = '' !== $tag->getAttribute( 'property' ) ? $tag->getAttribute( 'property' ) : $tag->getAttribute( 'name' );
			$val = $tag->hasAttribute( 'content' ) ? $tag->getAttribute( 'content' ) : $tag->getAttribute( 'value' );
			if ( '' !== $key && '' !== $val && ! isset( $meta[ strtolower( $key ) ] ) ) {
				$meta[ strtolower( $key ) ] = $val;
			}
		}
		$titles = $doc->getElementsByTagName( 'title' );
		if ( $titles->length > 0 ) {
			$title = trim( $titles->item( 0 )->textContent );
		}
		foreach ( $doc->getElementsByTagName( 'link' ) as $link ) {
			if ( 'image_src' === strtolower( $link->getAttribute( 'rel' ) ) && '' !== $link->getAttribute( 'href' ) ) {
				$image2 = $link->getAttribute( 'href' );
				break;
			}
		}
	} elseif ( preg_match_all( '/<meta\s[^>]*>/i', $html, $tags ) ) {
		foreach ( $tags[0] as $tag ) {
			if ( preg_match( '/(?:property|name)=["\']([^"\']+)["\']/i', $tag, $k ) && preg_match( '/content=["\']([^"\']*)["\']/i', $tag, $v ) ) {
				$meta[ strtolower( $k[1] ) ] = html_entity_decode( $v[1], ENT_QUOTES, 'UTF-8' );
			}
		}
		if ( preg_match( '#<title[^>]*>(.*?)</title>#is', $html, $t ) ) {
			$title = trim( html_entity_decode( $t[1], ENT_QUOTES, 'UTF-8' ) );
		}
	}

	$result['title']       = isset( $meta['og:title'] ) ? $meta['og:title'] : $title;
	$result['description'] = isset( $meta['og:description'] ) ? $meta['og:description'] : ( isset( $meta['description'] ) ? $meta['description'] : $plain );
	if ( isset( $meta['og:image'] ) ) {
		$result['image'] = $meta['og:image'];
	} elseif ( isset( $meta['twitter:image'] ) ) {
		$result['image'] = $meta['twitter:image'];
	} else {
		$result['image'] = $image2;
	}

	return $result;
}

/**
 * Checks that an image URL answers, and chooses the image to use.
 *
 * @param string $raw_image Value of og:image (may be empty).
 * @param string $page_url  URL of the page.
 * @return array url, from_page (true if the image came from the page itself).
 */
function ivbc_resolve_image( $raw_image, $page_url ) {
	$candidate = ivbc_absolute_image_url( $raw_image, $page_url );

	if ( '' !== $candidate ) {
		$args  = array(
			'timeout'     => 5,
			'redirection' => 5,
			'user-agent'  => ivbc_user_agent(),
		);
		$valid = false;

		$response = wp_safe_remote_head( $candidate, $args );
		if ( ! is_wp_error( $response ) ) {
			$code  = (int) wp_remote_retrieve_response_code( $response );
			$valid = ( $code >= 200 && $code < 400 );
		}
		if ( ! $valid ) { // Some servers do not answer HEAD.
			$args['limit_response_size'] = 1024;
			$response                    = wp_safe_remote_get( $candidate, $args );
			if ( ! is_wp_error( $response ) ) {
				$code  = (int) wp_remote_retrieve_response_code( $response );
				$valid = ( $code >= 200 && $code < 400 );
			}
		}

		/**
		 * Filters whether an image URL is a placeholder that should not be used
		 * (for example a "no image" picture). Return true to ignore it.
		 *
		 * @param bool   $is_placeholder Default false.
		 * @param string $candidate      Image URL.
		 * @param string $page_url       Page URL.
		 */
		$placeholder = false;
		$settings_i  = ivbc_get_settings();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $settings_i['ignore_images'] ) as $word ) {
			$word = trim( $word );
			if ( '' !== $word && false !== stripos( $candidate, $word ) ) {
				$placeholder = true;
				break;
			}
		}
		if ( $valid && ! apply_filters( 'ivbc_og_image_is_placeholder', $placeholder, $candidate, $page_url ) ) {
			return array(
				'url'       => $candidate,
				'from_page' => true,
			);
		}
	}

	// Optional screenshot service, used only when an API key is saved.
	$settings = ivbc_get_settings();
	if ( '' !== $settings['thumbnail_ws_key'] ) {
		return array(
			'url'       => 'https://api.thumbnail.ws/api/' . rawurlencode( $settings['thumbnail_ws_key'] ) . '/thumbnail/get?url=' . rawurlencode( $page_url ) . '&width=480',
			'from_page' => false,
		);
	}

	return array(
		'url'       => '',
		'from_page' => false,
	);
}

/**
 * Fetches a page and caches its title, description and image. Runs from WP-Cron.
 *
 * @param string $url URL.
 */
function ivbc_fetch_ogp( $url ) {
	$url = (string) $url;
	$key = ivbc_cache_key( $url );

	$cached = ivbc_cache_get( $key );
	if ( is_array( $cached ) && empty( $cached['error'] ) ) {
		return;
	}

	$response = wp_safe_remote_get(
		ivbc_encode_url( $url ),
		array(
			'timeout'             => 15,
			'redirection'         => 5,
			'user-agent'          => ivbc_user_agent(),
			'limit_response_size' => 1048576,
		)
	);

	$failed = array(
		'title'       => '',
		'description' => '',
		'image'       => '',
		'error'       => true,
	);
	if ( is_wp_error( $response ) || (int) wp_remote_retrieve_response_code( $response ) >= 400 ) {
		ivbc_cache_set( $key, $failed, 5 * MINUTE_IN_SECONDS );
		return;
	}

	$html   = ivbc_to_utf8( wp_remote_retrieve_body( $response ), (string) wp_remote_retrieve_header( $response, 'content-type' ) );
	$parsed = ivbc_parse_ogp( $html );
	$image  = ivbc_resolve_image( $parsed['image'], $url );

	ivbc_cache_set(
		$key,
		array(
			'title'       => wp_strip_all_tags( $parsed['title'] ),
			'description' => wp_strip_all_tags( $parsed['description'] ),
			'image'       => $image['url'],
			'error'       => false,
		),
		$image['from_page'] ? MONTH_IN_SECONDS : WEEK_IN_SECONDS
	);
}
add_action( 'ivbc_fetch_ogp', 'ivbc_fetch_ogp', 10, 1 );

/**
 * Cached data for an external URL. If there is none yet, a fetch is scheduled.
 *
 * @param string $url URL.
 * @return array|null Cached data, or null while it is not available.
 */
function ivbc_get_ogp( $url ) {
	$cached = ivbc_cache_get( ivbc_cache_key( $url ) );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$legacy = ivbc_legacy_cache( $url );
	if ( $legacy ) {
		ivbc_cache_set( ivbc_cache_key( $url ), $legacy, MONTH_IN_SECONDS );
		return $legacy;
	}

	if ( ! wp_next_scheduled( 'ivbc_fetch_ogp', array( $url ) ) ) {
		wp_schedule_single_event( time() + 5, 'ivbc_fetch_ogp', array( $url ) );
	}
	return null;
}

/**
 * ID of the published post a URL of this site points to, or 0.
 *
 * @param string $url URL.
 * @return int
 */
function ivbc_url_to_postid( $url ) {
	$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
	$url_host  = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $site_host || ! $url_host || 0 !== strcasecmp( $site_host, $url_host ) ) {
		return 0;
	}

	$cache_key = 'ivbc_pid_' . md5( $url );
	$cached    = ivbc_cache_get( $cache_key );
	if ( false !== $cached ) {
		return (int) $cached;
	}

	$post_id = (int) url_to_postid( $url );
	if ( ! $post_id ) {
		$post_id = (int) url_to_postid( rawurldecode( $url ) );
	}
	if ( $post_id && 'publish' !== get_post_status( $post_id ) ) {
		$post_id = 0;
	}

	// Only found posts are kept (like the theme code did), so a post that is published later is picked up at once.
	if ( $post_id ) {
		ivbc_cache_set( $cache_key, $post_id, DAY_IN_SECONDS );
	}

	return $post_id;
}

/**
 * Plain-text excerpt of a post. The theme's "read more" link is not added.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function ivbc_post_excerpt( $post_id ) {
	add_filter( 'excerpt_more', '__return_empty_string', PHP_INT_MAX );
	$excerpt = get_the_excerpt( $post_id );
	remove_filter( 'excerpt_more', '__return_empty_string', PHP_INT_MAX );
	return wp_strip_all_tags( $excerpt );
}
