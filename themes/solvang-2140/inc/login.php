<?php
/**
 * WP admin login screen in the site's look: stacked logo lockup instead of the WordPress logo
 * (linking to the site, not wordpress.org), stone background, spruce button/focus/links.
 * Styles: assets/css/login.css. Logo: assets/brand/logo-stacked.svg (from brand/logo/kit).
 * Also brands the admin bar (see below).
 */

add_action('login_enqueue_scripts', function () {
	wp_enqueue_style('solvang-login', get_template_directory_uri() . '/assets/css/login.css', ['login'], solvang_asset_version('assets/css/login.css'));
	// Preload the body face so the form doesn't flash the system font.
	printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url(get_template_directory_uri() . '/assets/fonts/plus-jakarta-sans-latin.woff2'));
});

add_filter('login_headerurl', fn() => home_url('/'));
add_filter('login_headertext', fn() => solvang_meta('name'));

/**
 * Admin bar (site and WP admin): the Benchmark mark replaces the house/dashboard icon next to the
 * site name, and the WordPress "W" menu (wordpress.org links only) is removed. The mark is a CSS mask,
 * so it takes the bar's own colours, hover state included. File: assets/brand/logo-mark.svg.
 */
add_action('admin_bar_menu', fn($bar) => $bar->remove_node('wp-logo'), 11);

function solvang_admin_bar_logo_css(): void {
	if (! is_admin_bar_showing()) {
		return;
	}
	$mark = esc_url(get_template_directory_uri() . '/assets/brand/logo-mark.svg');
	wp_add_inline_style('admin-bar', "
		#wpadminbar #wp-admin-bar-site-name > .ab-item:before {
			content: ''; display: inline-block; width: 18px; height: 18px; padding: 0; margin: 7px 8px 0 0; top: 0;
			background-color: currentColor;
			-webkit-mask: url('$mark') center / contain no-repeat; mask: url('$mark') center / contain no-repeat;
		}
		@media screen and (max-width: 782px) {
			#wpadminbar #wp-admin-bar-site-name > .ab-item:before { width: 52px; height: 26px; margin: 4px 0 0; }
		}
	");
}
add_action('wp_enqueue_scripts', 'solvang_admin_bar_logo_css');
add_action('admin_enqueue_scripts', 'solvang_admin_bar_logo_css');
