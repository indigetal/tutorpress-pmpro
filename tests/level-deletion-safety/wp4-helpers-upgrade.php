<?php
/** Shared frame for the upgrade runners: maybe_upgrade() inside a transaction that is rolled back. No labels. */
require_once __DIR__ . '/wp4-helpers.php';
/** Refuse an environment that a rollback can't restore. Read-only, so call it before any fixture write. */
function tpwp4_upgrade_preflight() {
	global $wpdb;
	$tables = array(
		$wpdb->options, $wpdb->posts, $wpdb->postmeta, $wpdb->pmpro_membership_levels, $wpdb->pmpro_membership_levelmeta,
		$wpdb->pmpro_membership_levels_groups, $wpdb->pmpro_discount_codes_levels,
	);
	$inno = $wpdb->get_var( 'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
		. " AND ENGINE = 'InnoDB' AND TABLE_NAME IN ('" . implode( "','", $tables ) . "')" );
	if ( wp_using_ext_object_cache() || '7' !== (string) $inno ) {
		throw new Exception( 'needs InnoDB and no persistent object cache' );
	}
}
/** Hash every row of each table that an update may change. A table that can't be read gives false. */
function tpwp4_upgrade_digest() {
	global $wpdb; $out = array();
	$names = array( 'pmpro_membership_levels', 'pmpro_membership_levelmeta' );
	array_push( $names, 'pmpro_membership_levels_groups', 'pmpro_discount_codes_levels' );
	foreach ( $names as $t ) {
		$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->$t} ORDER BY 1, 2", ARRAY_N );
		$out[ $t ] = '' === $wpdb->last_error ? md5( serialize( $rows ) ) : false;
	}
	return $out;
}
/** Record the version and the digest, start the transaction and confirm that it is open. Call it after preflight. */
function tpwp4_upgrade_begin() {
	global $wpdb; wp_cache_flush(); $version = get_option( 'tutorpress_pmpro_db_version' );
	if ( '' !== $wpdb->last_error ) { throw new Exception( 'version unreadable' ); }
	$digest = tpwp4_upgrade_digest();
	if ( in_array( false, $digest, true ) ) { throw new Exception( 'digest unreadable' ); }
	$wpdb->query( 'START TRANSACTION' );
	$open = '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' );
	if ( ! $open ) { throw new Exception( 'no transaction' ); }
	$GLOBALS['tpwp4_upgrade'] = array( 'version' => $version, 'digest' => $digest );
}
/** Roll back and restore the version, then throw if a guard failed. Does nothing unless begun. Call before cleanup. */
function tpwp4_upgrade_close() {
	global $wpdb; $was = $GLOBALS['tpwp4_upgrade'] ?? null; unset( $GLOBALS['tpwp4_upgrade'] );
	if ( null === $was ) { return; }
	$k = 'tutorpress_pmpro_db_version'; $in = 'SELECT @@session.in_transaction'; $bad = array();
	if ( '1' !== (string) $wpdb->get_var( $in ) ) { $bad[] = 'transaction'; }
	if ( false === $wpdb->query( 'ROLLBACK' ) || '0' !== (string) $wpdb->get_var( $in ) ) { $bad[] = 'rollback'; }
	wp_cache_flush();
	if ( get_option( $k ) !== $was['version'] ) {
		$bad[] = 'version'; false === $was['version'] ? delete_option( $k ) : update_option( $k, $was['version'] );
		wp_cache_flush(); if ( get_option( $k ) !== $was['version'] ) { $bad[] = 'version not restored'; }
	}
	$bad = array_merge( $bad, array_keys( array_diff_assoc( $was['digest'], tpwp4_upgrade_digest() ) ) );
	if ( $bad ) { throw new Exception( 'close failed: ' . implode( ', ', $bad ) ); }
}
