<?php
/**
 * WP4 enrollment: a retired level stays linked, so each unenroll route treats it as any other level.
 *
 * @package TutorPress_PMPro
 */
require_once __DIR__ . '/wp4-helpers.php';
require_once dirname( __DIR__, 2 ) . '/includes/utilities/class-pmpro-association.php';
$failed = false; $base = tpwp4_base(); $c = $base + 1; $r = $base + 30; $l2 = $base + 31;
try {
	global $wpdb; tpwp4_post( $c, 'courses', 'publish', 'subscription' );
	tpwp4_level( $r, 10, 1, 0, 'retire' ); tpwp4_page( $r, $c );
	update_pmpro_membership_level_meta( $r, 'tutorpress_course_id', $c );
	tpwp4_level( $l2, 0, 0, 1, '' ); tpwp4_page( $l2, $c );
	$u = tpwp4_user( 1 ); tpwp4_member( $u, $r, null ); $e = tpwp4_enrol( $u, $c );
	do_action( 'pmpro_after_change_membership_level', 0, $u, $l2 ); clean_post_cache( $e );
	tutorpress_pmpro_lds_assert( 'completed' === get_post_status( $e ), 'keep-other' );
	$wpdb->update( $wpdb->pmpro_memberships_users, array( 'status' => 'cancelled' ), array( 'user_id' => $u ) );
	pmpro_clear_level_cache_for_user( $u ); do_action( 'pmpro_after_change_membership_level', 0, $u, $r );
	clean_post_cache( $e ); tutorpress_pmpro_lds_assert( 'canceled' === get_post_status( $e ), 'cancel' );
	$u2 = tpwp4_user( 2 ); $e2 = tpwp4_enrol( $u2, $c ); $old = (object) array( 'ID' => $r, 'id' => $r );
	do_action( 'pmpro_after_all_membership_level_changes', array( $u2 => array( $old ) ) ); clean_post_cache( $e2 );
	tutorpress_pmpro_lds_assert( 'canceled' === get_post_status( $e2 ), 'all-changes' );
	$u3 = tpwp4_user( 3 ); $e3 = tpwp4_enrol( $u3, $c ); $o = new MemberOrder();
	$o->user_id = $u3; $o->membership_id = $r; do_action( 'pmpro_order_status_refunded', $o, 'success' );
	clean_post_cache( $e3 ); tutorpress_pmpro_lds_assert( 'canceled' === get_post_status( $e3 ), 'refund' );
	$a = $base + 2; $s = $base + 32; tpwp4_post( $a, 'courses', 'publish', 'subscription' );
	tpwp4_level( $s, 10, 1, 1, '' ); tpwp4_page( $s, $a ); tpwp4_page( $s, $c );
	update_pmpro_membership_level_meta( $s, 'tutorpress_course_id', $c );
	update_post_meta( $a, '_tutorpress_pmpro_levels', array( $s ) );
	$r2 = $base + 33; tpwp4_level( $r2, 10, 1, 0, 'switch' ); tpwp4_page( $r2, $a );
	update_pmpro_membership_level_meta( $r2, 'tutorpress_course_id', $a );
	$out = \TUTORPRESS_PMPRO\PMPro_Level_Removal::remove( $s, $a, 'switch' );
	$list = get_post_meta( $a, '_tutorpress_pmpro_levels', true );
	\TUTORPRESS_PMPRO\PMPro_Association::sync_course_level_associations( $a, $list );
	$u4 = tpwp4_user( 4 ); tpwp4_member( $u4, $s, null ); do_action( 'pmpro_after_change_membership_level', $s, $u4, 0 );
	$sql = "SELECT ID, post_parent FROM {$wpdb->posts} WHERE post_author = %d AND post_type = 'tutor_enrolled'";
	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $u4 ) );
	foreach ( $rows as $row ) { $GLOBALS['tpwp4']['posts'][] = (int) $row->ID; }
	$got = array_map( 'intval', wp_list_pluck( $rows, 'post_parent' ) );
	tutorpress_pmpro_lds_assert( 'unlinked' === $out && array( $c ) === $got, 'unlinked' );
	$sql = "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d";
	tutorpress_pmpro_lds_assert( 1 === (int) $wpdb->get_var( $wpdb->prepare( $sql, $r2, $a ) ), 'sync-keeps' );
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	tutorpress_pmpro_lds_pass( 'wp4-enrollment' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally {
	tpwp4_cleanup();
}
if ( $failed ) { exit( 1 ); }
