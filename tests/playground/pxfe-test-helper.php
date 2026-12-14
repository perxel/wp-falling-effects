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
		if ( isset( $q['pxfe_test_front'] ) ) {
			$found = get_page_by_title( 'Winter at the studio', OBJECT, 'page' );
			$html  = '<!-- wp:cover {"gradient":"pxfe","customGradient":"linear-gradient(135deg,#0b2a3f 0%,#1d4e6b 55%,#6b8fa3 100%)","minHeight":70,"minHeightUnit":"vh","align":"full"} --><div class="wp-block-cover alignfull" style="min-height:70vh"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim has-background-gradient" style="background:linear-gradient(135deg,#0b2a3f 0%,#1d4e6b 55%,#6b8fa3 100%)"></span><div class="wp-block-cover__inner-container"><!-- wp:heading {"level":1,"style":{"color":{"text":"#ffffff"}}} --><h1 class="wp-block-heading has-text-color" style="color:#ffffff">Winter at the studio</h1><!-- /wp:heading --><!-- wp:paragraph {"style":{"color":{"text":"#e6eef3"}}} --><p class="has-text-color" style="color:#e6eef3">Opening hours over the holidays, and what we are making next.</p><!-- /wp:paragraph --></div></div><!-- /wp:cover --><!-- wp:paragraph --><p>We close from 24 December and open again on 2 January. Orders placed in between ship on the first working day.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Thank you for a good year.</p><!-- /wp:paragraph -->';
			$id    = $found ? $found->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Winter at the studio', 'post_content' => $html ) );
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
			wp_send_json( array( 'id' => $id ) );
		}
		if ( isset( $q['pxfe_test_media'] ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$file = WP_PLUGIN_DIR . '/perxel-falling-effects/tests/fixtures/' . basename( $q['pxfe_test_media'] );
			$up   = wp_upload_bits( basename( $file ), null, file_get_contents( $file ) );
			$id   = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => basename( $file ), 'post_status' => 'inherit' ), $up['file'] );
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
			wp_send_json( array( 'id' => $id ) );
		}
		if ( isset( $q['pxfe_test_uninstall'] ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'perxel-falling-effects/perxel-falling-effects.php' );
			include WP_PLUGIN_DIR . '/perxel-falling-effects/uninstall.php';
			wp_send_json( array( 'option' => get_option( 'pxfe_settings', null ) ) );
		}
	},
	0
);
