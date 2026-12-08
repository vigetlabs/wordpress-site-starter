<?php
/**
 * Random Content
 *
 * @package VigetWP
 */

namespace VigetWP\Features;

/**
 * Random Content
 */
class RandomContent {

	/**
	 * Constructor
	 */
	public function __construct() {
		// Also drops the /random/ rewrite rules on the next flush.
		add_filter( 'wp_enable_random_content_redirect', '__return_false' );
	}
}
