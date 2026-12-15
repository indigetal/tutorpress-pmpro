<?php
/** WP4 reactivation: a switch back turns the levels the switch retired on again. */
require_once __DIR__ . '/wp4-helpers.php';
$failed = false; $base = tpwp4_base(); $course = $base + 1;
try {
	global $wpdb; $sql = "SELECT allow_signups FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
	$read = function ( $id ) use ( $wpdb, $sql ) {
		$mk = get_pmpro_membership_level_meta( $id, 'tutorpress_signups_off_by', true );
		return $wpdb->get_var( $wpdb->prepare( $sql, $id ) ) . ':' . $mk;
	};
	tpwp4_post( $course, 'courses', 'publish', 'subscription' );
	$sw = $base + 20; $rt = $base + 21; $pz = $base + 22;
	foreach ( array( $sw => 'switch', $rt => 'retire', $pz => '' ) as $id => $mk ) {
		tpwp4_level( $id, 10, 1, 0, $mk ); tpwp4_page( $id, $course );
		update_pmpro_membership_level_meta( $id, 'tutorpress_course_id', $course );
	}
	\TUTORPRESS_PMPRO\PMPro_Level_Sale_Rule::reactivate( $course, 'recurring' );
	$got = array_map( $read, array( $sw, $rt, $pz ) );
	tutorpress_pmpro_lds_assert( array( '1:', '0:retire', '0:' ) === $got, 'stay-off' );
	$draft = $base + 2; $ds = $base + 23; $dc = $base + 24;
	tpwp4_post( $draft, 'courses', 'draft', 'subscription' );
	foreach ( array( $ds => 'switch', $dc => 'create' ) as $id => $mk ) {
		tpwp4_level( $id, 10, 1, 0, $mk ); tpwp4_page( $id, $draft );
		update_pmpro_membership_level_meta( $id, 'tutorpress_course_id', $draft );
	}
	\TUTORPRESS_PMPRO\PMPro_Level_Sale_Rule::reactivate( $draft, 'recurring' );
	$mid = array_map( $read, array( $ds, $dc ) );
	wp_update_post( array( 'ID' => $draft, 'post_status' => 'publish' ) );
	\TUTORPRESS_PMPRO\PMPro_Level_Sale_Rule::on_publish( $draft );
	$ok = array( '0:unpublish', '0:unpublish' ) === $mid;
	tutorpress_pmpro_lds_assert( $ok && array( '1:', '1:' ) === array_map( $read, array( $ds, $dc ) ), 'draft-back' );
	foreach ( (array) ( $GLOBALS['wp_filter']['pre_delete_post']->callbacks[10] ?? array() ) as $h ) {
		$fn = $h['function'];
		if ( is_array( $fn ) && $fn[0] instanceof \TUTORPRESS_PMPRO\Init ) { $init = $fn[0]; }
	}
	$c3 = $base + 3; $ot = $base + 25; $u = tpwp4_user( 1 );
	tpwp4_post( $c3, 'courses', 'publish', 'subscription' ); update_post_meta( $c3, 'tutor_course_price', '12' );
	tpwp4_level( $ot, 0, 0, 1, '' ); tpwp4_page( $ot, $c3 ); tpwp4_member( $u, $ot, null );
	update_pmpro_membership_level_meta( $ot, 'tutorpress_course_id', $c3 );
	$exp = array( 'expiration_number' => 30, 'expiration_period' => 'Day' );
	$wpdb->update( $wpdb->pmpro_membership_levels, $exp, array( 'id' => $ot ) );
	$init->reconcile_course_levels( $c3 ); $off = $read( $ot );
	update_post_meta( $c3, 'tutor_course_selling_option', 'one_time' ); $init->reconcile_course_levels( $c3 );
	$sql = "SELECT initial_payment, expiration_number, expiration_period FROM {$wpdb->pmpro_membership_levels}";
	$row = (array) $wpdb->get_row( $wpdb->prepare( $sql . ' WHERE id = %d', $ot ), ARRAY_N );
	$sql = "SELECT membership_id FROM {$wpdb->pmpro_memberships_pages} WHERE page_id = %d";
	$ok = '0:switch' === $off && '1:' === $read( $ot );
	$ok = $ok && array( 12.0, '30', 'Day' ) === array( (float) $row[0], $row[1], $row[2] );
	$ok = $ok && array( (string) $ot ) === $wpdb->get_col( $wpdb->prepare( $sql, $c3 ) );
	tutorpress_pmpro_lds_assert( $ok, 'back-once' );
	$c4 = $base + 4; $s1 = $base + 26; $s2 = $base + 27;
	tpwp4_post( $c4, 'courses', 'publish', 'one_time' ); update_post_meta( $c4, 'tutor_course_price', '12' );
	foreach ( array( $s1, $s2 ) as $id ) {
		tpwp4_level( $id, 0, 0, 0, 'switch' ); tpwp4_page( $id, $c4 );
		update_pmpro_membership_level_meta( $id, 'tutorpress_course_id', $c4 );
	}
	$init->reconcile_course_levels( $c4 );
	tutorpress_pmpro_lds_assert( array( '1:', '0:switch' ) === array_map( $read, array( $s1, $s2 ) ), 'two-switch' );
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	tutorpress_pmpro_lds_pass( 'wp4-reactivation' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally {
	tpwp4_cleanup();
}
if ( $failed ) { exit( 1 ); }
