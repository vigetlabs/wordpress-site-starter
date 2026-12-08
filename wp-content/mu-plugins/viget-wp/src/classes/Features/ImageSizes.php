<?php
/**
 * Image Sizes
 *
 * @package VigetWP
 */

namespace VigetWP\Features;

/**
 * Image Sizes
 */
class ImageSizes {

	/**
	 * Constructor
	 */
	public function __construct() {
		// Runs right after core registers these at priority 0, so themes can still add them back.
		add_action( 'plugins_loaded', [ $this, 'remove_core_sizes' ], 1 );
	}

	/**
	 * Remove core's dimension-named image sizes.
	 *
	 * @return void
	 */
	public function remove_core_sizes(): void {
		remove_image_size( '1536x1536' );
		remove_image_size( '2048x2048' );
	}
}
