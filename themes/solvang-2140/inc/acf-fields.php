<?php
/**
 * WP Admin → Cabin: an ACF Pro options page holding all editable cabin content.
 * Fields are registered in PHP (not the ACF UI) so they live in the theme and in git.
 */

if (!defined('ABSPATH')) {
	exit;
}

/** Simple "details" fields: data key in solvang_cabin()['meta'] => [ACF name, label, type]. */
function solvang_meta_fields(): array {
	return [
		'name'                    => ['cabin_name', 'Cabin name', 'text'],
		'subtitle'                => ['cabin_subtitle', 'Subtitle', 'text'],
		'region'                  => ['cabin_region', 'Region', 'text'],
		'coordinates'             => ['cabin_coordinates', 'Coordinates', 'text'],
		'elevation'               => ['cabin_elevation', 'Elevation (shown in the spec ledger)', 'text'],
		'interiorArea'            => ['cabin_interior_area', 'Interior area', 'text'],
		'maxGuests'               => ['cabin_max_guests', 'Maximum guests', 'number'],
		'bedrooms'                => ['cabin_bedrooms', 'Bedrooms / suites', 'number'],
		'bathrooms'               => ['cabin_bathrooms', 'Bathrooms', 'text'],
		'checkInTime'             => ['cabin_check_in_time', 'Check-in time', 'text'],
		'checkOutTime'            => ['cabin_check_out_time', 'Check-out time', 'text'],
		'email'                   => ['cabin_email', 'Booking email', 'email'],
		'minNights'               => ['cabin_min_nights', 'Minimum nights', 'number'],
		'cleaningFee'             => ['cabin_cleaning_fee', 'Preparation & linen fee (€ per stay)', 'number'],
		'touristTaxPerGuestNight' => ['cabin_tourist_tax', 'Visitor tax (€ per guest per night)', 'number'],
	];
}

/** Business & legal: shown on the Booking Terms / Privacy Policy pages via [cabin field="…"]. */
function solvang_business_fields(): array {
	return [
		'legalName'    => ['cabin_legal_name', 'Legal name (person or company that rents out the cabin)', 'text'],
		'vatNumber'    => ['cabin_vat_number', 'VAT number (Partita IVA)', 'text'],
		'legalAddress' => ['cabin_legal_address', 'Registered address', 'textarea'],
		'cinCode'      => ['cabin_cin_code', 'CIN (Codice Identificativo Nazionale)', 'text'],
		'phone'        => ['cabin_phone', 'Phone (optional, shown on the Contact page)', 'text'],
	];
}

function solvang_rate_fields(): array {
	return [
		'weekendUplift' => ['cabin_weekend_uplift', 'Weekend uplift (€ added to Fri + Sat nights)', 'number'],
		'holidayUplift' => ['cabin_holiday_uplift', 'Holiday uplift (€ added Dec 22 – Jan 4)', 'number'],
	];
}

const SOLVANG_SEASON_IDS = ['winter', 'spring', 'summer', 'autumn'];
const SOLVANG_SEASON_MONTHS = [
	'winter' => 'December – March',
	'spring' => 'April – May',
	'summer' => 'June – September',
	'autumn' => 'October – November',
];

