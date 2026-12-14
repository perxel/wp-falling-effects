<?php
/**
 * Settings screen.
 *
 * @package Perxel_Falling_Effects
 *
 * @var array  $settings Settings::all().
 * @var string $flash    Flash message key from the last redirect.
 */

use Perxel_Falling_Effects\Admin;
use Perxel_Falling_Effects\Schedule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pxfe_messages = array(
	'saved'         => array( 'success', __( 'Settings saved.', 'perxel-falling-effects' ) ),
	'generated'     => array( 'success', __( 'New look generated and saved. Open the live tuner to see it.', 'perxel-falling-effects' ) ),
	'imported'      => array( 'success', __( 'Settings imported.', 'perxel-falling-effects' ) ),
	'import-failed' => array( 'error', __( 'That is not valid settings JSON. Nothing was changed.', 'perxel-falling-effects' ) ),
	'reset'         => array( 'success', __( 'Settings reset to defaults.', 'perxel-falling-effects' ) ),
);
if ( isset( $pxfe_messages[ $flash ] ) ) {
	Admin::kit( \Perxel_UI::notice( $pxfe_messages[ $flash ][0], esc_html( $pxfe_messages[ $flash ][1] ), array( 'dismissible' => true ) ) );
}

// Status.
$pxfe_status  = Schedule::status( $settings );
$pxfe_fmt     = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
$pxfe_when    = static function ( $ts ) use ( $pxfe_fmt ) {
	return null === $ts ? '' : wp_date( $pxfe_fmt, $ts );
};
$pxfe_options = Admin::option_labels();
if ( ! $settings['enabled'] ) {
	$pxfe_state = array( 'muted', __( 'Off', 'perxel-falling-effects' ), __( 'The effect is turned off.', 'perxel-falling-effects' ) );
} elseif ( 'active' === $pxfe_status['state'] ) {
	/* translators: %s: end date and time. */
	$pxfe_state = array( 'good', __( 'Active now', 'perxel-falling-effects' ), null === $pxfe_status['end'] ? __( 'No end date.', 'perxel-falling-effects' ) : sprintf( __( 'Until %s.', 'perxel-falling-effects' ), $pxfe_when( $pxfe_status['end'] ) ) );
} elseif ( 'scheduled' === $pxfe_status['state'] ) {
	/* translators: %s: start date and time. */
	$pxfe_state = array( 'warn', __( 'Scheduled', 'perxel-falling-effects' ), sprintf( __( 'Starts %s.', 'perxel-falling-effects' ), $pxfe_when( $pxfe_status['start'] ) ) );
} else {
	$pxfe_state = array( 'muted', __( 'Ended', 'perxel-falling-effects' ), __( 'The date window is over. Set new dates below.', 'perxel-falling-effects' ) );
}
$pxfe_audience = 'everyone' === $settings['audience']
	? __( 'Everyone sees it.', 'perxel-falling-effects' )
	: ( 'admins' === $settings['audience'] ? __( 'Preview: only administrators see it.', 'perxel-falling-effects' ) : ( 'users' === $settings['audience']
		/* translators: %s: comma-separated usernames. */
		? sprintf( __( 'Preview: only these users see it: %s.', 'perxel-falling-effects' ), implode( ', ', $settings['audience_users'] ) )
		: __( 'Preview: only logged-in users see it.', 'perxel-falling-effects' ) ) );
$pxfe_tune_url = add_query_arg( 'pxfe-tune', '1', 'only' === $settings['where'] && $settings['pages'] && $settings['pages'][0] ? get_permalink( $settings['pages'][0] ) : home_url( '/' ) );
$pxfe_gen_form = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">'
	. '<input type="hidden" name="action" value="pxfe_generate" />'
	. wp_nonce_field( 'pxfe_generate', '_wpnonce', true, false )
	. '<button type="submit" class="button">' . esc_html__( 'Generate new look', 'perxel-falling-effects' ) . '</button></form> '
	. '<a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( $pxfe_tune_url ) . '">' . esc_html__( 'Open live tuner', 'perxel-falling-effects' ) . '</a>';

