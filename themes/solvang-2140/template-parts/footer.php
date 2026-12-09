<?php
/**
 * Footer: snowfield canvas, live Dolomites clock, hearth/snow toggles, magnetic CTA,
 * kinetic wordmark. Behaviour: assets/js/footer.js
 */
$meta = solvang_cabin()['meta'];
$img  = get_template_directory_uri() . '/assets/images/';
$toggle = 'btn-tactile inline-flex min-h-[36px] cursor-pointer items-center gap-1.5 rounded-full border px-3.5 py-1.5 font-mono-tabular text-[11px] font-medium tracking-[0.1em] uppercase';
$base = is_front_page() ? '' : home_url('/'); // section links lead back to the homepage
$footer_links = [
	['label' => 'The Refuge', 'href' => $base . '#story'],
	['label' => 'Architectural Gallery', 'href' => $base . '#gallery'],
	['label' => 'Spaces & Wellness', 'href' => $base . '#spaces'],
	['label' => 'Four Seasons', 'href' => $base . '#seasons'],
	['label' => 'Availability & Ledger', 'href' => $base . '#book'],
];
// Info pages that exist (WP Admin → Pages); a deleted or unpublished page just drops out.
$info_links = array_filter(array_map(
	fn($slug, $label) => ['label' => $label, 'href' => solvang_page_url($slug)],
	['my-booking', 'about', 'contact', 'booking-terms', 'privacy-policy'],
	['Manage Booking', 'About', 'Contact', 'Booking Terms', 'Privacy Policy']
), fn($link) => $link['href'] !== '');
// Closing lockup: logo mark + name letters + altitude digits (split from the Cabin name at the last space).
$wm_parts = solvang_brand_parts();
$wm_name  = mb_str_split(mb_strtoupper($wm_parts[0]));
$wm_num   = $wm_parts[1] !== '' ? mb_str_split($wm_parts[1]) : [];
?>
<footer data-footer class="dark-surface relative overflow-hidden bg-night text-white">
	<div class="pointer-events-none absolute inset-0 overflow-hidden">
		<img data-footer-photo <?php echo solvang_img($img . 'hero-exterior.jpg'); ?> alt="" loading="lazy" aria-hidden="true"
			class="h-full w-full object-cover object-center opacity-28 mix-blend-luminosity will-change-transform">
		<div data-footer-tint <?php solvang_swap(
			'absolute inset-0 transition-colors duration-700',
			'bg-gradient-to-b from-night/94 via-[#121914]/82 to-[#19130D]/92',
			'bg-gradient-to-b from-night/94 via-[#0F171A]/85 to-[#0B1214]/95',
			true
		); ?>></div>
	</div>

	<div data-footer-glow <?php solvang_swap('pointer-events-none absolute inset-0 opacity-40 transition-opacity duration-500', 'footer-glow-warm', 'footer-glow-cool', true); ?>></div>

	<canvas data-footer-snow aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

	<!-- Live telemetry + ambience controls -->
	<div class="relative z-10 border-b border-white/12 bg-black/30 backdrop-blur-md">
		<div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-3 px-5 py-3 sm:justify-between sm:px-8">
			<div class="flex flex-wrap items-center justify-center gap-5 font-mono-tabular text-[11px] tracking-[0.14em] text-white/85 uppercase">
				<span class="inline-flex items-center gap-2">
					<span data-footer-pulse <?php solvang_swap('ambient-pulse inline-block h-2 w-2 animate-pulse rounded-full', 'bg-ember', 'bg-glacier', true); ?>></span>
					Val Pusteria · <span data-footer-clock>--:--:--</span> CET
				</span>
				<span class="hidden sm:inline text-white/70"><?php echo esc_html($meta['coordinates']); ?></span>
			</div>

			<div class="flex items-center gap-2">
				<button type="button" data-footer-hearth aria-pressed="true"
					<?php solvang_swap($toggle, 'border-ember/65 bg-ember/20 text-[#F7CBA0]', 'border-white/25 bg-white/5 text-white/80 hover:border-white/45', true); ?>>
					<?php solvang_icon('flame', 'h-3.5 w-3.5'); ?>
					Hearth <span data-footer-hearth-label>On</span>
				</button>
				<button type="button" data-footer-snow-toggle aria-pressed="false"
					<?php solvang_swap($toggle, 'border-glacier/65 bg-glacier/20 text-[#D4EFFA]', 'border-white/25 bg-white/5 text-white/80 hover:border-white/45'); ?>>
					<?php solvang_icon('snowflake', 'h-3.5 w-3.5'); ?>
					Snow: <span data-footer-snow-label>gentle</span>
				</button>
			</div>
		</div>
	</div>

	<div class="relative z-10 mx-auto max-w-7xl px-5 pt-16 pb-10 sm:px-8 lg:pt-20">
		<div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-start">
			<div class="footer-stagger text-center lg:col-span-5 lg:text-left">
				<h2 class="font-display text-4xl leading-[1.03] font-normal tracking-[-0.02em] text-white sm:text-5xl lg:text-[3.5rem]">
					Light the hearth. <span class="italic text-ember">Watch the ridge disappear in snow.</span>
				</h2>
				<div class="mt-8 flex flex-wrap items-center justify-center gap-4 lg:justify-start">
					<button type="button" data-jump-book data-magnetic
						class="group inline-flex min-h-[48px] cursor-pointer items-center gap-2.5 rounded-full bg-white px-7 py-3.5 text-xs font-semibold tracking-[0.12em] text-basalt uppercase shadow-[0_12px_32px_rgba(229,167,108,0.22)] transition-transform duration-150 ease-out hover:bg-[#F4EFE9]">
						<span>Reserve Your Dates</span>
						<?php solvang_icon('arrow-right', 'h-4 w-4 transition-transform duration-200 group-hover:translate-x-1'); ?>
					</button>
					<a href="mailto:<?php echo esc_attr($meta['email']); ?>"
						class="btn-tactile inline-flex min-h-[48px] items-center gap-2 rounded-full border border-white/25 bg-white/8 px-5 py-3.5 text-xs font-medium text-white backdrop-blur-md hover:border-ember/60 hover:bg-white/14">
						<?php solvang_icon('mail', 'h-3.5 w-3.5 text-ember'); ?>
						<?php echo esc_html($meta['email']); ?>
					</a>
				</div>
			</div>

			<div class="footer-stagger lg:col-span-4">
				<div class="group overflow-hidden rounded-[14px] border border-white/18 bg-white/[0.06] p-4 backdrop-blur-xl transition-colors duration-300 hover:border-ember/45">
					<div class="relative overflow-hidden rounded-xl">
						<img <?php echo solvang_img($img . 'cedar-sauna.jpg', '(min-width: 1024px) 30vw, 100vw'); ?> alt="Wood-fired cedar sauna overlooking the snowy valley" loading="lazy"
							class="aspect-[16/9] w-full object-cover transition-transform duration-700 group-hover:scale-105">
						<div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent"></div>
						<div class="absolute bottom-3 left-3 flex items-center gap-2 font-mono-tabular text-[11px] tracking-[0.1em] text-white uppercase">
							<span class="h-1.5 w-1.5 rounded-full bg-ember"></span>
							<span>Wood-fired larch sauna · 85°C in 35 min</span>
						</div>
					</div>
					<div class="mt-4 space-y-2 text-xs text-white/85">
						<div class="flex items-start gap-2">
							<?php solvang_icon('map-pin', 'mt-0.5 h-3.5 w-3.5 shrink-0 text-ember'); ?>
							<span>25 min from Dobbiaco / Toblach via heated mountain road</span>
						</div>
						<div class="flex items-center gap-2 font-mono-tabular text-xs text-white/75">
							<?php solvang_icon('compass', 'h-3.5 w-3.5 text-ember'); ?>
							<span>Check-in <?php echo esc_html($meta['checkInTime']); ?> · Check-out <?php echo esc_html($meta['checkOutTime']); ?></span>
						</div>
					</div>
				</div>
			</div>

			<div class="footer-stagger flex flex-col items-center justify-between text-center lg:col-span-3 lg:items-start lg:text-left">
				<div>
					<div class="font-mono-tabular text-xs font-medium tracking-[0.14em] text-white/75 uppercase">Navigate</div>
					<ul class="mt-3 space-y-1 text-sm">
						<?php foreach ($footer_links as $link) : ?>
							<li>
								<a href="<?php echo esc_url($link['href']); ?>" class="nav-link group inline-flex min-h-[36px] items-center gap-2 text-white/85 transition-colors hover:text-white">
									<span class="h-1 w-1 rounded-full bg-ember opacity-0 transition-opacity duration-200 group-hover:opacity-100"></span>
									<span><?php echo esc_html($link['label']); ?></span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
				<button type="button" data-scroll-top
					class="btn-tactile group mt-6 inline-flex min-h-[44px] w-fit cursor-pointer items-center gap-2 rounded-full border border-white/25 bg-white/[0.06] px-4 py-2.5 font-mono-tabular text-[11px] tracking-[0.14em] text-white/90 uppercase backdrop-blur-sm hover:border-ember/70 hover:bg-white/12 hover:text-white">
					<span>Back to summit</span>
					<?php solvang_icon('arrow-up', 'h-3.5 w-3.5 text-ember transition-transform duration-200 group-hover:-translate-y-0.5'); ?>
				</button>
			</div>
		</div>

		<!-- Kinetic letter-by-letter wordmark (lift classes live in footer.js) -->
		<div class="wordmark-stage mt-16 overflow-hidden border-t border-white/12 pt-8 pb-2">
			<!-- Proportions follow the kit lockup (brand/logo/kit/horizontal.svg): mark ≈ 2.76 cap heights tall,
			     name tracked +220, digits at half cap height on the name's baseline. -->
			<div data-wordmark role="img" aria-label="<?php echo esc_attr($meta['name']); ?>" class="flex select-none items-center justify-center font-sans text-[clamp(1.5rem,8vw,7rem)] leading-none font-semibold uppercase">
				<?php solvang_logo_mark('on-dark mr-[0.72em] h-[1.93em] w-[1.93em] shrink-0'); ?>
				<span class="flex items-baseline" aria-hidden="true">
					<span class="tracking-[0.154em]">
						<?php foreach ($wm_name as $char) : ?><span data-wordmark-char class="wordmark-char inline-block cursor-default transition-all duration-300 ease-out will-change-transform translate-y-0 text-white/40"><?php echo esc_html($char); ?></span><?php endforeach; ?>
					</span>
					<?php if ($wm_num) : ?>
						<span class="ml-[0.23em] font-mono-tabular text-[0.48em] font-medium tracking-[0.13em]">
							<?php foreach ($wm_num as $char) : ?><span data-wordmark-char class="wordmark-char inline-block cursor-default transition-all duration-300 ease-out will-change-transform translate-y-0 text-white/40"><?php echo esc_html($char); ?></span><?php endforeach; ?>
						</span>
					<?php endif; ?>
				</span>
			</div>
			<p class="mt-2 text-center font-mono-tabular text-xs tracking-[0.18em] text-white/70 uppercase">Move across the ridge · Sweep the snowfield</p>
		</div>

		<div class="mt-6 flex flex-col items-center justify-between gap-3 border-t border-white/12 pt-6 text-xs text-white/70 sm:flex-row">
			<span>© <?php echo esc_html(gmdate('Y') . ' ' . $meta['name']); ?> · Val Pusteria, South Tyrol · Direct Bookings Only<?php echo $meta['cinCode'] ? esc_html(' · CIN ' . $meta['cinCode']) : ''; ?></span>
			<?php if ($info_links) : ?>
				<nav aria-label="Information" class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1">
					<?php foreach ($info_links as $link) : ?>
						<a href="<?php echo esc_url($link['href']); ?>" class="inline-flex min-h-[36px] items-center text-white/80 underline-offset-4 transition-colors hover:text-white hover:underline"><?php echo esc_html($link['label']); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
			<span class="font-mono-tabular tracking-[0.12em] uppercase">2,140 m · Dolomites</span>
		</div>
	</div>
</footer>