add_action('acf/init', function () {
	if (!function_exists('acf_add_options_page')) {
		return; // ACF free / not active: the site keeps using the built-in defaults
	}

	acf_add_options_page([
		'page_title' => 'Cabin',
		'menu_title' => 'Cabin',
		'menu_slug'  => 'solvang-cabin',
		'capability' => 'edit_posts',
		'icon_url'   => 'dashicons-admin-home',
		'position'   => 3,
		'redirect'   => false,
	]);

	$key = fn(string $name) => 'field_solvang_' . $name;
	$simple = function (array $map) use ($key): array {
		$fields = [];
		foreach ($map as [$name, $label, $type]) {
			$field = ['key' => $key($name), 'name' => $name, 'label' => $label, 'type' => $type, 'wrapper' => ['width' => '50']];
			if ($type === 'number') {
				$field['step'] = 'any';
			}
			$fields[] = $field;
		}
		return $fields;
	};
	$tab = fn(string $name, string $label) => ['key' => $key('tab_' . $name), 'label' => $label, 'type' => 'tab', 'placement' => 'top'];
	$lines_help = 'One per line.';

	$season_groups = [];
	foreach (SOLVANG_SEASON_IDS as $id) {
		$season_groups[] = [
			'key'          => $key('season_' . $id),
			'name'         => 'cabin_season_' . $id,
			'label'        => ucfirst($id) . ' — ' . SOLVANG_SEASON_MONTHS[$id],
			'type'         => 'group',
			'layout'       => 'block',
			'instructions' => 'Its “from” price is the base nightly rate for these months.',
			'sub_fields'   => [
				['key' => $key("season_{$id}_name"), 'name' => 'name', 'label' => 'Name', 'type' => 'text', 'wrapper' => ['width' => '33']],
				['key' => $key("season_{$id}_months"), 'name' => 'months', 'label' => 'Months label', 'type' => 'text', 'wrapper' => ['width' => '33']],
				['key' => $key("season_{$id}_from"), 'name' => 'nightly_from', 'label' => 'Base nightly rate (€)', 'type' => 'number', 'wrapper' => ['width' => '33']],
				['key' => $key("season_{$id}_note"), 'name' => 'elevation_note', 'label' => 'Note', 'type' => 'text'],
				['key' => $key("season_{$id}_highlights"), 'name' => 'highlights', 'label' => 'Highlights', 'type' => 'textarea', 'rows' => 3, 'instructions' => $lines_help],
			],
		];
	}

	acf_add_local_field_group([
		'key'      => 'group_solvang_cabin',
		'title'    => 'Cabin content',
		'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'solvang-cabin']]],
		'style'    => 'seamless',
		'fields'   => array_merge(
			[$tab('details', 'Details')],
			$simple(array_slice(solvang_meta_fields(), 0, 12)),

			[$tab('pricing', 'Pricing & seasons')],
			$simple(array_slice(solvang_meta_fields(), 12)),
			$simple(solvang_rate_fields()),
			$season_groups,

			[$tab('gallery', 'Gallery')],
			[[
				'key'          => $key('gallery'),
				'name'         => 'cabin_gallery',
				'label'        => 'Gallery photos',
				'type'         => 'repeater',
				'layout'       => 'block',
				'min'          => 5,
				'button_label' => 'Add photo',
				'instructions' => 'Keep at least 5. Photos 2–5 also appear in the “A day at 2,140 m” chapters, in that position.',
				'sub_fields'   => [
					['key' => $key('gallery_image'), 'name' => 'image', 'label' => 'Image', 'type' => 'image', 'return_format' => 'array', 'preview_size' => 'medium', 'required' => 1, 'wrapper' => ['width' => '30']],
					['key' => $key('gallery_title'), 'name' => 'title', 'label' => 'Title', 'type' => 'text', 'wrapper' => ['width' => '35']],
					['key' => $key('gallery_space'), 'name' => 'space', 'label' => 'Space / location line', 'type' => 'text', 'wrapper' => ['width' => '35']],
					['key' => $key('gallery_caption'), 'name' => 'caption', 'label' => 'Caption', 'type' => 'textarea', 'rows' => 2],
					['key' => $key('gallery_aspect'), 'name' => 'aspect', 'label' => 'Shape', 'type' => 'select', 'choices' => ['wide' => 'Wide', 'standard' => 'Standard'], 'default_value' => 'standard'],
				],
			]],

			[$tab('amenities', 'Amenities')],
			[[
				'key'          => $key('amenities'),
				'name'         => 'cabin_amenities',
				'label'        => 'Amenity groups',
				'type'         => 'repeater',
				'layout'       => 'block',
				'button_label' => 'Add group',
				'sub_fields'   => [
					['key' => $key('amenities_title'), 'name' => 'title', 'label' => 'Group title', 'type' => 'text'],
					['key' => $key('amenities_items'), 'name' => 'items', 'label' => 'Amenities', 'type' => 'textarea', 'rows' => 5, 'instructions' => $lines_help],
				],
			]],

			[$tab('addons', 'Add-ons')],
			[[
				'key'          => $key('addons'),
				'name'         => 'cabin_addons',
				'label'        => 'Optional alpine additions',
				'type'         => 'repeater',
				'layout'       => 'block',
				'button_label' => 'Add add-on',
				'sub_fields'   => [
					['key' => $key('addons_name'), 'name' => 'name', 'label' => 'Name', 'type' => 'text', 'wrapper' => ['width' => '50']],
					['key' => $key('addons_price'), 'name' => 'price', 'label' => 'Price (€)', 'type' => 'number', 'step' => 'any', 'wrapper' => ['width' => '25']],
					['key' => $key('addons_unit'), 'name' => 'unit', 'label' => 'Charged', 'type' => 'select', 'choices' => ['per stay' => 'Per stay', 'per guest' => 'Per guest'], 'wrapper' => ['width' => '25']],
					['key' => $key('addons_subtitle'), 'name' => 'subtitle', 'label' => 'Description', 'type' => 'textarea', 'rows' => 2],
				],
			]],

			[$tab('business', 'Business & legal')],
			[[
				'key'     => $key('business_intro'),
				'name'    => '',
				'label'   => '',
				'type'    => 'message',
				'message' => 'Used on the Booking Terms and Privacy Policy pages (and the CIN in the footer). Until a field is filled in, those pages show a highlighted reminder in its place.',
			]],
			$simple(solvang_business_fields()),

			[$tab('reviews', 'Guestbook')],
			[[
				'key'          => $key('reviews'),
				'name'         => 'cabin_reviews',
				'label'        => 'Guest reviews',
				'type'         => 'repeater',
				'layout'       => 'block',
				'button_label' => 'Add review',
				'sub_fields'   => [
					['key' => $key('reviews_author'), 'name' => 'author', 'label' => 'Guest name', 'type' => 'text', 'wrapper' => ['width' => '40']],
					['key' => $key('reviews_location'), 'name' => 'location', 'label' => 'From', 'type' => 'text', 'wrapper' => ['width' => '30']],
					['key' => $key('reviews_date'), 'name' => 'stay_date', 'label' => 'Stay date', 'type' => 'text', 'placeholder' => 'February 2026', 'wrapper' => ['width' => '30']],
					['key' => $key('reviews_quote'), 'name' => 'quote', 'label' => 'Quote', 'type' => 'textarea', 'rows' => 3],
				],
			]]
		),
	]);
});
