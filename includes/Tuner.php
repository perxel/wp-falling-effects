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
		add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 90 );
		add_action( 'admin_post_pxfe_bar', array( $this, 'handle_bar' ) );
		add_action( 'init', array( $this, 'forget_cookie' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'bar_styles' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'bar_styles' ) );
	}

	/**
	 * The admin bar menu: one item, "❄ <current preset>", with every preset (a
	 * click saves it and reloads), ticks for Settle / Pause / Hide on phones,
	 * the fine-tuning panel on or off, and the settings screen. Built so
	 * nobody has to open the panel to change the effect.
	 *
	 * @param \WP_Admin_Bar $bar The admin bar.
	 */
	public function admin_bar( $bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s       = Settings::all();
		$labels  = Admin::option_labels()['preset'];
		$running = ! is_admin() && ( wp_script_is( Frontend::HANDLE, 'enqueued' ) || wp_script_is( Frontend::HANDLE, 'done' ) );
		$title   = '❄ ' . self::short_label( $labels[ $s['preset'] ] ?? $s['preset'] );
		if ( empty( $s['enabled'] ) ) {
			$title .= ' · ' . __( 'paused', 'perxel-falling-effects' );
		} elseif ( ! is_admin() && ! $running ) {
			$title .= ' · ' . __( 'off here', 'perxel-falling-effects' );
		}
		$bar->add_node(
			array(
				'id'    => 'pxfe',
				'title' => esc_html( $title ),
				'href'  => admin_url( 'options-general.php?page=pxfe' ),
				'meta'  => array( 'class' => 'pxfe-bar' ),
			)
		);

		// Second level: the presets.
		$bar->add_node(
			array(
				'parent' => 'pxfe',
				'id'     => 'pxfe-effect',
				'title'  => esc_html( __( 'Effect', 'perxel-falling-effects' ) . ': ' . self::short_label( $labels[ $s['preset'] ] ?? $s['preset'] ) ),
			)
		);
		$groups = array(
			'snow' => __( 'Snow', 'perxel-falling-effects' ),
			'tet'  => __( 'Tết', 'perxel-falling-effects' ),
			'more' => __( 'More', 'perxel-falling-effects' ),
		);
		foreach ( $groups as $g => $name ) {
			$bar->add_group(
				array(
					'parent' => 'pxfe-effect',
					'id'     => 'pxfe-g-' . $g,
					'meta'   => array( 'class' => 'pxfe-bar-group' ),
				)
			);
			$bar->add_node(
				array(
					'parent' => 'pxfe-g-' . $g,
					'id'     => 'pxfe-h-' . $g,
					'title'  => esc_html( $name ),
					'meta'   => array( 'class' => 'pxfe-bar-head' ),
				)
			);
		}
		foreach ( Settings::PRESETS as $p ) {
			if ( 'custom' === $p && empty( $s['images'] ) ) {
				continue;
			}
			$g = 0 === strpos( $p, 'snow' ) ? 'snow' : ( in_array( $p, array( 'hoa-mai', 'hoa-dao', 'mai-dao' ), true ) ? 'tet' : 'more' );
			$bar->add_node(
				array(
					'parent' => 'pxfe-g-' . $g,
					'id'     => 'pxfe-p-' . $p,
					'title'  => self::tick( $s['preset'] === $p ) . esc_html( 'snow' === $g ? self::short_label( $labels[ $p ] ?? $p, true ) : ( $labels[ $p ] ?? $p ) ),
					'href'   => self::action_url( 'preset', $p ),
				)
			);
		}

		// Second level: what the cursor does.
		$modes = Admin::option_labels()['interaction'];
		$bar->add_node(
			array(
				'parent' => 'pxfe',
				'id'     => 'pxfe-cursor',
				'title'  => esc_html( __( 'Cursor', 'perxel-falling-effects' ) . ': ' . ( $modes[ $s['interaction'] ] ?? $s['interaction'] ) ),
			)
		);
		foreach ( $modes as $mode => $name ) {
			$bar->add_node(
				array(
					'parent' => 'pxfe-cursor',
					'id'     => 'pxfe-c-' . $mode,
					'title'  => self::tick( $s['interaction'] === $mode ) . esc_html( $name ),
					'href'   => self::action_url( 'cursor', $mode ),
				)
			);
		}

		// Second level: who sees it. Third level: every user, to tick or untick.
		$who_labels = array(
			'everyone'  => __( 'Everyone (public)', 'perxel-falling-effects' ),
			'logged-in' => __( 'All logged-in users', 'perxel-falling-effects' ),
			'admins'    => __( 'All admins', 'perxel-falling-effects' ),
		);
		$chosen     = (array) $s['audience_users'];
		if ( 'users' === $s['audience'] ) {
			/* translators: %s: comma-separated usernames. */
			$who_now = $chosen ? sprintf( __( 'Only %s', 'perxel-falling-effects' ), implode( ', ', $chosen ) ) : __( 'Nobody (no user chosen)', 'perxel-falling-effects' );
		} else {
			$who_now = $who_labels[ $s['audience'] ] ?? $s['audience'];
		}
		$bar->add_node(
			array(
				'parent' => 'pxfe',
				'id'     => 'pxfe-who',
				'title'  => esc_html( __( 'Who sees it', 'perxel-falling-effects' ) . ': ' . $who_now ),
			)
		);
		foreach ( $who_labels as $key => $name ) {
			$bar->add_node(
				array(
					'parent' => 'pxfe-who',
					'id'     => 'pxfe-w-' . $key,
					'title'  => self::tick( $s['audience'] === $key ) . esc_html( $name ),
					'href'   => self::action_url( 'audience', $key ),
				)
			);
		}
		$bar->add_node(
			array(
				'parent' => 'pxfe-who',
				'id'     => 'pxfe-w-users',
				'title'  => self::tick( 'users' === $s['audience'] ) . esc_html__( 'Chosen users', 'perxel-falling-effects' ),
			)
		);
		$users = get_users(
			array(
				'number'  => 60,
				'orderby' => 'login',
				'fields'  => array( 'user_login', 'display_name' ),
			)
		);
		foreach ( $users as $u ) {
			$name = $u->user_login . ( $u->display_name && $u->display_name !== $u->user_login ? ' (' . $u->display_name . ')' : '' );
			$bar->add_node(
				array(
					'parent' => 'pxfe-w-users',
					'id'     => 'pxfe-u-' . md5( $u->user_login ),
					'title'  => self::tick( 'users' === $s['audience'] && in_array( $u->user_login, $chosen, true ), true ) . esc_html( $name ),
					'href'   => self::action_url( 'user', $u->user_login ),
				)
			);
		}

		// Second level: when it turns off (the end of that day). The start stays as it is.
		$end_day = $s['end'] ? substr( $s['end'], 0, 10 ) : '';
		$end_txt = $end_day ? gmdate( 'Y M j', (int) strtotime( $end_day . ' 12:00 UTC' ) ) : __( 'never', 'perxel-falling-effects' ); // "2026 Dec 26", the same in every language.
		$bar->add_node(
			array(
				'parent' => 'pxfe',
				'id'     => 'pxfe-end',
				'title'  => esc_html( __( 'Turns off', 'perxel-falling-effects' ) . ': ' . $end_txt ),
			)
		);
		$bar->add_node(
			array(
				'parent' => 'pxfe-end',
				'id'     => 'pxfe-end-pick',
				'title'  => '<label class="pxfe-bar-date">' . esc_html__( 'After', 'perxel-falling-effects' ) . ' <input type="date" value="' . esc_attr( $end_day ) . '" min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" data-url="' . esc_attr( self::action_url( 'end', '' ) ) . '" onchange="if(this.value)location.href=this.dataset.url+encodeURIComponent(this.value)"></label>',
			)
		);
		$bar->add_node(
			array(
				'parent' => 'pxfe-end',
				'id'     => 'pxfe-end-none',
				'title'  => self::tick( '' === $end_day ) . esc_html__( 'No end date', 'perxel-falling-effects' ),
				'href'   => self::action_url( 'end', 'none' ),
			)
		);

		$bar->add_group(
			array(
				'parent' => 'pxfe',
				'id'     => 'pxfe-g-ticks',
				'meta'   => array( 'class' => 'pxfe-bar-group' ),
			)
		);
		$snow  = 0 === strpos( $s['preset'], 'snow' );
		$ticks = array(
			'settle'      => array( ! empty( $s['settle'] ), __( 'Settle at the bottom', 'perxel-falling-effects' ) . ( $snow ? '' : ' (' . __( 'snow only', 'perxel-falling-effects' ) . ')' ) ),
			'pause'       => array( empty( $s['enabled'] ), __( 'Pause the effect', 'perxel-falling-effects' ) ),
			'hide_phones' => array( ! empty( $s['hide_phones'] ), __( 'Hide on phones', 'perxel-falling-effects' ) ),
		);
		foreach ( $ticks as $key => $t ) {
			$bar->add_node(
				array(
					'parent' => 'pxfe-g-ticks',
					'id'     => 'pxfe-t-' . $key,
					'title'  => self::tick( $t[0], true ) . esc_html( $t[1] ),
					'href'   => self::action_url( 'toggle', $key ),
				)
			);
		}

		$bar->add_group(
			array(
				'parent' => 'pxfe',
				'id'     => 'pxfe-g-tools',
				'meta'   => array( 'class' => 'pxfe-bar-group' ),
			)
		);
		if ( $running ) {
			$here = remove_query_arg( array( 'pxfe-tune', 'pxfe-done' ) );
			$bar->add_node(
				array(
					'parent' => 'pxfe-g-tools',
					'id'     => 'pxfe-tune',
					'title'  => esc_html( self::requested() ? __( 'Hide fine-tuning panel', 'perxel-falling-effects' ) : __( 'Show fine-tuning panel', 'perxel-falling-effects' ) ),
					'href'   => add_query_arg( 'pxfe-tune', self::requested() ? '0' : '1', $here ),
				)
			);
		}
		$bar->add_node(
			array(
				'parent' => 'pxfe-g-tools',
				'id'     => 'pxfe-settings',
				'title'  => esc_html__( 'Settings…', 'perxel-falling-effects' ),
				'href'   => admin_url( 'options-general.php?page=pxfe' ),
			)
		);
	}

	/**
	 * "Snow: still (straight down, no wind)" -> "Snow: still" for the bar's
	 * title, or "Still (straight down, no wind)" inside the Snow group.
	 *
	 * @param string $label   The preset's label.
	 * @param bool   $in_snow Inside the Snow group: drop the "Snow: " prefix.
	 */
	private static function short_label( $label, $in_snow = false ) {
		if ( $in_snow ) {
			$label = preg_replace( '/^[^:]+:\s*/u', '', $label );
			return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $label, 0, 1 ) ) . mb_substr( $label, 1 ) : ucfirst( $label );
		}
		return trim( preg_replace( '/\s*\(.*\)$/u', '', $label ) );
	}

	/**
	 * A tick mark (or the same width of space) in front of a menu label.
	 *
	 * @param bool $on  Ticked.
	 * @param bool $box A checkbox (☑/☐) rather than a radio tick.
	 */
	private static function tick( $on, $box = false ) {
		if ( $box ) {
			return $on ? '☑ ' : '☐ ';
		}
		return $on ? '✓ ' : '<span class="pxfe-bar-pad">✓ </span>';
	}

	/**
	 * A nonce-checked link that saves one change and comes back to this page.
	 *
	 * @param string $what  preset|toggle.
	 * @param string $value Preset key or setting key.
	 */
	private static function action_url( $what, $value ) {
		// Back to this very page (a path; wp_safe_redirect keeps it on this site).
		$back = is_admin() ? admin_url( 'options-general.php?page=pxfe' ) : remove_query_arg( array( 'pxfe-tune', 'pxfe-done' ) );
		$url  = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'pxfe_bar',
					'what'   => $what,
					'back'   => rawurlencode( $back ),
				),
				admin_url( 'admin-post.php' )
			),
			'pxfe_bar'
		);
		// The value goes last, so the date picker can append its own.
		return $url . '&value=' . rawurlencode( $value );
	}

	/**
	 * Saves a change picked in the admin bar menu, clears the page caches and
	 * goes back to the page it came from.
	 */
	public function handle_bar() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change this.', 'perxel-falling-effects' ), 403 );
		}
		check_admin_referer( 'pxfe_bar' );
		$what  = isset( $_GET['what'] ) ? sanitize_key( wp_unslash( $_GET['what'] ) ) : '';
		$raw   = isset( $_GET['value'] ) ? sanitize_text_field( wp_unslash( $_GET['value'] ) ) : '';
		$value = sanitize_key( $raw );
		$back  = isset( $_GET['back'] ) ? esc_url_raw( rawurldecode( wp_unslash( $_GET['back'] ) ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- esc_url_raw after decoding.
		$s     = Settings::all();
		if ( 'preset' === $what && in_array( $value, Settings::PRESETS, true ) ) {
			Settings::update( Settings::with_preset( $s, $value ) );
		} elseif ( 'cursor' === $what && array_key_exists( $value, Admin::option_labels()['interaction'] ) ) {
			$s['interaction'] = $value;
			Settings::update( $s );
		} elseif ( 'audience' === $what && in_array( $value, array( 'everyone', 'logged-in', 'admins' ), true ) ) {
			$s['audience'] = $value;
			Settings::update( $s );
		} elseif ( 'user' === $what && get_user_by( 'login', $raw ) ) {
			// Tick or untick one user; the audience becomes "chosen users".
			$list                = 'users' === $s['audience'] ? (array) $s['audience_users'] : array();
			$list                = in_array( $raw, $list, true ) ? array_values( array_diff( $list, array( $raw ) ) ) : array_merge( $list, array( $raw ) );
			$s['audience']       = 'users';
			$s['audience_users'] = $list;
			Settings::update( $s );
		} elseif ( 'end' === $what ) {
			if ( 'none' === $raw ) {
				$s['end'] = '';
				Settings::update( $s );
			} elseif ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ) {
				$s['end'] = $raw . ' 23:59';
				Settings::update( $s );
			}
		} elseif ( 'toggle' === $what ) {
			$map = array(
				'settle'      => 'settle',
				'pause'       => 'enabled',
				'hide_phones' => 'hide_phones',
			);
			if ( isset( $map[ $value ] ) ) {
				$key       = $map[ $value ];
				$s[ $key ] = empty( $s[ $key ] );
				Settings::update( $s );
			}
		}
		Rest::purge_caches();
		wp_safe_redirect( $back ? $back : home_url( '/' ) );
		exit;
	}

	/**
	 * `?pxfe-tune=0` from the admin bar: forget the session cookie too, so the
	 * panel doesn't come back on the next page.
	 */
	public function forget_cookie() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only clears our own UI cookie.
		if ( isset( $_GET['pxfe-tune'] ) && '0' === $_GET['pxfe-tune'] && isset( $_COOKIE['pxfe_tune'] ) && ! headers_sent() ) {
			setcookie( 'pxfe_tune', '', time() - 3600, '/', '', is_ssl(), false );
			unset( $_COOKIE['pxfe_tune'] );
		}
	}

	/**
	 * Small styles for the menu: group headings and aligned ticks.
	 */
	public function bar_styles() {
		if ( ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_add_inline_style(
			'admin-bar',
			'#wpadminbar .pxfe-bar-head>.ab-item{font-size:11px!important;text-transform:uppercase;letter-spacing:.06em;opacity:.6;cursor:default}' .
			'#wpadminbar .pxfe-bar-pad{visibility:hidden}' .
			'#wpadminbar .pxfe-bar-group{border-top:1px solid rgba(255,255,255,.12)}' .
			'#wpadminbar #wp-admin-bar-pxfe .ab-submenu .ab-item{min-width:250px}' .
			'#wpadminbar .pxfe-bar-date{display:flex;align-items:center;gap:8px;padding:4px 0}' .
			'#wpadminbar .pxfe-bar-date input{height:26px;line-height:normal;padding:0 6px;border:1px solid #8c8f94;border-radius:3px;background:#fff;color:#1d2327;font:13px/1 sans-serif;color-scheme:light}'
		);
	}

	/**
	 * The tuner is on for an admin who asked for it on this page (`?pxfe-tune`)
	 * or earlier in this browser session (the `pxfe_tune` session cookie the
	 * panel sets, cleared by its "Close tuner"). `?pxfe-tune=0` turns it off.
	 */
	public static function requested() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		if ( isset( $_GET['pxfe-tune'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flag; the tuner saves through a nonce-checked REST route.
			return '0' !== sanitize_text_field( wp_unslash( $_GET['pxfe-tune'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- same read-only flag.
		}
		return isset( $_COOKIE['pxfe_tune'] ) && '1' === sanitize_text_field( wp_unslash( $_COOKIE['pxfe_tune'] ) );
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
			'labels'  => Admin::option_labels()['preset'],
			'modes'   => Admin::option_labels()['interaction'],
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
			'title'              => __( 'Falling Effects', 'perxel-falling-effects' ),
			'unsaved'            => __( 'unsaved', 'perxel-falling-effects' ),
			'streak'             => __( 'Streak', 'perxel-falling-effects' ),
			'settle'             => __( 'Settle at the bottom', 'perxel-falling-effects' ),
			'settle_height'      => __( 'Pile height', 'perxel-falling-effects' ),
			'melt'               => __( 'Melt speed', 'perxel-falling-effects' ),
			'hint_streak'        => __( 'Stretches fast flakes along their path. For wet snow and blizzards.', 'perxel-falling-effects' ),
			'hint_settle'        => __( 'Snow presets only: flakes pile up along the bottom of the screen and slowly melt.', 'perxel-falling-effects' ),
			'hint_settle_height' => __( 'The tallest the pile gets, in pixels.', 'perxel-falling-effects' ),
			'hint_melt'          => __( '0 = never melts, 1 = melts almost as fast as it settles.', 'perxel-falling-effects' ),
			'advanced'           => __( 'Advanced', 'perxel-falling-effects' ),
			'size'               => __( 'Size', 'perxel-falling-effects' ),
			'outline'            => __( 'Outline', 'perxel-falling-effects' ),
			'close'              => __( 'Close tuner', 'perxel-falling-effects' ),
			'restored'           => __( 'Unsaved changes from the last page', 'perxel-falling-effects' ),
			'hint_preset'        => __( 'What falls. Changing it loads that preset\'s look.', 'perxel-falling-effects' ),
			'hint_colour'        => __( 'Colour of the flakes or petals.', 'perxel-falling-effects' ),
			'hint_density'       => __( 'How many fall: flakes per screen area. Small screens get fewer.', 'perxel-falling-effects' ),
			'hint_size'          => __( 'How big they are. Moves the smallest and largest together.', 'perxel-falling-effects' ),
			'hint_speed'         => __( 'How fast they fall.', 'perxel-falling-effects' ),
			'hint_wind'          => __( 'Sideways drift: left below 0, right above 0.', 'perxel-falling-effects' ),
			'hint_edge'          => __( 'A soft darker rim so light flakes still show on light backgrounds.', 'perxel-falling-effects' ),
			'hint_edge_color'    => __( 'Colour of that rim.', 'perxel-falling-effects' ),
			'hint_crystals'      => __( 'Snow only: share of six-armed crystals; the rest are round dots.', 'perxel-falling-effects' ),
			'hint_size_min'      => __( 'Smallest size, in pixels.', 'perxel-falling-effects' ),
			'hint_size_max'      => __( 'Largest size, in pixels.', 'perxel-falling-effects' ),
			'hint_opacity_min'   => __( 'Faintest (farthest) ones.', 'perxel-falling-effects' ),
			'hint_opacity_max'   => __( 'Strongest (nearest) ones.', 'perxel-falling-effects' ),
			'hint_depth'         => __( 'How much far ones are smaller, fainter and slower than near ones.', 'perxel-falling-effects' ),
			'hint_soft_near'     => __( 'Blur on the nearest, biggest ones, like a camera out of focus.', 'perxel-falling-effects' ),
			'hint_max_count'     => __( 'Hard limit however big the screen.', 'perxel-falling-effects' ),
			'hint_gusts'         => __( 'How much the wind comes and goes.', 'perxel-falling-effects' ),
			'hint_sway'          => __( 'How far each one swings side to side.', 'perxel-falling-effects' ),
			'hint_sway_freq'     => __( 'How quickly it swings.', 'perxel-falling-effects' ),
			'hint_tumble'        => __( 'Petals and leaves: how much they flip in 3D.', 'perxel-falling-effects' ),
			'hint_tumble_speed'  => __( 'How fast they flip.', 'perxel-falling-effects' ),
			'hint_spin'          => __( 'Turning in the plane of the screen.', 'perxel-falling-effects' ),
			'hint_interaction'   => __( 'What flakes do near the mouse: push away, melt, vanish or swirl. Not on touch screens.', 'perxel-falling-effects' ),
			'hint_radius'        => __( 'How far from the mouse they react.', 'perxel-falling-effects' ),
			'hint_z_index'       => __( 'Layer of the effect over the page. Lower it if it covers a menu.', 'perxel-falling-effects' ),
			'hint_dpr_cap'       => __( 'Sharpness limit on high-density screens. Lower is lighter.', 'perxel-falling-effects' ),
			'hint_auto_lower'    => __( 'Show fewer on slow devices instead of stuttering.', 'perxel-falling-effects' ),
			'hint_generate'      => __( 'A new random shape and motion. Keeps preset, colour, amount and outline.', 'perxel-falling-effects' ),
			'hint_save'          => __( 'Store this look for every visitor who sees the effect.', 'perxel-falling-effects' ),
			'hint_reset'         => __( 'Throw away unsaved changes.', 'perxel-falling-effects' ),
			'hint_hide'          => __( 'Tuck the panel away to see the page clean; the snowflake button brings it back.', 'perxel-falling-effects' ),
			'hint_close'         => __( 'End tuning: unsaved changes are dropped and the panel stops following you to other pages.', 'perxel-falling-effects' ),
			'hint_export'        => __( 'Copy every setting as JSON, to import on another site.', 'perxel-falling-effects' ),
			'look'               => __( 'Preset & look', 'perxel-falling-effects' ),
			'preset'             => __( 'Preset', 'perxel-falling-effects' ),
			'colour'             => __( 'Colour', 'perxel-falling-effects' ),
			'edge_color'         => __( 'Edge colour', 'perxel-falling-effects' ),
			'edge'               => __( 'Edge strength', 'perxel-falling-effects' ),
			'crystals'           => __( 'Crystals (snow)', 'perxel-falling-effects' ),
			'size_min'           => __( 'Size min', 'perxel-falling-effects' ),
			'size_max'           => __( 'Size max', 'perxel-falling-effects' ),
			'opacity_min'        => __( 'Opacity min', 'perxel-falling-effects' ),
			'opacity_max'        => __( 'Opacity max', 'perxel-falling-effects' ),
			'depth'              => __( 'Depth', 'perxel-falling-effects' ),
			'soft_near'          => __( 'Soft near', 'perxel-falling-effects' ),
			'motion'             => __( 'Motion', 'perxel-falling-effects' ),
			'density'            => __( 'Density', 'perxel-falling-effects' ),
			'max_count'          => __( 'Max count', 'perxel-falling-effects' ),
			'speed'              => __( 'Speed', 'perxel-falling-effects' ),
			'wind'               => __( 'Wind', 'perxel-falling-effects' ),
			'gusts'              => __( 'Gusts', 'perxel-falling-effects' ),
			'sway'               => __( 'Sway', 'perxel-falling-effects' ),
			'sway_freq'          => __( 'Sway frequency', 'perxel-falling-effects' ),
			'tumble'             => __( 'Tumble', 'perxel-falling-effects' ),
			'tumble_speed'       => __( 'Tumble speed', 'perxel-falling-effects' ),
			'spin'               => __( 'Spin', 'perxel-falling-effects' ),
			'interaction'        => __( 'Cursor', 'perxel-falling-effects' ),
			'radius'             => __( 'Cursor radius', 'perxel-falling-effects' ),
			'z_index'            => __( 'Layer (z-index)', 'perxel-falling-effects' ),
			'performance'        => __( 'Performance', 'perxel-falling-effects' ),
			'dpr_cap'            => __( 'Pixel ratio cap', 'perxel-falling-effects' ),
			'auto_lower'         => __( 'Lower the count when slow', 'perxel-falling-effects' ),
			'generate'           => __( 'Generate', 'perxel-falling-effects' ),
			'save'               => __( 'Save', 'perxel-falling-effects' ),
			'reset_btn'          => __( 'Reset to saved', 'perxel-falling-effects' ),
			'export'             => __( 'Export JSON', 'perxel-falling-effects' ),
			'hide'               => __( 'Hide panel', 'perxel-falling-effects' ),
			'show'               => __( 'Show the tuner', 'perxel-falling-effects' ),
			'status'             => __( 'Status', 'perxel-falling-effects' ),
			'working'            => __( 'Working…', 'perxel-falling-effects' ),
			'generated'          => __( 'New look', 'perxel-falling-effects' ),
			'saved'              => __( 'Saved', 'perxel-falling-effects' ),
			'reset'              => __( 'Back to the saved look', 'perxel-falling-effects' ),
			'copied'             => __( 'JSON copied', 'perxel-falling-effects' ),
			'error'              => __( 'Error', 'perxel-falling-effects' ),
			'preview'            => __( 'Preview: visitors don\'t see it now', 'perxel-falling-effects' ),
		);
	}
}
