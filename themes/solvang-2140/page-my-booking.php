<?php
/**
 * Manage Booking page (WordPress picks this file for the page with the slug "my-booking").
 * Guest enters booking code + email → status, stay and deposit, from the solvang-booking
 * plugin (POST /lookup, assets/js/lookup.js). Every status's wording is written below;
 * the script only shows the one that applies and fills in dates and amounts.
 */

if (!defined('ABSPATH')) {
	exit;
}

$meta  = solvang_cabin()['meta'];
$live  = function_exists('solvang_booking_api_url');
$input = 'mt-1.5 min-h-[44px] w-full rounded-xl border border-stone-line bg-snow px-3.5 py-2.5 text-sm text-basalt placeholder:text-lichen-soft focus:border-spruce focus:bg-white';
$label = 'block text-xs font-semibold text-basalt';
$error = 'mt-1 text-xs font-medium text-rust';
$badge = 'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold';
$contact = do_shortcode('[cabin link="contact" text="contact us"]');

// One block per status the server can return. {placeholders} are filled by lookup.js.
$statuses = [
	'pending'   => ['Awaiting confirmation', 'bg-[#F6E7D6] text-[#8A4B17]', 'clock',
		'We’re reviewing your request and will reply by <strong data-lk="hold-until"></strong>. <span data-lk-if-deposit>Your card has a hold of <strong data-lk="deposit"></strong>; nothing is charged unless we confirm.</span>'],
	'confirmed' => ['Confirmed', 'bg-spruce-soft text-spruce', 'check-circle-2',
		'Your stay is booked. <span data-lk-if-deposit>The <strong data-lk="deposit"></strong> deposit has been charged. </span>Free cancellation until <strong data-lk="cancel-by"></strong>. Directions and your gate PIN arrive 48 hours before check-in.'],
	'declined'  => ['Not available', 'bg-[#EEE6E3] text-[#7A2E1C]', 'x',
		'We’re sorry, we can’t host you on these dates. <span data-lk-if-deposit>The hold on your card has been released; nothing was charged.</span>'],
	'expired'   => ['Request expired', 'bg-[#E9ECE8] text-lichen', 'clock',
		'We didn’t confirm within ' . (defined('SOLVANG_BOOKING_HOLD_HOURS') ? (int) SOLVANG_BOOKING_HOLD_HOURS : 48) . ' hours, so the request expired. <span data-lk-if-deposit>The hold on your card has been released; nothing was charged.</span> You’re welcome to choose dates again or ' . $contact . '.'],
	'unpaid'    => ['Not completed', 'bg-[#E9ECE8] text-lichen', 'x',
		'The card step wasn’t finished, so this request isn’t active and nothing was charged. Choose your dates again to book.'],
];
$statuses['abandoned'] = $statuses['unpaid'];

get_header();

