<?php
/** Shared WP4 membership fixtures. No labels. */
function tpwp4_member( $uid, $lid, $end ) {
	global $wpdb;
	$wpdb->insert( $wpdb->pmpro_memberships_users, array(
		'user_id' => (int) $uid, 'membership_id' => (int) $lid, 'code_id' => 0, 'initial_payment' => 0,
		'billing_amount' => 10, 'cycle_number' => 1, 'cycle_period' => 'Month', 'billing_limit' => 0,
		'trial_amount' => 0, 'trial_limit' => 0, 'status' => 'active',
		'startdate' => '2020-01-01 00:00:00', 'enddate' => $end,
	) );
	tutorpress_pmpro_lds_assert( '' === (string) $wpdb->last_error, 'member-' . $lid );
	pmpro_clear_level_cache_for_user( (int) $uid );
}
function tpwp4_sub( $uid, $lid, $when, $status ) {
	$row = new PMPro_Subscription();
	$txn = 'CHECK' . (int) $uid . '-' . (int) $lid . '-' . $when;
	$row->set( array(
		'user_id' => (int) $uid, 'membership_level_id' => (int) $lid, 'gateway' => 'check',
		'gateway_environment' => 'sandbox', 'subscription_transaction_id' => $txn, 'status' => $status,
		'billing_amount' => '10.00', 'cycle_number' => 1, 'cycle_period' => 'Month', 'next_payment_date' => $when,
	) );
	$row->save(); $sid = (int) $row->get_id();
	tutorpress_pmpro_lds_assert( $sid > 0 && 'check' === $row->get_gateway(), 'sub-' . $lid );
	$GLOBALS['tpwp4']['subs'][] = $sid; return $sid;
}
function tpwp4_action( $id ) {
	tutorpress_pmpro_lds_assert( (int) $id > 0, 'action' );
	$GLOBALS['tpwp4']['actions'][] = (int) $id; return (int) $id;
}
function tpwp4_enrol( $uid, $cid ) {
	$id = (int) wp_insert_post( array( 'post_type' => 'tutor_enrolled', 'post_status' => 'completed',
		'post_parent' => (int) $cid, 'post_author' => (int) $uid, 'post_title' => 'tpwp4-enrol-' . $cid ) );
	tutorpress_pmpro_lds_assert( $id > 0, 'enrol-' . $cid ); $GLOBALS['tpwp4']['posts'][] = $id; return $id;
}
function tpwp4_drop_held() {
	global $wpdb; $b = $GLOBALS['tpwp4'];
	foreach ( $b['actions'] as $id ) { \ActionScheduler::store()->delete_action( (int) $id ); }
	foreach ( $b['subs'] as $id ) {
		$wpdb->delete( $wpdb->pmpro_subscriptions, array( 'id' => (int) $id ), array( '%d' ) );
	}
	foreach ( $b['users'] as $uid ) { foreach ( $b['levels'] as $lid ) {
		$wpdb->delete( $wpdb->pmpro_memberships_users, array(
			'user_id' => (int) $uid, 'membership_id' => (int) $lid,
		), array( '%d', '%d' ) );
	} }
}
