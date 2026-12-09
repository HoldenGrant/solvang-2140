<?php
/**
 * Emails when a reservation changes status.
 *
 *   request in (pending)        → guest: "request received"   + host: "new request"
 *   pending/expired → confirmed → guest: "confirmed"
 *   pending → declined          → guest: "not available"
 *   confirmed → declined        → guest: "cancelled"
 *   pending → expired           → guest: "expired"             + host: "expired unanswered"
 *   48 h before check-in        → guest: gate PIN + directions (arrival.php decides when)
 *   N days before check-in      →                                host: prep-sheet reminder
 * Abandoned card steps and host date blocks send nothing.
 *
 * Each reservation logs what it was sent (meta _slv_emails, shown on its edit screen), and a
 * message type already in the log is never sent again, so a webhook and the browser both
 * reporting the same card, or a status set twice, can't send duplicates.
 */

if (!defined('ABSPATH')) {
	exit;
}

add_action('solvang_booking_created', function (int $post_id) {
	solvang_booking_send_email($post_id, 'received');
	solvang_booking_send_email($post_id, 'host_new');
});

add_action('solvang_booking_status_changed', function (int $post_id, string $to, string $from = '') {
	$types = [
		'confirmed' => ['confirmed'],
		'declined'  => [$from === 'confirmed' ? 'cancelled' : 'declined'],
		'expired'   => ['expired', 'host_expired'],
	][$to] ?? [];
	foreach ($types as $type) {
		solvang_booking_send_email($post_id, $type);
	}
}, 10, 3);

/** Where host notifications go: the booking email in Cabin → Details, else the site admin. */
function solvang_booking_host_email(): string {
	$cabin = function_exists('solvang_meta') ? (string) solvang_meta('email') : '';
	return is_email($cabin) ? $cabin : (string) get_option('admin_email');
}

function solvang_booking_send_email(int $post_id, string $type): bool {
	$log = (array) (get_post_meta($post_id, '_slv_emails', true) ?: []);
	if (isset($log[$type])) {
		return false;
	}
	$r = solvang_reservation_get($post_id);
	$host = str_starts_with($type, 'host_');
	$to = $host ? solvang_booking_host_email() : $r['guestEmail'];
	if (!is_email($to)) {
		return false; // e.g. a phone booking entered without an email
	}
	$message = solvang_booking_email_content($type, $r);
	if (!$message) {
		return false;
	}

	$site = function_exists('solvang_meta') && solvang_meta('name') ? (string) solvang_meta('name') : get_bloginfo('name');
	$from_name = fn() => $site;
	add_filter('wp_mail_from_name', $from_name);
	$headers = ['Content-Type: text/html; charset=UTF-8'];
	if (!$host) {
		$headers[] = 'Reply-To: ' . solvang_booking_host_email(); // guest replies reach the host
	} elseif (is_email($r['guestEmail'])) {
		$headers[] = 'Reply-To: ' . $r['guestEmail'];
	}
	$sent = wp_mail($to, $message['subject'], solvang_booking_email_html($message, $site), $headers);
	remove_filter('wp_mail_from_name', $from_name);

	$log[$type] = ['time' => time(), 'to' => $to, 'sent' => $sent];
	update_post_meta($post_id, '_slv_emails', $log);
	return $sent;
}

