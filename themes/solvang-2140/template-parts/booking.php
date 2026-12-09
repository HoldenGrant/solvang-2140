<?php
/**
 * Availability calendar + stay ledger. The day grid and price breakdown are rendered by
 * assets/js/booking.js; everything else is here.
 */
$cabin = solvang_cabin();
$meta  = $cabin['meta'];

// Legend / button classes used only in JS-rendered markup are listed in booking.js (Tailwind scans it).
$stepper_btn = 'flex h-11 w-11 cursor-pointer items-center justify-center rounded-full border border-mist text-basalt transition-colors hover:bg-stone-bg disabled:cursor-not-allowed disabled:opacity-40';
$month_btn   = 'btn-tactile flex h-11 w-11 cursor-pointer items-center justify-center rounded-full border border-mist text-basalt hover:bg-stone-bg disabled:cursor-not-allowed disabled:opacity-40';
$preset_btn  = 'btn-tactile min-h-[40px] cursor-pointer rounded-full border border-mist bg-stone-bg/60 px-3.5 py-2 text-xs font-medium text-basalt hover:border-spruce hover:bg-spruce-soft/50';
?>
<section id="book" data-booking class="scroll-mt-20 border-t border-mist bg-[#E5E8E2]/65">
	<div class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:py-28">
		<div class="mb-10 max-w-2xl">
			<h2 class="font-display text-4xl font-normal tracking-[-0.02em] text-basalt sm:text-5xl lg:text-[3.5rem]">Availability &amp; stay ledger</h2>
			<p class="mt-3 text-sm leading-relaxed text-lichen sm:text-base">
				Book directly with zero brokerage commission. Nightly rates adjust by season and
				weekend demand and are shown transparently on every open date.
			</p>
		</div>

		<!-- Recent reservation banner (filled from localStorage by booking.js) -->
		<div data-res-banner hidden class="mb-8 flex flex-wrap items-center justify-between gap-4 rounded-[14px] border border-spruce/30 bg-spruce-soft/75 px-5 py-4 text-sm text-basalt">
			<div class="flex items-center gap-3">
				<?php solvang_icon('check-circle-2', 'h-5 w-5 shrink-0 text-spruce'); ?>
				<div>
					<?php if (function_exists('solvang_booking_api_url')) : ?>
						<span class="font-semibold">Request <span data-res-code></span> received</span>
						for <span data-res-dates></span> (<span data-res-guests></span>). We’re holding those dates while the host confirms by email.
					<?php else : ?>
						<span class="font-semibold">Reservation <span data-res-code></span> confirmed</span>
						for <span data-res-dates></span> (<span data-res-guests></span>). Those dates are now blocked on the calendar below.
					<?php endif; ?>
				</div>
			</div>
			<div class="flex items-center gap-2">
				<?php if (solvang_page_url('my-booking')) : ?>
					<a href="<?php echo esc_url(solvang_page_url('my-booking')); ?>" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg border border-spruce/30 bg-white px-3 py-1.5 text-xs font-semibold text-spruce transition-colors hover:bg-stone-bg">
						<?php solvang_icon('search', 'h-3.5 w-3.5'); ?>
						Check status
					</a>
				<?php endif; ?>
				<button type="button" data-res-ics class="inline-flex min-h-[40px] cursor-pointer items-center gap-1.5 rounded-lg border border-spruce/30 bg-white px-3 py-1.5 text-xs font-semibold text-spruce transition-colors hover:bg-stone-bg">
					<?php solvang_icon('calendar-plus', 'h-3.5 w-3.5'); ?>
					.ics
				</button>
				<button type="button" data-res-dismiss aria-label="Dismiss reservation confirmation" class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-full text-spruce transition-colors hover:bg-spruce/10">
					<?php solvang_icon('x', 'h-4 w-4'); ?>
				</button>
			</div>
		</div>

		<div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
			<!-- Calendar -->
			<div class="lg:col-span-7 xl:col-span-8">
				<div class="rounded-[14px] border border-mist bg-white p-5 sm:p-7">
					<div class="flex flex-col justify-between gap-4 border-b border-mist pb-5 sm:flex-row sm:items-center">
						<div>
							<h3 class="font-display text-2xl font-normal text-basalt sm:text-3xl">Select your dates</h3>
							<p class="mt-1 text-xs leading-relaxed text-lichen">
								Minimum <?php echo (int) $meta['minNights']; ?>-night stay ·
								<span class="whitespace-nowrap">Check-in <?php echo esc_html($meta['checkInTime']); ?></span> ·
								<span class="whitespace-nowrap">Check-out <?php echo esc_html($meta['checkOutTime']); ?></span>
							</p>
						</div>
						<div class="flex flex-wrap items-center gap-2">
							<button type="button" data-cal-preset="weekend" class="<?php echo esc_attr($preset_btn); ?> inline-flex items-center gap-1.5">
								<?php solvang_icon('sparkles', 'h-3.5 w-3.5 text-amber-hearth'); ?>
								Next open weekend
							</button>
							<button type="button" data-cal-preset="escape" class="<?php echo esc_attr($preset_btn); ?>">4-night escape</button>
							<button type="button" data-cal-clear hidden class="min-h-[40px] cursor-pointer px-2.5 py-2 text-xs font-medium text-lichen underline hover:text-basalt">Clear</button>
						</div>
					</div>

					<div data-cal-guidance hidden aria-live="polite" class="mt-4 flex items-center gap-2.5 rounded-xl bg-spruce-soft/60 px-4 py-2.5 text-xs font-medium text-spruce">
						<?php solvang_icon('calendar-check-2', 'h-4 w-4 shrink-0'); ?>
						<span>Arrival set to <strong data-cal-guidance-date></strong> — now select a departure date (minimum <?php echo (int) $meta['minNights']; ?> nights).</span>
					</div>

					<div data-cal-feedback hidden role="alert" aria-live="assertive" class="mt-4 flex items-center gap-2.5 rounded-xl border border-amber-hearth/40 bg-amber-hearth/10 px-4 py-2.5 text-xs font-medium text-[#7A3F12]">
						<?php solvang_icon('alert-circle', 'h-4 w-4 shrink-0'); ?>
						<span data-cal-feedback-text></span>
					</div>

					<div class="mt-5 flex items-center justify-between">
						<button type="button" data-cal-prev aria-label="Previous months" class="<?php echo esc_attr($month_btn); ?>"><?php solvang_icon('chevron-left', 'h-4 w-4'); ?></button>
						<div data-cal-range-label class="font-mono-tabular text-xs font-medium tracking-[0.14em] text-lichen uppercase"></div>
						<button type="button" data-cal-next aria-label="Next months" class="<?php echo esc_attr($month_btn); ?>"><?php solvang_icon('chevron-right', 'h-4 w-4'); ?></button>
					</div>

					<div data-cal-grid class="mt-5 grid min-h-[380px] grid-cols-1 gap-8 md:grid-cols-2"></div>

					<div class="mt-6 flex flex-wrap items-center gap-5 border-t border-mist/80 pt-4 text-xs text-lichen">
						<div class="flex items-center gap-2"><span class="h-3 w-3 rounded bg-spruce"></span><span>Selected check-in / out</span></div>
						<div class="flex items-center gap-2"><span class="h-3 w-3 rounded bg-spruce-soft"></span><span>Stay nights</span></div>
						<div class="flex items-center gap-2"><span class="h-3 w-3 rounded border border-stone-line bg-white"></span><span>Available (nightly rate shown)</span></div>
						<div class="flex items-center gap-2"><span class="font-mono-tabular rounded bg-[#F5F7F4] px-1.5 text-lichen-soft line-through">14</span><span>Reserved</span></div>
					</div>
				</div>
			</div>

			<!-- Stay ledger -->
			<div class="lg:col-span-5 xl:col-span-4">
				<aside class="sticky top-24 rounded-[14px] bg-white p-6 shadow-[0_22px_48px_-22px_rgba(23,28,25,0.16)]">
					<div class="flex items-baseline justify-between border-b border-mist pb-4">
						<div class="font-display text-3xl font-normal text-basalt">
							<span data-bind="avg-rate"></span><span class="font-sans text-xs font-normal text-lichen"> / night avg</span>
						</div>
						<span class="inline-flex items-center gap-1.5 rounded-full bg-spruce-soft px-2.5 py-1 font-mono-tabular text-[11px] font-medium text-spruce uppercase">
							<span class="h-1.5 w-1.5 rounded-full bg-spruce"></span>
							Direct Rate
						</span>
					</div>

					<!-- Ledger rows: flat, divided by rules (no boxes inside the card) -->
					<div class="grid grid-cols-2 divide-x divide-mist border-b border-mist">
						<div class="py-3.5 pr-3.5">
							<div class="text-[11px] font-semibold tracking-[0.1em] text-lichen uppercase">Check-In</div>
							<div data-bind="check-in" class="font-mono-tabular mt-0.5 text-sm font-medium text-basalt">Select date</div>
						</div>
						<div class="py-3.5 pl-3.5">
							<div class="text-[11px] font-semibold tracking-[0.1em] text-lichen uppercase">Check-Out</div>
							<div data-bind="check-out" class="font-mono-tabular mt-0.5 text-sm font-medium text-basalt">Select date</div>
						</div>
					</div>

					<div class="flex items-center justify-between border-b border-mist py-3">
						<div>
							<div class="text-[11px] font-semibold tracking-[0.1em] text-lichen uppercase">Guests</div>
							<div class="text-sm font-medium text-basalt">
								<span data-bind="guests-label">2 guests</span>
								<span class="text-xs font-normal text-lichen">(max <?php echo (int) $meta['maxGuests']; ?>)</span>
							</div>
						</div>
						<div class="flex items-center gap-1.5">
							<button type="button" data-guests="-1" aria-label="Decrease guests" class="<?php echo esc_attr($stepper_btn); ?>"><?php solvang_icon('minus', 'h-4 w-4'); ?></button>
							<span data-bind="guests" class="font-mono-tabular w-6 text-center text-sm font-semibold">2</span>
							<button type="button" data-guests="1" aria-label="Increase guests" class="<?php echo esc_attr($stepper_btn); ?>"><?php solvang_icon('plus', 'h-4 w-4'); ?></button>
						</div>
					</div>

					<!-- Optional add-ons (collapsed by default, none pre-selected) -->
					<div class="border-b border-mist py-1.5">
						<button type="button" data-addons-toggle aria-expanded="false" aria-controls="addon-list" class="-mx-2 flex min-h-[44px] w-[calc(100%+1rem)] cursor-pointer items-center justify-between rounded-lg px-2 py-2.5 text-left transition-colors hover:bg-snow">
							<div>
								<span class="text-xs font-semibold text-basalt">Optional alpine additions</span>
								<span class="ml-2 font-mono-tabular text-[11px] text-lichen">(<span data-bind="addon-count">0</span> selected)</span>
							</div>
							<span data-addons-chevron class="text-lichen transition-transform duration-200"><?php solvang_icon('chevron-down', 'h-4 w-4'); ?></span>
						</button>

						<div id="addon-list" data-addons-list hidden class="space-y-2 pt-1 pb-2.5">
							<?php foreach ($cabin['addons'] as $addon) : ?>
								<button type="button" data-addon="<?php echo esc_attr($addon['id']); ?>" aria-pressed="false"
									<?php solvang_swap(
										'flex w-full cursor-pointer items-start justify-between gap-3 rounded-lg border p-3 text-left transition-all',
										'border-spruce bg-spruce-soft/40',
										'border-mist bg-white hover:border-spruce/50'
									); ?>>
									<div class="flex items-start gap-2.5">
										<span data-addon-box <?php solvang_swap(
											'mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded border transition-colors',
											'border-spruce bg-spruce text-white',
											'border-lichen/50 bg-white'
										); ?>>
											<span data-addon-check hidden><?php solvang_icon('check', 'h-3 w-3'); ?></span>
										</span>
										<div>
											<div class="text-xs font-semibold text-basalt"><?php echo esc_html($addon['name']); ?></div>
											<p class="mt-1 text-xs leading-relaxed text-lichen"><?php echo esc_html($addon['subtitle']); ?></p>
										</div>
									</div>
									<span class="font-mono-tabular shrink-0 text-xs font-medium text-basalt">
										+<?php echo esc_html(solvang_money($addon['price'])); ?><?php if ($addon['unit'] === 'per guest') : ?> × <span data-bind="guests">2</span><?php endif; ?>
									</span>
								</button>
							<?php endforeach; ?>
						</div>
					</div>

					<!-- Price breakdown (rendered by booking.js) or the empty state -->
					<div data-ledger-breakdown hidden aria-live="polite" class="mt-4 space-y-2 text-xs"></div>
					<div data-ledger-empty class="mt-4 text-center text-xs leading-relaxed text-lichen">
						Pick check-in and check-out dates on the calendar to calculate your exact stay total.
					</div>

					<button type="button" data-checkout-open disabled class="btn-tactile group mt-5 flex min-h-[48px] w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-spruce px-5 py-3.5 text-sm font-semibold text-white hover:bg-spruce-hover disabled:cursor-not-allowed disabled:bg-lichen-soft/50">
						<span data-checkout-label>Select dates to reserve</span>
						<?php solvang_icon('arrow-right', 'h-4 w-4 transition-transform duration-200 group-hover:translate-x-1'); ?>
					</button>

					<div class="mt-3.5 flex items-center justify-center gap-1.5 text-xs text-lichen">
						<?php solvang_icon('shield-check', 'h-3.5 w-3.5 shrink-0 text-spruce'); ?>
						<span>Free cancellation 14 days prior · Zero platform fees</span>
					</div>
				</aside>
			</div>
		</div>
	</div>
</section>
