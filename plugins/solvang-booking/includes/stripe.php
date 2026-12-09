<?php
/**
 * Stripe deposit: talks to Stripe's REST API directly (no SDK, no Composer).
 *
 * Flow: guest sends a request → we create a PaymentIntent with capture_method=manual for
 * the deposit → the browser confirms it with Stripe.js (card authorised, not charged) →
 * the reservation becomes "pending". Host clicks Confirm → we capture (charge). Decline,
 * or the 48h hold running out → we cancel (the hold on the card is released).
 *
 * Keys: WP Admin → Reservations → Payments (settings.php), or constants in wp-config.php
 * (SOLVANG_STRIPE_PUBLISHABLE_KEY / _SECRET_KEY / _WEBHOOK_SECRET), which take priority.
 * Without both API keys, payments are off and requests are saved without a card.
 */

if (!defined('ABSPATH')) {
	exit;
}

function solvang_stripe_enabled(): bool {
	return solvang_stripe_key('secret') !== '' && solvang_stripe_key('publishable') !== '';
}

function solvang_stripe_test_mode(): bool {
	return solvang_stripe_enabled() && preg_match('/^(sk|rk)_test_/', solvang_stripe_key('secret')) === 1;
}

/** What the theme's JS needs (window.SOLVANG.payments); null when payments are off. */
function solvang_booking_payments_config(): ?array {
	if (!solvang_stripe_enabled()) {
		return null;
	}
	return [
		'key'            => solvang_stripe_key('publishable'),
		'depositPercent' => solvang_booking_deposit_percent(),
		'currency'       => SOLVANG_BOOKING_CURRENCY,
	];
}

/** Deposit in euros for a stay total, rounded to the cent. */
function solvang_booking_deposit(float $total): float {
	return round($total * solvang_booking_deposit_percent() / 100, 2);
}

/**
 * One Stripe API call. Returns the decoded object, or a WP_Error carrying Stripe's message
 * (for logs/admin) — show guests your own wording, not this.
 */
function solvang_stripe_request(string $method, string $path, array $params = [], string $idempotency_key = '') {
	$headers = ['Authorization' => 'Bearer ' . solvang_stripe_key('secret')];
	if ($idempotency_key !== '') {
		$headers['Idempotency-Key'] = $idempotency_key; // a retried create never makes a second intent
	}
	$url = 'https://api.stripe.com/v1/' . $path;
	if ($method === 'GET' && $params) {
		$url .= '?' . http_build_query($params);
	}
	$response = wp_remote_request($url, [
		'method'  => $method,
		'timeout' => 25,
		'headers' => $headers,
		'body'    => $method === 'GET' ? null : $params,
	]);
	if (is_wp_error($response)) {
		return $response;
	}
	$body = json_decode(wp_remote_retrieve_body($response), true);
	$code = wp_remote_retrieve_response_code($response);
	if ($code >= 400 || !is_array($body)) {
		$message = $body['error']['message'] ?? "Stripe HTTP $code";
		error_log("[solvang-booking] Stripe $method $path failed: $message");
		return new WP_Error('solvang_stripe', $message, ['status' => $code, 'stripe_code' => $body['error']['code'] ?? '']);
	}
	return $body;
}

/** Create the deposit hold for a reservation that was just saved. */
function solvang_stripe_create_deposit(int $post_id, array $reservation) {
	$deposit = solvang_booking_deposit((float) $reservation['total']);
	$intent = solvang_stripe_request('POST', 'payment_intents', [
		'amount'               => (int) round($deposit * 100),
		'currency'             => SOLVANG_BOOKING_CURRENCY,
		'capture_method'       => 'manual',           // authorise now, charge on host confirmation
		'payment_method_types' => ['card'],
		'description'          => get_bloginfo('name') . ' deposit · ' . $reservation['code'],
		'receipt_email'        => $reservation['guestEmail'],
		'metadata'             => [
			'reservation_id'   => $post_id,
			'reservation_code' => $reservation['code'],
			'check_in'         => $reservation['checkIn'],
			'check_out'        => $reservation['checkOut'],
		],
	], 'slv-create-' . $reservation['code']);
	if (is_wp_error($intent)) {
		return $intent;
	}
	solvang_reservation_save_meta($post_id, [
		'paymentIntent' => $intent['id'],
		'deposit'       => $deposit,
		'paymentStatus' => 'unpaid',
	]);
	return $intent;
}

/**
 * The card is authorised: the request becomes a real "pending" hold. Safe to call twice
 * (browser and webhook may both report the same payment).
 */
