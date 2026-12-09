<?php
/**
 * Enqueues the theme's static CSS and JS. No build step and no Node.js on the server:
 * every file here is plain CSS/JS that ships with the theme.
 *
 * assets/css/app.css is precompiled Tailwind. To add a class that isn't in it yet,
 * write the CSS in assets/css/custom.css, or regenerate app.css (see tools/tailwind/README.md).
 */

if (!defined('ABSPATH')) {
	exit;
}

/** Version string for cache-busting: the file's modification time. */
function solvang_asset_version(string $relative): string {
	$path = get_template_directory() . '/' . $relative;
	return file_exists($path) ? (string) filemtime($path) : '1';
}

add_action('wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri();

	// Fonts are self-hosted: @font-face in app.css (tools/tailwind/input.css), files in assets/fonts.
	wp_enqueue_style('solvang-app', "$uri/assets/css/app.css", [], solvang_asset_version('assets/css/app.css'));
	wp_enqueue_style('solvang-custom', "$uri/assets/css/custom.css", ['solvang-app'], solvang_asset_version('assets/css/custom.css'));

	// Vendor libraries, served from the theme (no CDN).
	$footer = ['in_footer' => true, 'strategy' => 'defer'];
	wp_enqueue_script('gsap', "$uri/assets/js/vendor/gsap.min.js", [], '3.15.1', $footer);
	wp_enqueue_script('gsap-scrolltrigger', "$uri/assets/js/vendor/ScrollTrigger.min.js", ['gsap'], '3.15.1', $footer);
	wp_enqueue_script('lenis', "$uri/assets/js/vendor/lenis.min.js", [], '1.3.30', $footer);

	// Theme scripts. core.js first: shared state, pricing, helpers. Homepage-only sections
	// load only there; the contact form script only on the Contact page.
	$scripts = [
		'solvang-core' => ['core.js', ['gsap', 'gsap-scrolltrigger', 'lenis']],
		'solvang-nav'  => ['nav.js', ['solvang-core']],
	];
	if (is_front_page()) {
		$scripts += [
			'solvang-hero'     => ['hero.js', ['solvang-core']],
			'solvang-sections' => ['sections.js', ['solvang-core']],
			'solvang-booking'  => ['booking.js', ['solvang-core']],
		];
	}
	if (is_page('contact')) {
		$scripts['solvang-contact'] = ['contact.js', ['solvang-core']];
	}
	if (is_page('my-booking')) {
		$scripts['solvang-lookup'] = ['lookup.js', ['solvang-core']];
	}
	$scripts['solvang-footer'] = ['footer.js', ['solvang-core']];
	foreach ($scripts as $handle => [$file, $deps]) {
		wp_enqueue_script($handle, "$uri/assets/js/$file", $deps, solvang_asset_version("assets/js/$file"), $footer);
	}

	// Data the scripts need (content itself is already in the HTML).
	$cabin = solvang_cabin();
	wp_add_inline_script('solvang-core', 'window.SOLVANG = ' . wp_json_encode([
		'meta'    => $cabin['meta'],
		'rates'   => $cabin['rates'],
		'seasons' => array_map(fn($s) => ['id' => $s['id'], 'nightlyFrom' => $s['nightlyFrom']], $cabin['seasons']),
		'addons'  => $cabin['addons'],
		'gallery' => array_map(fn($p) => ['src' => solvang_photo_url($p), 'title' => $p['title'], 'space' => $p['space'], 'caption' => $p['caption']], $cabin['gallery']),
		// Booking API from the solvang-booking plugin; null = plugin off, calendar runs as a demo.
		'api'     => function_exists('solvang_booking_api_url') ? solvang_booking_api_url() : null,
		'home'    => home_url('/'), // "Reserve" buttons on other pages go to home_url + #book
		// Stripe deposit (publishable key + %), null when the plugin has no Stripe keys.
		'payments' => function_exists('solvang_booking_payments_config') ? solvang_booking_payments_config() : null,
	]) . ';', 'before');
});

// Preload the body face and the display serif (both styles: the hero wordmark is part italic),
// so the first paint uses them instead of swapping in. The mono face loads on demand.
add_action('wp_head', function () {
	foreach (['plus-jakarta-sans-latin', 'cormorant-garamond-latin', 'cormorant-garamond-italic-latin'] as $font) {
		printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url(get_template_directory_uri() . "/assets/fonts/$font.woff2"));
	}
}, 2);

// Favicons from the logo kit (small-size cut of the Benchmark mark), on every screen: the site,
// WP admin and the login page. A Site Icon set in WP Admin → Appearance → Customize → Site Identity
// takes over (WordPress prints its own tags then), so these only fill the gap.
function solvang_favicon_tags(): void {
	if (has_site_icon()) {
		return;
	}
	$dir = get_template_directory_uri() . '/assets/brand';
	printf('<link rel="icon" href="%s" sizes="48x48">' . "\n", esc_url("$dir/favicon.ico"));
	printf('<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url("$dir/favicon.svg"));
	printf('<link rel="apple-touch-icon" href="%s">' . "\n", esc_url("$dir/apple-touch-icon.png"));
}
add_action('wp_head', 'solvang_favicon_tags', 3);
add_action('admin_head', 'solvang_favicon_tags');
add_action('login_head', 'solvang_favicon_tags');
