<?php
/**
 * WP4 pricing visibility by allow_signups.
 *
 * @package TutorPress_PMPro
 */
require_once __DIR__ . '/bootstrap.php';
$base = 980000000 + (int) getmypid();
$course = $base + 1;
$off = $base + 2;
$on = $base + 3;
$draft = $base + 4;
$first = $base + 5;
$second = $base + 6;
$failed = false;
$cleanup = function () use ( &$failed, $off, $on, $course, $draft, $first, $second ) {
	global $wpdb;
	$tables = array(
		'pmpro_membership_levelmeta' => 'pmpro_membership_level_id',
		'pmpro_membership_levels' => 'id',
	);
	foreach ( $tables as $prop => $col ) {
		$table = $wpdb->$prop;
		$sql = "DELETE FROM {$table} WHERE {$col} IN ( %d, %d, %d, %d )";
		$wpdb->query( $wpdb->prepare( $sql, $off, $on, $first, $second ) );
		$failed = $failed || '' !== (string) $wpdb->last_error;
	}
	delete_post_meta( $course, '_tutorpress_pmpro_levels' );
	delete_post_meta( $draft, '_tutorpress_pmpro_levels' );
	tutorpress_pmpro_lds_cleanup();
};
try {
	tutorpress_pmpro_lds_require_local_site();
	tutorpress_pmpro_lds_unhook_p20_shutdown();
	global $wpdb;
	$post = array(
		'import_id' => $course,
		'post_type' => 'courses',
		'post_status' => 'draft',
		'post_title' => 'tpwp4p-' . $course,
	);
	tutorpress_pmpro_lds_assert( $course === (int) wp_insert_post( $post ), 'post' );
	$GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $course;
	if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) {
		$wpdb->query( 'COMMIT' );
	}
	$wpdb->update( $wpdb->posts, array( 'post_status' => 'publish' ), array( 'ID' => $course ) );
	clean_post_cache( $course );
	$add = function ( $id, $price, $owner ) use ( $wpdb ) {
		$row = array(
			'id' => $id, 'name' => 'tpwp4p-' . $id, 'description' => '', 'confirmation' => '',
			'initial_payment' => $price, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '',
			'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0,
		);
		$wpdb->insert( $wpdb->pmpro_membership_levels, $row );
		tutorpress_pmpro_lds_assert( '' === (string) $wpdb->last_error, 'level-' . $id );
		update_pmpro_membership_level_meta( $id, 'tutorpress_course_id', (int) $owner );
	};
	$add( $off, 11, $course );
	$add( $on, 22, $course );
	update_post_meta( $course, '_tutorpress_pmpro_levels', array( $on, $off ) );
	$opened = $wpdb->update(
		$wpdb->pmpro_membership_levels,
		array( 'allow_signups' => 1 ),
		array( 'id' => $on ),
		array( '%d' ),
		array( '%d' )
	);
	tutorpress_pmpro_lds_assert( 1 === $opened && '' === (string) $wpdb->last_error, 'signups-on' );
	unset( $GLOBALS['pmpro_levels'][ $off ], $GLOBALS['pmpro_levels'][ $on ] );
	$low = number_format_i18n( 11, 2 );
	$high = number_format_i18n( 22, 2 );
	$shown = (string) apply_filters( 'get_tutor_course_price', 'tpwp4p-price', $course );
	tutorpress_pmpro_lds_assert(
		false !== strpos( $shown, $high )
			&& false === strpos( $shown, $low ),
		'price-open'
	);
	$rest = (object) array( 'ID' => $course, 'price' => 0.0 );
	$rest = apply_filters( 'tutor_rest_course_single_post', $rest );
	tutorpress_pmpro_lds_assert(
		is_object( $rest ) && 22.0 === (float) $rest->price,
		'rest-open'
	);
	$course_post = get_post( $course );
	$info = apply_filters(
		'tutor_course_mini_info',
		array( 'plans' => array( array( 'id' => 0 ) ) ),
		$course_post
	);
	$plans = ( is_array( $info ) && isset( $info['plans'] ) && is_array( $info['plans'] ) )
		? $info['plans']
		: array();
	$plan_ids = array();
	foreach ( $plans as $plan ) {
		$plan_ids[] = (int) ( is_array( $plan ) ? ( $plan['id'] ?? 0 ) : 0 );
	}
	tutorpress_pmpro_lds_assert( array( $on ) === $plan_ids, 'plans-open' );
	$draft_post = array(
		'import_id' => $draft,
		'post_type' => 'courses',
		'post_status' => 'draft',
		'post_title' => 'tpwp4p-' . $draft,
	);
	tutorpress_pmpro_lds_assert( $draft === (int) wp_insert_post( $draft_post ), 'draft-post' );
	$GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $draft;
	if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) {
		$wpdb->query( 'COMMIT' );
	}
	$add( $first, 11, $draft );
	$add( $second, 22, $draft );
	update_post_meta( $draft, '_tutorpress_pmpro_levels', array( $second, $first ) );
	$draft_obj = get_post( $draft );
	$draft_info = apply_filters(
		'tutor_course_mini_info',
		array( 'plans' => array( array( 'id' => 0 ) ) ),
		$draft_obj
	);
	$draft_plans = ( is_array( $draft_info ) && isset( $draft_info['plans'] ) && is_array( $draft_info['plans'] ) )
		? $draft_info['plans']
		: array();
	$draft_ids = array();
	foreach ( $draft_plans as $plan ) {
		$draft_ids[] = (int) ( is_array( $plan ) ? ( $plan['id'] ?? 0 ) : 0 );
	}
	tutorpress_pmpro_lds_assert( array( $second, $first ) === $draft_ids, 'plans-draft' );
	tutorpress_pmpro_lds_pass( 'wp4-pricing-visibility' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . "\n" );
	$failed = true;
} finally {
	$cleanup();
}
register_shutdown_function( $cleanup );
if ( $failed ) {
	exit( 1 );
}
