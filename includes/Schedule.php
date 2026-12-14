<?php

namespace Perxel_Falling_Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When the effect runs. Pure functions over a timestamp and the settings, in
 * the site's timezone. A window is [ start, end ] in Unix seconds; null on a
 * side means open-ended.
 */
class Schedule {

	/**
	 * First day of the Lunar New Year (Tết Nguyên Đán) in Vietnam, UTC+7.
	 * Checked 2026-12-14 against Vietnamese lunar calendars (2027, 2030) and
	 * the weekday table at qppstudio.net (2028-2036), and against
	 * chinatravel.com / vclock.com (the Chinese dates). Vietnam's 2030 Tết is
	 * 2 Feb, a day before China's (UTC+7 vs UTC+8).
	 */
	const TET = array(
		2027 => '2027-02-06',
		2028 => '2028-01-26',
		2029 => '2029-02-13',
		2030 => '2030-02-02',
		2031 => '2031-01-23',
		2032 => '2032-02-11',
		2033 => '2033-01-31',
		2034 => '2034-02-19',
		2035 => '2035-02-08',
		2036 => '2036-01-28',
		2037 => '2037-02-15',
		2038 => '2038-02-04',
		2039 => '2039-01-24',
		2040 => '2040-02-12',
	);

	const DAY = 86400;

	/**
	 * @return \DateTimeZone
	 */
	public static function tz() {
		return function_exists( 'wp_timezone' ) ? wp_timezone() : new \DateTimeZone( 'UTC' );
	}

	/**
	 * Unix seconds for a "Y-m-d H:i" in the site timezone, or null.
	 *
	 * @param string             $local "Y-m-d H:i".
	 * @param \DateTimeZone|null $tz    Timezone.
	 * @return int|null
	 */
	public static function ts( $local, $tz = null ) {
		if ( '' === $local ) {
			return null;
		}
		$dt = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $local, $tz ? $tz : self::tz() );
		return $dt ? $dt->getTimestamp() : null;
	}

	/**
	 * The window that contains $now, or else the next one, or else the last
	 * one (so the caller can tell "ended"). Null when no window can be built.
	 *
	 * @param array              $s   Settings.
	 * @param int                $now Unix seconds.
	 * @param \DateTimeZone|null $tz  Timezone.
	 * @return array{0: int|null, 1: int|null}|null
	 */
	public static function window( array $s, $now, $tz = null ) {
		$tz = $tz ? $tz : self::tz();

		if ( ! empty( $s['tet'] ) ) {
			return self::tet_window( $s, $now, $tz );
		}

		$start = (string) ( $s['start'] ?? '' );
		$end   = (string) ( $s['end'] ?? '' );

		if ( empty( $s['yearly'] ) || '' === $start || '' === $end ) {
			return array( self::ts( $start, $tz ), self::ts( $end, $tz ) );
		}

		// Yearly: keep month, day and time; try the occurrences that start last
		// year, this year and next year (an end before the start wraps into the
		// next year, e.g. 20 Dec - 5 Jan).
		$year = (int) ( new \DateTimeImmutable( '@' . $now ) )->setTimezone( $tz )->format( 'Y' );
		$sm   = substr( $start, 5 );
		$em   = substr( $end, 5 );
		$wrap = strcmp( $em, $sm ) < 0;
		$best = null;
		foreach ( array( $year - 1, $year, $year + 1 ) as $y ) {
			$a = self::ts( self::fit( $y, $sm ), $tz );
			$b = self::ts( self::fit( $wrap ? $y + 1 : $y, $em ), $tz );
			if ( null === $a || null === $b ) {
				continue;
			}
			if ( $now <= $b ) {
				return array( $a, $b );
			}
			$best = array( $a, $b );
		}
		return $best;
	}

	/**
	 * "m-d H:i" in year $y; 29 Feb falls back to 28 Feb in common years.
	 *
	 * @param int    $y  Year.
	 * @param string $md "m-d H:i".
	 * @return string
	 */
	protected static function fit( $y, $md ) {
		if ( 0 === strpos( $md, '02-29' ) && ! checkdate( 2, 29, $y ) ) {
			$md = '02-28' . substr( $md, 5 );
		}
		return sprintf( '%04d-%s', $y, $md );
	}

	/**
	 * Tết window: from N days before Lunar New Year 00:00 to M days after 23:59.
	 *
	 * @param array         $s   Settings.
	 * @param int           $now Unix seconds.
	 * @param \DateTimeZone $tz  Timezone.
	 * @return array|null
	 */
	protected static function tet_window( array $s, $now, $tz ) {
		$before = (int) ( $s['tet_before'] ?? 3 );
		$after  = (int) ( $s['tet_after'] ?? 7 );
		$last   = null;
		foreach ( self::TET as $date ) {
			$day = new \DateTimeImmutable( $date . ' 00:00', $tz );
			$a   = $day->modify( '-' . $before . ' days' )->getTimestamp();
			$b   = $day->modify( '+' . $after . ' days 23:59' )->getTimestamp();
			if ( $now <= $b ) {
				return array( $a, $b );
			}
			$last = array( $a, $b );
		}
		return $last;
	}

	/**
	 * @param array    $s   Settings.
	 * @param int|null $now Unix seconds (default: now).
	 * @param int      $pad Seconds added to each side of the window.
	 * @return bool
	 */
	public static function is_active( array $s, $now = null, $pad = 0 ) {
		$now = null === $now ? time() : (int) $now;
		$w   = self::window( $s, $now );
		if ( null === $w ) {
			return false;
		}
		return ( null === $w[0] || $now >= $w[0] - $pad ) && ( null === $w[1] || $now <= $w[1] + $pad );
	}

	/**
	 * State for the admin status line: 'active', 'scheduled', 'ended'.
	 *
	 * @param array    $s   Settings.
	 * @param int|null $now Unix seconds.
	 * @return array{state: string, start: int|null, end: int|null}
	 */
	public static function status( array $s, $now = null ) {
		$now = null === $now ? time() : (int) $now;
		$w   = self::window( $s, $now );
		if ( null === $w ) {
			return array(
				'state' => 'ended',
				'start' => null,
				'end'   => null,
			);
		}
		if ( null !== $w[0] && $now < $w[0] ) {
			$state = 'scheduled';
		} elseif ( null !== $w[1] && $now > $w[1] ) {
			$state = 'ended';
		} else {
			$state = 'active';
		}
		return array(
			'state' => $state,
			'start' => $w[0],
			'end'   => $w[1],
		);
	}
}
