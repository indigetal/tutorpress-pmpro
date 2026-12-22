<?php
/**
 * WP4 save path, reconcile called directly: the REST veto stays until Step 9.
 *
 * @package TutorPress_PMPro
 */
require_once __DIR__ . '/wp4-helpers.php';
$failed = false; $base = tpwp4_base(); $course = $base + 1; $kept = $base + 20;
try {
	global $wpdb; $init = null;
	foreach ( (array) ( $GLOBALS['wp_filter']['pre_delete_post']->callbacks[10] ?? array() ) as $h ) {
		$fn = $h['function'];
		if ( is_array( $fn ) && $fn[0] instanceof \TUTORPRESS_PMPRO\Init ) { $init = $fn[0]; }
	}
	tpwp4_post( $course, 'courses', 'draft', 'subscription' );
	tpwp4_level( $kept, 0, 0, 0, 'switch' ); tpwp4_page( $kept, $course );
	update_pmpro_membership_level_meta( $kept, 'tutorpress_course_id', $course );
	$u = tpwp4_user( 1 ); $held = $base + 21; $free = $base + 22;
	foreach ( array( $held, $free ) as $id ) {
		tpwp4_level( $id, 0, 0, 1, '' ); tpwp4_page( $id, $course );
		update_pmpro_membership_level_meta( $id, 'tutorpress_course_id', $course );
	}
	tpwp4_member( $u, $held, null );
	$init->reconcile_course_levels( $course );
	$sql = "SELECT allow_signups FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
	tutorpress_pmpro_lds_assert( '0' === $wpdb->get_var( $wpdb->prepare( $sql, $kept ) ), 'stays-retired' );
	$sql = "SELECT CONCAT( id, ':', allow_signups ) FROM {$wpdb->pmpro_membership_levels} WHERE id IN ( %d, %d )";
	$left = $wpdb->get_col( $wpdb->prepare( $sql, $held, $free ) );
	tutorpress_pmpro_lds_assert( array( $held . ':0' ) === $left && '' === $wpdb->last_error, 'one-save' );
	$ot = $base + 2; $keep = $base + 23; $extra = $base + 24;
	tpwp4_post( $ot, 'courses', 'draft', 'one_time' ); update_post_meta( $ot, 'tutor_course_price', '10' );
	foreach ( array( $keep, $extra ) as $id ) {
		tpwp4_level( $id, 0, 0, 1, '' ); tpwp4_page( $id, $ot );
		update_pmpro_membership_level_meta( $id, 'tutorpress_course_id', $ot );
	}
	tpwp4_member( $u, $extra, null ); $sid = tpwp4_sub( $u, $extra, '2030-01-01 00:00:00', 'active' );
	$init->reconcile_course_levels( $ot );
	$st = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$wpdb->pmpro_subscriptions} WHERE id = %d", $sid ) );
	$args = array( 'user_id' => $u, 'level_id' => $extra );
	$q = as_next_scheduled_action( 'tutorpress_pmpro_stop_retired_billing', $args, 'pmpro_async_tasks' );
	$mk = get_pmpro_membership_level_meta( $extra, 'tutorpress_signups_off_by', true );
	$keep_mk = get_pmpro_membership_level_meta( $keep, 'tutorpress_signups_off_by', true );
	$sql = "SELECT allow_signups FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
	$on = $wpdb->get_var( $wpdb->prepare( $sql, $keep ) );
	$ok = 'retire' === $mk && 'active' === $st && false === $q && '' === $keep_mk && '1' === $on;
	tutorpress_pmpro_lds_assert( $ok, 'extra-retire' );
	$pc = $base + 3; $rec = $base + 25; $lo = $base + 26; $hi = $base + 27;
	tpwp4_post( $pc, 'courses', 'publish', 'one_time' ); update_post_meta( $pc, 'tutor_course_price', '15' );
	tpwp4_level( $rec, 10, 1, 1, '' ); tpwp4_level( $lo, 0, 0, 1, '' ); tpwp4_level( $hi, 0, 0, 1, '' );
	$wpdb->update( $wpdb->pmpro_membership_levels, array( 'name' => "tpwp4-$lo (One-time)" ), array( 'id' => $lo ) );
	foreach ( array( $rec, $lo, $hi ) as $id ) { tpwp4_page( $id, $pc ); }
	foreach ( array( $rec, $hi ) as $id ) { update_pmpro_membership_level_meta( $id, 'tutorpress_course_id', $pc ); }
	tpwp4_member( $u, $lo, null ); tpwp4_member( $u, $hi, null ); $init->reconcile_course_levels( $pc );
	$sql = "SELECT CONCAT( id, ':', allow_signups ) FROM {$wpdb->pmpro_membership_levels} WHERE id IN ( %d, %d )";
	$on = $wpdb->get_col( $wpdb->prepare( $sql . ' ORDER BY id', $lo, $hi ) );
	$sql = "SELECT initial_payment FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
	$mark = function ( $id ) { return get_pmpro_membership_level_meta( $id, 'tutorpress_signups_off_by', true ); };
	tutorpress_pmpro_lds_assert(
		array( $lo . ':0', $hi . ':1' ) === $on
		&& 15.0 === (float) $wpdb->get_var( $wpdb->prepare( $sql, $hi ) )
		&& '' === $mark( $hi )
		&& 'retire' === $mark( $lo )
		&& (string) $pc === (string) get_pmpro_membership_level_meta( $lo, 'tutorpress_course_id', true ),
		'owned-before-adopted'
	);
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	tutorpress_pmpro_lds_pass( 'wp4-removal-save' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally {
	tpwp4_cleanup();
}
if ( $failed ) { exit( 1 ); }
