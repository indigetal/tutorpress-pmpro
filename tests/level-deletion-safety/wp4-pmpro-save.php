<?php
/** WP4 level writer: a course save keeps PMPro's stored discount code rows in step with the level. */
require_once __DIR__ . '/wp4-helpers-codes.php';
global $wpdb; $failed = false; $course = tpwp4_base() + 1; $level = $course + 30;
$lv = $wpdb->pmpro_membership_levels; $dl = $wpdb->pmpro_discount_codes_levels;
$cols = 'initial_payment, billing_amount, cycle_number, cycle_period, billing_limit,
	trial_amount, trial_limit, expiration_number, expiration_period';
$read = fn( $from, ...$a ) => $wpdb->get_row( $wpdb->prepare( "SELECT {$cols} FROM {$from}", ...$a ), ARRAY_N );
// Refuse before the try: cleanup would commit or roll back a transaction this runner did not open.
$busy = "SELECT @@session.in_transaction + COUNT(*) FROM {$dl} WHERE level_id = %d";
if ( '0' !== $wpdb->get_var( $wpdb->prepare( $busy, $level ) ) ) {
	fwrite( STDERR, "FAIL preflight\n" ); exit( 1 );
}
try {
	$init = ( new ReflectionClass( '\TUTORPRESS_PMPRO\Init' ) )->newInstanceWithoutConstructor();
	$init->path = dirname( __DIR__, 2 ) . '/';
	tpwp4_post( $course, 'courses', 'publish', 'one_time' ); update_post_meta( $course, 'tutor_course_price', 50 );
	tpwp4_level( $level, 0, 0, 1, '' ); tpwp4_page( $level, $course );
	update_pmpro_membership_level_meta( $level, 'tutorpress_course_id', $course );
	update_post_meta( $course, '_tutorpress_pmpro_levels', array( $level ) );
	$set = $wpdb->update( $lv, array(
		'initial_payment' => 100, 'billing_limit' => 5, 'trial_amount' => 4, 'trial_limit' => 2,
		'expiration_number' => 6, 'expiration_period' => 'Month',
	), array( 'id' => $level ) );
	$kept = array( '4.00000000', '2', '6', 'Month' );
	$was = array( '100.00000000', '0.00000000', '0', 'Month', '5', ...$kept );
	tutorpress_pmpro_lds_assert( 1 === $set && $was === $read( "{$lv} WHERE id = %d", $level ), 'fixture' );
	$pct = tpwp4_code( "tpwp4-{$level}-p", 'percentage', 20, $level, 80 );
	$fix = tpwp4_code( "tpwp4-{$level}-f", 'fixed', 15, $level, 85 );
	$init->reconcile_course_levels( $course );
	$row = fn( $code ) => $read( "{$dl} WHERE code_id = %d AND level_id = %d", $code, $level );
	$got = array( $read( "{$lv} WHERE id = %d", $level ), $row( $pct ), $row( $fix ) );
	$got[] = did_action( 'tutorpress_pmpro_level_deletion_blocked' );
	$rest = array( '0.00000000', '0', '', '0', ...$kept );
	$want = array( array( '50.00000000', ...$rest ), array( '40.00000000', ...$rest ) );
	array_push( $want, array( '35.00000000', ...$rest ), 0 );
	tutorpress_pmpro_lds_assert( $want === $got, 'codes-save ' . wp_json_encode( $got ) );
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	tutorpress_pmpro_lds_pass( 'wp4-pmpro-save' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally {
	if ( ! tpwp4_drop_codes() ) { $failed = true; }
	tpwp4_cleanup();
}
if ( $failed ) { exit( 1 ); }
