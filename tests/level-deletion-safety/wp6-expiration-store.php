<?php
/** Catches a wrong stored expiration, which would end paid access early or never. */
require_once __DIR__ . '/wp4-helpers.php';
require_once __DIR__ . '/wp6-helpers.php';
require_once dirname( __DIR__, 2 ) . '/includes/utilities/class-pmpro-level-expiration.php';
use TUTORPRESS_PMPRO\PMPro_Level_Expiration as Store;
$op = new TUTORPRESS_PMPRO\PMPro_Level_Resolution_Operation( tpwp4_base() );
$target = fn( $id ) => implode( '|', $op->expiration_targets[ $id ] ?? array( 'none' ) );
$failed = false;
// For a fatal error or an early exit, which skip the finally block.
register_shutdown_function( fn() => tpwp6_cleanup( $GLOBALS['tpwp4'] ) );
$stored = tpwp6_stored( ... );
$seed = function ( $n ) use ( $stored ) {
	global $wpdb; $id = tpwp4_base() + $n;
	tpwp4_level( $id, 0, 0, 1, '' );
	$columns = array( 'expiration_number' => 6, 'expiration_period' => 'Month' );
	$wpdb->update( $wpdb->pmpro_membership_levels, $columns, array( 'id' => $id ) );
	update_option( 'pmprosed_' . $id, '2031-12-31', false );
	tutorpress_pmpro_lds_assert( '6|Month|2031-12-31' === $stored( $id ), 'seed-' . $n );
	return $id;
};
// Sends an edit while the database refuses the statement that starts this way and names the level's option.
// With $end, the statement must end that way instead.
$refused = function ( $id, $start, $edit = array( 'type' => 'none' ), $end = '' ) use ( $op ) {
	global $wpdb; $quiet = $wpdb->suppress_errors();
	$hit = fn( $sql ) => $end ? str_ends_with( $sql, $end ) : str_contains( $sql, "'pmprosed_$id'" );
	$break = fn( $sql ) => str_starts_with( $sql, $start ) && $hit( $sql ) ? 'broken' : $sql;
	add_filter( 'query', $break );
	try { return Store::write( $id, $edit, $op ); }
	finally { remove_filter( 'query', $break ); $wpdb->suppress_errors( $quiet ); }
};
try {
	$id = $seed( 1 );
	$ok = Store::write( $id, array( 'type' => 'none' ), $op );
	tutorpress_pmpro_lds_assert( $ok && '0|0|none' === $stored( $id ), 'off' );
	tutorpress_pmpro_lds_assert( Store::write( $id, array( 'type' => 'none' ), $op ), 'off-again' );
	tutorpress_pmpro_lds_pass( 'off' );
	$id = $seed( 2 );
	$ok = $refused( $id, 'DELETE' );
	tutorpress_pmpro_lds_assert( false === $ok && '0|0|2031-12-31' === $stored( $id ), 'off-blocked' );
	tutorpress_pmpro_lds_pass( 'off-blocked' );
	tutorpress_pmpro_lds_assert( '2031-12-31' === pmpro_get_set_expiration_date( $id ), 'off-blocked-read' );
	tutorpress_pmpro_lds_pass( 'off-blocked-read' );
	tutorpress_pmpro_lds_assert( false === $refused( $seed( 3 ), 'SELECT COUNT' ), 'off-unread' );
	tutorpress_pmpro_lds_pass( 'off-unread' );
	$cases = array( 'duration' => array( 3, 'Week', '3|Week|none' ), 'duration-zero' => array( 0, 'Month', '0|0|none' ),
		'duration-blank' => array( '', 'Month', '0|0|none' ) );
	$n = 3;
	foreach ( $cases as $label => list( $number, $period, $want ) ) {
		$id = $seed( ++$n );
		$ok = Store::write( $id, array( 'type' => 'duration', 'number' => $number, 'period' => $period ), $op );
		tutorpress_pmpro_lds_assert( $ok && $want === $stored( $id ), $label );
		tutorpress_pmpro_lds_pass( $label );
	}
	$id = $seed( ++$n ); $levels = $GLOBALS['wpdb']->pmpro_membership_levels;
	$edit = array( 'type' => 'duration', 'number' => 3, 'period' => 'Week' );
	$ok = $refused( $id, "UPDATE `$levels` SET `expiration_number`", $edit, "= $id" );
	$kept = false === $ok && '6|Month|2031-12-31' === $stored( $id );
	tutorpress_pmpro_lds_assert( $kept && '3|Week|' === $target( $id ), 'target-duration' );
	tutorpress_pmpro_lds_pass( 'target-duration' );
	$id = $seed( ++$n );
	$ok = Store::write( $id, array( 'type' => 'date', 'pattern' => '' ), $op );
	tutorpress_pmpro_lds_assert( $ok && '6|Month|none' === $stored( $id ), 'date-blank' );
	tutorpress_pmpro_lds_pass( 'date-blank' );
	$id = $seed( ++$n );
	$ok = Store::write( $id, array( 'type' => 'date', 'pattern' => ' <b>y2-06-30</b> ' ), $op );
	tutorpress_pmpro_lds_assert( $ok && '6|Month|Y2-06-30' === $stored( $id ), 'date' );
	tutorpress_pmpro_lds_pass( 'date' );
	tutorpress_pmpro_lds_assert( '6|Month|Y2-06-30' === $target( $id ), 'target-date' );
	tutorpress_pmpro_lds_pass( 'target-date' );
	$ok = $refused( $id, 'UPDATE', array( 'type' => 'date', 'pattern' => 'Y1-01-31' ) );
	tutorpress_pmpro_lds_assert( false === $ok && '6|Month|Y2-06-30' === $stored( $id ), 'date-failed' );
	tutorpress_pmpro_lds_pass( 'date-failed' );
	$id = $seed( ++$n ); $same = array( 'type' => 'date', 'pattern' => '2031-12-31' );
	wp_set_option_autoload( 'pmprosed_' . $id, true );
	$row = fn() => implode( '|', $GLOBALS['wpdb']->get_row( $GLOBALS['wpdb']->prepare(
		'SELECT option_value, autoload FROM %i WHERE option_name = %s', $GLOBALS['wpdb']->options, 'pmprosed_' . $id
	), ARRAY_N ) );
	tutorpress_pmpro_lds_assert( '2031-12-31|on' === $row(), 'seed-autoload' );
	$ok = $refused( $id, 'UPDATE', $same );
	tutorpress_pmpro_lds_assert( false === $ok && '2031-12-31|on' === $row(), 'date-autoload-blocked' );
	tutorpress_pmpro_lds_pass( 'date-autoload-blocked' );
	tutorpress_pmpro_lds_assert( Store::write( $id, $same, $op ) && '2031-12-31|off' === $row(), 'date-autoload' );
	tutorpress_pmpro_lds_pass( 'date-autoload' );
	$id = $seed( ++$n ); $read = "SELECT expiration_number, expiration_period FROM $levels";
	$ok = $refused( $id, $read, array( 'type' => 'date', 'pattern' => '' ), "= $id" );
	$null = array_key_exists( $id, $op->expiration_targets ) && null === $op->expiration_targets[ $id ];
	tutorpress_pmpro_lds_assert( false === $ok && $null && '6|Month|2031-12-31' === $stored( $id ), 'target-unread' );
	tutorpress_pmpro_lds_pass( 'target-unread' );
	// The seeded columns differ from the edit, so a write to them, or a target read from them, shows.
	$cases = array( 'new-duration' => array( $edit, '6|Month|none', '3|Week|' ), 'new-date' => array(
		array( 'type' => 'date', 'pattern' => 'Y1-01-31' ), '6|Month|Y1-01-31', '0|0|Y1-01-31' ) );
	foreach ( $cases as $label => list( $edit, $want, $expect ) ) {
		$id = $seed( ++$n );
		$ok = Store::write( $id, $edit, $op, true );
		tutorpress_pmpro_lds_assert( $ok && $want === $stored( $id ) && $expect === $target( $id ), $label );
		tutorpress_pmpro_lds_pass( $label );
	}
	tutorpress_pmpro_lds_pass( 'wp6-expiration-store' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally { $failed = array() !== tpwp6_cleanup( $GLOBALS['tpwp4'] ) || $failed; }
if ( $failed ) { exit( 1 ); }
