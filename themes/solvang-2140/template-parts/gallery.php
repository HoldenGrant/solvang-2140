<?php
/**
 * "A day at 2,140 m": pinned cinema sequence on desktop, editorial grid on mobile, and a
 * full-screen lightbox. Photos come from WP Admin → Cabin → Gallery. Behaviour: sections.js
 */
$photos = solvang_cabin()['gallery'];

// Chapters point at gallery photos by position (0-based). Missing photos drop their chapter.
$chapters = array_values(array_filter([
	[
		'photo'   => 2,
		'time'    => '07:10',
		'chapter' => 'Morning Mist',
		'title'   => 'North Ridge Primary Suite',
		'caption' => 'First light across pale brushed larch and misty spruce canopy before the valley wakes.',
	],
	[
		'photo'   => 4,
		'time'    => '13:20',
		'chapter' => 'Dolomite Table',
		'title'   => 'Kitchen & Mountain Larder',
		'caption' => 'Espresso on honed dolomite stone and unhurried lunches overlooking snow-dusted evergreens.',
	],
	[
		'photo'   => 1,
		'time'    => '17:45',
		'chapter' => 'Alpenglow & Hearth',
		'title'   => 'The Hearth Room',
		'caption' => 'Blue hour settles over the massif as seasoned beech crackles inside the suspended steel stove.',
	],
	[
		'photo'   => 3,
		'time'    => '20:30',
		'chapter' => 'Twilight Ritual',
		'title'   => 'Wood-Fired Sauna & Cedar Tub',
		'caption' => '85°C larch sauna and steaming 39°C red-cedar tub suspended above the silent alpine valley.',
	],
], fn($chapter) => isset($photos[$chapter['photo']])));

