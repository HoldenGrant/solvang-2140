<?php
/**
 * Public REST API used by the theme's booking section.
 *
 *   GET  /wp-json/solvang/v1/availability?from=Y-m-d&to=Y-m-d   → { booked: [nights…] }
 *   POST /wp-json/solvang/v1/quote          { checkIn, checkOut, guests, addons[] } → pricing
 *   POST /wp-json/solvang/v1/reservations   { …quote fields, guestName, guestEmail, guestPhone,
 *                                             arrivalWindow, notes } → { code, status, pricing… }
 *        With Stripe on, the reservation starts "unpaid" and the reply carries clientSecret
 *        for the deposit; the browser confirms the card with Stripe.js, then calls:
 *   POST /wp-json/solvang/v1/reservations/{code}/payment { clientSecret } → pending reservation
 *   POST /wp-json/solvang/v1/reservations/{code}/abandon { clientSecret } → frees the dates
 *        The client secret (only the guest's browser has it) proves the request is theirs;
 *        a booking code alone reveals nothing. We store only its SHA-256 hash.
 *
 * No login required (guests book anonymously), so every input is validated here and
 * reservation attempts are rate-limited per IP.
 */

if (!defined('ABSPATH')) {
	exit;
}

const SOLVANG_ARRIVAL_WINDOWS = ['15:00 – 17:00', '17:00 – 19:00', '19:00 – 21:00', 'After 21:00'];
const SOLVANG_RATE_LIMIT = 5;            // reservation attempts…
const SOLVANG_RATE_WINDOW = 10 * MINUTE_IN_SECONDS; // …per IP per window

/**
 * Count one attempt for this visitor in $bucket; true when over $limit within $window.
 * The IP is hashed with the site's salt and never stored.
 */
function solvang_booking_rate_limited(string $bucket, int $limit, int $window): bool {
	$key = 'slv_rl_' . $bucket . '_' . md5((string) ($_SERVER['REMOTE_ADDR'] ?? '') . wp_salt('nonce'));
	$attempts = (int) get_transient($key);
	if ($attempts >= $limit) {
		return true;
	}
	set_transient($key, $attempts + 1, $window);
	return false;
}

/** The reservation behind {code}, only if $client_secret matches; 0 otherwise. */
function solvang_booking_owned_reservation(string $code, string $client_secret): int {
	$post_id = solvang_reservation_find_by_code($code);
	$stored = $post_id ? (string) get_post_meta($post_id, '_slv_secret_hash', true) : '';
	if ($stored === '' || $client_secret === '' || !hash_equals($stored, hash('sha256', $client_secret))) {
		return 0;
	}
	return $post_id;
}

add_action('rest_api_init', function () {
	$stay_args = [
		'checkIn'  => ['type' => 'string', 'required' => true],
		'checkOut' => ['type' => 'string', 'required' => true],
		'guests'   => ['type' => 'integer', 'required' => true],
		'addons'   => ['type' => 'array', 'items' => ['type' => 'string'], 'default' => []],
	];

	register_rest_route('solvang/v1', '/availability', [
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => 'solvang_booking_rest_availability',
		'args'                => [
			'from' => ['type' => 'string'],
			'to'   => ['type' => 'string'],
		],
	]);

	register_rest_route('solvang/v1', '/quote', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'solvang_booking_rest_quote',
		'args'                => $stay_args,
	]);

	register_rest_route('solvang/v1', '/reservations', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'solvang_booking_rest_create',
		'args'                => $stay_args + [
			'guestName'     => ['type' => 'string', 'required' => true],
			'guestEmail'    => ['type' => 'string', 'required' => true],
			'guestPhone'    => ['type' => 'string', 'default' => ''],
			'arrivalWindow' => ['type' => 'string', 'default' => SOLVANG_ARRIVAL_WINDOWS[0]],
			'notes'         => ['type' => 'string', 'default' => ''],
			'website'       => ['type' => 'string', 'default' => ''], // honeypot: must stay empty
		],
	]);

	$code_route = '/reservations/(?P<code>SLV-\\d{4}-[A-Z0-9]{4})';
	register_rest_route('solvang/v1', $code_route . '/payment', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'solvang_booking_rest_payment',
		'args'                => ['clientSecret' => ['type' => 'string', 'required' => true]],
	]);
	register_rest_route('solvang/v1', $code_route . '/abandon', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'solvang_booking_rest_abandon',
		'args'                => ['clientSecret' => ['type' => 'string', 'required' => true]],
	]);
});

