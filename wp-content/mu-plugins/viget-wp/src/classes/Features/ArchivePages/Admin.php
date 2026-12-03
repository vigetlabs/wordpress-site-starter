<?php
/**
 * Archive Pages: Admin
 *
 * @package VigetWP
 */

namespace VigetWP\Features\ArchivePages;

use VigetWP\Features\ArchivePages;
use WP_Admin_Bar;
use WP_Post;

/**
 * Settings, page labels, the admin bar link and the editor script.
 */
class Admin {

	/**
	 * Archive Pages.
	 *
	 * @var ArchivePages
	 */
	private ArchivePages $archive_pages;

	/**
	 * Constructor
	 *
	 * @param ArchivePages $archive_pages Archive Pages.
	 */
	public function __construct( ArchivePages $archive_pages ) {
		$this->archive_pages = $archive_pages;

		// Page dropdowns in Settings → Reading.
		$this->register_settings();

		// Label archive pages in the Pages list.
		$this->add_post_states();

		// Edit Page in the admin bar on the archive.
		$this->add_edit_node();

		// Accurate Query Loop previews in an archive page's editor.
		$this->enqueue_editor_assets();
	}

	/**
	 * Add a page dropdown per post type to Settings → Reading.
	 *
	 * @return void
	 */
	private function register_settings(): void {
		add_action(
			'admin_init',
			function () {
				$post_types = $this->archive_pages->get_post_types();

				if ( ! $post_types ) {
					return;
				}

				register_setting(
					'reading',
					ArchivePages::OPTION,
					[
						'type'              => 'array',
						'sanitize_callback' => fn( mixed $value ): array => $this->sanitize_assignments( $value ),
						'default'           => [],
					]
				);

				add_settings_section(
					'vigetwp_archive_pages',
					__( 'Archive Pages', 'viget-wp' ),
					function () {
						echo '<p>' . esc_html__( 'Show a page’s content on a post type’s archive. The archive moves to the page’s address.', 'viget-wp' ) . '</p>';
					},
					'reading'
				);

				$assignments = $this->archive_pages->get_assignments();

				foreach ( $post_types as $post_type ) {
					$object = get_post_type_object( $post_type );

					add_settings_field(
						'vigetwp_archive_page_' . $post_type,
						/* translators: %s: Post type plural name. */
						sprintf( __( '%s page', 'viget-wp' ), $object->labels->name ),
						function () use ( $post_type, $assignments ) {
							wp_dropdown_pages(
								[
									'name'              => esc_attr( ArchivePages::OPTION . '[' . $post_type . ']' ),
									'id'                => esc_attr( 'vigetwp_archive_page_' . $post_type ),
									'selected'          => (int) ( $assignments[ $post_type ] ?? 0 ),
									'show_option_none'  => esc_html__( '— Use the archive template —', 'viget-wp' ),
									'option_none_value' => '0',
								]
							);
						},
						'reading',
						'vigetwp_archive_pages'
					);
				}
			}
		);
	}

	/**
	 * Keep valid assignments: a page per post type, not the front page or Posts page, and not used twice.
	 *
	 * @param mixed $value Submitted value.
	 *
	 * @return array<string, int>
	 */
	private function sanitize_assignments( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return [];
		}

		$reserved = $this->archive_pages->get_reserved_page_ids();
		$clean    = [];

		foreach ( $this->archive_pages->get_post_types() as $post_type ) {
			$page_id = absint( $value[ $post_type ] ?? 0 );

			if ( ! $page_id || 'page' !== get_post_type( $page_id ) || in_array( $page_id, $reserved, true ) || in_array( $page_id, $clean, true ) ) {
				continue;
			}

			$clean[ $post_type ] = $page_id;
		}

		return $clean;
	}

	/**
	 * Label archive pages in the Pages list, like core's "Posts Page".
	 *
	 * @return void
	 */
	private function add_post_states(): void {
		add_filter(
			'display_post_states',
			function ( array $states, WP_Post $post ): array {
				$post_type = $this->archive_pages->get_post_type_for_page( $post->ID );
				$object    = $post_type ? get_post_type_object( $post_type ) : null;

				if ( $object ) {
					/* translators: %s: Post type plural name. */
					$states['vigetwp_archive_page'] = sprintf( __( '%s Archive Page', 'viget-wp' ), $object->labels->name );
				}

				return $states;
			},
			10,
			2
		);
	}

	/**
	 * Add Edit Page to the admin bar when an archive page is shown.
	 *
	 * @return void
	 */
	private function add_edit_node(): void {
		add_action(
			'admin_bar_menu',
			function ( WP_Admin_Bar $admin_bar ) {
				$page = $this->archive_pages->get_current_page();

				// On the blog, core already adds Edit Page for the Posts page.
				$url = $page && ! is_admin() && ! is_home() ? get_edit_post_link( $page->ID, 'url' ) : '';

				if ( ! $url ) {
					return;
				}

				$admin_bar->add_node(
					[
						'id'    => 'vigetwp-edit-archive-page',
						'title' => __( 'Edit Page', 'viget-wp' ),
						'href'  => $url,
					]
				);
			},
			80
		);
	}

	/**
	 * Make inherited Query Loops in an archive page's editor preview the archive's post type.
	 *
	 * @return void
	 */
	private function enqueue_editor_assets(): void {
		add_action(
			'enqueue_block_editor_assets',
			function () {
				$post = get_post();

				if ( ! $post || 'page' !== $post->post_type ) {
					return;
				}

				$post_type = $this->archive_pages->get_page_id( 'post' ) === $post->ID ? 'post' : $this->archive_pages->get_post_type_for_page( $post->ID );

				if ( ! $post_type || ! post_type_exists( $post_type ) ) {
					return;
				}

				$path    = VIGETWP_PLUGIN_PATH . 'src/assets/js/archive-pages.js';
				$version = file_exists( $path ) ? (string) filemtime( $path ) : vigetwp()->get_version();

				wp_enqueue_script(
					'vigetwp-archive-pages',
					VIGETWP_PLUGIN_URL . 'src/assets/js/archive-pages.js',
					[ 'wp-hooks', 'wp-compose', 'wp-element', 'wp-data', 'wp-block-editor' ],
					$version,
					[ 'in_footer' => true ]
				);

				wp_localize_script(
					'vigetwp-archive-pages',
					'vigetwpArchivePages',
					[ 'postType' => $post_type ]
				);
			}
		);
	}
}
