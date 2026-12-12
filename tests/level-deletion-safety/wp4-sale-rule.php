<?php
require_once __DIR__ . '/bootstrap.php';
$base = 980000000 + (int) getmypid();
$course = $base + 1; $on = $base + 2; $pause = $base + 3; $link = $base + 4;
$failed = false; $posts = array( $course ); $levels = array( $on, $pause, $link );
try {
	tutorpress_pmpro_lds_require_local_site(); tutorpress_pmpro_lds_unhook_p20_shutdown(); global $wpdb;
	$ok = function ( $why ) use ( $wpdb ) { if ( '' !== (string) $wpdb->last_error ) { throw new Exception( $why ); } };
	$post = function ( $id, $type, $status ) use ( $wpdb, $ok ) {
		$row = array( 'import_id' => $id, 'post_type' => $type, 'post_status' => $status, 'post_title' => 'tpwp4s-' . $id );
		$made = (int) wp_insert_post( $row ); $ok( 'post ' . $id ); if ($id!==$made) { throw new Exception( 'post ' . $id ); }
		if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	};
	$level = function ( $id, $signups, $billing, $pay ) use ( $wpdb, $ok ) {
		$row = array( 'id' => $id, 'name' => 'tpwp4s-' . $id, 'description' => '', 'confirmation' => '' );
		$row['initial_payment'] = $pay; $row['billing_amount'] = $billing; $row['cycle_number'] = 0; $row['cycle_period']='';
		$row['billing_limit'] = 0; $row['trial_amount'] = 0; $row['trial_limit'] = 0; $row['allow_signups'] = $signups;
		$wpdb->insert( $wpdb->pmpro_membership_levels, $row ); $ok( 'level ' . $id );
	};
	$post( $course, 'courses', 'draft' );
	update_post_meta( $course, 'tutor_course_selling_option', 'subscription' ); $ok( 'selling' );
	update_post_meta( $course, '_tutor_course_price_type', 'paid' ); $ok( 'price-type' );
	$level( $on, 1, 1, 0 ); $level( $pause, 0, 1, 0 ); $level( $link, 1, 1, 0 );
	foreach ( array( $on, $pause ) as $id ) {
		update_pmpro_membership_level_meta( $id, 'tutorpress_course_id', $course ); $ok( 'rev ' . $id );
	}
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $link, 'page_id' => $course ) ); $ok('page');
	$init = null;
	$hooks = (array) ( $GLOBALS['wp_filter']['transition_post_status']->callbacks[20] ?? array() );
	foreach ( $hooks as $hook ) {
		$fn = $hook['function'] ?? null;
		if ( is_array( $fn ) && $fn[0] instanceof \TUTORPRESS_PMPRO\Init ) { $init = $fn[0]; }
	}
	tutorpress_pmpro_lds_assert( $init instanceof \TUTORPRESS_PMPRO\Init, 'init' );
	$arm = function ( $id ) use ( $init ) {
		$prop = new ReflectionProperty( $init, 'reconcile_scheduled' ); $prop->setAccessible( true );
		$have = $prop->getValue( $init ); $have[ $id ] = true; $prop->setValue( $init, $have );
	};
	$sign = function ( $id ) use ( $wpdb ) {
		$sql = "SELECT allow_signups FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $id ) );
	};
	$mark = function ( $id ) {
		return (string) \TUTORPRESS_PMPRO\PMPro_Level_Sale_Rule::get_marker( $id );
	};
	$state = function ( $id ) use ( $wpdb ) {
		$sql = "SELECT * FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
		$row = $wpdb->get_row( $wpdb->prepare( $sql, $id ), ARRAY_A );
		$msql = "SELECT meta_key, meta_value FROM {$wpdb->pmpro_membership_levelmeta}";
		$msql .= " WHERE pmpro_membership_level_id = %d ORDER BY meta_key";
		$meta = $wpdb->get_results( $wpdb->prepare( $msql, $id ), ARRAY_A );
		return array( $row, $meta );
	};
	$before = $state( $link );
	$arm( $course );
	wp_update_post( array( 'ID' => $course, 'post_status' => 'publish' ) );
	tutorpress_pmpro_lds_assert( 1 === $sign( $on ) && '' === $mark( $on ), 'seed-on' );
	tutorpress_pmpro_lds_assert( 0 === $sign( $pause ) && '' === $mark( $pause ), 'seed-pause' );
	wp_update_post( array( 'ID' => $course, 'post_status' => 'draft' ) );
	tutorpress_pmpro_lds_assert( 0 === $sign( $on ) && 'unpublish' === $mark( $on ), 'unpub' );
	tutorpress_pmpro_lds_assert( 0 === $sign( $pause ) && '' === $mark( $pause ), 'unpub' );
	tutorpress_pmpro_lds_assert( $before === $state( $link ), 'unpub' );
	wp_update_post( array( 'ID' => $course, 'post_status' => 'publish' ) );
	tutorpress_pmpro_lds_assert( 1 === $sign( $on ) && '' === $mark( $on ), 'pub' );
	tutorpress_pmpro_lds_assert( 0 === $sign( $pause ) && '' === $mark( $pause ), 'pub' );
	tutorpress_pmpro_lds_assert( $before === $state( $link ), 'pub' );
	tutorpress_pmpro_lds_pass( 'status' );
	$price = $base + 5; $paid = $base + 6; $posts[] = $price; $levels[] = $paid;
	$post( $price, 'courses', 'draft' );
	update_post_meta( $price, 'tutor_course_selling_option', 'one_time' ); $ok( 'opt' );
	update_post_meta( $price, '_tutor_course_price_type', 'paid' ); $ok( 'ptype' );
	update_post_meta( $price, 'tutor_course_price', '1' ); $ok( 'pmeta' );
	$level( $paid, 1, 0, 1 );
	update_pmpro_membership_level_meta( $paid, 'tutorpress_course_id', $price ); $ok( 'rev' );
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $paid, 'page_id' => $price ) ); $ok( 'page' );
	$pay = function ( $id ) use ( $wpdb ) {
		$sql = "SELECT initial_payment FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
		return (float) $wpdb->get_var( $wpdb->prepare( $sql, $id ) );
	};
	$save = function ( $amount ) use ( $price, $init, $paid, $pay, $ok ) {
		if ( (float) $amount === $pay( $paid ) ) { throw new Exception( 'same-price' ); }
		update_post_meta( $price, 'tutor_course_price', (string) $amount ); $ok( 'save' );
		delete_transient( 'tp_pmpro_lock_' . $price );
		$init->reconcile_course_levels( $price );
	};
	$seed = function ( $signups, $marker ) use ( $paid ) {
		$rule = '\\TUTORPRESS_PMPRO\\PMPro_Level_Sale_Rule';
		$wrote = $rule::set_signups( $paid, $signups );
		$marked = ( '' === $marker ) ? true : $rule::set_marker( $paid, $marker );
		if ( ! $wrote || ! $marked ) { throw new Exception( 'seed' ); }
	};
	$save( 12 );
	tutorpress_pmpro_lds_assert( 12.0 === $pay( $paid ) && 1 === $sign( $paid ) && '' === $mark( $paid ), 'price-on' );
	$seed( 0, '' );
	$save( 13 );
	tutorpress_pmpro_lds_assert( 13.0 === $pay( $paid ) && 0 === $sign( $paid ) && '' === $mark( $paid ), 'price-pause' );
	$seed( 1, 'retire' );
	$save( 14 );
	$on_price = ( 14.0 === $pay( $paid ) && 1 === $sign( $paid ) && 'retire' === $mark( $paid ) );
	tutorpress_pmpro_lds_assert( $on_price, 'retire-on-price' );
	$arm( $base + 5 );
	wp_update_post( array( 'ID' => $price, 'post_status' => 'publish' ) );
	wp_update_post( array( 'ID' => $price, 'post_status' => 'draft' ) );
	tutorpress_pmpro_lds_assert( 0 === $sign( $paid ) && 'unpublish' === $mark( $paid ), 'retire-on-unpub' );
	wp_update_post( array( 'ID' => $price, 'post_status' => 'publish' ) );
	tutorpress_pmpro_lds_assert( 1 === $sign( $paid ) && '' === $mark( $paid ), 'retire-on-pub' );
	tutorpress_pmpro_lds_pass( 'price' );
	$seed( 0, 'retire' );
	$save( 15 );
	$off_price = ( 15.0 === $pay( $paid ) && 0 === $sign( $paid ) && 'retire' === $mark( $paid ) );
	tutorpress_pmpro_lds_assert( $off_price, 'retire-off-price' );
	wp_update_post( array( 'ID' => $price, 'post_status' => 'draft' ) );
	tutorpress_pmpro_lds_assert( 0 === $sign( $paid ) && 'retire' === $mark( $paid ), 'retire-off-unpub' );
	wp_update_post( array( 'ID' => $price, 'post_status' => 'publish' ) );
	tutorpress_pmpro_lds_assert( 0 === $sign( $paid ) && 'retire' === $mark( $paid ), 'retire-off-pub' );
	tutorpress_pmpro_lds_pass( 'retire-off' );
	wp_update_post( array( 'ID' => $course, 'post_status' => 'draft' ) );
	update_post_meta( $course, 'tutor_course_selling_option', 'one_time' ); $ok( 'opt-course' );
	wp_update_post( array( 'ID' => $course, 'post_status' => 'publish' ) );
	tutorpress_pmpro_lds_assert( 0 === $sign( $on ) && 'unpublish' === $mark( $on ), 'unoffered' );
	$bundle = $base + 7; $blevel = $base + 8; $posts[] = $bundle; $levels[] = $blevel;
	$post( $bundle, 'course-bundle', 'draft' );
	update_post_meta( $bundle, 'tutor_course_selling_option', 'subscription' ); $ok( 'opt-bundle' );
	update_post_meta( $bundle, '_tutor_course_price_type', 'paid' ); $ok( 'ptype-bundle' );
	$level( $blevel, 0, 1, 0 );
	update_pmpro_membership_level_meta( $blevel, 'tutorpress_bundle_id', $bundle ); $ok( 'brev' );
	if ( ! \TUTORPRESS_PMPRO\PMPro_Level_Sale_Rule::set_marker( $blevel, 'unpublish' ) ) {
		throw new Exception( 'seed' );
	}
	$arm( $base + 7 );
	wp_update_post( array( 'ID' => $bundle, 'post_status' => 'publish' ) );
	tutorpress_pmpro_lds_assert( 1 === $sign( $blevel ) && '' === $mark( $blevel ), 'bundle-pub' );
	wp_update_post( array( 'ID' => $bundle, 'post_status' => 'draft' ) );
	tutorpress_pmpro_lds_assert( 0 === $sign( $blevel ) && 'unpublish' === $mark( $blevel ), 'bundle-unpub' );
	tutorpress_pmpro_lds_pass( 'bundle' );
	wp_set_current_user( 1 );
	require_once dirname( __DIR__, 2 ) . '/includes/rest/class-pmpro-subscriptions-controller.php';
	$pub = $base + 9; $draftc = $base + 10; $posts[] = $pub; $posts[] = $draftc;
	$arm( $base + 9 );
	$post( $pub, 'courses', 'publish' );
	update_post_meta( $pub, 'tutor_course_selling_option', 'one_time' ); $ok( 'opt-pub' );
	update_post_meta( $pub, '_tutor_course_price_type', 'paid' ); $ok( 'ptype-pub' );
	$post( $draftc, 'courses', 'draft' );
	update_post_meta( $draftc, 'tutor_course_selling_option', 'subscription' ); $ok( 'opt-draft' );
	update_post_meta( $draftc, '_tutor_course_price_type', 'paid' ); $ok( 'ptype-draft' );
	$ctl = new TutorPress_PMPro_Subscriptions_Controller();
	$ask = function ( $oid ) {
		$r = new WP_REST_Request( 'POST', '/tutorpress/v1/subscriptions' );
		$r->set_param( 'object_id', $oid );
		$r->set_param( 'plan_name', 'tpwp4s-' . $oid );
		$r->set_param( 'regular_price', 1 );
		$r->set_param( 'payment_type', 'recurring' );
		$r->set_param( 'recurring_value', 1 );
		$r->set_param( 'recurring_interval', 'month' );
		return $r;
	};
	$cid = function ( $res ) {
		$d = ( $res instanceof WP_Error ) ? array() : $res->get_data();
		return (int) ( is_array( $d ) ? ( $d['data']['id'] ?? 0 ) : 0 );
	};
	$txn = function () use ( $wpdb ) {
		if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	};
	$made = $cid( $ctl->create_subscription_plan( $ask( $pub ) ) ); $levels[] = $made; $txn();
	tutorpress_pmpro_lds_assert( $made > 0 && 0 === $sign( $made ) && 'create' === $mark( $made ), 'create' );
	$made = $cid( $ctl->create_subscription_plan( $ask( $draftc ) ) ); $levels[] = $made; $txn();
	tutorpress_pmpro_lds_assert( $made > 0 && 0 === $sign( $made ) && 'unpublish' === $mark( $made ), 'draft-create' );
	tutorpress_pmpro_lds_pass( 'create' );
} catch ( Throwable $e ) { fwrite( STDERR, $e->getMessage() . "\n" ); $failed = true; } finally {
	global $wpdb;
	foreach ( $posts as $post_id ) {
		$gid = (int) get_post_meta( $post_id, '_tutorpress_pmpro_group_id', true );
		if ( $gid > 0 ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels_groups} WHERE `group` = %d", $gid ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_groups} WHERE id = %d", $gid ) );
		}
		delete_transient( 'tp_pmpro_lock_' . $post_id ); delete_transient( 'tp_pmpro_lock_bundle_' . $post_id );
		$sql = "SELECT pmpro_membership_level_id FROM {$wpdb->pmpro_membership_levelmeta}";
		$sql .= " WHERE meta_key = %s AND meta_value = %s";
		$rev = $wpdb->get_col( $wpdb->prepare( $sql, 'tutorpress_course_id', (string) $post_id ) );
		foreach ( (array) $rev as $found ) { if ( ! in_array( (int) $found, $levels, true ) ) { $levels[] = (int) $found; } }
		$rev = $wpdb->get_col( $wpdb->prepare( $sql, 'tutorpress_bundle_id', (string) $post_id ) );
		foreach ( (array) $rev as $found ) { if ( ! in_array( (int) $found, $levels, true ) ) { $levels[] = (int) $found; } }
	}
	foreach ( $levels as $id ) {
		if ( $id <= 0 ) { continue; }
		$m = "DELETE FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d";
		$wpdb->query( $wpdb->prepare( $m, $id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d", $id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels_groups} WHERE level = %d", $id ) );
		unset( $GLOBALS['pmpro_levels'][ $id ] );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $id ) );
	}
	foreach ( $posts as $post_id ) { wp_delete_post( (int) $post_id, true ); }
	if ( '' !== (string) $wpdb->last_error ) { $failed = true; }
}
if ( $failed ) { exit( 1 ); }
