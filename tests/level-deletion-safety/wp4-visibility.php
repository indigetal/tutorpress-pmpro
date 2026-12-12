<?php
/**
 * WP4 published visibility by allow_signups.
 *
 * @package TutorPress_PMPro
 */
require_once __DIR__ . '/bootstrap.php';
require_once dirname( __DIR__, 2 ) . '/includes/rest/class-pmpro-subscriptions-controller.php';
$base = 980000000 + (int) getmypid();
$course = $base + 1;
$off = $base + 2;
$on = $base + 3;
$failed = false;
$cleanup = function () use ( &$failed, $off, $on, $course ) {
	global $wpdb;
	$tables = array(
		'pmpro_membership_levelmeta' => 'pmpro_membership_level_id',
		'pmpro_memberships_pages' => 'membership_id',
		'pmpro_membership_levels' => 'id',
	);
	foreach ( $tables as $prop => $col ) {
		$table = $wpdb->$prop;
		$sql = "DELETE FROM {$table} WHERE {$col} IN ( %d, %d )";
		$wpdb->query( $wpdb->prepare( $sql, $off, $on ) );
		$failed = $failed || '' !== (string) $wpdb->last_error;
	}
	delete_post_meta( $course, '_tutorpress_pmpro_levels' );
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
		'post_title' => 'tpwp4v-' . $course,
	);
	tutorpress_pmpro_lds_assert( $course === (int) wp_insert_post( $post ), 'post' );
	$GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $course;
	if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) {
		$wpdb->query( 'COMMIT' );
	}
	$wpdb->update( $wpdb->posts, array( 'post_status' => 'publish' ), array( 'ID' => $course ) );
	clean_post_cache( $course );
	$add = function ( $id, $signups ) use ( $wpdb, $course ) {
		$row = array(
			'id' => $id, 'name' => 'tpwp4v-' . $id, 'description' => '', 'confirmation' => '',
			'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '',
			'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => $signups,
		);
		$wpdb->insert( $wpdb->pmpro_membership_levels, $row );
		tutorpress_pmpro_lds_assert( '' === (string) $wpdb->last_error, 'level-' . $id );
		update_pmpro_membership_level_meta( $id, 'tutorpress_course_id', (int) $course );
	};
	$add( $off, 0 );
	$add( $on, 1 );
	update_post_meta( $course, '_tutorpress_pmpro_levels', array( $off, $on ) );
	$ctl = new TutorPress_PMPro_Subscriptions_Controller();
	$list = function () use ( $ctl, $course ) {
		$get = new WP_REST_Request( 'GET', '/tutorpress/v1/subscriptions' );
		$get->set_param( 'course_id', $course );
		$body = $ctl->get_course_subscriptions( $get )->get_data();
		$ids = array();
		foreach ( (array) ( $body['data']['plans'] ?? array() ) as $plan ) {
			$ids[] = (int) ( $plan['id'] ?? 0 );
		}
		return $ids;
	};
	tutorpress_pmpro_lds_assert( array( $on ) === $list(), 'get-open' );
	$updated = $wpdb->update(
		$wpdb->pmpro_membership_levels,
		array( 'allow_signups' => 1 ),
		array( 'id' => $off ),
		array( '%d' ),
		array( '%d' )
	);
	tutorpress_pmpro_lds_assert( 1 === $updated && '' === (string) $wpdb->last_error, 'signups-on' );
	unset( $GLOBALS['pmpro_levels'][ $off ] );
	tutorpress_pmpro_lds_assert( array( $off, $on ) === $list(), 'get-both' );
	$state = \TUTORPRESS_PMPRO\PMPro_Level_Removal_State::class;
	update_pmpro_membership_level_meta( $on, 'tutorpress_signups_off_by', 'retire' );
	update_post_meta(
		$course,
		$state::META_KEY,
		array(
			'version' => $state::SCHEMA_VERSION,
			'levels' => array(
				$on => array(
					'state' => $state::STATE_RETIRED,
					'kind' => $state::KIND_ONE_TIME,
				),
			),
			'blocked_kinds' => array( $state::KIND_ONE_TIME ),
			'removed_restriction' => false,
		)
	);
	$state::invalidate_object( $course );
	$pair = $state::get_pair( $course, $on );
	$signups = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT allow_signups FROM {$wpdb->pmpro_membership_levels} WHERE id = %d",
			$on
		)
	);
	$marker = get_pmpro_membership_level_meta( $on, 'tutorpress_signups_off_by', true );
	tutorpress_pmpro_lds_assert(
		'ok' === ( $pair['result'] ?? '' )
			&& $state::STATE_RETIRED === ( $pair['pair']['state'] ?? '' )
			&& 'retire' === $marker
			&& '1' === (string) $signups
			&& '' === (string) $wpdb->last_error,
		'pair-retired'
	);
	tutorpress_pmpro_lds_assert( array( $off, $on ) === $list(), 'get-retire' );
	$checkout = pmpro_getLevelAtCheckout( $on );
	tutorpress_pmpro_lds_assert( is_object( $checkout ) && $on === (int) $checkout->id, 'ck-retire' );
	$closed = $wpdb->update(
		$wpdb->pmpro_membership_levels,
		array( 'allow_signups' => 0 ),
		array( 'id' => $off ),
		array( '%d' ),
		array( '%d' )
	);
	tutorpress_pmpro_lds_assert( 1 === $closed && '' === (string) $wpdb->last_error, 'signups-off' );
	unset( $GLOBALS['pmpro_levels'][ $off ] );
	wp_set_current_user( 1 );
	$rename = 'tpwp4v-upd';
	$ur = new WP_REST_Request( 'POST', '/tutorpress/v1/subscriptions/' . $off );
	$ur->set_param( 'id', $off );
	$ur->set_param( 'object_id', $course );
	$ur->set_param( 'plan_name', $rename );
	$ur->set_param( 'payment_type', 'one_time' );
	$updated_plan = $ctl->update_subscription_plan( $ur );
	tutorpress_pmpro_lds_assert(
		$updated_plan instanceof WP_REST_Response
			&& 200 === $updated_plan->get_status(),
		'upd-off'
	);
	$stored = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT name FROM {$wpdb->pmpro_membership_levels} WHERE id = %d",
			$off
		)
	);
	tutorpress_pmpro_lds_assert( $rename === $stored && '' === (string) $wpdb->last_error, 'upd-name' );
	tutorpress_pmpro_lds_pass( 'wp4-visibility' );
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
