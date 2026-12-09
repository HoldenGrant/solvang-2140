<?php
/**
 * Server-side stay validation + price. This is the number a guest is held to;
 * the theme's calendar shows the same calculation as a live preview (assets/js/core.js).
 *
 * Rates and fees come from the theme (WP Admin → Cabin): solvang_cabin() + solvang_nightly_rate().
 */

if (!defined('ABSPATH')) {
	exit;
}

function solvang_booking_theme_ready(): bool {
	return function_exists('solvang_cabin') && function_exists('solvang_nightly_rate');
}

function solvang_booking_valid_date(string $value): bool {
	$date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
	return $date && $date->format('Y-m-d') === $value;
}

/** Today in the cabin's time zone (Settings → General). */
function solvang_booking_today(): string {
	return wp_date('Y-m-d');
}

/**
 * Validate a requested stay and price it.
 * Returns ['nights', 'nightlySubtotal', 'averageNightlyRate', 'addons', 'cleaningFee', 'touristTax', 'total']
 * or a WP_Error whose message is safe to show the guest.
 */
function solvang_booking_quote(string $check_in, string $check_out, int $guests, array $addon_ids) {
	if (!solvang_booking_theme_ready()) {
		return new WP_Error('solvang_no_theme', 'Booking is temporarily unavailable.', ['status' => 503]);
	}
	$meta = solvang_cabin()['meta'];
	$min_nights = (int) $meta['minNights'];
	$max_guests = (int) $meta['maxGuests'];

	if (!solvang_booking_valid_date($check_in) || !solvang_booking_valid_date($check_out)) {
		return new WP_Error('solvang_bad_dates', 'Choose valid check-in and check-out dates.', ['status' => 400]);
	}
	if ($check_in < solvang_booking_today()) {
		return new WP_Error('solvang_past', 'Check-in can’t be in the past.', ['status' => 400]);
	}
	$latest = wp_date('Y-m-d', strtotime('+' . SOLVANG_BOOKING_MAX_MONTHS_AHEAD . ' months'));
	if ($check_in > $latest) {
		return new WP_Error('solvang_too_far', 'We take bookings up to ' . SOLVANG_BOOKING_MAX_MONTHS_AHEAD . ' months ahead.', ['status' => 400]);
	}

	$nights = count(solvang_booking_nights($check_in, $check_out));
	if ($nights < $min_nights) {
		return new WP_Error('solvang_min_nights', "Minimum stay is $min_nights nights.", ['status' => 400]);
	}
	if ($nights > SOLVANG_BOOKING_MAX_NIGHTS) {
		return new WP_Error('solvang_max_nights', 'For stays over ' . SOLVANG_BOOKING_MAX_NIGHTS . ' nights, please email us.', ['status' => 400]);
	}
	if ($guests < 1 || $guests > $max_guests) {
		return new WP_Error('solvang_guests', "The cabin sleeps 1 to $max_guests guests.", ['status' => 400]);
	}

	$nightly_subtotal = 0;
	foreach (solvang_booking_nights($check_in, $check_out) as $night) {
		$nightly_subtotal += solvang_nightly_rate($night);
	}

	$known = [];
	foreach (solvang_cabin()['addons'] as $addon) {
		$known[$addon['id']] = $addon;
	}
	$addons = [];
	foreach (array_unique($addon_ids) as $id) {
		if (!isset($known[$id])) {
			return new WP_Error('solvang_addon', 'One of the selected additions is no longer offered. Please reselect.', ['status' => 400]);
		}
		$addon = $known[$id];
		$addons[] = [
			'id'   => $id,
			'name' => $addon['name'],
			'cost' => $addon['unit'] === 'per guest' ? $addon['price'] * $guests : $addon['price'],
		];
	}

	$addons_total = array_sum(array_column($addons, 'cost'));
	$cleaning_fee = (float) $meta['cleaningFee'];
	$tourist_tax  = $nights * $guests * (float) $meta['touristTaxPerGuestNight'];

	return [
		'nights'             => $nights,
		'nightlySubtotal'    => $nightly_subtotal,
		'averageNightlyRate' => (int) round($nightly_subtotal / $nights),
		'addons'             => $addons,
		'cleaningFee'        => $cleaning_fee,
		'touristTax'         => $tourist_tax,
		'total'              => $nightly_subtotal + $addons_total + $cleaning_fee + $tourist_tax,
	];
}
