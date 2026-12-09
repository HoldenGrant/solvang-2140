<?php
/**
 * Amenities matrix, Four Seasons ledger (click → calendar jumps to that season) and guestbook.
 * All content: WP Admin → Cabin.
 */
$cabin = solvang_cabin();
?>
<div data-seasons-wrap>
	<!-- Amenities -->
	<section class="border-b border-mist bg-white">
		<div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 lg:py-20">
			<div class="grid grid-cols-1 gap-10 md:grid-cols-3">
				<?php foreach ($cabin['amenities'] as $group) : ?>
					<div>
						<h3 class="font-display text-2xl font-normal text-basalt"><?php echo esc_html($group['title']); ?></h3>
						<ul class="mt-4 space-y-2.5">
							<?php foreach ($group['items'] as $item) : ?>
								<li class="group flex items-center gap-2.5 text-sm text-lichen transition-all duration-200 hover:translate-x-1 hover:text-basalt">
									<span class="h-1.5 w-1.5 rounded-full bg-spruce transition-all duration-200 group-hover:scale-150 group-hover:bg-amber-hearth"></span>
									<?php echo esc_html($item); ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- Four seasons ledger -->
	<section id="seasons" class="scroll-mt-20 mx-auto max-w-7xl px-5 py-24 sm:px-8 lg:py-28">
		<div class="mb-12 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
			<h2 class="font-display text-4xl font-normal tracking-[-0.02em] text-basalt sm:text-5xl lg:text-[3.5rem]">Four distinct seasons on the ridge</h2>
			<p class="text-sm text-lichen">Select any season to jump directly to its open calendar dates</p>
		</div>

		<div class="seasons-ledger divide-y divide-stone-line border-y border-stone-line">
			<?php foreach ($cabin['seasons'] as $season) : ?>
				<button type="button" data-season="<?php echo esc_attr($season['id']); ?>"
					class="season-row group grid w-full cursor-pointer grid-cols-1 items-center gap-4 px-4 py-7 text-left transition-all duration-300 hover:bg-spruce hover:px-6 hover:text-white md:grid-cols-12">
					<div class="font-mono-tabular text-xs tracking-[0.14em] text-lichen uppercase transition-colors group-hover:text-ember md:col-span-2"><?php echo esc_html($season['months']); ?></div>
					<div class="md:col-span-3">
						<h3 class="font-display text-3xl font-normal tracking-[-0.015em] text-basalt transition-colors group-hover:text-white"><?php echo esc_html($season['name']); ?></h3>
					</div>
					<div class="md:col-span-4">
						<p class="text-sm text-lichen transition-colors group-hover:text-white/85"><?php echo esc_html($season['elevationNote']); ?></p>
						<p class="mt-1 text-xs text-lichen transition-colors group-hover:text-white/65"><?php echo esc_html(implode(' · ', $season['highlights'])); ?></p>
					</div>
					<div class="flex items-center justify-between md:col-span-3 md:justify-end md:gap-6">
						<span class="font-mono-tabular text-sm font-medium text-spruce transition-colors group-hover:text-white">
							from <?php echo esc_html(solvang_money($season['nightlyFrom'])); ?>
							<span class="font-sans text-xs font-normal opacity-70"> / night</span>
						</span>
						<span class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-spruce/25 text-spruce transition-all duration-300 group-hover:translate-x-1 group-hover:border-white/40 group-hover:bg-white group-hover:text-basalt">
							<?php solvang_icon('arrow-right', 'h-4 w-4'); ?>
						</span>
					</div>
				</button>
			<?php endforeach; ?>
		</div>

		<!-- Guestbook -->
		<div class="mt-24">
			<h2 class="font-display text-3xl font-normal tracking-[-0.02em] text-basalt sm:text-4xl">From the cabin guestbook</h2>
			<div class="mt-10 grid grid-cols-1 gap-10 border-t border-stone-line pt-10 md:grid-cols-3 md:gap-0 md:divide-x md:divide-stone-line">
				<?php foreach ($cabin['reviews'] as $i => $review) :
					$pad = $i === 0 ? 'md:pr-10' : ($i === count($cabin['reviews']) - 1 ? 'md:pl-10' : 'md:px-10');
					?>
					<figure class="flex flex-col justify-between <?php echo esc_attr($pad); ?>">
						<blockquote class="font-display text-2xl leading-[1.35] font-normal italic text-basalt">“<?php echo esc_html($review['quote']); ?>”</blockquote>
						<figcaption class="mt-7">
							<div class="text-sm font-semibold text-basalt"><?php echo esc_html($review['author']); ?></div>
							<div class="font-mono-tabular mt-0.5 text-[11px] text-lichen"><?php echo esc_html($review['location'] . ' · ' . $review['stayDate']); ?></div>
						</figcaption>
					</figure>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
</div>
