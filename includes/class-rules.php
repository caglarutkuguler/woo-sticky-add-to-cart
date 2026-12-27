<?php
/**
 * Pure rules: input checks and the delivery date calculation. No WordPress calls.
 *
 * @package Megventure\Woo\StickyAddToCart
 */

namespace Megventure\Woo\StickyAddToCart;

defined( 'ABSPATH' ) || exit;

/**
 * Rules.
 */
class Rules {

	const MAX_IDS      = 12;
	const MAX_HOLIDAYS = 200;

	/**
	 * A whole number of digits inside a range, or null when the input is anything else.
	 *
	 * @param mixed $value Input.
	 * @param int   $min   Lowest value.
	 * @param int   $max   Highest value.
	 * @return int|null
	 */
	public static function whole( $value, $min, $max ) {
		if ( ! is_scalar( $value ) ) {
			return null;
		}
		$value = trim( (string) $value );
		if ( ! preg_match( '/^\d{1,6}$/', $value ) ) {
			return null;
		}
		$number = (int) $value;

		return ( $number >= $min && $number <= $max ) ? $number : null;
	}

	/**
	 * A time of day as HH:MM, or null.
	 *
	 * @param mixed $value Input.
	 * @return string|null
	 */
	public static function time_of_day( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', trim( $value ) ) ) {
			return null;
		}

