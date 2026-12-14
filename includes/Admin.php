<?php

namespace Perxel_Falling_Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin surface: "Settings -> Falling Effects", rendered inside the shared
 * Perxel UI layout (vendor/perxel-ui). Owns the menu, assets, the form and
 * the admin-post handlers (save, generate, import, reset).
 */
class Admin {

	const PAGE_SETTINGS = 'pxfe';
	const PAGE_UI       = 'pxfe-ui';

	/**
	 * Echo markup returned by a Perxel_UI renderer, escaped late through the
	 * kit's own wp_kses() allowlist. Never echo kit markup any other way, and
	 * never suppress EscapeOutput.
	 *
	 * @param string $html Markup from a Perxel_UI:: renderer.
	 */
	public static function kit( $html ) {
		echo wp_kses( $html, \Perxel_UI::allowed_html() );
	}

	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );

		add_filter( 'plugin_action_links_' . plugin_basename( PXFE_FILE ), array( $this, 'action_links' ) );

		add_action( 'admin_post_pxfe_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_pxfe_generate', array( $this, 'handle_generate' ) );
		add_action( 'admin_post_pxfe_import', array( $this, 'handle_import' ) );
		add_action( 'admin_post_pxfe_reset_settings', array( $this, 'handle_reset_settings' ) );
	}

	/*
	---------------------------------------------------------------------
	 * Menu
	 * ------------------------------------------------------------------- */

	public function menu() {
		add_options_page(
			PXFE_NAME,
			__( 'Falling Effects', 'perxel-falling-effects' ),
			'manage_options',
			self::PAGE_SETTINGS,
			array( $this, 'render_settings' )
		);

		$titles = array(
			self::PAGE_SETTINGS => __( 'Settings', 'perxel-falling-effects' ),
		);

		if ( self::can_see_showcase() ) {
			add_submenu_page( null, 'Perxel UI', '', 'manage_options', self::PAGE_UI, array( $this, 'render_ui' ) );
			$titles[ self::PAGE_UI ] = 'Perxel UI';
		}

		if ( class_exists( 'Perxel_UI_Layout' ) ) {
			\Perxel_UI_Layout::set_page_titles( $titles, PXFE_NAME );
		}
	}

	/**
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( self::url() ),
			esc_html__( 'Settings', 'perxel-falling-effects' )
		);
		return $links;
	}

	/**
	 * @param array $args Extra query args.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE_SETTINGS ), $args ), admin_url( 'options-general.php' ) );
	}

	/**
	 * @return bool
	 */
	public static function can_see_showcase() {
		if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'Perxel_UI_Showcase' ) ) {
			return false;
		}
		$user = wp_get_current_user();
		return $user && ( 'phucbm' === $user->user_login || 'phucbm.dev@gmail.com' === strtolower( (string) $user->user_email ) );
	}

	/*
	---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------- */

	/**
	 * @param string $hook Current admin page hook.
	 */
	public function assets( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen switch.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( ! in_array( $page, array( self::PAGE_SETTINGS, self::PAGE_UI ), true ) ) {
			return;
		}

		if ( class_exists( 'Perxel_UI' ) ) {
			\Perxel_UI::enqueue();
		}

		$css = PXFE_DIR . '/assets/css/admin.css';
		wp_enqueue_style( 'pxfe-admin', PXFE_URL . '/assets/css/admin.css', array( 'perxel-ui' ), file_exists( $css ) ? (string) filemtime( $css ) : PXFE_VERSION );

		if ( self::PAGE_SETTINGS === $page ) {
			wp_enqueue_media();
			$js = PXFE_DIR . '/assets/js/settings.js';
			wp_enqueue_script( 'pxfe-settings', PXFE_URL . '/assets/js/settings.js', array( 'perxel-ui', 'wp-i18n' ), file_exists( $js ) ? (string) filemtime( $js ) : PXFE_VERSION, true );
			wp_set_script_translations( 'pxfe-settings', 'perxel-falling-effects', PXFE_DIR . '/languages' );
		}
	}

	/*
	---------------------------------------------------------------------
	 * Layout
	 * ------------------------------------------------------------------- */

	protected function plugin_header() {
		static $header = null;
		if ( null === $header ) {
			$header = get_file_data(
				PXFE_FILE,
				array(
					'name'       => 'Plugin Name',
					'plugin_uri' => 'Plugin URI',
					'author'     => 'Author',
					'author_uri' => 'Author URI',
				),
				'plugin'
			);
		}
		return $header;
	}

	/**
	 * @param string $current Active sidebar slug.
	 * @param string $title   Page title.
	 * @param array  $extra   Extra layout args.
	 * @return array
	 */
	public function layout_args( $current, $title, array $extra = array() ) {
		$header = $this->plugin_header();

		$pages = array(
			self::PAGE_SETTINGS => __( 'Settings', 'perxel-falling-effects' ),
		);

		if ( self::can_see_showcase() ) {
			$pages[ self::PAGE_UI ] = 'Perxel UI';
		}

		return array_merge(
			array(
				'title'       => $title,
				'plugin'      => PXFE_NAME,
				'version'     => PXFE_VERSION,
				'base'        => 'options-general.php',
				'wrap_class'  => 'pxfe',
				'current'     => $current,
				'menu'        => array( '' => $pages ),
				'links'       => array( __( 'Docs', 'perxel-falling-effects' ) => $header['plugin_uri'] ),
				'author'      => array(
					'name' => $header['author'],
					'url'  => $header['author_uri'],
				),
				'text_domain' => 'perxel-falling-effects',
			),
			$extra
		);
	}

	public function ui_ready() {
		return class_exists( 'Perxel_UI' ) && class_exists( 'Perxel_UI_Layout' );
	}

	/**
	 * @param string $current Active sidebar slug.
	 * @param string $title   Page title.
	 * @param string $view    View file name under includes/views/.
	 * @param array  $vars    Variables extracted into the view scope.
	 * @param array  $extra   Extra layout args.
	 */
	public function screen( $current, $title, $view, array $vars = array(), array $extra = array() ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$path = PXFE_DIR . '/includes/views/' . $view . '.php';

		if ( ! $this->ui_ready() ) {
			echo '<div class="wrap"><h1>' . esc_html( PXFE_NAME ) . '</h1>';
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The shared Perxel UI library could not be loaded. Run bin/update-ui.sh to vendor it.', 'perxel-falling-effects' ) . '</p></div></div>';
			return;
		}

		\Perxel_UI_Layout::open( $this->layout_args( $current, $title, $extra ) );
		// phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingVariable -- fixed view path.
		( static function ( $__path, $__vars ) {
			// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- controlled view vars.
			extract( $__vars );
			include $__path;
		} )( $path, $vars );
		\Perxel_UI_Layout::close();
	}

	/*
	---------------------------------------------------------------------
	 * Field helpers (used by the view)
	 * ------------------------------------------------------------------- */

	/**
	 * Labels and help per field.
	 *
	 * @return array<string, array{0: string, 1?: string}>
	 */
	public static function labels() {
		return array(
			'enabled'        => array( __( 'Enabled', 'perxel-falling-effects' ), __( 'Turn the effect off without deactivating the plugin.', 'perxel-falling-effects' ) ),
			'preset'         => array( __( 'Preset', 'perxel-falling-effects' ), __( 'Switching it loads the preset\'s base look; save, then fine-tune it live.', 'perxel-falling-effects' ) ),
			'seed'           => array( __( 'Seed', 'perxel-falling-effects' ), __( 'Shapes and motion come from this number. Generate picks a new one.', 'perxel-falling-effects' ) ),
			'images'         => array( __( 'Custom images', 'perxel-falling-effects' ), __( 'For the Custom preset: up to 8 PNG, WebP, SVG or JPEG files from the Media Library.', 'perxel-falling-effects' ) ),
			'images_w'       => array( __( 'Image weights', 'perxel-falling-effects' ), __( 'How often each image falls, in the same order, comma separated (e.g. 2, 1, 1).', 'perxel-falling-effects' ) ),
			'colors'         => array( __( 'Colours', 'perxel-falling-effects' ), __( 'Up to 4 colours, each with a weight (how often it is used).', 'perxel-falling-effects' ) ),
			'edge_color'     => array( __( 'Edge colour', 'perxel-falling-effects' ), __( 'A soft outline so white flakes read on a light page.', 'perxel-falling-effects' ) ),
			'edge'           => array( __( 'Edge strength', 'perxel-falling-effects' ), __( '0 = no edge, 1 = strongest.', 'perxel-falling-effects' ) ),
			'crystals'       => array( __( 'Crystals', 'perxel-falling-effects' ), __( 'Snow only: share of six-sided crystals; the rest are the preset\'s own flakes (soft dots, clumps or grains).', 'perxel-falling-effects' ) ),
			'size_min'       => array( __( 'Smallest size (px)', 'perxel-falling-effects' ) ),
			'size_max'       => array( __( 'Largest size (px)', 'perxel-falling-effects' ) ),
			'opacity_min'    => array( __( 'Lowest opacity', 'perxel-falling-effects' ) ),
			'opacity_max'    => array( __( 'Highest opacity', 'perxel-falling-effects' ) ),
			'depth'          => array( __( 'Depth', 'perxel-falling-effects' ), __( 'How much far flakes are smaller, slower and fainter.', 'perxel-falling-effects' ) ),
			'soft_near'      => array( __( 'Soft near', 'perxel-falling-effects' ), __( 'Blur on the nearest flakes.', 'perxel-falling-effects' ) ),
			'density'        => array( __( 'Density', 'perxel-falling-effects' ), __( 'Flakes per million screen pixels, so a phone gets fewer.', 'perxel-falling-effects' ) ),
			'max_count'      => array( __( 'Maximum count', 'perxel-falling-effects' ) ),
			'speed'          => array( __( 'Fall speed (px/s)', 'perxel-falling-effects' ) ),
			'wind'           => array( __( 'Wind (px/s)', 'perxel-falling-effects' ), __( 'Negative blows left, positive right.', 'perxel-falling-effects' ) ),
			'gusts'          => array( __( 'Gusts', 'perxel-falling-effects' ) ),
			'sway'           => array( __( 'Sway (px)', 'perxel-falling-effects' ) ),
			'sway_freq'      => array( __( 'Sway frequency', 'perxel-falling-effects' ) ),
			'tumble'         => array( __( 'Tumble', 'perxel-falling-effects' ), __( 'Petals and leaves turning in 3D as they fall.', 'perxel-falling-effects' ) ),
			'tumble_speed'   => array( __( 'Tumble speed', 'perxel-falling-effects' ) ),
			'spin'           => array( __( 'Spin', 'perxel-falling-effects' ) ),
			'streak'         => array( __( 'Streak', 'perxel-falling-effects' ), __( 'Stretches fast flakes along their path, like a camera at a slow shutter. For wet snow and blizzards.', 'perxel-falling-effects' ) ),
			'settle'         => array( __( 'Settle at the bottom', 'perxel-falling-effects' ), __( 'Snow presets only: flakes pile up along the bottom of the screen and slowly melt.', 'perxel-falling-effects' ) ),
			'settle_height'  => array( __( 'Pile height (px)', 'perxel-falling-effects' ), __( 'The tallest the pile gets.', 'perxel-falling-effects' ) ),
			'melt'           => array( __( 'Melt speed', 'perxel-falling-effects' ), __( '0 = never melts (fills up to the height), 1 = melts almost as fast as it settles.', 'perxel-falling-effects' ) ),
			'z_index'        => array( __( 'Layer (z-index)', 'perxel-falling-effects' ), __( 'Raise it if a header or popup covers the effect; it never blocks clicks.', 'perxel-falling-effects' ) ),
			'interaction'    => array( __( 'Cursor', 'perxel-falling-effects' ), __( 'What flakes do near the mouse: pushed flakes fly off and fall on, melted or popped ones are gone until they come round again. Not on touch screens.', 'perxel-falling-effects' ) ),
			'radius'         => array( __( 'Cursor radius (px)', 'perxel-falling-effects' ), __( 'How far from the mouse flakes react.', 'perxel-falling-effects' ) ),
			'start'          => array( __( 'Start', 'perxel-falling-effects' ), __( 'In the site\'s timezone. Empty = from now on.', 'perxel-falling-effects' ) ),
			'end'            => array( __( 'End', 'perxel-falling-effects' ), __( 'Empty = no end. It stops by itself after this, even on cached pages.', 'perxel-falling-effects' ) ),
			'yearly'         => array( __( 'Every year', 'perxel-falling-effects' ), __( 'Repeat the same dates every year (the year is ignored).', 'perxel-falling-effects' ) ),
			'tet'            => array( __( 'Lunar New Year (Tết) dates', 'perxel-falling-effects' ), __( 'Use the Tết table (2027-2040) instead of the dates above.', 'perxel-falling-effects' ) ),
			'tet_before'     => array( __( 'Days before Tết', 'perxel-falling-effects' ) ),
			'tet_after'      => array( __( 'Days after Tết', 'perxel-falling-effects' ) ),
			'where'          => array( __( 'Pages', 'perxel-falling-effects' ) ),
			'pages'          => array( __( 'Chosen pages', 'perxel-falling-effects' ), __( 'Type to filter; Ctrl/Cmd-click to pick several.', 'perxel-falling-effects' ) ),
			'hide_phones'    => array( __( 'Hide on phones', 'perxel-falling-effects' ), __( 'Screens narrower than 768 px.', 'perxel-falling-effects' ) ),
			'phone_density'  => array( __( 'Phone density', 'perxel-falling-effects' ), __( 'How much snow phones get compared with desktop, per screen area (1 = the same). Only when it isn\'t hidden on phones.', 'perxel-falling-effects' ) ),
			'audience'       => array( __( 'Who sees it', 'perxel-falling-effects' ), __( 'Preview mode: show it only to logged-in users or admins while you try it on a live site.', 'perxel-falling-effects' ) ),
			'audience_users' => array( __( 'Chosen users', 'perxel-falling-effects' ), __( 'For "Chosen users only": usernames, comma separated.', 'perxel-falling-effects' ) ),
			'dpr_cap'        => array( __( 'Pixel ratio cap', 'perxel-falling-effects' ), __( 'Lower is lighter on high-density screens.', 'perxel-falling-effects' ) ),
			'reduced_motion' => array( __( 'Reduced motion', 'perxel-falling-effects' ), __( 'For visitors who ask their system for less motion.', 'perxel-falling-effects' ) ),
			'auto_lower'     => array( __( 'Lower the count when slow', 'perxel-falling-effects' ), __( 'Halve the count if the first frames run under 45 fps.', 'perxel-falling-effects' ) ),
			'toggle'         => array( __( 'Visitor button', 'perxel-falling-effects' ), __( 'A small corner button to turn the effect off (remembered per browser).', 'perxel-falling-effects' ) ),
			'toggle_corner'  => array( __( 'Button corner', 'perxel-falling-effects' ) ),
		);
	}

	/**
	 * Option labels for the enums.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function option_labels() {
		return array(
			'preset'         => array(
				'snow-still'    => __( 'Snow: still (straight down, no wind)', 'perxel-falling-effects' ),
				'snow-light'    => __( 'Snow: light, on a breeze', 'perxel-falling-effects' ),
				'snow-fresh'    => __( 'Snow: fresh (big soft clumps)', 'perxel-falling-effects' ),
				'snow-powder'   => __( 'Snow: powder (fine dots)', 'perxel-falling-effects' ),
				'snow-wet'      => __( 'Snow: late, wet (heavy grains)', 'perxel-falling-effects' ),
				'snow-blizzard' => __( 'Snow: blizzard (strong wind)', 'perxel-falling-effects' ),
				'snow'          => __( 'Snow: crystals', 'perxel-falling-effects' ),
				'hoa-mai'       => __( 'Hoa mai (yellow apricot blossom)', 'perxel-falling-effects' ),
				'hoa-dao'       => __( 'Hoa đào (peach blossom)', 'perxel-falling-effects' ),
				'mai-dao'       => __( 'Hoa mai + hoa đào', 'perxel-falling-effects' ),
				'leaves'        => __( 'Leaves', 'perxel-falling-effects' ),
				'confetti'      => __( 'Confetti', 'perxel-falling-effects' ),
				'hearts'        => __( 'Hearts', 'perxel-falling-effects' ),
				'custom'        => __( 'Custom images', 'perxel-falling-effects' ),
			),
			'interaction'    => array(
				'off'    => __( 'Off', 'perxel-falling-effects' ),
				'push'   => __( 'Push away', 'perxel-falling-effects' ),
				'melt'   => __( 'Melt', 'perxel-falling-effects' ),
				'vanish' => __( 'Vanish', 'perxel-falling-effects' ),
				'swirl'  => __( 'Swirl', 'perxel-falling-effects' ),
			),
			'where'          => array(
				'all'    => __( 'All pages', 'perxel-falling-effects' ),
				'only'   => __( 'Only the chosen pages', 'perxel-falling-effects' ),
				'except' => __( 'All pages except the chosen ones', 'perxel-falling-effects' ),
			),
			'audience'       => array(
				'everyone'  => __( 'Everyone', 'perxel-falling-effects' ),
				'logged-in' => __( 'Logged-in users only (preview)', 'perxel-falling-effects' ),
				'admins'    => __( 'Administrators only (preview)', 'perxel-falling-effects' ),
				'users'     => __( 'Chosen users only (preview)', 'perxel-falling-effects' ),
			),
			'reduced_motion' => array(
				'off'    => __( 'Turn the effect off', 'perxel-falling-effects' ),
				'fewer'  => __( 'Fewer and slower', 'perxel-falling-effects' ),
				'ignore' => __( 'Ignore', 'perxel-falling-effects' ),
			),
			'toggle_corner'  => array(
				'bottom-left'  => __( 'Bottom left', 'perxel-falling-effects' ),
				'bottom-right' => __( 'Bottom right', 'perxel-falling-effects' ),
				'top-left'     => __( 'Top left', 'perxel-falling-effects' ),
				'top-right'    => __( 'Top right', 'perxel-falling-effects' ),
			),
		);
	}

	/**
	 * One kit row for a schema field: label, help, and the right control.
	 *
	 * @param string $key Field key.
	 * @param array  $s   Settings.
	 * @return array Row for Perxel_UI::rows().
	 */
	public static function row( $key, array $s ) {
		$schema = Settings::schema();
		$field  = $schema[ $key ];
		$labels = self::labels();
		$label  = $labels[ $key ][0] ?? $key;
		$help   = $labels[ $key ][1] ?? '';
		$name   = 'pxfe[' . $key . ']';
		$value  = $s[ $key ];

		switch ( $field['type'] ) {
			case 'bool':
				$control = \Perxel_UI::toggle(
					array(
						'name'    => $name,
						'checked' => (bool) $value,
						'label'   => $label,
					)
				);
				break;
			case 'enum':
				$opts    = self::option_labels()[ $key ] ?? array();
				$control = '<select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $label ) . '">';
				foreach ( $field['options'] as $opt ) {
					$control .= '<option value="' . esc_attr( $opt ) . '"' . selected( $value, $opt, false ) . '>' . esc_html( $opts[ $opt ] ?? $opt ) . '</option>';
				}
				$control .= '</select>';
				break;
			case 'color':
				$control = \Perxel_UI::color(
					array(
						'name'  => $name,
						'value' => $value,
						'label' => $label,
					)
				);
				break;
			case 'logins':
				$control = '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( implode( ', ', (array) $value ) ) . '" aria-label="' . esc_attr( $label ) . '" />';
				break;
			case 'datetime':
				$control = '<input type="datetime-local" name="' . esc_attr( $name ) . '" value="' . esc_attr( str_replace( ' ', 'T', (string) $value ) ) . '" aria-label="' . esc_attr( $label ) . '" />';
				break;
			default:
				$step    = 'int' === $field['type'] ? 1 : ( ( $field['max'] - $field['min'] ) > 10 ? 0.5 : 0.01 );
				$control = '<input type="number" class="small-text" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" min="' . esc_attr( (string) $field['min'] ) . '" max="' . esc_attr( (string) $field['max'] ) . '" step="' . esc_attr( (string) $step ) . '" aria-label="' . esc_attr( $label ) . '" />';
		}

		return array(
			'label'   => $label,
			'sub'     => esc_html( $help ),
			'content' => $control,
		);
	}

	/**
	 * Pages, posts and the front page for the "chosen pages" list.
	 *
	 * @return array<int, string>
	 */
	public static function page_choices() {
		$out = array( Targeting::FRONT => __( '— Front page —', 'perxel-falling-effects' ) );
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}
			$ids = get_posts(
				array(
					'post_type'      => $type->name,
					'post_status'    => 'publish',
					'posts_per_page' => 100,
					'orderby'        => 'title',
					'order'          => 'ASC',
					'fields'         => 'ids',
				)
			);
			foreach ( $ids as $id ) {
				$out[ $id ] = $type->labels->singular_name . ': ' . get_the_title( $id );
			}
		}
		// Keep chosen ids that fell outside the first 100 of their type.
		foreach ( Settings::get( 'pages' ) as $id ) {
			if ( ! isset( $out[ $id ] ) && get_post( $id ) ) {
				$out[ $id ] = get_the_title( $id );
			}
		}
		return $out;
	}

	/*
	---------------------------------------------------------------------
	 * Screen render callbacks
	 * ------------------------------------------------------------------- */

	public function render_settings() {
		$flash = isset( $_GET['pxfe-msg'] ) ? sanitize_key( wp_unslash( $_GET['pxfe-msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flash flag set by our own redirect.
		$vars  = array(
			'settings' => Settings::all(),
			'flash'    => $flash,
		);

		$save = get_submit_button(
			__( 'Save settings', 'perxel-falling-effects' ),
			'primary',
			'pxfe-save',
			false,
			array( 'form' => 'pxfe-settings-form' )
		);

		$this->screen(
			self::PAGE_SETTINGS,
			__( 'Settings', 'perxel-falling-effects' ),
			'settings',
			$vars,
			array( 'actions' => $save )
		);
	}

	public function render_ui() {
		if ( ! self::can_see_showcase() || ! $this->ui_ready() ) {
			return;
		}
		\Perxel_UI_Layout::open( $this->layout_args( self::PAGE_UI, 'Perxel UI' ) );
		\Perxel_UI_Showcase::body();
		\Perxel_UI_Layout::close();
	}

	/*
	---------------------------------------------------------------------
	 * Handlers
	 * ------------------------------------------------------------------- */

	/**
	 * @param string $action Nonce action.
	 */
	protected function guard( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'perxel-falling-effects' ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * @param string $msg Flash key.
	 */
	protected function back( $msg ) {
		wp_safe_redirect( self::url( array( 'pxfe-msg' => $msg ) ) );
		exit;
	}

	/**
	 * Turn the form's POST into settings: checkboxes that are missing are off,
	 * colours and images come as parallel lists.
	 *
	 * @param array $post   Unslashed $_POST['pxfe'].
	 * @param array $before Current settings.
	 * @return array
	 */
	public static function from_form( array $post, array $before ) {
		$out = $before;
		// The settings screen owns only some settings (the rest live in the
		// admin bar and the fine-tuning panel): touch only the fields it lists.
		$own = isset( $post['_fields'] ) ? array_filter( array_map( 'trim', explode( ',', (string) $post['_fields'] ) ) ) : array_keys( Settings::schema() );
		$has = static function ( $key ) use ( $own ) {
			return in_array( $key, $own, true );
		};
		foreach ( Settings::schema() as $key => $field ) {
			if ( ! $has( $key ) ) {
				continue;
			}
			if ( 'bool' === $field['type'] ) {
				$out[ $key ] = ! empty( $post[ $key ] );
			} elseif ( isset( $post[ $key ] ) && ! in_array( $field['type'], array( 'colors', 'images', 'ids' ), true ) ) {
				$out[ $key ] = $post[ $key ];
			}
		}
		if ( $has( 'repeat' ) && isset( $post['repeat'] ) ) {
			$out['yearly'] = 'yearly' === $post['repeat'];
			$out['tet']    = 'tet' === $post['repeat'];
		}
		if ( $has( 'pages' ) ) {
			$out['pages'] = isset( $post['pages'] ) ? (array) $post['pages'] : array();
		}

		$colors = array();
		foreach ( (array) ( $post['colors_c'] ?? array() ) as $i => $c ) {
			if ( '' !== trim( (string) $c ) ) {
				$colors[] = array(
					'c' => $c,
					'w' => $post['colors_w'][ $i ] ?? 1,
				);
			}
		}
		if ( $colors ) {
			$out['colors'] = $colors;
		}

		if ( ! $has( 'images' ) ) {
			return isset( $post['preset'] ) && $post['preset'] !== $before['preset'] ? Settings::with_preset( Settings::sanitize( $out ), (string) $post['preset'] ) : Settings::sanitize( $out );
		}
		$ids     = wp_parse_id_list( $post['images'] ?? '' );
		$weights = array_map( 'trim', explode( ',', (string) ( $post['images_w'] ?? '' ) ) );
		$images  = array();
		foreach ( $ids as $i => $id ) {
			$images[] = array(
				'id' => $id,
				'w'  => isset( $weights[ $i ] ) && is_numeric( $weights[ $i ] ) ? (float) $weights[ $i ] : 1,
			);
		}
		$out['images'] = $images;

		// A changed preset loads its base look.
		if ( isset( $post['preset'] ) && $post['preset'] !== $before['preset'] ) {
			return Settings::with_preset( Settings::sanitize( $out ), (string) $post['preset'] );
		}
		return Settings::sanitize( $out );
	}

	public function handle_save_settings() {
		$this->guard( 'pxfe_save_settings' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in guard(); sanitised in Settings::sanitize().
		$raw = isset( $_POST['pxfe'] ) && is_array( $_POST['pxfe'] ) ? map_deep( wp_unslash( $_POST['pxfe'] ), 'sanitize_text_field' ) : array();
		update_option( PXFE_OPTION_KEY, self::from_form( $raw, Settings::all() ) );
		Rest::purge_caches();
		$this->back( 'saved' );
	}

	public function handle_generate() {
		$this->guard( 'pxfe_generate' );
		update_option( PXFE_OPTION_KEY, Settings::generate( Settings::all() ) );
		Rest::purge_caches();
		$this->back( 'generated' );
	}

	public function handle_import() {
		$this->guard( 'pxfe_import' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in guard(); decoded and sanitised below.
		$json = isset( $_POST['pxfe_json'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pxfe_json'] ) ) : '';
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) ) {
			$this->back( 'import-failed' );
		}
		update_option( PXFE_OPTION_KEY, Settings::sanitize( array_merge( Settings::all(), $data ) ) );
		Rest::purge_caches();
		$this->back( 'imported' );
	}

	public function handle_reset_settings() {
		$this->guard( 'pxfe_reset_settings' );
		Settings::reset();
		$this->back( 'reset' );
	}
}
