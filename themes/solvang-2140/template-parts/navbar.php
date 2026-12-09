<?php
/**
 * Sticky header: scroll-progress bar, active-section links, mobile drawer. Behaviour: assets/js/nav.js
 */
$nav_links = [
	['id' => 'story', 'label' => 'The Refuge'],
	['id' => 'gallery', 'label' => 'Gallery'],
	['id' => 'spaces', 'label' => 'Spaces'],
	['id' => 'seasons', 'label' => 'Seasons'],
	['id' => 'book', 'label' => 'Availability'],
];
// On other pages (About, Contact…) section links point back to the homepage, and the bar
// starts solid because there's no dark hero photo behind it.
$is_home = is_front_page();
$base    = $is_home ? '' : home_url('/');
?>
<header data-nav <?php echo $is_home ? '' : 'data-nav-static'; ?> <?php solvang_swap(
	'fixed inset-x-0 top-0 z-40 transition-all duration-300',
	'bg-stone-bg/95 text-basalt shadow-xs backdrop-blur-md',
	'dark-surface bg-gradient-to-b from-black/60 to-transparent text-white',
	!$is_home
); ?>>
	<!-- Top hairline scroll progress bar -->
	<div data-nav-progress class="pointer-events-none absolute inset-x-0 top-0 h-[2px] origin-left scale-x-0 bg-gradient-to-r from-spruce via-[#2F634F] to-[#D89B62]"></div>

	<div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-8">
		<a href="<?php echo $is_home ? '#top' : esc_url(home_url('/')); ?>" data-nav-close class="group inline-flex min-h-[44px] items-center gap-2.5 pr-2">
			<?php solvang_logo_mark('h-6 w-6 shrink-0 transition-transform duration-300 group-hover:-translate-y-0.5'); ?>
			<?php
			// Lockup type: the name in the display serif, a trailing altitude in mono ("Solvang" + "2140").
			$brand_parts = solvang_brand_parts();
			?>
			<span class="flex items-baseline gap-2 whitespace-nowrap uppercase">
				<span class="font-sans text-[13px] font-semibold tracking-[0.22em] max-[379px]:tracking-[0.12em]"><?php echo esc_html($brand_parts[0]); ?></span>
				<?php if ($brand_parts[1] !== '') : ?>
					<span class="font-mono-tabular text-[10px] font-medium tracking-[0.16em] max-[379px]:hidden"><?php echo esc_html($brand_parts[1]); ?></span>
				<?php endif; ?>
			</span>
		</a>

		<nav aria-label="Primary navigation" class="hidden items-center gap-8 text-[13px] font-medium md:flex">
			<?php foreach ($nav_links as $link) : ?>
				<a href="<?php echo esc_url($base) . '#' . esc_attr($link['id']); ?>" data-nav-link="<?php echo esc_attr($link['id']); ?>" data-active="false"
					<?php solvang_swap('nav-link py-1 transition-opacity', 'opacity-100 font-semibold', 'opacity-80 hover:opacity-100'); ?>>
					<?php echo esc_html($link['label']); ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<div class="flex items-center gap-2">
			<button type="button" data-jump-book data-nav-close data-nav-solid
				<?php solvang_swap(
					'btn-tactile group inline-flex min-h-[44px] cursor-pointer items-center gap-2 whitespace-nowrap rounded-full px-4 py-2.5 text-xs font-semibold tracking-[0.12em] uppercase sm:px-5 max-[359px]:px-3 max-[359px]:tracking-[0.04em]',
					'bg-spruce text-white shadow-sm hover:bg-spruce-hover',
					'bg-white text-basalt shadow-md hover:bg-stone-bg',
					!$is_home
				); ?>>
				<span>Reserve Stay</span>
				<?php solvang_icon('arrow-right', 'hidden h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5 sm:block'); // no room on a 360–390 px phone ?>
			</button>

			<!-- Mobile menu toggle (44×44 touch target) -->
			<button type="button" data-nav-toggle data-nav-solid aria-expanded="false" aria-controls="mobile-navigation" aria-label="Open navigation menu"
				<?php solvang_swap(
					'inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-full border transition-colors md:hidden',
					'border-stone-line bg-white text-basalt hover:bg-[#E4E8E1]',
					'border-white/35 bg-black/35 text-white hover:bg-black/55',
					!$is_home
				); ?>>
				<span data-nav-icon-open><?php solvang_icon('menu', 'h-5 w-5'); ?></span>
				<span data-nav-icon-close hidden><?php solvang_icon('x', 'h-5 w-5'); ?></span>
			</button>
		</div>
	</div>

	<!-- Mobile navigation drawer -->
	<nav id="mobile-navigation" data-nav-drawer aria-label="Mobile navigation" hidden class="border-t border-mist bg-stone-bg px-5 py-4 md:hidden">
		<ul class="divide-y divide-mist/70">
			<?php foreach ($nav_links as $link) : ?>
				<li>
					<a href="<?php echo esc_url($base) . '#' . esc_attr($link['id']); ?>" data-nav-close data-nav-link="<?php echo esc_attr($link['id']); ?>"
						<?php solvang_swap('flex min-h-[48px] items-center justify-between text-base font-medium transition-colors', 'text-spruce font-semibold', 'text-basalt'); ?>>
						<span><?php echo esc_html($link['label']); ?></span>
						<?php solvang_icon('arrow-right', 'h-4 w-4 opacity-50'); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
</header>