		return trim( $value );
	}

	/**
	 * Weekday numbers, 1 (Monday) to 7 (Sunday).
	 *
	 * @param mixed $value List of numbers.
	 * @return int[]
	 */
	public static function weekdays( $value ) {
		$days = array();
		foreach ( (array) $value as $day ) {
			$day = self::whole( $day, 1, 7 );
			if ( null !== $day ) {
				$days[ $day ] = $day;
			}
		}
		sort( $days );

		return $days;
	}

	/**
	 * Holidays, one per line: YYYY-MM-DD for one day, MM-DD for every year.
	 *
	 * @param string $text Lines.
	 * @return array{valid: string[], invalid: string[]}
	 */
	public static function holidays( $text ) {
		$valid   = array();
		$invalid = array();
		$lines   = preg_split( '/[\r\n,;]+/', (string) $text );

		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$ok = false;
			if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $line, $m ) ) {
				$ok = checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
			} elseif ( preg_match( '/^(\d{2})-(\d{2})$/', $line, $m ) ) {
				// 2024 is a leap year, so 02-29 is accepted.
				$ok = checkdate( (int) $m[1], (int) $m[2], 2024 );
			}
			if ( $ok && count( $valid ) < self::MAX_HOLIDAYS ) {
				$valid[ $line ] = $line;
			} else {
				$invalid[] = $line;
			}
		}

		return array(
			'valid'   => array_values( $valid ),
			'invalid' => $invalid,
		);
	}

	/**
	 * Whether a date is a working day.
	 *
	 * @param \DateTimeImmutable $date     Date.
	 * @param int[]              $weekdays Working weekdays.
	 * @param string[]           $holidays Holidays.
	 * @return bool
	 */
	public static function is_open( \DateTimeImmutable $date, array $weekdays, array $holidays ) {
		return in_array( (int) $date->format( 'N' ), $weekdays, true )
			&& ! in_array( $date->format( 'Y-m-d' ), $holidays, true )
			&& ! in_array( $date->format( 'm-d' ), $holidays, true );
	}

	/**
	 * Move forward a number of working days. Zero keeps the date when it is a working day and
	 * otherwise takes the next one.
	 *
	 * @param \DateTimeImmutable $date     Start.
	 * @param int                $days     Working days to add.
	 * @param int[]              $weekdays Working weekdays.
	 * @param string[]           $holidays Holidays.
	 * @return \DateTimeImmutable|null Null when no such day exists within two years.
	 */
	public static function add_open_days( \DateTimeImmutable $date, $days, array $weekdays, array $holidays ) {
		$left = (int) $days;
		for ( $i = 0; $i < 800; $i++ ) {
			if ( 0 === $left && self::is_open( $date, $weekdays, $holidays ) ) {
				return $date;
			}
			$date = $date->modify( '+1 day' );
			if ( $left > 0 && self::is_open( $date, $weekdays, $holidays ) ) {
				--$left;
				if ( 0 === $left ) {
					return $date;
				}
			}
		}

		return null;
	}

	/**
	 * Earliest and latest delivery day of an order placed at a moment.
	 *
	 * Plan keys: cutoff (HH:MM), handling, min, max (working days), ship_days, delivery_days, holidays.
	 *
	 * @param \DateTimeImmutable $now  Moment of the order, in the time zone of the shop.
	 * @param array              $plan Plan.
	 * @return \DateTimeImmutable[]|null Earliest and latest day.
	 */
	public static function window( \DateTimeImmutable $now, array $plan ) {
		if ( empty( $plan['ship_days'] ) || empty( $plan['delivery_days'] ) ) {
			return null;
		}

		$start = $now->setTime( 12, 0 );
		if ( $now->format( 'H:i' ) >= $plan['cutoff'] || ! self::is_open( $start, $plan['ship_days'], $plan['holidays'] ) ) {
			$start = self::add_open_days( $start, 1, $plan['ship_days'], $plan['holidays'] );
		}
		if ( null === $start ) {
			return null;
		}

		$sent = self::add_open_days( $start, $plan['handling'], $plan['ship_days'], $plan['holidays'] );
		if ( null === $sent ) {
			return null;
		}

		$first = self::add_open_days( $sent, $plan['min'], $plan['delivery_days'], $plan['holidays'] );
		$last  = self::add_open_days( $sent, max( $plan['min'], $plan['max'] ), $plan['delivery_days'], $plan['holidays'] );

		return ( $first && $last ) ? array( $first, $last ) : null;
	}

	/**
	 * The windows of the coming days, each with the moment until which it holds. The result only
	 * changes at a cut-off time, so a cached page can pick the right line in the browser.
	 *
	 * @param \DateTimeImmutable $now  Now, in the time zone of the shop.
	 * @param array              $plan Plan.
	 * @param int                $days Days to look ahead.
	 * @return array[] Each: until (timestamp), first, last.
	 */
	public static function schedule( \DateTimeImmutable $now, array $plan, $days = 14 ) {
		list( $hour, $minute ) = array_map( 'intval', explode( ':', $plan['cutoff'] ) );

		$entries = array();
		for ( $i = 0; $i <= $days; $i++ ) {
			$until = $now->modify( '+' . $i . ' day' )->setTime( $hour, $minute );
			if ( $until <= $now ) {
				continue;
			}
			// The moment just before this cut-off stands for the whole period that ends here.
			$window = self::window( $until->modify( '-1 minute' ), $plan );
			if ( null === $window ) {
				return array();
			}
			$entry = array(
				'until' => $until->getTimestamp(),
				'first' => $window[0],
				'last'  => $window[1],
			);
			$prev  = count( $entries ) - 1;
			if ( $prev >= 0 && $entries[ $prev ]['first']->format( 'Ymd' ) === $window[0]->format( 'Ymd' ) && $entries[ $prev ]['last']->format( 'Ymd' ) === $window[1]->format( 'Ymd' ) ) {
				$entries[ $prev ]['until'] = $entry['until'];
				continue;
			}
			$entries[] = $entry;
		}

		return $entries;
	}

	/**
	 * Product IDs from a comma separated list: positive, unique, at most MAX_IDS.
	 *
	 * @param mixed $value Input.
	 * @return int[]
	 */
	public static function ids( $value ) {
		if ( ! is_string( $value ) || strlen( $value ) > 200 ) {
			return array();
		}
		$ids = array();
		foreach ( explode( ',', $value ) as $id ) {
			$id = self::whole( $id, 1, 999999 );
			if ( null !== $id ) {
				$ids[ $id ] = $id;
			}
		}

		return array_slice( array_values( $ids ), 0, self::MAX_IDS );
	}

	/**
	 * A six digit hex colour, or the fallback.
	 *
	 * @param mixed  $value    Input.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	public static function color( $value, $fallback ) {
		return ( is_string( $value ) && preg_match( '/^#[0-9a-fA-F]{6}$/', trim( $value ) ) ) ? trim( $value ) : $fallback;
	}
}
