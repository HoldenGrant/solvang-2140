<?php
/**
 * Contact page (WordPress picks this file for the page with the slug "contact").
 * Intro text comes from the page content in WP Admin → Pages → Contact; details come from
 * WP Admin → Cabin. The form posts to the solvang-booking plugin (assets/js/contact.js),
 * which saves the message under Reservations → Messages and emails it to you.
 * Without the plugin, a plain email button is shown instead of the form.
 */

if (!defined('ABSPATH')) {
	exit;
}

$meta  = solvang_cabin()['meta'];
$form  = function_exists('solvang_booking_api_url');
$input = 'mt-1.5 min-h-[44px] w-full rounded-xl border border-stone-line bg-snow px-3.5 py-2.5 text-sm text-basalt placeholder:text-lichen-soft focus:border-spruce focus:bg-white';
$label = 'block text-xs font-semibold text-basalt';
$error = 'mt-1 text-xs font-medium text-rust';

get_header();

while (have_posts()) :
	the_post();
	?>
	<div class="mx-auto max-w-6xl px-5 pt-32 pb-24 sm:px-8 lg:pt-40">
		<header class="border-b border-stone-line pb-8">
			<h1 class="font-display text-4xl leading-[1.04] font-normal tracking-[-0.02em] text-basalt sm:text-5xl"><?php the_title(); ?></h1>
		</header>

		<div class="mt-10 grid grid-cols-1 gap-10 lg:grid-cols-12">
			<div class="lg:col-span-5">
				<div class="slv-prose">
					<?php the_content(); ?>
				</div>

				<dl class="mt-8 space-y-5 border-t border-stone-line pt-8 text-sm">
					<div class="flex items-start gap-3">
						<?php solvang_icon('mail', 'mt-0.5 h-4 w-4 shrink-0 text-spruce'); ?>
						<div>
							<dt class="text-[11px] font-medium tracking-[0.14em] text-lichen uppercase">Email</dt>
							<dd class="mt-1"><a class="font-medium text-spruce underline hover:opacity-75" href="mailto:<?php echo esc_attr($meta['email']); ?>"><?php echo esc_html($meta['email']); ?></a></dd>
						</div>
					</div>
					<?php if (!empty($meta['phone'])) : ?>
						<div class="flex items-start gap-3">
							<?php solvang_icon('phone', 'mt-0.5 h-4 w-4 shrink-0 text-spruce'); ?>
							<div>
								<dt class="text-[11px] font-medium tracking-[0.14em] text-lichen uppercase">Phone</dt>
								<dd class="mt-1"><a class="font-medium text-basalt hover:opacity-75" href="tel:<?php echo esc_attr(preg_replace('/[^\d+]/', '', $meta['phone'])); ?>"><?php echo esc_html($meta['phone']); ?></a></dd>
							</div>
						</div>
					<?php endif; ?>
					<div class="flex items-start gap-3">
						<?php solvang_icon('map-pin', 'mt-0.5 h-4 w-4 shrink-0 text-spruce'); ?>
						<div>
							<dt class="text-[11px] font-medium tracking-[0.14em] text-lichen uppercase">Location</dt>
							<dd class="mt-1 text-basalt"><?php echo esc_html($meta['region']); ?></dd>
							<dd class="font-mono-tabular mt-0.5 text-xs text-lichen"><?php echo esc_html($meta['coordinates']); ?> · <?php echo esc_html($meta['elevation']); ?></dd>
							<dd class="mt-1 text-xs text-lichen">Directions and the gate PIN are sent with your booking confirmation.</dd>
						</div>
					</div>
					<div class="flex items-start gap-3">
						<?php solvang_icon('compass', 'mt-0.5 h-4 w-4 shrink-0 text-spruce'); ?>
						<div>
							<dt class="text-[11px] font-medium tracking-[0.14em] text-lichen uppercase">Arrival</dt>
							<dd class="mt-1 text-basalt">Check-in from <?php echo esc_html($meta['checkInTime']); ?> · Check-out by <?php echo esc_html($meta['checkOutTime']); ?></dd>
						</div>
					</div>
				</dl>
			</div>

			<div class="lg:col-span-7">
				<?php if ($form) : ?>
					<form data-contact-form novalidate class="rounded-[14px] bg-white p-5 sm:p-7">
						<h2 class="font-display text-2xl font-normal text-basalt">Send us a message</h2>

						<div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
							<div>
								<label for="contact-name" class="<?php echo esc_attr($label); ?>">Your name *</label>
								<input id="contact-name" name="name" type="text" autocomplete="name" required class="<?php echo esc_attr($input); ?>">
								<p id="contact-name-error" data-error-for="name" role="alert" hidden class="<?php echo esc_attr($error); ?>"></p>
							</div>
							<div>
								<label for="contact-email" class="<?php echo esc_attr($label); ?>">Email address *</label>
								<input id="contact-email" name="email" type="email" autocomplete="email" required class="<?php echo esc_attr($input); ?>">
								<p id="contact-email-error" data-error-for="email" role="alert" hidden class="<?php echo esc_attr($error); ?>"></p>
							</div>
							<div class="sm:col-span-2">
								<label for="contact-dates" class="<?php echo esc_attr($label); ?>">Dates you have in mind (optional)</label>
								<input id="contact-dates" name="dates" type="text" placeholder="e.g. a week in late February" class="<?php echo esc_attr($input); ?>">
							</div>
							<div class="sm:col-span-2">
								<label for="contact-message" class="<?php echo esc_attr($label); ?>">Message *</label>
								<textarea id="contact-message" name="message" rows="6" required
									class="mt-1.5 w-full rounded-xl border border-stone-line bg-snow px-3.5 py-2.5 text-sm text-basalt placeholder:text-lichen-soft focus:border-spruce focus:bg-white"></textarea>
								<p id="contact-message-error" data-error-for="message" role="alert" hidden class="<?php echo esc_attr($error); ?>"></p>
							</div>
							<!-- Spam trap: hidden from people, bots fill it in. Must stay empty. -->
							<div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">
								<label for="contact-website">Website</label>
								<input id="contact-website" name="website" type="text" tabindex="-1" autocomplete="off">
							</div>
						</div>

						<p class="mt-4 text-xs text-lichen">We use your details only to reply. See our <?php echo do_shortcode('[cabin link="privacy-policy" text="privacy policy"]'); ?>.</p>

						<button type="submit" data-contact-submit class="btn-tactile mt-5 flex min-h-[48px] w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-spruce px-5 py-3.5 text-sm font-semibold text-white hover:bg-spruce-hover disabled:cursor-wait disabled:opacity-80 sm:w-auto">
							<span data-contact-idle>Send message</span>
							<span data-contact-busy hidden class="inline-flex items-center gap-2"><?php solvang_icon('loader-2', 'h-4 w-4 animate-spin'); ?>Sending…</span>
						</button>
						<p data-contact-form-error role="alert" hidden class="<?php echo esc_attr($error . ' mt-3'); ?>"></p>
					</form>

					<div data-contact-sent hidden tabindex="-1" class="rounded-[14px] bg-white p-6 text-center sm:p-8">
						<div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-spruce-soft text-spruce">
							<?php solvang_icon('check-circle-2', 'h-6 w-6'); ?>
						</div>
						<h2 class="mt-4 font-display text-3xl font-normal text-basalt">Thank you, <span data-contact-first-name></span>.</h2>
						<p class="mt-2 text-sm text-lichen">Your message has reached us. We’ll reply to <span data-contact-email class="font-medium text-basalt"></span>.</p>
					</div>
				<?php else : ?>
					<div class="rounded-[14px] bg-white p-6 sm:p-8">
						<h2 class="font-display text-2xl font-normal text-basalt">Write to us</h2>
						<a href="mailto:<?php echo esc_attr($meta['email']); ?>" class="btn-tactile mt-5 inline-flex min-h-[48px] items-center gap-2 rounded-xl bg-spruce px-5 py-3.5 text-sm font-semibold text-white hover:bg-spruce-hover">
							<?php solvang_icon('mail', 'h-4 w-4'); ?>
							<?php echo esc_html($meta['email']); ?>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
endwhile;

get_footer();
