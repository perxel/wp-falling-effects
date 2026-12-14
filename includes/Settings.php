<?php

namespace Perxel_Falling_Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one option (PXFE_OPTION_KEY). schema() is the single source of truth:
 * every field's type, default and limits. sanitize() walks it, the admin screen
 * and the tuner read it (it is exported to JS), nothing else redefines a field.
 */
class Settings {

	const PRESETS   = array( 'snow-still', 'snow-light', 'snow-fresh', 'snow-powder', 'snow-wet', 'snow-blizzard', 'snow', 'hoa-mai', 'hoa-dao', 'mai-dao', 'leaves', 'confetti', 'hearts', 'custom' );
	const MAX_IMAGE = 8;
	const MAX_COLOR = 4;

	/**
	 * Field schema. Types: bool, int, float, enum, color, datetime, ids, logins, colors, images.
	 *
	 * @return array<string, array>
	 */
	public static function schema() {
		return array(
			// Effect.
			'enabled'        => array(
				'type'    => 'bool',
				'default' => true,
				'group'   => 'effect',
			),
			'preset'         => array(
				'type'    => 'enum',
				'options' => self::PRESETS,
				'default' => 'snow',
				'group'   => 'effect',
			),
			'seed'           => array(
				'type'    => 'int',
				'min'     => 1,
				'max'     => 2147483646,
				'default' => 20261225,
				'group'   => 'effect',
			),
			'images'         => array(
				'type'    => 'images',
				'default' => array(),
				'group'   => 'effect',
			),
			// Look.
			'colors'         => array(
				'type'    => 'colors',
				'default' => array(
					array(
						'c' => '#ffffff',
						'w' => 1,
					),
				),
				'group'   => 'look',
			),
			'edge_color'     => array(
				'type'    => 'color',
				'default' => '#5e6560',
				'group'   => 'look',
			),
			'edge'           => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 1,
				'default' => 0,
				'group'   => 'look',
			),
			'crystals'       => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 1,
				'default' => 0.6,
				'group'   => 'look',
			),
			'size_min'       => array(
				'type'    => 'float',
				'min'     => 2,
				'max'     => 120,
				'default' => 6,
				'group'   => 'look',
			),
			'size_max'       => array(
				'type'    => 'float',
				'min'     => 2,
				'max'     => 160,
				'default' => 22,
				'group'   => 'look',
			),
			'opacity_min'    => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 1,
				'default' => 0.45,
				'group'   => 'look',
			),
			'opacity_max'    => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 1,
				'default' => 0.95,
				'group'   => 'look',
			),
			'depth'          => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 1,
				'default' => 0.7,
				'group'   => 'look',
			),
			'soft_near'      => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 1,
				'default' => 0.4,
				'group'   => 'look',
			),
			// Motion.
			'density'        => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 600,
				'default' => 90,
				'group'   => 'motion',
			),
			'max_count'      => array(
				'type'    => 'int',
				'min'     => 0,
				'max'     => 10000,
				'default' => 2000,
				'group'   => 'motion',
			),
			'speed'          => array(
				'type'    => 'float',
				'min'     => 5,
				'max'     => 400,
				'default' => 60,
				'group'   => 'motion',
			),
			'wind'           => array(
				'type'    => 'float',
				'min'     => -200,
				'max'     => 200,
				'default' => 12,
				'group'   => 'motion',
			),
			'gusts'          => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 1,
				'default' => 0.3,
				'group'   => 'motion',
			),
			'sway'           => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 120,
				'default' => 18,
				'group'   => 'motion',
			),
			'sway_freq'      => array(
				'type'    => 'float',
				'min'     => 0.05,
				'max'     => 3,
				'default' => 0.4,
				'group'   => 'motion',
			),
			'tumble'         => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 1,
				'default' => 0,
				'group'   => 'motion',
			),
			'tumble_speed'   => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 6,
				'default' => 1.5,
				'group'   => 'motion',
			),
			'spin'           => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 4,
				'default' => 0.4,
				'group'   => 'motion',
			),
			'streak'         => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 1,
				'default' => 0,
				'group'   => 'motion',
			),
			// Settling: snow piles up along the bottom of the screen and slowly melts.
			'settle'         => array(
				'type'    => 'bool',
				'default' => false,
				'group'   => 'motion',
			),
			'settle_height'  => array(
				'type'    => 'int',
				'min'     => 8,
				'max'     => 160,
				'default' => 48,
				'group'   => 'motion',
			),
			'melt'           => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 1,
				'default' => 0.3,
				'group'   => 'motion',
			),
			// Scene.
			'z_index'        => array(
				'type'    => 'int',
				'min'     => -1,
				'max'     => 2147483647,
				'default' => 9999,
				'group'   => 'scene',
			),
			'interaction'    => array(
				'type'    => 'enum',
				'options' => array( 'off', 'push', 'melt', 'vanish', 'swirl' ),
				'default' => 'off',
				'group'   => 'scene',
			),
			'radius'         => array(
				'type'    => 'float',
				'min'     => 20,
				'max'     => 400,
				'default' => 120,
				'group'   => 'scene',
			),
			// When.
			'start'          => array(
				'type'    => 'datetime',
				'default' => '',
				'group'   => 'when',
			),
			'end'            => array(
				'type'    => 'datetime',
				'default' => '',
				'group'   => 'when',
			),
			'yearly'         => array(
				'type'    => 'bool',
				'default' => false,
				'group'   => 'when',
			),
			'tet'            => array(
				'type'    => 'bool',
				'default' => false,
				'group'   => 'when',
			),
			'tet_before'     => array(
				'type'    => 'int',
				'min'     => 0,
				'max'     => 30,
				'default' => 3,
				'group'   => 'when',
			),
			'tet_after'      => array(
				'type'    => 'int',
				'min'     => 0,
				'max'     => 30,
				'default' => 7,
				'group'   => 'when',
			),
			// Where.
			'where'          => array(
				'type'    => 'enum',
				'options' => array( 'all', 'only', 'except' ),
				'default' => 'all',
				'group'   => 'where',
			),
			'pages'          => array(
				'type'    => 'ids',
				'default' => array(),
				'group'   => 'where',
			),
			'hide_phones'    => array(
				'type'    => 'bool',
				'default' => false,
				'group'   => 'where',
			),
			'phone_density'  => array(
				'type'    => 'float',
				'min'     => 0,
				'max'     => 2,
				'default' => 1,
				'group'   => 'where',
			),
			'audience'       => array(
				'type'    => 'enum',
				'options' => array( 'everyone', 'logged-in', 'admins', 'users' ),
				'default' => 'everyone',
				'group'   => 'where',
			),
			'audience_users' => array(
				'type'    => 'logins',
				'default' => array(),
				'group'   => 'where',
			),
			// Performance.
			'dpr_cap'        => array(
				'type'    => 'float',
				'min'     => 1,
				'max'     => 3,
				'default' => 1.5,
				'group'   => 'performance',
			),
			'reduced_motion' => array(
				'type'    => 'enum',
				'options' => array( 'off', 'fewer', 'ignore' ),
				'default' => 'off',
				'group'   => 'performance',
			),
			'auto_lower'     => array(
				'type'    => 'bool',
				'default' => true,
				'group'   => 'performance',
			),
			// Visitor toggle.
			'toggle'         => array(
				'type'    => 'bool',
				'default' => false,
				'group'   => 'toggle',
			),
			'toggle_corner'  => array(
				'type'    => 'enum',
				'options' => array( 'bottom-left', 'bottom-right', 'top-left', 'top-right' ),
				'default' => 'bottom-left',
				'group'   => 'toggle',
			),
		);
	}

	/**
	 * @return array Default value per field.
	 */
	public static function defaults() {
		$out = array();
		foreach ( self::schema() as $key => $field ) {
			$out[ $key ] = $field['default'];
		}
		return $out;
	}

	/**
	 * The snow presets beside "snow" (crystals): each sets what falls (the
	 * crystal share; the rest of the shapes come from the preset in the engine)
	 * and how it moves. Settling is a separate switch, kept across presets.
	 *
	 * @return array<string, array{base: array, ranges: array}>
	 */
	public static function snow_presets() {
		$white = array(
			'colors'       => array(
				array(
					'c' => '#ffffff',
					'w' => 1,
				),
			),
			'tumble'       => 0,
			'tumble_speed' => 1.5,
		);
		$def   = array(
			// Straight down, no wind: soft round flakes, a few crystals.
			'snow-still'    => array(
				array(
					'crystals'    => 0.25,
					'size_min'    => 4,
					'size_max'    => 16,
					'opacity_min' => 0.55,
					'opacity_max' => 0.95,
					'speed'       => 45,
					'wind'        => 0,
					'gusts'       => 0,
					'sway'        => 8,
					'sway_freq'   => 0.3,
					'spin'        => 0.3,
					'density'     => 70,
					'depth'       => 0.7,
					'soft_near'   => 0.35,
					'streak'      => 0,
				),
				array(
					'crystals'  => array( 0.1, 0.4 ),
					'size_min'  => array( 3, 6 ),
					'size_max'  => array( 12, 20 ),
					'speed'     => array( 35, 55 ),
					'sway'      => array( 4, 12 ),
					'sway_freq' => array( 0.2, 0.4 ),
					'depth'     => array( 0.5, 0.85 ),
					'soft_near' => array( 0.2, 0.5 ),
				),
			),
			// Few small flakes on a light breeze.
			'snow-light'    => array(
				array(
					'crystals'    => 0.3,
					'size_min'    => 4,
					'size_max'    => 14,
					'opacity_min' => 0.5,
					'opacity_max' => 0.9,
					'speed'       => 40,
					'wind'        => 12,
					'gusts'       => 0.25,
					'sway'        => 14,
					'sway_freq'   => 0.35,
					'spin'        => 0.3,
					'density'     => 35,
					'depth'       => 0.7,
					'soft_near'   => 0.3,
					'streak'      => 0,
				),
				array(
					'crystals' => array( 0.15, 0.45 ),
					'size_max' => array( 10, 18 ),
					'speed'    => array( 30, 50 ),
					'wind'     => array( -18, 18 ),
					'gusts'    => array( 0.15, 0.35 ),
					'sway'     => array( 8, 20 ),
					'depth'    => array( 0.5, 0.85 ),
				),
			),
			// Big soft clumps of flakes, slow and rocking.
			'snow-fresh'    => array(
				array(
					'crystals'    => 0.08,
					'size_min'    => 10,
					'size_max'    => 34,
					'opacity_min' => 0.7,
					'opacity_max' => 1,
					'speed'       => 32,
					'wind'        => 6,
					'gusts'       => 0.3,
					'sway'        => 26,
					'sway_freq'   => 0.22,
					'spin'        => 0.25,
					'density'     => 45,
					'depth'       => 0.8,
					'soft_near'   => 0.5,
					'streak'      => 0,
				),
				array(
					'crystals'  => array( 0, 0.2 ),
					'size_min'  => array( 8, 14 ),
					'size_max'  => array( 26, 42 ),
					'speed'     => array( 24, 40 ),
					'wind'      => array( -12, 12 ),
					'sway'      => array( 18, 34 ),
					'sway_freq' => array( 0.15, 0.3 ),
					'soft_near' => array( 0.35, 0.65 ),
				),
			),
			// Many tiny fine dots.
			'snow-powder'   => array(
				array(
					'crystals'    => 0,
					'size_min'    => 2.5,
					'size_max'    => 7,
					'opacity_min' => 0.65,
					'opacity_max' => 1,
					'speed'       => 70,
					'wind'        => 18,
					'gusts'       => 0.35,
					'sway'        => 10,
					'sway_freq'   => 0.5,
					'spin'        => 0,
					'density'     => 220,
					'depth'       => 0.6,
					'soft_near'   => 0.1,
					'streak'      => 0,
				),
				array(
					'size_max' => array( 5, 9 ),
					'speed'    => array( 55, 90 ),
					'wind'     => array( -25, 25 ),
					'gusts'    => array( 0.2, 0.5 ),
					'sway'     => array( 6, 14 ),
					'density'  => array( 160, 260 ),
				),
			),
			// Late, wet snow: small heavy grains, faster, almost straight.
			'snow-wet'      => array(
				array(
					'crystals'    => 0,
					'size_min'    => 4,
					'size_max'    => 11,
					'opacity_min' => 0.6,
					'opacity_max' => 0.92,
					'speed'       => 150,
					'wind'        => 8,
					'gusts'       => 0.15,
					'sway'        => 4,
					'sway_freq'   => 0.3,
					'spin'        => 0,
					'density'     => 90,
					'depth'       => 0.7,
					'soft_near'   => 0.2,
					'streak'      => 0.35,
				),
				array(
					'size_max' => array( 8, 13 ),
					'speed'    => array( 120, 190 ),
					'wind'     => array( -15, 15 ),
					'streak'   => array( 0.2, 0.5 ),
					'depth'    => array( 0.5, 0.85 ),
				),
			),
			// Strong slanted wind, gusts, slightly streaked flakes.
			'snow-blizzard' => array(
				array(
					'crystals'    => 0.15,
					'size_min'    => 3,
					'size_max'    => 14,
					'opacity_min' => 0.5,
					'opacity_max' => 0.95,
					'speed'       => 120,
					'wind'        => 160,
					'gusts'       => 0.6,
					'sway'        => 12,
					'sway_freq'   => 0.6,
					'spin'        => 1.2,
					'density'     => 160,
					'depth'       => 0.8,
					'soft_near'   => 0.3,
					'streak'      => 0.6,
				),
				array(
					'crystals' => array( 0.05, 0.25 ),
					'size_max' => array( 10, 18 ),
					'speed'    => array( 90, 150 ),
					'wind'     => array( 110, 200 ),
					'gusts'    => array( 0.4, 0.8 ),
					'streak'   => array( 0.4, 0.8 ),
				),
			),
		);
		$out = array();
		foreach ( $def as $key => $pair ) {
			$ranges = array();
			foreach ( $pair[1] as $k => $r ) {
				$ranges[ $k ] = $r;
			}
			$out[ $key ] = array(
				'base'   => array_merge( $white, $pair[0] ),
				'ranges' => $ranges,
			);
		}
		return $out;
	}

	/**
	 * Per-preset base look (applied when the preset changes) and the ranges
	 * Generate picks from: [ min, max ] per numeric field, plus colour palettes.
	 *
	 * @return array<string, array>
	 */
	public static function presets() {
		$fall = array(
			'tumble'       => 0.85,
			'tumble_speed' => 1.6,
			'spin'         => 0.8,
			'streak'       => 0,
			'wind'         => 10,
			'gusts'        => 0.3,
			'crystals'     => 0,
			'opacity_min'  => 0.6,
			'opacity_max'  => 1,
			'depth'        => 0.7,
		);
		return array_merge(
			self::snow_presets(),
			array(
				'snow'     => array(
					'base'   => array(
						'colors'      => array(
							array(
								'c' => '#ffffff',
								'w' => 1,
							),
						),
						'tumble'      => 0,
						'streak'      => 0,
						'crystals'    => 0.6,
						'density'     => 90,
						'wind'        => 12,
						'gusts'       => 0.3,
						'opacity_min' => 0.45,
						'opacity_max' => 0.95,
						'depth'       => 0.7,
						'size_min'    => 6,
						'size_max'    => 22,
						'speed'       => 60,
						'sway'        => 18,
						'spin'        => 0.4,
						'soft_near'   => 0.4,
					),
					'ranges' => array(
						'crystals'  => array( 0.35, 0.9 ),
						'size_min'  => array( 4, 8 ),
						'size_max'  => array( 16, 30 ),
						'speed'     => array( 40, 85 ),
						'wind'      => array( -25, 25 ),
						'gusts'     => array( 0.1, 0.5 ),
						'sway'      => array( 10, 30 ),
						'sway_freq' => array( 0.25, 0.7 ),
						'spin'      => array( 0.1, 0.8 ),
						'depth'     => array( 0.5, 0.9 ),
						'soft_near' => array( 0.2, 0.6 ),
					),
				),
				'hoa-mai'  => array(
					'base'   => array_merge(
						$fall,
						array(
							'colors'   => array(
								array(
									'c' => '#ffd23f',
									'w' => 3,
								),
								array(
									'c' => '#ffb703',
									'w' => 2,
								),
							),
							'size_min' => 16,
							'size_max' => 40,
							'speed'    => 45,
							'sway'     => 40,
							'density'  => 30,
						)
					),
					'ranges' => array(
						'size_min'     => array( 14, 20 ),
						'size_max'     => array( 32, 48 ),
						'speed'        => array( 30, 60 ),
						'wind'         => array( -30, 30 ),
						'sway'         => array( 25, 55 ),
						'sway_freq'    => array( 0.2, 0.5 ),
						'tumble'       => array( 0.6, 1 ),
						'tumble_speed' => array( 0.8, 2.2 ),
					),
				),
				'hoa-dao'  => array(
					'base'   => array_merge(
						$fall,
						array(
							'colors'   => array(
								array(
									'c' => '#ffb7c5',
									'w' => 3,
								),
								array(
									'c' => '#f78fa7',
									'w' => 2,
								),
							),
							'size_min' => 16,
							'size_max' => 40,
							'speed'    => 45,
							'sway'     => 40,
							'density'  => 30,
						)
					),
					'ranges' => array(
						'size_min'     => array( 14, 20 ),
						'size_max'     => array( 32, 48 ),
						'speed'        => array( 30, 60 ),
						'wind'         => array( -30, 30 ),
						'sway'         => array( 25, 55 ),
						'tumble'       => array( 0.6, 1 ),
						'tumble_speed' => array( 0.8, 2.2 ),
					),
				),
				'mai-dao'  => array(
					'base'   => array_merge(
						$fall,
						array(
							'colors'   => array(
								array(
									'c' => '#ffd23f',
									'w' => 1,
								),
								array(
									'c' => '#ffb7c5',
									'w' => 1,
								),
							),
							'size_min' => 16,
							'size_max' => 40,
							'speed'    => 45,
							'sway'     => 40,
							'density'  => 30,
						)
					),
					'ranges' => array(
						'size_min'     => array( 14, 20 ),
						'size_max'     => array( 32, 48 ),
						'speed'        => array( 30, 60 ),
						'wind'         => array( -30, 30 ),
						'sway'         => array( 25, 55 ),
						'tumble'       => array( 0.6, 1 ),
						'tumble_speed' => array( 0.8, 2.2 ),
					),
				),
				'leaves'   => array(
					'base'   => array_merge(
						$fall,
						array(
							'colors'   => array(
								array(
									'c' => '#d9822b',
									'w' => 2,
								),
								array(
									'c' => '#b5482a',
									'w' => 1,
								),
								array(
									'c' => '#e8b03a',
									'w' => 1,
								),
							),
							'size_min' => 14,
							'size_max' => 34,
							'speed'    => 55,
							'sway'     => 45,
							'density'  => 20,
						)
					),
					'ranges' => array(
						'size_min' => array( 12, 18 ),
						'size_max' => array( 26, 42 ),
						'speed'    => array( 40, 75 ),
						'wind'     => array( -50, 50 ),
						'sway'     => array( 30, 60 ),
						'tumble'   => array( 0.7, 1 ),
					),
				),
				'confetti' => array(
					'base'   => array_merge(
						$fall,
						array(
							'colors'       => array(
								array(
									'c' => '#ef476f',
									'w' => 1,
								),
								array(
									'c' => '#ffd166',
									'w' => 1,
								),
								array(
									'c' => '#06d6a0',
									'w' => 1,
								),
								array(
									'c' => '#118ab2',
									'w' => 1,
								),
							),
							'size_min'     => 6,
							'size_max'     => 14,
							'speed'        => 90,
							'sway'         => 20,
							'tumble_speed' => 3,
							'density'      => 50,
						)
					),
					'ranges' => array(
						'speed'        => array( 70, 130 ),
						'wind'         => array( -20, 20 ),
						'sway'         => array( 10, 30 ),
						'tumble_speed' => array( 2, 4.5 ),
					),
				),
				'hearts'   => array(
					'base'   => array_merge(
						$fall,
						array(
							'colors'   => array(
								array(
									'c' => '#ff4d6d',
									'w' => 2,
								),
								array(
									'c' => '#ff8fa3',
									'w' => 1,
								),
							),
							'size_min' => 10,
							'size_max' => 24,
							'speed'    => 50,
							'sway'     => 30,
							'tumble'   => 0.5,
							'density'  => 25,
						)
					),
					'ranges' => array(
						'size_min' => array( 8, 14 ),
						'size_max' => array( 18, 30 ),
						'speed'    => array( 35, 65 ),
						'sway'     => array( 20, 40 ),
					),
				),
				'custom'   => array(
					'base'   => array_merge(
						$fall,
						array(
							'size_min' => 14,
							'size_max' => 34,
							'speed'    => 50,
							'sway'     => 30,
							'density'  => 25,
						)
					),
					'ranges' => array(
						'size_min' => array( 12, 18 ),
						'size_max' => array( 26, 42 ),
						'speed'    => array( 35, 70 ),
						'wind'     => array( -30, 30 ),
						'sway'     => array( 20, 50 ),
					),
				),
			)
		);
	}

	/**
	 * @return array Saved settings merged over defaults.
	 */
	public static function all() {
		$saved = get_option( PXFE_OPTION_KEY, array() );
		if ( is_string( $saved ) ) {
			// Stored as JSON text (e.g. `wp option update ... '<json>'` without --format=json).
			$decoded = json_decode( $saved, true );
			$saved   = is_array( $decoded ) ? $decoded : array();
		}
		return self::sanitize( wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() ) );
	}

	/**
	 * @param string $key One of the schema keys.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return $all[ $key ] ?? null;
	}

	/**
	 * Merge, sanitise and store.
	 *
	 * @param array $values Partial or full settings.
	 * @return array The stored settings.
	 */
	public static function update( array $values ) {
		$clean = self::sanitize( array_merge( self::all(), $values ) );
		update_option( PXFE_OPTION_KEY, $clean );
		return $clean;
	}

	public static function reset() {
		update_option( PXFE_OPTION_KEY, self::defaults() );
	}

	/**
	 * Sanitise any settings-shaped input: unknown keys dropped, every value
	 * typed and clamped, missing keys get their default.
	 *
	 * @param array $raw Input (already unslashed).
	 * @return array
	 */
	public static function sanitize( array $raw ) {
		$out = array();
		foreach ( self::schema() as $key => $field ) {
			$value       = array_key_exists( $key, $raw ) ? $raw[ $key ] : $field['default'];
			$out[ $key ] = self::sanitize_field( $value, $field );
		}
		if ( $out['size_max'] < $out['size_min'] ) {
			$out['size_max'] = $out['size_min'];
		}
		if ( $out['opacity_max'] < $out['opacity_min'] ) {
			$out['opacity_max'] = $out['opacity_min'];
		}
		return $out;
	}

	/**
	 * @param mixed $value Raw value.
	 * @param array $field Schema entry.
	 * @return mixed
	 */
	protected static function sanitize_field( $value, array $field ) {
		switch ( $field['type'] ) {
			case 'bool':
				if ( is_string( $value ) ) {
					return in_array( strtolower( $value ), array( '1', 'true', 'on', 'yes' ), true );
				}
				return (bool) $value;
			case 'int':
				$n = is_numeric( $value ) ? (int) round( (float) $value ) : $field['default'];
				return max( $field['min'], min( $field['max'], $n ) );
			case 'float':
				$n = is_numeric( $value ) ? (float) $value : (float) $field['default'];
				return round( max( $field['min'], min( $field['max'], $n ) ), 4 );
			case 'enum':
				$value = is_string( $value ) ? $value : '';
				return in_array( $value, $field['options'], true ) ? $value : $field['default'];
			case 'color':
				$c = is_string( $value ) ? sanitize_hex_color( $value ) : null;
				return $c ? strtolower( $c ) : $field['default'];
			case 'datetime':
				return self::sanitize_datetime( $value );
			case 'ids':
				if ( is_string( $value ) ) {
					$value = explode( ',', $value );
				}
				$ids = is_array( $value ) ? array_map( 'absint', $value ) : array();
				return array_values( array_unique( array_filter( $ids, 'is_int' ) ) );
			case 'logins':
				if ( is_string( $value ) ) {
					$value = explode( ',', $value );
				}
				$logins = is_array( $value ) ? array_map( 'sanitize_user', array_map( 'trim', array_map( 'strval', $value ) ) ) : array();
				return array_values( array_unique( array_filter( $logins ) ) );
			case 'colors':
				return self::sanitize_colors( $value, $field['default'] );
			case 'images':
				return self::sanitize_images( $value );
		}
		return $field['default'];
	}

	/**
	 * Accepts "Y-m-d H:i", "Y-m-d\TH:i" or "Y-m-d" (00:00). Empty means open-ended.
	 *
	 * @param mixed $value Raw value.
	 * @return string "Y-m-d H:i" or ''.
	 */
	public static function sanitize_datetime( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = trim( str_replace( 'T', ' ', $value ) );
		if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):(\d{2})(?::\d{2})?)?$/', $value, $m ) ) {
			$h  = isset( $m[4] ) ? (int) $m[4] : 0;
			$mi = isset( $m[5] ) ? (int) $m[5] : 0;
			if ( checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) && $h < 24 && $mi < 60 ) {
				return sprintf( '%04d-%02d-%02d %02d:%02d', $m[1], $m[2], $m[3], $h, $mi );
			}
		}
		return '';
	}

	/**
	 * @param mixed $value    Raw list of { c, w } or hex strings.
	 * @param array $fallback Default.
	 * @return array
	 */
	protected static function sanitize_colors( $value, array $fallback ) {
		$out = array();
		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				$hex = is_array( $item ) ? ( $item['c'] ?? '' ) : $item;
				$w   = is_array( $item ) && isset( $item['w'] ) && is_numeric( $item['w'] ) ? (float) $item['w'] : 1;
				$hex = is_string( $hex ) ? sanitize_hex_color( $hex ) : null;
				if ( $hex ) {
					$out[] = array(
						'c' => strtolower( $hex ),
						'w' => round( max( 0, min( 10, $w ) ), 2 ),
					);
				}
				if ( count( $out ) >= self::MAX_COLOR ) {
					break;
				}
			}
		}
		return $out ? $out : $fallback;
	}

	/**
	 * @param mixed $value Raw list of { id, w }.
	 * @return array
	 */
	protected static function sanitize_images( $value ) {
		$out = array();
		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				$id = is_array( $item ) ? absint( $item['id'] ?? 0 ) : absint( $item );
				$w  = is_array( $item ) && isset( $item['w'] ) && is_numeric( $item['w'] ) ? (float) $item['w'] : 1;
				if ( $id ) {
					$out[] = array(
						'id' => $id,
						'w'  => round( max( 0, min( 10, $w ) ), 2 ),
					);
				}
				if ( count( $out ) >= self::MAX_IMAGE ) {
					break;
				}
			}
		}
		return $out;
	}

	/**
	 * A new look: a new seed, and Look / Motion values picked within the
	 * preset's tasteful ranges. Locked groups ('look', 'motion') are kept.
	 * Colours are never changed (they are the site's brand).
	 *
	 * @param array    $s      Settings.
	 * @param string[] $locked Group names to keep.
	 * @return array Sanitised settings (not saved).
	 */
	public static function generate( array $s, array $locked = array() ) {
		$s         = self::sanitize( $s );
		$s['seed'] = wp_rand( 1, 2147483646 );
		$presets   = self::presets();
		$ranges    = $presets[ $s['preset'] ]['ranges'] ?? array();
		$schema    = self::schema();
		foreach ( $ranges as $key => $range ) {
			if ( in_array( $schema[ $key ]['group'], $locked, true ) ) {
				continue;
			}
			$s[ $key ] = $range[0] + ( $range[1] - $range[0] ) * wp_rand( 0, 10000 ) / 10000;
		}
		return self::sanitize( $s );
	}

	/**
	 * Apply a preset's base look over the settings (when the preset changes).
	 *
	 * @param array  $s      Settings.
	 * @param string $preset Preset key.
	 * @return array
	 */
	public static function with_preset( array $s, $preset ) {
		$presets = self::presets();
		if ( ! isset( $presets[ $preset ] ) ) {
			return $s;
		}
		$s['preset'] = $preset;
		return self::sanitize( array_merge( $s, $presets[ $preset ]['base'] ) );
	}

	/**
	 * Schema for JS: numeric limits, enum options and defaults only.
	 *
	 * @return array
	 */
	public static function schema_for_js() {
		$out = array();
		foreach ( self::schema() as $key => $field ) {
			$out[ $key ] = array_intersect_key( $field, array_flip( array( 'type', 'min', 'max', 'options', 'default', 'group' ) ) );
		}
		return $out;
	}
}
