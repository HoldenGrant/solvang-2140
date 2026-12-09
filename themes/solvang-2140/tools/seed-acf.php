<?php
/**
 * Copy the built-in content (inc/cabin-defaults.php) into WP Admin → Cabin, so editors start
 * from the real values instead of empty fields. Gallery photos are imported into the Media Library.
 *
 * Run once with WP-CLI from the WordPress root:
 *   wp eval-file wp-content/themes/solvang-2140/tools/seed-acf.php
 * Add --force (wp eval-file … --force) to overwrite fields that already have values.
 */

if (!defined('WP_CLI') || !WP_CLI) {
	exit; // never runnable from the web
}
if (!function_exists('update_field')) {
	WP_CLI::error('ACF Pro must be active.');
}

$force    = in_array('--force', $args ?? [], true);
$defaults = solvang_cabin_defaults();
$written  = 0;

$set = function (string $field, $value) use ($force, &$written) {
	$current = get_field($field, 'option');
	if (!$force && solvang_filled($current)) {
		WP_CLI::log("skip  $field (already set)");
		return;
	}
	update_field($field, $value, 'option');
	$written++;
	WP_CLI::log("set   $field");
};

foreach (solvang_meta_fields() as $key => [$field]) {
	$set($field, $defaults['meta'][$key]);
}
foreach (solvang_rate_fields() as $key => [$field]) {
	$set($field, $defaults['rates'][$key]);
}
foreach ($defaults['seasons'] as $season) {
	$set('cabin_season_' . $season['id'], [
		'name'           => $season['name'],
		'months'         => $season['months'],
		'nightly_from'   => $season['nightlyFrom'],
		'elevation_note' => $season['elevationNote'],
		'highlights'     => implode("\n", $season['highlights']),
	]);
}

// Gallery: import each theme image into the Media Library once (matched by filename).
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$import_image = function (string $url): int {
	$filename = basename($url);
	$existing = get_posts(['post_type' => 'attachment', 'meta_key' => '_solvang_seed_source', 'meta_value' => $filename, 'numberposts' => 1, 'fields' => 'ids']);
	if ($existing) {
		return (int) $existing[0];
	}
	$tmp = wp_tempnam($filename);
	copy(get_template_directory() . '/assets/images/' . $filename, $tmp);
	$id = media_handle_sideload(['name' => $filename, 'tmp_name' => $tmp], 0);
	if (is_wp_error($id)) {
		WP_CLI::warning("Could not import $filename: " . $id->get_error_message());
		return 0;
	}
	update_post_meta($id, '_solvang_seed_source', $filename);
	WP_CLI::log("media $filename → #$id");
	return (int) $id;
};

$set('cabin_gallery', array_map(fn($photo) => [
	'image'   => $import_image($photo['src']),
	'title'   => $photo['title'],
	'space'   => $photo['space'],
	'caption' => $photo['caption'],
	'aspect'  => $photo['aspect'],
], $defaults['gallery']));

$set('cabin_amenities', array_map(fn($group) => [
	'title' => $group['title'],
	'items' => implode("\n", $group['items']),
], $defaults['amenities']));

$set('cabin_addons', array_map(fn($addon) => [
	'name'     => $addon['name'],
	'price'    => $addon['price'],
	'unit'     => $addon['unit'],
	'subtitle' => $addon['subtitle'],
], $defaults['addons']));

$set('cabin_reviews', array_map(fn($review) => [
	'author'    => $review['author'],
	'location'  => $review['location'],
	'stay_date' => $review['stayDate'],
	'quote'     => $review['quote'],
], $defaults['reviews']));

WP_CLI::success("Seeded $written field(s). Edit them in WP Admin → Cabin.");
