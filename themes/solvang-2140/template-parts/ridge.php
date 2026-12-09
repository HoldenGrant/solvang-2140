<?php
/**
 * Top-down topographic ridge map with landmark pins and a contextual card. Behaviour: sections.js
 */
$ridge_nodes = [
	['id' => 'cabin', 'name' => 'Solvang 2140 Cabin', 'tag' => 'Primary Refuge', 'distance' => '2,140 m elevation',
		'description' => 'Cantilevered charred-larch structure anchored directly into the south-west limestone spur.', 'x' => 47, 'y' => 44, 'accent' => 'cabin'],
	['id' => 'sauna-deck', 'name' => 'Sauna & Cedar Overlook', 'tag' => 'Private Wellness', 'distance' => '10 m · Heated slate path',
		'description' => 'Glass-fronted larch sauna and steaming 39°C red-cedar tub suspended above the pine drop-off.', 'x' => 61, 'y' => 55, 'accent' => 'cabin'],
	['id' => 'trailhead', 'name' => 'Direct Ski-In / Ridge Trail', 'tag' => 'Backcountry Access', 'distance' => '0 m · Step-out access',
		'description' => 'Ungroomed morning powder traverse in winter; Dolomite Alta Via ridge trail from June to October.', 'x' => 78, 'y' => 34, 'accent' => 'trail'],
	['id' => 'ev-bay', 'name' => 'Heated Drive & 22 kW EV Bay', 'tag' => 'Private Arrival', 'distance' => '35 m · Covered timber bay',
		'description' => 'Geothermally heated private spur off the Val Pusteria road with two sheltered parking bays.', 'x' => 24, 'y' => 66, 'accent' => 'access'],
	['id' => 'vista', 'name' => 'Northern Limestone Overlook', 'tag' => 'Sunset Bench', 'distance' => '120 m · 2 min walk',
		'description' => 'Quiet larch bench facing the Three Peaks massif—ideal for alpenglow and stargazing.', 'x' => 33, 'y' => 26, 'accent' => 'trail'],
];

$site_metrics = [
	['value' => '2,140 m', 'label' => 'Ridge elevation'],
	['value' => '4.5 ha', 'label' => 'Private alpine parcel'],
	['value' => '0 m', 'label' => 'Direct ski-in / trailhead'],
	['value' => '25 min', 'label' => 'To Dobbiaco station'],
];

$trees = [[120, 145, 22], [162, 172, 16], [195, 130, 19], [268, 178, 15], [555, 135, 24], [602, 162, 18], [650, 128, 21], [705, 220, 20],
	[742, 248, 15], [155, 345, 24], [198, 395, 19], [535, 340, 22], [585, 370, 17], [665, 388, 20], [905, 205, 23]];

