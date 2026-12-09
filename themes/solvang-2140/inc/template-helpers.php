<?php
/**
 * Small helpers shared by the template parts.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Print class + data-on/data-off attributes for an element whose look JS toggles.
 * JS calls Solvang.swap(el, true|false) to switch between the two class sets.
 * The classes stay written out here, in PHP, so the Tailwind build can see them.
 */
function solvang_swap(string $base, string $on, string $off, bool $active = false): void {
	printf(
		'class="%s" data-on="%s" data-off="%s"',
		esc_attr(trim($base . ' ' . ($active ? $on : $off))),
		esc_attr($on),
		esc_attr($off)
	);
}

/** "1 guest" / "4 guests". */
function solvang_plural(int $count, string $one, string $many): string {
	return $count . ' ' . ($count === 1 ? $one : $many);
}

/**
 * WebP copy of a photo bundled with the theme (assets/images/name.jpg → name.webp, made with
 * cwebp; about 1/8 the bytes). Any other URL, e.g. a photo uploaded in WP Admin, is returned as-is.
 */
function solvang_webp(string $url): string {
	$base = get_template_directory_uri() . '/assets/images/';
	if (str_starts_with($url, $base) && str_ends_with($url, '.jpg')) {
		$name = substr($url, strlen($base), -4);
		if (is_file(get_template_directory() . "/assets/images/$name.webp")) {
			return $base . $name . '.webp';
		}
	}
	return $url;
}

/**
 * src + srcset + sizes for a photo, so phones download a fraction of the bytes.
 * Uploaded in WP Admin ($attachment_id): WordPress's own resized copies. Bundled with the theme:
 * an 800px WebP and the full-width one. $sizes says how wide the image shows (CSS sizes syntax).
 */
function solvang_img(string $url, string $sizes = '100vw', int $attachment_id = 0): string {
	if ($attachment_id && ($srcset = wp_get_attachment_image_srcset($attachment_id, 'full'))) {
		$src = wp_get_attachment_image_url($attachment_id, 'large') ?: $url;
		return sprintf('src="%s" srcset="%s" sizes="%s"', esc_url($src), esc_attr($srcset), esc_attr($sizes));
	}
	$webp = solvang_webp($url);
	$small = substr($webp, 0, -5) . '-800.webp';
	$file = get_template_directory() . '/assets/images/' . basename($small);
	if ($webp === $url || !is_file($file)) {
		return 'src="' . esc_url($url) . '"';
	}
	$full_width = (int) (getimagesize(get_template_directory() . '/assets/images/' . basename($webp))[0] ?? 0);
	return sprintf('src="%1$s" srcset="%2$s 800w, %1$s %3$dw" sizes="%4$s"', esc_url($webp), esc_url($small), $full_width, esc_attr($sizes));
}

/** One gallery photo's URL for the lightbox: an upload's 1024px copy, or the bundled WebP. */
function solvang_photo_url(array $photo): string {
	if (!empty($photo['id']) && ($large = wp_get_attachment_image_url($photo['id'], 'large'))) {
		return $large;
	}
	return solvang_webp($photo['src']);
}

/**
 * The cabin name split for the logo lockup: [name, trailing number], e.g. ['Solvang', '2140'].
 * The number is '' when the name doesn't end in one.
 */
function solvang_brand_parts(): array {
	$name = (string) solvang_meta('name');
	return preg_match('/^(.*\S)\s+(\d[\d.,]*)$/u', $name, $m) ? [$m[1], $m[2]] : [$name, ''];
}