Admin::kit(
	\Perxel_UI::rows(
		array(
			array(
				'title'        => __( 'Status', 'perxel-falling-effects' ),
				'title_action' => $pxfe_gen_form,
				'rows'         => array(
					array(
						'icon'    => $pxfe_state[0],
						'label'   => $pxfe_state[1],
						'sub'     => esc_html( $pxfe_state[2] ),
						'content' => esc_html( $pxfe_options['preset'][ $settings['preset'] ] ),
					),
					array(
						'label'   => __( 'Where', 'perxel-falling-effects' ),
						'sub'     => esc_html( $pxfe_audience ),
						'content' => esc_html( $pxfe_options['where'][ $settings['where'] ] ),
						'tone'    => 'everyone' === $settings['audience'] ? '' : 'warn',
					),
				),
			),
		)
	)
);

// Colours: up to 4 pickers with weights.
$pxfe_colors = '';
for ( $pxfe_i = 0; $pxfe_i < 4; $pxfe_i++ ) {
	$pxfe_c       = $settings['colors'][ $pxfe_i ] ?? array(
		'c' => '',
		'w' => 1,
	);
	$pxfe_colors .= '<span class="pxfe-color">' . \Perxel_UI::color(
		array(
			'name'  => 'pxfe[colors_c][' . $pxfe_i . ']',
			'value' => $pxfe_c['c'],
			/* translators: %d: colour number. */
			'label' => sprintf( __( 'Colour %d', 'perxel-falling-effects' ), $pxfe_i + 1 ),
		)
	) . '<input type="number" class="small-text" min="0" max="10" step="0.5" name="pxfe[colors_w][' . $pxfe_i . ']" value="' . esc_attr( (string) $pxfe_c['w'] ) . '" aria-label="' . esc_attr__( 'Weight', 'perxel-falling-effects' ) . '" /></span>';
}

// Chosen pages: a filterable multi-select.
$pxfe_pages = '<span class="pxfe-pages"><input type="search" class="pxfe-pages__filter" placeholder="' . esc_attr__( 'Filter…', 'perxel-falling-effects' ) . '" aria-label="' . esc_attr__( 'Filter pages', 'perxel-falling-effects' ) . '" />'
	. '<select multiple size="8" name="pxfe[pages][]" aria-label="' . esc_attr__( 'Chosen pages', 'perxel-falling-effects' ) . '">';
foreach ( Admin::page_choices() as $pxfe_id => $pxfe_title ) {
	$pxfe_pages .= '<option value="' . esc_attr( (string) $pxfe_id ) . '"' . ( in_array( (int) $pxfe_id, $settings['pages'], true ) ? ' selected' : '' ) . '>' . esc_html( $pxfe_title ) . '</option>';
}
$pxfe_pages .= '</select></span>';

