<?php
/**
 * Dark interactive 2D floor plan synced with room photos, specs and pills.
 * SVG highlight styles: .fp-room[data-selected] rules in assets/css/app.css. Behaviour: sections.js
 */
$img = get_template_directory_uri() . '/assets/images/';

$floor_rooms = [
	[
		'id'          => 'hearth',
		'name'        => 'The Hearth Room',
		'short'       => 'Hearth Room',
		'area'        => '68 m²',
		'level'       => 'Main Level · Double Height',
		'orientation' => 'South-West Panoramic Glass',
		'summary'     => 'Cantilevered over the snow ridge with three walls of triple-glazed alpine glass and a suspended matte-black wood stove.',
		'details'     => [
			'Suspended steel wood-burning fireplace & seasoned beech logs',
			'Custom modular linen seating & South Tyrol wool rugs',
			'Analog turntable, vinyl library & Bang & Olufsen acoustics',
		],
		'image'       => $img . 'hearth-living.jpg',
		'rect'        => [40, 50, 250, 175],
		'label'       => [165, 142],
	],
	[
		'id'          => 'kitchen',
		'name'        => 'Dolomite Kitchen & Table',
		'short'       => 'Kitchen & Dining',
		'area'        => '36 m²',
		'level'       => 'Main Level · Open Hearth',
		'orientation' => 'East Morning Light',
		'summary'     => 'Honed local dolomite stone island, Gaggenau induction hearth, La Marzocco espresso bar, and a three-meter larch dining table.',
		'details'     => [
			'Gaggenau steam oven, induction hearth & La Marzocco Micra',
			'Walk-in Alto Adige wine cellar (honesty bar)',
			'Solid brushed-larch dining table seating eight',
		],
		'image'       => $img . 'dining-kitchen.jpg',
		'rect'        => [290, 50, 185, 175],
		'label'       => [382, 142],
	],
	[
		'id'          => 'primary',
		'name'        => 'North Ridge Primary Suite',
		'short'       => 'Primary Suite',
		'area'        => '38 m²',
		'level'       => 'Upper Wing · Corner Glass',
		'orientation' => 'North-West Peaks',
		'summary'     => 'Unfinished larch paneling, low solid-oak king platform bed in Belgian stone linen, and freestanding basalt soaking tub.',
		'details'     => [
			'Floor-to-ceiling corner window over pine canopy & limestone wall',
			'En-suite freestanding basalt tub & rain shower',
			'Blackout wool drapery & whisper-quiet alpine air exchange',
		],
		'image'       => $img . 'master-bedroom.jpg',
		'rect'        => [40, 225, 195, 145],
		'label'       => [137, 300],
	],
	[
		'id'          => 'west-suite',
		'name'        => 'West Suite & Timber Loft',
		'short'       => 'West Suite & Loft',
		'area'        => '36 m²',
		'level'       => 'Upper Wing · Sleeps 4',
		'orientation' => 'West Twilight Ridge',
		'summary'     => 'Queen alpine suite with private snow balcony paired with two full-size custom timber bunk berths and a dedicated ski drying vestibule.',
		'details'     => [
			'Queen bed with private balcony & en-suite rain shower',
			'Two full-length custom larch berths for adults or children',
			'Heated boot & ski gear room directly off the entry',
		],
		'image'       => $img . 'hero-exterior.jpg',
		'rect'        => [235, 225, 140, 145],
		'label'       => [305, 300],
	],
	[
		'id'          => 'sauna',
		'name'        => 'Sauna & Cedar Terrace',
		'short'       => 'Sauna Terrace',
		'area'        => '42 m²',
		'level'       => 'Heated Slate Deck',
		'orientation' => 'South Valley Drop-Off',
		'summary'     => 'Step from the heated slate terrace into the glass-fronted wood-fired larch sauna and 39°C red-cedar soaking tub overlooking the valley.',
		'details'     => [
			'Wood-fired panoramic Finnish sauna (85°C in 35 minutes)',
			'Thermostatically heated 39°C red-cedar soaking tub',
			'Outdoor cold plunge shower & organic birch oils',
		],
		'image'       => $img . 'cedar-sauna.jpg',
		'rect'        => [375, 225, 100, 145],
		'label'       => [425, 300],
	],
];