/** Subject, heading, paragraphs (HTML, values escaped) and a button for each message type. */
function solvang_booking_email_content(string $type, array $r): ?array {
	$e = 'esc_html';
	$code = $e($r['code']);
	$first = $e(strtok($r['guestName'], ' ') ?: $r['guestName']);
	$deposit = $r['deposit'] > 0 ? solvang_booking_money($r['deposit']) : '';
	$hold_until = wp_date('l j F, H:i T', $r['created'] + SOLVANG_BOOKING_HOLD_HOURS * HOUR_IN_SECONDS);
	$cancel_days = defined('SOLVANG_CANCEL_DAYS') ? (int) SOLVANG_CANCEL_DAYS : 14;
	$cancel_by = $r['checkIn'] ? solvang_booking_email_day('j F Y', $r['checkIn'] . " -$cancel_days days") : '';
	$manage_page = function_exists('solvang_page_url') ? solvang_page_url('my-booking') : '';
	$manage = $manage_page ? ['View your booking', add_query_arg('code', $r['code'], $manage_page)] : null;
	$rebook = ['Choose new dates', home_url('/#book')];
	$hello = "Hello $first,";
	$details = solvang_booking_email_details($r);

	switch ($type) {
		case 'received':
			return [
				'subject'   => "We’ve received your request · {$r['code']}",
				'heading'   => 'Request received',
				'paragraphs' => [
					$hello,
					"Thank you for choosing us. We’ll check your dates and reply by <strong>{$e($hold_until)}</strong>; until then the dates are held for you.",
					$deposit ? "Your card has a hold of <strong>{$e($deposit)}</strong> for the deposit. Nothing is charged unless we confirm, and the hold is released if we can’t." : '',
				],
				'details'   => $details,
				'button'    => $manage,
			];
		case 'confirmed':
			return [
				'subject'   => "Your stay is confirmed · {$r['code']}",
				'heading'   => 'Your stay is confirmed',
				'paragraphs' => [
					$hello,
					'We’re looking forward to having you. Your dates are booked.',
					$deposit ? "The <strong>{$e($deposit)}</strong> deposit has been charged to your card." : '',
					$cancel_by ? "Free cancellation until <strong>{$e($cancel_by)}</strong>. Directions and your gate PIN arrive 48 hours before check-in." : '',
				],
				'details'   => $details,
				'button'    => $manage,
			];
		case 'declined':
			return [
				'subject'   => "About your request · {$r['code']}",
				'heading'   => 'We can’t host you on these dates',
				'paragraphs' => [
					$hello,
					'Thank you for your request. We’re sorry, but the cabin isn’t available for these dates.',
					$deposit ? 'The hold on your card has been released; nothing was charged. Depending on your bank it can take a few days to disappear from your statement.' : '',
					'Other dates may well be free, and we’d love to welcome you another time.',
				],
				'details'   => $details,
				'button'    => $rebook,
			];
		case 'cancelled':
			return [
				'subject'   => "Your booking has been cancelled · {$r['code']}",
				'heading'   => 'Booking cancelled',
				'paragraphs' => [
					$hello,
					'Your booking below has been cancelled.',
					$r['paymentStatus'] === 'captured' ? 'We’ll be in touch about your deposit under our booking terms. Reply to this email with any questions.' : 'Reply to this email with any questions.',
				],
				'details'   => $details,
				'button'    => null,
			];
		case 'expired':
			return [
				'subject'   => "Your request has expired · {$r['code']}",
				'heading'   => 'Your request has expired',
				'paragraphs' => [
					$hello,
					"We’re sorry: we didn’t confirm your request within " . SOLVANG_BOOKING_HOLD_HOURS . ' hours, so it has expired and the dates are no longer held.',
					$deposit ? 'The hold on your card has been released; nothing was charged.' : '',
					'If you’d still like to come, choose your dates again or simply reply to this email.',
				],
				'details'   => $details,
				'button'    => $rebook,
			];
		case 'arrival':
			$pin = function_exists('solvang_booking_gate_pin') ? solvang_booking_gate_pin($r) : '';
			if ($pin === '') {
				return null;
			}
			$arrival = function_exists('solvang_arrival_settings') ? solvang_arrival_settings() : ['directions' => ''];
			$map = solvang_booking_map_url();
			$phone = function_exists('solvang_meta') ? trim((string) solvang_meta('phone')) : '';
			$window = $r['arrivalWindow'] ?: (function_exists('solvang_meta') ? (string) solvang_meta('checkInTime') : '');
			return [
				'subject'    => "Your arrival details · {$r['code']}",
				'heading'    => 'See you soon',
				'paragraphs' => [
					$hello,
					'Here’s everything you need to arrive on <strong>' . $e(solvang_booking_email_day('l j F', $r['checkIn'])) . '</strong>' . ($window ? ', between <strong>' . $e($window) . '</strong>' : '') . '.',
					'<span style="display:block;margin:6px 0 4px;padding:16px 18px;border-radius:12px;background:#EEF1EC;text-align:center">'
						. '<span style="display:block;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#49544D">Gate PIN</span>'
						. '<span style="display:block;margin-top:4px;font-family:Menlo,Consolas,monospace;font-size:30px;font-weight:700;letter-spacing:6px;color:#1E3F32">' . $e($pin) . '</span></span>',
					$arrival['directions'] ? '<strong>Directions</strong><br>' . nl2br($e($arrival['directions'])) : '',
					$phone ? 'Need help on the way? Call or message us on <a href="tel:' . esc_attr(preg_replace('/[^\d+]/', '', $phone)) . '" style="color:#1E3F32;white-space:nowrap">' . $e($phone) . '</a>.' : 'Need help on the way? Just reply to this email.',
					'Please keep the PIN to your group.',
				],
				'details'    => $details,
				'button'     => $map ? ['Open directions in Maps', $map] : $manage,
			];
		case 'host_reminder':
			$days_to = (int) ((new DateTimeImmutable($r['checkIn'], wp_timezone()))->diff(new DateTimeImmutable(wp_date('Y-m-d'), wp_timezone()))->days);
			$when = [0 => 'today', 1 => 'tomorrow'][$days_to] ?? "in $days_to days";
			$addons = array_column((array) ($r['pricing']['addons'] ?? []), 'name');
			$balance = $r['paymentStatus'] === 'captured' ? max(0, $r['total'] - $r['deposit']) : $r['total'];
			$sent = (array) (get_post_meta($r['id'], '_slv_emails', true) ?: []);
			$has_pin = function_exists('solvang_booking_gate_pin') && solvang_booking_gate_pin($r) !== '';
			if (isset($sent['arrival'])) {
				$arrival = 'The guest’s arrival email with the gate PIN went out ' . $e(wp_date('D j M, H:i', $sent['arrival']['time'])) . '.';
			} elseif (!$has_pin) {
				$arrival = '<strong style="color:#9A3412">No gate PIN is set, so the guest’s arrival email is waiting.</strong> Add one in Reservations → Arrival or on the reservation.';
			} else {
				$arrival = 'The guest’s arrival email with the gate PIN goes out ' . $e(wp_date('D j M, H:i', max(time(), solvang_booking_arrival_due($r)))) . '.';
			}
			return [
				'subject'    => 'Arriving ' . $when . ': ' . $r['guestName'] . " · {$r['code']}",
				'heading'    => 'Guests arriving ' . $when,
				'paragraphs' => [
					"<strong>{$e($r['guestName'])}</strong> (" . $e($r['guests'] . ($r['guests'] === 1 ? ' guest' : ' guests')) . ') arrive <strong>' . $e(solvang_booking_email_day('l j F', $r['checkIn'])) . '</strong>' . ($r['arrivalWindow'] ? ' between <strong>' . $e($r['arrivalWindow']) . '</strong>' : '') . '.',
					'Contact: <a href="mailto:' . esc_attr($r['guestEmail']) . '" style="color:#1E3F32">' . $e($r['guestEmail']) . '</a>' . ($r['guestPhone'] ? ' · <a href="tel:' . esc_attr(preg_replace('/[^\d+]/', '', $r['guestPhone'])) . '" style="color:#1E3F32;white-space:nowrap">' . $e($r['guestPhone']) . '</a>' : ''),
					$addons ? '<strong>To prepare:</strong> ' . $e(implode(', ', $addons)) . '.' : 'No add-ons booked.',
					$r['notes'] ? '<em>Note from the guest:</em> ' . nl2br($e($r['notes'])) : '',
					$r['deposit'] > 0 && $r['paymentStatus'] === 'captured'
						? 'Deposit of <strong>' . $e(solvang_booking_money($r['deposit'])) . '</strong> paid; <strong>' . $e(solvang_booking_money($balance)) . '</strong> still to collect.'
						: '<strong>' . $e(solvang_booking_money($balance)) . '</strong> still to collect.',
					$arrival,
				],
				'details'    => $details,
				'button'     => ['Open reservation', admin_url('post.php?action=edit&post=' . $r['id'])],
			];
		case 'host_new':
			return [
				'subject'   => "New booking request · {$r['code']} · " . $r['guestName'],
				'heading'   => 'New booking request',
				'paragraphs' => [
					"<strong>{$e($r['guestName'])}</strong> ({$e($r['guestEmail'])}" . ($r['guestPhone'] ? ', <span style="white-space:nowrap">' . $e($r['guestPhone']) . '</span>' : '') . ') has requested the dates below.',
					$deposit ? "A <strong>{$e($deposit)}</strong> deposit is on hold on their card; it’s charged when you confirm and released if you decline." : '',
					"Please confirm or decline by <strong>{$e($hold_until)}</strong>, after which the request expires automatically.",
					$r['notes'] ? '<em>Note from the guest:</em> ' . nl2br($e($r['notes'])) : '',
				],
				'details'   => $details,
				'button'    => ['Confirm or decline', admin_url('post.php?action=edit&post=' . $r['id'])],
			];
		case 'host_expired':
			return [
				'subject'   => "Request expired unanswered · {$r['code']} · " . $r['guestName'],
				'heading'   => 'A request expired',
				'paragraphs' => [
					"The request from <strong>{$e($r['guestName'])}</strong> wasn’t confirmed within " . SOLVANG_BOOKING_HOLD_HOURS . ' hours, so it expired. The guest has been told, the dates are free again' . ($deposit ? ' and the card hold was released.' : '.'),
					'You can still confirm it from the reservation while the dates are free.',
				],
				'details'   => $details,
				'button'    => ['Open reservation', admin_url('post.php?action=edit&post=' . $r['id'])],
			];
	}
	return null;
}

