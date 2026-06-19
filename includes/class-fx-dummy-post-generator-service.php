<?php
/**
 * Generation and registry business logic.
 *
 * @package FX_Dummy_Post_Generator
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles block extraction, post creation, and bulk deletion.
 */
class FX_Dummy_Post_Generator_Service {

	/**
	 * Meta key marking a post as plugin-generated.
	 */
	const META_GENERATED = '_fx_dpg_generated';

	/**
	 * Meta key storing generation timestamp.
	 */
	const META_GENERATED_AT = '_fx_dpg_generated_at';

	/**
	 * Meta key storing source page ID.
	 */
	const META_SOURCE_PAGE_ID = '_fx_dpg_source_page_id';

	/**
	 * Option key storing the chosen placeholder image attachment ID.
	 */
	const OPTION_PLACEHOLDER_IMAGE_ID = 'fx_dpg_placeholder_image_id';

	/**
	 * ACF WYSIWYG block name.
	 */
	const WYSIWYG_BLOCK_NAME = 'acf/wysiwyg';

	/**
	 * Generates dummy posts from a source page.
	 *
	 * @param int $source_page_id       Source page ID.
	 * @param int $count                Number of posts to create.
	 * @param int $placeholder_image_id Attachment ID to use as the featured image.
	 * @return array{success: bool, message: string, created: int, failed: int, missing_thumbnails: bool, elapsed: float}
	 */
	public function generate_posts( int $source_page_id, int $count, int $placeholder_image_id = 0 ): array {
		$start_time = microtime( true );
		$page       = get_post( $source_page_id );

		if ( ! $page || 'page' !== $page->post_type ) {
			return array(
				'success'            => false,
				'message'            => __( 'Please select a valid page.', 'fx-dummy-post-generator' ),
				'created'            => 0,
				'failed'             => 0,
				'missing_thumbnails' => false,
				'elapsed'            => 0.0,
			);
		}

		$max_posts = (int) apply_filters( 'fx_dpg_max_posts', 100 );

		if ( $count < 1 || $count > $max_posts ) {
			return array(
				'success'            => false,
				/* translators: %d: maximum number of posts allowed */
				'message'            => sprintf( __( 'Post count must be between 1 and %d.', 'fx-dummy-post-generator' ), $max_posts ),
				'created'            => 0,
				'failed'             => 0,
				'missing_thumbnails' => false,
				'elapsed'            => 0.0,
			);
		}

		$block_data = $this->extract_block_data( $source_page_id );

		if ( null === $block_data ) {
			return array(
				'success'            => false,
				'message'            => __( 'No WYSIWYG block or field found on the selected page.', 'fx-dummy-post-generator' ),
				'created'            => 0,
				'failed'             => 0,
				'missing_thumbnails' => false,
				'elapsed'            => 0.0,
			);
		}

		$serialized_block = apply_filters(
			'fx_dpg_post_content',
			serialize_block(
				apply_filters( 'fx_dpg_source_block', $block_data['block'], $source_page_id )
			),
			$source_page_id
		);

		$excerpt_source = $block_data['content'];
		$post_excerpt   = wp_trim_words( wp_strip_all_tags( $excerpt_source ), 55, '...' );

		$created            = 0;
		$failed             = 0;
		$missing_thumbnails = false;

		$valid_thumbnail_id = ( $placeholder_image_id > 0 && wp_attachment_is_image( $placeholder_image_id ) )
			? $placeholder_image_id
			: 0;

		for ( $i = 1; $i <= $count; $i++ ) {
			$post_data = apply_filters(
				'fx_dpg_post_data',
				array(
					/* translators: %d: post number */
					'post_title'   => sprintf( __( 'Dummy Post %d', 'fx-dummy-post-generator' ), $i ),
					'post_content' => $serialized_block,
					'post_excerpt' => $post_excerpt,
					'post_status'  => 'publish',
					'post_type'    => 'post',
				),
				$i,
				$source_page_id
			);

			if ( ! empty( $post_data['post_content'] ) && is_string( $post_data['post_content'] ) ) {
				// wp_insert_post unslashes content; preserve block JSON unicode escapes (\u003c).
				$post_data['post_content'] = wp_slash( $post_data['post_content'] );
			}

			$post_id = wp_insert_post( $post_data, true );

			if ( is_wp_error( $post_id ) ) {
				++$failed;
				continue;
			}

			update_post_meta( $post_id, self::META_GENERATED, '1' );
			update_post_meta( $post_id, self::META_GENERATED_AT, time() );
			update_post_meta( $post_id, self::META_SOURCE_PAGE_ID, $source_page_id );

			if ( $valid_thumbnail_id ) {
				set_post_thumbnail( $post_id, $valid_thumbnail_id );
			} else {
				$missing_thumbnails = true;
			}

			++$created;
		}

		if ( 0 === $created ) {
			return array(
				'success'            => false,
				'message'            => __( 'Failed to create any posts.', 'fx-dummy-post-generator' ),
				'created'            => 0,
				'failed'             => $failed,
				'missing_thumbnails' => $missing_thumbnails,
				'elapsed'            => microtime( true ) - $start_time,
			);
		}

		$message = sprintf(
			/* translators: %d: number of posts created */
			_n( '%d dummy post created.', '%d dummy posts created.', $created, 'fx-dummy-post-generator' ),
			$created
		);

		if ( $failed > 0 ) {
			$message .= ' ' . sprintf(
				/* translators: %d: number of failed posts */
				_n( '%d post failed.', '%d posts failed.', $failed, 'fx-dummy-post-generator' ),
				$failed
			);
		}

		if ( $missing_thumbnails ) {
			$message .= ' ' . __( 'Posts were created without a featured image because no placeholder image was selected.', 'fx-dummy-post-generator' );
		}

		$elapsed = microtime( true ) - $start_time;

		$message .= ' ' . sprintf(
			/* translators: %s: elapsed time label, e.g. "1.2 seconds" */
			__( 'Completed in %s.', 'fx-dummy-post-generator' ),
			$this->format_duration( $elapsed )
		);

		return array(
			'success'            => true,
			'message'            => $message,
			'created'            => $created,
			'failed'             => $failed,
			'missing_thumbnails' => $missing_thumbnails,
			'elapsed'            => $elapsed,
		);
	}

