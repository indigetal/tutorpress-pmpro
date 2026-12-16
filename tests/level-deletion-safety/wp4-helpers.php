<?php
/** Shared WP4 fixture builders. No labels. */
require_once __DIR__ . '/bootstrap.php'; tutorpress_pmpro_lds_require_local_site();
$GLOBALS['tpwp4'] = array( 'base' => 980000000 + (int) getmypid(), 'http' => array(),
	'users' => array(), 'levels' => array(), 'subs' => array(), 'posts' => array(),
	'pages' => array(), 'actions' => array() );
require_once __DIR__ . '/wp4-helpers-members.php';
function tpwp4_base() { return (int) $GLOBALS['tpwp4']['base']; } function tpwp4_mail() { return true; }
function tpwp4_http( $p, $a, $url ) {
	$GLOBALS['tpwp4']['http'][] = (string) $url; return new WP_Error( 'tpwp4', 'blocked' );
}
function tpwp4_off( $hook, $priority, $method ) {
	$list = (array) ( $GLOBALS['wp_filter'][ $hook ]->callbacks[ $priority ] ?? array() );
	foreach ( $list as $h ) {
		$ok = is_array( $h['function'] ) && $h['function'][0] instanceof \TUTORPRESS_PMPRO\Init;
		if ( $ok && $method === $h['function'][1] ) { remove_action( $hook, $h['function'], $priority ); }
	}
}
function tpwp4_commit() {
	global $wpdb;
	if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
}
function tpwp4_arm() {
	add_filter( 'pre_wp_mail', 'tpwp4_mail' ); add_filter( 'pre_http_request', 'tpwp4_http', 10, 3 );
	tutorpress_pmpro_lds_unhook_p20_shutdown();
	tpwp4_off( 'transition_post_status', 20, 'maybe_reconcile_on_status' );
	tpwp4_off( 'transition_post_status', 20, 'maybe_reconcile_bundle_on_status' );
}
function tpwp4_user( $n ) {
	$login = 'tpwp4' . tpwp4_base() . 'u' . $n;
	$made = wp_insert_user( array(
		'user_login' => $login, 'user_pass' => 'tpwp4', 'role' => '',
		'user_email' => $login . '@example.invalid',
	) );
	tutorpress_pmpro_lds_assert( ! is_wp_error( $made ), 'user-' . $n );
	$GLOBALS['tpwp4']['users'][] = (int) $made; return (int) $made;
}
function tpwp4_level( $id, $billing, $cycle, $signups, $marker ) {
	global $wpdb;
	$wpdb->insert( $wpdb->pmpro_membership_levels, array(
		'id' => $id, 'name' => 'tpwp4-' . $id, 'description' => '', 'confirmation' => '',
		'initial_payment' => 0, 'billing_amount' => $billing, 'cycle_number' => $cycle, 'cycle_period' => 'Month',
		'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => $signups,
	) );
	tutorpress_pmpro_lds_assert( '' === (string) $wpdb->last_error, 'level-' . $id );
	unset( $GLOBALS['pmpro_levels'][ $id ] ); $GLOBALS['tpwp4']['levels'][] = (int) $id;
	if ( '' !== (string) $marker ) {
		update_pmpro_membership_level_meta( (int) $id, 'tutorpress_signups_off_by', $marker );
	}
}
function tpwp4_post( $id, $type, $status, $option ) {
	$made = wp_insert_post( array(
		'import_id' => (int) $id, 'post_type' => $type, 'post_status' => $status,
		'post_title' => 'tpwp4-' . $id,
	) );
	tutorpress_pmpro_lds_assert( (int) $id === (int) $made, 'post-' . $id );
	if ( '' !== (string) $option ) {
		update_post_meta( (int) $id, 'tutor_course_selling_option', (string) $option );
	}
	$GLOBALS['tpwp4']['posts'][] = (int) $id; tpwp4_commit();
}
function tpwp4_page( $level_id, $post_id ) {
	global $wpdb;
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array(
		'membership_id' => (int) $level_id, 'page_id' => (int) $post_id,
	) );
	tutorpress_pmpro_lds_assert( '' === (string) $wpdb->last_error, 'page-' . $level_id );
	$GLOBALS['tpwp4']['pages'][] = array( (int) $level_id, (int) $post_id ); tpwp4_commit();
}
function tpwp4_cleanup() {
	global $wpdb; $b = $GLOBALS['tpwp4'];
	if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) {
		fwrite( STDERR, "open transaction at cleanup\n" ); $wpdb->query( 'ROLLBACK' );
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $b['pages'] as $pair ) {
		$wpdb->delete( $wpdb->pmpro_memberships_pages, array(
			'membership_id' => $pair[0], 'page_id' => $pair[1],
		), array( '%d', '%d' ) );
	}
	tpwp4_off( 'pre_delete_post', 10, 'veto_permanent_pmpro_delete' );
	tpwp4_off( 'before_delete_post', 10, 'delete_course_levels_on_delete' );
	tpwp4_off( 'before_delete_post', 10, 'delete_bundle_levels_on_delete' );
	foreach ( $b['posts'] as $pid ) { wp_delete_post( (int) $pid, true ); }
	foreach ( $b['posts'] as $pid ) { delete_metadata( 'user', 0, '_tutor_instructor_course_id', (int) $pid, true ); }
	tpwp4_drop_held();
	foreach ( $b['users'] as $uid ) { wp_delete_user( (int) $uid ); }
	foreach ( $b['levels'] as $lid ) {
		$where = array( 'pmpro_membership_level_id' => (int) $lid );
		$wpdb->delete( $wpdb->pmpro_membership_levelmeta, $where, array( '%d' ) );
		$wpdb->delete( $wpdb->pmpro_membership_levels, array( 'id' => (int) $lid ), array( '%d' ) );
		unset( $GLOBALS['pmpro_levels'][ $lid ] );
	}
	tutorpress_pmpro_lds_cleanup();
	remove_filter( 'pre_wp_mail', 'tpwp4_mail' ); remove_filter( 'pre_http_request', 'tpwp4_http', 10 );
}
tpwp4_arm();