$pxfe_row  = static function ( $key ) use ( $settings ) {
	return Admin::row( $key, $settings );
};
$pxfe_lbl  = Admin::labels();
$pxfe_imgs = wp_list_pluck( $settings['images'], 'id' );
?>
<form id="pxfe-settings-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-pxui-dirty-guard>
	<input type="hidden" name="action" value="pxfe_save_settings" />
	<?php wp_nonce_field( 'pxfe_save_settings' ); ?>

	<?php
	Admin::kit(
		\Perxel_UI::rows(
			array(
				array(
					'title' => __( 'Effect', 'perxel-falling-effects' ),
					'rows'  => array(
						$pxfe_row( 'enabled' ),
						$pxfe_row( 'preset' ),
						$pxfe_row( 'seed' ),
						array(
							'label'   => $pxfe_lbl['images'][0],
							'sub'     => esc_html( $pxfe_lbl['images'][1] ),
							'content' => \Perxel_UI::media(
								array(
									'name'     => 'pxfe[images]',
									'value'    => $pxfe_imgs,
									'type'     => 'image',
									'multiple' => true,
									'label'    => __( 'Add images', 'perxel-falling-effects' ),
								)
							),
						),
						array(
							'label'   => $pxfe_lbl['images_w'][0],
							'sub'     => esc_html( $pxfe_lbl['images_w'][1] ),
							'content' => '<input type="text" name="pxfe[images_w]" value="' . esc_attr( implode( ', ', wp_list_pluck( $settings['images'], 'w' ) ) ) . '" aria-label="' . esc_attr( $pxfe_lbl['images_w'][0] ) . '" />',
						),
					),
				),
				array(
					'title' => __( 'Look', 'perxel-falling-effects' ),
					'note'  => esc_html__( 'Easier live: open the tuner and watch every change on your own page.', 'perxel-falling-effects' ),
					'rows'  => array(
						array(
							'label'   => $pxfe_lbl['colors'][0],
							'sub'     => esc_html( $pxfe_lbl['colors'][1] ),
							'content' => $pxfe_colors,
						),
						$pxfe_row( 'edge_color' ),
						$pxfe_row( 'edge' ),
						$pxfe_row( 'crystals' ),
						$pxfe_row( 'size_min' ),
						$pxfe_row( 'size_max' ),
						$pxfe_row( 'opacity_min' ),
						$pxfe_row( 'opacity_max' ),
						$pxfe_row( 'depth' ),
						$pxfe_row( 'soft_near' ),
					),
				),
				array(
					'title' => __( 'Motion', 'perxel-falling-effects' ),
					'rows'  => array_map( $pxfe_row, array( 'density', 'max_count', 'speed', 'wind', 'gusts', 'sway', 'sway_freq', 'tumble', 'tumble_speed', 'spin' ) ),
				),
				array(
					'title' => __( 'When', 'perxel-falling-effects' ),
					/* translators: %s: timezone name. */
					'note'  => esc_html( sprintf( __( 'Times are in the site\'s timezone (%s).', 'perxel-falling-effects' ), wp_timezone_string() ) ),
					'rows'  => array_map( $pxfe_row, array( 'start', 'end', 'yearly', 'tet', 'tet_before', 'tet_after' ) ),
				),
				array(
					'title' => __( 'Where', 'perxel-falling-effects' ),
					'rows'  => array(
						$pxfe_row( 'where' ),
						array(
							'label'   => $pxfe_lbl['pages'][0],
							'sub'     => esc_html( $pxfe_lbl['pages'][1] ),
							'content' => $pxfe_pages,
						),
						$pxfe_row( 'audience' ),
						$pxfe_row( 'audience_users' ),
						$pxfe_row( 'hide_phones' ),
						$pxfe_row( 'phone_density' ),
					),
				),
				array(
					'title' => __( 'Scene and performance', 'perxel-falling-effects' ),
					'rows'  => array_map( $pxfe_row, array( 'z_index', 'interaction', 'radius', 'dpr_cap', 'reduced_motion', 'auto_lower' ) ),
				),
				array(
					'title' => __( 'Visitor button', 'perxel-falling-effects' ),
					'rows'  => array_map( $pxfe_row, array( 'toggle', 'toggle_corner' ) ),
				),
			)
		)
	);
	?>
</form>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="pxfe_import" />
	<?php wp_nonce_field( 'pxfe_import' ); ?>
	<?php
	Admin::kit(
		\Perxel_UI::rows(
			array(
				array(
					'title' => __( 'Export / import', 'perxel-falling-effects' ),
					'rows'  => array(
						array(
							'label'   => __( 'Export', 'perxel-falling-effects' ),
							'sub'     => esc_html__( 'Copy this to move the look to another site.', 'perxel-falling-effects' ),
							'content' => '<textarea readonly rows="4" cols="40" class="code" aria-label="' . esc_attr__( 'Settings JSON', 'perxel-falling-effects' ) . '">' . esc_textarea( (string) wp_json_encode( $settings ) ) . '</textarea>',
						),
						array(
							'label'   => __( 'Import', 'perxel-falling-effects' ),
							'sub'     => esc_html__( 'Paste settings JSON and import. Missing keys keep their value.', 'perxel-falling-effects' ),
							'content' => '<textarea name="pxfe_json" rows="4" cols="40" class="code" aria-label="' . esc_attr__( 'Settings JSON to import', 'perxel-falling-effects' ) . '"></textarea> <button type="submit" class="button">' . esc_html__( 'Import', 'perxel-falling-effects' ) . '</button>',
						),
					),
				),
			)
		)
	);
	?>
</form>

<?php
$pxfe_reset_url = wp_nonce_url(
	add_query_arg( array( 'action' => 'pxfe_reset_settings' ), admin_url( 'admin-post.php' ) ),
	'pxfe_reset_settings'
);
Admin::kit(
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
