<?php
require_once __DIR__ . '/bootstrap.php';
$base = 980000000 + (int) getmypid(); $c = $base + 1; $lv = $base + 2; $c2 = $base + 3; $lv2 = $base + 4; $b = $base + 5; $gid = $base + 6; $blv = $base + 7; $bc = $base + 8; $b2 = $base + 9; $tutorpress_pmpro_lds_failed = false;
$tutorpress_pmpro_lds_pricing_cleanup = function () use ( &$tutorpress_pmpro_lds_failed, $c, $c2, $lv, $lv2, $b, $gid, $blv, $b2 ) {
	global $wpdb; delete_transient( 'tp_pmpro_lock_' . $c ); delete_transient( 'tp_pmpro_lock_' . $c2 ); delete_transient( 'tp_pmpro_lock_bundle_' . $b ); delete_transient( 'tp_pmpro_lock_bundle_' . $b2 );
	$nlv = (int) ( array_map( 'intval', (array) get_post_meta( $b2, '_tutorpress_pmpro_levels', true ) )[0] ?? 0 ); if ( $nlv <= 0 ) { $nlv = $blv; }
	$bg = (int) get_post_meta( $b, '_tutorpress_pmpro_group_id', true ); $bg2 = (int) get_post_meta( $b2, '_tutorpress_pmpro_group_id', true ); if ( $bg <= 0 ) { $bg = $gid; } if ( $bg2 <= 0 ) { $bg2 = $gid; }
	$gids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT `group` FROM {$wpdb->pmpro_membership_levels_groups} WHERE `level` IN ( %d, %d )", $lv, $lv2 ) ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_users} WHERE membership_id IN ( %d, %d, %d, %d )", $lv, $lv2, $blv, $nlv ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id IN ( %d, %d, %d, %d )", $lv, $lv2, $blv, $nlv ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id IN ( %d, %d, %d, %d )", $lv, $lv2, $blv, $nlv ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels_groups} WHERE `level` IN ( %d, %d, %d, %d ) OR `group` IN ( %d, %d, %d )", $lv, $lv2, $blv, $nlv, $gid, $bg, $bg2 ) ); foreach ( array_merge( $gids, array( $gid, $bg, $bg2 ) ) as $g ) { if ( $g > 0 ) { $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_groups} WHERE id = %d", $g ) ); } } $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels} WHERE id IN ( %d, %d, %d, %d )", $lv, $lv2, $blv, $nlv ) ); tutorpress_pmpro_lds_cleanup();
	if ( '' !== (string) $wpdb->last_error ) { $tutorpress_pmpro_lds_failed = true; }
};
try {
	tutorpress_pmpro_lds_require_local_site(); tutorpress_pmpro_lds_unhook_p20_shutdown(); $i = ( new ReflectionClass( '\\TUTORPRESS_PMPRO\\Init' ) )->newInstanceWithoutConstructor(); $inv = function( $n, ...$a ) use ( $i ) { $m = new ReflectionMethod( $i, $n ); $m->setAccessible( true ); return $m->invoke( $i, ...$a ); }; global $wpdb;
	tutorpress_pmpro_lds_assert( $c === (int) wp_insert_post( array( 'import_id' => $c, 'post_type' => 'courses', 'post_status' => 'publish', 'post_title' => 'tpwp1a-' . $c ) ), 'post' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $c; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $lv, 'name' => 'tpwp1a-' . $lv, 'description' => '', 'confirmation' => '', 'initial_payment' => 5, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); foreach ( array( array( 'tutorpress_managed', '1' ), array( 'tutorpress_course_id', (string) $c ), array( 'tutorpress_regular_price', '5' ) ) as $m ) { $wpdb->insert( $wpdb->pmpro_membership_levelmeta, array( 'pmpro_membership_level_id' => $lv, 'meta_key' => $m[0], 'meta_value' => $m[1] ) ); } $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $lv, 'page_id' => $c ) ); update_post_meta( $c, '_tutorpress_pmpro_levels', array( $lv ) ); update_post_meta( $c, 'tutor_course_selling_option', 'one_time' ); update_post_meta( $c, '_tutor_course_price_type', 'paid' );
	$snap_meta = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d AND meta_key NOT IN ( 'tutorpress_regular_price', 'tutorpress_sale_price' ) ORDER BY meta_id ASC", $lv ), ARRAY_A ); $snap_pages = $wpdb->get_col( $wpdb->prepare( "SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d ORDER BY page_id ASC", $lv ) ); $snap_groups = $wpdb->get_col( $wpdb->prepare( "SELECT `group` FROM {$wpdb->pmpro_membership_levels_groups} WHERE `level` = %d ORDER BY `group` ASC", $lv ) ); $snap_gid = get_post_meta( $c, '_tutorpress_pmpro_group_id', true );
	$pay = function( $id ) use ( $wpdb ) { return (float) $wpdb->get_var( $wpdb->prepare( "SELECT initial_payment FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $id ) ); }; $reg = function( $id ) { return (float) get_pmpro_membership_level_meta( $id, 'tutorpress_regular_price', true ); };
	update_post_meta( $c, 'tutor_course_price', 12 ); $i->reconcile_course_levels( $c );
	tutorpress_pmpro_lds_assert( 12.0 === $pay( $lv ) && 12.0 === $reg( $lv ), 'no-members-auto' );
	update_post_meta( $c, 'tutor_course_price', 13 ); $i->reconcile_course_levels( $c ); delete_transient( 'tp_pmpro_lock_' . $c ); tutorpress_pmpro_lds_assert( 13.0 === $pay( $lv ) && 13.0 === $reg( $lv ), 'no-members-reconcile' );
	$wpdb->insert( $wpdb->pmpro_memberships_users, array( 'user_id' => 0, 'membership_id' => $lv, 'status' => 'active', 'code_id' => 0, 'initial_payment' => 5, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'startdate' => '2000-01-01 00:00:00' ) );
	update_post_meta( $c, 'tutor_course_price', 14 ); $i->reconcile_course_levels( $c );
	tutorpress_pmpro_lds_assert( 14.0 === $pay( $lv ) && 14.0 === $reg( $lv ), 'member-auto' );
	update_post_meta( $c, 'tutor_course_price', 15 ); $i->reconcile_course_levels( $c ); delete_transient( 'tp_pmpro_lock_' . $c ); tutorpress_pmpro_lds_assert( 15.0 === $pay( $lv ) && 15.0 === $reg( $lv ) && 'active' === (string) $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$wpdb->pmpro_memberships_users} WHERE membership_id = %d", $lv ) ) && 5.0 === (float) $wpdb->get_var( $wpdb->prepare( "SELECT initial_payment FROM {$wpdb->pmpro_memberships_users} WHERE membership_id = %d", $lv ) ), 'member-reconcile' );
	tutorpress_pmpro_lds_assert( $snap_meta === $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d AND meta_key NOT IN ( 'tutorpress_regular_price', 'tutorpress_sale_price' ) ORDER BY meta_id ASC", $lv ), ARRAY_A ) && $snap_pages === $wpdb->get_col( $wpdb->prepare( "SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d ORDER BY page_id ASC", $lv ) ) && array() === array_map( 'intval', (array) $snap_groups ) && $snap_groups === $wpdb->get_col( $wpdb->prepare( "SELECT `group` FROM {$wpdb->pmpro_membership_levels_groups} WHERE `level` = %d ORDER BY `group` ASC", $lv ) ) && '' === (string) $snap_gid && (string) $snap_gid === (string) get_post_meta( $c, '_tutorpress_pmpro_group_id', true ), 'no-markers' );
	update_post_meta( $c, 'tutor_course_price', 0 ); $i->reconcile_course_levels( $c );
	delete_transient( 'tp_pmpro_lock_' . $c );
	tutorpress_pmpro_lds_assert( 15.0 === $pay( $lv ) && 15.0 === $reg( $lv ), 'price-zero' );
	tutorpress_pmpro_lds_assert( $c2 === (int) wp_insert_post( array( 'import_id' => $c2, 'post_type' => 'courses', 'post_status' => 'publish', 'post_title' => 'tpwp1a-admin-' . $c2 ) ), 'post-admin' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $c2; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $lv2, 'name' => 'tpwp1a-admin-' . $lv2, 'description' => '', 'confirmation' => '', 'initial_payment' => 7, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); $wpdb->insert( $wpdb->pmpro_membership_levelmeta, array( 'pmpro_membership_level_id' => $lv2, 'meta_key' => 'tpwp1a_admin_note', 'meta_value' => '1' ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $lv2, 'page_id' => $c2 ) ); update_post_meta( $c2, '_tutorpress_pmpro_levels', array( $lv2 ) ); update_post_meta( $c2, 'tutor_course_selling_option', 'one_time' ); update_post_meta( $c2, '_tutor_course_price_type', 'paid' ); update_post_meta( $c2, 'tutor_course_price', 20 );
	$i->reconcile_course_levels( $c2 ); delete_transient( 'tp_pmpro_lock_' . $c2 );
	tutorpress_pmpro_lds_assert(
		7.0 === $pay( $lv2 )
		&& array( array( 'meta_key' => 'tpwp1a_admin_note', 'meta_value' => '1' ) ) === $wpdb->get_results( $wpdb->prepare(
			"SELECT meta_key, meta_value FROM {$wpdb->pmpro_membership_levelmeta} "
			. "WHERE pmpro_membership_level_id = %d ORDER BY meta_id ASC",
			$lv2
		), ARRAY_A )
		&& array( (int) $c2 ) === array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare(
			"SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d ORDER BY page_id ASC",
			$lv2
		) ) )
		&& array() === array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare(
			"SELECT `group` FROM {$wpdb->pmpro_membership_levels_groups} WHERE `level` = %d", $lv2
		) ) )
		&& '' === (string) get_post_meta( $c2, '_tutorpress_pmpro_group_id', true )
		&& array( (int) $lv2 ) === array_map( 'intval', (array) get_post_meta( $c2, '_tutorpress_pmpro_levels', true ) ),
		'unowned'
	);
	tutorpress_pmpro_lds_pass( 'WP1a-course' );
	tutorpress_pmpro_lds_assert( $b === (int) wp_insert_post( array( 'import_id' => $b, 'post_type' => 'course-bundle', 'post_status' => 'publish', 'post_title' => 'tpwp1a-b-' . $b ) ), 'b-post' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $b; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	tutorpress_pmpro_lds_assert( $bc === (int) wp_insert_post( array( 'import_id' => $bc, 'post_type' => 'courses', 'post_status' => 'publish', 'post_title' => 'tpwp1a-bc-' . $bc ) ), 'bc-post' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $bc; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	update_post_meta( $bc, '_tutor_course_price_type', 'paid' ); update_post_meta( $bc, 'tutor_course_price', 30 );
	$wpdb->insert( $wpdb->pmpro_groups, array( 'id' => $gid, 'name' => 'tpwp1a-' . $gid ) ); update_post_meta( $b, '_tutorpress_pmpro_group_id', $gid );
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $blv, 'name' => 'tpwp1a-' . $blv, 'description' => '', 'confirmation' => '', 'initial_payment' => 1, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); foreach ( array( array( 'tutorpress_managed', '1' ), array( 'tutorpress_bundle_id', (string) $b ), array( 'tutorpress_regular_price', '1' ) ) as $m ) { $wpdb->insert( $wpdb->pmpro_membership_levelmeta, array( 'pmpro_membership_level_id' => $blv, 'meta_key' => $m[0], 'meta_value' => $m[1] ) ); } $wpdb->insert( $wpdb->pmpro_membership_levels_groups, array( 'group' => $gid, 'level' => $blv ) );
	update_post_meta( $b, '_tutorpress_pmpro_levels', array( $blv ) ); update_post_meta( $b, 'tutor_course_selling_option', 'one_time' ); update_post_meta( $b, '_tutor_course_price_type', 'paid' ); update_post_meta( $b, 'tutor_course_sale_price', '7.77' ); update_post_meta( $b, 'bundle-course-ids', (string) $bc );
	$bsnap_meta = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d AND meta_key NOT IN ( 'tutorpress_bundle_price', 'tutorpress_bundle_total_value', 'tutorpress_regular_price', 'tutorpress_sale_price' ) ORDER BY meta_id ASC", $blv ), ARRAY_A ); $bsnap_pages = $wpdb->get_col( $wpdb->prepare( "SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d ORDER BY page_id ASC", $blv ) ); $bsnap_groups = $wpdb->get_col( $wpdb->prepare( "SELECT `group` FROM {$wpdb->pmpro_membership_levels_groups} WHERE `level` = %d ORDER BY `group` ASC", $blv ) ); $bsnap_gid = get_post_meta( $b, '_tutorpress_pmpro_group_id', true );
	$breg = function( $id ) { return (float) get_pmpro_membership_level_meta( $id, 'tutorpress_regular_price', true ); }; $bprice = function( $id, $k ) { return (float) get_pmpro_membership_level_meta( $id, $k, true ); }; $btot = (float) $inv( 'calculate_bundle_regular_price', $b );
	update_post_meta( $b, 'tutor_course_price', 12 ); $i->reconcile_bundle_levels( $b );
	tutorpress_pmpro_lds_assert(
		12.0 === $pay( $blv )
		&& 30.0 === $btot
		&& 30.0 === $breg( $blv )
		&& 12.0 === $bprice( $blv, 'tutorpress_sale_price' )
		&& 12.0 === $bprice( $blv, 'tutorpress_bundle_price' )
		&& '7.77' === (string) get_post_meta( $b, 'tutor_course_sale_price', true ),
		'b-no-members-auto'
	);
	update_post_meta( $b, 'tutor_course_price', 13 ); $i->reconcile_bundle_levels( $b ); delete_transient( 'tp_pmpro_lock_bundle_' . $b ); tutorpress_pmpro_lds_assert( 13.0 === $pay( $blv ) && 30.0 === $breg( $blv ) && 13.0 === $bprice( $blv, 'tutorpress_sale_price' ) && 13.0 === $bprice( $blv, 'tutorpress_bundle_price' ) && '7.77' === (string) get_post_meta( $b, 'tutor_course_sale_price', true ), 'b-no-members-reconcile' );
	$wpdb->insert( $wpdb->pmpro_memberships_users, array( 'user_id' => 0, 'membership_id' => $blv, 'status' => 'active', 'code_id' => 0, 'initial_payment' => 5, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'startdate' => '2000-01-01 00:00:00' ) );
	$member = function() use ( $wpdb, $blv ) { return 'active' === (string) $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$wpdb->pmpro_memberships_users} WHERE membership_id = %d", $blv ) ) && 5.0 === (float) $wpdb->get_var( $wpdb->prepare( "SELECT initial_payment FROM {$wpdb->pmpro_memberships_users} WHERE membership_id = %d", $blv ) ); };
	update_post_meta( $b, 'tutor_course_price', 14 ); $i->reconcile_bundle_levels( $b );
	tutorpress_pmpro_lds_assert(
		14.0 === $pay( $blv )
		&& 30.0 === $breg( $blv )
		&& 14.0 === $bprice( $blv, 'tutorpress_sale_price' )
		&& 14.0 === $bprice( $blv, 'tutorpress_bundle_price' )
		&& '7.77' === (string) get_post_meta( $b, 'tutor_course_sale_price', true )
		&& $member(),
		'b-member-auto'
	);
	update_post_meta( $b, 'tutor_course_price', 15 ); $i->reconcile_bundle_levels( $b ); delete_transient( 'tp_pmpro_lock_bundle_' . $b ); tutorpress_pmpro_lds_assert( 15.0 === $pay( $blv ) && 30.0 === $breg( $blv ) && 15.0 === $bprice( $blv, 'tutorpress_sale_price' ) && 15.0 === $bprice( $blv, 'tutorpress_bundle_price' ) && '7.77' === (string) get_post_meta( $b, 'tutor_course_sale_price', true ) && $member(), 'b-member-reconcile' );
	tutorpress_pmpro_lds_assert( $bsnap_meta === $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d AND meta_key NOT IN ( 'tutorpress_bundle_price', 'tutorpress_bundle_total_value', 'tutorpress_regular_price', 'tutorpress_sale_price' ) ORDER BY meta_id ASC", $blv ), ARRAY_A ) && $bsnap_pages === $wpdb->get_col( $wpdb->prepare( "SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d ORDER BY page_id ASC", $blv ) ) && array( (int) $gid ) === array_map( 'intval', (array) $bsnap_groups ) && $bsnap_groups === $wpdb->get_col( $wpdb->prepare( "SELECT `group` FROM {$wpdb->pmpro_membership_levels_groups} WHERE `level` = %d ORDER BY `group` ASC", $blv ) ) && (string) $gid === (string) $bsnap_gid && (string) $bsnap_gid === (string) get_post_meta( $b, '_tutorpress_pmpro_group_id', true ), 'b-no-markers' );
	tutorpress_pmpro_lds_assert( $b2 === (int) wp_insert_post( array( 'import_id' => $b2, 'post_type' => 'course-bundle', 'post_status' => 'publish', 'post_title' => 'tpwp1a-b2-' . $b2 ) ), 'b2-post' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $b2; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	update_post_meta( $b2, 'tutor_course_selling_option', 'one_time' ); update_post_meta( $b2, '_tutor_course_price_type', 'paid' ); update_post_meta( $b2, 'tutor_course_price', 25 ); $b2sale = get_post_meta( $b2, 'tutor_course_sale_price', true );
	$i->reconcile_bundle_levels( $b2 );
	if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$nlv = (int) ( array_map( 'intval', (array) get_post_meta( $b2, '_tutorpress_pmpro_levels', true ) )[0] ?? 0 );
	$ng = (int) get_post_meta( $b2, '_tutorpress_pmpro_group_id', true );
	tutorpress_pmpro_lds_assert(
		$nlv > 0
		&& 25.0 === $pay( $nlv )
		&& '' === (string) get_pmpro_membership_level_meta( $nlv, 'tutorpress_managed', true )
		&& (string) $b2 === (string) get_pmpro_membership_level_meta( $nlv, 'tutorpress_bundle_id', true )
		&& $ng > 0
		&& 1 === (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels_groups} WHERE `group` = %d AND level = %d",
			$ng, $nlv
		) ),
		'b-insert-auto'
	);
	$i->reconcile_bundle_levels( $b2 ); delete_transient( 'tp_pmpro_lock_bundle_' . $b2 ); tutorpress_pmpro_lds_assert( array( $nlv ) === array_map( 'intval', (array) get_post_meta( $b2, '_tutorpress_pmpro_levels', true ) ) && 25.0 === $pay( $nlv ) && array( $nlv ) === array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT pmpro_membership_level_id FROM {$wpdb->pmpro_membership_levelmeta} WHERE meta_key = %s AND meta_value = %s", 'tutorpress_bundle_id', (string) $b2 ) ) ) && $b2sale === get_post_meta( $b2, 'tutor_course_sale_price', true ) && ( '' === (string) $b2sale || 0.0 === (float) $b2sale ), 'b-insert-reconcile' );
	tutorpress_pmpro_lds_pass( 'WP1a-bundle' );
} catch ( Throwable $ex ) { fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $tutorpress_pmpro_lds_failed = true; } finally { $tutorpress_pmpro_lds_pricing_cleanup(); }
register_shutdown_function( $tutorpress_pmpro_lds_pricing_cleanup );
if ( $tutorpress_pmpro_lds_failed ) { exit( 1 ); }
