<?php
/**
 * Homepage template (WordPress loads front-page.php for the site front page).
 * Each section is its own file in template-parts/, in page order below.
 */

if (!defined('ABSPATH')) {
	exit;
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class('bg-stone-bg text-basalt antialiased'); ?>>
<?php wp_body_open(); ?>

<div class="min-h-screen bg-stone-bg text-basalt">
	<?php get_template_part('template-parts/preloader'); ?>

	<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-full focus:bg-spruce focus:px-5 focus:py-2.5 focus:text-xs focus:font-semibold focus:text-white focus:shadow-lg">
		Skip to main content
	</a>

	<?php get_template_part('template-parts/navbar'); ?>

	<main id="main-content">
		<?php
		get_template_part('template-parts/hero');
		get_template_part('template-parts/story');
		get_template_part('template-parts/gallery');
		get_template_part('template-parts/floor-plan');
		get_template_part('template-parts/ridge');
		get_template_part('template-parts/amenities-seasons');
		get_template_part('template-parts/booking');
		?>
	</main>

	<?php
	get_template_part('template-parts/footer');
	get_template_part('template-parts/checkout-modal');
	?>
</div>

<?php wp_footer(); ?>
</body>
</html>
