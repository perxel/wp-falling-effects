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
		if ( ! self::requested() || ! wp_script_is( Frontend::HANDLE, 'enqueued' ) ) {
			return;
		}
		$file = PXFE_DIR . '/assets/js/pxfe-tuner.min.js';
		wp_enqueue_script( 'pxfe-lil-gui', PXFE_URL . '/assets/vendor/lil-gui/lil-gui.umd.min.js', array(), '0.20.0', true );
		wp_enqueue_script(
			'pxfe-tuner',
			PXFE_URL . '/assets/js/pxfe-tuner.min.js',
			array( 'pxfe-lil-gui', Frontend::HANDLE ),
			file_exists( $file ) ? PXFE_VERSION . '.' . filemtime( $file ) : PXFE_VERSION,
			true
		);
		$s    = Settings::all();
		$data = array(
			'rest'    => esc_url_raw( rest_url( Rest::NS . '/settings' ) ),
			'gen'     => esc_url_raw( rest_url( Rest::NS . '/generate' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'saved'   => $s,
			'schema'  => Settings::schema_for_js(),
			'presets' => Settings::presets(),
			'images'  => Frontend::images( $s ),
			'i18n'    => self::strings(),
		);
		wp_add_inline_script( 'pxfe-tuner', 'window.pxfeTuner=' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * @return array<string, string>
	 */
	public static function strings() {
		return array(
			'title'        => __( 'Falling Effects', 'perxel-falling-effects' ),
			'look'         => __( 'Preset & look', 'perxel-falling-effects' ),
			'preset'       => __( 'Preset', 'perxel-falling-effects' ),
			'colour'       => __( 'Colour', 'perxel-falling-effects' ),
			'edge_color'   => __( 'Edge colour', 'perxel-falling-effects' ),
			'edge'         => __( 'Edge strength', 'perxel-falling-effects' ),
			'crystals'     => __( 'Crystals (snow)', 'perxel-falling-effects' ),
			'size_min'     => __( 'Size min', 'perxel-falling-effects' ),
			'size_max'     => __( 'Size max', 'perxel-falling-effects' ),
			'opacity_min'  => __( 'Opacity min', 'perxel-falling-effects' ),
			'opacity_max'  => __( 'Opacity max', 'perxel-falling-effects' ),
			'depth'        => __( 'Depth', 'perxel-falling-effects' ),
			'soft_near'    => __( 'Soft near', 'perxel-falling-effects' ),
			'lock'         => __( 'Lock for Generate', 'perxel-falling-effects' ),
			'motion'       => __( 'Motion', 'perxel-falling-effects' ),
			'density'      => __( 'Density', 'perxel-falling-effects' ),
			'max_count'    => __( 'Max count', 'perxel-falling-effects' ),
			'speed'        => __( 'Speed', 'perxel-falling-effects' ),
			'wind'         => __( 'Wind', 'perxel-falling-effects' ),
			'gusts'        => __( 'Gusts', 'perxel-falling-effects' ),
			'sway'         => __( 'Sway', 'perxel-falling-effects' ),
			'sway_freq'    => __( 'Sway frequency', 'perxel-falling-effects' ),
			'tumble'       => __( 'Tumble', 'perxel-falling-effects' ),
			'tumble_speed' => __( 'Tumble speed', 'perxel-falling-effects' ),
			'spin'         => __( 'Spin', 'perxel-falling-effects' ),
			'interaction'  => __( 'Interaction', 'perxel-falling-effects' ),
			'radius'       => __( 'Push radius', 'perxel-falling-effects' ),
			'z_index'      => __( 'Layer (z-index)', 'perxel-falling-effects' ),
			'performance'  => __( 'Performance', 'perxel-falling-effects' ),
			'dpr_cap'      => __( 'Pixel ratio cap', 'perxel-falling-effects' ),
			'auto_lower'   => __( 'Lower the count when slow', 'perxel-falling-effects' ),
			'generate'     => __( 'Generate', 'perxel-falling-effects' ),
			'save'         => __( 'Save', 'perxel-falling-effects' ),
			'reset_btn'    => __( 'Reset to saved', 'perxel-falling-effects' ),
			'export'       => __( 'Export JSON', 'perxel-falling-effects' ),
			'hide'         => __( 'Hide panel', 'perxel-falling-effects' ),
			'show'         => __( 'Show the tuner', 'perxel-falling-effects' ),
			'status'       => __( 'Status', 'perxel-falling-effects' ),
			'working'      => __( 'Working…', 'perxel-falling-effects' ),
			'generated'    => __( 'New look', 'perxel-falling-effects' ),
			'saved'        => __( 'Saved', 'perxel-falling-effects' ),
			'reset'        => __( 'Back to the saved look', 'perxel-falling-effects' ),
			'copied'       => __( 'JSON copied', 'perxel-falling-effects' ),
			'error'        => __( 'Error', 'perxel-falling-effects' ),
			'preview'      => __( 'Preview: visitors don\'t see it now', 'perxel-falling-effects' ),
		);
	}
}