/** A calendar date ("2027-05-03", "… -14 days") as written, never shifted by a timezone. */
function solvang_booking_email_day(string $format, string $date): string {
	$utc = new DateTimeZone('UTC');
	return wp_date($format, (new DateTimeImmutable($date, $utc))->getTimestamp(), $utc);
}

/** The stay at a glance: reference, dates, guests, total, deposit. */
function solvang_booking_email_details(array $r): string {
	$times = function_exists('solvang_meta') ? [(string) solvang_meta('checkInTime'), (string) solvang_meta('checkOutTime')] : ['', ''];
	$date = fn(string $iso, string $time) => $iso ? solvang_booking_email_day('D j M Y', $iso) . ($time ? " · $time" : '') : '—';
	$nights = $r['checkIn'] && $r['checkOut'] ? count(solvang_booking_nights($r['checkIn'], $r['checkOut'])) : 0;
	$rows = [
		'Reference' => '<span style="font-family:Menlo,Consolas,monospace;letter-spacing:1px">' . esc_html($r['code']) . '</span>',
		'Check-in'  => esc_html($date($r['checkIn'], $r['arrivalWindow'] ?: $times[0])),
		'Check-out' => esc_html($date($r['checkOut'], $times[1] ? 'by ' . $times[1] : '')),
		'Stay'      => esc_html($nights . ($nights === 1 ? ' night' : ' nights') . ' · ' . $r['guests'] . ($r['guests'] === 1 ? ' guest' : ' guests')),
		'Total'     => '<strong>' . esc_html(solvang_booking_money($r['total'])) . '</strong> incl. VAT',
	];
	if ($r['deposit'] > 0) {
		$rows['Deposit'] = esc_html(solvang_booking_money($r['deposit']) . ' · ' . solvang_booking_payment_label($r['paymentStatus']));
	}
	$html = '';
	foreach ($rows as $label => $value) {
		$html .= '<tr><td style="padding:7px 0;border-top:1px solid #E1E6E0;font-size:13px;color:#5B665F;width:110px;vertical-align:top">' . $label . '</td>'
			. '<td style="padding:7px 0;border-top:1px solid #E1E6E0;font-size:14px;color:#171C19">' . $value . '</td></tr>';
	}
	return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 4px;border-bottom:1px solid #E1E6E0">' . $html . '</table>';
}