while (have_posts()) :
	the_post();
	?>
	<div class="mx-auto max-w-3xl px-5 pt-32 pb-24 sm:px-8 lg:pt-40">
		<header class="border-b border-stone-line pb-8">
			<h1 class="font-display text-4xl leading-[1.04] font-normal tracking-[-0.02em] text-basalt sm:text-5xl"><?php the_title(); ?></h1>
		</header>

		<div class="slv-prose mt-10"><?php the_content(); ?></div>

		<?php if ($live) : ?>
			<form data-lookup-form novalidate class="mt-8 rounded-[14px] bg-white p-5 sm:p-7">
				<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
					<div>
						<label for="lookup-code" class="<?php echo esc_attr($label); ?>">Booking reference</label>
						<input id="lookup-code" name="code" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="SLV-2027-K4QZ" class="<?php echo esc_attr($input . ' font-mono-tabular tracking-[0.06em] uppercase'); ?>">
						<p id="lookup-code-error" data-error-for="code" role="alert" hidden class="<?php echo esc_attr($error); ?>"></p>
					</div>
					<div>
						<label for="lookup-email" class="<?php echo esc_attr($label); ?>">Email used to book</label>
						<input id="lookup-email" name="email" type="email" autocomplete="email" class="<?php echo esc_attr($input); ?>">
						<p id="lookup-email-error" data-error-for="email" role="alert" hidden class="<?php echo esc_attr($error); ?>"></p>
					</div>
				</div>
				<button type="submit" data-lookup-submit class="btn-tactile mt-5 flex min-h-[48px] w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-spruce px-5 py-3.5 text-sm font-semibold text-white hover:bg-spruce-hover disabled:cursor-wait disabled:opacity-80 sm:w-auto">
					<span data-lookup-idle class="inline-flex items-center gap-2"><?php solvang_icon('search', 'h-4 w-4'); ?>Find my booking</span>
					<span data-lookup-busy hidden class="inline-flex items-center gap-2"><?php solvang_icon('loader-2', 'h-4 w-4 animate-spin'); ?>Looking it up…</span>
				</button>
				<p data-lookup-error role="alert" hidden class="<?php echo esc_attr($error . ' mt-3'); ?>"></p>
			</form>

			<section data-lookup-result hidden tabindex="-1" aria-live="polite" class="mt-6 rounded-[14px] bg-white p-5 sm:p-7">
				<?php $brand_parts = solvang_brand_parts(); ?>
				<!-- Pass header: logo lockup (kit proportions) + status -->
				<div class="flex flex-wrap items-center justify-between gap-3 border-b border-mist pb-4">
					<span class="inline-flex items-center gap-2.5 text-spruce">
						<?php solvang_logo_mark('h-6 w-6 shrink-0'); ?>
						<span class="flex items-baseline gap-2 whitespace-nowrap uppercase">
							<span class="text-[13px] font-semibold tracking-[0.22em]"><?php echo esc_html($brand_parts[0]); ?></span>
							<?php if ($brand_parts[1] !== '') : ?>
								<span class="font-mono-tabular text-[10px] font-medium tracking-[0.16em]"><?php echo esc_html($brand_parts[1]); ?></span>
							<?php endif; ?>
						</span>
					</span>
					<?php foreach ($statuses as $key => [$title, $colors, $icon]) : ?>
						<span data-lk-badge="<?php echo esc_attr($key); ?>" hidden class="<?php echo esc_attr("$badge $colors"); ?>"><?php solvang_icon($icon, 'h-3.5 w-3.5'); ?><?php echo esc_html($title); ?></span>
					<?php endforeach; ?>
				</div>

				<div class="mt-4">
					<div class="text-[11px] font-semibold tracking-[0.12em] text-lichen uppercase">Booking reference</div>
					<div data-lk="code" class="font-mono-tabular text-lg font-semibold tracking-[0.08em] text-spruce"></div>
				</div>

				<?php foreach ($statuses as $key => [, , , $copy]) : ?>
					<p data-lk-copy="<?php echo esc_attr($key); ?>" hidden class="mt-4 text-sm leading-relaxed text-lichen">
						<span class="text-basalt">Hello <span data-lk="first-name"></span>.</span> <?php echo wp_kses($copy, ['strong' => ['data-lk' => true], 'span' => ['data-lk-if-deposit' => true], 'a' => ['href' => true]]); ?>
					</p>
				<?php endforeach; ?>

				<div class="mt-5 grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
					<div class="rounded-xl border border-mist p-3.5">
						<div class="text-[11px] font-semibold tracking-[0.1em] text-lichen uppercase">Check-in</div>
						<div data-lk="check-in" class="mt-1 font-medium text-basalt"></div>
						<div class="font-mono-tabular mt-0.5 text-lichen">Window: <span data-lk="window"></span></div>
					</div>
					<div class="rounded-xl border border-mist p-3.5">
						<div class="text-[11px] font-semibold tracking-[0.1em] text-lichen uppercase">Check-out</div>
						<div data-lk="check-out" class="mt-1 font-medium text-basalt"></div>
						<div class="font-mono-tabular mt-0.5 text-lichen">By <?php echo esc_html($meta['checkOutTime']); ?></div>
					</div>
				</div>

				<div data-lk="breakdown" class="mt-5 space-y-2 border-t border-mist pt-4 text-xs"></div>

				<p class="mt-6 border-t border-mist pt-4 text-xs text-lichen">
					To change or cancel, <?php echo $contact; ?> with your booking reference.
					<?php echo do_shortcode('[cabin link="booking-terms" text="Booking terms"]'); ?>
				</p>
			</section>
		<?php else : ?>
			<p class="mt-8 text-sm text-lichen">Online lookup isn’t available right now. Email <a class="font-medium text-spruce underline" href="mailto:<?php echo esc_attr($meta['email']); ?>"><?php echo esc_html($meta['email']); ?></a> with your booking reference.</p>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
