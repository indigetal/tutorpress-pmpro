<?php
/**
 * WP4 removal routine, called directly: the REST veto stays until Step 9.
 *
 * @package TutorPress_PMPro
 */
require_once __DIR__ . '/wp4-helpers.php';
$failed = false; $base = tpwp4_base(); $course = $base + 1;
$other = $base + 2; $free = $base + 10; $shared = $base + 11;
try {
	global $wpdb; $removal = '\TUTORPRESS_PMPRO\PMPro_Level_Removal';
	tpwp4_post( $course, 'courses', 'draft', 'subscription' );
	tpwp4_level( $free, 0, 0, 1, '' ); tpwp4_page( $free, $course );
	update_pmpro_membership_level_meta( $free, 'tutorpress_course_id', $course );
	$code = $removal::remove( $free, $course, 'switch' );
	$row = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $free ) );
	tutorpress_pmpro_lds_assert( 'ok' === $code && null === $row && '' === (string) $wpdb->last_error, 'switch-delete' );
	tpwp4_post( $other, 'courses', 'draft', 'one_time' );
	tpwp4_level( $shared, 0, 0, 1, '' ); tpwp4_page( $shared, $course ); tpwp4_page( $shared, $other );
	update_pmpro_membership_level_meta( $shared, 'tutorpress_course_id', $other );
	$code = $removal::remove( $shared, $course, 'switch' );
	$sql = "SELECT p.page_id FROM {$wpdb->pmpro_memberships_pages} p"
		. " JOIN {$wpdb->pmpro_membership_levels} l ON l.id = p.membership_id WHERE p.membership_id = %d";
	$left = $wpdb->get_col( $wpdb->prepare( $sql, $shared ) );
	tutorpress_pmpro_lds_assert(
		'unlinked' === $code
		&& array( (string) $other ) === $left
		&& '' === (string) $wpdb->last_error,
		'unlink'
	);
	$u = tpwp4_user( 1 ); $held = $base + 12; $meta = 'get_pmpro_membership_level_meta';
	tpwp4_level( $held, 10, 1, 1, '' ); tpwp4_page( $held, $course );
	update_pmpro_membership_level_meta( $held, 'tutorpress_course_id', $course );
	tpwp4_member( $u, $held, null ); $sid = tpwp4_sub( $u, $held, '2030-01-01 00:00:00', 'active' );
	$kept = function ( $lid ) use ( $wpdb, $course, $meta ) {
		$sql = "SELECT CONCAT( allow_signups, ',', ( SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages}"
			. " WHERE membership_id = l.id AND page_id = %d ) ) FROM {$wpdb->pmpro_membership_levels} l"
			. ' WHERE l.id = %d';
		return $wpdb->get_var( $wpdb->prepare( $sql, $course, $lid ) ) . ','
			. $meta( $lid, 'tutorpress_signups_off_by', true ) . ',' . $meta( $lid, 'tutorpress_course_id', true );
	};
	$code = $removal::remove( $held, $course, 'switch' );
	$sql = "SELECT CONCAT( m.status, ',', s.status ) FROM {$wpdb->pmpro_memberships_users} m"
		. " JOIN {$wpdb->pmpro_subscriptions} s ON s.id = %d WHERE m.user_id = %d AND m.membership_id = %d";
	$args = array( 'user_id' => $u, 'level_id' => $held );
	tutorpress_pmpro_lds_assert(
		'retired' === $code
		&& '0,1,switch,' . $course === $kept( $held )
		&& 'active,active' === $wpdb->get_var( $wpdb->prepare( $sql, $sid, $u, $held ) )
		&& false === as_next_scheduled_action( 'tutorpress_pmpro_stop_retired_billing', $args, 'pmpro_async_tasks' ),
		'switch-retire'
	);
	$read = $base + 13; tpwp4_level( $read, 0, 0, 1, '' );
	update_pmpro_membership_level_meta( $read, 'tutorpress_course_id', $course );
	$code = $removal::remove( $read, $course, 'switch' );
	tutorpress_pmpro_lds_assert( 'retired' === $code && '0,0,switch,' . $course === $kept( $read ), 'fail-read' );
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	tutorpress_pmpro_lds_pass( 'wp4-removal' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally {
	tpwp4_cleanup();
}
if ( $failed ) { exit( 1 ); }
