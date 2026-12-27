<?php
/** WP4 level data: the prices a course level stores, and what the GET, checkout and course page read from it. */
require_once __DIR__ . '/wp4-helpers.php';
global $wpdb, $pmpro_pages; $failed = false; $claim = null; $token = 'tpwp4-' . bin2hex( random_bytes( 8 ) );
$lv = $wpdb->pmpro_membership_levels; $lm = $wpdb->pmpro_membership_levelmeta;
$gr = $wpdb->pmpro_groups; $lg = $wpdb->pmpro_membership_levels_groups;
$read = function ( $sql, ...$a ) use ( $wpdb ) {
	$wpdb->last_error = ''; $got = $wpdb->get_col( $a ? $wpdb->prepare( $sql, ...$a ) : $sql );
	if ( '' !== (string) $wpdb->last_error || ! is_array( $got ) ) { throw new RuntimeException( 'read: ' . $sql ); }
	return $got;
};
$one = fn( ...$a ) => (int) ( $read( ...$a )[0] ?? throw new RuntimeException( 'empty read: ' . $a[0] ) );
try {
	$post_mark = $one( "SELECT COALESCE( MAX( ID ), 0 ) FROM {$wpdb->posts}" );
	$level_mark = $one( "SELECT COALESCE( MAX( id ), 0 ) FROM {$lv}" );
	$group_mark = $one( "SELECT COALESCE( MAX( id ), 0 ) FROM {$gr}" );
	$map_mark = $one( "SELECT COALESCE( MAX( id ), 0 ) FROM {$lg}" );
	// Cleanup deletes by id, so nothing may already refer to an id above these marks.
	$cols = $read( "SELECT CONCAT( COLUMN_NAME, ' ', TABLE_NAME ) FROM information_schema.COLUMNS
		WHERE TABLE_SCHEMA = DATABASE() AND ( COLUMN_NAME IN ( 'post_id', 'post_parent', 'page_id', 'object_id',
		'comment_post_ID', 'course_id', 'membership_id', 'pmpro_membership_level_id' ) OR ( TABLE_NAME LIKE '%pmpro%'
		AND COLUMN_NAME IN ( 'level', 'level_id', 'membership_level_id' ) ) )" ); $hits = $cols ? 0 : 1;
	foreach ( $cols as $c ) {
		list( $col, $t ) = explode( ' ', $c, 2 ); $mark = preg_match( '/level|membership/', $col ) ? $level_mark : $post_mark;
		$hits += $one( 'SELECT COUNT(*) FROM %i WHERE %i > %d', $t, $col, $mark );
	}
	foreach ( array( $wpdb->usermeta, $wpdb->postmeta, $lm ) as $t ) {
		$hits += $one( "SELECT COUNT(*) FROM {$t} WHERE CAST( meta_value AS UNSIGNED ) > %d AND meta_key IN (
			'_tutor_instructor_course_id', '_menu_item_object_id', '_tutor_enrolled_by_order_id',
			'tutorpress_course_id', 'tutorpress_bundle_id' )", $post_mark );
	}
	$hits += $one( "SELECT COUNT(*) FROM {$lg} WHERE `group` > %d", $group_mark );
	$hits += $one( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_tutorpress_pmpro_group_id'
		AND CAST( meta_value AS UNSIGNED ) > %d", $group_mark );
	// A duplicate copies these per-level options from its source's id.
	$hits += $one( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name REGEXP %s
		AND CAST( SUBSTRING_INDEX( option_name, '_', -1 ) AS UNSIGNED ) > %d",
		'^(pmpro_subscription_delay|pmprosed)_[0-9]+$', $level_mark );
	$set = array_merge( array( 0 ), (array) $pmpro_pages, (array) get_option( 'sticky_posts' ) );
	tutorpress_pmpro_lds_assert( 0 === $hits && max( array_map( 'intval', $set ) ) <= $post_mark, 'references' );
	// Registers only rows that carry this run's token and have an id above the marks.
	$own = fn( $sql, $mark ) => array_map( 'intval', $read( $sql, "%{$token}%", $mark ) );
	$claim = fn() => array(
		$GLOBALS['tpwp4']['posts'] = $own( "SELECT ID FROM {$wpdb->posts} WHERE post_title LIKE %s AND ID > %d", $post_mark ),
		$GLOBALS['tpwp4']['levels'] = $own( "SELECT id FROM {$lv} WHERE name LIKE %s AND id > %d", $level_mark ),
		$own( "SELECT id FROM {$gr} WHERE name LIKE %s AND id > %d", $group_mark ),
	);
	// PMPro may insert a level only while a name is expected, and each expected name allows one insert.
	$expect = null;
	add_action( 'pmpro_add_membership_level', function ( $new ) use ( &$expect ) {
		$name = $expect; $expect = null;
		tutorpress_pmpro_lds_assert( null !== $name && $name === $new->name, 'unexpected insert' );
	} );
	$course = wp_insert_post( array( 'post_type' => 'courses', 'post_status' => 'publish', 'post_title' => $token ) );
	$wpdb->insert( $lv, array( 'name' => $token, 'description' => '', 'confirmation' => '', 'allow_signups' => 1 ) );
	$level = (int) $wpdb->insert_id; tpwp4_commit();
	tutorpress_pmpro_lds_assert( array( array( $course ), array( $level ), array() ) === $claim(), 'fixture' );
	tpwp4_page( $level, $course ); update_pmpro_membership_level_meta( $level, 'tutorpress_course_id', $course );
	update_post_meta( $course, '_tutorpress_pmpro_levels', array( $level ) );
	update_post_meta( $course, '_tutor_course_price_type', 'paid' );
	$window = array( '2000-01-01 00:00:00', '2100-01-01 00:00:00' );
	update_pmpro_membership_level_meta( $level, 'tutorpress_sale_price_from', $window[0] );
	update_pmpro_membership_level_meta( $level, 'tutorpress_sale_price_to', $window[1] );
	require_once dirname( __DIR__, 2 ) . '/includes/rest/class-pmpro-subscriptions-controller.php';
	$ctl = new TutorPress_PMPro_Subscriptions_Controller(); $get = new WP_REST_Request( 'GET', '/' );
	$get->set_param( 'course_id', $course ); $engine = \TUTORPRESS_PMPRO\Service_Container::get( 'sale_price_handler' );
	$init = ( new ReflectionClass( '\TUTORPRESS_PMPRO\Init' ) )->newInstanceWithoutConstructor();
	$init->path = dirname( __DIR__, 2 ) . '/'; $sql = "SELECT meta_value FROM {$lm} WHERE pmpro_membership_level_id = %d";
	$rows = fn( $key, $id = null ) => $read( $sql . ' AND meta_key = %s', $id ?? $level, $key );
	$dates = fn() => array( ...$rows( 'tutorpress_sale_price_from' ), ...$rows( 'tutorpress_sale_price_to' ) );
	$rounds = array( 'one_time' => array( 20.0, 8.0 ), 'both' => array( 30.0, 12.0 ) );
	foreach ( $rounds as $option => list( $price, $sale ) ) {
		update_post_meta( $course, 'tutor_course_selling_option', $option );
		update_post_meta( $course, 'tutor_course_price', $price );
		update_post_meta( $course, 'tutor_course_sale_price', $sale );
		update_pmpro_membership_level_meta( $level, 'tutorpress_regular_price', '99' );
		$got = array_map( fn( $key ) => get_post_meta( $course, $key, true ),
			array( 'tutor_course_selling_option', '_tutor_course_price_type', '_tutorpress_pmpro_levels' ) );
		$ok = array( $option, 'paid', array( $level ) ) === $got && $window === $dates();
		tutorpress_pmpro_lds_assert( $ok && array( '99' ) === $rows( 'tutorpress_regular_price' ), 'before ' . $option );
		$init->reconcile_course_levels( $course ); tpwp4_commit();
		$plans = $ctl->get_course_subscriptions( $get )->get_data()['data']['plans'];
		$active = $engine->get_active_price_for_level( $level );
		// The filter changes the object it is given, and pmpro_getLevel returns PMPro's cached one.
		$checkout = apply_filters( 'pmpro_checkout_level', clone pmpro_getLevel( $level ) );
		$got = array(
			'copy' => $rows( 'tutorpress_regular_price' ), 'level' => array( $level ) === array_column( $plans, 'id' ),
			'stored' => (float) $read( "SELECT initial_payment FROM {$lv} WHERE id = %d", $level )[0],
			'window' => $window === $dates(), 'fee' => (float) ( $plans[0]['enrollment_fee'] ?? 0 ),
			'checkout' => (float) $checkout->initial_payment,
			'active' => array( $active['price'], $active['regular_price'], $active['on_sale'] ),
		);
		$want = array( 'copy' => array(), 'level' => true, 'stored' => $price, 'window' => true, 'fee' => $price );
		$want += array( 'checkout' => $sale, 'active' => array( $sale, $price, true ) );
		tutorpress_pmpro_lds_assert( $want === $got, "course-price {$option} " . wp_json_encode( $got ) );
	}
	// Returns the new level's id only when it is the one level this call added to the claim.
	$make = function ( $method, $name, $params ) use ( $ctl, $claim, &$expect ) {
		$before = $claim()[1]; $expect = $name; $req = new WP_REST_Request( 'POST', '/' );
		foreach ( $params as $key => $value ) { $req->set_param( $key, $value ); }
		$res = $ctl->$method( $req ); tpwp4_commit();
		if ( is_wp_error( $res ) ) { tutorpress_pmpro_lds_fail( "dup-price {$method} " . $res->get_error_code() ); }
		$id = (int) ( $res->get_data()['data']['id'] ?? 0 ); $added = array_diff( $claim()[1], $before );
		tutorpress_pmpro_lds_assert( array( $id ) === array_values( $added ), 'dup-price id' ); return $id;
	};
	$values = function ( $id ) use ( $rows, $read, $lv, $ctl, $get, $engine ) {
		$plans = $ctl->get_course_subscriptions( $get )->get_data()['data']['plans'];
		$active = $engine->get_active_price_for_level( $id );
		return array(
			'copy' => $rows( 'tutorpress_regular_price', $id ), 'sale' => $rows( 'tutorpress_sale_price', $id ),
			'stored' => (float) $read( "SELECT initial_payment FROM {$lv} WHERE id = %d", $id )[0],
			'fee' => (float) ( array_column( $plans, 'enrollment_fee', 'id' )[ $id ] ?? 0 ),
			'checkout' => (float) apply_filters( 'pmpro_checkout_level', clone pmpro_getLevel( $id ) )->initial_payment,
			'active' => array( $active['price'], $active['regular_price'], $active['on_sale'] ),
		);
	};
	wp_set_current_user( 1 );
	$plan = $make( 'create_subscription_plan', "{$token} Plan", array( 'plan_name' => "{$token} Plan",
		'course_id' => $course, 'enrollment_fee' => 99, 'sale_price' => 50, 'recurring_price' => 5,
		'recurring_value' => 1, 'recurring_interval' => 'month' ) );
	\TUTORPRESS_PMPRO\PMPro_Level_Writer::update( $plan, array( 'initial_payment' => 20.0 ) );
	$source = $values( $plan ); $want = array( 'copy' => array(), 'sale' => array( '50' ), 'stored' => 20.0 );
	$want += array( 'fee' => 20.0, 'checkout' => 20.0, 'active' => array( 20.0, null, false ) );
	tutorpress_pmpro_lds_assert( $want === $source, 'dup-price source ' . wp_json_encode( $source ) );
	update_pmpro_membership_level_meta( $plan, 'tutorpress_regular_price', '99' );
	tutorpress_pmpro_lds_assert( array( '99' ) === $rows( 'tutorpress_regular_price', $plan ), 'dup-price seed' );
	$ids = array( 'id' => $plan, 'course_id' => $course );
	$got = $values( $make( 'duplicate_subscription_plan', "{$token} Plan (Copy)", $ids ) );
	tutorpress_pmpro_lds_assert( $source === $got, 'dup-price ' . wp_json_encode( $got ) );
	$before = $claim(); $new = fn( $i ) => array_values( array_diff( $claim()[ $i ], $before[ $i ] ) );
	$post = array( 'post_type' => 'course-bundle', 'post_status' => 'publish', 'post_title' => $token );
	$bundle = wp_insert_post( $post );
	$wpdb->insert( $lv, array( 'name' => $token, 'description' => '', 'confirmation' => '', 'allow_signups' => 1 ) );
	$sold = (int) $wpdb->insert_id; tpwp4_commit(); $got = array( $new( 0 ), $new( 1 ), $new( 2 ) );
	tutorpress_pmpro_lds_assert( array( array( $bundle ), array( $sold ), array() ) === $got, 'bundle rows' );
	update_pmpro_membership_level_meta( $sold, 'tutorpress_bundle_id', $bundle );
	update_post_meta( $bundle, '_tutorpress_pmpro_levels', array( $sold ) );
	update_post_meta( $bundle, '_tutor_course_price_type', 'paid' );
	update_post_meta( $bundle, 'bundle-course-ids', (string) $course );
	// Reconcile prices the level only when it is in the bundle's own group.
	$made = \TUTORPRESS_PMPRO\Init::add_level_to_course_group( $bundle, $sold, 'course-bundle' ); tpwp4_commit();
	$gid = (int) get_post_meta( $bundle, '_tutorpress_pmpro_group_id', true );
	$maps = $read( "SELECT CONCAT( `group`, ':', id > %d ) FROM {$lg} WHERE level = %d", $map_mark, $sold );
	$kind = \TUTORPRESS_PMPRO\PMPro_Level_Deletion_Guard::classify_relationship( $sold, $bundle, 'course-bundle' );
	$ok = true === $made && array( $gid ) === $new( 2 ) && array( "{$gid}:1" ) === $maps && 'allowed' === $kind;
	tutorpress_pmpro_lds_assert( $ok, 'bundle group ' . $kind );
	$ask = new WP_REST_Request( 'GET', '/' ); $ask->set_param( 'bundle_id', $bundle );
	$offer = function ( $id ) use ( $ctl, $ask ) {
		$plans = array_column( $ctl->get_bundle_subscriptions( $ask )->get_data()['data']['plans'], null, 'id' );
		tutorpress_pmpro_lds_assert( isset( $plans[ $id ] ), 'bundle GET level ' . $id );
		return array( 'fee' => $plans[ $id ]['enrollment_fee'], 'sale_price' => $plans[ $id ]['sale_price'] );
	};
	$prices = fn() => array_diff_key( $values( $sold ), array( 'fee' => 0, 'sale' => 0 ) ) + $offer( $sold );
	$retired = array( 'tutorpress_bundle_price', 'tutorpress_bundle_total_value', 'tutorpress_sale_price' );
	$copies = fn() => array_merge( ...array_map( fn( $key ) => $rows( $key, $sold ), $retired ) );
	$got = $left = array();
	foreach ( array( 'one_time' => 12.0, 'both' => 14.0 ) as $option => $price ) {
		// The save must replace the first two and delete the retired copies.
		\TUTORPRESS_PMPRO\PMPro_Level_Writer::update( $sold, array( 'initial_payment' => 1.0 ) );
		update_pmpro_membership_level_meta( $sold, 'tutorpress_regular_price', '99' );
		foreach ( $retired as $key ) { update_pmpro_membership_level_meta( $sold, $key, '5' ); }
		$seed = $values( $sold );
		$ok = array( 1.0, array( '99' ), array( '5', '5', '5' ) ) === array( $seed['stored'], $seed['copy'], $copies() );
		tutorpress_pmpro_lds_assert( $ok, 'bundle-price seed ' . $option );
		update_post_meta( $bundle, 'tutor_course_selling_option', $option );
		update_post_meta( $bundle, 'tutor_course_price', $price );
		$init->reconcile_bundle_levels( $bundle ); tpwp4_commit(); $got[] = $prices(); $left[ $option ] = $copies();
	}
	$ok = array( 'one_time' => array(), 'both' => array() ) === $left;
	tutorpress_pmpro_lds_assert( $ok, 'bundle-price copies ' . wp_json_encode( $left ) );
	foreach ( array( 10.0, 40.0 ) as $price ) {
		\TUTORPRESS_PMPRO\PMPro_Level_Writer::update( $sold, array( 'initial_payment' => $price ) ); $got[] = $prices();
	}
	$row = fn( $paid, $regular, $fee, $sale ) => array( 'copy' => array( '30' ), 'stored' => $paid, 'checkout' => $paid,
		'active' => array( $paid, $regular, null !== $regular ), 'fee' => $fee, 'sale_price' => $sale );
	$want = array( $row( 12.0, 30.0, 30.0, '12' ), $row( 14.0, 30.0, 30.0, '14' ),
		$row( 10.0, 30.0, 30.0, '10' ), $row( 40.0, null, 40.0, null ) );
	tutorpress_pmpro_lds_assert( $want === $got, 'bundle-price ' . wp_json_encode( $got ) );
	$recur = $make( 'create_subscription_plan', "{$token} Bundle plan", array( 'plan_name' => "{$token} Bundle plan",
		'object_id' => $bundle, 'enrollment_fee' => 99, 'sale_price' => 50, 'recurring_price' => 5,
		'recurring_value' => 1, 'recurring_interval' => 'month' ) );
	$got = array_diff_key( $values( $recur ), array( 'fee' => 0 ) ) + $offer( $recur );
	$want = array( 'copy' => array(), 'sale' => array( '50' ), 'stored' => 99.0, 'checkout' => 50.0,
		'active' => array( 50.0, 99.0, true ), 'fee' => 99.0, 'sale_price' => '50' );
	tutorpress_pmpro_lds_assert( $want === $got, 'bundle-recur ' . wp_json_encode( $got ) );
	$fields = array( 'sale_price', 'sale_price_from', 'sale_price_to' ); $name = "{$token} Sale plan";
	$first = array( 30, '2000-01-01 00:00:00', '2100-01-01 00:00:00' );
	$next = array( 45, '2001-01-01 00:00:00', '2099-01-01 00:00:00' );
	$plan = $make( 'create_subscription_plan', $name, array( 'plan_name' => $name, 'course_id' => $course,
		'enrollment_fee' => 60, 'recurring_price' => 5, 'recurring_value' => 1, 'recurring_interval' => 'month' )
		+ array_combine( $fields, $first ) );
	$copy = $make( 'duplicate_subscription_plan', "{$name} (Copy)", array( 'id' => $plan, 'course_id' => $course ) );
	$offers = function () use ( $ctl, $get, $engine, $fields, $plan, $copy ) {
		$plans = array_column( $ctl->get_course_subscriptions( $get )->get_data()['data']['plans'], null, 'id' );
		tutorpress_pmpro_lds_assert( isset( $plans[ $plan ], $plans[ $copy ] ), 'recur-sale GET' );
		return array_map( fn( $id ) => array( ...array_map( fn( $key ) => $plans[ $id ][ $key ], $fields ),
			$engine->get_active_price_for_level( $id )['price'] ), array( $plan, $copy ) );
	};
	$got = array( $offers() );
	foreach ( array( $next, array( null, null, null ) ) as $sent ) {
		$req = new WP_REST_Request( 'POST', '/' ); $sent = array_combine( $fields, $sent );
		$sent += array( 'id' => $plan, 'course_id' => $course, 'enrollment_fee' => 60 );
		foreach ( $sent as $key => $value ) { $req->set_param( $key, $value ); }
		$ctl->update_subscription_plan( $req ); tpwp4_commit(); $got[] = $offers();
	}
	// The copy keeps the sale it was made with.
	$kept = array( '30', '2000-01-01 00:00:00', '2100-01-01 00:00:00', 30.0 );
	$want = array( array( $kept, $kept ),
		array( array( '45', '2001-01-01 00:00:00', '2099-01-01 00:00:00', 45.0 ), $kept ),
		array( array( null, null, null, 60.0 ), $kept ) );
	tutorpress_pmpro_lds_assert( $want === $got, 'recur-sale ' . wp_json_encode( $got ) );
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	tutorpress_pmpro_lds_pass( 'wp4-data' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally {
	try {
		list( $posts, $levels, $groups ) = $claim ? $claim() : array( array(), array(), array() ); tpwp4_commit();
		foreach ( $levels as $lid ) {
			foreach ( $posts as $pid ) { $GLOBALS['tpwp4']['pages'][] = array( $lid, $pid ); }
		}
		foreach ( $groups as $gid ) {
			// PMPro deletes a group when it can't read its levels, so the count comes first. One failure doesn't stop the rest.
			try {
				foreach ( $levels as $lid ) {
					$sql = $wpdb->prepare( "DELETE FROM {$lg} WHERE level = %d AND `group` = %d AND id > %d", $lid, $gid, $map_mark );
					if ( false === $wpdb->query( $sql ) ) { throw new RuntimeException( "group {$gid} mapping not deleted" ); }
				}
				$left = $one( "SELECT COUNT(*) FROM {$lg} WHERE `group` = %d", $gid );
				$gone = 0 === $left && pmpro_delete_level_group( $gid );
				if ( ! $gone ) { throw new RuntimeException( "group {$gid} kept, levels left: {$left}" ); }
			} catch ( Throwable $ex ) { fwrite( STDERR, 'cleanup: ' . $ex->getMessage() . "\n" ); $failed = true; }
		}
	}
	catch ( Throwable $ex ) { fwrite( STDERR, 'cleanup: ' . $ex->getMessage() . "\n" ); $failed = true; }
	tpwp4_cleanup();
}
if ( $failed ) { exit( 1 ); }