/** One simple, table-based layout that holds up in Gmail, Outlook and Apple Mail. */
/**
 * Email header: the logo as a 2× PNG (most mail apps won't show SVG). Defaults to the theme's
 * assets/brand/logo-email.png; filter 'solvang_booking_email_logo_url' to point elsewhere, or return ''
 * to fall back to the plain-text name. The alt text is styled so it still reads well when images are blocked.
 */
function solvang_booking_email_logo(string $site): string {
	$file = get_template_directory() . '/assets/brand/logo-email.png';
	$url  = apply_filters('solvang_booking_email_logo_url', file_exists($file) ? get_template_directory_uri() . '/assets/brand/logo-email.png' : '');
	if (! $url) {
		return '<span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#49544D">' . esc_html($site) . '</span>';
	}
	return sprintf(
		'<a href="%s" style="text-decoration:none"><img src="%s" width="200" height="45" alt="%s" style="display:block;border:0;width:200px;height:auto;max-width:100%%;font-size:14px;letter-spacing:3px;text-transform:uppercase;color:#1E3F32"></a>',
		esc_url(home_url('/')),
		esc_url($url),
		esc_attr($site)
	);
}

function solvang_booking_email_html(array $m, string $site): string {
	$paragraphs = implode('', array_map(
		fn($p) => '<p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#2E3631">' . $p . '</p>',
		array_filter($m['paragraphs'])
	));
	$details = $m['details'] ?? '';
	$button = $m['button'] ? sprintf(
		'<p style="margin:24px 0 4px"><a href="%s" style="display:inline-block;background:#1E3F32;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:12px 22px;border-radius:10px">%s</a></p>',
		esc_url($m['button'][1]),
		esc_html($m['button'][0])
	) : '';
	$footer = esc_html($site) . ' · ' . esc_html(wp_parse_url(home_url(), PHP_URL_HOST));

	return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html($m['subject']) . '</title></head>'
		. '<body style="margin:0;padding:0;background:#EEF1EC;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Helvetica,Arial,sans-serif">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#EEF1EC"><tr><td align="center" style="padding:32px 16px">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px">'
		. '<tr><td style="padding:0 4px 18px">' . solvang_booking_email_logo($site) . '</td></tr>'
		. '<tr><td style="background:#ffffff;border-radius:14px;padding:32px 28px">'
		. '<h1 style="margin:0 0 20px;font-family:Georgia,\'Times New Roman\',serif;font-weight:normal;font-size:26px;line-height:1.2;color:#171C19">' . esc_html($m['heading']) . '</h1>'
		. $paragraphs . $details . $button
		. '</td></tr>'
		. '<tr><td style="padding:16px 4px;font-size:12px;line-height:1.5;color:#5B665F">' . $footer . '</td></tr>'
		. '</table></td></tr></table></body></html>';
}
