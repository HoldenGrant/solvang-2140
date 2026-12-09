<?php
/**
 * Any WordPress Page (About, Booking Terms, Privacy Policy, pages you add yourself).
 * Write the content in WP Admin → Pages; this file only frames it in the site's style.
 * The Contact page uses page-contact.php instead.
 */

if (!defined('ABSPATH')) {
	exit;
}

get_header();

while (have_posts()) :
	the_post();
	?>
	<article class="mx-auto max-w-3xl px-5 pt-32 pb-24 sm:px-8 lg:pt-40">
		<header class="border-b border-stone-line pb-8">
			<h1 class="font-display text-4xl leading-[1.04] font-normal tracking-[-0.02em] text-basalt sm:text-5xl"><?php the_title(); ?></h1>
		</header>

		<div class="slv-prose mt-10">
			<?php the_content(); ?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
