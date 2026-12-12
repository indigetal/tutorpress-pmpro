<?php
/**
 * WP4 resolver fixtures. Does not call resolve( 7558, true ).
 *
 * @package TutorPress_PMPro
 */
require_once __DIR__ . '/bootstrap.php';
$base = 980000000 + (int) getmypid(); $course = $base + 1; $other = $base + 2; $page = $base + 10; $list = $base + 11; $rev = $base + 12; $grp = $base + 13; $model = $base + 14; $share = $base + 15; $adopt = $base + 16; $image = $base + 17; $extra = $base + 18; $suffix = $base + 19; $gid = $base + 20;
$levels = array( $page, $list, $rev, $grp, $model, $share, $adopt, $image, $extra, $suffix ); $tutorpress_pmpro_lds_failed = false;
$cleanup = function () use ( &$tutorpress_pmpro_lds_failed, $levels, $course, $other, $gid ) {
	global $wpdb; $ids = array_map( 'intval', $levels );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id IN ( %d, %d, %d, %d, %d, %d, %d, %d, %d, %d )", ...$ids ) ); if ( '' !== (string) $wpdb->last_error ) { $tutorpress_pmpro_lds_failed = true; }
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id IN ( %d, %d, %d, %d, %d, %d, %d, %d, %d, %d ) OR page_id IN ( %d, %d )", ...array_merge( $ids, array( (int) $course, (int) $other ) ) ) ); if ( '' !== (string) $wpdb->last_error ) { $tutorpress_pmpro_lds_failed = true; }
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels_groups} WHERE `level` IN ( %d, %d, %d, %d, %d, %d, %d, %d, %d, %d ) OR `group` = %d", ...array_merge( $ids, array( (int) $gid ) ) ) ); if ( '' !== (string) $wpdb->last_error ) { $tutorpress_pmpro_lds_failed = true; }
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels} WHERE id IN ( %d, %d, %d, %d, %d, %d, %d, %d, %d, %d )", ...$ids ) ); if ( '' !== (string) $wpdb->last_error ) { $tutorpress_pmpro_lds_failed = true; }
	foreach ( array( $course, $other ) as $post_id ) { delete_post_meta( $post_id, '_tutorpress_pmpro_levels' ); delete_post_meta( $post_id, '_tutorpress_pmpro_group_id' ); delete_post_meta( $post_id, 'tutor_course_selling_option' ); }
	foreach ( array( array( 'pre_delete_post', 10, 'veto_permanent_pmpro_delete' ), array( 'before_delete_post', 10, 'delete_course_levels_on_delete' ), array( 'before_delete_post', 10, 'delete_bundle_levels_on_delete' ) ) as $x ) { foreach ( (array) ( $GLOBALS['wp_filter'][ $x[0] ]->callbacks[ $x[1] ] ?? array() ) as $h ) { if ( is_array( $h['function'] ) && $h['function'][0] instanceof \TUTORPRESS_PMPRO\Init && $x[2] === $h['function'][1] ) { remove_action( $x[0], $h['function'], $x[1] ); } } }
	tutorpress_pmpro_lds_cleanup(); if ( '' !== (string) $wpdb->last_error ) { $tutorpress_pmpro_lds_failed = true; }
};
try {
	tutorpress_pmpro_lds_require_local_site(); tutorpress_pmpro_lds_unhook_p20_shutdown(); global $wpdb;
	foreach ( array( 'maybe_reconcile_on_status', 'maybe_reconcile_bundle_on_status' ) as $method ) { foreach ( (array) ( $GLOBALS['wp_filter']['transition_post_status']->callbacks[20] ?? array() ) as $hook ) { if ( is_array( $hook['function'] ) && $hook['function'][0] instanceof \TUTORPRESS_PMPRO\Init && $method === $hook['function'][1] ) { remove_action( 'transition_post_status', $hook['function'], 20 ); } } }
	$post = function ( $id ) use ( $wpdb ) { tutorpress_pmpro_lds_assert( $id === (int) wp_insert_post( array( 'import_id' => $id, 'post_type' => 'courses', 'post_status' => 'draft', 'post_title' => 'tpwp4-' . $id ) ), 'post-' . $id ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $id; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); } };
	$post( $course ); $post( $other );
	$level = function ( $id, $name, $billing, $cycle ) use ( $wpdb ) { $wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $id, 'name' => $name, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => $billing, 'cycle_number' => $cycle, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); tutorpress_pmpro_lds_assert( '' === (string) $wpdb->last_error, 'level-' . $id ); };
	$level( $page, 'tpwp4-page', 0, 0 ); $level( $list, 'tpwp4-list', 10, 0 ); $level( $rev, 'tpwp4-reverse', 0, 1 ); $level( $grp, 'tpwp4-group', 0, 0 ); $level( $model, 'tpwp4-model', 0, 0 );
	$level( $share, 'tpwp4-shared', 0, 0 ); $level( $adopt, 'tpwp4-adopt (One-time)', 0, 0 ); $level( $image, 'tpwp4-image (One-time)', 0, 0 ); $level( $extra, 'tpwp4-extra (One-time)', 0, 0 ); $level( $suffix, 'tpwp4-suffix', 0, 0 );
	$link = function ( $level_id, $post_id ) use ( $wpdb ) { $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $level_id, 'page_id' => $post_id ) ); tutorpress_pmpro_lds_assert( '' === (string) $wpdb->last_error, 'page-' . $level_id ); };
	$link( $page, $course ); update_post_meta( $course, '_tutorpress_pmpro_levels', array( $list ) ); update_pmpro_membership_level_meta( $rev, 'tutorpress_course_id', (int) $course );
	update_post_meta( $course, '_tutorpress_pmpro_group_id', $gid ); $wpdb->insert( $wpdb->pmpro_membership_levels_groups, array( 'group' => $gid, 'level' => $grp ) ); tutorpress_pmpro_lds_assert( '' === (string) $wpdb->last_error, 'group' );
	$link( $model, $course ); update_pmpro_membership_level_meta( $model, 'TUTORPRESS_PMPRO_membership_model', 'full_website_membership' );
	$link( $share, $course ); $link( $share, $other );
	foreach ( array( $adopt, $image, $extra, $suffix ) as $id ) { $link( $id, $course ); }
	update_pmpro_membership_level_meta( $image, 'level_image', '1' ); update_pmpro_membership_level_meta( $extra, 'tpwp4_note', '1' );
	$count = function () use ( $wpdb ) { return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levelmeta}" ); };
	$before = $count(); $got = \TUTORPRESS_PMPRO\PMPro_Level_Resolver::resolve( $course );
	$one = array( $page, $grp, $share, $adopt, $image, $extra, $suffix ); $rec = array( $list, $rev ); $owned = array( $rev, $adopt, $image );
	tutorpress_pmpro_lds_assert( $one === $got['one_time'] && $rec === $got['recurring'] && $owned === $got['owned'] && array( $adopt, $image ) === $got['adopted'] && array( $share ) === $got['shared'], 'sources-kinds' );
	tutorpress_pmpro_lds_assert( $before === $count() && '' === (string) get_pmpro_membership_level_meta( $adopt, 'tutorpress_course_id', true ) && '' === (string) get_pmpro_membership_level_meta( $image, 'tutorpress_course_id', true ), 'no-write' );
	$wrote = \TUTORPRESS_PMPRO\PMPro_Level_Resolver::resolve( $course, true );
	tutorpress_pmpro_lds_assert( array( $adopt, $image ) === $wrote['adopted'] && (int) $course === (int) get_pmpro_membership_level_meta( $adopt, 'tutorpress_course_id', true ) && (int) $course === (int) get_pmpro_membership_level_meta( $image, 'tutorpress_course_id', true ) && '' === (string) get_pmpro_membership_level_meta( $extra, 'tutorpress_course_id', true ) && '' === (string) get_pmpro_membership_level_meta( $suffix, 'tutorpress_course_id', true ) && '' === (string) get_pmpro_membership_level_meta( $page, 'tutorpress_course_id', true ) && $before + 2 === $count(), 'adopt-write' );
	$again = \TUTORPRESS_PMPRO\PMPro_Level_Resolver::resolve( $course );
	tutorpress_pmpro_lds_assert( $one === $again['one_time'] && $rec === $again['recurring'] && $owned === $again['owned'] && array() === $again['adopted'] && array( $share ) === $again['shared'] && $before + 2 === $count(), 'adopted-owned' );
	$live = $count(); $live_got = \TUTORPRESS_PMPRO\PMPro_Level_Resolver::resolve( 7558 );
	tutorpress_pmpro_lds_assert( array( 335, 336 ) === $live_got['owned'] && array( 336 ) === $live_got['adopted'] && array() === $live_got['shared'] && $live === $count(), 'course-7558' );
	tutorpress_pmpro_lds_pass( 'wp4-resolver' );
} catch ( Throwable $ex ) { fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $tutorpress_pmpro_lds_failed = true; } finally { $cleanup(); }
register_shutdown_function( $cleanup );
if ( $tutorpress_pmpro_lds_failed ) { exit( 1 ); }
