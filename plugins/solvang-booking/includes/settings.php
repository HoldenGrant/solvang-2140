<?php
/**
 * WP Admin → Reservations → Payments: Stripe keys, test/live mode, deposit %.
 *
 * Stored in the option `solvang_booking_payments`. Secret values are never printed back
 * in full (only the last 4 characters); leaving a secret field empty keeps the saved one.
 * A constant in wp-config.php (SOLVANG_STRIPE_PUBLISHABLE_KEY / _SECRET_KEY / _WEBHOOK_SECRET)
 * still wins over these settings, for hosts that prefer keys outside the database.
 */

if (!defined('ABSPATH')) {
	exit;
}

const SOLVANG_PAYMENTS_OPTION = 'solvang_booking_payments';

function solvang_payments_settings(): array {
	return wp_parse_args((array) get_option(SOLVANG_PAYMENTS_OPTION, []), [
		'mode'            => 'test',
		'test_pk'         => '',
		'test_sk'         => '',
		'test_webhook'    => '',
		'live_pk'         => '',
		'live_sk'         => '',
		'live_webhook'    => '',
		'deposit_percent' => SOLVANG_BOOKING_DEPOSIT_PERCENT,
	]);
}

/** The active key: 'publishable', 'secret' or 'webhook'. wp-config.php constants win. */
function solvang_stripe_key(string $which): string {
	$constant = ['publishable' => 'SOLVANG_STRIPE_PUBLISHABLE_KEY', 'secret' => 'SOLVANG_STRIPE_SECRET_KEY', 'webhook' => 'SOLVANG_STRIPE_WEBHOOK_SECRET'][$which];
	if (defined($constant) && constant($constant)) {
		return (string) constant($constant);
	}
	$s = solvang_payments_settings();
	$field = ['publishable' => 'pk', 'secret' => 'sk', 'webhook' => 'webhook'][$which];
	return (string) $s[$s['mode'] . '_' . $field];
}

function solvang_booking_deposit_percent(): int {
	return max(1, min(100, (int) solvang_payments_settings()['deposit_percent']));
}

// ---- Page ----------------------------------------------------------------------------------

add_action('admin_menu', function () {
	add_submenu_page('edit.php?post_type=' . SOLVANG_RESERVATION_TYPE, 'Payments', 'Payments', 'manage_options', 'solvang-payments', 'solvang_payments_page');
});

add_action('admin_init', function () {
	register_setting('solvang_payments', SOLVANG_PAYMENTS_OPTION, [
		'type'              => 'array',
		'sanitize_callback' => 'solvang_payments_sanitize',
		'show_in_rest'      => false,
	]);
});

function solvang_payments_sanitize($input): array {
	$old = solvang_payments_settings();
	$input = is_array($input) ? $input : [];
	$out = $old;

	$out['mode'] = ($input['mode'] ?? '') === 'live' ? 'live' : 'test';
	$out['deposit_percent'] = max(1, min(100, (int) ($input['deposit_percent'] ?? $old['deposit_percent'])));

	// Expected prefixes catch keys pasted into the wrong box (or test keys in the live row).
	$rules = [
		'test_pk' => ['pk_test_'], 'test_sk' => ['sk_test_', 'rk_test_'], 'test_webhook' => ['whsec_'],
		'live_pk' => ['pk_live_'], 'live_sk' => ['sk_live_', 'rk_live_'], 'live_webhook' => ['whsec_'],
	];
	$labels = [
		'test_pk' => 'Test publishable key', 'test_sk' => 'Test secret key', 'test_webhook' => 'Test webhook secret',
		'live_pk' => 'Live publishable key', 'live_sk' => 'Live secret key', 'live_webhook' => 'Live webhook secret',
	];
	foreach ($rules as $field => $prefixes) {
		if (!empty($input["remove_$field"])) {
			$out[$field] = '';
			continue;
		}
		$value = trim(sanitize_text_field($input[$field] ?? ''));
		if ($value === '') {
			continue; // empty = keep the saved value (secrets are never printed back)
		}
		$ok = false;
		foreach ($prefixes as $prefix) {
			$ok = $ok || str_starts_with($value, $prefix);
		}
		if (!$ok) {
			add_settings_error(SOLVANG_PAYMENTS_OPTION, $field, sprintf('%s not saved: it should start with %s.', $labels[$field], implode(' or ', $prefixes)));
			continue;
		}
		$out[$field] = $value;
	}

	if ($out['mode'] === 'live' && (!$out['live_pk'] || !$out['live_sk'])) {
		add_settings_error(SOLVANG_PAYMENTS_OPTION, 'mode', 'Live mode is on but the live keys are missing, so card payments are switched off until you add them.', 'warning');
	}
	delete_transient('solvang_stripe_account_check');
	return $out;
}

