<?php
/**
 * Uninstall cleanup. Runs only when the plugin is deleted from the Plugins
 * screen: removes the one settings option. Nothing else is stored.
 *
 * @package Perxel_Falling_Effects
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'pxfe_settings' );
