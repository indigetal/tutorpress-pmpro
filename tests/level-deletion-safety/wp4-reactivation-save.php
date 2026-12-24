<?php
/** WP4 reactivation through a course save: reconcile turns retired levels on again. */
require_once __DIR__ . '/wp4-helpers.php';
$failed = false; $base = tpwp4_base(); $course = $base + 1;
try {
	global $wpdb; $sql = "SELECT allow_signups FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
	$read = function ( $id ) use ( $wpdb, $sql ) {
		$mk = get_pmpro_membership_level_meta( $id, 'tutorpress_signups_off_by', true );
		return $wpdb->get_var( $wpdb->prepare( $sql, $id ) ) . ':' . $mk;
	};
	foreach ( (array) ( $GLOBALS['wp_filter']['pre_delete_post']->callbacks[10] ?? array() ) as $h ) {
		if ( ( $h['function'][0] ?? null ) instanceof \TUTORPRESS_PMPRO\Init ) { $init = $h['function'][0]; }
	}
	$u = tpwp4_user( 1 ); $rp = $base + 30; $ot = $base + 31;
	tpwp4_post( $course, 'courses', 'draft', 'subscription' ); update_post_meta( $course, 'tutor_course_price', '12' );
	tpwp4_level( $rp, 10, 1, 0, 'unpublish' ); tpwp4_level( $ot, 0, 0, 0, 'switch' );
	foreach ( array( $rp, $ot ) as $id ) {
		tpwp4_page( $id, $course ); update_pmpro_membership_level_meta( $id, 'tutorpress_course_id', $course );
	}
	update_post_meta( $course, '_tutorpress_pmpro_levels', array( $rp, $ot ) ); tpwp4_member( $u, $rp, null );
	$sid = tpwp4_sub( $u, $rp, '2037-06-01 00:00:00', 'active' );
	$prop = new ReflectionProperty( $init, 'reconcile_scheduled' ); $prop->setAccessible( true );
	$prop->setValue( $init, array( $course => true ) );
	add_action( 'transition_post_status', array( $init, 'maybe_reconcile_on_status' ), 20, 3 );
	add_action( 'rest_after_insert_courses', array( $init, 'reconcile_course_levels_rest' ), 20, 3 );
	wp_set_current_user( 1 ); $req = new WP_REST_Request( 'PUT', '/wp/v2/courses/' . $course );
	$meta = array( 'tutor_course_selling_option' => 'one_time' );
	$req->set_body_params( array( 'status' => 'publish', 'meta' => $meta ) );
	tutorpress_pmpro_lds_assert( 200 === rest_do_request( $req )->get_status(), 'save' );
	remove_action( 'transition_post_status', array( $init, 'maybe_reconcile_on_status' ), 20 );
	remove_action( 'rest_after_insert_courses', array( $init, 'reconcile_course_levels_rest' ), 20 );
	$st = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$wpdb->pmpro_subscriptions} WHERE id = %d", $sid ) );
	$list = array_map( 'intval', (array) get_post_meta( $course, '_tutorpress_pmpro_levels', true ) );
	$ok = '1:' === $read( $ot ) && '0:switch' === $read( $rp );
	tutorpress_pmpro_lds_assert( $ok && 'active' === $st && array( $rp, $ot ) === $list, 'publish-switch' );
	$c2 = $base + 2; $ra = $base + 32; $rc = $base + 33;
	tpwp4_post( $c2, 'courses', 'publish', 'subscription' ); tpwp4_level( $ra, 10, 1, 1, '' ); tpwp4_page( $ra, $c2 );
	update_pmpro_membership_level_meta( $ra, 'tutorpress_course_id', $c2 ); tpwp4_member( $u, $ra, null );
	$s2 = tpwp4_sub( $u, $ra, '2037-06-01 00:00:00', 'active' );
	update_post_meta( $c2, 'tutor_course_selling_option', 'one_time' ); $init->reconcile_course_levels( $c2 );
	$off = $read( $ra ); tpwp4_level( $rc, 10, 1, 0, 'create' ); tpwp4_page( $rc, $c2 );
	update_pmpro_membership_level_meta( $rc, 'tutorpress_course_id', $c2 );
	update_post_meta( $c2, 'tutor_course_selling_option', 'subscription' ); $init->reconcile_course_levels( $c2 );
	$st = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$wpdb->pmpro_subscriptions} WHERE id = %d", $s2 ) );
	$args = array( 'user_id' => $u, 'level_id' => $ra );
	$q = as_next_scheduled_action( 'tutorpress_pmpro_stop_retired_billing', $args, 'pmpro_async_tasks' );
	$ok = '0:switch' === $off && array( '1:', '1:' ) === array_map( $read, array( $ra, $rc ) );
	tutorpress_pmpro_lds_assert( $ok && 'active' === $st && false === $q, 'back-recur' );
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	tutorpress_pmpro_lds_pass( 'wp4-reactivation-save' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally {
	$gid = (int) get_post_meta( $base + 2, '_tutorpress_pmpro_group_id', true );
	$wpdb->delete( $wpdb->pmpro_membership_levels_groups, array( 'group' => $gid ), array( '%d' ) );
	$wpdb->delete( $wpdb->pmpro_groups, array( 'id' => $gid ), array( '%d' ) );
	tpwp4_cleanup();
}
if ( $failed ) { exit( 1 ); }
