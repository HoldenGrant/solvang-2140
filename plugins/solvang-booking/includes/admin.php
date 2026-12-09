<?php
/**
 * WP Admin → Reservations: list columns, Confirm/Decline actions, and the edit screen
 * (also used to add host blocks: owner stays, phone bookings, maintenance).
 */

if (!defined('ABSPATH')) {
	exit;
}

const SOLVANG_STATUS_LABELS = [
	'unpaid'    => ['Entering card…', '#8A8F8B'],
	'abandoned' => ['Abandoned (card not completed)', '#8A8F8B'],
	'pending'   => ['Awaiting confirmation', '#B86B2E'],
	'confirmed' => ['Confirmed', '#1E3F32'],
	'declined'  => ['Declined', '#8A8F8B'],
	'blocked'   => ['Blocked by host', '#3D5A80'],
	'expired'   => ['Expired (not confirmed in time)', '#8A8F8B'],
];

function solvang_booking_status_badge(string $status): string {
	[$label, $color] = SOLVANG_STATUS_LABELS[$status] ?? [$status, '#555'];
	return sprintf('<span style="display:inline-block;padding:2px 8px;border-radius:999px;background:%1$s1a;color:%1$s;font-weight:600;font-size:12px">%2$s</span>', esc_attr($color), esc_html($label));
}

function solvang_booking_payment_label(string $payment_status): string {
	return [
		'unpaid'     => 'not authorised',
		'authorized' => 'on hold, not charged',
		'captured'   => 'charged',
		'released'   => 'released',
	][$payment_status] ?? $payment_status;
}

function solvang_booking_money($amount): string {
	return function_exists('solvang_money') ? solvang_money($amount) : '€' . number_format((float) $amount, 2);
}

/**
 * The one place a reservation changes status, so the card always follows:
 * confirmed → deposit charged; declined/expired/abandoned → hold released.
 * Returns true, or a WP_Error whose code is an admin notice key.
 */
function solvang_booking_change_status(int $post_id, string $to) {
	$r = solvang_reservation_get($post_id);
	if ($to === 'confirmed' && !solvang_booking_is_free($r['checkIn'], $r['checkOut'], $post_id)) {
		return new WP_Error('conflict', 'Dates taken.');
	}
	if ($to === 'confirmed') {
		$captured = solvang_stripe_enabled() ? solvang_stripe_capture($post_id) : true;
		if (is_wp_error($captured)) {
			return new WP_Error('capture', $captured->get_error_message());
		}
	} elseif (in_array($to, ['declined', 'expired', 'abandoned'], true) && solvang_stripe_enabled()) {
		solvang_stripe_release($post_id);
	}
	update_post_meta($post_id, '_slv_status', $to);
	do_action('solvang_booking_status_changed', $post_id, $to, $r['status']); // emails.php
	return true;
}

// Hourly: persist expired/abandoned holds and release their cards.
add_action('init', function () {
	if (!wp_next_scheduled('solvang_booking_sweep')) {
		wp_schedule_event(time() + 300, 'hourly', 'solvang_booking_sweep');
	}
});
add_action('solvang_booking_sweep', function () {
	$ids = get_posts([
		'post_type'   => SOLVANG_RESERVATION_TYPE,
		'post_status' => 'publish',
		'numberposts' => -1,
		'fields'      => 'ids',
		'meta_query'  => [['key' => '_slv_status', 'value' => ['pending', 'unpaid'], 'compare' => 'IN']],
	]);
	foreach ($ids as $id) {
		$status = solvang_reservation_display_status(solvang_reservation_get($id));
		if (in_array($status, ['expired', 'abandoned'], true)) {
			solvang_booking_change_status($id, $status);
		}
	}
});

// ---- List table --------------------------------------------------------------------------

add_filter('manage_' . SOLVANG_RESERVATION_TYPE . '_posts_columns', function () {
	return [
		'cb'          => '<input type="checkbox">',
		'title'       => 'Reservation',
		'slv_status'  => 'Status',
		'slv_dates'   => 'Stay',
		'slv_guests'  => 'Guests',
		'slv_contact' => 'Contact',
		'slv_total'   => 'Total',
		'date'        => 'Requested',
	];
});

