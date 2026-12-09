<?php
/**
 * Arrival email: gate PIN + directions, 48 hours before check-in.
 *
 * WP Admin → Reservations → Arrival holds the gate PIN, directions and a map link; a single
 * reservation can override the PIN ("Gate PIN for this stay" on its edit screen).
 *
 * When: a confirmed stay becomes due at (check-in day, check-in time, site timezone) − 48 h.
 * The hourly sweep sends every due email; a stay confirmed inside that window gets it the
 * moment it's confirmed. Nothing is sent without a PIN: an admin notice says what's waiting.
 * The PIN only ever goes into this email, never into the public REST answers.
 *
 * Host reminder: a prep sheet to the host N days before check-in at 09:00 (N on the Arrival
 * page, default 2, 0 = off), sent by the same hourly sweep, once per stay.
 */

if (!defined('ABSPATH')) {
	exit;
}

const SOLVANG_ARRIVAL_OPTION = 'solvang_booking_arrival';
const SOLVANG_ARRIVAL_HOURS = 48;
const SOLVANG_HOST_REMINDER_TIME = '09:00';

function solvang_arrival_settings(): array {
	return wp_parse_args((array) get_option(SOLVANG_ARRIVAL_OPTION, []), [
		'gate_pin'   => '',
		'directions' => '',
		'map_url'    => '',
		'host_days'  => 2,
	]);
}

/** The PIN for this stay: its own, else the default from the Arrival page. */
function solvang_booking_gate_pin(array $r): string {
	return trim((string) get_post_meta($r['id'], '_slv_gate_pin', true)) ?: trim(solvang_arrival_settings()['gate_pin']);
}

/** Map link: the one set on the Arrival page, else Google Maps at the cabin's coordinates. */
function solvang_booking_map_url(): string {
	$url = solvang_arrival_settings()['map_url'];
	if ($url) {
		return $url;
	}
	$coords = function_exists('solvang_meta') ? (string) solvang_meta('coordinates') : '';
	if (preg_match('/([\d.]+)\D*([NS])\D+([\d.]+)\D*([EW])/i', $coords, $m)) {
		$lat = (strtoupper($m[2]) === 'S' ? '-' : '') . $m[1];
		$lng = (strtoupper($m[4]) === 'W' ? '-' : '') . $m[3];
		return "https://www.google.com/maps/dir/?api=1&destination=$lat,$lng";
	}
	return '';
}

/** Unix time the arrival email is due: check-in day at check-in time (site timezone) − 48 h. */
function solvang_booking_arrival_due(array $r): int {
	$time = function_exists('solvang_meta') && preg_match('/^\d{1,2}:\d{2}$/', (string) solvang_meta('checkInTime')) ? solvang_meta('checkInTime') : '15:00';
	$check_in = DateTimeImmutable::createFromFormat('Y-m-d H:i', $r['checkIn'] . ' ' . $time, wp_timezone());
	return $check_in ? $check_in->getTimestamp() - SOLVANG_ARRIVAL_HOURS * HOUR_IN_SECONDS : PHP_INT_MAX;
}

/** Confirmed stays checking in within $days days that haven't checked out yet. */
function solvang_booking_upcoming_stays(int $days): array {
	return get_posts([
		'post_type'   => SOLVANG_RESERVATION_TYPE,
		'post_status' => 'publish',
		'numberposts' => -1,
		'fields'      => 'ids',
		'meta_query'  => [
			['key' => '_slv_status', 'value' => 'confirmed'],
			['key' => '_slv_check_in', 'value' => wp_date('Y-m-d', time() + $days * DAY_IN_SECONDS), 'compare' => '<='],
			['key' => '_slv_check_out', 'value' => wp_date('Y-m-d'), 'compare' => '>'],
		],
	]);
}

/** Confirmed stays whose arrival email is due now and not yet sent (until check-out day). */
function solvang_booking_arrivals_due(): array {
	return array_values(array_filter(solvang_booking_upcoming_stays(4), function ($id) {
		$sent = (array) (get_post_meta($id, '_slv_emails', true) ?: []);
		return !isset($sent['arrival']) && time() >= solvang_booking_arrival_due(solvang_reservation_get($id));
	}));
}

function solvang_booking_send_arrival(int $post_id): bool {
	$r = solvang_reservation_get($post_id);
	if ($r['status'] !== 'confirmed' || time() < solvang_booking_arrival_due($r) || solvang_booking_gate_pin($r) === '') {
		return false;
	}
	return solvang_booking_send_email($post_id, 'arrival');
}

/** Unix time the host reminder is due: N days before check-in day, at 09:00 site time. */
function solvang_booking_host_reminder_due(array $r): int {
	$days = (int) solvang_arrival_settings()['host_days'];
	$at = DateTimeImmutable::createFromFormat('Y-m-d H:i', $r['checkIn'] . ' ' . SOLVANG_HOST_REMINDER_TIME, wp_timezone());
	return $days > 0 && $at ? $at->getTimestamp() - $days * DAY_IN_SECONDS : PHP_INT_MAX;
}

