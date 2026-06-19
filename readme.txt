=== FX Dummy Post Generator ===
Contributors: webfx
Tags: dummy content, acf, wysiwyg, post generator
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate dummy posts from a page's first ACF WYSIWYG block with excerpts, featured images, and bulk cleanup.

== Description ==

FX Dummy Post Generator creates published posts for testing and development. Select a source page, choose how many posts to generate, and the plugin copies the full first `acf/wysiwyg` block (including all block settings) into each new post.

Features:

* Copies the complete serialized ACF WYSIWYG block, not just the content field
* Falls back to the first ACF WYSIWYG meta field when no block is found
* Auto-generates post excerpts from block content
* Assigns a user-selected placeholder image as the featured image
* Tracks all generated posts in an admin registry
* Delete all generated posts in one action
* Cleans up tracked posts on plugin uninstall

== Installation ==

1. Upload the `fx-dummy-post-generator` folder to `/wp-content/plugins/`
2. Activate the plugin through the Plugins menu
3. Go to Tools > FX Dummy Post Generator

== Frequently Asked Questions ==

= Does this require ACF? =

Block extraction works without ACF if the source page uses `acf/wysiwyg` blocks. The meta field fallback requires Advanced Custom Fields.

= What happens when I delete the plugin? =

All tracked generated posts are permanently deleted via `uninstall.php`.

== Filters ==

* `fx_dpg_max_posts` - Maximum posts per generation (default: 100)
* `fx_dpg_source_block` - Filter the block array before serialization
* `fx_dpg_post_content` - Filter the serialized block markup
* `fx_dpg_post_data` - Filter post data before `wp_insert_post()`

== Changelog ==

= 1.0.0 =
* Initial release