	/**
	 * Formats an elapsed duration in seconds into a localized label.
	 *
	 * @param float $seconds Elapsed time in seconds.
	 * @return string
	 */
	private function format_duration( float $seconds ): string {
		$decimals = $seconds < 1 ? 2 : 1;
		$value    = number_format_i18n( $seconds, $decimals );

		return sprintf(
			/* translators: %s: formatted number of seconds */
			_n( '%s second', '%s seconds', (int) ceil( $seconds ), 'fx-dummy-post-generator' ),
			$value
		);
	}

	/**
	 * Extracts block data from a source page.
	 *
	 * @param int $page_id Page ID.
	 * @return array{block: array, content: string}|null
	 */
	public function extract_block_data( int $page_id ): ?array {
		$raw_content = (string) get_post_field( 'post_content', $page_id, 'raw' );
		$block       = $this->find_first_block_by_name( parse_blocks( $raw_content ), self::WYSIWYG_BLOCK_NAME );

		if ( null !== $block && $this->block_has_content( $block ) ) {
			return array(
				'block'   => $block,
				'content' => (string) ( $block['attrs']['data']['content'] ?? '' ),
			);
		}

		$synthetic = $this->build_synthetic_block_from_meta( $page_id );

		if ( null === $synthetic ) {
			return null;
		}

		return $synthetic;
	}