add_action('manage_' . SOLVANG_RESERVATION_TYPE . '_posts_custom_column', function (string $column, int $post_id) {
	$r = solvang_reservation_get($post_id);
	switch ($column) {
		case 'slv_status':
			echo solvang_booking_status_badge(solvang_reservation_display_status($r));
			break;
		case 'slv_dates':
			if ($r['checkIn'] && $r['checkOut']) {
				$nights = count(solvang_booking_nights($r['checkIn'], $r['checkOut']));
				echo esc_html(wp_date('D j M Y', strtotime($r['checkIn'])) . ' → ' . wp_date('D j M Y', strtotime($r['checkOut'])) . " ($nights nights)");
			}
			break;
		case 'slv_guests':
			echo $r['guests'] ? (int) $r['guests'] : '—';
			break;
		case 'slv_contact':
			if ($r['guestEmail']) {
				printf('<a href="mailto:%1$s">%1$s</a>', esc_attr($r['guestEmail']));
			}
			if ($r['guestPhone']) {
				echo '<br>' . esc_html($r['guestPhone']);
			}
			break;
		case 'slv_total':
			echo $r['total'] ? esc_html(solvang_booking_money($r['total'])) : '—';
			if ($r['deposit']) {
				echo '<br><small>' . esc_html('Deposit ' . solvang_booking_money($r['deposit']) . ' · ' . solvang_booking_payment_label($r['paymentStatus'])) . '</small>';
			}
			break;
	}
}, 10, 2);

add_filter('manage_edit-' . SOLVANG_RESERVATION_TYPE . '_sortable_columns', fn($cols) => $cols + ['slv_dates' => 'slv_check_in']);
add_action('pre_get_posts', function (WP_Query $query) {
	if (is_admin() && $query->is_main_query() && $query->get('orderby') === 'slv_check_in') {
		$query->set('meta_key', '_slv_check_in');
		$query->set('orderby', 'meta_value');
	}
});

// Row actions: Confirm / Decline for pending requests.
add_filter('post_row_actions', function (array $actions, WP_Post $post) {
	if ($post->post_type !== SOLVANG_RESERVATION_TYPE || !current_user_can('edit_post', $post->ID)) {
		return $actions;
	}
	unset($actions['inline hide-if-no-js']); // Quick Edit can't edit our fields
	$status = solvang_reservation_display_status(solvang_reservation_get($post->ID));
	$url = fn(string $to) => wp_nonce_url(admin_url("admin-post.php?action=solvang_set_status&post={$post->ID}&to=$to"), "solvang_status_{$post->ID}");
	if (in_array($status, ['pending', 'expired'], true)) {
		$actions = ['slv_confirm' => '<a href="' . esc_url($url('confirmed')) . '"><strong>Confirm</strong></a>'] + $actions;
	}
	if (in_array($status, ['pending', 'expired', 'confirmed'], true)) {
		$actions['slv_decline'] = '<a href="' . esc_url($url('declined')) . '" style="color:#b32d2e">Decline</a>';
	}
	return $actions;
}, 10, 2);

add_action('admin_post_solvang_set_status', function () {
	$post_id = (int) ($_GET['post'] ?? 0);
	$to = sanitize_key($_GET['to'] ?? '');
	check_admin_referer("solvang_status_$post_id");
	if (!current_user_can('edit_post', $post_id) || get_post_type($post_id) !== SOLVANG_RESERVATION_TYPE || !in_array($to, ['confirmed', 'declined'], true)) {
		wp_die('Not allowed.');
	}
	$was_captured = get_post_meta($post_id, '_slv_payment_status', true) === 'captured';
	$result = solvang_booking_change_status($post_id, $to);
	$notice = is_wp_error($result) ? $result->get_error_code() : ($to === 'declined' && $was_captured ? 'declined_charged' : $to);
	if (is_wp_error($result) && $result->get_error_code() === 'capture') {
		set_transient('solvang_capture_error_' . get_current_user_id(), $result->get_error_message(), 60);
	}
	wp_safe_redirect(add_query_arg('slv_notice', $notice, wp_get_referer() ?: admin_url('edit.php?post_type=' . SOLVANG_RESERVATION_TYPE)));
	exit;
});

