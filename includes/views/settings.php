<?php
/**
 * Settings screen.
 *
 * @package Perxel_Falling_Effects
 *
 * @var array $settings  Settings::all().
 * @var bool  $updated   Whether the form just saved.
 * @var bool  $was_reset Whether settings were just reset.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( $updated ) {
	\Perxel_Falling_Effects\Admin::kit( \Perxel_UI::notice( 'success', esc_html__( 'Settings saved.', 'perxel-falling-effects' ), array( 'dismissible' => true ) ) );
} elseif ( $was_reset ) {
	\Perxel_Falling_Effects\Admin::kit( \Perxel_UI::notice( 'success', esc_html__( 'Settings reset to defaults.', 'perxel-falling-effects' ), array( 'dismissible' => true ) ) );
}

$pxfe_reset_url = wp_nonce_url(
	add_query_arg( array( 'action' => 'pxfe_reset_settings' ), admin_url( 'admin-post.php' ) ),
	'pxfe_reset_settings'
);
?>
<form id="pxfe-settings-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-pxui-dirty-guard>
	<input type="hidden" name="action" value="pxfe_save_settings" />
	<?php wp_nonce_field( 'pxfe_save_settings' ); ?>

	<?php
	\Perxel_Falling_Effects\Admin::kit(
		\Perxel_UI::rows(
			array(
				array(
					'title' => __( 'General', 'perxel-falling-effects' ),
					'rows'  => array(
						array(
							'label'   => __( 'Enabled', 'perxel-falling-effects' ),
							'sub'     => esc_html__( 'Turn the plugin on or off without deactivating it.', 'perxel-falling-effects' ),
							'content' => \Perxel_UI::toggle(
								array(
									'name'    => 'enabled',
									'checked' => (bool) $settings['enabled'],
									'label'   => __( 'Enabled', 'perxel-falling-effects' ),
								)
							),
						),
						array(
							'label'   => __( 'API key', 'perxel-falling-effects' ),
							'sub'     => esc_html__( 'Example text field. Replace with the settings your plugin needs.', 'perxel-falling-effects' ),
							'content' => '<input type="password" name="api_key" autocomplete="off" value="' . esc_attr( $settings['api_key'] ) . '" />',
						),
					),
				),
			)
		)
	);
	?>
</form>

<?php
\Perxel_Falling_Effects\Admin::kit(
	\Perxel_UI::rows(
		array(
			array(
				'title'  => __( 'Danger zone', 'perxel-falling-effects' ),
				'danger' => true,
				'rows'   => array(
					array(
						'label'   => __( 'Reset settings', 'perxel-falling-effects' ),
						'sub'     => esc_html__( 'Restore every setting on this screen to its default.', 'perxel-falling-effects' ),
						'content' => '<a class="button" href="' . esc_url( $pxfe_reset_url ) . '">' . esc_html__( 'Reset', 'perxel-falling-effects' ) . '</a>',
					),
				),
			),
		)
	)
);