// Furniture outlines drawn inside a room's polygon. "accent" shapes turn amber when selected.
$furniture = [
	'hearth'  => '<circle class="fp-accent-stroke" cx="100" cy="105" r="14" fill="none" stroke-width="1.5"/>'
		. '<circle class="fp-accent-fill" cx="100" cy="105" r="4"/>'
		. '<path d="M 145 90 H 255 V 175 H 222 V 120 H 145 Z" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="1"/>',
	'kitchen' => '<rect x="322" y="86" width="118" height="32" rx="2" fill="none" stroke="rgba(255,255,255,0.24)" stroke-width="1"/>'
		. '<rect x="328" y="164" width="106" height="34" rx="2" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="1"/>',
	'primary' => '<rect x="64" y="252" width="74" height="84" rx="2" fill="none" stroke="rgba(255,255,255,0.22)" stroke-width="1"/>'
		. '<rect x="170" y="252" width="44" height="24" rx="12" fill="none" stroke="rgba(255,255,255,0.22)" stroke-width="1"/>',
	'sauna'   => '<circle class="fp-accent-stroke" cx="425" cy="262" r="20" fill="none" stroke-width="1.4"/>'
		. '<rect x="392" y="316" width="66" height="36" rx="2" fill="none" stroke="rgba(255,255,255,0.22)" stroke-width="1"/>',
];
$first = $floor_rooms[0];
?>
<section id="spaces" data-floorplan class="dark-surface scroll-mt-20 border-y border-white/10 bg-night-ink text-white">
	<div class="mx-auto max-w-7xl px-5 py-24 sm:px-8 lg:py-28">
		<div class="mb-12 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
			<div>
				<h2 class="font-display text-4xl font-normal tracking-[-0.02em] text-white sm:text-5xl lg:text-[3.75rem]">
					Step inside <span class="italic text-alpine"><?php echo esc_html(solvang_meta('name')); ?>.</span>
				</h2>
				<p class="mt-3 max-w-xl text-sm leading-relaxed text-white/75 sm:text-base">
					Hover or select any room on the architectural plan to inspect its orientation,
					dimensions, and interior photography.
				</p>
			</div>
			<div class="inline-flex items-center gap-2 font-mono-tabular text-xs tracking-[0.14em] text-white/70 uppercase">
				<?php solvang_icon('compass', 'h-4 w-4 text-alpine'); ?>
				<span><?php echo esc_html(solvang_meta('interiorArea')); ?> Total · Scale 1:100</span>
			</div>
		</div>

		<div class="grid grid-cols-1 gap-8 md:grid-cols-12 md:items-stretch">
			<!-- Interactive SVG floor plan -->
			<div class="relative flex flex-col justify-between rounded-2xl border border-white/12 bg-night-card p-5 sm:p-7 md:col-span-7">
				<div class="mb-4 flex items-center justify-between gap-3 font-mono-tabular text-[11px] tracking-[0.14em] text-white/65 uppercase">
					<span class="whitespace-nowrap max-[379px]:hidden"><span class="hidden lg:inline">Architectural </span>Floor Plan</span>
					<span data-fp-heading class="whitespace-nowrap text-alpine"><?php echo esc_html($first['short'] . ' · ' . $first['area']); ?></span>
				</div>

				<div class="relative mx-auto w-full max-w-[560px]">
					<svg viewBox="0 0 515 415" role="img" aria-label="Interactive architectural floor plan of <?php echo esc_attr(solvang_meta('name')); ?>" class="h-auto w-full select-none">
						<defs>
							<pattern id="fp-grid" width="25" height="25" patternUnits="userSpaceOnUse">
								<path d="M 25 0 L 0 0 0 25" fill="none" stroke="rgba(255,255,255,0.045)" stroke-width="0.75"/>
							</pattern>
						</defs>
						<rect x="20" y="25" width="475" height="365" rx="8" fill="url(#fp-grid)"/>

						<line x1="40" y1="42" x2="475" y2="42" stroke="#B6E2A1" stroke-width="2" stroke-dasharray="6 4" opacity="0.65"/>
						<text class="fp-desk" x="257" y="34" text-anchor="middle" fill="rgba(182, 226, 161, 0.85)" font-size="11" font-family="JetBrains Mono, monospace" letter-spacing="2">
							SOUTH PANORAMIC GLASS WALL · DOLOMITE MASSIF VIEW
						</text>

						<?php foreach ($floor_rooms as $i => $room) :
							[$x, $y, $w, $h] = $room['rect'];
							[$lx, $ly] = $room['label'];
							?>
							<g class="fp-room cursor-pointer outline-none" data-fp-room="<?php echo esc_attr($room['id']); ?>" <?php echo $i === 0 ? 'data-selected' : ''; ?>
								role="button" tabindex="0" aria-pressed="<?php echo $i === 0 ? 'true' : 'false'; ?>"
								aria-label="<?php echo esc_attr('Inspect ' . $room['name'] . ' (' . $room['area'] . ')'); ?>">
								<rect class="fp-rect transition-all duration-300" x="<?php echo (int) $x; ?>" y="<?php echo (int) $y; ?>" width="<?php echo (int) $w; ?>" height="<?php echo (int) $h; ?>" rx="3"/>
								<?php echo $furniture[$room['id']] ?? ''; // static SVG markup defined above ?>
								<g class="fp-desk">
									<text class="fp-label" x="<?php echo (int) $lx; ?>" y="<?php echo (int) $ly - 4; ?>" text-anchor="middle" font-size="11.5" font-family="Plus Jakarta Sans, sans-serif"><?php echo esc_html($room['short']); ?></text>
									<text class="fp-area" x="<?php echo (int) $lx; ?>" y="<?php echo (int) $ly + 13; ?>" text-anchor="middle" font-size="11" font-family="JetBrains Mono, monospace"><?php echo esc_html($room['area']); ?></text>
								</g>
								<?php
								// Phones draw the plan at ~0.6×, so labels are set at ~18.5 units (≈11 px on screen).
								// Names too wide for their room at that size break onto two lines.
								$words = explode(' ', $room['short']);
								$lines = mb_strlen($room['short']) > 11 && count($words) > 1
									? [implode(' ', array_slice($words, 0, (int) ceil(count($words) / 2))), implode(' ', array_slice($words, (int) ceil(count($words) / 2)))]
									: [$room['short']];
								$top = $ly - (count($lines) === 2 ? 14 : 3);
								?>
								<g class="fp-phone" aria-hidden="true">
									<text class="fp-label" x="<?php echo (int) $lx; ?>" y="<?php echo (int) $top; ?>" text-anchor="middle" font-size="18.5" font-family="Plus Jakarta Sans, sans-serif">
										<?php foreach ($lines as $n => $line) : ?><tspan x="<?php echo (int) $lx; ?>" dy="<?php echo $n ? '1.15em' : '0'; ?>"><?php echo esc_html($line); ?></tspan><?php endforeach; ?>
									</text>
									<text class="fp-area" x="<?php echo (int) $lx; ?>" y="<?php echo (int) ($top + 21 * count($lines) + 2); ?>" text-anchor="middle" font-size="18" font-family="JetBrains Mono, monospace"><?php echo esc_html($room['area']); ?></text>
								</g>
							</g>
						<?php endforeach; ?>

						<line x1="40" y1="386" x2="475" y2="386" stroke="rgba(255,255,255,0.2)" stroke-width="1"/>
						<text class="fp-desk" x="257" y="402" text-anchor="middle" fill="rgba(255,255,255,0.55)" font-size="9.5" font-family="JetBrains Mono, monospace" letter-spacing="1.5">
							24.0 M CANTILEVER SPAN · NORTH ENTRY &amp; SKI ROOM
						</text>
					</svg>
				</div>

				<!-- One line at every width, so switching rooms never changes the card's height -->
				<div class="mt-4 flex items-center justify-between gap-3 border-t border-white/10 pt-3 text-xs text-white/65">
					<span class="whitespace-nowrap"><span class="sm:hidden">Tap a room</span><span class="hidden sm:inline">Click or hover any zone to explore</span></span>
					<span data-fp-orientation class="whitespace-nowrap text-right font-mono-tabular text-[11px]"><?php echo esc_html($first['orientation']); ?></span>
				</div>
			</div>

			<!-- Room photo + details: one panel per room, all stacked in one grid cell so the box is
			     always as tall as the longest room (no jump when the text is 2 vs 3 lines);
			     sections.js makes the selected one visible -->
			<div class="grid overflow-hidden rounded-2xl border border-white/12 bg-night-card md:col-span-5">
				<?php foreach ($floor_rooms as $i => $room) : ?>
					<div data-fp-panel="<?php echo esc_attr($room['id']); ?>" <?php echo $i === 0 ? '' : 'aria-hidden="true"'; ?>
						data-heading="<?php echo esc_attr($room['short'] . ' · ' . $room['area']); ?>"
						data-orientation="<?php echo esc_attr($room['orientation']); ?>"
						class="<?php echo $i === 0 ? '' : 'invisible '; ?>flex h-full flex-col justify-between [grid-area:1/1]">
						<div class="relative overflow-hidden bg-black">
							<?php
							// Only the first room's photo loads with the page; the others wait in data-* until the
							// visitor engages with the plan (sections.js). Panels are stacked, so lazy alone isn't enough.
							$img_attrs = solvang_img($room['image'], '(min-width: 768px) 40vw, 100vw');
							if ($i > 0) {
								$img_attrs = preg_replace('/\b(src|srcset|sizes)="/', 'data-$1="', $img_attrs);
							}
							?>
							<img <?php echo $img_attrs; ?> alt="<?php echo esc_attr($room['name']); ?>" loading="lazy" class="fp-photo aspect-[16/10] w-full object-cover">
							<div class="absolute inset-0 bg-gradient-to-t from-night-card via-transparent to-transparent"></div>
							<div class="absolute top-3.5 left-3.5 inline-flex items-center gap-1.5 rounded-full bg-black/65 px-3 py-1 font-mono-tabular text-[11px] text-alpine backdrop-blur-md">
								<?php solvang_icon('maximize-2', 'h-3 w-3'); ?>
								<span><?php echo esc_html($room['area']); ?></span>
							</div>
						</div>

						<div class="fp-copy flex flex-1 flex-col justify-between p-6">
							<div>
								<div class="font-mono-tabular text-[11px] tracking-[0.14em] text-ember uppercase"><?php echo esc_html($room['level']); ?></div>
								<h3 class="mt-1.5 font-display text-3xl font-normal text-white"><?php echo esc_html($room['name']); ?></h3>
								<p class="mt-3 text-sm leading-relaxed text-white/80"><?php echo esc_html($room['summary']); ?></p>
								<ul class="mt-5 space-y-2.5 border-t border-white/10 pt-5">
									<?php foreach ($room['details'] as $detail) : ?>
										<li class="flex items-start gap-2.5 text-xs text-white/85">
											<?php solvang_icon('check', 'mt-0.5 h-3.5 w-3.5 shrink-0 text-alpine'); ?>
											<span><?php echo esc_html($detail); ?></span>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- Room selector pills -->
		<div class="mt-6 flex gap-2.5 overflow-x-auto pb-2">
			<?php foreach ($floor_rooms as $i => $room) : ?>
				<button type="button" data-fp-pill="<?php echo esc_attr($room['id']); ?>" aria-pressed="<?php echo $i === 0 ? 'true' : 'false'; ?>"
					<?php solvang_swap(
						'btn-tactile inline-flex min-h-[44px] shrink-0 cursor-pointer items-center gap-2.5 rounded-full px-4 py-2 text-xs font-semibold transition-all',
						'bg-alpine text-night-ink',
						'border border-white/15 bg-white/[0.04] text-white/85 hover:border-alpine/60 hover:bg-white/[0.08]',
						$i === 0
					); ?>>
					<span><?php echo esc_html($room['short']); ?></span>
					<span <?php solvang_swap('font-mono-tabular text-[11px]', 'text-night-ink/75', 'text-white/55', $i === 0); ?>><?php echo esc_html($room['area']); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
	</div>
</section>
