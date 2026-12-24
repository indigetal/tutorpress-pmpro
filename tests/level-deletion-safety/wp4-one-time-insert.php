<?php
/** WP4 one-time insert: a both/all course gets its own level beside an unowned, unlisted one on its page. */
require_once __DIR__ . '/wp4-helpers.php';
global $wpdb; $failed = false; $course = tpwp4_base() + 1; $u = $course + 30; $name = $group = '';
$ids = fn( $sql, ...$a ) => array_map( 'intval', $wpdb->get_col( $wpdb->prepare( $sql, ...$a ) ) );
$levels = "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE name = %s AND id > %d";
$groups = "SELECT id FROM {$wpdb->pmpro_groups} WHERE name = %s AND id > %d";
// Cleanup takes only rows above these marks. A failed read keeps the mark that matches nothing.
$level_mark = $group_mark = PHP_INT_MAX;
try {
	$init = ( new ReflectionClass( '\TUTORPRESS_PMPRO\Init' ) )->newInstanceWithoutConstructor();
	$init->path = dirname( __DIR__, 2 ) . '/';
	tpwp4_post( $course, 'courses', 'publish', 'both' ); update_post_meta( $course, 'tutor_course_price', 9 );
	tpwp4_level( $u, 0, 0, 1, '' ); tpwp4_page( $u, $course );
	$name = get_the_title( $course ) . ' (One-time)';
	$group = sprintf( __( 'Course: %s', 'tutorpress-pmpro' ), get_the_title( $course ) );
	$max = 'SELECT COALESCE( MAX( id ), 0 ) FROM ';
	$level_mark = (int) ( $wpdb->get_var( $max . $wpdb->pmpro_membership_levels ) ?? PHP_INT_MAX );
	$group_mark = (int) ( $wpdb->get_var( $max . $wpdb->pmpro_groups ) ?? PHP_INT_MAX );
	$row = "SELECT initial_payment, allow_signups FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
	$was = $wpdb->get_row( $wpdb->prepare( $row, $u ), ARRAY_N );
	$init->reconcile_course_levels( $course );
	$n = $ids( $levels, $name, $level_mark ); $new = $n[0] ?? 0;
	$own = "SELECT pmpro_membership_level_id FROM {$wpdb->pmpro_membership_levelmeta}
		WHERE meta_key = 'tutorpress_course_id' AND ( pmpro_membership_level_id = %d OR meta_value = %s )";
	$pages = $ids( "SELECT membership_id FROM {$wpdb->pmpro_memberships_pages} WHERE page_id = %d", $course );
	tutorpress_pmpro_lds_assert(
		1 === count( $n )
		&& $n === get_post_meta( $course, '_tutorpress_pmpro_levels', true )
		&& $n === $ids( $own, $u, (string) $course )
		&& array() === array_diff( array( $u, $new ), $pages )
		&& 9.0 === (float) $wpdb->get_var( $wpdb->prepare( $row, $new ) )
		&& $was === $wpdb->get_row( $wpdb->prepare( $row, $u ), ARRAY_N ),
		'both-insert'
	);
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	tutorpress_pmpro_lds_pass( 'wp4-one-time-insert' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally {
	foreach ( $ids( $levels, $name, $level_mark ) as $id ) {
		$GLOBALS['tpwp4']['levels'][] = $id; $GLOBALS['tpwp4']['pages'][] = array( $id, $course );
		$wpdb->delete( $wpdb->pmpro_membership_levels_groups, array( 'level' => $id ), array( '%d' ) );
	}
	foreach ( $ids( $groups, $group, $group_mark ) as $id ) { $wpdb->delete( $wpdb->pmpro_groups, array( 'id' => $id ) ); }
	tpwp4_cleanup();
}
if ( $failed ) { exit( 1 ); }
