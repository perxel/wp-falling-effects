<?php

namespace Perxel_Falling_Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boot: wire the front end, the tuner, the REST route and the admin screen. Instantiated once from the main file on
 * plugins_loaded.
 */
class Plugin {

	/**
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * @var Admin
	 */
	private $admin;

	/**
	 * @var Frontend
	 */
	private $frontend;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function admin() {
		return $this->admin;
	}

	public function boot() {
		$this->frontend = new Frontend();
		$this->frontend->register();
		( new Tuner() )->register();
		( new Rest() )->register();

		if ( is_admin() ) {
			$this->admin = new Admin();
			$this->admin->register();
		}
	}

	/**
	 * Activation hook. Seed options / create tables here.
	 */
	public static function activate() {
		if ( false === get_option( PXFE_OPTION_KEY, false ) ) {
			add_option( PXFE_OPTION_KEY, Settings::defaults() );
		}
	}
}
