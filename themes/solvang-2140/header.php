<?php
/**
 * Opening of every page except the homepage (front-page.php has its own, with the
 * preloader): <head>, skip link, navbar, then <main>. Closed by footer.php.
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
	<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-full focus:bg-spruce focus:px-5 focus:py-2.5 focus:text-xs focus:font-semibold focus:text-white focus:shadow-lg">
		Skip to main content
	</a>

	<?php get_template_part('template-parts/navbar'); ?>

	<main id="main-content">
