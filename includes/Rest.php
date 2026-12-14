<?php

namespace Perxel_Falling_Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * POST /pxfe/v1/settings: the tuner's Save. Admins only (manage_options),
 * with the REST nonce (wp_rest) that core checks for cookie auth. The body
 * is sanitised through Settings, then the page caches we know are purged.
 */
class Rest {

	const NS = 'pxfe/v1';

	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes() {
		register_rest_route(
			self::NS,
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get' ),
					'permission_callback' => array( $this, 'can' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save' ),
					'permission_callback' => array( $this, 'can' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/generate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'generate' ),
				'permission_callback' => array( $this, 'can' ),
			)
		);
	}

	public function can() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * POST /generate: a new look from the sent settings, not saved.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function generate( $request ) {
		$body   = $request->get_json_params();
		$s      = is_array( $body ) && isset( $body['settings'] ) && is_array( $body['settings'] ) ? $body['settings'] : Settings::all();
		$locked = is_array( $body ) && isset( $body['locked'] ) ? array_map( 'sanitize_key', (array) $body['locked'] ) : array();
		return rest_ensure_response( array( 'settings' => Settings::generate( $s, $locked ) ) );
	}


	public function get() {
		return rest_ensure_response( array( 'settings' => Settings::all() ) );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save( $request ) {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) || ! isset( $body['settings'] ) || ! is_array( $body['settings'] ) ) {
			return new \WP_Error( 'pxfe_bad_request', __( 'No settings were sent.', 'perxel-falling-effects' ), array( 'status' => 400 ) );
		}
		$saved = Settings::update( $body['settings'] );
		self::purge_caches();
		return rest_ensure_response(
			array(
				'settings' => $saved,
				'config'   => Frontend::config( $saved, true ),
			)
		);
	}

	/**
	 * Purge the page caches we know, through their public functions.
	 */
	public static function purge_caches() {
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
		if ( has_action( 'litespeed_purge_all' ) ) {
			do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's documented purge action.
		}
		do_action( 'pxfe_purge_caches' );
	}
}
