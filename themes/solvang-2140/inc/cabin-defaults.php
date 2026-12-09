<?php
/**
 * Built-in cabin content. Used for any field left empty in WP Admin → Cabin (ACF),
 * and as the starting values that tools/seed-acf.php writes into ACF.
 */

if (!defined('ABSPATH')) {
	exit;
}

function solvang_cabin_defaults(): array {
	$img = get_template_directory_uri() . '/assets/images/';

	return [
		'meta' => [
			'name'                    => 'Solvang 2140',
			'subtitle'                => 'Private Alpine Refuge',
			'region'                  => 'Val Pusteria · Dolomites, South Tyrol',
			'coordinates'             => '46.5405° N, 12.1357° E',
			'elevation'               => '2,140 M',
			'interiorArea'            => '220 m²',
			'maxGuests'               => 6,
			'bedrooms'                => 3,
			'bathrooms'               => '2.5',
			'minNights'               => 2,
			'cleaningFee'             => 180,
			'touristTaxPerGuestNight' => 3.5,
			'checkInTime'             => '15:00',
			'checkOutTime'            => '11:00',
			'email'                   => 'stay@solvang2140.it',
			// Business & legal: deliberately empty, they must be the owner's real details.
			'legalName'               => '',
			'vatNumber'               => '',
			'legalAddress'            => '',
			'cinCode'                 => '',
			'phone'                   => '',
		],

		'rates' => [
			'weekendUplift' => 80,  // added to Fri + Sat nights
			'holidayUplift' => 140, // added Dec 22 – Jan 4
		],

		'gallery' => [
			[
				'src'     => $img . 'hero-exterior.jpg',
				'title'   => 'South-West Cantilever at Dusk',
				'space'   => 'Exterior · 2,140 m Ridge',
				'caption' => 'Charred larch cladding and board-formed alpine concrete anchored directly into dolomite bedrock.',
				'aspect'  => 'wide',
			],
			[
				'src'     => $img . 'hearth-living.jpg',
				'title'   => 'The Hearth Room',
				'space'   => 'Main Level · 68 m²',
				'caption' => 'Double-height panoramic glazing with a suspended matte-black wood stove and radiant stone floors.',
				'aspect'  => 'wide',
			],
			[
				'src'     => $img . 'master-bedroom.jpg',
				'title'   => 'North Ridge Primary Suite',
				'space'   => 'Upper Level · King Oak Platform',
				'caption' => 'Unfinished larch paneling, Belgian stone-washed linen, and uninterrupted morning views across the valley.',
				'aspect'  => 'standard',
			],
			[
				'src'     => $img . 'cedar-sauna.jpg',
				'title'   => 'Wood-Fired Sauna & Cedar Tub',
				'space'   => 'Snow Terrace · Private Wellness',
				'caption' => 'Glass-fronted Finnish larch sauna and steaming red-cedar soaking tub positioned over the drop-off.',
				'aspect'  => 'standard',
			],
			[
				'src'     => $img . 'dining-kitchen.jpg',
				'title'   => 'Dolomite Stone Kitchen & Table',
				'space'   => 'Main Level · Seats 8',
				'caption' => 'Honed local stone island, induction hearth, espresso bar, and a three-meter brushed larch dining table.',
				'aspect'  => 'standard',
			],
		],

		'amenities' => [
			[
				'title' => 'Architecture & Warmth',
				'items' => [
					'Suspended wood-burning hearth',
					'Geothermal underfloor heating',
					'Triple-glazed panoramic windows',
					'Heated boot & ski gear room',
					'EV charger (22 kW) at private bay',
				],
			],
			[
				'title' => 'Wellness & Outdoors',
				'items' => [
					'Wood-fired panoramic larch sauna',
					'39°C outdoor cedar soaking tub',
					'Direct ski-in / trailhead access',
					'Snowshoes & trekking poles (6 sets)',
					'Stargazing telescope on upper deck',
				],
			],
			[
				'title' => 'Kitchen & Living',
				'items' => [
					'La Marzocco espresso machine',
					'Alto Adige wine cellar (honesty bar)',
					'Starlink high-speed Wi-Fi (250 Mbps)',
					'Vinyl listening corner & library',
					'Washer, dryer & garment steamer',
				],
			],
		],

		'addons' => [
			[
				'id'       => 'sauna-prep',
				'name'     => 'Arrival Sauna & Cedar Tub Ritual',
				'subtitle' => 'Sauna fired to 85°C, cedar tub at 39°C, and mulled alpine cider ready on arrival',
				'price'    => 95,
				'unit'     => 'per stay',
			],
			[
				'id'       => 'larder-stock',
				'name'     => 'South Tyrol Mountain Larder',
				'subtitle' => 'Sourdough, alpine butter, aged mountain cheese, speck, orchard apples, and 2 local wines',
				'price'    => 165,
				'unit'     => 'per stay',
			],
			[
				'id'       => 'alpine-guide',
				'name'     => 'Private IFMGA Mountain Guide',
				'subtitle' => 'Full-day off-piste ski tour or summer via ferrata tailored to your group',
				'price'    => 420,
				'unit'     => 'per stay',
			],
			[
				'id'       => 'private-chef',
				'name'     => 'Hearthside Chef Dinner',
				'subtitle' => 'Four-course seasonal Ladin menu prepared in the cabin kitchen with wine pairings',
				'price'    => 135,
				'unit'     => 'per guest',
			],
		],

		// Order = display order. The ids are fixed: pricing maps months to them.
		'seasons' => [
			[
				'id'            => 'winter',
				'name'          => 'Deep Winter',
				'months'        => 'Dec – Mar',
				'elevationNote' => 'Consistent powder snowpack · Ski-in access',
				'nightlyFrom'   => 820,
				'highlights'    => ['Ski-in ridge trail', 'Twilight wood-fired sauna', 'Hearthside dining'],
			],
			[
				'id'            => 'spring',
				'name'          => 'Alpine Thaw',
				'months'        => 'Apr – May',
				'elevationNote' => 'Quiet valley trails · Crisp bluebird mornings',
				'nightlyFrom'   => 680,
				'highlights'    => ['Spring ski touring', 'Solitude & mist', 'Off-peak rates'],
			],
			[
				'id'            => 'summer',
				'name'          => 'High Ridge Summer',
				'months'        => 'Jun – Sep',
				'elevationNote' => 'Cool 18°C days · Wildflower meadows',
				'nightlyFrom'   => 760,
				'highlights'    => ['Direct Dolomite traverses', 'Open-air cedar soaking', 'Alpine lake swims'],
			],
			[
				'id'            => 'autumn',
				'name'          => 'Golden Larch',
				'months'        => 'Oct – Nov',
				'elevationNote' => 'Amber forests · First frost on the peaks',
				'nightlyFrom'   => 710,
				'highlights'    => ['Larch foliage hikes', 'Törggelen harvest wines', 'Early snowfall'],
			],
		],

		'reviews' => [
			[
				'author'   => 'Henrik & Maja Lindqvist',
				'location' => 'Copenhagen',
				'stayDate' => 'February 2026',
				'quote'    => 'Every detail feels considered without ever feeling staged. Watching snow drift across the limestone wall from the cedar tub after a six-hour tour is something we will talk about for years.',
			],
			[
				'author'   => 'Elena Visconti',
				'location' => 'Milan',
				'stayDate' => 'October 2026',
				'quote'    => 'As an architect I rarely stay somewhere where the joinery and acoustics are this quiet. The morning light hitting the pale larch in the north bedroom is extraordinary.',
			],
			[
				'author'   => 'Thomas Keller-Bauer',
				'location' => 'Zurich',
				'stayDate' => 'August 2026',
				'quote'    => 'We booked four nights with four friends. Direct trailhead access at 2,140 meters meant we were on the ridge before anyone reached the valley lift.',
			],
		],
	];
}