	/**
	 * Finds the first block matching a block name recursively.
	 *
	 * @param array  $blocks     Parsed blocks.
	 * @param string $block_name Block name to find.
	 * @return array|null
	 */
	private function find_first_block_by_name( array $blocks, string $block_name ): ?array {
		foreach ( $blocks as $block ) {
			if ( $block_name === ( $block['blockName'] ?? '' ) ) {
				return $block;
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$found = $this->find_first_block_by_name( $block['innerBlocks'], $block_name );

				if ( null !== $found ) {
					return $found;
				}
			}
		}

		return null;
	}

	/**
	 * Checks whether a block has non-empty WYSIWYG content.
	 *
	 * @param array $block Parsed block.
	 * @return bool
	 */
	private function block_has_content( array $block ): bool {
		$content = $block['attrs']['data']['content'] ?? '';

		return is_string( $content ) && '' !== trim( $content );
	}

	/**
	 * Builds a synthetic acf/wysiwyg block from the first WYSIWYG meta field.
	 *
	 * @param int $page_id Page ID.
	 * @return array{block: array, content: string}|null
	 */
	private function build_synthetic_block_from_meta( int $page_id ): ?array {
		if ( ! function_exists( 'get_field_objects' ) ) {
			return null;
		}

		$fields = get_field_objects( $page_id );

		if ( ! is_array( $fields ) ) {
			return null;
		}

		foreach ( $fields as $field ) {
			if ( 'wysiwyg' !== ( $field['type'] ?? '' ) || empty( $field['value'] ) ) {
				continue;
			}

			$field_name = $field['name'] ?? 'content';
			$field_key  = $field['key'] ?? '';

			$block = array(
				'blockName'    => self::WYSIWYG_BLOCK_NAME,
				'attrs'        => array(
					'name' => self::WYSIWYG_BLOCK_NAME,
					'data' => array(
						'content'              => $field['value'],
						'_' . $field_name       => $field_key,
					),
					'mode' => 'edit',
				),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			);

			return array(
				'block'   => $block,
				'content' => (string) $field['value'],
			);
		}

		return null;
	}

	/**
	 * Returns all tracked generated posts.
	 *
	 * @return WP_Post[]
	 */
	public function get_generated_posts(): array {
		$posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_key'       => self::META_GENERATED,
				'meta_value'     => '1',
			)
		);

		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * Returns the count of tracked generated posts.
	 *
	 * @return int
	 */
	public function get_generated_post_count(): int {
		return count( $this->get_generated_posts() );
	}

	/**
	 * Permanently deletes all tracked generated posts.
	 *
	 * @return array{success: bool, message: string, deleted: int, failed: int}
	 */
	public function delete_all_generated_posts(): array {
		$posts   = $this->get_generated_posts();
		$deleted = 0;
		$failed  = 0;

		foreach ( $posts as $post ) {
			if ( 'post' !== $post->post_type ) {
				continue;
			}

			if ( ! get_post_meta( $post->ID, self::META_GENERATED, true ) ) {
				continue;
			}

			$result = wp_delete_post( $post->ID, true );

			if ( $result ) {
				++$deleted;
			} else {
				++$failed;
			}
		}

		if ( 0 === $deleted && 0 === $failed ) {
			return array(
				'success' => true,
				'message' => __( 'No generated posts to delete.', 'fx-dummy-post-generator' ),
				'deleted' => 0,
				'failed'  => 0,
			);
		}

		$message = sprintf(
			/* translators: %d: number of deleted posts */
			_n( '%d generated post deleted.', '%d generated posts deleted.', $deleted, 'fx-dummy-post-generator' ),
			$deleted
		);

		if ( $failed > 0 ) {
			$message .= ' ' . sprintf(
				/* translators: %d: number of failed deletions */
				_n( '%d post could not be deleted.', '%d posts could not be deleted.', $failed, 'fx-dummy-post-generator' ),
				$failed
			);
		}

		return array(
			'success' => true,
			'message' => $message,
			'deleted' => $deleted,
			'failed'  => $failed,
		);
	}
}
