<?php
/**
 * Plain-PHP check of Schedule (no WordPress): php tests/php/schedule-check.php
 *
 * @package Perxel_Falling_Effects
 */

define( 'ABSPATH', __DIR__ );
require dirname( __DIR__, 2 ) . '/includes/Schedule.php';

use Perxel_Falling_Effects\Schedule;

$fails = 0;
$hcm   = new DateTimeZone( 'Asia/Ho_Chi_Minh' );
$utc   = new DateTimeZone( 'UTC' );

function at( $local, $tz ) {
	return ( new DateTimeImmutable( $local, $tz ) )->getTimestamp();
}
function check( $name, $got, $want ) {
	global $fails;
	$ok = $got === $want;
	if ( ! $ok ) {
		++$fails;
	}
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . ( $ok ? '' : ' (got ' . var_export( $got, true ) . ')' ) . "\n";
}
function active( $s, $now, $tz ) {
	$w = Schedule::window( $s, $now, $tz );
	return null !== $w && ( null === $w[0] || $now >= $w[0] ) && ( null === $w[1] || $now <= $w[1] );
}

$s = array( 'start' => '2026-12-14 10:00', 'end' => '2026-12-26 23:59', 'yearly' => false, 'tet' => false );
check( 'one-off: before start', active( $s, at( '2026-12-14 09:59', $hcm ), $hcm ), false );
check( 'one-off: at start', active( $s, at( '2026-12-14 10:00', $hcm ), $hcm ), true );
check( 'one-off: at end', active( $s, at( '2026-12-26 23:59', $hcm ), $hcm ), true );
check( 'one-off: after end', active( $s, at( '2026-12-27 00:00', $hcm ), $hcm ), false );
check( 'timezone: 23:59 HCM is 16:59 UTC', Schedule::window( $s, 0, $hcm )[1], at( '2026-12-26 16:59', $utc ) );
check( 'timezone: same local time in UTC differs by 7 h', Schedule::window( $s, 0, $utc )[1] - Schedule::window( $s, 0, $hcm )[1], 7 * 3600 );

$open = array( 'start' => '', 'end' => '2026-12-26 23:59', 'yearly' => false, 'tet' => false );
check( 'open start', active( $open, at( '2020-01-01 00:00', $hcm ), $hcm ), true );
$open = array( 'start' => '', 'end' => '', 'yearly' => true, 'tet' => false );
check( 'no dates at all = always', active( $open, at( '2031-05-05 00:00', $hcm ), $hcm ), true );

$y = array( 'start' => '2020-12-20 00:00', 'end' => '2021-01-05 23:59', 'yearly' => true, 'tet' => false );
check( 'yearly wrap: 2030-12-31', active( $y, at( '2030-12-31 12:00', $hcm ), $hcm ), true );
check( 'yearly wrap: 2031-01-03', active( $y, at( '2031-01-03 12:00', $hcm ), $hcm ), true );
check( 'yearly wrap: 2031-01-06', active( $y, at( '2031-01-06 00:00', $hcm ), $hcm ), false );
check( 'yearly wrap: 2031-12-19', active( $y, at( '2031-12-19 23:59', $hcm ), $hcm ), false );
check( 'yearly wrap: next window starts 2031-12-20', Schedule::window( $y, at( '2031-06-01 00:00', $hcm ), $hcm )[0], at( '2031-12-20 00:00', $hcm ) );
$y2 = array( 'start' => '2024-02-29 00:00', 'end' => '2024-03-02 00:00', 'yearly' => true, 'tet' => false );
check( 'yearly 29 Feb in a common year', active( $y2, at( '2027-02-28 12:00', $hcm ), $hcm ), true );

$t = array( 'tet' => true, 'tet_before' => 3, 'tet_after' => 7 );
check( 'Tết 2027: 3 Feb on', active( $t, at( '2027-02-03 00:00', $hcm ), $hcm ), true );
check( 'Tết 2027: 2 Feb off', active( $t, at( '2027-02-02 23:59', $hcm ), $hcm ), false );
check( 'Tết 2027: 13 Feb 23:59 on', active( $t, at( '2027-02-13 23:59', $hcm ), $hcm ), true );
check( 'Tết 2027: 14 Feb off', active( $t, at( '2027-02-14 00:00', $hcm ), $hcm ), false );
check( 'Tết 2030 (VN 2 Feb): 30 Jan on', active( $t, at( '2030-01-30 00:00', $hcm ), $hcm ), true );
check( 'Tết after 2040: ended', active( $t, at( '2041-06-01 00:00', $hcm ), $hcm ), false );

echo $fails ? "$fails failed\n" : "all passed\n";
exit( $fails ? 1 : 0 );
