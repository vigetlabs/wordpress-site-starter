<?php
/**
 * Archive Pages: Display
 *
 * @package VigetWP
 */

namespace VigetWP\Features\ArchivePages;

use VigetWP\Features\ArchivePages;
use WP_Post;
use WP_Query;

/**
 * Shows the assigned page on its archive: as the global post, in the Archive Page template.
 */
class Display {

	/**
	 * Archive Pages.
	 *
	 * @var ArchivePages
	 */
	private ArchivePages $archive_pages;

	/**
	 * The page shown on this request.
	 *
	 * @var WP_Post|null
	 */
	private ?WP_Post $page = null;

	/**
	 * How many Post Template blocks are rendering, so the page is restored only after the outermost.
	 *
	 * @var int
	 */
	private int $post_template_depth = 0;

	/**
	 * Constructor
	 *
	 * @param ArchivePages $archive_pages Archive Pages.
	 */
	public function __construct( ArchivePages $archive_pages ) {
		$this->archive_pages = $archive_pages;

		// Make the archive's page the global post.
		$this->set_up_page();

		// Use the Archive Page template.
		$this->use_archive_page_template();

		// Blocks after a Query Loop read the page, not the loop's first post.
		$this->restore_page_after_loops();

		// Archive page size.
		$this->set_posts_per_page();
	}

	/**
	 * The page shown on this request.
	 *
	 * @return WP_Post|null
	 */
	public function get_page(): ?WP_Post {
		return $this->page;
	}

