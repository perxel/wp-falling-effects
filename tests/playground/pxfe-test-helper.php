<?php
/**
 * Test-only mu-plugin for tests/smoke.mjs, mounted into WordPress Playground.
 * Never shipped (.distignore drops /tests). Lets the smoke test set the
 * option, log in as a role, and run uninstall.php without deleting files.
 *
 * @package Perxel_Falling_Effects
 */

add_action(
	'init',
	static function () {
		$q = wp_unslash( $_GET );
		if ( isset( $q['pxfe_test_set'] ) ) {
			update_option( 'pxfe_settings', json_decode( $q['pxfe_test_set'], true ) );
			wp_send_json( get_option( 'pxfe_settings' ) );
		}
		if ( isset( $q['pxfe_test_get'] ) ) {
			wp_send_json( get_option( 'pxfe_settings', null ) );
		}
		if ( isset( $q['pxfe_test_activate'] ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
			$r = activate_plugin( 'perxel-falling-effects/perxel-falling-effects.php' );
			wp_send_json( array( 'ok' => ! is_wp_error( $r ) ) );
		}
		if ( isset( $q['pxfe_test_login'] ) ) {
			$role  = sanitize_key( $q['pxfe_test_login'] );
			$login = 'smoke_' . $role;
			$user  = get_user_by( 'login', $login );
			if ( ! $user ) {
				$id   = wp_insert_user( array( 'user_login' => $login, 'user_pass' => wp_generate_password(), 'role' => $role, 'user_email' => $login . '@example.test' ) );
				$user = get_user_by( 'id', $id );
			}
			wp_set_auth_cookie( $user->ID );
			wp_send_json( array( 'ok' => true, 'id' => $user->ID ) );
		}
		if ( isset( $q['pxfe_test_logout'] ) ) {
			wp_clear_auth_cookie();
			wp_send_json( array( 'ok' => true ) );
		}
		if ( isset( $q['pxfe_test_page'] ) ) {
			$title = sanitize_text_field( $q['pxfe_test_page'] );
			$found = get_page_by_title( $title, OBJECT, 'page' );
			$id    = $found ? $found->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => '<p>Test page.</p>' ) );
			wp_send_json( array( 'id' => $id, 'url' => get_permalink( $id ) ) );
		}
		if ( isset( $q['pxfe_test_uninstall'] ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'perxel-falling-effects/perxel-falling-effects.php' );
			include WP_PLUGIN_DIR . '/perxel-falling-effects/uninstall.php';
			wp_send_json( array( 'option' => get_option( 'pxfe_settings', null ) ) );
		}
	},
	0
);