add_action('admin_notices', function () {
	$notice = sanitize_key($_GET['slv_notice'] ?? '');
	$messages = [
		'confirmed' => ['success', 'Reservation confirmed. Any card deposit has been charged.'],
		'declined'  => ['info', 'Reservation declined. Its dates are open again and any card hold was released.'],
		'declined_charged' => ['warning', 'Reservation declined and its dates are open again. The deposit had already been charged: refund it in the Stripe Dashboard.'],
		'capture'   => ['error', 'Not confirmed: the deposit couldn’t be charged. The card hold may have expired (Stripe keeps holds for 7 days). Contact the guest for another payment.'],
		'conflict'  => ['error', 'Not confirmed: some of those nights are now taken by another reservation.'],
		'overlap'   => ['error', 'Saved, but these dates overlap another active reservation, so the status was set to Declined. Change the dates or decline the other one.'],
		'baddates'  => ['error', 'Check-out must be after check-in (dates as YYYY-MM-DD).'],
	];
	if (isset($messages[$notice])) {
		$detail = $notice === 'capture' ? get_transient('solvang_capture_error_' . get_current_user_id()) : '';
		printf('<div class="notice notice-%s is-dismissible"><p>%s%s</p></div>', esc_attr($messages[$notice][0]), esc_html($messages[$notice][1]), $detail ? ' <em>Stripe: ' . esc_html($detail) . '</em>' : '');
	}
});

// ---- Edit screen -------------------------------------------------------------------------

add_action('add_meta_boxes_' . SOLVANG_RESERVATION_TYPE, function () {
	add_meta_box('solvang_reservation', 'Stay & guest', 'solvang_booking_meta_box', SOLVANG_RESERVATION_TYPE, 'normal', 'high');
});

