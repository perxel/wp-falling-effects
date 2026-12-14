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

// Status. Every setting lives in one place: the effect, cursor, audience, end
// date and the on/off switches in the admin bar's ❄ menu; the look and motion
// in the fine-tuning panel; the rest on this page. Here the first two are only
// summarised, with a way to get to them.
$pxfe_status  = Schedule::status( $settings );
$pxfe_fmt     = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
$pxfe_when    = static function ( $ts ) use ( $pxfe_fmt ) {
	return null === $ts ? '' : wp_date( $pxfe_fmt, $ts );
};
$pxfe_options = Admin::option_labels();
if ( ! $settings['enabled'] ) {
	$pxfe_state = array( 'muted', __( 'Paused', 'perxel-falling-effects' ), __( 'Nobody sees it until you untick "Pause the effect".', 'perxel-falling-effects' ) );
} elseif ( 'active' === $pxfe_status['state'] ) {
	/* translators: %s: end date and time. */
	$pxfe_state = array( 'good', __( 'Active now', 'perxel-falling-effects' ), null === $pxfe_status['end'] ? __( 'No end date.', 'perxel-falling-effects' ) : sprintf( __( 'Until %s.', 'perxel-falling-effects' ), $pxfe_when( $pxfe_status['end'] ) ) );
} elseif ( 'scheduled' === $pxfe_status['state'] ) {
	/* translators: %s: start date and time. */
	$pxfe_state = array( 'warn', __( 'Scheduled', 'perxel-falling-effects' ), sprintf( __( 'Starts %s.', 'perxel-falling-effects' ), $pxfe_when( $pxfe_status['start'] ) ) );
} else {
	$pxfe_state = array( 'muted', __( 'Ended', 'perxel-falling-effects' ), __( 'Its dates are over. Set a new end date in the admin bar, or new dates below.', 'perxel-falling-effects' ) );
}
if ( 'users' === $settings['audience'] ) {
	/* translators: %s: comma-separated usernames. */
	$pxfe_who = $settings['audience_users'] ? sprintf( __( 'only %s', 'perxel-falling-effects' ), implode( ', ', $settings['audience_users'] ) ) : __( 'nobody (no user chosen)', 'perxel-falling-effects' );
} else {
	$pxfe_who = array(
		'everyone'  => __( 'everyone (public)', 'perxel-falling-effects' ),
		'logged-in' => __( 'all logged-in users', 'perxel-falling-effects' ),
		'admins'    => __( 'all admins', 'perxel-falling-effects' ),
	)[ $settings['audience'] ] ?? $settings['audience'];
}
$pxfe_onoff   = static function ( $on ) {
	return $on ? __( 'on', 'perxel-falling-effects' ) : __( 'off', 'perxel-falling-effects' );
};
$pxfe_preset  = preg_replace( '/\s*\(.*\)$/u', '', $pxfe_options['preset'][ $settings['preset'] ] ?? $settings['preset'] );
$pxfe_home    = 'only' === $settings['where'] && $settings['pages'] && $settings['pages'][0] ? get_permalink( $settings['pages'][0] ) : home_url( '/' );
$pxfe_open    = '<a class="button" target="_blank" rel="noopener" href="' . esc_url( $pxfe_home ) . '">' . esc_html__( 'Open the site', 'perxel-falling-effects' ) . '</a>';
$pxfe_tune    = '<a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( add_query_arg( 'pxfe-tune', '1', $pxfe_home ) ) . '">' . esc_html__( 'Open fine-tuning panel', 'perxel-falling-effects' ) . '</a>';
$pxfe_colours = implode( ', ', wp_list_pluck( $settings['colors'], 'c' ) );
$pxfe_look    = sprintf(
	/* translators: 1: colours, 2: density, 3: smallest size, 4: largest size, 5: fall speed, 6: wind. */
	__( 'Colour %1$s · density %2$s · size %3$s–%4$s px · speed %5$s · wind %6$s', 'perxel-falling-effects' ),
	$pxfe_colours,
	$settings['density'],
	$settings['size_min'],
	$settings['size_max'],
	$settings['speed'],
	$settings['wind']
);

