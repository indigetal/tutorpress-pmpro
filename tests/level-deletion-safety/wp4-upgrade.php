<?php
/**
 * WP4 upgrade chain. Fixture calls use run_steps(); steps() stays empty.
 *
 * @package TutorPress_PMPro
 */
require_once __DIR__ . '/bootstrap.php';
$tutorpress_pmpro_lds_failed = false;
$tutorpress_pmpro_lds_upgrade_restored = false;
$saved = null;
$tutorpress_pmpro_lds_upgrade_restore = function () use ( &$tutorpress_pmpro_lds_upgrade_restored, &$tutorpress_pmpro_lds_failed, &$saved ) {
	if ( $tutorpress_pmpro_lds_upgrade_restored || null === $saved ) {
		return;
	}
	$tutorpress_pmpro_lds_upgrade_restored = true;
	false === $saved ? delete_option( 'tutorpress_pmpro_db_version' ) : update_option( 'tutorpress_pmpro_db_version', $saved );
	if ( get_option( 'tutorpress_pmpro_db_version' ) !== $saved ) { $tutorpress_pmpro_lds_failed = true; }
};
try {
	tutorpress_pmpro_lds_require_local_site();
	$saved = get_option( 'tutorpress_pmpro_db_version' );
	tutorpress_pmpro_lds_assert( array() === \TUTORPRESS_PMPRO\Upgrade::steps(), 'steps-empty' );
	$ran = array();
	$step = function ( $n ) use ( &$ran ) {
		return function () use ( $n, &$ran ) { $ran[] = array( $n, (int) get_option( 'tutorpress_pmpro_db_version', 0 ) ); };
	};
	$cases = array( 2 => $step( 2 ), 1 => $step( 1 ) );
	delete_option( 'tutorpress_pmpro_db_version' );
	\TUTORPRESS_PMPRO\Upgrade::run_steps( $cases );
	tutorpress_pmpro_lds_assert( array( array( 1, 0 ), array( 2, 1 ) ) === $ran && 2 === (int) get_option( 'tutorpress_pmpro_db_version', 0 ), 'from-0' );
	$ran = array();
	\TUTORPRESS_PMPRO\Upgrade::run_steps( $cases );
	tutorpress_pmpro_lds_assert( array() === $ran && 2 === (int) get_option( 'tutorpress_pmpro_db_version', 0 ), 'second-call' );
	update_option( 'tutorpress_pmpro_db_version', 1 );
	$ran = array();
	\TUTORPRESS_PMPRO\Upgrade::run_steps( $cases );
	tutorpress_pmpro_lds_assert( array( array( 2, 1 ) ) === $ran && 2 === (int) get_option( 'tutorpress_pmpro_db_version', 0 ), 'from-1' );
	tutorpress_pmpro_lds_pass( 'wp4-upgrade' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" );
	$tutorpress_pmpro_lds_failed = true;
} finally {
	$tutorpress_pmpro_lds_upgrade_restore();
}
register_shutdown_function( $tutorpress_pmpro_lds_upgrade_restore );
if ( $tutorpress_pmpro_lds_failed ) {
	exit( 1 );
}
