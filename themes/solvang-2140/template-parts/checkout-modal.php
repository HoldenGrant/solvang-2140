<?php
/**
 * Checkout dialog: guest form → confirmation. Values are filled in by assets/js/booking.js.
 * With the solvang-booking plugin active, "Request to book" saves a real pending reservation;
 * without it the dialog falls back to the prototype's front-end demo.
 */
$meta  = solvang_cabin()['meta'];
$live  = function_exists('solvang_booking_api_url');
$hold  = defined('SOLVANG_BOOKING_HOLD_HOURS') ? SOLVANG_BOOKING_HOLD_HOURS : 48;
$pay   = function_exists('solvang_booking_payments_config') ? solvang_booking_payments_config() : null;
$pct   = $pay ? (int) $pay['depositPercent'] : 30;
$input = 'mt-1.5 min-h-[44px] w-full rounded-xl border border-stone-line bg-snow px-3.5 py-2.5 text-sm text-basalt placeholder:text-lichen-soft focus:border-spruce focus:bg-white';
$label = 'block text-xs font-semibold text-basalt';
$error = 'mt-1 text-xs font-medium text-rust';
?>
<div data-checkout hidden role="dialog" aria-modal="true" aria-labelledby="checkout-modal-title"
	class="fixed inset-0 z-50 flex items-center justify-center bg-night/75 p-3 backdrop-blur-sm sm:p-5">
	<!-- data-lenis-prevent: while the dialog is open, smooth scroll is stopped and would otherwise cancel every wheel event, including scrolling this panel. -->
	<div data-checkout-panel data-lenis-prevent class="relative max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-[14px] bg-stone-bg shadow-[0_28px_72px_rgba(0,0,0,0.45)]">
		<div class="sticky top-0 z-10 flex items-center justify-between border-b border-mist bg-white px-5 py-3.5 sm:px-6">
			<div class="flex items-center gap-2.5">
				<?php solvang_logo_mark('h-5 w-5 shrink-0 text-spruce'); ?>
				<h2 id="checkout-modal-title" data-co-title data-default="<?php echo esc_attr('Direct Booking · ' . $meta['name']); ?>"
					class="font-mono-tabular text-xs font-medium tracking-[0.16em] text-basalt uppercase"><?php echo esc_html('Direct Booking · ' . $meta['name']); ?></h2>
			</div>
			<button type="button" data-checkout-close aria-label="Close booking window" class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-full text-lichen transition-colors hover:bg-stone-bg hover:text-basalt">
				<?php solvang_icon('x', 'h-5 w-5'); ?>
			</button>
		</div>

		<!-- Step 1: guest details -->
		<form data-co-form novalidate class="grid grid-cols-1 gap-5 p-5 lg:grid-cols-12 sm:p-6">
			<div class="space-y-4 lg:col-span-7">
				<div class="rounded-[14px] bg-white p-5">
					<h3 class="font-display text-2xl font-normal text-basalt">Primary guest details</h3>
					<p class="mt-1 text-xs text-lichen">Your private ridge gate PIN and road-condition briefing arrive 48 hours prior to check-in.</p>

					<div class="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
						<div class="sm:col-span-2">
							<label for="guest-name" class="<?php echo esc_attr($label); ?>">Full Name *</label>
							<input id="guest-name" name="guestName" type="text" autocomplete="name" required placeholder="Clara Lindholm" class="<?php echo esc_attr($input); ?>">
							<p id="guest-name-error" data-error-for="guestName" role="alert" hidden class="<?php echo esc_attr($error); ?>"></p>
						</div>
						<div>
							<label for="guest-email" class="<?php echo esc_attr($label); ?>">Email Address *</label>
							<input id="guest-email" name="guestEmail" type="email" autocomplete="email" required placeholder="clara@studio.eu" class="<?php echo esc_attr($input); ?>">
							<p id="guest-email-error" data-error-for="guestEmail" role="alert" hidden class="<?php echo esc_attr($error); ?>"></p>
						</div>
						<div>
							<label for="guest-phone" class="<?php echo esc_attr($label); ?>">Mobile / WhatsApp</label>
							<input id="guest-phone" name="guestPhone" type="tel" autocomplete="tel" placeholder="+41 79 412 00 18" class="<?php echo esc_attr($input); ?>">
							<p id="guest-phone-error" data-error-for="guestPhone" role="alert" hidden class="<?php echo esc_attr($error); ?>"></p>
						</div>
						<div class="sm:col-span-2">
							<label for="arrival-window" class="<?php echo esc_attr($label); ?>">Estimated Arrival Window</label>
							<select id="arrival-window" name="arrivalWindow" class="<?php echo esc_attr($input); ?>">
								<option value="15:00 – 17:00">15:00 – 17:00 (Standard)</option>
								<option value="17:00 – 19:00">17:00 – 19:00 (Twilight)</option>
								<option value="19:00 – 21:00">19:00 – 21:00 (Evening keypad)</option>
								<option value="After 21:00">After 21:00 (Late self check-in)</option>
							</select>
						</div>
						<div class="sm:col-span-2">
							<label for="guest-notes" class="<?php echo esc_attr($label); ?>">Notes for the Housekeeper (Optional)</label>
							<textarea id="guest-notes" name="notes" rows="2" placeholder="Dietary notes, ski storage, or 4×4 transfer request..."
								class="mt-1.5 w-full rounded-xl border border-stone-line bg-snow px-3.5 py-2.5 text-sm text-basalt placeholder:text-lichen-soft focus:border-spruce focus:bg-white"></textarea>
							<p id="guest-notes-error" data-error-for="notes" role="alert" hidden class="<?php echo esc_attr($error); ?>"></p>
						</div>
						<!-- Spam trap: hidden from people, bots fill it in. Must stay empty. -->
						<div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">
							<label for="guest-website">Website</label>
							<input id="guest-website" name="website" type="text" tabindex="-1" autocomplete="off">
						</div>
					</div>
				</div>

				<?php if ($pay) : ?>
					<div class="rounded-[14px] bg-white p-5">
						<h3 class="font-display text-2xl font-normal text-basalt">Card for the deposit</h3>
						<p class="mt-1 text-xs text-lichen">
							We place a hold of <span data-co-deposit class="font-medium text-basalt"></span> (<?php echo $pct; ?>%) on your card.
							It’s only charged if our host confirms your stay within <?php echo (int) $hold; ?> hours; otherwise the hold is released.
						</p>
						<div data-co-payment-element class="mt-4"></div>
						<p data-co-payment-error role="alert" hidden class="<?php echo esc_attr($error); ?>"></p>
					</div>
				<?php endif; ?>

				<div class="rounded-[14px] bg-white p-4">
					<div class="flex items-start gap-3">
						<?php solvang_icon('shield-check', 'mt-0.5 h-4 w-4 shrink-0 text-spruce'); ?>
						<div class="text-xs leading-relaxed text-lichen">
							<div class="font-semibold text-basalt">Free cancellation until <span data-co="cutoff"></span></div>
							<p class="mt-0.5">
								<?php if ($pay) : ?>
									Nothing is charged today. Your request holds the dates for <?php echo (int) $hold; ?> hours;
									the <?php echo $pct; ?>% deposit is charged only when our host confirms.
								<?php else : ?>
									No payment is charged today. Confirming places an immediate 48-hour direct
									hold on your dates; a 30% deposit secures the stay once our host confirms
									arrival logistics.
								<?php endif; ?>
							</p>
						</div>
					</div>
				</div>
			</div>

			<div class="lg:col-span-5">
				<div class="rounded-[14px] bg-white p-5">
					<div class="flex items-center justify-between border-b border-mist pb-4">
						<div class="flex items-center gap-3">
							<img <?php echo solvang_img(get_template_directory_uri() . '/assets/images/hero-exterior.jpg', '(min-width: 640px) 420px, 100vw'); ?> alt="<?php echo esc_attr($meta['name'] . ' cabin exterior'); ?>" loading="lazy" class="h-14 w-16 rounded-lg object-cover">
							<div>
								<div class="font-display text-xl font-medium text-basalt"><?php echo esc_html($meta['name']); ?></div>
								<div class="text-xs text-lichen"><?php echo esc_html($meta['region']); ?></div>
							</div>
						</div>
						<button type="button" data-checkout-close class="cursor-pointer text-xs font-medium text-spruce underline hover:opacity-75">Edit dates</button>
					</div>

					<div class="mt-4 space-y-2 border-b border-mist pb-4 text-xs">
						<div class="flex justify-between"><span class="text-lichen">Check-in</span><span data-co="check-in" class="font-medium text-basalt"></span></div>
						<div class="flex justify-between"><span class="text-lichen">Check-out</span><span data-co="check-out" class="font-medium text-basalt"></span></div>
						<div class="flex justify-between"><span class="text-lichen">Party</span><span data-co="party" class="font-medium text-basalt"></span></div>
					</div>

					<div data-co="breakdown" class="mt-4 space-y-2 text-xs"></div>
					<?php if ($pay) : ?>
						<div class="mt-3 flex justify-between text-xs text-lichen"><span>Card hold today (<?php echo $pct; ?>%, charged on confirmation)</span><span data-co-deposit class="font-mono-tabular shrink-0"></span></div>
					<?php endif; ?>

					<button type="submit" data-co-submit class="btn-tactile mt-5 flex min-h-[48px] w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-spruce px-5 py-3.5 text-sm font-semibold text-white hover:bg-spruce-hover disabled:cursor-wait disabled:opacity-80">
						<span data-co-submit-idle><?php echo $live ? 'Request to Book' : 'Confirm Reservation'; ?></span>
						<span data-co-submit-busy hidden class="inline-flex items-center gap-2"><?php solvang_icon('loader-2', 'h-4 w-4 animate-spin'); ?>Securing your dates…</span>
					</button>
					<p data-co-form-error role="alert" hidden class="<?php echo esc_attr($error . ' mt-3 text-center'); ?>"></p>
				</div>
			</div>
		</form>

		<!-- Step 2: confirmation -->
		<div data-co-confirmed hidden class="p-5 sm:p-8">
			<div class="mx-auto max-w-xl rounded-[14px] bg-white p-6 text-center sm:p-8">
				<div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-spruce-soft text-spruce">
					<?php solvang_icon('check-circle-2', 'h-6 w-6'); ?>
				</div>
				<h3 class="mt-4 font-display text-3xl font-normal text-basalt sm:text-4xl">We look forward to welcoming you, <span data-co="first-name"></span>.</h3>
				<p class="mt-2 text-sm text-lichen">
					<?php if ($live) : ?>
						Your dates are held for <?php echo (int) $hold; ?> hours while our host reviews your request.
						We’ll confirm by email to <span data-co="email" class="font-medium text-basalt"></span>;
						your itinerary and keypad PIN follow 48 hours before arrival.
					<?php else : ?>
						Your itinerary, heated access-road directions, and private keypad PIN will be sent
						to <span data-co="email" class="font-medium text-basalt"></span> 48 hours before arrival.
					<?php endif; ?>
				</p>

				<div class="mt-6 flex items-center justify-between rounded-xl border border-mist bg-snow-dim px-4 py-3">
					<div class="text-left">
						<div class="text-[11px] font-semibold tracking-[0.12em] text-lichen uppercase"><?php echo $live ? 'Booking Reference' : 'Confirmation Reference'; ?></div>
						<div data-co="code" class="font-mono-tabular text-lg font-semibold tracking-[0.08em] text-spruce"></div>
					</div>
					<button type="button" data-co-copy class="inline-flex min-h-[40px] cursor-pointer items-center gap-1.5 rounded-lg border border-mist bg-white px-3.5 py-2 text-xs font-medium text-basalt transition-colors hover:bg-stone-bg">
						<span data-copy-state="idle" class="inline-flex items-center gap-1.5"><?php solvang_icon('copy', 'h-3.5 w-3.5'); ?>Copy</span>
						<span data-copy-state="copied" hidden class="inline-flex items-center gap-1.5"><?php solvang_icon('check', 'h-3.5 w-3.5 text-spruce'); ?>Copied</span>
						<span data-copy-state="failed" hidden>Select to copy</span>
					</button>
				</div>

				<div class="mt-5 grid grid-cols-1 gap-3 text-left text-xs sm:grid-cols-2">
					<div class="rounded-xl border border-mist p-3.5">
						<div class="text-[11px] font-semibold tracking-[0.1em] text-lichen uppercase">Check-In</div>
						<div data-co="ci-full" class="mt-1 font-medium text-basalt"></div>
						<div class="font-mono-tabular mt-0.5 text-lichen">Window: <span data-co="window"></span></div>
					</div>
					<div class="rounded-xl border border-mist p-3.5">
						<div class="text-[11px] font-semibold tracking-[0.1em] text-lichen uppercase">Check-Out</div>
						<div data-co="co-full" class="mt-1 font-medium text-basalt"></div>
						<div class="font-mono-tabular mt-0.5 text-lichen">By <?php echo esc_html($meta['checkOutTime']); ?></div>
					</div>
				</div>

				<?php if ($pay) : ?>
					<p class="mt-4 text-xs text-lichen"><span data-co="conf-deposit" class="font-medium text-basalt"></span> is on hold on your card, not charged. It’s charged only when the host confirms.</p>
				<?php endif; ?>
				<?php if ($live && solvang_page_url('my-booking')) : ?>
					<p class="mt-3 text-xs text-lichen">Check the status anytime on <a data-co-manage href="<?php echo esc_url(solvang_page_url('my-booking')); ?>" class="font-medium text-spruce underline hover:opacity-75">Manage Booking</a> with your reference and email.</p>
				<?php endif; ?>
				<div class="mt-4 flex items-center justify-between rounded-xl bg-basalt px-4 py-3 text-xs text-white">
					<span><span data-co="guests-line"></span> · Entire Cabin</span>
					<span data-co="conf-total" class="font-mono-tabular text-sm font-semibold"></span>
				</div>

				<div class="mt-6 flex flex-col gap-3 sm:flex-row">
					<button type="button" data-co-ics class="flex min-h-[46px] flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl border border-stone-line bg-white px-4 py-3 text-xs font-semibold text-basalt transition-colors hover:bg-stone-bg">
						<?php solvang_icon('calendar-plus', 'h-4 w-4 text-spruce'); ?>
						Add to Calendar (.ics)
					</button>
					<button type="button" data-checkout-close class="min-h-[46px] flex-1 cursor-pointer rounded-xl bg-spruce px-4 py-3 text-xs font-semibold text-white transition-colors hover:bg-spruce-hover">
						Return to <?php echo esc_html($meta['name']); ?>
					</button>
				</div>
			</div>
		</div>
	</div>
</div>
