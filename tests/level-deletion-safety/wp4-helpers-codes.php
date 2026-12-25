<?php
/** Shared WP4 discount code fixtures. No labels. Cleanup takes only the rows recorded here. */
require_once __DIR__ . '/wp4-helpers.php';
$GLOBALS['tpwp4_codes'] = array( 'codes' => array(), 'links' => array() );
// Creates one formula code and its row on a level. Every pricing column of that row starts stale.
function tpwp4_code( $name, $type, $value, $level_id, $price ) {
	global $wpdb;
	$made = $wpdb->insert( $wpdb->pmpro_discount_codes, array(
		'code' => $name, 'starts' => '2020-01-01', 'expires' => '2037-01-01', 'uses' => 0,
		'discount_type' => $type, 'discount_value' => $value,
	) );
	$id = (int) $wpdb->insert_id;
	tutorpress_pmpro_lds_assert( 1 === $made && $id > 0, 'code-' . $type );
	$GLOBALS['tpwp4_codes']['codes'][] = array( 'id' => $id );
	$link = array( 'code_id' => $id, 'level_id' => (int) $level_id );
	$made = $wpdb->insert( $wpdb->pmpro_discount_codes_levels, $link + array(
		'initial_payment' => $price, 'billing_amount' => 9, 'cycle_number' => 3, 'cycle_period' => 'Year',
		'billing_limit' => 7, 'trial_amount' => 9, 'trial_limit' => 9,
		'expiration_number' => 9, 'expiration_period' => 'Day',
	) );
	tutorpress_pmpro_lds_assert( 1 === $made, 'code-level-' . $type );
	$GLOBALS['tpwp4_codes']['links'][] = $link; return $id;
}
// Tries every recorded row, level rows first. False when a delete did not remove exactly one row.
function tpwp4_drop_codes() {
	global $wpdb; $ok = true; tpwp4_commit();
	$tables = array( 'links' => $wpdb->pmpro_discount_codes_levels, 'codes' => $wpdb->pmpro_discount_codes );
	foreach ( $tables as $key => $table ) {
		foreach ( $GLOBALS['tpwp4_codes'][ $key ] as $where ) {
			if ( 1 !== $wpdb->delete( $table, $where ) ) { fwrite( STDERR, "cleanup: {$table}\n" ); $ok = false; }
		}
		$GLOBALS['tpwp4_codes'][ $key ] = array();
	}
	return $ok;
}
