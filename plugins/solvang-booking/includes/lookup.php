<?php
/**
 * Guest reservation lookup: POST /wp-json/solvang/v1/lookup { code, email }
 *
 * Proof of ownership = booking code AND the email it was booked with. A code alone is
 * only ~1 million possibilities a year (32^4); add the email and guessing is hopeless,
 * and the rate limit (10 tries / 10 min per visitor) makes trying pointless anyway.
 * A wrong code and a wrong email get the identical answer, so a guess never learns
 * whether a code exists.
 *
 * The reply is deliberately small: status, stay, price, deposit. Never phone, notes,
 * Stripe IDs or anything the guest didn't need to see.
 */

if (!defined('ABSPATH')) {
	exit;
}

add_action('rest_api_init', function () {
	register_rest_route('solvang/v1', '/lookup', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'solvang_booking_rest_lookup',
		'args'                => [
			'code'  => ['type' => 'string', 'required' => true],
			'email' => ['type' => 'string', 'required' => true],
		],
	]);
});

function solvang_booking_rest_lookup(WP_REST_Request $request) {
	if (solvang_booking_rate_limited('lookup', 10, SOLVANG_RATE_WINDOW)) {
		return new WP_Error('solvang_rate_limited', 'Too many attempts. Please wait a few minutes and try again.', ['status' => 429]);
	}

	// Forgive the ways people type codes: lowercase, spaces, missing dashes ("slv 2027 k4qz").
	$raw  = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $request['code']));
	$code = preg_match('/^SLV(\d{4})([A-Z0-9]{4})$/', $raw, $m) ? "SLV-{$m[1]}-{$m[2]}" : '';
	$email = strtolower(trim((string) $request['email']));

	$not_found = new WP_Error('solvang_not_found', 'We couldn’t find a reservation with that code and email. Check both against your confirmation.', ['status' => 404]);
	$post_id = $code ? solvang_reservation_find_by_code($code) : 0;
	if (!$post_id) {
		return $not_found;
	}
	$r = solvang_reservation_get($post_id);
	if ($r['guestEmail'] === '' || !hash_equals(strtolower($r['guestEmail']), $email)) {
		return $not_found; // same answer as an unknown code
	}

	$status = solvang_reservation_display_status($r);
	if ($status === 'blocked') {
		return $not_found; // host date blocks aren't guest reservations
	}

	$first_name = strtok($r['guestName'], ' ') ?: $r['guestName'];
	return new WP_REST_Response([
		'code'          => $r['code'],
		'status'        => $status, // pending | confirmed | declined | expired | unpaid | abandoned
		'checkIn'       => $r['checkIn'],
		'checkOut'      => $r['checkOut'],
		'guests'        => $r['guests'],
		'firstName'     => $first_name,
		'arrivalWindow' => $r['arrivalWindow'],
		'pricing'       => $r['pricing'],
		'total'         => $r['total'],
		'deposit'       => $r['deposit'] ?: null,
		'paymentStatus' => $r['paymentStatus'] ?: null,
		// When an unanswered request expires (ISO 8601, site time zone).
		'holdUntil'     => wp_date('c', $r['created'] + SOLVANG_BOOKING_HOLD_HOURS * HOUR_IN_SECONDS),
		'requested'     => wp_date('c', $r['created']),
	]);
}
