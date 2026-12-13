<?php
/**
 * WP4 billing stop. Gateway is check, sandbox. No remote cancel.
 */
require_once __DIR__ . '/bootstrap.php';
$base = 980000000 + (int) getmypid();
$users = array(); $levels = array(); $subs = array(); $actions = array();
$templates = array(); $http = 0; $tutorpress_pmpro_lds_failed = false;
$drop_action = function ( $id ) use ( &$actions ) {
	\ActionScheduler::store()->delete_action( (int) $id ); $actions = array_diff( $actions, array( (int) $id ) );
};
$cleanup = function () use ( &$tutorpress_pmpro_lds_failed, &$users, &$levels, &$subs, &$actions, $drop_action ) {
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/user.php';
	$gone = function ( $sql, $id ) use ( $wpdb, &$tutorpress_pmpro_lds_failed ) {
		$wpdb->query( $wpdb->prepare( $sql, (int) $id ) );
		if ( '' !== (string) $wpdb->last_error ) { $tutorpress_pmpro_lds_failed = true; }
	};
	foreach ( array_values( $actions ) as $id ) { $drop_action( $id ); }
	foreach ( $subs as $id ) { $gone( "DELETE FROM {$wpdb->pmpro_subscriptions} WHERE id = %d", $id ); }
	$order_sql = "SELECT id FROM {$wpdb->pmpro_membership_orders} WHERE user_id = %d";
	$order_del = "DELETE FROM {$wpdb->pmpro_membership_orders} WHERE id = %d";
	$mu_sql = "DELETE FROM {$wpdb->pmpro_memberships_users} WHERE user_id = %d AND membership_id = %d";
	foreach ( $users as $uid ) {
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( $order_sql, (int) $uid ) ) as $id ) { $gone( $order_del, $id ); }
		foreach ( $levels as $lid ) {
			$wpdb->query( $wpdb->prepare( $mu_sql, (int) $uid, (int) $lid ) );
			if ( '' !== (string) $wpdb->last_error ) { $tutorpress_pmpro_lds_failed = true; }
		}
		wp_delete_user( (int) $uid );
	}
	foreach ( $levels as $lid ) { delete_pmpro_membership_level_meta( (int) $lid, 'tutorpress_signups_off_by' );
		$gone( "DELETE FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $lid ); unset( $GLOBALS['pmpro_levels'][$lid] );
	}
	tutorpress_pmpro_lds_cleanup();
};
try {
	tutorpress_pmpro_lds_require_local_site(); tutorpress_pmpro_lds_unhook_p20_shutdown();
	$record_template = function ( $send, $email ) use ( &$templates ) {
		$templates[] = is_object( $email ) ? (string) $email->template : ''; return $send;
	};
	$block_mail = function () { return true; };
	$block_http = function () use ( &$http ) { $http++; return new WP_Error( 'tpwp4b', 'blocked' ); };
	add_filter( 'pmpro_send_email', $record_template, 10, 2 ); add_filter( 'pre_wp_mail', $block_mail );
	add_filter( 'pre_http_request', $block_http );
	global $wpdb;
	$user = function ( $n ) use ( &$users, $base ) {
		$made = wp_insert_user( array(
			'user_login' => 'tpwp4b' . $base . 'u' . $n, 'user_pass' => 'tpwp4b', 'role' => '',
			'user_email' => 'tpwp4b' . $base . 'u' . $n . '@example.invalid',
		) );
		tutorpress_pmpro_lds_assert( ! is_wp_error( $made ), 'user-' . $n );
		$uid = (int) $made;
		$users[] = $uid;
		return $uid;
	};
	$level = function ( $id, $billing, $cycle, $signups, $marker ) use ( $wpdb, &$levels ) {
		$levels[] = $id;
		$wpdb->insert( $wpdb->pmpro_membership_levels, array(
			'id' => $id, 'name' => 'tpwp4b-' . $id, 'description' => '', 'confirmation' => '',
			'initial_payment' => 0, 'billing_amount' => $billing, 'cycle_number' => $cycle,
			'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0,
			'allow_signups' => $signups,
		) );
		tutorpress_pmpro_lds_assert( '' === (string) $wpdb->last_error, 'level-' . $id );
		unset( $GLOBALS['pmpro_levels'][ $id ] );
		if ( '' !== $marker ) { update_pmpro_membership_level_meta( $id, 'tutorpress_signups_off_by', $marker ); }
	};
	$member = function ( $uid, $lid, $end ) use ( $wpdb ) {
		$wpdb->insert( $wpdb->pmpro_memberships_users, array(
			'user_id' => $uid, 'membership_id' => $lid, 'code_id' => 0, 'initial_payment' => 0,
			'billing_amount' => 10, 'cycle_number' => 1, 'cycle_period' => 'Month',
			'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'status' => 'active',
			'startdate' => '2020-01-01 00:00:00', 'enddate' => $end,
		) );
		tutorpress_pmpro_lds_assert( '' === (string) $wpdb->last_error, 'member-' . $lid );
		pmpro_clear_level_cache_for_user( $uid );
	};
	$sub = function ( $uid, $lid, $when, $status ) use ( &$subs ) {
		$row = new PMPro_Subscription();
		$txn = 'CHECK' . $uid . '-' . $lid . '-' . $when;
		$row->set( array(
			'user_id' => $uid, 'membership_level_id' => $lid, 'gateway' => 'check',
			'gateway_environment' => 'sandbox', 'subscription_transaction_id' => $txn,
			'status' => $status, 'billing_amount' => '10.00', 'cycle_number' => 1, 'cycle_period' => 'Month',
			'next_payment_date' => $when,
		) );
		$row->save();
		$sid = (int) $row->get_id();
		if ( $sid > 0 ) { $subs[] = $sid; }
		tutorpress_pmpro_lds_assert( $sid > 0 && 'check' === $row->get_gateway(), 'gateway-' . $lid );
	};
	$uid = $user( 1 ); $lid = $base + 2; $when = '2037-06-01 00:00:00';
	$level( $lid, 10, 1, 0, 'retire' ); $member( $uid, $lid, '0000-00-00 00:00:00' );
	$sub( $uid, $lid, $when, 'active' ); $seen = $http; $templates = array();
	do_action_ref_array( 'tutorpress_pmpro_stop_retired_billing', array(
		'user_id' => $uid, 'level_id' => $lid,
	) );
	$sql = "SELECT status, enddate FROM {$wpdb->pmpro_memberships_users} WHERE user_id = %d AND membership_id = %d";
	$row = $wpdb->get_row( $wpdb->prepare( $sql, $uid, $lid ) );
	$alive = is_object( $row ) && 'active' === $row->status && $when === $row->enddate;
	tutorpress_pmpro_lds_assert( $alive, 'period-end' );
	$again = new PMPro_Subscription( (int) $subs[ count( $subs ) - 1 ] );
	tutorpress_pmpro_lds_assert( 'cancelled' === $again->get_status(), 'sub-cancelled' );
	tutorpress_pmpro_lds_assert( $seen === $http, 'no-http' );
	$expect = array( 'cancel_on_next_payment_date', 'cancel_on_next_payment_date_admin' );
	tutorpress_pmpro_lds_assert( $expect === $templates, 'mail-period' );
	tutorpress_pmpro_lds_pass( 'period-end' );
	$early = '2037-06-01 00:00:00'; $later = '2037-08-01 00:00:00';
	$uid2 = $user( 2 ); $lid2 = $base + 3;
	$level( $lid2, 10, 1, 0, 'retire' ); $member( $uid2, $lid2, '0000-00-00 00:00:00' );
	$mark = count( $subs );
	$sub( $uid2, $lid2, $early, 'active' ); $sub( $uid2, $lid2, $later, 'active' );
	$seen = $http; $templates = array();
	do_action_ref_array( 'tutorpress_pmpro_stop_retired_billing', array(
		'user_id' => $uid2, 'level_id' => $lid2,
	) );
	$row = $wpdb->get_row( $wpdb->prepare( $sql, $uid2, $lid2 ) );
	$alive = is_object( $row ) && 'active' === $row->status && $later === $row->enddate;
	tutorpress_pmpro_lds_assert( $alive, 'later-member' );
	foreach ( array_slice( $subs, $mark ) as $sid ) {
		$again = new PMPro_Subscription( (int) $sid );
		tutorpress_pmpro_lds_assert( 'cancelled' === $again->get_status(), 'later-sub' );
	}
	tutorpress_pmpro_lds_assert( $seen === $http, 'later-http' );
	tutorpress_pmpro_lds_assert( $expect === $templates, 'later-mail' );
	tutorpress_pmpro_lds_pass( 'later-date' );
	$past = '2020-01-01 00:00:00';
	$uid3 = $user( 3 ); $lid3 = $base + 4;
	$level( $lid3, 10, 1, 0, 'retire' ); $member( $uid3, $lid3, '0000-00-00 00:00:00' );
	$sub( $uid3, $lid3, $past, 'active' ); $seen = $http; $templates = array();
	do_action_ref_array( 'tutorpress_pmpro_stop_retired_billing', array(
		'user_id' => $uid3, 'level_id' => $lid3,
	) );
	$row = $wpdb->get_row( $wpdb->prepare( $sql, $uid3, $lid3 ) );
	tutorpress_pmpro_lds_assert( is_object( $row ) && 'cancelled' === $row->status, 'nofut-member' );
	$again = new PMPro_Subscription( (int) $subs[ count( $subs ) - 1 ] );
	tutorpress_pmpro_lds_assert( 'cancelled' === $again->get_status(), 'nofut-sub' );
	tutorpress_pmpro_lds_assert( $seen === $http, 'nofut-http' );
	$immediate = array( 'cancel', 'cancel_admin' );
	tutorpress_pmpro_lds_assert( $immediate === $templates, 'nofut-mail' );
	tutorpress_pmpro_lds_pass( 'no-future' );
	$uid4 = $user( 4 ); $lid4 = $base + 5; $when4 = '2037-04-01 00:00:00';
	$level( $lid4, 10, 1, 0, 'retire' );
	$sub( $uid4, $lid4, $when4, 'active' ); $seen = $http; $templates = array();
	do_action_ref_array( 'tutorpress_pmpro_stop_retired_billing', array(
		'user_id' => $uid4, 'level_id' => $lid4,
	) );
	$row = $wpdb->get_row( $wpdb->prepare( $sql, $uid4, $lid4 ) );
	tutorpress_pmpro_lds_assert( ! is_object( $row ), 'nomem-row' );
	$again = new PMPro_Subscription( (int) $subs[ count( $subs ) - 1 ] );
	tutorpress_pmpro_lds_assert( 'cancelled' === $again->get_status(), 'nomem-sub' );
	tutorpress_pmpro_lds_assert( $seen === $http, 'nomem-http' );
	tutorpress_pmpro_lds_assert( array() === $templates, 'nomem-mail' );
	tutorpress_pmpro_lds_pass( 'no-membership' );
	$uid5 = $user( 5 ); $lid5 = $base + 6; $kept = '0000-00-00 00:00:00';
	$level( $lid5, 10, 1, 0, 'retire' ); $member( $uid5, $lid5, $kept );
	$sub( $uid5, $lid5, '2037-03-01 00:00:00', 'cancelled' );
	$seen = $http; $templates = array();
	do_action_ref_array( 'tutorpress_pmpro_stop_retired_billing', array(
		'user_id' => $uid5, 'level_id' => $lid5,
	) );
	$row = $wpdb->get_row( $wpdb->prepare( $sql, $uid5, $lid5 ) );
	$same = is_object( $row ) && 'active' === $row->status && $kept === $row->enddate;
	tutorpress_pmpro_lds_assert( $same, 'once-member' );
	tutorpress_pmpro_lds_assert( $seen === $http, 'once-http' );
	tutorpress_pmpro_lds_assert( array() === $templates, 'once-mail' );
	tutorpress_pmpro_lds_pass( 'one-time' );
	$uid6 = $user( 6 ); $lid6 = $base + 7; $when6 = '2037-05-01 00:00:00';
	$level( $lid6, 10, 1, 0, 'switch' ); $member( $uid6, $lid6, $kept );
	$sub( $uid6, $lid6, $when6, 'active' ); $seen = $http; $templates = array();
	do_action_ref_array( 'tutorpress_pmpro_stop_retired_billing', array(
		'user_id' => $uid6, 'level_id' => $lid6,
	) );
	$row = $wpdb->get_row( $wpdb->prepare( $sql, $uid6, $lid6 ) );
	$same = is_object( $row ) && 'active' === $row->status && $kept === $row->enddate;
	tutorpress_pmpro_lds_assert( $same, 'other-member' );
	$again = new PMPro_Subscription( (int) $subs[ count( $subs ) - 1 ] );
	tutorpress_pmpro_lds_assert( 'active' === $again->get_status(), 'other-sub' );
	tutorpress_pmpro_lds_assert( $seen === $http, 'other-http' );
	tutorpress_pmpro_lds_assert( array() === $templates, 'other-mail' );
	tutorpress_pmpro_lds_pass( 'other-marker' );
	$uid7 = $user( 7 ); $lid7 = $base + 8; $when7 = '2037-07-01 00:00:00';
	$level( $lid7, 10, 1, 1, 'retire' ); $member( $uid7, $lid7, $kept );
	$sub( $uid7, $lid7, $when7, 'active' ); $seen = $http; $templates = array();
	do_action_ref_array( 'tutorpress_pmpro_stop_retired_billing', array(
		'user_id' => $uid7, 'level_id' => $lid7,
	) );
	$row = $wpdb->get_row( $wpdb->prepare( $sql, $uid7, $lid7 ) );
	$same = is_object( $row ) && 'active' === $row->status && $kept === $row->enddate;
	tutorpress_pmpro_lds_assert( $same, 'signs-member' );
	$again = new PMPro_Subscription( (int) $subs[ count( $subs ) - 1 ] );
	tutorpress_pmpro_lds_assert( 'active' === $again->get_status(), 'signs-sub' );
	tutorpress_pmpro_lds_assert( $seen === $http, 'signs-http' );
	tutorpress_pmpro_lds_assert( array() === $templates, 'signs-mail' );
	tutorpress_pmpro_lds_pass( 'signups-open' );
	$sched = \PMPro_Action_Scheduler::instance();
	$hook = 'tutorpress_pmpro_stop_retired_billing'; $group = 'pmpro_async_tasks';
	$pending = function ( $uid, $lid ) use ( $sched, $hook, $group ) {
		$args = array( 'user_id' => (int) $uid, 'level_id' => (int) $lid );
		return $sched->has_existing_task( $hook, $args, $group );
	};
	$take = function ( $uid, $lid ) use ( $hook, $group, $drop_action, &$actions ) {
		$args = array( 'user_id' => (int) $uid, 'level_id' => (int) $lid );
		$ids = as_get_scheduled_actions( array(
			'hook' => $hook, 'args' => $args, 'group' => $group, 'per_page' => 1,
			'status' => \ActionScheduler_Store::STATUS_PENDING,
		), 'ids' );
		$id = (int) ( is_array( $ids ) ? reset( $ids ) : 0 );
		if ( $id > 0 ) { $actions[] = $id; $drop_action( $id ); }
	};
	$uid8 = $user( 8 ); $uid9 = $user( 9 ); $lid9 = $base + 9;
	$level( $lid9, 10, 1, 1, 'retire' );
	$sub( $uid8, $lid9, '2037-05-01 00:00:00', 'active' );
	$sub( $uid9, $lid9, '2037-03-01 00:00:00', 'cancelled' );
	\TUTORPRESS_PMPRO\PMPro_Retired_Billing::queue_for_level( $lid9 );
	tutorpress_pmpro_lds_assert( $pending( $uid8, $lid9 ), 'queue-active' ); $take( $uid8, $lid9 );
	tutorpress_pmpro_lds_assert( ! $pending( $uid9, $lid9 ), 'queue-none' );
	tutorpress_pmpro_lds_pass( 'queue-level' );
	// Checkout users have no subscription, so a cron run returns at stop's empty check.
	$order = (object) array( 'id' => $base, 'membership_id' => 0 );
	$uid10 = $user( 10 ); $lid10 = $base + 10;
	$level( $lid10, 10, 1, 0, 'retire' ); $order->membership_id = $lid10;
	do_action( 'pmpro_after_checkout', $uid10, $order );
	tutorpress_pmpro_lds_assert( $pending( $uid10, $lid10 ), 'check-recur' ); $take( $uid10, $lid10 );
	tutorpress_pmpro_lds_pass( 'checkout-recur' );
	$uid11 = $user( 11 ); $lid11 = $base + 11;
	$level( $lid11, 0, 0, 0, 'retire' ); $order->membership_id = $lid11;
	do_action( 'pmpro_after_checkout', $uid11, $order );
	tutorpress_pmpro_lds_assert( ! $pending( $uid11, $lid11 ), 'check-once' );
	tutorpress_pmpro_lds_pass( 'checkout-once' );
	$uid12 = $user( 12 ); $lid12 = $base + 12;
	$level( $lid12, 10, 1, 0, '' ); $order->membership_id = $lid12;
	do_action( 'pmpro_after_checkout', $uid12, $order );
	tutorpress_pmpro_lds_assert( ! $pending( $uid12, $lid12 ), 'check-plain' );
	tutorpress_pmpro_lds_pass( 'checkout-plain' );
	$reg = &$GLOBALS['tutorpress_pmpro_lds_reg']['hooks'];
	$reg[] = array( 'pmpro_send_email', $record_template, 10 ); $reg[] = array( 'pre_wp_mail', $block_mail, 10 );
	$reg[] = array( 'pre_http_request', $block_http, 10 ); tutorpress_pmpro_lds_pass( 'wp4-billing-frame' );
} catch ( Throwable $ex ) { fwrite( STDERR, $ex->getMessage() . "\n" ); $tutorpress_pmpro_lds_failed = true;
} finally { $cleanup(); }
register_shutdown_function( $cleanup ); if ( $tutorpress_pmpro_lds_failed ) { exit( 1 ); }