Admin::kit(
	\Perxel_UI::rows(
		array(
			array(
				'title'        => __( 'Now', 'perxel-falling-effects' ),
				'title_action' => $pxfe_open,
				'rows'         => array(
					array(
						'icon'    => $pxfe_state[0],
						'label'   => $pxfe_state[1],
						'sub'     => esc_html( $pxfe_state[2] ),
						'content' => esc_html( $pxfe_preset ),
					),
					array(
						'label'   => __( 'Set in the admin bar', 'perxel-falling-effects' ),
						'sub'     => esc_html__( 'Open any page of the site and use the ❄ menu at the top: effect, cursor, who sees it, when it turns off, settle, pause and hide on phones.', 'perxel-falling-effects' ),
						'content' => esc_html(
							sprintf(
								/* translators: 1: cursor mode, 2: who sees it, 3: settle on/off, 4: hide on phones on/off. */
								__( 'Cursor: %1$s · seen by %2$s · settle %3$s · phones %4$s', 'perxel-falling-effects' ),
								$pxfe_options['interaction'][ $settings['interaction'] ] ?? $settings['interaction'],
								$pxfe_who,
								$pxfe_onoff( $settings['settle'] ),
								$settings['hide_phones'] ? __( 'hidden', 'perxel-falling-effects' ) : __( 'shown', 'perxel-falling-effects' )
							)
						),
					),
				),
			),
			array(
				'title'        => __( 'Look and motion', 'perxel-falling-effects' ),
				'title_action' => $pxfe_tune,
				'rows'         => array(
					array(
						'label'   => __( 'Set in the fine-tuning panel', 'perxel-falling-effects' ),
						'sub'     => esc_html__( 'Colour, amount, size, speed, wind, outline and the finer numbers, changed while you watch them on the page. Its Save stores them.', 'perxel-falling-effects' ),
						'content' => esc_html( $pxfe_look ),
					),
				),
			),
		)
	)
);

// Chosen pages: a filterable multi-select.
$pxfe_pages = '<span class="pxfe-pages"><input type="search" class="pxfe-pages__filter" placeholder="' . esc_attr__( 'Filter…', 'perxel-falling-effects' ) . '" aria-label="' . esc_attr__( 'Filter pages', 'perxel-falling-effects' ) . '" />'
	. '<select multiple size="8" name="pxfe[pages][]" aria-label="' . esc_attr__( 'Chosen pages', 'perxel-falling-effects' ) . '">';
foreach ( Admin::page_choices() as $pxfe_id => $pxfe_title ) {
	$pxfe_pages .= '<option value="' . esc_attr( (string) $pxfe_id ) . '"' . ( in_array( (int) $pxfe_id, $settings['pages'], true ) ? ' selected' : '' ) . '>' . esc_html( $pxfe_title ) . '</option>';
}
$pxfe_pages .= '</select></span>';

// Repeat: once, every year or the Tết dates (two settings, one choice).
$pxfe_repeat_now = $settings['tet'] ? 'tet' : ( $settings['yearly'] ? 'yearly' : 'once' );
$pxfe_repeat     = '<select name="pxfe[repeat]" class="pxfe-repeat" aria-label="' . esc_attr__( 'Repeat', 'perxel-falling-effects' ) . '">';
foreach (
	array(
		'once'   => __( 'Once (these dates)', 'perxel-falling-effects' ),
		'yearly' => __( 'Every year (same dates)', 'perxel-falling-effects' ),
		'tet'    => __( 'Every Tết (lunar new year dates)', 'perxel-falling-effects' ),
	) as $pxfe_k => $pxfe_v
) {
	$pxfe_repeat .= '<option value="' . esc_attr( $pxfe_k ) . '"' . selected( $pxfe_repeat_now, $pxfe_k, false ) . '>' . esc_html( $pxfe_v ) . '</option>';
}
$pxfe_repeat .= '</select>';

