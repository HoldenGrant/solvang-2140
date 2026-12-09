<?php
/**
 * WP admin Dashboard: a branded "Solvang 2140" panel pinned to the top. Logo lockup, booking
 * requests waiting for a decision, the next arrivals, and quick links. The booking parts only
 * appear when the solvang-booking plugin is active. Logo: assets/brand/logo-horizontal.svg.
 */

add_action('wp_dashboard_setup', function () {
	if (!current_user_can('edit_posts')) {
		return;
	}
	wp_add_dashboard_widget('solvang_dashboard', solvang_meta('name'), 'solvang_dashboard_widget');

	// Pin it first in the main column.
	global $wp_meta_boxes;
	$normal = $wp_meta_boxes['dashboard']['normal']['core'] ?? [];
	if (isset($normal['solvang_dashboard'])) {
		$wp_meta_boxes['dashboard']['normal']['core'] = ['solvang_dashboard' => $normal['solvang_dashboard']] + $normal;
	}
});

function solvang_dashboard_widget(): void {
	$logo    = get_template_directory_uri() . '/assets/brand/logo-horizontal.svg';
	$booking = function_exists('solvang_reservation_get') && post_type_exists('solvang_reservation') && current_user_can('edit_posts');
	$list    = admin_url('edit.php?post_type=solvang_reservation');

	$pending = [];
	$next    = [];
	if ($booking) {
		$ids = get_posts([
			'post_type'   => 'solvang_reservation',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_query'  => [['key' => '_slv_status', 'value' => 'pending']],
		]);
		// A pending request past its hold is shown as expired elsewhere; don't count it.
		$pending = array_filter($ids, fn($id) => solvang_reservation_display_status(solvang_reservation_get($id)) === 'pending');

		if (function_exists('solvang_booking_upcoming_stays')) {
			$next = array_map('solvang_reservation_get', solvang_booking_upcoming_stays(60));
			usort($next, fn($a, $b) => strcmp($a['checkIn'], $b['checkIn']));
			$next = array_slice($next, 0, 3);
		}
	}
	$day = fn(string $ymd) => wp_date('D j M', strtotime($ymd . ' 12:00:00 UTC'), new DateTimeZone('UTC'));
	?>
	<div class="slv-dash">
		<div class="slv-dash__head">
			<a href="<?php echo esc_url(home_url('/')); ?>" class="slv-dash__logo"><img src="<?php echo esc_url($logo); ?>" width="200" height="45" alt="<?php echo esc_attr(solvang_meta('name')); ?>"></a>
			<a href="<?php echo esc_url(home_url('/')); ?>" class="slv-dash__site">View site</a>
		</div>

		<?php if ($booking) : ?>
			<a href="<?php echo esc_url($list); ?>" class="slv-dash__requests<?php echo $pending ? ' is-waiting' : ''; ?>">
				<span class="slv-dash__count"><?php echo count($pending); ?></span>
				<span><?php echo $pending ? esc_html(sprintf(_n('booking request waiting for your decision', 'booking requests waiting for your decision', count($pending)))) : 'No booking requests waiting'; ?></span>
			</a>

			<h3 class="slv-dash__label">Next arrivals</h3>
			<?php if ($next) : ?>
				<ul class="slv-dash__stays">
					<?php foreach ($next as $r) :
						$nights = (int) round((strtotime($r['checkOut']) - strtotime($r['checkIn'])) / DAY_IN_SECONDS); ?>
						<li>
							<a href="<?php echo esc_url(get_edit_post_link($r['id'])); ?>">
								<span class="slv-dash__date"><?php echo esc_html($day($r['checkIn'])); ?></span>
								<span class="slv-dash__guest"><?php echo esc_html($r['guestName'] ?: $r['code']); ?></span>
								<span class="slv-dash__meta"><?php echo esc_html(sprintf('%d %s · %d %s', $nights, _n('night', 'nights', $nights), $r['guests'], _n('guest', 'guests', $r['guests']))); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="slv-dash__empty">No confirmed stays in the next 60 days.</p>
			<?php endif; ?>
		<?php endif; ?>

		<p class="slv-dash__links">
			<?php if ($booking) : ?>
				<a href="<?php echo esc_url($list); ?>">Reservations</a>
				<?php if (current_user_can('manage_options')) : ?>
					<a href="<?php echo esc_url(admin_url('edit.php?post_type=solvang_reservation&page=solvang-arrival')); ?>">Arrival &amp; gate PIN</a>
				<?php endif; ?>
			<?php endif; ?>
			<?php if (function_exists('acf_add_options_page') && current_user_can('manage_options')) : ?>
				<a href="<?php echo esc_url(admin_url('admin.php?page=solvang-cabin')); ?>">Cabin content</a>
			<?php endif; ?>
		</p>
	</div>
	<?php
}

add_action('admin_head-index.php', function () {
	?>
	<style>
		#solvang_dashboard .postbox-header { display: none; }
		#solvang_dashboard .inside { margin: 0; padding: 0; }
		.slv-dash { padding: 20px 22px 18px; }
		.slv-dash__head { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-bottom: 18px; border-bottom: 1px solid #D4DAD2; }
		.slv-dash__logo img { display: block; width: 200px; height: auto; }
		.slv-dash__site { color: #1E3F32; font-weight: 600; text-decoration: none; }
		.slv-dash__site:hover { text-decoration: underline; text-underline-offset: 3px; color: #152E24; }
		.slv-dash__requests { display: flex; align-items: center; gap: 12px; margin: 18px 0 6px; padding: 12px 14px; border: 1px solid #D4DAD2; border-radius: 10px; color: #49544D; text-decoration: none; font-size: 14px; }
		.slv-dash__requests:hover { border-color: #1E3F32; color: #171C19; }
		.slv-dash__requests.is-waiting { background: #DCE6E0; border-color: #C7CFC6; color: #1E3F32; font-weight: 600; }
		.slv-dash__count { min-width: 28px; height: 28px; padding: 0 6px; box-sizing: border-box; border-radius: 14px; background: #fff; border: 1px solid #C7CFC6; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; color: #1E3F32; }
		.is-waiting .slv-dash__count { background: #1E3F32; border-color: #1E3F32; color: #fff; }
		.slv-dash__label { margin: 18px 0 8px; font-size: 11px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #49544D; }
		.slv-dash__stays { margin: 0; }
		.slv-dash__stays li { margin: 0; border-top: 1px solid #EDEFEA; }
		.slv-dash__stays li:first-child { border-top: 0; }
		.slv-dash__stays a { display: grid; grid-template-columns: 92px 1fr auto; gap: 12px; align-items: baseline; padding: 9px 0; text-decoration: none; color: #171C19; }
		.slv-dash__stays a:hover .slv-dash__guest { color: #1E3F32; text-decoration: underline; text-underline-offset: 3px; }
		.slv-dash__date { font-variant-numeric: tabular-nums; color: #1E3F32; font-weight: 600; }
		.slv-dash__meta { color: #49544D; font-size: 12px; white-space: nowrap; }
		.slv-dash__empty { margin: 0; color: #49544D; }
		.slv-dash__links { display: flex; flex-wrap: wrap; gap: 6px 18px; margin: 16px 0 0; padding-top: 14px; border-top: 1px solid #D4DAD2; }
		.slv-dash__links a { color: #1E3F32; text-decoration: none; font-weight: 500; }
		.slv-dash__links a:hover { text-decoration: underline; text-underline-offset: 3px; }
		.slv-dash a:focus { box-shadow: 0 0 0 2px #1E3F32; border-radius: 4px; outline: none; }
	</style>
	<?php
});
