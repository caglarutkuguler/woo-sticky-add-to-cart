<?php
/**
 * Assert tests of the pure rules: php tests/RulesTest.php
 *
 * @package Megventure\Woo\StickyAddToCart
 */

// phpcs:disable

if ( ! defined( 'ABSPATH' ) ) {
	// Outside WordPress only the command line test may load this file.
	if ( 'cli' !== PHP_SAPI ) {
		exit;
	}
	define( 'ABSPATH', __DIR__ );
}
require dirname( __DIR__ ) . '/includes/class-rules.php';

use Megventure\Woo\StickyAddToCart\Rules;

$passed = 0;
$failed = 0;
function check( $name, $expected, $actual ) {
	global $passed, $failed;
	if ( $expected === $actual ) {
		++$passed;
		return;
	}
	++$failed;
	echo "FAIL $name: expected " . var_export( $expected, true ) . ' got ' . var_export( $actual, true ) . "\n";
}

foreach ( array( '-1', '1e3', 'abc', '', 'NaN', 'Infinity', '0x10', '1.5', '61', str_repeat( '9', 40 ), array( '1' ), null ) as $bad ) {
	check( 'whole rejects ' . var_export( $bad, true ), null, Rules::whole( $bad, 0, 60 ) );
}
check( 'whole zero', 0, Rules::whole( '0', 0, 60 ) );
check( 'whole trims', 7, Rules::whole( ' 7 ', 0, 60 ) );
check( 'time ok', '14:00', Rules::time_of_day( '14:00' ) );
check( 'time 24', null, Rules::time_of_day( '24:00' ) );
check( 'time short', null, Rules::time_of_day( '9:00' ) );
check( 'weekdays', array( 1, 5 ), Rules::weekdays( array( '5', '1', '8', 'x', '5' ) ) );
$h = Rules::holidays( "2027-01-01\n12-25\n02-29\n2027-02-29\n13-01\nfoo\n" );
check( 'holidays valid', array( '2027-01-01', '12-25', '02-29' ), $h['valid'] );
check( 'holidays invalid', array( '2027-02-29', '13-01', 'foo' ), $h['invalid'] );
check( 'ids', array( 3, 5 ), Rules::ids( '3,abc,5,3,-1,1e3' ) );
check( 'ids cap', 12, count( Rules::ids( implode( ',', range( 1, 40 ) ) ) ) );
check( 'ids array', array(), Rules::ids( array( 1 ) ) );
check( 'color ok', '#aB12cd', Rules::color( '#aB12cd', '#000000' ) );
check( 'color bad', '#000000', Rules::color( 'red;}</style>', '#000000' ) );

$tz   = new DateTimeZone( 'Europe/Istanbul' );
$plan = array(
	'cutoff'        => '14:00',
	'handling'      => 0,
	'min'           => 1,
	'max'           => 3,
	'ship_days'     => array( 1, 2, 3, 4, 5 ),
	'delivery_days' => array( 1, 2, 3, 4, 5 ),
	'holidays'      => array(),
);
function days( $at, $plan, $tz ) {
	$w = Rules::window( new DateTimeImmutable( $at, $tz ), $plan );
	return $w ? $w[0]->format( 'Y-m-d' ) . '..' . $w[1]->format( 'Y-m-d' ) : null;
}
// Monday 28 December 2026.
check( 'before cutoff', '2026-12-29..2026-12-31', days( '2026-12-28 13:59', $plan, $tz ) );
check( 'at cutoff', '2026-12-30..2027-01-01', days( '2026-12-28 14:00', $plan, $tz ) );
check( 'friday after cutoff', '2027-01-05..2027-01-07', days( '2027-01-01 15:00', $plan, $tz ) );
check( 'saturday', '2027-01-05..2027-01-07', days( '2027-01-02 09:00', $plan, $tz ) );
$with = array_merge( $plan, array( 'holidays' => array( '01-01', '2026-12-31' ) ) );
check( 'holidays skipped', '2026-12-29..2027-01-04', days( '2026-12-28 09:00', $with, $tz ) );
check( 'handling days', '2027-01-01..2027-01-05', days( '2026-12-28 09:00', array_merge( $plan, array( 'handling' => 3 ) ), $tz ) );
check( 'same day', '2026-12-28..2026-12-28', days( '2026-12-28 09:00', array_merge( $plan, array( 'min' => 0, 'max' => 0 ) ), $tz ) );
check( 'saturday delivery', '2027-01-02..2027-01-05', days( '2027-01-01 09:00', array_merge( $plan, array( 'delivery_days' => array( 1, 2, 3, 4, 5, 6 ) ) ), $tz ) );
check( 'max below min', '2026-12-31..2026-12-31', days( '2026-12-28 09:00', array_merge( $plan, array( 'min' => 3, 'max' => 1 ) ), $tz ) );
check( 'no ship days', null, days( '2026-12-28 09:00', array_merge( $plan, array( 'ship_days' => array() ) ), $tz ) );
$every = array();
foreach ( range( 1, 12 ) as $m ) {
	foreach ( range( 1, 31 ) as $d ) {
		$every[] = sprintf( '%02d-%02d', $m, $d );
	}
}
check( 'all holidays ends', null, days( '2026-12-28 09:00', array_merge( $plan, array( 'holidays' => $every ) ), $tz ) );

$now = new DateTimeImmutable( '2026-12-28 09:00', $tz );
$s   = Rules::schedule( $now, $plan );
check( 'first boundary is todays cutoff', '2026-12-28 14:00', ( new DateTimeImmutable( '@' . $s[0]['until'] ) )->setTimezone( $tz )->format( 'Y-m-d H:i' ) );
$ok = true;
for ( $t = $now; $t < $now->modify( '+12 day' ); $t = $t->modify( '+37 minute' ) ) {
	foreach ( $s as $entry ) {
		if ( $t->getTimestamp() < $entry['until'] ) {
			$w  = Rules::window( $t, $plan );
			$ok = $ok && $w[0]->format( 'Ymd' ) === $entry['first']->format( 'Ymd' ) && $w[1]->format( 'Ymd' ) === $entry['last']->format( 'Ymd' );
			break;
		}
	}
}
check( 'schedule matches direct calculation', true, $ok );
// Daylight saving change in Berlin (28 March 2027): the cut-off stays at 14:00 local time.
$berlin = new DateTimeZone( 'Europe/Berlin' );
$d      = Rules::schedule( new DateTimeImmutable( '2027-03-27 15:00', $berlin ), array_merge( $plan, array( 'ship_days' => array( 1, 2, 3, 4, 5, 6, 7 ), 'delivery_days' => array( 1, 2, 3, 4, 5, 6, 7 ) ) ) );
check( 'dst boundary', '14:00', ( new DateTimeImmutable( '@' . $d[0]['until'] ) )->setTimezone( $berlin )->format( 'H:i' ) );

// Numeric settings and product fields fail closed.
foreach ( array( INF, -INF, NAN, 'INF', 'NAN', '1e3', '-1', '1.5', '1,5', '0x10', 'abc', '', ' ', null, array( 1 ), '1000000000' ) as $i => $bad ) {
	check( 'whole rejects input ' . $i, null, Rules::whole( $bad, 0, 60 ) );
}
check( 'whole accepts padded digits', 7, Rules::whole( ' 7 ', 0, 60 ) );

echo "passed $passed, failed $failed\n";
exit( $failed ? 1 : 0 );
