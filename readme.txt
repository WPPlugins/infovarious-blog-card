=== Infovarious Blog Card ===
Contributors: infovarious
Tags: blog card, link card, embed, open graph, shortcode
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shortcodes that turn a URL into a blog card (own posts or any other page), with optional click counting.

== Description ==

Use `[ivbc_linkcard url="https://example.com/"]` for a large card or `[ivbc_glink url="https://example.com/" g_title="Title" g_dsc="Description" g_sitename="Site"]` for a compact one.

* `[ivbc_nlink url="https://your-site/post/"]` shows a card for one of your own posts only.
* Content written with the short names `[sc_Linkcard]`, `[glink]` and `[nlink]` keeps working after you tick "Also accept the short shortcode names" in the settings.
* Click counting: clicks on cards are counted per post (column in the Posts list) and per external URL (Tools > Card click counts). No visitor data is stored, only counters. Can be turned off in the settings.
* Your own posts: title, excerpt, featured image, date and categories are read from the post.
* Other sites: title, description and image are read from the page's Open Graph tags in the background (WP-Cron) and cached, so visitors never wait.
* Works with any theme. The stylesheet is loaded only on pages that contain a card.
* Optional: a screenshot service for pages without an image, a fallback image, and your own button/badge texts.

== External services ==

This plugin contacts other websites only when a card points to them.

1. **The linked page itself.** The server of your site requests the page once (and again when the cache expires) to read its title, description and Open Graph image. Only a normal HTTP request with a user agent that names this plugin and your site address is sent.
2. **Google favicon service** (`https://www.google.com/s2/favicons`). Visitors' browsers load the small site icon shown next to the address from Google; the host name of the linked site is sent. Off by default; enable it in Settings > Blog Card. Terms: https://policies.google.com/terms Privacy: https://policies.google.com/privacy
3. **thumbnail.ws** (`https://api.thumbnail.ws`), optional. Only when you enter an API key in the settings and a linked page has no image: the address of that page and your key are sent to create a screenshot, and visitors' browsers load the screenshot from that service. Terms and privacy: https://thumbnail.ws/

== Installation ==

1. Upload the plugin and activate it.
2. Add a shortcode to a post.
3. Optional: Settings > Blog Card.

If you used the same shortcodes with code in your theme's functions.php, remove that code after activating the plugin.

== Frequently Asked Questions ==

= The card shows no image the first time =
Other sites are read in the background. Reload after a minute. WP-Cron must work on your site.

= Can I change the design? =
Turn off "Load the plugin stylesheet" and write your own CSS for `.blogcard` and `.blog-card`.

== Changelog ==

= 1.0.0 =
* First release.