$first = $ridge_nodes[0];
?>
<section data-ridge class="mx-auto max-w-7xl px-5 py-24 sm:px-8 lg:py-28">
	<div class="mb-10 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
		<div>
			<h2 class="font-display text-4xl font-normal tracking-[-0.02em] text-basalt sm:text-5xl lg:text-[3.5rem]">The ridge plan</h2>
			<p class="mt-2.5 max-w-xl text-sm leading-relaxed text-lichen sm:text-base">
				Four and a half hectares of private larch forest and alpine meadow—no neighboring
				roofs, direct ridge access out the door.
			</p>
		</div>
		<button type="button" data-jump-book class="btn-tactile group inline-flex min-h-[44px] cursor-pointer items-center gap-2 self-start rounded-full bg-spruce px-5 py-2.5 text-xs font-semibold tracking-[0.08em] text-white uppercase hover:bg-spruce-hover sm:self-auto">
			<span>Check open dates</span>
			<?php solvang_icon('arrow-right', 'h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-1'); ?>
		</button>
	</div>

	<div class="relative overflow-hidden rounded-[18px] border border-stone-line bg-[#F6F8F4]">
		<div class="relative"><!-- map + card: card sits below the map on phones, floats over it from sm -->
		<div class="relative aspect-[16/10] w-full min-h-[340px] sm:aspect-[21/10]">
			<svg viewBox="0 0 1000 480" preserveAspectRatio="xMidYMid slice" aria-hidden="true" class="h-full w-full">
				<path d="M -40 120 Q 220 40, 480 110 T 1040 80" fill="none" stroke="#D8E0D6" stroke-width="1.5"/>
				<path d="M -40 205 Q 260 115, 520 190 T 1040 165" fill="none" stroke="#CFD9CC" stroke-width="1.5"/>
				<path d="M -40 295 Q 280 210, 560 280 T 1040 250" fill="none" stroke="#D8E0D6" stroke-width="1.5"/>
				<path d="M -40 385 Q 320 320, 620 375 T 1040 345" fill="none" stroke="#E1E7DF" stroke-width="1.5"/>

				<ellipse cx="845" cy="330" rx="95" ry="48" transform="rotate(-12 845 330)" fill="#DCEAEF" stroke="#BED7E0" stroke-width="1.5"/>
				<text x="845" y="334" text-anchor="middle" fill="#4D7380" font-size="11" font-family="JetBrains Mono, monospace" letter-spacing="1.5">ALPINE TARN</text>

				<path d="M 40 460 C 120 390, 175 340, 240 315 C 315 286, 395 255, 455 220" fill="none" stroke="#E2E6E0" stroke-width="16" stroke-linecap="round"/>
				<path d="M 40 460 C 120 390, 175 340, 240 315 C 315 286, 395 255, 455 220" fill="none" stroke="#B7C2B6" stroke-width="1.5" stroke-dasharray="6 6"/>

				<path d="M 330 125 C 450 155, 620 190, 780 162 C 865 148, 930 120, 990 95" fill="none" stroke="#1E3F32" stroke-width="2" stroke-dasharray="5 5" opacity="0.45"/>

				<?php foreach ($trees as $i => [$cx, $cy, $r]) : ?>
					<circle cx="<?php echo (int) $cx; ?>" cy="<?php echo (int) $cy; ?>" r="<?php echo (int) $r; ?>" fill="<?php echo $i % 2 === 0 ? '#D4E2D1' : '#C5D8C2'; ?>" opacity="0.72"/>
				<?php endforeach; ?>

				<g transform="translate(432, 188) rotate(-10)">
					<rect x="0" y="0" width="82" height="40" rx="4" fill="#1E3F32" stroke="#171C19" stroke-width="2"/>
					<rect x="64" y="34" width="28" height="16" rx="3" fill="#B86B2E" opacity="0.9"/>
				</g>

				<text x="76" y="108" fill="#6D7A71" font-size="12" font-family="JetBrains Mono, monospace">2,160 M</text>
				<text x="76" y="282" fill="#6D7A71" font-size="12" font-family="JetBrains Mono, monospace">2,120 M</text>
			</svg>

			<?php foreach ($ridge_nodes as $i => $node) :
				$selected = $i === 0;
				$pin_off = $node['accent'] === 'cabin'
					? 'border-white bg-alpine text-basalt'
					: 'border-spruce/30 bg-white text-spruce';
				?>
				<button type="button" data-ridge-pin
					data-tag="<?php echo esc_attr($node['tag']); ?>" data-distance="<?php echo esc_attr($node['distance']); ?>"
					data-name="<?php echo esc_attr($node['name']); ?>" data-description="<?php echo esc_attr($node['description']); ?>"
					aria-label="<?php echo esc_attr($node['name'] . ' — ' . $node['distance']); ?>" aria-pressed="<?php echo $selected ? 'true' : 'false'; ?>"
					style="left: <?php echo (int) $node['x']; ?>%; top: <?php echo (int) $node['y']; ?>%"
					<?php solvang_swap('group absolute -translate-x-1/2 -translate-y-1/2 cursor-pointer rounded-full transition-all duration-300', 'z-20 scale-110', 'z-10 hover:scale-110', $selected); ?>>
					<span <?php solvang_swap('flex h-10 w-10 items-center justify-center rounded-full border-2 shadow-md transition-colors', 'border-white bg-spruce text-alpine', $pin_off, $selected); ?>>
						<?php solvang_icon('map-pin', 'h-4 w-4'); ?>
					</span>
				</button>
			<?php endforeach; ?>

			<div class="pointer-events-none absolute top-4 left-4 hidden items-center gap-2 rounded-full border border-mist bg-white/88 px-3 py-1.5 font-mono-tabular text-[11px] font-medium tracking-[0.14em] text-lichen uppercase backdrop-blur-sm sm:inline-flex">
				<?php solvang_icon('compass', 'h-3.5 w-3.5 text-spruce'); ?>
				<span>Hover landmarks to inspect</span>
			</div>
		</div>

		<!-- Contextual card -->
		<div aria-live="polite" class="relative z-30 border-t border-mist bg-white p-5 sm:absolute sm:right-4 sm:bottom-4 sm:w-80 sm:rounded-2xl sm:border sm:bg-white/95 sm:shadow-[0_16px_40px_rgba(23,28,25,0.14)] sm:backdrop-blur-md">
			<div class="flex items-center justify-between">
				<span data-ridge-tag class="inline-flex items-center gap-1.5 rounded-full bg-spruce-soft px-2.5 py-0.5 font-mono-tabular text-[11px] font-semibold text-spruce uppercase"><?php echo esc_html($first['tag']); ?></span>
				<span data-ridge-distance class="font-mono-tabular text-[11px] text-lichen"><?php echo esc_html($first['distance']); ?></span>
			</div>
			<h3 data-ridge-name class="mt-2 font-display text-2xl font-normal text-basalt"><?php echo esc_html($first['name']); ?></h3>
			<p data-ridge-description class="mt-1.5 text-xs leading-relaxed text-lichen"><?php echo esc_html($first['description']); ?></p>
		</div>
		</div>

		<dl class="grid grid-cols-2 divide-x divide-y divide-mist border-t border-mist bg-white sm:grid-cols-4 sm:divide-y-0">
			<?php foreach ($site_metrics as $metric) : ?>
				<div class="px-5 py-5 sm:px-6">
					<dd class="font-display text-3xl font-normal text-basalt sm:text-4xl"><?php echo esc_html($metric['value']); ?></dd>
					<dt class="mt-1 text-xs text-lichen"><?php echo esc_html($metric['label']); ?></dt>
				</div>
			<?php endforeach; ?>
		</dl>
	</div>
</section>
