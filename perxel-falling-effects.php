<?php
/**
 * Plugin Name:       Perxel Falling Effects
 * Plugin URI:        https://github.com/perxel/wp-falling-effects
 * Description:        Lightweight WebGL snow, petals and any falling object, with a live on-page tuner and a look of your own.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Perxel
 * Author URI:        https://perxel.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       perxel-falling-effects
 *
 * @package Perxel_Falling_Effects
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PXFE_VERSION', '1.1.0' );
define( 'PXFE_FILE', __FILE__ );
define( 'PXFE_DIR', __DIR__ );
define( 'PXFE_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'PXFE_OPTION_KEY', 'pxfe_settings' );

/**
 * Human-readable product name. A brand name, deliberately not translated.
 */
define( 'PXFE_NAME', 'Perxel Falling Effects' );

/**
 * PSR-4-ish autoloader for Perxel_Falling_Effects\* -> includes/*.php. The namespace
 * root matches the slug (perxel-falling-effects -> Perxel_Falling_Effects) so WordPress Plugin
 * Check accepts it as the plugin prefix with no suppression.
 */
spl_autoload_register(
	static function ( $class_name ) {
		if ( strpos( $class_name, 'Perxel_Falling_Effects\\' ) !== 0 ) {
			return;
		}

		$relative = substr( $class_name, strlen( 'Perxel_Falling_Effects\\' ) );
		$path     = PXFE_DIR . '/includes/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $path ) ) {
			require $path;
		}
	}
);

/**
 * Shared Perxel admin-UI kit. Standalone, versioned independently of this
 * plugin (github.com/perxel/wp-plugin-ui); vendored into vendor/perxel-ui/ via
 * bin/update-ui.sh. Overwriting it can never change plugin behaviour - the
 * loader keeps the highest registered version across active plugins and a
 * second copy is inert. We host the kit's component showcase as a hidden
 * maintainer-only screen, so suppress its own Tools page.
 */
if ( ! defined( 'PERXEL_UI_SHOWCASE_HOSTED' ) ) {
	define( 'PERXEL_UI_SHOWCASE_HOSTED', true );
}

if ( is_readable( PXFE_DIR . '/vendor/perxel-ui/loader.php' ) ) {
	require_once PXFE_DIR . '/vendor/perxel-ui/loader.php';
	Perxel_UI_Loader::register( '0.24.0', PXFE_DIR . '/vendor/perxel-ui', PXFE_URL . '/vendor/perxel-ui' );
}

register_activation_hook( __FILE__, array( 'Perxel_Falling_Effects\Plugin', 'activate' ) );

add_action(
	'plugins_loaded',
	static function () {
		// Translations for a wordpress.org-hosted plugin load automatically since
		// WP 4.6 - no load_plugin_textdomain() call needed. JS strings are wired
		// per-screen with wp_set_script_translations() (see Admin::assets).
		Perxel_Falling_Effects\Plugin::instance()->boot();
	}
);