$first = $chapters[0] ?? null;
$count = count($photos);
?>
<section id="gallery" data-gallery class="scroll-mt-20">
	<?php if ($first) : ?>
		<!-- Desktop: pinned full-bleed cinema sequence -->
		<div data-cinema class="dark-surface relative hidden h-screen w-full overflow-hidden bg-night-hero text-white lg:block">
			<?php foreach ($chapters as $i => $chapter) : ?>
				<div class="cinema-slide absolute inset-0"
					data-photo="<?php echo (int) $chapter['photo']; ?>"
					data-time="<?php echo esc_attr($chapter['time']); ?>"
					data-chapter="<?php echo esc_attr($chapter['chapter']); ?>"
					data-title="<?php echo esc_attr($chapter['title']); ?>"
					data-caption="<?php echo esc_attr($chapter['caption']); ?>">
					<img <?php echo solvang_img($photos[$chapter['photo']]['src'], '100vw', $photos[$chapter['photo']]['id'] ?? 0); ?> alt="<?php echo esc_attr($chapter['title'] . ' — ' . $chapter['caption']); ?>"
						loading="<?php echo $i === 0 ? 'eager' : 'lazy'; ?>" class="cinema-img h-full w-full object-cover will-change-transform">
					<div class="absolute inset-0 bg-gradient-to-t from-night/88 via-night/20 to-night/45"></div>
				</div>
			<?php endforeach; ?>

			<!-- Cinema HUD -->
			<div class="pointer-events-none relative z-20 mx-auto flex h-full max-w-7xl flex-col justify-between px-8 py-12">
				<div class="flex items-center justify-between pt-8">
					<div class="font-mono-tabular text-xs tracking-[0.2em] text-white/80 uppercase">
						A Day at 2,140 M · <span data-cinema-time><?php echo esc_html($first['time']); ?></span>
					</div>
					<button type="button" data-cinema-open data-open-photo="<?php echo (int) $first['photo']; ?>"
						class="pointer-events-auto btn-tactile inline-flex min-h-[40px] cursor-pointer items-center gap-2 rounded-full border border-white/35 bg-black/45 px-4 py-2 text-xs font-medium text-white backdrop-blur-md hover:border-white/70 hover:bg-black/65">
						<?php solvang_icon('expand', 'h-3.5 w-3.5'); ?>
						Open full-screen gallery (<?php echo (int) $count; ?>)
					</button>
				</div>

				<div class="flex items-end justify-between gap-8 pb-2">
					<div class="max-w-xl">
						<div class="font-mono-tabular text-xs tracking-[0.16em] text-ember uppercase">
							<span data-cinema-time><?php echo esc_html($first['time']); ?></span> · <span data-cinema-chapter><?php echo esc_html($first['chapter']); ?></span>
						</div>
						<h2 data-cinema-title class="mt-2 font-display text-5xl leading-[1.02] font-normal text-white"><?php echo esc_html($first['title']); ?></h2>
						<p data-cinema-caption class="mt-3 text-base leading-relaxed text-white/85"><?php echo esc_html($first['caption']); ?></p>
					</div>

					<!-- Chapter progress bars -->
					<div class="flex items-center gap-2.5 pb-2">
						<?php foreach ($chapters as $i => $chapter) : ?>
							<div data-cinema-step class="flex flex-col items-end gap-1.5">
								<span <?php solvang_swap('font-mono-tabular text-[11px] tracking-[0.12em] transition-colors', 'text-white', 'text-white/60', $i === 0); ?>><?php echo esc_html($chapter['time']); ?></span>
								<span <?php solvang_swap('h-[2px] rounded-full transition-all duration-300', 'w-12 bg-ember', 'w-6 bg-white/30', $i === 0); ?>></span>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<!-- Mobile / tablet: editorial stack -->
	<div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 lg:hidden">
		<div class="mb-8 flex items-end justify-between gap-4">
			<h2 class="font-display text-4xl font-normal tracking-[-0.02em] text-basalt">A day at 2,140 m</h2>
			<button type="button" data-open-photo="0" class="inline-flex min-h-[40px] cursor-pointer items-center gap-1.5 text-xs font-semibold text-spruce underline">
				<?php solvang_icon('expand', 'h-3.5 w-3.5'); ?>
				All (<?php echo (int) $count; ?>)
			</button>
		</div>

		<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
			<?php foreach ($chapters as $chapter) : ?>
				<button type="button" data-open-photo="<?php echo (int) $chapter['photo']; ?>" class="group relative cursor-pointer overflow-hidden rounded-[14px] bg-basalt text-left">
					<div class="aspect-[16/10] w-full overflow-hidden">
						<img <?php echo solvang_img($photos[$chapter['photo']]['src'], '(min-width: 640px) 50vw, 100vw', $photos[$chapter['photo']]['id'] ?? 0); ?> alt="<?php echo esc_attr($chapter['title'] . ' — ' . $chapter['caption']); ?>" loading="lazy"
							class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">
					</div>
					<div class="absolute inset-0 bg-gradient-to-t from-black/82 via-transparent to-transparent"></div>
					<div class="absolute inset-x-0 bottom-0 p-4 text-white">
						<div class="font-mono-tabular text-[11px] tracking-[0.14em] text-ember uppercase"><?php echo esc_html($chapter['time'] . ' · ' . $chapter['chapter']); ?></div>
						<h3 class="mt-0.5 font-display text-2xl font-normal"><?php echo esc_html($chapter['title']); ?></h3>
					</div>
				</button>
			<?php endforeach; ?>
		</div>
	</div>

	<!-- Full-screen lightbox (content swapped by sections.js from window.SOLVANG.gallery) -->
	<div data-lightbox hidden role="dialog" aria-modal="true" aria-label="Cabin photo gallery"
		class="dark-surface fixed inset-0 z-50 flex flex-col justify-between bg-night-hero/96 p-4 text-white backdrop-blur-md sm:p-8">
		<div class="flex items-center justify-between">
			<span data-lb-counter class="font-mono-tabular text-xs tracking-[0.18em] text-white/75 uppercase"></span>
			<button type="button" data-lb-close aria-label="Close gallery" class="btn-tactile flex h-11 w-11 cursor-pointer items-center justify-center rounded-full border border-white/25 text-white hover:bg-white/15">
				<?php solvang_icon('x', 'h-5 w-5'); ?>
			</button>
		</div>

		<div class="relative mx-auto my-4 flex max-h-[72vh] w-full max-w-5xl items-center justify-center">
			<button type="button" data-lb-prev aria-label="Previous photo" class="btn-tactile absolute left-2 z-10 flex h-11 w-11 cursor-pointer items-center justify-center rounded-full bg-black/60 text-white backdrop-blur-sm hover:bg-black/85 sm:-left-14">
				<?php solvang_icon('chevron-left', 'h-5 w-5'); ?>
			</button>
			<img data-lb-img src="" alt="" class="max-h-[72vh] w-auto rounded-xl object-contain shadow-[0_24px_60px_rgba(0,0,0,0.6)]">
			<button type="button" data-lb-next aria-label="Next photo" class="btn-tactile absolute right-2 z-10 flex h-11 w-11 cursor-pointer items-center justify-center rounded-full bg-black/60 text-white backdrop-blur-sm hover:bg-black/85 sm:-right-14">
				<?php solvang_icon('chevron-right', 'h-5 w-5'); ?>
			</button>
		</div>

		<div class="mx-auto max-w-2xl text-center">
			<h3 data-lb-title class="font-display text-2xl font-normal sm:text-3xl"></h3>
			<p data-lb-caption class="mt-1.5 text-sm text-white/75"></p>
		</div>
	</div>
</section>