/** "sk_test_…4F2a" — enough to recognise a key, useless to steal. */
function solvang_payments_masked(string $value): string {
	return $value === '' ? '' : substr($value, 0, strpos($value, '_', 3) + 1) . '…' . substr($value, -4);
}

function solvang_payments_page(): void {
	if (!current_user_can('manage_options')) {
		return;
	}
	$s = solvang_payments_settings();
	$name = SOLVANG_PAYMENTS_OPTION;
	$overridden = array_filter(['SOLVANG_STRIPE_PUBLISHABLE_KEY', 'SOLVANG_STRIPE_SECRET_KEY', 'SOLVANG_STRIPE_WEBHOOK_SECRET'], fn($c) => defined($c) && constant($c));

	$key_row = function (string $field, string $label, bool $secret, string $help = '') use ($s, $name) {
		$saved = $s[$field];
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr($field); ?>"><?php echo esc_html($label); ?></label></th>
			<td>
				<?php if ($secret) : ?>
					<input type="password" class="regular-text code" id="<?php echo esc_attr($field); ?>" name="<?php echo esc_attr("{$name}[$field]"); ?>" value="" autocomplete="new-password"
						placeholder="<?php echo esc_attr($saved ? 'Saved: ' . solvang_payments_masked($saved) . ' (leave empty to keep)' : ''); ?>">
				<?php else : ?>
					<input type="text" class="regular-text code" id="<?php echo esc_attr($field); ?>" name="<?php echo esc_attr("{$name}[$field]"); ?>" value="<?php echo esc_attr($saved); ?>" autocomplete="off">
				<?php endif; ?>
				<?php if ($saved) : ?>
					<label style="margin-left:8px"><input type="checkbox" name="<?php echo esc_attr("{$name}[remove_$field]"); ?>" value="1"> Remove</label>
				<?php endif; ?>
				<?php if ($help) : ?><p class="description"><?php echo wp_kses($help, ['a' => ['href' => [], 'target' => []], 'code' => []]); ?></p><?php endif; ?>
			</td>
		</tr>
		<?php
	};
	?>
	<div class="wrap">
		<h1>Payments</h1>
		<p>A <?php echo (int) solvang_booking_deposit_percent(); ?>% deposit is held on the guest’s card when they send a request, charged when you click <strong>Confirm</strong>, and released if you decline or don’t answer within <?php echo (int) SOLVANG_BOOKING_HOLD_HOURS; ?> hours. Leave the keys empty to take requests without a card.</p>

		<?php settings_errors(); // pages outside the Settings menu must print these ("Settings saved." too) themselves ?>
		<?php solvang_payments_status_notice(); ?>

		<?php if ($overridden) : ?>
			<div class="notice notice-info inline"><p><strong>wp-config.php</strong> defines <?php echo esc_html(implode(', ', $overridden)); ?>. Those values are used instead of the matching fields below.</p></div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields('solvang_payments'); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Mode</th>
					<td>
						<fieldset>
							<label><input type="radio" name="<?php echo esc_attr("{$name}[mode]"); ?>" value="test" <?php checked($s['mode'], 'test'); ?>> <strong>Test</strong>: no real money; use Stripe’s test cards (4242 4242 4242 4242)</label><br>
							<label><input type="radio" name="<?php echo esc_attr("{$name}[mode]"); ?>" value="live" <?php checked($s['mode'], 'live'); ?>> <strong>Live</strong>: real cards, real charges</label>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="deposit_percent">Deposit</label></th>
					<td>
						<input type="number" min="1" max="100" step="1" class="small-text" id="deposit_percent" name="<?php echo esc_attr("{$name}[deposit_percent]"); ?>" value="<?php echo (int) $s['deposit_percent']; ?>"> % of the stay total
						<p class="description">Applies to new requests. The checkout text updates automatically.</p>
					</td>
				</tr>
			</table>

			<h2>Test keys</h2>
			<table class="form-table" role="presentation">
				<?php
				$key_row('test_pk', 'Publishable key', false, 'Stripe Dashboard → Developers → API keys, with “Test mode” on. Starts with <code>pk_test_</code>.');
				$key_row('test_sk', 'Secret key', true, 'Starts with <code>sk_test_</code>.');
				$key_row('test_webhook', 'Webhook signing secret', true, 'Optional. Starts with <code>whsec_</code>. See “Webhook” below.');
				?>
			</table>

			<h2>Live keys</h2>
			<table class="form-table" role="presentation">
				<?php
				$key_row('live_pk', 'Publishable key', false, 'Same page with “Test mode” off (your Stripe account must be activated). Starts with <code>pk_live_</code>.');
				$key_row('live_sk', 'Secret key', true, 'Starts with <code>sk_live_</code>.');
				$key_row('live_webhook', 'Webhook signing secret', true, 'Optional. Starts with <code>whsec_</code>.');
				?>
			</table>

			<h2>Webhook</h2>
			<p>Optional but recommended before launch: it records the deposit even if a guest closes the tab right after their bank’s 3-D Secure step. In Stripe → Developers → Webhooks, add this endpoint with the event <code>payment_intent.amount_capturable_updated</code>, then paste its signing secret above:</p>
			<p><input type="text" class="large-text code" readonly value="<?php echo esc_attr(rest_url('solvang/v1/stripe-webhook')); ?>" onclick="this.select()"></p>

			<?php submit_button('Save payment settings'); ?>
		</form>
	</div>
	<?php
}

