<?php
/**
 * Main plugin loader.
 *
 * @package FX_Dummy_Post_Generator
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bootstraps plugin hooks and dependencies.
 */
final class FX_Dummy_Post_Generator {

	/**
	 * Singleton instance.
	 *
	 * @var FX_Dummy_Post_Generator|null
	 */
	protected static $instance = null;

	/**
	 * Service instance.
	 *
	 * @var FX_Dummy_Post_Generator_Service|null
	 */
	protected $service = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @return FX_Dummy_Post_Generator
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	protected function __construct() {
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Loads required class files.
	 *
	 * @return void
	 */
	private function includes() {
		require_once FX_DPG_PLUGIN_DIR . 'includes/class-fx-dummy-post-generator-service.php';

		if ( is_admin() ) {
			require_once FX_DPG_PLUGIN_DIR . 'includes/class-fx-dummy-post-generator-admin.php';
		}
	}

	/**
	 * Registers plugin hooks.
	 *
	 * @return void
	 */
	private function init_hooks() {
		add_action( 'init', array( $this, 'load_textdomain' ) );

		$this->service = new FX_Dummy_Post_Generator_Service();

		if ( is_admin() ) {
			new FX_Dummy_Post_Generator_Admin( $this->service );
		}
	}

	/**
	 * Loads the plugin text domain.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'fx-dummy-post-generator',
			false,
			dirname( plugin_basename( FX_DPG_PLUGIN_FILE ) ) . '/languages'
		);
	}

	/**
	 * Returns the service instance.
	 *
	 * @return FX_Dummy_Post_Generator_Service
	 */
	public function service() {
		return $this->service;
	}
}
