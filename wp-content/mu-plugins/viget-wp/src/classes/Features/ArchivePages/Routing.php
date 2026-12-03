<?php
/**
 * Archive Pages: Routing
 *
 * @package VigetWP
 */

namespace VigetWP\Features\ArchivePages;

use VigetWP\Features\ArchivePages;
use WP_Post;

/**
 * Serves each archive at its page's path, and points the page's own URL there.
 */
class Routing {

	/**
	 * Option holding [ post_type => archive path ], built from the assigned pages.
	 *
	 * Deleted when a path may have changed, and rebuilt on the next request.
	 *
	 * @var string
	 */
	const PATHS_OPTION = 'vigetwp_archive_pages_paths';

	/**
	 * Archive Pages.
	 *
	 * @var ArchivePages
	 */
	private ArchivePages $archive_pages;

	/**
	 * Archive paths, once read or built on this request.
	 *
	 * @var array<string, string>|null
	 */
	private ?array $paths = null;

	/**
	 * Whether this request rebuilt the paths, so rewrite rules need flushing.
	 *
	 * @var bool
	 */
	private bool $paths_rebuilt = false;

	/**
	 * Constructor
	 *
	 * @param ArchivePages $archive_pages Archive Pages.
	 */
	public function __construct( ArchivePages $archive_pages ) {
		$this->archive_pages = $archive_pages;

		// Serve each archive at its page's path.
		$this->serve_archives_at_page_paths();

		// Rebuild the paths when one may have changed.
		$this->clear_paths_on_changes();

		// Link archive pages to their archives.
		$this->link_pages_to_archives();
	}

	/**
	 * Set each post type's archive path to its page's path, and flush rewrite rules after a rebuild.
	 *
	 * @return void
	 */
	private function serve_archives_at_page_paths(): void {
		add_filter(
			'register_post_type_args',
			function ( array $args, string $post_type ): array {
				if ( empty( $args['has_archive'] ) ) {
					return $args;
				}

				$path = $this->get_paths()[ $post_type ] ?? '';

				if ( $path ) {
					$args['has_archive'] = $path;
				}

				return $args;
			},
			10,
			2
		);

		// After post types have registered with the rebuilt paths.
		add_action(
			'wp_loaded',
			function () {
				if ( $this->paths_rebuilt ) {
					flush_rewrite_rules( false );
				}
			}
		);
	}

	/**
	 * Archive paths by post type.
	 *
	 * Read from a stored option, so requests don't look up pages. When the
	 * option is missing, the paths are built from the assigned pages and stored.
	 *
	 * @return array<string, string>
	 */
	private function get_paths(): array {
		if ( null !== $this->paths ) {
			return $this->paths;
		}

		$stored = get_option( self::PATHS_OPTION );

		if ( is_array( $stored ) ) {
			$this->paths = $stored;
			return $this->paths;
		}

		$this->paths = [];

		foreach ( $this->archive_pages->get_assignments() as $post_type => $page_id ) {
			$page = get_post( $page_id );

			// Unpublished pages don't move the archive; visitors couldn't see them there anyway.
			if ( $page && 'page' === $page->post_type && $page->post_name && is_post_publicly_viewable( $page ) ) {
				$this->paths[ $post_type ] = get_page_uri( $page );
			}
		}

		update_option( self::PATHS_OPTION, $this->paths, true );
		$this->paths_rebuilt = true;

		return $this->paths;
	}

	/**
	 * Clear the stored paths whenever one may have changed, so the next request rebuilds them.
	 *
	 * The rebuild waits for the next request because post types have already
	 * registered on this one.
	 *
	 * @return void
	 */
	private function clear_paths_on_changes(): void {
		$clear = fn() => delete_option( self::PATHS_OPTION );

		// Assignments, and the front page and Posts page, which can't be archive pages.
		foreach ( [ ArchivePages::OPTION, 'show_on_front', 'page_on_front', 'page_for_posts' ] as $option ) {
			add_action( 'add_option_' . $option, $clear );
			add_action( 'update_option_' . $option, $clear );
		}

		// An archive page, or a page above one, changes slug or parent.
		add_action(
			'post_updated',
			function ( int $post_id, WP_Post $post_after, WP_Post $post_before ) use ( $clear ) {
				if ( 'page' !== $post_after->post_type ) {
					return;
				}

				$changed = $post_after->post_name !== $post_before->post_name
					|| $post_after->post_parent !== $post_before->post_parent;

				if ( $changed && $this->is_in_archive_path( $post_id ) ) {
					$clear();
				}
			},
			10,
			3
		);

		// Status changes, including scheduled pages that publish on cron, which doesn't fire post_updated.
		add_action(
			'transition_post_status',
			function ( string $new_status, string $old_status, WP_Post $post ) use ( $clear ) {
				if ( $new_status !== $old_status && 'page' === $post->post_type && $this->is_in_archive_path( $post->ID ) ) {
					$clear();
				}
			},
			10,
			3
		);

		// Deleted without the trash. Runs before deletion, while child pages still list it as their parent.
		add_action(
			'before_delete_post',
			function ( int $post_id, WP_Post $post ) use ( $clear ) {
				if ( 'page' === $post->post_type && $this->is_in_archive_path( $post_id ) ) {
					$clear();
				}
			},
			10,
			2
		);
	}

	/**
	 * Whether a page is an archive page or above one, so its path is part of an archive's.
	 *
	 * @param int $post_id Page ID.
	 *
	 * @return bool
	 */
	private function is_in_archive_path( int $post_id ): bool {
		foreach ( $this->archive_pages->get_assignments() as $page_id ) {
			if ( $page_id === $post_id || in_array( $post_id, get_post_ancestors( $page_id ), true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Link archive pages to their archives, and redirect a page's own URL there.
	 *
	 * @return void
	 */
	private function link_pages_to_archives(): void {
		add_filter(
			'page_link',
			function ( string $link, int $page_id ): string {
				$archive = $this->get_archive_link( $page_id );

				return $archive ? $archive : $link;
			},
			10,
			2
		);

		add_action(
			'template_redirect',
			function () {
				if ( ! is_page() || is_preview() ) {
					return;
				}

				$archive = $this->get_archive_link( get_queried_object_id() );

				if ( $archive ) {
					wp_safe_redirect( $archive, 301 );
					exit;
				}
			}
		);
	}

	/**
	 * The archive link for an archive page.
	 *
	 * @param int $page_id Page ID.
	 *
	 * @return string Archive URL, or empty when the page isn't an archive page.
	 */
	private function get_archive_link( int $page_id ): string {
		$post_type = $this->archive_pages->get_post_type_for_page( $page_id );
		$archive   = $post_type ? get_post_type_archive_link( $post_type ) : false;

		return $archive ? $archive : '';
	}
}
