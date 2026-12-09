<?php
/**
 * Info pages (About, Contact, Privacy Policy, Booking Terms) and the [cabin] shortcode.
 *
 * The pages are ordinary WordPress Pages, edited in WP Admin → Pages. The theme creates
 * them once, the first time an admin opens WP Admin after installing/updating the theme
 * (also on a live server, no WP-CLI needed). Existing pages are never overwritten; the only
 * exception is WordPress's own empty draft "Privacy Policy", which gets filled in.
 *
 * Content lives in inc/page-content/*.html as block markup. Values that must match the
 * site settings (check-in time, minimum stay, deposit %, business details) are written as
 * [cabin field="…"] so the pages stay in sync when WP Admin → Cabin changes, and links
 * between them as [cabin link="contact" text="…"].
 */

if (!defined('ABSPATH')) {
	exit;
}

const SOLVANG_PAGES_VERSION = 2; // bump when adding a page: missing pages get created, existing ones are left alone
const SOLVANG_CANCEL_DAYS = 14; // free cancellation until this many days before check-in (also in assets/js/core.js)

/** slug => title. Content: inc/page-content/{slug}.html */
function solvang_info_pages(): array {
	return [
		'about'          => 'About',
		'contact'        => 'Contact',
		'booking-terms'  => 'Booking Terms',
		'privacy-policy' => 'Privacy Policy',
		'my-booking'     => 'Manage Booking',
	];
}

/** Permalink of one of the info pages, or '' if it doesn't exist / isn't published. */
function solvang_page_url(string $slug): string {
	$page = get_page_by_path($slug);
	return $page && $page->post_status === 'publish' ? (string) get_permalink($page) : '';
}

function solvang_create_info_pages(): void {
	$privacy_id = (int) get_option('wp_page_for_privacy_policy');
	foreach (solvang_info_pages() as $slug => $title) {
		$file = __DIR__ . "/page-content/$slug.html";
		$content = is_readable($file) ? file_get_contents($file) : '';
		$existing = get_page_by_path($slug, OBJECT, 'page');

		if ($existing) {
			// Fill WordPress's own placeholder privacy draft; leave every other page alone.
			if ($slug === 'privacy-policy' && $existing->post_status === 'draft' && (int) $existing->ID === $privacy_id) {
				wp_update_post(['ID' => $existing->ID, 'post_content' => $content, 'post_status' => 'publish', 'post_title' => $title]);
			}
			$id = (int) $existing->ID;
		} else {
			$id = (int) wp_insert_post([
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => $content,
			]);
		}
		if ($slug === 'privacy-policy' && $id) {
			update_option('wp_page_for_privacy_policy', $id); // Settings → Privacy points here
		}
	}
}

add_action('admin_init', function () {
	if ((int) get_option('solvang_pages_version') >= SOLVANG_PAGES_VERSION || !current_user_can('publish_pages')) {
		return;
	}
	solvang_create_info_pages();
	update_option('solvang_pages_version', SOLVANG_PAGES_VERSION);
});

// ---- [cabin field="…"] ----------------------------------------------------------------------

/** Business fields that must be filled in before launch: field => label shown while empty. */
const SOLVANG_REQUIRED_BUSINESS = [
	'legalName'    => 'Legal name',
	'legalAddress' => 'Registered address',
	'vatNumber'    => 'VAT number (Partita IVA)',
	'cinCode'      => 'CIN code',
];

add_shortcode('cabin', function ($atts): string {
	$atts = shortcode_atts(['field' => '', 'link' => '', 'text' => ''], $atts);
	$field = (string) $atts['field'];
	$meta = solvang_cabin()['meta'];

	// [cabin link="contact" text="Send us a message"] → link to one of the info pages.
	if ($atts['link'] !== '') {
		$url = solvang_page_url((string) $atts['link']);
		$text = esc_html($atts['text'] !== '' ? $atts['text'] : $atts['link']);
		return $url ? '<a href="' . esc_url($url) . '">' . $text . '</a>' : $text;
	}

	$special = [
		'deposit'     => function_exists('solvang_booking_deposit_percent') ? solvang_booking_deposit_percent() . '%' : '30%',
		'hold_hours'  => defined('SOLVANG_BOOKING_HOLD_HOURS') ? (string) SOLVANG_BOOKING_HOLD_HOURS : '48',
		'cancel_days' => (string) SOLVANG_CANCEL_DAYS,
		'cleaning'    => solvang_money($meta['cleaningFee']),
		'tax'         => solvang_money($meta['touristTaxPerGuestNight']),
		'email_link'  => sprintf('<a href="mailto:%1$s">%1$s</a>', esc_attr($meta['email'])),
	];
	if (isset($special[$field])) {
		return $special[$field];
	}
	if (!array_key_exists($field, $meta)) {
		return '';
	}
	$value = trim((string) $meta[$field]);
	if ($value === '' && isset(SOLVANG_REQUIRED_BUSINESS[$field])) {
		// Visible on purpose: the page isn't ready for launch until this is filled in.
		return '<mark class="slv-missing">[' . esc_html(SOLVANG_REQUIRED_BUSINESS[$field]) . ': add it in WP Admin → Cabin → Business &amp; legal]</mark>';
	}
	if ($field === 'elevation') {
		$value = preg_replace('/\s*M$/', ' m', $value); // "2,140 M" is a display style; prose wants "2,140 m"
	}
	return nl2br(esc_html($value));
});
