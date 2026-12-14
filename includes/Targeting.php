<?php

namespace Perxel_Falling_Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the effect runs: all pages, only chosen ones, or all except chosen
 * ones. Ids are pages, posts or any singular object; 0 stands for the front
 * page (also when it shows the latest posts). With WPML, a translation counts
 * as its original: the ids are compared in the default language too. This is
 * the only file that calls WPML's hooks (see phpcs.xml.dist / lint.yml).
 */
class Targeting {

	const FRONT = 0;

	/**
	 * @param array $s Settings.
	 * @return bool
	 */
	public static function matches( array $s ) {
		$mode = $s['where'] ?? 'all';
		if ( 'all' === $mode ) {
			return true;
		}
		$ids  = array_map( 'intval', (array) ( $s['pages'] ?? array() ) );
		$here = self::current_ids();
		$hit  = (bool) array_intersect( $ids, $here );
		return 'only' === $mode ? $hit : ! $hit;
	}

	/**
	 * Ids that describe the current request (the object, its original in the
	 * default language, and FRONT on the front page).
	 *
	 * @return int[]
	 */
	public static function current_ids() {
		$out = array();
		if ( is_front_page() ) {
			$out[] = self::FRONT;
		}
		if ( is_singular() || ( is_home() && ! is_front_page() ) ) {
			$id = (int) get_queried_object_id();
			if ( $id ) {
				$out[] = $id;
				$orig  = self::original_id( $id );
				if ( $orig && $orig !== $id ) {
					$out[] = $orig;
				}
			}
		}
		return $out;
	}

	/**
	 * The object's id in the site's default language (WPML), or the id itself.
	 *
	 * @param int $id Post id.
	 * @return int
	 */
	public static function original_id( $id ) {
		if ( ! has_filter( 'wpml_object_id' ) ) {
			return $id;
		}
		$default = apply_filters( 'wpml_default_language', null );
		$mapped  = apply_filters( 'wpml_object_id', $id, get_post_type( $id ), true, $default );
		return $mapped ? (int) $mapped : $id;
	}
}
