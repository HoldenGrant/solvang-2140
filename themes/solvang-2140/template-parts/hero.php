<?php
/**
 * Full-screen hero: scroll-scrubbed glass-entry video (desktop) + room-to-room walkthrough.
 * Every room card is rendered here; assets/js/hero.js shows one at a time and plays the clips.
 */
$img   = get_template_directory_uri() . '/assets/images/';
$video = get_template_directory_uri() . '/assets/videos/';

$tour_rooms = [
	'hearth' => [
		'title'   => 'The hearth room',
		'area'    => '68 m²',
		'lead'    => 'Three walls of glass facing the Dolomite massif.',
		'detail'  => 'A suspended steel stove, low linen sofas, and nothing on the walls—because the ridge is the picture.',
		'actions' => [
			['label' => 'Go to the kitchen', 'target' => 'kitchen'],
			['label' => 'Walk to the sauna', 'target' => 'sauna'],
			['label' => 'Primary suite', 'target' => 'bedroom'],
		],
	],
	'kitchen' => [
		'title'   => 'The kitchen',
		'area'    => '36 m²',
		'lead'    => 'Honed dolomite stone, brushed larch, and warm brass.',
		'detail'  => 'A horizontal window runs the length of the worktop, framing snow-dusted evergreens just outside.',
		'actions' => [
			['label' => 'Back to the hearth', 'target' => 'hearth', 'back' => true],
			['label' => 'Walk to the sauna', 'target' => 'sauna'],
		],
	],
	'sauna' => [
		'title'   => 'The sauna terrace',
		'area'    => '42 m²',
		'lead'    => 'Wood-fired larch sauna and 39°C cedar tub over the drop-off.',
		'detail'  => 'Step straight from the heated slate deck into fresh powder while the valley disappears in mist.',
		'actions' => [
			['label' => 'Back to the hearth', 'target' => 'hearth', 'back' => true],
			['label' => 'Reserve this stay', 'target' => 'book'],
		],
	],
	'bedroom' => [
		'title'   => 'North ridge suite',
		'area'    => '38 m²',
		'lead'    => 'Unfinished larch paneling and Belgian stone-washed linen.',
		'detail'  => 'A floor-to-ceiling corner window wakes you to morning mist drifting across the northern peaks.',
		'actions' => [
			['label' => 'Back to the hearth', 'target' => 'hearth', 'back' => true],
			['label' => 'Go to the kitchen', 'target' => 'kitchen'],
		],
	],
];