/** What a guest gets back about their own reservation. */
function solvang_booking_public_payload(array $r): array {
	return [
		'code'          => $r['code'],
		'status'        => $r['status'],
		'checkIn'       => $r['checkIn'],
		'checkOut'      => $r['checkOut'],
		'guests'        => $r['guests'],
		'guestName'     => $r['guestName'],
		'guestEmail'    => $r['guestEmail'],
		'arrivalWindow' => $r['arrivalWindow'],
		'holdHours'     => SOLVANG_BOOKING_HOLD_HOURS,
		'pricing'       => $r['pricing'],
		'total'         => $r['total'],
		'deposit'       => $r['deposit'] ?: null,
		'paymentStatus' => $r['paymentStatus'] ?: null,
	];
}

function solvang_booking_rest_availability(WP_REST_Request $request): WP_REST_Response {
	$today = solvang_booking_today();
	$from  = solvang_booking_valid_date((string) $request['from']) ? $request['from'] : $today;
	$to    = solvang_booking_valid_date((string) $request['to']) ? $request['to'] : wp_date('Y-m-d', strtotime('+' . SOLVANG_BOOKING_MAX_MONTHS_AHEAD . ' months'));
	// Cap the window so nobody can ask for a century of dates.
	$max_to = (new DateTimeImmutable($from))->modify('+' . (SOLVANG_BOOKING_MAX_MONTHS_AHEAD + 1) . ' months')->format('Y-m-d');
	$to = min($to, $max_to);

	$response = new WP_REST_Response([
		'from'   => $from,
		'to'     => $to,
		'booked' => $from < $to ? solvang_booking_booked_nights($from, $to) : [],
	]);
	$response->header('Cache-Control', 'no-store'); // availability must never be served stale
	return $response;
}

function solvang_booking_rest_quote(WP_REST_Request $request) {
	$quote = solvang_booking_quote((string) $request['checkIn'], (string) $request['checkOut'], (int) $request['guests'], (array) $request['addons']);
	if (is_wp_error($quote)) {
		return $quote;
	}
	if (!solvang_booking_is_free($request['checkIn'], $request['checkOut'])) {
		return new WP_Error('solvang_taken', 'Those dates are no longer available.', ['status' => 409]);
	}
	return $quote;
}

function solvang_booking_rest_create(WP_REST_Request $request) {
	// Rate limit per IP (hashed; the IP itself is never stored).
	if (solvang_booking_rate_limited('create', SOLVANG_RATE_LIMIT, SOLVANG_RATE_WINDOW)) {
		return new WP_Error('solvang_rate_limited', 'Too many booking attempts. Please wait a few minutes and try again.', ['status' => 429]);
	}

	// Bots fill every field; people never see this one.
	if (trim((string) $request['website']) !== '') {
		return new WP_Error('solvang_rejected', 'Your request could not be processed.', ['status' => 400]);
	}

	// Guest details.
	$name  = sanitize_text_field((string) $request['guestName']);
	$email = sanitize_email((string) $request['guestEmail']);
	$phone = sanitize_text_field((string) $request['guestPhone']);
	$notes = sanitize_textarea_field((string) $request['notes']);
	$arrival = in_array($request['arrivalWindow'], SOLVANG_ARRIVAL_WINDOWS, true) ? $request['arrivalWindow'] : SOLVANG_ARRIVAL_WINDOWS[0];

	$errors = [];
	if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
		$errors['guestName'] = 'Enter the primary guest’s full name.';
	}
	if (!is_email($email)) {
		$errors['guestEmail'] = 'Enter a valid email address for your itinerary and gate PIN.';
	}
	if ($phone !== '' && strlen(preg_replace('/\D/', '', $phone)) < 7) {
		$errors['guestPhone'] = 'Enter at least 7 digits or leave the phone field blank.';
	}
	if (mb_strlen($notes) > 2000 || mb_strlen($phone) > 40) {
		$errors['notes'] = 'Please shorten your notes.';
	}
	if ($errors) {
		return new WP_Error('solvang_invalid_guest', 'Please check the highlighted fields.', ['status' => 400, 'fields' => $errors]);
	}

	$check_in  = (string) $request['checkIn'];
	$check_out = (string) $request['checkOut'];
	$guests    = (int) $request['guests'];

	$quote = solvang_booking_quote($check_in, $check_out, $guests, (array) $request['addons']);
	if (is_wp_error($quote)) {
		return $quote;
	}

	$payments = solvang_stripe_enabled();

	// Check-and-insert under a lock so two guests can't take the same nights at once.
	global $wpdb;
	$lock = 'solvang_booking_' . $wpdb->prefix;
	if (!(int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 10)', $lock))) {
		return new WP_Error('solvang_busy', 'We’re busy processing another booking. Please try again.', ['status' => 503]);
	}
	try {
		if (!solvang_booking_is_free($check_in, $check_out)) {
			return new WP_Error('solvang_taken', 'Sorry, those dates were just booked. Please pick other dates.', ['status' => 409]);
		}

		$code = solvang_reservation_new_code($check_in);
		$post_id = wp_insert_post([
			'post_type'   => SOLVANG_RESERVATION_TYPE,
			'post_status' => 'publish',
			'post_title'  => $code . ' · ' . $name,
		], true);
		if (is_wp_error($post_id)) {
			return new WP_Error('solvang_save_failed', 'We couldn’t save your request. Please try again.', ['status' => 500]);
		}

		solvang_reservation_save_meta($post_id, [
			'code'          => $code,
			'status'        => $payments ? 'unpaid' : 'pending',
			'checkIn'       => $check_in,
			'checkOut'      => $check_out,
			'guests'        => $guests,
			'addons'        => array_column($quote['addons'], 'id'),
			'guestName'     => $name,
			'guestEmail'    => $email,
			'guestPhone'    => $phone,
			'arrivalWindow' => $arrival,
			'notes'         => $notes,
			'total'         => $quote['total'],
			'pricing'       => $quote,
		]);
	} finally {
		$wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
	}

	if (!$payments) {
		do_action('solvang_booking_created', $post_id); // hook for emails
		return new WP_REST_Response(solvang_booking_public_payload(solvang_reservation_get($post_id)), 201);
	}

	// Deposit hold. If Stripe is unreachable, drop the request rather than hold dates unpaid.
	$intent = solvang_stripe_create_deposit($post_id, solvang_reservation_get($post_id));
	if (is_wp_error($intent)) {
		wp_delete_post($post_id, true);
		return new WP_Error('solvang_payment_unavailable', 'Card payments are temporarily unavailable. Please try again in a few minutes.', ['status' => 502]);
	}
	update_post_meta($post_id, '_slv_secret_hash', hash('sha256', $intent['client_secret']));
	return new WP_REST_Response(solvang_booking_public_payload(solvang_reservation_get($post_id)) + [
		'clientSecret' => $intent['client_secret'],
	], 201);
}

