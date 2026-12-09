<?php
/**
 * Theme supports and removal of default WordPress front-end output the React app doesn't use.
 */

if (!defined('ABSPATH')) {
	exit;
}

add_action('after_setup_theme', function () {
	add_theme_support('title-tag');      // WordPress prints <title>; set it in Settings → General
	add_theme_support('post-thumbnails');
	add_theme_support('html5', ['script', 'style']);
});

// Emoji detection script + styles: ~15 KB the site never uses.
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');

// Block-editor CSS: the front end is React, not blocks.
add_action('wp_enqueue_scripts', function () {
	wp_dequeue_style('wp-block-library');
	wp_dequeue_style('global-styles');
	wp_dequeue_style('classic-theme-styles');
}, 100);

// Resized copies of uploaded JPEGs are saved as WebP (about a third smaller); the original
// upload is kept as it is. Existing uploads: Tools → Regenerate Thumbnails, or `wp media regenerate`.
add_filter('image_editor_output_format', function (array $formats): array {
	$formats['image/jpeg'] = 'image/webp';
	return $formats;
});
