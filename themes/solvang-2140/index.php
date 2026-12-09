<?php
/**
 * Required fallback template. This is a one-page site, so every other URL
 * (blog index, archives, 404…) shows the same page as the homepage.
 */

if (!defined('ABSPATH')) {
	exit;
}

require __DIR__ . '/front-page.php';