/** The browser says the card step finished: check with Stripe, never trust the browser. */
function solvang_booking_rest_payment(WP_REST_Request $request) {
	// Card retries are a handful per guest; anything more is someone probing codes.
	if (solvang_booking_rate_limited('pay', 20, SOLVANG_RATE_WINDOW)) {
		return new WP_Error('solvang_rate_limited', 'Too many attempts. Please wait a few minutes and try again.', ['status' => 429]);
	}
	$post_id = solvang_booking_owned_reservation((string) $request['code'], (string) $request['clientSecret']);
	if (!$post_id) {
		return new WP_Error('solvang_not_found', 'We couldn’t find that request.', ['status' => 404]);
	}
	$r = solvang_reservation_get($post_id);
	if ($r['status'] === 'unpaid' && $r['paymentIntent']) {
		$intent = solvang_stripe_request('GET', 'payment_intents/' . rawurlencode($r['paymentIntent']));
		if (is_wp_error($intent)) {
			return new WP_Error('solvang_payment_unavailable', 'We couldn’t verify your card just now. Please try again.', ['status' => 502]);
		}
		if (($intent['status'] ?? '') !== 'requires_capture' || (int) $intent['amount'] !== (int) round($r['deposit'] * 100)) {
			return new WP_Error('solvang_not_authorized', 'Your card wasn’t authorised. Please try again or use another card.', ['status' => 402]);
		}
		// Card took longer than the payment window: only keep it if the dates are still free.
		if (solvang_reservation_display_status($r) === 'abandoned' && !solvang_booking_is_free($r['checkIn'], $r['checkOut'], $post_id)) {
			solvang_stripe_release($post_id);
			update_post_meta($post_id, '_slv_status', 'abandoned');
			return new WP_Error('solvang_taken', 'Sorry, those dates were booked while you were paying. Your card hold has been released.', ['status' => 409]);
		}
		solvang_booking_mark_authorized($post_id);
		$r = solvang_reservation_get($post_id);
	}
	if (!in_array($r['paymentStatus'], ['authorized', 'captured'], true)) {
		return new WP_Error('solvang_not_authorized', 'This request has no authorised card.', ['status' => 409]);
	}
	return new WP_REST_Response(solvang_booking_public_payload($r));
}

/** Guest changed their mind before paying: free the dates. Proof of ownership = client secret. */
function solvang_booking_rest_abandon(WP_REST_Request $request) {
	if (solvang_booking_rate_limited('abandon', 20, SOLVANG_RATE_WINDOW)) {
		return new WP_REST_Response(['ok' => true]);
	}
	$post_id = solvang_booking_owned_reservation((string) $request['code'], (string) $request['clientSecret']);
	if ($post_id && get_post_meta($post_id, '_slv_status', true) === 'unpaid') {
		solvang_booking_change_status($post_id, 'abandoned');
	}
	return new WP_REST_Response(['ok' => true]); // same answer either way: reveals nothing
}
