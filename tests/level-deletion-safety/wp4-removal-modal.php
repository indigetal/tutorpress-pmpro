<?php
/**
 * WP4 modal plan delete, controller called directly: the REST veto stays until Step 9.
 *
 * @package TutorPress_PMPro
 */
require_once __DIR__ . '/wp4-helpers.php';
require_once dirname( __DIR__, 2 ) . '/includes/rest/class-pmpro-subscriptions-controller.php';
$failed = false; $base = tpwp4_base(); $course = $base + 1; $other = $base + 2;
try {
	global $wpdb; wp_set_current_user( 1 ); $ctl = new TutorPress_PMPro_Subscriptions_Controller();
	$del = function ( $id ) use ( $ctl, $course ) {
		$r = new WP_REST_Request( 'DELETE', '/tutorpress/v1/subscriptions/' . $id );
		$r->set_param( 'id', $id ); $r->set_param( 'object_id', $course );
		$out = $ctl->delete_subscription_plan( $r );
		return $out instanceof WP_Error ? array( $out->get_error_data()['status'] ?? 0, $out->get_error_code() )
			: array( $out->get_status(), 'ok' );
	};
	$on = function ( $id ) use ( $wpdb ) {
		$sql = "SELECT allow_signups FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
		$mark = get_pmpro_membership_level_meta( $id, 'tutorpress_signups_off_by', true );
		return $wpdb->get_var( $wpdb->prepare( $sql, $id ) ) . ':' . $mark;
	};
	tpwp4_post( $course, 'courses', 'draft', 'subscription' ); tpwp4_post( $other, 'courses', 'draft', 'subscription' );
	$theirs = $base + 30; tpwp4_level( $theirs, 10, 1, 1, '' ); tpwp4_page( $theirs, $other );
	update_pmpro_membership_level_meta( $theirs, 'tutorpress_course_id', $other );
	$code = $del( $theirs );
	tutorpress_pmpro_lds_assert( array( 409, 'ownership_conflict' ) === $code && '1:' === $on( $theirs ), 'own-conflict' );
	$both = $base + 32; tpwp4_level( $both, 10, 1, 1, '' ); tpwp4_page( $both, $course ); tpwp4_page( $both, $other );
	update_pmpro_membership_level_meta( $both, 'tutorpress_course_id', $course );
	$code = $del( $both );
	$sql = "SELECT GROUP_CONCAT( page_id ) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d";
	$left = $wpdb->get_var( $wpdb->prepare( $sql, $both ) );
	$ok = array( 200, 'ok' ) === $code && (string) $other === $left && '1:' === $on( $both );
	tutorpress_pmpro_lds_assert( $ok, 'own-shared' );
	$plan = $base + 31; tpwp4_level( $plan, 10, 1, 1, '' ); tpwp4_page( $plan, $course );
	update_pmpro_membership_level_meta( $plan, 'tutorpress_course_id', $course );
	$u = tpwp4_user( 1 ); tpwp4_member( $u, $plan, null ); tpwp4_sub( $u, $plan, '2030-01-01 00:00:00', 'active' );
	$code = $del( $plan );
	$q = array( 'hook' => 'tutorpress_pmpro_stop_retired_billing', 'group' => 'pmpro_async_tasks',
		'args' => array( 'user_id' => $u, 'level_id' => $plan ), 'status' => 'pending' );
	$ids = array_map( 'tpwp4_action', as_get_scheduled_actions( $q, 'ids' ) );
	$ok = array( 200, 'ok' ) === $code && '0:retire' === $on( $plan ) && 1 === count( $ids );
	tutorpress_pmpro_lds_assert( $ok, 'modal-retire' );
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	tutorpress_pmpro_lds_pass( 'wp4-removal-modal' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally {
	tpwp4_cleanup();
}
if ( $failed ) { exit( 1 ); }
