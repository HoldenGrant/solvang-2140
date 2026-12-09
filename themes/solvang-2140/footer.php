<?php
/**
 * Closing of every page except the homepage: </main>, site footer, scripts.
 */

if (!defined('ABSPATH')) {
	exit;
}
?>
	</main>

	<?php get_template_part('template-parts/footer'); ?>
</div>

<?php wp_footer(); ?>
</body>
</html>