function solvang_booking_meta_box(WP_Post $post): void {
	$r = solvang_reservation_get($post->ID);
	$is_new = !$r['code'];
	wp_nonce_field('solvang_save_reservation', 'solvang_reservation_nonce');
	$field = function (string $name, string $label, string $value, string $type = 'text') {
		printf('<p><label style="display:block;font-weight:600;margin-bottom:4px" for="slv_%1$s">%2$s</label><input class="widefat" type="%4$s" id="slv_%1$s" name="slv[%1$s]" value="%3$s"></p>', esc_attr($name), esc_html($label), esc_attr($value), esc_attr($type));
	};
	?>
	<?php if ($is_new) : ?>
		<p>Use this to block dates yourself (owner stay, phone booking, maintenance). The title is just a label for you.</p>
	<?php else : ?>
		<p><strong><?php echo esc_html($r['code']); ?></strong> · <?php echo solvang_booking_status_badge(solvang_reservation_display_status($r)); ?></p>
	<?php endif; ?>

	<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0 16px">
		<?php
		$field('checkIn', 'Check-in', $r['checkIn'], 'date');
		$field('checkOut', 'Check-out', $r['checkOut'], 'date');
		$field('guests', 'Guests', (string) ($r['guests'] ?: ''), 'number');
		$field('guestName', 'Guest name', $r['guestName']);
		$field('guestEmail', 'Email', $r['guestEmail'], 'email');
		$field('guestPhone', 'Phone', $r['guestPhone']);
		?>
	</div>
	<p>
		<label style="display:block;font-weight:600;margin-bottom:4px" for="slv_status">Status</label>
		<select id="slv_status" name="slv[status]">
			<?php
			$options = ['pending', 'confirmed', 'declined', 'blocked'];
			if ($r['status'] && !in_array($r['status'], $options, true)) {
				array_unshift($options, $r['status']); // unpaid/abandoned/expired: keep it as-is unless changed
			}
			foreach ($options as $status) : ?>
				<option value="<?php echo esc_attr($status); ?>" <?php selected($r['status'] ?: ($is_new ? 'blocked' : 'pending'), $status); ?>><?php echo esc_html(SOLVANG_STATUS_LABELS[$status][0]); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<?php if (function_exists('solvang_booking_gate_pin') && !in_array($r['status'], ['blocked'], true) && !$is_new) :
		$own_pin = (string) get_post_meta($post->ID, '_slv_gate_pin', true);
		$default_pin = solvang_arrival_settings()['gate_pin'];
		$arrival_sent = isset(((array) (get_post_meta($post->ID, '_slv_emails', true) ?: []))['arrival']); ?>
		<p>
			<label style="display:block;font-weight:600;margin-bottom:4px" for="slv_gatePin">Gate PIN for this stay</label>
			<input type="text" class="regular-text code" id="slv_gatePin" name="slv[gatePin]" value="<?php echo esc_attr($own_pin); ?>" autocomplete="off" placeholder="<?php echo esc_attr($default_pin ? "Default: $default_pin" : 'No default PIN set'); ?>">
			<span class="description" style="display:block">
				<?php if ($arrival_sent) : ?>Arrival email already sent.
				<?php elseif ($r['status'] === 'confirmed' && $r['checkIn']) : ?>Arrival email goes out <?php echo esc_html(wp_date('D j M Y, H:i', max(time(), solvang_booking_arrival_due($r)))); ?>.
				<?php else : ?>Arrival email goes out <?php echo (int) SOLVANG_ARRIVAL_HOURS; ?> hours before check-in once confirmed.
				<?php endif; ?>
				Leave empty to use the default from <a href="<?php echo esc_url(admin_url('edit.php?post_type=' . SOLVANG_RESERVATION_TYPE . '&page=solvang-arrival')); ?>">Reservations → Arrival</a>.
			</span>
		</p>
	<?php endif; ?>
	<p>
		<label style="display:block;font-weight:600;margin-bottom:4px" for="slv_notes">Notes</label>
		<textarea class="widefat" rows="3" id="slv_notes" name="slv[notes]"><?php echo esc_textarea($r['notes']); ?></textarea>
	</p>

	<?php if (!$is_new && $r['pricing']) :
		$p = $r['pricing']; ?>
		<h4 style="margin-bottom:4px">Price at booking</h4>
		<table class="widefat striped" style="max-width:520px">
			<tr><td><?php echo (int) $p['nights']; ?> nights × <?php echo esc_html(solvang_booking_money($p['averageNightlyRate'])); ?> avg</td><td><?php echo esc_html(solvang_booking_money($p['nightlySubtotal'])); ?></td></tr>
			<?php foreach ($p['addons'] as $addon) : ?>
				<tr><td><?php echo esc_html($addon['name']); ?></td><td><?php echo esc_html(solvang_booking_money($addon['cost'])); ?></td></tr>
			<?php endforeach; ?>
			<tr><td>Preparation &amp; linen</td><td><?php echo esc_html(solvang_booking_money($p['cleaningFee'])); ?></td></tr>
			<tr><td>Visitor tax</td><td><?php echo esc_html(solvang_booking_money($p['touristTax'])); ?></td></tr>
			<tr><th>Total</th><th><?php echo esc_html(solvang_booking_money($p['total'])); ?></th></tr>
		</table>
		<p>Arrival window: <?php echo esc_html($r['arrivalWindow']); ?></p>
		<?php if ($r['paymentIntent']) : ?>
			<p>
				Deposit (<?php echo $r['total'] ? (int) round($r['deposit'] / $r['total'] * 100) : 0; ?>%): <strong><?php echo esc_html(solvang_booking_money($r['deposit'])); ?></strong>,
				<?php echo esc_html(solvang_booking_payment_label($r['paymentStatus'])); ?>
				· <a href="<?php echo esc_url(solvang_stripe_dashboard_url($r['paymentIntent'])); ?>" target="_blank" rel="noopener">View in Stripe</a>
			</p>
		<?php endif; ?>
	<?php endif;

	$emails = (array) (get_post_meta($post->ID, '_slv_emails', true) ?: []);
	if ($emails) :
		$names = [
			'received' => 'Guest: request received', 'confirmed' => 'Guest: stay confirmed', 'declined' => 'Guest: not available',
			'cancelled' => 'Guest: booking cancelled', 'expired' => 'Guest: request expired',
			'arrival' => 'Guest: arrival details & gate PIN',
			'host_new' => 'You: new request', 'host_expired' => 'You: request expired', 'host_reminder' => 'You: arrival reminder',
		]; ?>
		<h4 style="margin-bottom:4px">Emails</h4>
		<ul style="margin-top:0">
			<?php foreach ($emails as $type => $email) : ?>
				<li>
					<?php echo esc_html(($names[$type] ?? $type) . ' · ' . $email['to'] . ' · ' . wp_date('j M Y, H:i', $email['time'])); ?>
					<?php if (!$email['sent']) : ?><strong style="color:#b32d2e"> · not sent: set up email sending (e.g. an SMTP plugin)</strong><?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif;
}

