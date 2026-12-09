<?php
/**
 * Contact form messages: POST /wp-json/solvang/v1/contact { name, email, dates, message }.
 *
 * Each message is saved as a private "Message" (WP Admin → Reservations → Messages) AND
 * emailed to the cabin's booking email (WP Admin → Cabin → Details), with Reply-To set to
 * the guest. Saving first means nothing is lost while email delivery isn't set up yet.
 */

if (!defined('ABSPATH')) {
	exit;
}

const SOLVANG_MESSAGE_TYPE = 'solvang_message';

add_action('init', function () {
	register_post_type(SOLVANG_MESSAGE_TYPE, [
		'labels'          => [
			'name'          => 'Messages',
			'singular_name' => 'Message',
			'edit_item'     => 'Message',
			'search_items'  => 'Search messages',
			'not_found'     => 'No messages yet.',
			'all_items'     => 'Messages',
		],
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => 'edit.php?post_type=' . SOLVANG_RESERVATION_TYPE,
		'show_in_rest'    => false,
		'supports'        => ['title'],
		'capability_type' => 'post',
		'map_meta_cap'    => true,
		'capabilities'    => array_fill_keys([
			'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts',
			'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts',
			'delete_private_posts', 'delete_published_posts',
		], 'manage_options') + ['create_posts' => 'do_not_allow'], // messages only come from the form
	]);
});

add_action('rest_api_init', function () {
	register_rest_route('solvang/v1', '/contact', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'solvang_booking_rest_contact',
		'args'                => [
			'name'    => ['type' => 'string', 'required' => true],
			'email'   => ['type' => 'string', 'required' => true],
			'message' => ['type' => 'string', 'required' => true],
			'dates'   => ['type' => 'string', 'default' => ''],
			'website' => ['type' => 'string', 'default' => ''], // honeypot
		],
	]);
});

function solvang_booking_rest_contact(WP_REST_Request $request) {
	if (solvang_booking_rate_limited('contact', 5, SOLVANG_RATE_WINDOW)) {
		return new WP_Error('solvang_rate_limited', 'You’ve sent several messages already. Please wait a few minutes, or email us directly.', ['status' => 429]);
	}
	if (trim((string) $request['website']) !== '') {
		return new WP_Error('solvang_rejected', 'Your message could not be sent.', ['status' => 400]);
	}

	$name    = sanitize_text_field((string) $request['name']);
	$email   = sanitize_email((string) $request['email']);
	$dates   = sanitize_text_field((string) $request['dates']);
	$message = sanitize_textarea_field((string) $request['message']);

	$errors = [];
	if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
		$errors['name'] = 'Please enter your name.';
	}
	if (!is_email($email)) {
		$errors['email'] = 'Please enter a valid email address so we can reply.';
	}
	if (mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
		$errors['message'] = mb_strlen($message) > 5000 ? 'Please keep your message under 5,000 characters.' : 'Please write a short message (at least 10 characters).';
	}
	if (mb_strlen($dates) > 120) {
		$dates = mb_substr($dates, 0, 120);
	}
	if ($errors) {
		return new WP_Error('solvang_invalid_message', 'Please check the highlighted fields.', ['status' => 400, 'fields' => $errors]);
	}

	$post_id = wp_insert_post([
		'post_type'    => SOLVANG_MESSAGE_TYPE,
		'post_status'  => 'publish',
		'post_title'   => $name,
		'post_content' => $message,
	], true);
	if (is_wp_error($post_id)) {
		return new WP_Error('solvang_save_failed', 'We couldn’t send your message. Please email us directly.', ['status' => 500]);
	}
	update_post_meta($post_id, '_slv_msg_email', $email);
	update_post_meta($post_id, '_slv_msg_dates', $dates);

	$to = function_exists('solvang_meta') && is_email(solvang_meta('email')) ? solvang_meta('email') : get_option('admin_email');
	$site = get_bloginfo('name');
	$body = "New message from the contact form on $site\n\n"
		. "Name:  $name\nEmail: $email\n" . ($dates !== '' ? "Dates: $dates\n" : '')
		. "\n$message\n\n"
		. "Reply to this email to answer $name directly.\n"
		. 'All messages: ' . admin_url('edit.php?post_type=' . SOLVANG_MESSAGE_TYPE) . "\n";
	// No header injection: sanitize_text_field strips newlines; quotes/brackets removed from the display name.
	$display = str_replace(['"', '<', '>', ','], '', $name);
	$sent = wp_mail($to, "New message from $display · $site", $body, ['Reply-To: "' . $display . '" <' . $email . '>']);
	update_post_meta($post_id, '_slv_msg_emailed', $sent ? 'yes' : 'no');

	return new WP_REST_Response(['ok' => true], 201);
}

// ---- Admin list + read-only view --------------------------------------------------------------

add_filter('manage_' . SOLVANG_MESSAGE_TYPE . '_posts_columns', fn() => [
	'cb'          => '<input type="checkbox">',
	'title'       => 'From',
	'slv_email'   => 'Email',
	'slv_message' => 'Message',
	'date'        => 'Received',
]);

add_action('manage_' . SOLVANG_MESSAGE_TYPE . '_posts_custom_column', function (string $column, int $post_id) {
	if ($column === 'slv_email') {
		$email = (string) get_post_meta($post_id, '_slv_msg_email', true);
		printf('<a href="mailto:%1$s">%1$s</a>', esc_attr($email));
		if (get_post_meta($post_id, '_slv_msg_emailed', true) === 'no') {
			echo '<br><small style="color:#b32d2e">Email notification failed: set up email sending (e.g. an SMTP plugin).</small>';
		}
	} elseif ($column === 'slv_message') {
		$dates = (string) get_post_meta($post_id, '_slv_msg_dates', true);
		if ($dates !== '') {
			echo '<strong>' . esc_html('Dates: ' . $dates) . '</strong><br>';
		}
		echo esc_html(wp_trim_words(get_post_field('post_content', $post_id), 30));
	}
}, 10, 2);

add_filter('post_row_actions', function (array $actions, WP_Post $post) {
	if ($post->post_type === SOLVANG_MESSAGE_TYPE) {
		unset($actions['inline hide-if-no-js']);
		$email = (string) get_post_meta($post->ID, '_slv_msg_email', true);
		$actions = ['slv_reply' => '<a href="' . esc_url('mailto:' . $email . '?subject=' . rawurlencode('Re: your message to ' . get_bloginfo('name'))) . '"><strong>Reply by email</strong></a>'] + $actions;
	}
	return $actions;
}, 10, 2);

add_action('add_meta_boxes_' . SOLVANG_MESSAGE_TYPE, function () {
	add_meta_box('solvang_message', 'Message', function (WP_Post $post) {
		$email = (string) get_post_meta($post->ID, '_slv_msg_email', true);
		$dates = (string) get_post_meta($post->ID, '_slv_msg_dates', true);
		echo '<p><strong>' . esc_html($post->post_title) . '</strong> · <a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a></p>';
		if ($dates !== '') {
			echo '<p>Dates: ' . esc_html($dates) . '</p>';
		}
		echo '<div style="white-space:pre-wrap;padding:12px 14px;background:#f6f7f7;border-radius:6px;max-width:720px">' . esc_html($post->post_content) . '</div>';
		echo '<p><a class="button button-primary" href="' . esc_url('mailto:' . $email . '?subject=' . rawurlencode('Re: your message to ' . get_bloginfo('name'))) . '">Reply by email</a></p>';
	}, SOLVANG_MESSAGE_TYPE, 'normal', 'high');
});
