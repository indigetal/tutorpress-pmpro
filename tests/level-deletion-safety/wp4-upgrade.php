<?php
/**
 * WP4 upgrade: the 1.0.8 level-data update through maybe_upgrade(), inside a transaction rolled back at the end.
 *
 * @package TutorPress_PMPro
 */
require_once __DIR__ . '/wp4-helpers.php';
$tutorpress_pmpro_lds_failed = false;
$saved = null;
$restored = function () use ( &$saved ) {
	wp_cache_flush(); $k = 'tutorpress_pmpro_db_version';
	if ( get_option( $k ) === $saved ) { return true; }
	false === $saved ? delete_option( $k ) : update_option( $k, $saved );
	return false;
};
try {
	tutorpress_pmpro_lds_require_local_site();
	global $wpdb; $saved = get_option( 'tutorpress_pmpro_db_version' );
	$names = array( $wpdb->options, $wpdb->posts, $wpdb->postmeta, $wpdb->pmpro_membership_levels );
	$names = "'" . implode( "','", array_merge( $names, array( $wpdb->pmpro_membership_levelmeta ) ) ) . "'";
	$inno = $wpdb->get_var( 'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
		. " AND ENGINE = 'InnoDB' AND TABLE_NAME IN ($names)" );
	if ( wp_using_ext_object_cache() || '5' !== (string) $inno ) { throw new Exception( 'needs InnoDB' ); }
	$base = tpwp4_base(); $c = $base + 1; $o = $base + 40; $a = $base + 41;
	tpwp4_post( $c, 'courses', 'draft', 'one_time' ); tpwp4_level( $a, 0, 0, 0, '' ); tpwp4_page( $a, $c );
	$own = function ( $l, $bill, $marker, $post ) {
		tpwp4_level( $l, $bill, $bill ? 1 : 0, 0, $marker ); tpwp4_page( $l, $post );
		update_pmpro_membership_level_meta( $l, 'tutorpress_course_id', $post );
	};
	$own( $o, 0, '', $c ); update_pmpro_membership_level_meta( $a, 'tutorpress_managed', 1 );
	$wpdb->update( $wpdb->pmpro_membership_levels, array( 'name' => "tpwp4-$a (One-time)" ), array( 'id' => $a ) );
	$mk = array( \TUTORPRESS_PMPRO\PMPro_Level_Sale_Rule::class, 'get_marker' );
	$d = $base + 2; $e = $base + 3; $r = $base + 42; $p = $base + 43; $m = $base + 44;
	tpwp4_post( $d, 'courses', 'draft', 'one_time' ); tpwp4_post( $e, 'courses', 'publish', 'subscription' );
	$own( $r, 0, 'retire', $c ); $own( $p, 10, '', $d ); $own( $m, 10, '', $e );
	$u = tpwp4_user( 1 ); tpwp4_member( $u, $m, null );
	$row = fn() => $wpdb->get_results( "SELECT * FROM {$wpdb->pmpro_memberships_users} WHERE user_id = $u" );
	$before = $row(); $up = array( \TUTORPRESS_PMPRO\Upgrade::class, 'maybe_upgrade' );
	$ver = fn() => (int) get_option( 'tutorpress_pmpro_db_version', 0 );
	$wpdb->query( 'START TRANSACTION' ); update_option( 'tutorpress_pmpro_db_version', 0 ); $up(); $v1 = $ver();
	$skip = array( $mk( $r ), $mk( $p ), $mk( $m ) );
	tutorpress_pmpro_lds_assert( array( 'retire', '', '' ) === $skip && $before == $row(), 'step1-skip' );
	$marks = array( $mk( $o ), $mk( $a ) ); $in = implode( ',', array( $o, $a, $r, $p, $m ) );
	$snap = fn() => array(
		$wpdb->get_results( "SELECT * FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id IN ($in)" ),
		$wpdb->get_results( "SELECT id, allow_signups FROM {$wpdb->pmpro_membership_levels} WHERE id IN ($in)" ) );
	$first = $snap(); $rk = '_tutorpress_pmpro_level_removal_state';
	update_post_meta( $c, $rk, 'x' ); $up(); $gate = 'x' === get_post_meta( $c, $rk, true );
	update_option( 'tutorpress_pmpro_db_version', 0 ); $up();
	$again = '' === get_post_meta( $c, $rk, true ) && $first == $snap() && 1 === $ver();
	tutorpress_pmpro_lds_assert( 1 === $v1 && $gate && $again, 'step1-rerun' );
	$wpdb->update( $wpdb->posts, array( 'post_status' => 'publish' ), array( 'ID' => $c ) ); clean_post_cache( $c );
	\TUTORPRESS_PMPRO\PMPro_Level_Sale_Rule::on_publish( $c );
	$on = $wpdb->get_col( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id IN ($o, $a) AND allow_signups = 1" );
	$done = array( 'unpublish', 'unpublish' ) === $marks && 2 === count( $on );
	tutorpress_pmpro_lds_assert( $done && array( '', '' ) === array( $mk( $o ), $mk( $a ) ), 'step1-mark' );
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	$open = '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ); $wpdb->query( 'ROLLBACK' );
	if ( ! $open || ! $restored() ) { throw new Exception( 'not rolled back' ); }
	tutorpress_pmpro_lds_pass( 'wp4-upgrade' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" );
	$tutorpress_pmpro_lds_failed = true;
} finally {
	tpwp4_cleanup();
	if ( null !== $saved && ! $restored() ) { $tutorpress_pmpro_lds_failed = true; }
}
if ( $tutorpress_pmpro_lds_failed ) {
	exit( 1 );
}
