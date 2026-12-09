<?php
/**
 * The reservation record: a private post type plus meta.
 *
 * Status lifecycle (meta _slv_status):
 *   unpaid    → request saved, guest still entering their card (payments on); holds the
 *               dates for SOLVANG_BOOKING_PAYMENT_MINUTES, then reads "abandoned"
 *   pending   → guest request (card authorised if payments on); holds the dates for SOLVANG_BOOKING_HOLD_HOURS
 *   confirmed → host accepted; dates blocked
 *   declined  → host refused; dates free
 *   blocked   → host-created block (owner stay, phone booking…); dates blocked
 * A pending request older than the hold is shown as "expired" and no longer blocks dates;
 * the hourly sweep (admin.php) then saves that status and releases any card hold.
 */

if (!defined('ABSPATH')) {
	exit;
}

const SOLVANG_RESERVATION_TYPE = 'solvang_reservation';
const SOLVANG_BLOCKING_STATUSES = ['unpaid', 'pending', 'confirmed', 'blocked'];

function solvang_booking_register_post_type(): void {
	register_post_type(SOLVANG_RESERVATION_TYPE, [
		'labels'          => [
			'name'          => 'Reservations',
			'singular_name' => 'Reservation',
			'add_new_item'  => 'Add reservation or date block',
			'edit_item'     => 'Reservation',
			'search_items'  => 'Search reservations',
			'not_found'     => 'No reservations yet.',
			'menu_name'     => 'Reservations',
		],
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'show_in_rest'    => false, // our own REST routes only
		'menu_position'   => 4,
		// Benchmark logo mark (brand/logo/kit); WordPress recolours SVG data URIs to the admin colour scheme.
		'menu_icon'       => 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjQwIDQwIDE3NiAxNzYiPjxwYXRoIGZpbGw9ImJsYWNrIiBkPSJNNTAgNDhIMjA2VjY0SDUwWiIvPjxwYXRoIGZpbGw9ImJsYWNrIiBkPSJNMTI4IDc5TDIwMi40OCAyMDhIMTgyLjg1TDEzNi41IDEyNy43MlYyMDhIMTE5LjVWMTI3LjcyTDczLjE1IDIwOEg1My41MloiLz48L3N2Zz4=',
		'supports'        => ['title'],
		'capability_type' => 'post',
		'map_meta_cap'    => true,
		// Guest names, emails and phones + Confirm (which charges cards): administrators only,
		// not every Contributor/Author/Editor who can write blog posts.
		'capabilities'    => array_fill_keys([
			'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts',
			'publish_posts', 'read_private_posts', 'create_posts',
			'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts',
		], 'manage_options'),
	]);
}
add_action('init', 'solvang_booking_register_post_type');

/** All reservation fields, read from meta. */
function solvang_reservation_get(int $post_id): array {
	$m = fn(string $key) => get_post_meta($post_id, '_slv_' . $key, true);
	return [
		'id'            => $post_id,
		'code'          => (string) $m('code'),
		'status'        => (string) ($m('status') ?: 'pending'),
		'checkIn'       => (string) $m('check_in'),
		'checkOut'      => (string) $m('check_out'),
		'guests'        => (int) $m('guests'),
		'addons'        => (array) ($m('addons') ?: []),
		'guestName'     => (string) $m('guest_name'),
		'guestEmail'    => (string) $m('guest_email'),
		'guestPhone'    => (string) $m('guest_phone'),
		'arrivalWindow' => (string) $m('arrival_window'),
		'notes'         => (string) $m('notes'),
		'total'         => (float) $m('total'),
		'pricing'       => (array) ($m('pricing') ?: []),
		'paymentIntent' => (string) $m('payment_intent'),
		'deposit'       => (float) $m('deposit'),
		'paymentStatus' => (string) $m('payment_status'), // unpaid | authorized | captured | released
		'created'       => get_post_time('U', true, $post_id),
	];
}

/** Status for display: a pending request past its hold reads "expired". */
function solvang_reservation_display_status(array $reservation): string {
	$age = time() - $reservation['created'];
	if ($reservation['status'] === 'pending' && $age > SOLVANG_BOOKING_HOLD_HOURS * HOUR_IN_SECONDS) {
		return 'expired';
	}
	if ($reservation['status'] === 'unpaid' && $age > SOLVANG_BOOKING_PAYMENT_MINUTES * MINUTE_IN_SECONDS) {
		return 'abandoned';
	}
	return $reservation['status'];
}

function solvang_reservation_save_meta(int $post_id, array $fields): void {
	$keys = [
		'code' => 'code', 'status' => 'status', 'checkIn' => 'check_in', 'checkOut' => 'check_out',
		'guests' => 'guests', 'addons' => 'addons', 'guestName' => 'guest_name', 'guestEmail' => 'guest_email',
		'guestPhone' => 'guest_phone', 'arrivalWindow' => 'arrival_window', 'notes' => 'notes',
		'total' => 'total', 'pricing' => 'pricing',
		'paymentIntent' => 'payment_intent', 'deposit' => 'deposit', 'paymentStatus' => 'payment_status',
	];
	foreach ($keys as $field => $meta) {
		if (array_key_exists($field, $fields)) {
			update_post_meta($post_id, '_slv_' . $meta, $fields[$field]);
		}
	}
}

function solvang_reservation_find_by_code(string $code): int {
	$ids = get_posts(['post_type' => SOLVANG_RESERVATION_TYPE, 'post_status' => 'publish', 'meta_key' => '_slv_code', 'meta_value' => $code, 'fields' => 'ids', 'numberposts' => 1]);
	return $ids ? (int) $ids[0] : 0;
}

/** SLV-2027-K4QZ — unique among existing reservations. */
function solvang_reservation_new_code(string $check_in): string {
	$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	do {
		$suffix = '';
		for ($i = 0; $i < 4; $i++) {
			$suffix .= $chars[random_int(0, strlen($chars) - 1)];
		}
		$code = 'SLV-' . substr($check_in, 0, 4) . '-' . $suffix;
		$taken = get_posts(['post_type' => SOLVANG_RESERVATION_TYPE, 'post_status' => 'any', 'meta_key' => '_slv_code', 'meta_value' => $code, 'fields' => 'ids', 'numberposts' => 1]);
	} while ($taken);
	return $code;
}
