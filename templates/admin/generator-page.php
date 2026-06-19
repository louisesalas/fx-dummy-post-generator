<?php
/**
 * Admin page template.
 *
 * @package FX_Dummy_Post_Generator
 *
 * @var array       $registry_rows   Paginated registry row data.
 * @var int         $max_posts       Maximum posts per generation.
 * @var int         $generated_count Total generated post count.
 * @var int         $current_page    Current registry page number.
 * @var int         $total_pages     Total registry pages.
 * @var int         $per_page        Registry items per page.
 * @var array|null  $admin_notice    Inline admin notice data.
 * @var int         $placeholder_image_id  Selected placeholder attachment ID.
 * @var string      $placeholder_image_url Selected placeholder image URL.
 */

defined( 'ABSPATH' ) || exit;

$showing_from = 0 === $generated_count ? 0 : ( ( $current_page - 1 ) * $per_page ) + 1;
$showing_to   = min( $current_page * $per_page, $generated_count );
$refresh_url  = add_query_arg( array( 'page' => FX_Dummy_Post_Generator_Admin::PAGE_SLUG ), admin_url( 'tools.php' ) );
?>

<div class="wrap fx-dpg-wrap">
	<div class="fx-dpg-header">
		<h1><?php esc_html_e( 'Generate Posts', 'fx-dummy-post-generator' ); ?></h1>
		<p class="fx-dpg-subtitle">
			<?php esc_html_e( 'Create multiple posts from existing content.', 'fx-dummy-post-generator' ); ?>
		</p>
	</div>

	<?php if ( is_array( $admin_notice ) && ! empty( $admin_notice['message'] ) ) : ?>
		<div class="fx-dpg-notice fx-dpg-notice--<?php echo esc_attr( $admin_notice['type'] ?? 'success' ); ?>">
			<span class="fx-dpg-notice__icon dashicons dashicons-yes-alt" aria-hidden="true"></span>
			<span class="fx-dpg-notice__text">
				<?php echo esc_html( $admin_notice['message'] ); ?>
				<?php if ( 'success' === ( $admin_notice['type'] ?? '' ) && $generated_count > 0 ) : ?>
					<a href="#fx-dpg-generated-posts" class="fx-dpg-notice__link">
						<?php esc_html_e( 'View Posts', 'fx-dummy-post-generator' ); ?>
					</a>
				<?php endif; ?>
			</span>
			<button type="button" class="fx-dpg-notice__dismiss" aria-label="<?php esc_attr_e( 'Dismiss notice', 'fx-dummy-post-generator' ); ?>">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		</div>
	<?php endif; ?>

	<div class="fx-dpg-layout">
		<div class="fx-dpg-main">
			<form method="post" action="" class="fx-dpg-form">
				<?php wp_nonce_field( 'fx_dpg_generate', '_fx_dpg_nonce' ); ?>

				<div class="fx-dpg-card">
				<div class="fx-dpg-section">
					<h2 class="fx-dpg-card__title">
						<?php esc_html_e( '1. Source Page', 'fx-dummy-post-generator' ); ?>
					</h2>
					<p class="fx-dpg-card__desc">
						<?php esc_html_e( 'Select the page containing the content to copy.', 'fx-dummy-post-generator' ); ?>
					</p>
					<div class="fx-dpg-field">
						<?php
						wp_dropdown_pages(
							array(
								'name'              => 'fx_dpg_source_page_id',
								'id'                => 'fx_dpg_source_page_id',
								'class'             => 'fx-dpg-source-page-select',
								'show_option_none'  => __( 'Select a page', 'fx-dummy-post-generator' ),
								'option_none_value' => '0',
								'post_type'         => 'page',
							)
						);
						?>
					</div>
					<p class="fx-dpg-help">
						<?php esc_html_e( 'The first ACF WYSIWYG block on this page will be copied into each generated post.', 'fx-dummy-post-generator' ); ?>
					</p>
				</div>

				<div class="fx-dpg-section">
					<h2 class="fx-dpg-card__title">
						<?php esc_html_e( '2. Placeholder Image', 'fx-dummy-post-generator' ); ?>
					</h2>
					<p class="fx-dpg-card__desc">
						<?php esc_html_e( 'Upload or choose an image to use as the featured image for every generated post.', 'fx-dummy-post-generator' ); ?>
					</p>
					<div class="fx-dpg-media <?php echo $placeholder_image_url ? 'has-image' : ''; ?>">
						<div class="fx-dpg-media__preview">
							<img
								src="<?php echo esc_url( $placeholder_image_url ); ?>"
								alt=""
								class="fx-dpg-media__image"
								<?php echo $placeholder_image_url ? '' : 'hidden'; ?>
							/>
						</div>
						<div class="fx-dpg-media__actions">
							<button type="button" class="button fx-dpg-media__select">
								<span class="dashicons dashicons-upload" aria-hidden="true"></span>
								<span class="fx-dpg-media__select-label">
									<?php
									echo $placeholder_image_url
										? esc_html__( 'Change Image', 'fx-dummy-post-generator' )
										: esc_html__( 'Select Image', 'fx-dummy-post-generator' );
									?>
								</span>
							</button>
							<button type="button" class="button-link fx-dpg-media__remove" <?php echo $placeholder_image_url ? '' : 'hidden'; ?>>
								<?php esc_html_e( 'Remove', 'fx-dummy-post-generator' ); ?>
							</button>
						</div>
						<input
							type="hidden"
							name="fx_dpg_placeholder_image_id"
							id="fx_dpg_placeholder_image_id"
							value="<?php echo esc_attr( (string) $placeholder_image_id ); ?>"
						/>
					</div>
					<p class="fx-dpg-help">
						<?php esc_html_e( 'If no image is selected, generated posts will have no featured image.', 'fx-dummy-post-generator' ); ?>
					</p>
				</div>

				<div class="fx-dpg-section">
					<h2 class="fx-dpg-card__title">
						<?php esc_html_e( '3. Number of Posts', 'fx-dummy-post-generator' ); ?>
					</h2>
					<p class="fx-dpg-card__desc">
						<?php esc_html_e( 'Choose how many posts you want to generate.', 'fx-dummy-post-generator' ); ?>
					</p>
					<div class="fx-dpg-stepper">
						<button type="button" class="fx-dpg-stepper__btn fx-dpg-count-minus" aria-label="<?php esc_attr_e( 'Decrease post count', 'fx-dummy-post-generator' ); ?>">
							&minus;
						</button>
						<input
							type="number"
							name="fx_dpg_post_count"
							id="fx_dpg_post_count"
							value="1"
							min="1"
							max="<?php echo esc_attr( (string) $max_posts ); ?>"
							class="fx-dpg-stepper__input"
							readonly
						/>
						<button type="button" class="fx-dpg-stepper__btn fx-dpg-count-plus" aria-label="<?php esc_attr_e( 'Increase post count', 'fx-dummy-post-generator' ); ?>">
							+
						</button>
					</div>
					<p class="fx-dpg-help">
						<?php
						printf(
							/* translators: %d: maximum number of posts */
							esc_html__( 'Maximum %d posts per generation.', 'fx-dummy-post-generator' ),
							(int) $max_posts
						);
						?>
					</p>
				</div>

				<div class="fx-dpg-section">
					<h2 class="fx-dpg-card__title">
						<?php esc_html_e( '4. Generate', 'fx-dummy-post-generator' ); ?>
					</h2>
					<p class="fx-dpg-card__desc">
						<?php esc_html_e( 'Click the button below to generate posts.', 'fx-dummy-post-generator' ); ?>
					</p>
					<button type="submit" name="fx_dpg_generate" value="1" class="button button-primary fx-dpg-generate-btn">
						<span class="dashicons dashicons-admin-tools" aria-hidden="true"></span>
						<span class="fx-dpg-generate-btn__label">
							<?php esc_html_e( 'Generate 1 Post', 'fx-dummy-post-generator' ); ?>
						</span>
					</button>
					<div class="fx-dpg-summary">
						<div class="fx-dpg-summary__item">
							<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
							<span>
								<?php esc_html_e( 'Source:', 'fx-dummy-post-generator' ); ?>
								<strong class="fx-dpg-summary-source"><?php esc_html_e( 'None selected', 'fx-dummy-post-generator' ); ?></strong>
							</span>
						</div>
						<div class="fx-dpg-summary__item">
							<span class="fx-dpg-summary__hash" aria-hidden="true">#</span>
							<span>
								<?php esc_html_e( 'Posts to create:', 'fx-dummy-post-generator' ); ?>
								<strong class="fx-dpg-summary-count">1</strong>
							</span>
						</div>
						<div class="fx-dpg-summary__item">
							<span class="dashicons dashicons-clock" aria-hidden="true"></span>
							<span>
								<?php esc_html_e( 'Estimated time:', 'fx-dummy-post-generator' ); ?>
								<strong class="fx-dpg-summary-time">~1 <?php esc_html_e( 'second', 'fx-dummy-post-generator' ); ?></strong>
							</span>
						</div>
					</div>
				</div>
				</div>
			</form>
		</div>

		<div class="fx-dpg-sidebar" id="fx-dpg-generated-posts">
			<div class="fx-dpg-panel">
				<div class="fx-dpg-panel__header">
					<h2 class="fx-dpg-panel__title"><?php esc_html_e( 'Generated Posts', 'fx-dummy-post-generator' ); ?></h2>
					<a href="<?php echo esc_url( $refresh_url ); ?>" class="fx-dpg-panel__refresh">
						<span class="dashicons dashicons-update" aria-hidden="true"></span>
						<?php esc_html_e( 'Refresh', 'fx-dummy-post-generator' ); ?>
					</a>
				</div>
				<p class="fx-dpg-panel__desc">
					<?php esc_html_e( 'Below are the latest posts generated. You can edit or view them from here.', 'fx-dummy-post-generator' ); ?>
				</p>

				<?php if ( 0 === $generated_count ) : ?>
					<div class="fx-dpg-empty">
						<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
						<p><?php esc_html_e( 'No generated posts yet.', 'fx-dummy-post-generator' ); ?></p>
					</div>
				<?php else : ?>
					<table class="fx-dpg-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Title', 'fx-dummy-post-generator' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Created', 'fx-dummy-post-generator' ); ?></th>
								<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'fx-dummy-post-generator' ); ?></span></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $registry_rows as $row ) : ?>
								<tr>
									<td class="fx-dpg-table__title">
										<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
										<?php if ( ! empty( $row['edit_link'] ) ) : ?>
											<a href="<?php echo esc_url( $row['edit_link'] ); ?>" class="fx-dpg-table__title-link">
												<?php echo esc_html( $row['title'] ); ?>
											</a>
										<?php else : ?>
											<?php echo esc_html( $row['title'] ); ?>
										<?php endif; ?>
									</td>
									<td class="fx-dpg-table__created">
										<?php echo esc_html( $row['created_relative'] ); ?>
									</td>
									<td class="fx-dpg-table__actions">
										<?php if ( ! empty( $row['edit_link'] ) ) : ?>
											<a href="<?php echo esc_url( $row['edit_link'] ); ?>">
												<?php esc_html_e( 'Edit', 'fx-dummy-post-generator' ); ?>
											</a>
										<?php endif; ?>
										<?php if ( ! empty( $row['edit_link'] ) && ! empty( $row['view_link'] ) ) : ?>
											<span class="fx-dpg-table__sep">|</span>
										<?php endif; ?>
										<?php if ( ! empty( $row['view_link'] ) ) : ?>
											<a href="<?php echo esc_url( $row['view_link'] ); ?>" target="_blank" rel="noopener noreferrer">
												<?php esc_html_e( 'View', 'fx-dummy-post-generator' ); ?>
												<span aria-hidden="true">&rsaquo;</span>
											</a>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>

					<div class="fx-dpg-pagination">
						<p class="fx-dpg-pagination__status">
							<?php
							printf(
								/* translators: 1: first item number, 2: last item number, 3: total items */
								esc_html__( 'Showing %1$d to %2$d of %3$d posts', 'fx-dummy-post-generator' ),
								(int) $showing_from,
								(int) $showing_to,
								(int) $generated_count
							);
							?>
						</p>
						<?php if ( $total_pages > 1 ) : ?>
							<nav class="fx-dpg-pagination__nav" aria-label="<?php esc_attr_e( 'Generated posts pagination', 'fx-dummy-post-generator' ); ?>">
								<?php if ( $current_page > 1 ) : ?>
									<a class="fx-dpg-pagination__btn" href="<?php echo esc_url( add_query_arg( 'fx_dpg_paged', $current_page - 1, $refresh_url ) ); ?>">
										&lsaquo; <?php esc_html_e( 'Previous', 'fx-dummy-post-generator' ); ?>
									</a>
								<?php else : ?>
									<span class="fx-dpg-pagination__btn fx-dpg-pagination__btn--disabled">
										&lsaquo; <?php esc_html_e( 'Previous', 'fx-dummy-post-generator' ); ?>
									</span>
								<?php endif; ?>

								<?php for ( $i = 1; $i <= $total_pages; $i++ ) : ?>
									<?php if ( (int) $i === (int) $current_page ) : ?>
										<span class="fx-dpg-pagination__page is-active"><?php echo esc_html( (string) $i ); ?></span>
									<?php else : ?>
										<a class="fx-dpg-pagination__page" href="<?php echo esc_url( add_query_arg( 'fx_dpg_paged', $i, $refresh_url ) ); ?>">
											<?php echo esc_html( (string) $i ); ?>
										</a>
									<?php endif; ?>
								<?php endfor; ?>

								<?php if ( $current_page < $total_pages ) : ?>
									<a class="fx-dpg-pagination__btn" href="<?php echo esc_url( add_query_arg( 'fx_dpg_paged', $current_page + 1, $refresh_url ) ); ?>">
										<?php esc_html_e( 'Next', 'fx-dummy-post-generator' ); ?> &rsaquo;
									</a>
								<?php else : ?>
									<span class="fx-dpg-pagination__btn fx-dpg-pagination__btn--disabled">
										<?php esc_html_e( 'Next', 'fx-dummy-post-generator' ); ?> &rsaquo;
									</span>
								<?php endif; ?>
							</nav>
						<?php endif; ?>
					</div>

					<div class="fx-dpg-delete">
						<h3 class="fx-dpg-delete__title"><?php esc_html_e( 'Delete All Generated Posts', 'fx-dummy-post-generator' ); ?></h3>
						<form method="post" action="" class="fx-dpg-delete__form">
							<?php wp_nonce_field( 'fx_dpg_delete_all', '_fx_dpg_delete_nonce' ); ?>
							<label class="fx-dpg-delete__confirm">
								<input type="checkbox" name="fx_dpg_delete_confirm" value="1" />
								<?php esc_html_e( 'I understand this will permanently delete all generated posts.', 'fx-dummy-post-generator' ); ?>
							</label>
							<button type="submit" name="fx_dpg_delete_all" value="1" class="button button-secondary fx-dpg-delete__btn">
								<?php esc_html_e( 'Delete All', 'fx-dummy-post-generator' ); ?>
							</button>
						</form>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
