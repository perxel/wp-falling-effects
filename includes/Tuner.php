<?php

namespace Perxel_Falling_Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The live tuner: `?pxfe-tune` on any front-end page, for admins only.
 * Visitors and non-admins never load it; the flag is ignored for them.
 */
class Tuner {

	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
	}

	public static function requested() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flag; the tuner itself saves through a nonce-checked REST route.
		return isset( $_GET['pxfe-tune'] ) && current_user_can( 'manage_options' );
	}

	public function enqueue() {
	}
}
