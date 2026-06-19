<?php
/**
 * Plugin Name:       FX Dummy Post Generator
 * Description:       Generate dummy posts from a page's ACF WYSIWYG content with excerpts, featured images, and bulk cleanup.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WebFX
 * Author URI:        https://www.webfx.com
 * Text Domain:       fx-dummy-post-generator
 * Domain Path:       /languages
 *
 * @package FX_Dummy_Post_Generator
 */

defined( 'ABSPATH' ) || exit;

define( 'FX_DPG_VERSION', '1.0.0' );
define( 'FX_DPG_PLUGIN_FILE', __FILE__ );
define( 'FX_DPG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FX_DPG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once FX_DPG_PLUGIN_DIR . 'includes/class-fx-dummy-post-generator.php';

/**
 * Returns the main plugin instance.
 *
 * @return FX_Dummy_Post_Generator
 */
function fx_dpg() {
	return FX_Dummy_Post_Generator::instance();
}

add_action( 'plugins_loaded', 'fx_dpg' );
