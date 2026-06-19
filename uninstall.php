<?php
/**
 * Uninstall cleanup.
 *
 * @package FX_Dummy_Post_Generator
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once plugin_dir_path( __FILE__ ) . 'includes/class-fx-dummy-post-generator-service.php';

$service = new FX_Dummy_Post_Generator_Service();
$service->delete_all_generated_posts();

delete_option( FX_Dummy_Post_Generator_Service::OPTION_PLACEHOLDER_IMAGE_ID );
