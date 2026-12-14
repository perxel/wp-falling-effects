<?php

namespace Perxel_Falling_Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The only place that decides whether the loader is printed: enabled, the
 * date window (± 1 day, the browser checks the exact window), the page
 * targeting and "Who sees it". Outside of that the page gets zero bytes.
 */
class Frontend {

	const HANDLE = 'pxfe';

	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'rocket_delay_js_exclusions', array( $this, 'cache_exclusions' ) );
		add_filter( 'rocket_exclude_js', array( $this, 'cache_exclusions' ) );
		add_filter( 'rocket_exclude_defer_js', array( $this, 'cache_exclusions' ) );
	}

	/**
	 * @param array    $s   Settings.
	 * @param int|null $now Unix seconds.
	 * @return bool
	 */
	public static function should_load( array $s, $now = null ) {
		if ( empty( $s['enabled'] ) ) {
			return false;
		}
		if ( ! self::audience_ok( $s ) ) {
			return false;
		}
		if ( ! Schedule::is_active( $s, $now, Schedule::DAY ) ) {
			return false;
		}
		return Targeting::matches( $s );
	}

	/**
	 * @param array $s Settings.
	 * @return bool
	 */
	public static function audience_ok( array $s ) {
		switch ( $s['audience'] ?? 'everyone' ) {
			case 'logged-in':
				return is_user_logged_in();
			case 'admins':
				return current_user_can( 'manage_options' );
			case 'users':
				return is_user_logged_in() && in_array( wp_get_current_user()->user_login, (array) ( $s['audience_users'] ?? array() ), true );
		}
		return true;
	}

	public function enqueue() {
		$s    = Settings::all();
		$tune = Tuner::requested();
		if ( ! $tune && ! self::should_load( $s ) ) {
			return;
		}
		$file = PXFE_DIR . '/assets/js/pxfe.min.js';
		wp_enqueue_script(
			self::HANDLE,
			PXFE_URL . '/assets/js/pxfe.min.js',
			array(),
			file_exists( $file ) ? PXFE_VERSION . '.' . filemtime( $file ) : PXFE_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script( self::HANDLE, 'window.pxfeConfig=' . wp_json_encode( self::config( $s, $tune ) ) . ';', 'before' );
	}

	/**
	 * The config the loader reads. The window goes as UTC milliseconds so a
	 * cached page stops by itself after the end.
	 *
	 * @param array $s    Settings.
	 * @param bool  $tune Tuner open.
	 * @return array
	 */
	public static function config( array $s, $tune = false ) {
		$w = Schedule::window( $s, time() );
		return array(
			's'    => $s,
			'from' => $w && null !== $w[0] ? $w[0] * 1000 : null,
			'to'   => $w && null !== $w[1] ? $w[1] * 1000 : null,
			'img'  => self::images( $s ),
			'tune' => (bool) $tune,
			'i18n' => array(
				'on'  => __( 'Turn the falling effect on', 'perxel-falling-effects' ),
				'off' => __( 'Turn the falling effect off', 'perxel-falling-effects' ),
			),
		);
	}

	/**
	 * @param array $s Settings.
	 * @return array<int, array{u: string, w: float, id: int}>
	 */
	public static function images( array $s ) {
		$out = array();
		foreach ( (array) $s['images'] as $img ) {
			$url = wp_get_attachment_image_url( $img['id'], 'medium' );
			if ( ! $url ) {
				$url = wp_get_attachment_url( $img['id'] );
			}
			if ( $url ) {
				$out[] = array(
					'u'  => $url,
					'w'  => $img['w'],
					'id' => $img['id'],
				);
			}
		}
		return $out;
	}

	/**
	 * Keep the loader and its inline config out of delay / combine / defer
	 * rewrites of cache plugins (WP Rocket by default). Other plugins can be
	 * added through the `pxfe_script_patterns` filter.
	 *
	 * @param array $existing Existing patterns.
	 * @return array
	 */
	public function cache_exclusions( $existing ) {
		$patterns = apply_filters( 'pxfe_script_patterns', array( 'perxel-falling-effects/assets/js/', 'pxfeConfig' ) );
		return array_values( array_unique( array_merge( (array) $existing, (array) $patterns ) ) );
	}
}