$pxfe_row  = static function ( $key ) use ( $settings ) {
	return Admin::row( $key, $settings );
};
$pxfe_lbl  = Admin::labels();
$pxfe_imgs = wp_list_pluck( $settings['images'], 'id' );
$pxfe_only = static function ( array $row, $marker ) {
	$row['sub'] = ( $row['sub'] ?? '' ) . '<span class="' . esc_attr( $marker ) . '"></span>';
	return $row;
};
// The fields this form owns; saving touches only these.
$pxfe_fields = 'start,repeat,tet_before,tet_after,where,pages,images,images_w,phone_density,reduced_motion,toggle,toggle_corner,z_index,dpr_cap,auto_lower';
$pxfe_tech   = \Perxel_UI::rows( array_map( $pxfe_row, array( 'z_index', 'dpr_cap', 'auto_lower' ) ) );
?>
<form id="pxfe-settings-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-pxui-dirty-guard>
	<input type="hidden" name="action" value="pxfe_save_settings" />
	<input type="hidden" name="pxfe[_fields]" value="<?php echo esc_attr( $pxfe_fields ); ?>" />
	<?php wp_nonce_field( 'pxfe_save_settings' ); ?>

	<?php
	Admin::kit(
		\Perxel_UI::rows(
			array(
				array(
					'title' => __( 'When', 'perxel-falling-effects' ),
					/* translators: %s: timezone name. */
					'note'  => esc_html( sprintf( __( 'Times are in the site\'s timezone (%s). When it turns off is set in the admin bar.', 'perxel-falling-effects' ), wp_timezone_string() ) ),
					'rows'  => array(
						$pxfe_row( 'start' ),
						array(
							'label'   => __( 'Repeat', 'perxel-falling-effects' ),
							'sub'     => esc_html__( 'Tết uses the lunar new year table (2027–2040) instead of the start and end dates.', 'perxel-falling-effects' ),
							'content' => $pxfe_repeat,
						),
						$pxfe_only( $pxfe_row( 'tet_before' ), 'pxfe-when-tet' ),
						$pxfe_only( $pxfe_row( 'tet_after' ), 'pxfe-when-tet' ),
					),
				),
				array(
					'title' => __( 'Where', 'perxel-falling-effects' ),
					'rows'  => array(
						$pxfe_row( 'where' ),
						$pxfe_only(
							array(
								'label'   => $pxfe_lbl['pages'][0],
								'sub'     => esc_html( $pxfe_lbl['pages'][1] ),
								'content' => $pxfe_pages,
							),
							'pxfe-when-pages'
						),
					),
				),
				array(
					'title' => __( 'Your own images', 'perxel-falling-effects' ),
					'note'  => esc_html__( 'After adding them, pick "Custom images" under Effect in the admin bar.', 'perxel-falling-effects' ),
					'rows'  => array(
						array(
							'label'   => $pxfe_lbl['images'][0],
							'sub'     => esc_html__( 'Up to 8 PNG, WebP, SVG or JPEG files from the Media Library.', 'perxel-falling-effects' ),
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
					'title' => __( 'Visitors', 'perxel-falling-effects' ),
					'rows'  => array(
						$pxfe_row( 'phone_density' ),
						$pxfe_row( 'reduced_motion' ),
						$pxfe_row( 'toggle' ),
						$pxfe_row( 'toggle_corner' ),
						array(
							'summary' => __( 'Technical', 'perxel-falling-effects' ),
							'sub'     => esc_html__( 'Layer, sharpness on dense screens, lowering the count on slow devices.', 'perxel-falling-effects' ),
							'details' => $pxfe_tech,
						),
					),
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
						'sub'     => esc_html__( 'Every setting back to its default: this page, the admin bar menu and the fine-tuning panel.', 'perxel-falling-effects' ),
						'content' => '<a class="button" href="' . esc_url( $pxfe_reset_url ) . '">' . esc_html__( 'Reset', 'perxel-falling-effects' ) . '</a>',
					),
				),
			),
		)
	)
);