/** Ask Stripe which account the active secret key belongs to (cached 10 min). */
function solvang_payments_status_notice(): void {
	if (!solvang_stripe_enabled()) {
		echo '<div class="notice notice-warning inline"><p>Card payments are <strong>off</strong> (no ' . esc_html(solvang_payments_settings()['mode']) . ' keys). Requests are saved without a card.</p></div>';
		return;
	}
	$account = get_transient('solvang_stripe_account_check');
	if ($account === false) {
		$account = solvang_stripe_request('GET', 'account');
		$account = is_wp_error($account) ? ['error' => $account->get_error_message()] : array_intersect_key($account, array_flip(['id', 'country', 'default_currency', 'charges_enabled', 'settings']));
		set_transient('solvang_stripe_account_check', $account, 10 * MINUTE_IN_SECONDS);
	}
	if (!empty($account['error'])) {
		printf('<div class="notice notice-error inline"><p><strong>Stripe rejected the secret key:</strong> %s</p></div>', esc_html($account['error']));
		return;
	}
	$mode = solvang_stripe_test_mode() ? 'test mode' : 'LIVE mode';
	$name = $account['settings']['dashboard']['display_name'] ?? $account['id'];
	$currency = strtoupper((string) ($account['default_currency'] ?? ''));
	printf(
		'<div class="notice notice-success inline"><p><strong>Connected</strong> to %s (%s, payouts in %s), %s.%s</p></div>',
		esc_html($name),
		esc_html((string) ($account['country'] ?? '?')),
		esc_html($currency),
		esc_html($mode),
		$currency !== '' && $currency !== strtoupper(SOLVANG_BOOKING_CURRENCY) ? ' ' . esc_html(sprintf('Guests pay in %s, so Stripe converts each payout to %s (with a conversion fee).', strtoupper(SOLVANG_BOOKING_CURRENCY), $currency)) : ''
	);
}