// Initial rate shown before JS picks the first open stay: tomorrow's nightly rate.
$tomorrow_rate = solvang_nightly_rate(gmdate('Y-m-d', strtotime('+1 day')));
?>
<section id="top" data-hero data-video-base="<?php echo esc_url($video); ?>"
	class="dark-surface relative flex h-screen min-h-[640px] w-full flex-col justify-between overflow-hidden bg-night-hero text-white">

	<!-- Layer 1: glass-entry video (exterior → hearth room). Desktop (≥1024px) scrubs it with scroll,
	     so hero.js switches it to preload="auto" there; phones get the 720p file and only fetch it
	     when "Step inside" is tapped. Desktop file has a keyframe every 0.5 s for smooth scrubbing. -->
	<video data-hero-entry poster="<?php echo esc_url(solvang_webp($img . 'hero-exterior.jpg')); ?>"
		muted playsinline preload="metadata" class="pointer-events-none absolute inset-0 z-0 h-full w-full object-cover">
		<source media="(min-width: 1024px)" src="<?php echo esc_url($video . 'exterior-to-hearth.mp4'); ?>" type="video/mp4">
		<source src="<?php echo esc_url($video . '720/exterior-to-hearth.mp4'); ?>" type="video/mp4">
	</video>

	<!-- Layer 2: room-to-room walkthrough clip (src set by hero.js) -->
	<video data-hero-walk muted playsinline preload="auto" hidden class="pointer-events-none absolute inset-0 z-[1] h-full w-full object-cover"></video>

	<!-- Layer 3: still photo for the primary suite (no clip) -->
	<img data-hero-bedroom hidden <?php echo solvang_img($img . 'master-bedroom.jpg'); ?> alt="Minimalist pale-larch master bedroom overlooking misty mountain peaks"
		class="pointer-events-none absolute inset-0 z-[2] h-full w-full object-cover">

	<!-- Atmospheric vignette (lighter while walking) -->
	<div data-hero-vignette <?php solvang_swap(
		'pointer-events-none absolute inset-0 z-[3] transition-opacity duration-500',
		'opacity-30 bg-gradient-to-t from-night/60 via-transparent to-night/35',
		'opacity-100 bg-gradient-to-t from-night/80 via-night/10 to-night/45'
	); ?>></div>

	<!-- Top row: "Outside" return button + spec card -->
	<div class="relative z-20 mx-auto flex w-full max-w-7xl items-start justify-between px-5 pt-24 sm:px-8">
		<div>
			<button type="button" data-hero-go="exterior" data-hero-outside hidden
				class="btn-tactile inline-flex min-h-[40px] cursor-pointer items-center gap-2 rounded-full border border-white/25 bg-night-soft/60 px-4 py-2 text-xs font-medium text-white backdrop-blur-md hover:border-white/55 hover:bg-night-soft/80">
				<?php solvang_icon('arrow-left', 'h-3.5 w-3.5'); ?>
				<span>Outside</span>
			</button>
		</div>

		<div data-hero-spec <?php solvang_swap(
			'hidden rounded-2xl border border-white/20 bg-night-soft/55 px-5 py-3.5 text-xs text-white/90 backdrop-blur-md transition-opacity duration-300 sm:block',
			'opacity-100',
			'pointer-events-none opacity-0',
			true
		); ?>>
			<dl class="space-y-1">
				<div class="flex gap-2">
					<dt class="text-white/55">Location:</dt>
					<dd class="font-medium">Val Pusteria, Dolomites</dd>
				</div>
				<div class="flex gap-2">
					<dt class="text-white/55">Sleeps:</dt>
					<dd class="font-medium"><?php echo esc_html(solvang_meta('maxGuests') . ' in ' . solvang_meta('bedrooms') . ' suites'); ?></dd>
				</div>
				<div class="flex gap-2">
					<dt class="text-white/55">Area:</dt>
					<dd class="font-mono-tabular font-medium"><?php echo esc_html(solvang_meta('interiorArea')); ?></dd>
				</div>
				<div class="flex gap-2">
					<dt class="text-white/55">Rate:</dt>
					<dd class="font-mono-tabular font-medium">
						<span data-bind="avg-rate"><?php echo esc_html(solvang_money($tomorrow_rate)); ?></span>/nt · <span data-bind="stay-label">2 guests</span>
					</dd>
				</div>
			</dl>
		</div>
	</div>

	<!-- Centre lockup (fades out as you glide through the glass) -->
	<div data-hero-lockup <?php solvang_swap(
		'pointer-events-none relative z-10 mx-auto w-full max-w-7xl px-5 transition-all duration-500 sm:px-8',
		'translate-y-0 opacity-100',
		'-translate-y-6 opacity-0',
		true
	); ?>>
		<div class="max-w-3xl select-none">
			<h1 class="leading-[0.86] tracking-[-0.04em] text-white drop-shadow-sm">
				<span class="block font-sans text-[clamp(4rem,13vw,9.5rem)] font-bold uppercase">SOLVANG</span>
				<span class="block font-display text-[clamp(3.6rem,11vw,8rem)] font-normal italic text-white/95">2140</span>
			</h1>
		</div>
	</div>

	<!-- Bottom stage: exterior prompt OR the room card -->
	<div class="relative z-20 mx-auto flex w-full max-w-7xl items-end justify-between gap-6 px-5 pb-8 sm:px-8 sm:pb-10">
		<div data-hero-exterior-bar class="flex w-full flex-col items-center justify-between gap-4 sm:flex-row">
			<button type="button" data-hero-go="hearth"
				class="btn-tactile group inline-flex min-h-[46px] cursor-pointer items-center gap-2.5 rounded-full bg-white px-6 py-3 text-xs font-semibold tracking-[0.12em] text-basalt uppercase shadow-lg hover:bg-stone-bg">
				<span>Step inside the cabin</span>
				<?php solvang_icon('arrow-right', 'h-4 w-4 transition-transform duration-200 group-hover:translate-x-1'); ?>
			</button>

			<div class="flex items-center gap-2 font-mono-tabular text-xs tracking-[0.14em] text-white/85">
				<span>Scroll to go in through the glass</span>
				<?php solvang_icon('arrow-down', 'slv-drift h-3.5 w-3.5 text-ember'); ?>
			</div>

			<button type="button" data-jump-book
				class="btn-tactile hidden min-h-[46px] cursor-pointer items-center gap-2 rounded-full border border-white/35 bg-night-soft/55 px-5 py-3 text-xs font-semibold tracking-[0.1em] text-white uppercase backdrop-blur-md hover:border-white/70 sm:inline-flex">
				<span>Book a stay</span>
				<?php solvang_icon('arrow-right', 'h-3.5 w-3.5'); ?>
			</button>
		</div>

		<?php foreach ($tour_rooms as $room_id => $room) : ?>
			<div data-hero-room="<?php echo esc_attr($room_id); ?>" hidden
				class="w-full max-w-lg rounded-2xl border border-white/18 bg-night-soft/72 p-6 shadow-[0_24px_60px_rgba(0,0,0,0.45)] backdrop-blur-xl sm:p-7">
				<div class="flex items-baseline gap-3">
					<h2 class="font-display text-3xl font-normal text-white sm:text-4xl"><?php echo esc_html($room['title']); ?></h2>
					<span class="font-mono-tabular text-xs text-white/65"><?php echo esc_html($room['area']); ?></span>
				</div>
				<p class="mt-2.5 text-sm font-medium text-white/95"><?php echo esc_html($room['lead']); ?></p>
				<p class="mt-1.5 text-xs leading-relaxed text-white/75 sm:text-sm"><?php echo esc_html($room['detail']); ?></p>

				<div class="mt-5 flex flex-wrap gap-2.5">
					<?php foreach ($room['actions'] as $action) :
						$is_book = $action['target'] === 'book';
						$is_back = !empty($action['back']);
						?>
						<button type="button" <?php echo $is_book ? 'data-jump-book' : 'data-hero-go="' . esc_attr($action['target']) . '"'; ?>
							class="btn-tactile inline-flex min-h-[40px] cursor-pointer items-center gap-2 rounded-xl px-4 py-2 text-xs font-medium transition-colors <?php echo $is_book ? 'bg-white text-basalt hover:bg-stone-bg' : 'border border-white/25 bg-white/10 text-white hover:border-white/55 hover:bg-white/20'; ?>">
							<?php if ($is_back) { solvang_icon('arrow-left', 'h-3.5 w-3.5'); } ?>
							<span><?php echo esc_html($action['label']); ?></span>
							<?php if ($is_book) { solvang_icon('arrow-right', 'h-3.5 w-3.5'); } ?>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</section>