	/**
	 * Point the global post at the archive's page.
	 *
	 * Drafts show only in a preview, to people who can edit them. Previews of a
	 * published page show its autosave, as they would for a page.
	 *
	 * @return void
	 */
	private function set_up_page(): void {
		add_action(
			'template_redirect',
			function () {
				global $wp_query;

				$page = get_post( $this->get_page_id_for_request() );

				if ( ! $page || 'page' !== $page->post_type ) {
					return;
				}

				$can_preview = is_preview() && current_user_can( 'edit_post', $page->ID );

				if ( ! $can_preview && ! is_post_publicly_viewable( $page ) ) {
					return;
				}

				if ( $can_preview ) {
					$page = apply_filters( 'the_preview', $page, $wp_query ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's preview filter.
				}

				// The blog opts in by listing its posts on the Posts page. Otherwise it keeps the theme's template.
				if ( is_home() && ! $this->has_inherited_query( parse_blocks( $page->post_content ) ) ) {
					return;
				}

				$this->page = $page;
				$this->make_global( $page );
			},
			1
		);
	}

	/**
	 * The page assigned to the archive being viewed.
	 *
	 * @return int Page ID, or 0.
	 */
	private function get_page_id_for_request(): int {
		if ( is_home() ) {
			return $this->archive_pages->get_page_id( 'post' );
		}

		if ( ! is_post_type_archive() ) {
			return 0;
		}

		$post_type = get_query_var( 'post_type' );
		$post_type = is_array( $post_type ) ? reset( $post_type ) : $post_type;

		return is_string( $post_type ) ? $this->archive_pages->get_page_id( $post_type ) : 0;
	}

	/**
	 * Whether blocks include a Query Loop that inherits the main query, at any depth.
	 *
	 * A Query Loop inside a synced pattern isn't found.
	 *
	 * @param array[] $blocks Parsed blocks.
	 *
	 * @return bool
	 */
	private function has_inherited_query( array $blocks ): bool {
		foreach ( $blocks as $block ) {
			// Query Loops inherit by default, so a missing setting counts.
			if ( 'core/query' === $block['blockName'] && ( $block['attrs']['query']['inherit'] ?? true ) ) {
				return true;
			}

			if ( ! empty( $block['innerBlocks'] ) && $this->has_inherited_query( $block['innerBlocks'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Register the Archive Page template and use it when a page is shown.
	 *
	 * A theme overrides the template with templates/archive-page.html.
	 *
	 * @return void
	 */
	private function use_archive_page_template(): void {
		add_action(
			'init',
			function () {
				if ( ! function_exists( 'register_block_template' ) ) {
					return;
				}

				register_block_template(
					'viget-wp//' . ArchivePages::TEMPLATE,
					[
						'title'       => __( 'Archive Page', 'viget-wp' ),
						'description' => __( 'Shows a post type archive with the content of the page assigned to it in Settings → Reading.', 'viget-wp' ),
						'content'     => implode(
							"\n",
							[
								'<!-- wp:template-part {"slug":"header","area":"header","tagName":"header"} /-->',
								'<!-- wp:group {"tagName":"main","style":{"spacing":{"margin":{"top":"0"}}}} -->',
								'<main class="wp-block-group" style="margin-top:0"><!-- wp:post-content {"lock":{"move":false,"remove":true},"layout":{"type":"constrained"}} /--></main>',
								'<!-- /wp:group -->',
								'<!-- wp:template-part {"slug":"footer","area":"footer","tagName":"footer"} /-->',
							]
						),
					]
				);
			}
		);

		$add_template = fn( array $templates ): array => $this->page ? array_merge( [ ArchivePages::TEMPLATE ], $templates ) : $templates;

		add_filter( 'archive_template_hierarchy', $add_template );
		add_filter( 'home_template_hierarchy', $add_template );
	}

	/**
	 * Make the page the global post again after each Query Loop.
	 *
	 * A Query Loop runs its query to the end, and WP_Query rewinds to its first
	 * post, which wp_reset_postdata() then makes the main query's post. Core
	 * restores the global $post after each block, but not that, so a later
	 * block that resets its own query would land on the first listed post.
	 *
	 * Only the outermost Post Template restores, so a Query Loop nested in
	 * another's items doesn't put the page back in the middle of the outer loop.
	 *
	 * @return void
	 */
	private function restore_page_after_loops(): void {
		// Latest priority, so no later filter short-circuits a counted block.
		add_filter(
			'pre_render_block',
			function ( ?string $pre, array $parsed_block ): ?string {
				if ( null === $pre && 'core/post-template' === $parsed_block['blockName'] ) {
					++$this->post_template_depth;
				}

				return $pre;
			},
			PHP_INT_MAX,
			2
		);

		add_filter(
			'render_block_core/post-template',
			function ( string $html ): string {
				$this->post_template_depth = max( 0, $this->post_template_depth - 1 );

				if ( $this->page && 0 === $this->post_template_depth ) {
					$this->make_global( $this->page );
				}

				return $html;
			}
		);
	}

	/**
	 * Make a page the global post, and the main query's post so wp_reset_postdata() returns to it.
	 *
	 * @param WP_Post $page The page.
	 *
	 * @return void
	 */
	private function make_global( WP_Post $page ): void {
		global $wp_query, $post;

		$wp_query->post = $page;
		$post           = $page; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $page );
	}

	/**
	 * Archive page size, per post type.
	 *
	 * @return void
	 */
	private function set_posts_per_page(): void {
		add_action(
			'pre_get_posts',
			function ( WP_Query $query ) {
				if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive() ) {
					return;
				}

				$post_type = $query->get( 'post_type' );
				$post_type = is_array( $post_type ) ? reset( $post_type ) : $post_type;

				if ( ! is_string( $post_type ) || ! $this->archive_pages->get_page_id( $post_type ) ) {
					return;
				}

				/**
				 * Filter how many posts an archive with an archive page lists.
				 *
				 * @param int|null $per_page  Posts per page, or null for the Reading setting.
				 * @param string   $post_type Post type name.
				 */
				$per_page = apply_filters( 'vigetwp_archive_pages_per_page', null, $post_type );

				if ( null !== $per_page ) {
					$query->set( 'posts_per_page', (int) $per_page );
				}
			}
		);
	}
}
