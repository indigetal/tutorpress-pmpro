<?php
/**
 * Level deletion safety: a delete hook's COMMIT and a failed COMMIT lose no data.
 *
 * @package TutorPress_PMPro
 */
require_once __DIR__ . '/wp4-helpers.php';
$failed = false; $base = tpwp4_base(); $course = $base + 1; $hook = $base + 10; $cf = $base + 11;
try {
	global $wpdb; $removal = '\TUTORPRESS_PMPRO\PMPro_Level_Removal'; $reg = &$GLOBALS['tutorpress_pmpro_lds_reg'];
	tpwp4_post( $course, 'courses', 'draft', 'subscription' );
	foreach ( array( $hook, $cf ) as $lid ) {
		tpwp4_level( $lid, 0, 0, 1, '' ); tpwp4_page( $lid, $course );
		update_pmpro_membership_level_meta( $lid, 'tutorpress_course_id', $course );
	}
	update_post_meta( $course, '_tutorpress_pmpro_levels', array( $hook, $cf ) );
	$list = serialize( array( $hook, $cf ) );
	$kept = function ( $lid ) use ( $wpdb, $course ) {
		$sql = "SELECT CONCAT( ( SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels} WHERE id = %d ), ',',"
			. " ( SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d ),"
			. " ',', ( SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d"
			. " AND meta_key = '_tutorpress_pmpro_levels' LIMIT 1 ) )";
		return $wpdb->get_var( $wpdb->prepare( $sql, $lid, $lid, $course, $course ) );
	};
	$commit = function () use ( $wpdb ) { $wpdb->query( 'COMMIT' ); };
	add_action( 'pmpro_delete_membership_level', $commit, 1 );
	$reg['hooks'][] = array( 'pmpro_delete_membership_level', $commit, 1 );
	$code = $removal::remove( $hook, $course, 'switch' );
	remove_action( 'pmpro_delete_membership_level', $commit, 1 );
	tutorpress_pmpro_lds_assert(
		'hook_transaction_invalidated' === $code
		&& '1,1,' . $list === $kept( $hook ),
		'hook-commit'
	);
	$fail = function ( $q ) { return 'COMMIT' === $q ? 'SELECT 1 FROM tpwp4_no_such_table' : $q; };
	add_filter( 'query', $fail ); $reg['hooks'][] = array( 'query', $fail, 10 );
	$code = $removal::remove( $cf, $course, 'switch' );
	remove_filter( 'query', $fail );
	tutorpress_pmpro_lds_assert(
		'commit_failed' === $code
		&& '1,1,' . $list === $kept( $cf )
		&& '0' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ),
		'commit-fails'
	);
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	tutorpress_pmpro_lds_pass( 'wp4-delete-safety' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally {
	tpwp4_cleanup();
}
if ( $failed ) { exit( 1 ); }
