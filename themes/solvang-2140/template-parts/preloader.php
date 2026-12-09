<?php
/**
 * Brief logo preloader: the Benchmark mark "surveys" itself in. The arrow rises from the ground,
 * the level bar draws out, then the name settles underneath (stacked lockup from brand/logo/kit).
 * Hides itself with a CSS animation (.slv-preloader in tools/tailwind/input.css), so it can
 * never get stuck even if JavaScript fails. Skipped entirely under prefers-reduced-motion.
 */
$pre_parts = solvang_brand_parts();
?>
<div aria-hidden="true" class="slv-preloader fixed inset-0 z-50 flex flex-col items-center justify-center bg-stone-bg">
	<?php solvang_logo_mark('h-16 w-16'); ?>
	<div class="slv-preloader-name mt-6 flex items-baseline gap-2.5 whitespace-nowrap text-spruce uppercase">
		<span class="font-sans text-[15px] font-semibold tracking-[0.22em]"><?php echo esc_html($pre_parts[0]); ?></span>
		<?php if ($pre_parts[1] !== '') : ?>
			<span class="font-mono-tabular text-[11px] font-medium tracking-[0.18em]"><?php echo esc_html($pre_parts[1]); ?></span>
		<?php endif; ?>
	</div>
</div>
