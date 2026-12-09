<?php
/**
 * Plugin Name: Solvang Booking
 * Description: Direct reservations for Solvang 2140: availability, server-side pricing, and a reservations admin. Works with the Solvang 2140 theme.
 * Version:     0.2.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Text Domain: solvang-booking
 */

if (!defined('ABSPATH')) {
	exit;
}

const SOLVANG_BOOKING_VERSION = '0.2.0';
const SOLVANG_BOOKING_HOLD_HOURS = 48;   // unconfirmed requests block dates this long
const SOLVANG_BOOKING_MAX_NIGHTS = 30;
const SOLVANG_BOOKING_MAX_MONTHS_AHEAD = 12;
const SOLVANG_BOOKING_DEPOSIT_PERCENT = 30; // default; editable in Reservations → Payments
const SOLVANG_BOOKING_CURRENCY = 'eur';
const SOLVANG_BOOKING_PAYMENT_MINUTES = 30; // dates held this long while the guest enters their card

require_once __DIR__ . '/includes/reservations.php';
require_once __DIR__ . '/includes/availability.php';
require_once __DIR__ . '/includes/pricing.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/stripe.php';
require_once __DIR__ . '/includes/rest.php';
require_once __DIR__ . '/includes/contact.php';
require_once __DIR__ . '/includes/lookup.php';
require_once __DIR__ . '/includes/emails.php';
require_once __DIR__ . '/includes/arrival.php';
require_once __DIR__ . '/includes/admin.php';

/** The theme checks this to switch its calendar from demo dates to the real API. */
function solvang_booking_api_url(): string {
	return rest_url('solvang/v1/');
}

register_activation_hook(__FILE__, function () {
	solvang_booking_register_post_type();
	flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function () {
	wp_clear_scheduled_hook('solvang_booking_sweep');
});
