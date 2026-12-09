<?php
/**
 * solvang_cabin(): the cabin content every template reads.
 * ACF values (WP Admin → Cabin) win; anything empty falls back to solvang_cabin_defaults().
 * Also: nightly-rate pricing and money formatting, mirrored in assets/js/core.js.
 */

if (!defined('ABSPATH')) {
	exit;
}

function solvang_filled($value): bool {
	return $value !== null && $value !== '' && $value !== false && $value !== [];
}

/** Textarea "one per line" → array of non-empty trimmed lines. */
function solvang_lines(?string $text): array {
	return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text))));
}

function solvang_cabin(): array {
	static $cabin = null;
	if ($cabin !== null) {
		return $cabin;
	}

	$cabin = solvang_cabin_defaults();
	if (!function_exists('get_field')) {
		return $cabin;
	}

	$opt = fn(string $name) => get_field($name, 'option');
	$num = fn($v) => (float) $v == (int) $v ? (int) $v : (float) $v;

	// Details + pricing scalars.
	foreach ([['meta', solvang_meta_fields()], ['meta', solvang_business_fields()], ['rates', solvang_rate_fields()]] as [$section, $map]) {
		foreach ($map as $data_key => [$field, , $type]) {
			$value = $opt($field);
			if (solvang_filled($value)) {
				$cabin[$section][$data_key] = $type === 'number' ? $num($value) : $value;
			}
		}
	}

	// Seasons: fixed four, merged field by field.
	foreach ($cabin['seasons'] as &$season) {
		$group = $opt('cabin_season_' . $season['id']);
		if (!is_array($group)) {
			continue;
		}
		foreach (['name' => 'name', 'months' => 'months', 'elevation_note' => 'elevationNote'] as $from => $to) {
			if (solvang_filled($group[$from] ?? null)) {
				$season[$to] = $group[$from];
			}
		}
		if (solvang_filled($group['nightly_from'] ?? null)) {
			$season['nightlyFrom'] = $num($group['nightly_from']);
		}
		if (solvang_lines($group['highlights'] ?? '')) {
			$season['highlights'] = solvang_lines($group['highlights']);
		}
	}
	unset($season);

	// Repeaters: an empty repeater keeps the whole default list.
	$rows = $opt('cabin_gallery');
	if (is_array($rows) && $rows) {
		$cabin['gallery'] = array_map(fn($row) => [
			'src'     => $row['image']['url'] ?? '',
			'id'      => (int) ($row['image']['ID'] ?? 0), // WP Admin upload: its resized copies feed srcset
			'width'   => $row['image']['width'] ?? null,
			'height'  => $row['image']['height'] ?? null,
			'title'   => (string) $row['title'],
			'space'   => (string) $row['space'],
			'caption' => (string) $row['caption'],
			'aspect'  => $row['aspect'] ?: 'standard',
		], $rows);
	}

	$rows = $opt('cabin_amenities');
	if (is_array($rows) && $rows) {
		$cabin['amenities'] = array_map(fn($row) => [
			'title' => (string) $row['title'],
			'items' => solvang_lines($row['items']),
		], $rows);
	}

	$rows = $opt('cabin_addons');
	if (is_array($rows) && $rows) {
		$cabin['addons'] = array_map(fn($row) => [
			'id'       => sanitize_title($row['name']), // stable key for the booking ledger
			'name'     => (string) $row['name'],
			'subtitle' => (string) $row['subtitle'],
			'price'    => $num($row['price'] ?: 0),
			'unit'     => $row['unit'] ?: 'per stay',
		], $rows);
	}

	$rows = $opt('cabin_reviews');
	if (is_array($rows) && $rows) {
		$cabin['reviews'] = array_map(fn($row) => [
			'author'   => (string) $row['author'],
			'location' => (string) $row['location'],
			'stayDate' => (string) $row['stay_date'],
			'quote'    => (string) $row['quote'],
		], $rows);
	}

	return $cabin;
}

/** Shortcut for one meta value, e.g. solvang_meta('name'). */
function solvang_meta(string $key) {
	return solvang_cabin()['meta'][$key] ?? '';
}

// --- Pricing (keep in step with nightlyRate() in assets/js/core.js) ----------------------

const SOLVANG_SEASON_BY_MONTH = [
	1 => 'winter', 2 => 'winter', 3 => 'winter',
	4 => 'spring', 5 => 'spring',
	6 => 'summer', 7 => 'summer', 8 => 'summer', 9 => 'summer',
	10 => 'autumn', 11 => 'autumn',
	12 => 'winter',
];

/** Nightly rate in EUR for a Y-m-d date: season base + holiday uplift + weekend uplift. */
function solvang_nightly_rate(string $iso): float {
	$cabin = solvang_cabin();
	$date  = new DateTimeImmutable($iso);
	$month = (int) $date->format('n');
	$day   = (int) $date->format('j');
	$dow   = (int) $date->format('w'); // 0 = Sun, 5 = Fri, 6 = Sat

	$rate = 760;
	foreach ($cabin['seasons'] as $season) {
		if ($season['id'] === SOLVANG_SEASON_BY_MONTH[$month]) {
			$rate = $season['nightlyFrom'];
		}
	}
	if (($month === 12 && $day >= 22) || ($month === 1 && $day <= 4)) {
		$rate += $cabin['rates']['holidayUplift'];
	}
	if ($dow === 5 || $dow === 6) {
		$rate += $cabin['rates']['weekendUplift'];
	}
	return $rate;
}

/** €820 / €3.50 — whole euros without decimals, otherwise two. */
function solvang_money($amount): string {
	$amount = (float) $amount;
	$decimals = floor($amount) == $amount ? 0 : 2;
	return '€' . number_format($amount, $decimals, '.', ',');
}