add_action('save_post_' . SOLVANG_RESERVATION_TYPE, function (int $post_id) {
	if (!isset($_POST['solvang_reservation_nonce']) || !wp_verify_nonce($_POST['solvang_reservation_nonce'], 'solvang_save_reservation')) {
		return;
	}
	if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) {
		return;
	}
	$in = wp_unslash($_POST['slv'] ?? []);
	$check_in  = sanitize_text_field($in['checkIn'] ?? '');
	$check_out = sanitize_text_field($in['checkOut'] ?? '');
	$old       = (string) get_post_meta($post_id, '_slv_status', true);
	$status    = in_array($in['status'] ?? '', ['pending', 'confirmed', 'declined', 'blocked'], true) || ($in['status'] ?? '') === $old ? $in['status'] : 'blocked';

	if (!solvang_booking_valid_date($check_in) || !solvang_booking_valid_date($check_out) || $check_out <= $check_in) {
		add_filter('redirect_post_location', fn($url) => add_query_arg('slv_notice', 'baddates', $url));
		return;
	}

	// Never let an edit double-book: an active status needs free nights.
	if (in_array($status, SOLVANG_BLOCKING_STATUSES, true) && !solvang_booking_is_free($check_in, $check_out, $post_id)) {
		$status = 'declined';
		add_filter('redirect_post_location', fn($url) => add_query_arg('slv_notice', 'overlap', $url));
	}

	$fields = [
		'checkIn'    => $check_in,
		'checkOut'   => $check_out,
		'guests'     => max(0, (int) ($in['guests'] ?? 0)),
		'guestName'  => sanitize_text_field($in['guestName'] ?? ''),
		'guestEmail' => sanitize_email($in['guestEmail'] ?? ''),
		'guestPhone' => sanitize_text_field($in['guestPhone'] ?? ''),
		'notes'      => sanitize_textarea_field($in['notes'] ?? ''),
	];
	if (!get_post_meta($post_id, '_slv_code', true)) {
		$fields['code'] = solvang_reservation_new_code($check_in);
	}
	solvang_reservation_save_meta($post_id, $fields);
	if (isset($in['gatePin'])) {
		update_post_meta($post_id, '_slv_gate_pin', sanitize_text_field($in['gatePin']));
	}

	// Status last, through the same path as Confirm/Decline so the card follows.
	if ($status !== $old) {
		$was_captured = get_post_meta($post_id, '_slv_payment_status', true) === 'captured';
		$result = $old === '' ? update_post_meta($post_id, '_slv_status', $status) : solvang_booking_change_status($post_id, $status);
		if (is_wp_error($result)) {
			if ($result->get_error_code() === 'capture') {
				set_transient('solvang_capture_error_' . get_current_user_id(), $result->get_error_message(), 60);
			}
			add_filter('redirect_post_location', fn($url) => add_query_arg('slv_notice', $result->get_error_code(), $url));
		} elseif ($status === 'declined' && $was_captured) {
			add_filter('redirect_post_location', fn($url) => add_query_arg('slv_notice', 'declined_charged', $url));
		}
	}
});