add_action('solvang_booking_sweep', function () {
	foreach (solvang_booking_arrivals_due() as $id) {
		solvang_booking_send_arrival($id);
	}
	// Host prep sheet: once per stay, from its due time until check-in day (not after arrival).
	$days = (int) solvang_arrival_settings()['host_days'];
	foreach ($days > 0 ? solvang_booking_upcoming_stays($days + 1) : [] as $id) {
		$r = solvang_reservation_get($id);
		if ($r['checkIn'] >= wp_date('Y-m-d') && time() >= solvang_booking_host_reminder_due($r)) {
			solvang_booking_send_email($id, 'host_reminder'); // the send log stops repeats
		}
	}
}, 20);

// Last-minute stay: confirmed inside the 48 h window → arrival details right after the confirmation.
add_action('solvang_booking_status_changed', function (int $post_id, string $to) {
	if ($to === 'confirmed') {
		solvang_booking_send_arrival($post_id);
	}
}, 20, 2);

// A due email held back for lack of a PIN: say so on every admin screen until it's fixed.
add_action('admin_notices', function () {
	if (!current_user_can('manage_options')) {
		return;
	}
	$waiting = array_filter(solvang_booking_arrivals_due(), fn($id) => solvang_booking_gate_pin(solvang_reservation_get($id)) === '');
	if (!$waiting) {
		return;
	}
	$codes = implode(', ', array_map(fn($id) => solvang_reservation_get($id)['code'], $waiting));
	printf(
		'<div class="notice notice-error"><p><strong>Arrival email not sent: no gate PIN.</strong> %s check%s in within %d hours. Set the PIN in <a href="%s">Reservations → Arrival</a>; it goes out within the hour.</p></div>',
		esc_html($codes),
		count($waiting) === 1 ? 's' : '',
		SOLVANG_ARRIVAL_HOURS,
		esc_url(admin_url('edit.php?post_type=' . SOLVANG_RESERVATION_TYPE . '&page=solvang-arrival'))
	);
});

// ---- Settings page --------------------------------------------------------------------

add_action('admin_menu', function () {
	add_submenu_page('edit.php?post_type=' . SOLVANG_RESERVATION_TYPE, 'Arrival', 'Arrival', 'manage_options', 'solvang-arrival', 'solvang_arrival_page');
});

add_action('admin_init', function () {
	register_setting('solvang_arrival', SOLVANG_ARRIVAL_OPTION, [
		'type'              => 'array',
		'sanitize_callback' => fn($in) => [
			'gate_pin'   => sanitize_text_field((string) ($in['gate_pin'] ?? '')),
			'directions' => sanitize_textarea_field((string) ($in['directions'] ?? '')),
			'map_url'    => esc_url_raw((string) ($in['map_url'] ?? '')),
			'host_days'  => max(0, min(14, (int) ($in['host_days'] ?? 2))),
		],
	]);
});

function solvang_arrival_page(): void {
	if (!current_user_can('manage_options')) {
		return;
	}
	$s = solvang_arrival_settings();
	$name = SOLVANG_ARRIVAL_OPTION;
	?>
	<div class="wrap">
		<h1>Arrival</h1>
		<p>Every confirmed guest is emailed these details <?php echo (int) SOLVANG_ARRIVAL_HOURS; ?> hours before check-in (or straight away when you confirm a stay that starts sooner), together with their dates and arrival window.</p>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields('solvang_arrival'); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="gate_pin">Gate PIN</label></th>
					<td>
						<input type="text" class="regular-text code" id="gate_pin" name="<?php echo esc_attr("{$name}[gate_pin]"); ?>" value="<?php echo esc_attr($s['gate_pin']); ?>" autocomplete="off">
						<p class="description">Used for every stay unless a reservation has its own “Gate PIN for this stay”. Without a PIN, arrival emails wait and a red notice appears here in WP Admin.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="directions">Directions</label></th>
					<td>
						<textarea class="large-text" rows="7" id="directions" name="<?php echo esc_attr("{$name}[directions]"); ?>"><?php echo esc_textarea($s['directions']); ?></textarea>
						<p class="description">How to find the cabin: the turn-off, the road, where the gate and keypad are, where to park. Line breaks are kept.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="map_url">Map link</label></th>
					<td>
						<input type="url" class="large-text code" id="map_url" name="<?php echo esc_attr("{$name}[map_url]"); ?>" value="<?php echo esc_attr($s['map_url']); ?>" placeholder="https://maps.app.goo.gl/…">
						<p class="description">Optional: a Google Maps share link to the gate. Left empty, the email uses the coordinates from Cabin → Details<?php
							$auto = $s['map_url'] ? '' : solvang_booking_map_url();
							echo $auto ? ' (<a href="' . esc_url($auto) . '" target="_blank" rel="noopener">check where that points</a>)' : '';
						?>.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="host_days">Reminder to you</label></th>
					<td>
						<input type="number" min="0" max="14" step="1" class="small-text" id="host_days" name="<?php echo esc_attr("{$name}[host_days]"); ?>" value="<?php echo (int) $s['host_days']; ?>"> days before check-in, at <?php echo esc_html(SOLVANG_HOST_REMINDER_TIME); ?>
						<p class="description">A prep sheet for each confirmed stay (guests, arrival window, add-ons, the guest’s note, balance due) sent to <?php echo esc_html(solvang_booking_host_email()); ?>. 0 turns it off.</p>
					</td>
				</tr>
			</table>
			<?php submit_button('Save arrival details'); ?>
		</form>
	</div>
	<?php
}
