<?php
/**
 * Archive Pages
 *
 * A page shown in place of a post type's archive, so editors manage the
 * archive's content in the page editor.
 *
 * @package VigetWP
 */

namespace VigetWP\Features;

use VigetWP\Features\ArchivePages\Admin;
use VigetWP\Features\ArchivePages\Display;
use VigetWP\Features\ArchivePages\Routing;
use WP_Post;

/**
 * Archive Pages
 *
 * Settings → Reading assigns a page to each post type with an archive. The
 * archive then shows at the page's path, with the page's blocks.
 *
 * The request stays the post type's archive: the main query, pagination,
 * is_post_type_archive(), body classes and SEO are the archive's. Only the
 * global post is the page, so Post Content, get_field() and other post blocks
 * read it. A Query Loop set to inherit its query lists the archive's posts.
 *
 * The blog works the same way with core's Posts page, minus the URL handling
 * core already does. It opts in when the Posts page contains an inherited
 * Query Loop.
 *
 * Themes read the page shown on the current request with
 * vigetwp()->archive_pages->get_current_page().
 */
class ArchivePages {

	/**
	 * Option holding [ post_type => page_id ].
	 *
	 * @var string
	 */
	const OPTION = 'vigetwp_archive_pages';

	/**
	 * Slug of the block template archive pages use.
	 *
	 * @var string
	 */
	const TEMPLATE = 'archive-page';

	/**
	 * Archive paths, links and redirects.
	 *
	 * @var Routing
	 */
	public Routing $routing;

	/**
	 * The page on the archive: global post, template and page size.
	 *
	 * @var Display
	 */
	public Display $display;

	/**
	 * Settings, labels, admin bar and editor script.
	 *
	 * @var Admin
	 */
	public Admin $admin;

	/**
	 * ArchivePages constructor.
	 */
	public function __construct() {
		$this->routing = new Routing( $this );
		$this->display = new Display( $this );
		$this->admin   = new Admin( $this );
	}

	/**
	 * Post types that can have an archive page: public, with an archive.
	 *
	 * @return string[] Post type names.
	 */
	public function get_post_types(): array {
		$post_types = get_post_types(
			[
				'public'   => true,
				'_builtin' => false,
			],
			'objects'
		);

		// Parts Kit's archive is its explorer, not a listing. A page there would move it.
		unset( $post_types['vgtpk_part'] );

		$names = array_keys( array_filter( $post_types, fn( $type ) => ! empty( $type->has_archive ) ) );

		/**
		 * Filter the post types that can have an archive page.
		 *
		 * @param string[] $names Post type names.
		 */
		return apply_filters( 'vigetwp_archive_pages_post_types', $names );
	}

	/**
	 * Page assignments, as saved, minus the front page and Posts page.
	 *
	 * @return array<string, int>
	 */
	public function get_assignments(): array {
		$value = get_option( self::OPTION, [] );

		if ( ! is_array( $value ) ) {
			return [];
		}

		$reserved = $this->get_reserved_page_ids();

		return array_filter(
			array_map( 'intval', $value ),
			fn( $page_id ) => $page_id && ! in_array( $page_id, $reserved, true )
		);
	}

	/**
	 * The front page and Posts page, which can't be archive pages.
	 *
	 * An assignment saved before one of these was set is ignored rather than deleted,
	 * so it comes back if the front page or Posts page changes again.
	 *
	 * @return int[]
	 */
	public function get_reserved_page_ids(): array {
		return array_values( array_filter( [ (int) get_option( 'page_on_front' ), $this->get_page_id( 'post' ) ] ) );
	}

	/**
	 * The page assigned to a post type. The blog's is core's Posts page.
	 *
	 * @param string $post_type Post type name.
	 *
	 * @return int Page ID, or 0.
	 */
	public function get_page_id( string $post_type ): int {
		if ( 'post' === $post_type ) {
			// WordPress keeps page_for_posts after switching back to "Your latest posts".
			return 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_for_posts' ) : 0;
		}

		return $this->get_assignments()[ $post_type ] ?? 0;
	}

	/**
	 * The post type a page is the archive page for.
	 *
	 * @param int $page_id Page ID.
	 *
	 * @return string Post type name, or empty when it's none's.
	 */
	public function get_post_type_for_page( int $page_id ): string {
		$post_type = array_search( $page_id, $this->get_assignments(), true );

		return is_string( $post_type ) ? $post_type : '';
	}

	/**
	 * The page shown on this request.
	 *
	 * @return WP_Post|null
	 */
	public function get_current_page(): ?WP_Post {
		return $this->display->get_page();
	}
}