function solvang_booking_mark_authorized(int $post_id): bool {
	$r = solvang_reservation_get($post_id);
	if ($r['status'] !== 'unpaid') {
		return $r['paymentStatus'] === 'authorized' || $r['paymentStatus'] === 'captured';
	}
	solvang_reservation_save_meta($post_id, ['status' => 'pending', 'paymentStatus' => 'authorized']);
	do_action('solvang_booking_created', $post_id); // hook for emails
	return true;
}

/** Charge the authorised deposit (host confirmed). */
function solvang_stripe_capture(int $post_id) {
	$r = solvang_reservation_get($post_id);
	if (!$r['paymentIntent'] || $r['paymentStatus'] !== 'authorized') {
		return true; // nothing to charge (no card, or already charged)
	}
	$result = solvang_stripe_request('POST', 'payment_intents/' . rawurlencode($r['paymentIntent']) . '/capture', [], 'slv-capture-' . $r['code']);
	if (is_wp_error($result)) {
		return $result;
	}
	solvang_reservation_save_meta($post_id, ['paymentStatus' => 'captured']);
	return true;
}

/** Release the hold on the card (declined, expired, abandoned). */
function solvang_stripe_release(int $post_id): void {
	$r = solvang_reservation_get($post_id);
	if (!$r['paymentIntent'] || !in_array($r['paymentStatus'], ['unpaid', 'authorized'], true)) {
		return;
	}
	$result = solvang_stripe_request('POST', 'payment_intents/' . rawurlencode($r['paymentIntent']) . '/cancel');
	// "Already canceled" is fine too; anything else stays visible in the PHP error log.
	if (!is_wp_error($result) || str_contains($result->get_error_message(), 'canceled')) {
		solvang_reservation_save_meta($post_id, ['paymentStatus' => 'released']);
	}
}

/** Stripe Dashboard link for the admin. */
function solvang_stripe_dashboard_url(string $intent_id): string {
	return 'https://dashboard.stripe.com/' . (solvang_stripe_test_mode() ? 'test/' : '') . 'payments/' . rawurlencode($intent_id);
}

// ---- Stripe.js on the front end ------------------------------------------------------------

add_action('wp_enqueue_scripts', function () {
	// Card fields must come from Stripe's own servers (that's what keeps card numbers off this site).
	if (solvang_stripe_enabled() && (is_front_page() || is_home())) {
		wp_enqueue_script('stripe-js', 'https://js.stripe.com/v3/', [], null, ['in_footer' => true, 'strategy' => 'defer']);
	}
});

// ---- Webhook (backup for when the browser never reports back) -----------------------------

add_action('rest_api_init', function () {
	register_rest_route('solvang/v1', '/stripe-webhook', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'solvang_stripe_webhook',
	]);
});

function solvang_stripe_webhook(WP_REST_Request $request) {
	$secret = solvang_stripe_key('webhook');
	if (!$secret) {
		return new WP_Error('solvang_webhook_off', 'Webhook secret not configured.', ['status' => 400]);
	}
	$payload = $request->get_body();
	if (!solvang_stripe_valid_signature($payload, (string) $request->get_header('stripe-signature'), $secret)) {
		return new WP_Error('solvang_bad_signature', 'Invalid signature.', ['status' => 400]);
	}
	$event = json_decode($payload, true);
	$intent = $event['data']['object'] ?? [];
	$post_id = (int) ($intent['metadata']['reservation_id'] ?? 0);

	if ($post_id && get_post_type($post_id) === SOLVANG_RESERVATION_TYPE
		&& get_post_meta($post_id, '_slv_payment_intent', true) === ($intent['id'] ?? '')) {
		if (($event['type'] ?? '') === 'payment_intent.amount_capturable_updated') {
			solvang_booking_mark_authorized($post_id);
		}
	}
	return new WP_REST_Response(['received' => true]);
}

/** Stripe-Signature: t=timestamp,v1=hmac — HMAC-SHA256 of "t.payload", within 5 minutes. */
function solvang_stripe_valid_signature(string $payload, string $header, string $secret): bool {
	$timestamp = null;
	$signatures = [];
	foreach (explode(',', $header) as $part) {
		[$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
		if ($key === 't') {
			$timestamp = (int) $value;
		} elseif ($key === 'v1') {
			$signatures[] = $value;
		}
	}
	if (!$timestamp || abs(time() - $timestamp) > 300) {
		return false;
	}
	$expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
	foreach ($signatures as $signature) {
		if (hash_equals($expected, $signature)) {
			return true;
		}
	}
	return false;
}
