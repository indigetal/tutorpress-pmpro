<?php
require_once __DIR__ . '/bootstrap.php';
$tutorpress_pmpro_lds_failed = false;
$tutorpress_pmpro_lds_nometa_cleaned = false;
$tutorpress_pmpro_lds_nometa = array( 'posts' => array(), 'levels' => array(), 'groups' => array() );
$tutorpress_pmpro_lds_nometa_cleanup = function () use ( &$tutorpress_pmpro_lds_failed, &$tutorpress_pmpro_lds_nometa_cleaned, &$tutorpress_pmpro_lds_nometa ) {
	if ( $tutorpress_pmpro_lds_nometa_cleaned ) { return; }
	$tutorpress_pmpro_lds_nometa_cleaned = true;
	global $wpdb;
	$posts = array_values( array_unique( array_filter( array_map( 'absint', $tutorpress_pmpro_lds_nometa['posts'] ) ) ) );
	$levels = array_values( array_unique( array_filter( array_map( 'absint', $tutorpress_pmpro_lds_nometa['levels'] ) ) ) );
	$groups = array_values( array_unique( array_filter( array_map( 'absint', $tutorpress_pmpro_lds_nometa['groups'] ) ) ) );
	echo 'nometa-ids posts=' . implode( ',', $posts ) . ' levels=' . implode( ',', $levels ) . ' groups=' . implode( ',', $groups ) . "\n";
	foreach ( $posts as $post_id ) { delete_transient( 'tp_pmpro_lock_bundle_' . $post_id ); }
	foreach ( $levels as $level_id ) {
		delete_option( 'pmpro_subscription_delay_' . $level_id );
		delete_option( 'pmprosed_' . $level_id );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_users} WHERE membership_id = %d", $level_id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d", $level_id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d", $level_id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels_groups} WHERE `level` = %d", $level_id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $level_id ) );
	}
	foreach ( $groups as $group_id ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels_groups} WHERE `group` = %d", $group_id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_groups} WHERE id = %d", $group_id ) );
	}
	tutorpress_pmpro_lds_cleanup();
	$like = '%' . $wpdb->esc_like( 'wp0-nometa-' ) . '%';
	$left_posts = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_title LIKE %s", $like ) );
	$left_levels = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels} WHERE name LIKE %s", $like ) );
	$left_groups = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_groups} WHERE name LIKE %s", $like ) );
	echo 'nometa-remaining posts=' . $left_posts . ' levels=' . $left_levels . ' groups=' . $left_groups . "\n";
	if ( '' !== (string) $wpdb->last_error || $left_posts || $left_levels || $left_groups ) { $tutorpress_pmpro_lds_failed = true; }
};
register_shutdown_function( $tutorpress_pmpro_lds_nometa_cleanup );
try {
	tutorpress_pmpro_lds_require_local_site();
	$tutorpress_pmpro_lds_nometa_unhook = function ( $hook, $priority, $method ) {
		foreach ( (array) ( $GLOBALS['wp_filter'][ $hook ]->callbacks[ $priority ] ?? array() ) as $callback ) {
			if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof \TUTORPRESS_PMPRO\Init && $method === $callback['function'][1] ) { remove_action( $hook, $callback['function'], $priority ); }
		}
	};
	$tutorpress_pmpro_lds_nometa_unhook( 'save_post_course-bundle', 999, 'schedule_reconcile_bundle_levels' );
	$tutorpress_pmpro_lds_nometa_unhook( 'transition_post_status', 20, 'maybe_reconcile_bundle_on_status' );
	global $wpdb;
	wp_set_current_user( 1 );
	tutorpress_pmpro_lds_assert( user_can( 1, 'manage_options' ), 'admin' );
	$inserted = wp_insert_post( array( 'post_type' => 'course-bundle', 'post_status' => 'publish', 'post_title' => 'wp0-nometa-' . wp_generate_password( 6, false, false ), 'post_author' => 1 ), true );
	tutorpress_pmpro_lds_assert( ! is_wp_error( $inserted ) && (int) $inserted > 0, 'bundle-post' );
	$bundle_id = (int) $inserted;
	$GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $bundle_id;
	$tutorpress_pmpro_lds_nometa['posts'][] = $bundle_id;
	if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	update_post_meta( $bundle_id, 'tutor_course_selling_option', 'one_time' );
	update_post_meta( $bundle_id, 'tutor_course_price', '33' );
	update_post_meta( $bundle_id, '_tutor_course_price_type', 'paid' );
	$put = function ( $meta ) use ( $bundle_id ) {
		$request = new WP_REST_Request( 'PUT', '/wp/v2/course-bundle/' . $bundle_id );
		$request->set_param( 'id', $bundle_id );
		$request->set_param( 'meta', $meta );
		return rest_do_request( $request );
	};
	$seed = $put( array( 'tutor_course_selling_option' => 'one_time', 'tutor_course_price' => '33', '_tutor_course_price_type' => 'paid' ) );
	tutorpress_pmpro_lds_assert( $seed instanceof WP_REST_Response && ! $seed->is_error() && (int) $seed->get_status() < 400, 'seed-rest' );
	$one_time_id = (int) ( array_map( 'absint', (array) get_post_meta( $bundle_id, '_tutorpress_pmpro_levels', true ) )[0] ?? 0 );
	$tutorpress_pmpro_lds_nometa['levels'][] = $one_time_id;
	tutorpress_pmpro_lds_assert( $one_time_id > 0, 'one-time-created' );
	$create = new WP_REST_Request( 'POST', '/tutorpress/v1/subscriptions' );
	foreach ( array( 'object_id' => $bundle_id, 'plan_name' => 'wp0-nometa-recurring', 'regular_price' => 50, 'payment_type' => 'recurring', 'recurring_value' => 1, 'recurring_interval' => 'month' ) as $key => $value ) { $create->set_param( $key, $value ); }
	$created = rest_do_request( $create );
	$data = $created instanceof WP_REST_Response ? $created->get_data() : array();
	$recurring_id = (int) ( is_array( $data ) ? ( $data['data']['id'] ?? 0 ) : 0 );
	$group_id = (int) get_post_meta( $bundle_id, '_tutorpress_pmpro_group_id', true );
	$tutorpress_pmpro_lds_nometa['levels'][] = $recurring_id;
	$tutorpress_pmpro_lds_nometa['groups'][] = $group_id;
	tutorpress_pmpro_lds_assert( $created instanceof WP_REST_Response && ! $created->is_error() && $recurring_id > 0 && $recurring_id !== $one_time_id && $group_id > 0, 'recurring-created' );
	$switch = $put( array( 'tutor_course_selling_option' => 'subscription' ) );
	$linked = array_values( array_filter( array_map( 'absint', (array) get_post_meta( $bundle_id, '_tutorpress_pmpro_levels', true ) ) ) );
	$group_id = (int) get_post_meta( $bundle_id, '_tutorpress_pmpro_group_id', true ); $tutorpress_pmpro_lds_nometa['groups'][] = $group_id;
	tutorpress_pmpro_lds_assert( $switch instanceof WP_REST_Response && ! $switch->is_error() && (int) $switch->get_status() < 400 && ( '' === (string) ( $last_sync = get_post_meta( $bundle_id, '_tutorpress_bundle_benefits_last_sync', true ) ) || ( time() - (int) $last_sync ) >= 5 ) && array( $recurring_id ) === $linked && $group_id > 0, 'snapshot' );
	$title = 'wp0-nometa-' . wp_generate_password( 6, false, false );
	$request = new WP_REST_Request( 'PUT', '/wp/v2/course-bundle/' . $bundle_id );
	$request->set_param( 'id', $bundle_id );
	$request->set_param( 'title', $title );
	$saved = rest_do_request( $request );
	$after = array_values( array_filter( array_map( 'absint', (array) get_post_meta( $bundle_id, '_tutorpress_pmpro_levels', true ) ) ) );
	sort( $linked ); sort( $after );
	$level_row = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $recurring_id ) );
	$group_row = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_groups} WHERE id = %d", $group_id ) );
	tutorpress_pmpro_lds_assert( $saved instanceof WP_REST_Response && ! $saved->is_error() && (int) $saved->get_status() < 400 && null === $request->get_param( 'meta' ) && $title === get_post_field( 'post_title', $bundle_id ) && $linked === $after && (string) $recurring_id === (string) $level_row && (string) $group_id === (string) get_post_meta( $bundle_id, '_tutorpress_pmpro_group_id', true ) && (string) $group_id === (string) $group_row, 'levels-unchanged' );
	tutorpress_pmpro_lds_assert( 'paid' === (string) get_post_meta( $bundle_id, '_tutor_course_price_type', true ), 'price-type-paid' );
	tutorpress_pmpro_lds_pass( 'nometa' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" );
	$tutorpress_pmpro_lds_failed = true;
} finally {
	$tutorpress_pmpro_lds_nometa_cleanup();
}
if ( $tutorpress_pmpro_lds_failed ) { exit( 1 ); }
