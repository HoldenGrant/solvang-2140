<?php
/**
 * Which nights are taken. A "night" is the date you sleep there: a stay Dec 14 → Dec 17
 * occupies the nights of Dec 14, 15 and 16, so Dec 17 can be the next guest's arrival.
 */

if (!defined('ABSPATH')) {
	exit;
}

/** Every Y-m-d night from $check_in up to (not including) $check_out. */
function solvang_booking_nights(string $check_in, string $check_out): array {
	$nights = [];
	$day = new DateTimeImmutable($check_in);
	$end = new DateTimeImmutable($check_out);
	while ($day < $end) {
		$nights[] = $day->format('Y-m-d');
		$day = $day->modify('+1 day');
	}
	return $nights;
}

/**
 * Booked nights between $from and $to (Y-m-d, inclusive of $from, exclusive of $to).
 * Pass $exclude_id to ignore one reservation (when re-checking an edited booking).
 */
function solvang_booking_booked_nights(string $from, string $to, int $exclude_id = 0): array {
	$ids = get_posts([
		'post_type'   => SOLVANG_RESERVATION_TYPE,
		'post_status' => 'publish',
		'numberposts' => -1,
		'fields'      => 'ids',
		'exclude'     => $exclude_id ? [$exclude_id] : [],
		'meta_query'  => [
			'relation' => 'AND',
			['key' => '_slv_check_in', 'value' => $to, 'compare' => '<', 'type' => 'DATE'],
			['key' => '_slv_check_out', 'value' => $from, 'compare' => '>', 'type' => 'DATE'],
			['key' => '_slv_status', 'value' => SOLVANG_BLOCKING_STATUSES, 'compare' => 'IN'],
		],
	]);

	$booked = [];
	foreach ($ids as $id) {
		$reservation = solvang_reservation_get($id);
		if (in_array(solvang_reservation_display_status($reservation), ['expired', 'abandoned'], true)) {
			continue; // hold ran out (host didn't confirm / guest never finished the card step)
		}
		foreach (solvang_booking_nights($reservation['checkIn'], $reservation['checkOut']) as $night) {
			if ($night >= $from && $night < $to) {
				$booked[$night] = true;
			}
		}
	}
	ksort($booked);
	return array_keys($booked);
}

function solvang_booking_is_free(string $check_in, string $check_out, int $exclude_id = 0): bool {
	return !solvang_booking_booked_nights($check_in, $check_out, $exclude_id);
}
