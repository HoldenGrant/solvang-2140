<?php
/**
 * Architectural story + spec ledger (elevation counts up on scroll: assets/js/sections.js).
 */
$meta  = solvang_cabin()['meta'];
$specs = [
	['label' => 'Elevation', 'value' => $meta['elevation'], 'elevation' => true],
	['label' => 'Capacity', 'value' => 'Up to ' . $meta['maxGuests'] . ' guests'],
	['label' => 'Layout', 'value' => $meta['bedrooms'] . ' suites · ' . $meta['bathrooms'] . ' baths'],
	['label' => 'Interior', 'value' => $meta['interiorArea']],
	['label' => 'Wellness', 'value' => 'Larch sauna & cedar tub'],
	['label' => 'Booking', 'value' => 'Entire cabin · Direct'],
];
?>
<section id="story" data-story class="scroll-mt-20 mx-auto max-w-7xl px-5 pt-24 pb-10 sm:px-8 lg:pt-32">
	<div class="grid grid-cols-1 gap-12 lg:grid-cols-12 lg:items-start">
		<div class="story-reveal lg:col-span-5">
			<h2 class="font-display text-4xl leading-[1.04] font-normal tracking-[-0.02em] text-basalt sm:text-5xl lg:text-[3.5rem]">
				Built for slow mornings above the treeline.
			</h2>
		</div>

		<div class="story-reveal max-w-[50ch] space-y-5 text-base leading-[1.7] text-lichen lg:col-span-7">
			<p>
				Perched on a quiet spur of Val Pusteria at
				<span class="font-mono-tabular text-sm text-basalt"><?php echo esc_html($meta['coordinates']); ?></span>,
				<strong class="font-semibold text-basalt"><?php echo esc_html($meta['name']); ?></strong> was completed
				in 2024 by South Tyrolean timber craftsmen using locally felled larch and honed
				dolomite stone. Every window is calibrated to frame the shifting light on the northern
				peaks while keeping the cabin warm, silent, and self-contained.
			</p>
			<p>
				There are no shared corridors, check-in desks, or neighboring roofs. Arrive via the
				heated mountain access road or ski directly down from the ridge—then light the hearth,
				fire the outdoor sauna, and let the elevation set the pace.
			</p>
		</div>
	</div>

	<!-- Unboxed architectural specification ledger -->
	<dl class="spec-ledger mt-16 grid grid-cols-2 gap-x-8 gap-y-8 border-y border-stone-line py-8 sm:grid-cols-3 lg:grid-cols-6">
		<?php foreach ($specs as $spec) : ?>
			<div class="group relative pt-1">
				<span class="absolute -top-8 left-0 h-[2px] w-full origin-left scale-x-0 bg-spruce transition-transform duration-300 group-hover:scale-x-100"></span>
				<dt class="text-[11px] font-medium tracking-[0.14em] text-lichen uppercase"><?php echo esc_html($spec['label']); ?></dt>
				<?php if (!empty($spec['elevation'])) : ?>
					<dd data-elevation class="font-mono-tabular mt-2 text-lg font-medium text-basalt"><?php echo esc_html($spec['value']); ?></dd>
				<?php else : ?>
					<dd class="mt-2 text-base font-medium text-basalt"><?php echo esc_html($spec['value']); ?></dd>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</dl>
</section>
