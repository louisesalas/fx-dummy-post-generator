<?php
/**
 * Admin page and form handling.
 *
 * @package FX_Dummy_Post_Generator
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Tools submenu and handles generate/delete actions.
 */
class FX_Dummy_Post_Generator_Admin {

	/**
	 * Admin page slug.
	 */
	const PAGE_SLUG = 'fx-dummy-post-generator';

	/**
	 * Transient key prefix for admin notices.
	 */
	const NOTICE_TRANSIENT_PREFIX = 'fx_dpg_admin_notice_';

	/**
	 * Service instance.
	 *
	 * @var FX_Dummy_Post_Generator_Service
	 */
	protected $service;

	/**
	 * Constructor.
	 *
	 * @param FX_Dummy_Post_Generator_Service $service Service instance.
	 */
	public function __construct( FX_Dummy_Post_Generator_Service $service ) {
		$this->service = $service;

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_notices', array( $this, 'render_admin_notice' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Registers the Tools submenu page.
	 *
	 * @return void
	 */
	public function register_menu() {
		$hook = add_submenu_page(
			'tools.php',
			__( 'FX Dummy Post Generator', 'fx-dummy-post-generator' ),
			__( 'FX Dummy Post Generator', 'fx-dummy-post-generator' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);

		add_action( 'load-' . $hook, array( $this, 'handle_form_submissions' ) );
	}

	/**
	 * Enqueues admin assets on the plugin page only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'tools_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'fx-dpg-choices',
			FX_DPG_PLUGIN_URL . 'assets/css/choices.css',
			array(),
			$this->asset_version( 'assets/css/choices.css' )
		);

		wp_enqueue_style(
			'fx-dpg-admin',
			FX_DPG_PLUGIN_URL . 'assets/css/admin.css',
			array( 'fx-dpg-choices' ),
			$this->asset_version( 'assets/css/admin.css' )
		);

		wp_enqueue_script(
			'fx-dpg-choices',
			FX_DPG_PLUGIN_URL . 'assets/js/choices.js',
			array(),
			$this->asset_version( 'assets/js/choices.js' ),
			true
		);

		wp_enqueue_script(
			'fx-dpg-admin',
			FX_DPG_PLUGIN_URL . 'assets/js/admin.js',
			array( 'fx-dpg-choices' ),
			$this->asset_version( 'assets/js/admin.js' ),
			true
		);

		wp_localize_script(
			'fx-dpg-admin',
			'fxDpgAdmin',
			array(
				'searchPlaceholder' => __( 'Search pages...', 'fx-dummy-post-generator' ),
				'noneSelected'        => __( 'None selected', 'fx-dummy-post-generator' ),
				'generateSingle'      => __( 'Generate 1 Post', 'fx-dummy-post-generator' ),
				/* translators: %d: number of posts to generate */
				'generateMultiple'    => __( 'Generate %d Posts', 'fx-dummy-post-generator' ),
				'estimatedSecond'     => '~1 ' . __( 'second', 'fx-dummy-post-generator' ),
				/* translators: %d: estimated number of seconds */
				'estimatedSeconds'    => '~%d ' . __( 'seconds', 'fx-dummy-post-generator' ),
				'generating'          => __( 'Generating...', 'fx-dummy-post-generator' ),
				'deleting'            => __( 'Deleting...', 'fx-dummy-post-generator' ),
				'mediaTitle'          => __( 'Select placeholder image', 'fx-dummy-post-generator' ),
				'mediaButton'         => __( 'Use this image', 'fx-dummy-post-generator' ),
				'selectImage'         => __( 'Select Image', 'fx-dummy-post-generator' ),
				'changeImage'         => __( 'Change Image', 'fx-dummy-post-generator' ),
			)
		);
	}

	/**
	 * Returns a cache-busting version string for an asset.
	 *
	 * Uses the file modification time so edits are always reflected,
	 * falling back to the plugin version if the file is missing.
	 *
	 * @param string $relative_path Asset path relative to the plugin directory.
	 * @return string
	 */
	private function asset_version( string $relative_path ): string {
		$absolute_path = FX_DPG_PLUGIN_DIR . $relative_path;

		if ( file_exists( $absolute_path ) ) {
			return (string) filemtime( $absolute_path );
		}

		return FX_DPG_VERSION;
	}

	/**
	 * Handles generate and delete form submissions before page render.
	 *
	 * @return void
	 */
	public function handle_form_submissions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['fx_dpg_generate'] ) ) {
			$this->handle_generate();
			return;
		}

		if ( isset( $_POST['fx_dpg_delete_all'] ) ) {
			$this->handle_delete_all();
		}
	}

	/**
	 * Handles the generate posts form submission.
	 *
	 * @return void
	 */
	private function handle_generate() {
		check_admin_referer( 'fx_dpg_generate', '_fx_dpg_nonce' );

		$source_page_id = isset( $_POST['fx_dpg_source_page_id'] )
			? absint( wp_unslash( $_POST['fx_dpg_source_page_id'] ) )
			: 0;

		$post_count = isset( $_POST['fx_dpg_post_count'] )
			? absint( wp_unslash( $_POST['fx_dpg_post_count'] ) )
			: 0;

		$placeholder_image_id = isset( $_POST['fx_dpg_placeholder_image_id'] )
			? absint( wp_unslash( $_POST['fx_dpg_placeholder_image_id'] ) )
			: 0;

		update_option( FX_Dummy_Post_Generator_Service::OPTION_PLACEHOLDER_IMAGE_ID, $placeholder_image_id );

		$result = $this->service->generate_posts( $source_page_id, $post_count, $placeholder_image_id );

		$this->store_notice_and_redirect(
			$result['message'],
			$result['success'] ? 'success' : 'error'
		);
	}

	/**
	 * Handles the delete all form submission.
	 *
	 * @return void
	 */
	private function handle_delete_all() {
		check_admin_referer( 'fx_dpg_delete_all', '_fx_dpg_delete_nonce' );

		if ( empty( $_POST['fx_dpg_delete_confirm'] ) ) {
			$this->store_notice_and_redirect(
				__( 'Please confirm that you want to permanently delete all generated posts.', 'fx-dummy-post-generator' ),
				'error'
			);
		}

		$result = $this->service->delete_all_generated_posts();

		$this->store_notice_and_redirect(
			$result['message'],
			$result['success'] ? 'success' : 'error'
		);
	}

	/**
	 * Stores an admin notice in a transient and redirects (PRG pattern).
	 *
	 * @param string $message Notice message.
	 * @param string $type    Notice type: success or error.
	 * @return void
	 */
	private function store_notice_and_redirect( string $message, string $type ) {
		$user_id = get_current_user_id();

		set_transient(
			self::NOTICE_TRANSIENT_PREFIX . $user_id,
			array(
				'message' => $message,
				'type'    => $type,
			),
			30
		);

		wp_safe_redirect(
			add_query_arg(
				array(
					'page' => self::PAGE_SLUG,
				),
				admin_url( 'tools.php' )
			)
		);
		exit;
	}

	/**
	 * Renders stored admin notices inline on the plugin page.
	 *
	 * @return array|null
	 */
	private function get_admin_notice(): ?array {
		if ( ! isset( $_GET['page'] ) || self::PAGE_SLUG !== $_GET['page'] ) {
			return null;
		}

		$user_id = get_current_user_id();
		$notice  = get_transient( self::NOTICE_TRANSIENT_PREFIX . $user_id );

		if ( ! is_array( $notice ) || empty( $notice['message'] ) ) {
			return null;
		}

		delete_transient( self::NOTICE_TRANSIENT_PREFIX . $user_id );

		return $notice;
	}

	/**
	 * Renders stored admin notices.
	 *
	 * @return void
	 */
	public function render_admin_notice() {
		// Notices render inline in the plugin template.
	}

	/**
	 * Renders the admin page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'fx-dummy-post-generator' ) );
		}

		$generated_posts = $this->service->get_generated_posts();
		$max_posts       = (int) apply_filters( 'fx_dpg_max_posts', 100 );
		$per_page        = 10;
		$generated_count = count( $generated_posts );
		$current_page    = isset( $_GET['fx_dpg_paged'] ) ? max( 1, absint( wp_unslash( $_GET['fx_dpg_paged'] ) ) ) : 1;
		$total_pages     = max( 1, (int) ceil( $generated_count / $per_page ) );

		if ( $current_page > $total_pages ) {
			$current_page = $total_pages;
		}

		$registry_rows = array();

		foreach ( $generated_posts as $post ) {
			$source_page_id = (int) get_post_meta( $post->ID, FX_Dummy_Post_Generator_Service::META_SOURCE_PAGE_ID, true );
			$source_page    = $source_page_id ? get_post( $source_page_id ) : null;
			$post_timestamp = get_post_timestamp( $post, 'date' );

			$registry_rows[] = array(
				'id'                    => $post->ID,
				'title'                 => get_the_title( $post ),
				'edit_link'             => get_edit_post_link( $post->ID, 'raw' ),
				'view_link'             => get_permalink( $post->ID ),
				'date'                  => get_the_date( '', $post ),
				'created_relative'      => $post_timestamp
					? sprintf(
						/* translators: %s: human-readable time difference */
						__( '%s ago', 'fx-dummy-post-generator' ),
						human_time_diff( $post_timestamp, current_time( 'timestamp' ) )
					)
					: get_the_date( '', $post ),
				'status'                => get_post_status( $post ),
				'source_page_id'        => $source_page_id,
				'source_page_title'     => $source_page ? get_the_title( $source_page ) : '',
				'source_page_edit_link' => $source_page ? get_edit_post_link( $source_page_id, 'raw' ) : '',
			);
		}

		$offset        = ( $current_page - 1 ) * $per_page;
		$registry_rows = array_slice( $registry_rows, $offset, $per_page );
		$admin_notice  = $this->get_admin_notice();

		$placeholder_image_id  = (int) get_option( FX_Dummy_Post_Generator_Service::OPTION_PLACEHOLDER_IMAGE_ID, 0 );
		$placeholder_image_url = '';

		if ( $placeholder_image_id > 0 ) {
			$image = wp_get_attachment_image_src( $placeholder_image_id, 'medium' );

			if ( is_array( $image ) && ! empty( $image[0] ) ) {
				$placeholder_image_url = $image[0];
			} else {
				// Attachment no longer exists; reset.
				$placeholder_image_id = 0;
			}
		}

		require FX_DPG_PLUGIN_DIR . 'templates/admin/generator-page.php';
	}
}
