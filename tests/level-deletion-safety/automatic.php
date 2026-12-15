<?php
require_once __DIR__ . '/bootstrap.php';
$lid = 980000000 + (int) getmypid(); $a = $lid + 1; $e = $lid + 2; $f = $lid + 3; $b = $lid + 4; $g = $lid + 5; $h = $lid + 6; $j = $lid + 7; $nid = 0; $nid2 = 0; $p10id = 0; $p10bid = 0; $p10nid = 0; $ns15 = 0; $vs15 = 0; $p20fn = null;
$tutorpress_pmpro_lds_failed = false;
$tutorpress_pmpro_lds_automatic_cleanup = function () use ( &$tutorpress_pmpro_lds_failed, &$p20fn, &$nid, &$nid2, &$p10id, &$p10bid, &$p10nid, &$ns15, &$vs15, $lid, $a, $e, $g, $h, $j ) {
	tutorpress_pmpro_lds_unhook_p20_shutdown();
	delete_transient( 'tp_pmpro_lock_' . ( $lid + 37 ) );
	delete_transient( 'tp_pmpro_lock_' . ( $lid + 39 ) );
	global $wpdb; $r12_meta = array( 'pmpro_membership_level_id' => $lid + 31 );
	$wpdb->delete( $wpdb->pmpro_membership_levelmeta, $r12_meta, array( '%d' ) );
	$q12c = "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE name = %s";
	$x12c = (int) $wpdb->get_var( $wpdb->prepare( $q12c, 'tp12c-' . ( $lid + 30 ) . ' (One-time)' ) );
	$g12c = (int) get_post_meta( $lid + 30, '_tutorpress_pmpro_group_id', true );
	$x12b = (int) $wpdb->get_var( $wpdb->prepare( $q12c, 'tp12b-' . ( $lid + 27 ) . ' (One-time)' ) );
	$g12b = (int) get_post_meta( $lid + 27, '_tutorpress_pmpro_group_id', true );
	foreach ( array_filter( array( $x12c, $x12b ) ) as $x12c ) {
		$wpdb->delete( $wpdb->pmpro_membership_levelmeta, array( 'pmpro_membership_level_id' => $x12c ), array( '%d' ) );
		$wpdb->delete( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $x12c ), array( '%d' ) );
		$wpdb->delete( $wpdb->pmpro_membership_levels_groups, array( 'level' => $x12c ), array( '%d' ) );
		$wpdb->delete( $wpdb->pmpro_membership_levels, array( 'id' => $x12c ), array( '%d' ) );
	}
	foreach ( array_filter( array( $g12c, $g12b ) ) as $g12 ) {
		$wpdb->delete( $wpdb->pmpro_groups, array( 'id' => $g12 ), array( '%d' ) );
	}
	if ( $p20fn ) { remove_action( 'tutorpress_pmpro_level_deletion_blocked', $p20fn ); } global $wpdb; foreach ( $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb'] as $p => $v ) { $wpdb->$p = $v; } $c = '\\TUTORPRESS_PMPRO\\PMPro_Level_Deletion_Coordinator'; $c::disarm_shutdown_guard(); $c::restore_deletion_listener(); unset( $GLOBALS['tutorpress_pmpro_lds_lock'], $GLOBALS['tutorpress_pmpro_lds_unlock'], $GLOBALS['tutorpress_pmpro_lds_in_txn'], $GLOBALS['tutorpress_pmpro_lds_txn'], $GLOBALS['tutorpress_pmpro_lds_cache_false'] ); delete_transient( 'tp_pmpro_lock_' . $h ); delete_transient( 'tp_pmpro_lock_bundle_' . $h ); delete_transient( 'tp_pmpro_lock_bundle_' . ( $lid + 33 ) ); $hg = (int) get_post_meta( $h, '_tutorpress_pmpro_group_id', true ); $kg = (int) get_post_meta( $lid + 8, '_tutorpress_pmpro_group_id', true ); $ag = (int) get_post_meta( $a, '_tutorpress_pmpro_group_id', true ); delete_post_meta( $h, '_tutorpress_pmpro_levels' ); delete_post_meta( $h, 'tutor_course_selling_option' ); delete_post_meta( $h, '_tutor_course_price_type' ); delete_post_meta( $h, 'tutor_course_price' ); delete_post_meta( $h, '_tutorpress_pmpro_group_id' ); delete_post_meta( $lid + 8, '_tutor_course_price_type' ); delete_post_meta( $lid + 8, 'tutor_course_sale_price' ); delete_post_meta( $lid + 8, 'tutor_course_selling_option' ); delete_post_meta( $lid + 8, 'tutor_course_price' ); delete_post_meta( $lid + 8, '_tutorpress_pmpro_group_id' ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_users} WHERE membership_id IN ( %d, %d, %d, %d, %d, %d, %d, %d, %d, %d )", $e, $lid + 13, $lid + 14, $lid + 15, $lid + 16, $lid + 17, $p10id, $p10bid, $p10nid, $lid + 26 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels} WHERE id IN ( %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d )", $e, $g, $j, $lid + 12, $lid + 13, $lid + 14, $lid + 15, $lid + 16, $lid + 17, $nid, $nid2, $p10id, $p10bid, $lid + 18, $p10nid, $lid + 20, $lid + 21, $lid + 22, $lid + 24, $lid + 26, $lid + 28, $lid + 29, $lid + 31, $lid + 32, $lid + 34, $lid + 35, $lid + 38, $lid + 40, $lid + 41, $lid + 43, $lid + 44, $lid + 45, $lid + 46, $ns15, $vs15, $lid + 52 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id IN ( %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d, %d )", $e, $g, $j, $lid + 12, $lid + 14, $lid + 15, $lid + 16, $lid + 17, $nid, $nid2, $p10id, $p10bid, $lid + 18, $p10nid, $lid + 28, $lid + 29, $lid + 32, $lid + 35, $lid + 38, $lid + 40, $lid + 46, $ns15, $vs15, $lid + 52 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_pages} WHERE page_id IN ( %d, %d, %d, %d, %d, %d, %d, %d, %d, %d )", $a, $h, $lid + 8, $lid + 27, $lid + 30, $lid + 37, $lid + 39, $lid + 49, $lid + 50, $lid + 51 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_groups} WHERE id IN ( %d, %d, %d, %d, %d, %d, %d )", $lid + 11, $hg, $kg, $ag, $lid + 36, $lid + 47, $lid + 48 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels_groups} WHERE `group` IN ( %d, %d, %d, %d, %d, %d, %d )", $lid + 11, $hg, $kg, $ag, $lid + 36, $lid + 47, $lid + 48 ) ); tutorpress_pmpro_lds_cleanup();
	if ( '' !== (string) $wpdb->last_error ) { $tutorpress_pmpro_lds_failed = true; }
};
try {
	tutorpress_pmpro_lds_require_local_site(); $i = ( new ReflectionClass( '\\TUTORPRESS_PMPRO\\Init' ) )->newInstanceWithoutConstructor(); $d = function( $id, $m ) use ( $i ) { return $i->discover_pmpro_levels( $id, $m ); }; $inc = function( $r ) { return ! empty( $r['incomplete'] ) && array() === $r['ids'] && array() === $r['stale_ids']; };
	tutorpress_pmpro_lds_assert( $inc( $d( 1, '' ) ) && $inc( $d( 1, 'nope' ) ), 'unknown-mode' );
	global $wpdb; tutorpress_pmpro_lds_assert( $a === (int) wp_insert_post( array( 'import_id' => $a, 'post_type' => 'courses', 'post_status' => 'publish', 'post_title' => 'tp11a1-' . $a ) ), 'post' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $a; if ( '1' === getenv( 'TUTORPRESS_PMPRO_LDS_FORCE_AUTOMATIC_FAILURE' ) ) { tutorpress_pmpro_lds_assert( false, 'automatic-forced-failure' ); } if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$wpdb->last_error = 'leftover'; $r = $d( $a, 'permanent_course' ); tutorpress_pmpro_lds_assert( empty( $r['incomplete'] ) && array() === $r['ids'] && array() === $r['stale_ids'] && array() === $r['rows'], 'empty' );
	$lm = $wpdb->pmpro_membership_levelmeta; $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_membership_levelmeta'] = $lm; $wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $e, 'name' => 'tp11a1-' . $e, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $e, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $a ) ); unset( $wpdb->pmpro_membership_levelmeta ); $r = $d( $a, 'permanent_course' ); tutorpress_pmpro_lds_assert( empty( $r['incomplete'] ) && ! in_array( $e, $r['ids'], true ) && ! in_array( $e, $r['stale_ids'], true ), 'rev-excl' ); $wpdb->pmpro_membership_levelmeta = $lm;
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $e, 'page_id' => $a ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $e, 'page_id' => $a ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => 0, 'page_id' => $a ) ); update_post_meta( $a, '_tutorpress_pmpro_levels', array( $e, $e, -1, 0, $f ) ); $r = $d( $a, 'permanent_course' ); tutorpress_pmpro_lds_assert( empty( $r['incomplete'] ) && array( $e, $f ) === $r['ids'] && array( $f ) === $r['stale_ids'] && isset( $r['rows'][ $e ]['id'], $r['rows'][ $e ]['billing_amount'], $r['rows'][ $e ]['cycle_number'] ) && ! isset( $r['rows'][ $f ] ), 'union' );
	update_post_meta( $a, '_tutorpress_pmpro_levels', 'scalar' ); $r = $d( $a, 'permanent_course' ); tutorpress_pmpro_lds_assert( array( $e ) === $r['ids'] && array() === $r['stale_ids'], 'scalar-meta' );
	$GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_memberships_pages'] = $wpdb->pmpro_memberships_pages; $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_membership_levels'] = $wpdb->pmpro_membership_levels; unset( $wpdb->pmpro_memberships_pages ); tutorpress_pmpro_lds_assert( $inc( $d( $a, 'permanent_course' ) ), 'pages-unset' ); $wpdb->pmpro_memberships_pages = $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_memberships_pages']; unset( $wpdb->pmpro_membership_levels ); tutorpress_pmpro_lds_assert( $inc( $d( $a, 'permanent_course' ) ), 'lv-unset' ); $wpdb->pmpro_membership_levels = 'tp_lds_missing'; tutorpress_pmpro_lds_assert( $inc( $d( $a, 'permanent_course' ) ), 'row-err' ); $wpdb->pmpro_membership_levels = $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_membership_levels']; $wpdb->pmpro_memberships_pages = 'tp_lds_missing'; tutorpress_pmpro_lds_assert( $inc( $d( $a, 'permanent_course' ) ), 'pages-err' ); $wpdb->pmpro_memberships_pages = $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_memberships_pages'];
	tutorpress_pmpro_lds_pass( '11A1' );
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $g, 'name' => 'tp11a2-' . $g, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $g, 'meta_key' => 'tutorpress_bundle_id', 'meta_value' => (string) $b ) );
	$r = $d( $b, 'permanent_bundle' ); tutorpress_pmpro_lds_assert( empty( $r['incomplete'] ) && array( $g ) === $r['ids'] && array() === $r['stale_ids'] && isset( $r['rows'][ $g ]['id'], $r['rows'][ $g ]['billing_amount'], $r['rows'][ $g ]['cycle_number'] ), 'rev-incl' );
	tutorpress_pmpro_lds_assert( empty( $d( $b, 'permanent_course' )['incomplete'] ) && ! in_array( $g, $d( $b, 'permanent_course' )['ids'], true ), 'course-no-brev' );
	unset( $wpdb->pmpro_membership_levelmeta ); tutorpress_pmpro_lds_assert( $inc( $d( $b, 'permanent_bundle' ) ), 'lm-unset' ); $wpdb->pmpro_membership_levelmeta = $lm;
	$wpdb->pmpro_membership_levelmeta = 'tp_lds_missing'; tutorpress_pmpro_lds_assert( $inc( $d( $b, 'permanent_bundle' ) ), 'rev-err' ); $wpdb->pmpro_membership_levelmeta = $lm;
	tutorpress_pmpro_lds_pass( '11A2' );
	tutorpress_pmpro_lds_assert( $h === (int) wp_insert_post( array( 'import_id' => $h, 'post_type' => 'courses', 'post_status' => 'publish', 'post_title' => 'tp11a3-' . $h ) ), 'h-post' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $h; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$v = function( $id, $t = 'courses', $f = true, $c = null ) use ( $i ) { return $i->veto_permanent_pmpro_delete( $c, new WP_Post( (object) array( 'ID' => (int) $id, 'post_type' => $t ) ), $f ); }; $fr = function() use ( $i ) { $p = new ReflectionProperty( $i, 'permanent_delete_freeze' ); $p->setAccessible( true ); return $p->getValue( $i ); };
	tutorpress_pmpro_lds_assert( null === $v( $h ) && null === $v( $h, 'courses', false ) && array() === $fr()[ $h ], 'empty-null' );
	tutorpress_pmpro_lds_assert( null === $v( $a ) && null === $v( $a, 'courses', false ) && array( $e => 'full_delete' ) === $fr()[ $a ], 'excl-false' );
	update_post_meta( $h, '_tutorpress_pmpro_levels', array( $f ) ); tutorpress_pmpro_lds_assert( null === $v( $h ) && array( $f => 'stale_cleanup' ) === $fr()[ $h ], 'stale-null' );
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $j, 'name' => 'tp11a3-' . $j, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $j, 'page_id' => $a ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $j, 'page_id' => $h ) );
	tutorpress_pmpro_lds_assert( null === $v( $a ) && array( $e => 'full_delete', $j => 'shared_unlink' ) === $fr()[ $a ] && 'scalar' === get_post_meta( $a, '_tutorpress_pmpro_levels', true ) && (string) $a === (string) $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$lm} WHERE pmpro_membership_level_id = %d AND meta_key = %s", $e, 'tutorpress_course_id' ) ) && 2 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d", $j ) ), 'mixed-false' );
	delete_post_meta( $h, '_tutorpress_pmpro_levels' ); tutorpress_pmpro_lds_assert( null === $v( $h ) && array( $j => 'shared_unlink' ) === $fr()[ $h ], 'shared-null' );
	unset( $wpdb->pmpro_memberships_pages ); tutorpress_pmpro_lds_assert( false === $v( $a ), 'inc-false' ); $wpdb->pmpro_memberships_pages = $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_memberships_pages'];
	tutorpress_pmpro_lds_assert( false === $v( $b, 'course-bundle' ) && ! isset( $fr()[ $b ] ), 'bundle-rev' );
	tutorpress_pmpro_lds_assert( 'keep' === $v( $a, 'post', true, 'keep' ), 'type-skip' );
	$rm = new ReflectionMethod( $i, 'veto_permanent_pmpro_delete' ); $src = implode( '', array_slice( file( $rm->getFileName() ), $rm->getStartLine() - 1, $rm->getEndLine() - $rm->getStartLine() + 1 ) ); tutorpress_pmpro_lds_assert( false !== strpos( file_get_contents( dirname( __DIR__, 2 ) . '/includes/init.php' ), "add_filter( 'pre_delete_post'" ) && false === strpos( $src, 'get_course_pmpro_state' ) && false === strpos( $src, 'get_bundle_pmpro_state' ) && false === strpos( $src, 'get_remaining_pmpro_state_for_owner' ) && false === strpos( $src, 'reconcile_course' ) && false === strpos( $src, 'reconcile_bundle' ) && false === strpos( $src, 'auto_create' ), 'hook-src' );
	tutorpress_pmpro_lds_pass( '11A3' );
	$k = $lid + 8; $n = $lid + 9; $o = $lid + 10; $gid = $lid + 11; $i->path = plugin_dir_path( TUTORPRESS_PMPRO_FILE ); require_once dirname( __DIR__, 2 ) . '/includes/utilities/class-pmpro-level-cleanup.php'; $sf = function( $id, $map ) use ( $i ) { $p = new ReflectionProperty( $i, 'permanent_delete_freeze' ); $p->setAccessible( true ); $f = $p->getValue( $i ); $f[ (int) $id ] = $map; $p->setValue( $i, $f ); }; $ap = function( $id ) use ( $i ) { $i->delete_course_levels_on_delete( $id ); $i->delete_bundle_levels_on_delete( $id ); };
	tutorpress_pmpro_lds_assert( $k === (int) wp_insert_post( array( 'import_id' => $k, 'post_type' => 'course-bundle', 'post_status' => 'publish', 'post_title' => 'tp11b-' . $k ) ), 'k-post' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $k; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$wpdb->insert( $wpdb->pmpro_groups, array( 'id' => $gid, 'name' => 'tp11b-' . $gid ) ); update_post_meta( $k, '_tutorpress_pmpro_group_id', $gid ); update_post_meta( $k, '_tutorpress_pmpro_levels', array( $n, $o ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $n, 'page_id' => $k ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $o, 'page_id' => $k ) );
	$sf( $k, array( $n => 'stale_cleanup', $o => 'stale_cleanup' ) ); $ap( $k ); tutorpress_pmpro_lds_assert( false === $fr()[ $k ] && 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE page_id = %d AND membership_id IN ( %d, %d )", $k, $n, $o ) ) && 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_groups} WHERE id = %d", $gid ) ) && '' === get_post_meta( $k, '_tutorpress_pmpro_group_id', true ), 'dual-8a4' );
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $n, 'page_id' => $k ) ); $ap( $k ); tutorpress_pmpro_lds_assert( false === $fr()[ $k ] && 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $n, $k ) ), 'no-replay' );
	$wpdb->insert( $wpdb->pmpro_groups, array( 'id' => $gid, 'name' => 'tp11b-' . $gid ) ); update_post_meta( $k, '_tutorpress_pmpro_group_id', $gid ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $o, 'page_id' => $k ) ); $sf( $k, array( $j => 'stale_cleanup', $o => 'stale_cleanup' ) ); $ap( $k ); tutorpress_pmpro_lds_assert( (string) $j === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $j ) ) && 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $o, $k ) ) && 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_groups} WHERE id = %d", $gid ) ), 'reappear' );
	$wpdb->insert( $wpdb->pmpro_groups, array( 'id' => $gid, 'name' => 'tp11b-' . $gid ) ); update_post_meta( $k, '_tutorpress_pmpro_group_id', $gid ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $o, 'page_id' => $k ) ); $sf( $k, array( $n => 'shared_unlink', $o => 'stale_cleanup' ) ); $GLOBALS['tutorpress_pmpro_lds_in_txn'] = true; $ap( $k ); unset( $GLOBALS['tutorpress_pmpro_lds_in_txn'] ); tutorpress_pmpro_lds_assert( 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $o, $k ) ) && $gid === (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_groups} WHERE id = %d", $gid ) ), 'rt-stop' );
	$p = new ReflectionProperty( $i, 'permanent_delete_freeze' ); $p->setAccessible( true ); $f = $p->getValue( $i ); unset( $f[ $k ] ); $p->setValue( $i, $f ); update_post_meta( $k, '_tutorpress_pmpro_levels', array( $o ) ); $ap( $k ); tutorpress_pmpro_lds_assert( false === $fr()[ $k ] && 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $o, $k ) ) && 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_groups} WHERE id = %d", $gid ) ), 'bypass' );
	tutorpress_pmpro_lds_pass( '11B' );
	$q = $lid + 12; $s = $lid + 13;
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $q, 'name' => 'tp12a1-' . $q, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $q, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $a ) );
	$r = $d( $a, 'reconcile_course' ); tutorpress_pmpro_lds_assert( empty( $r['incomplete'] ) && in_array( $q, $r['ids'], true ) && in_array( $q, $r['one_time_ids'], true ) && ! in_array( $q, $d( $a, 'permanent_course' )['ids'], true ) && ! in_array( $q, $d( $a, 'auto_create' )['ids'], true ), 'rc-rev' );
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $s, 'name' => 'tp12a1-' . $s, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 5, 'cycle_number' => 1, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); update_post_meta( $h, '_tutorpress_pmpro_levels', array( $e, $s, $lid + 3 ) );
	$r = $d( $h, 'auto_create' ); tutorpress_pmpro_lds_assert( empty( $r['incomplete'] ) && array( $e, $s, $lid + 3 ) === $r['ids'] && array( $e ) === $r['one_time_ids'] && array( $s ) === $r['recurring_ids'] && array( $lid + 3 ) === $r['stale_ids'] && ! in_array( $j, $r['ids'], true ), 'p10-listed' );
	unset( $wpdb->pmpro_memberships_pages );
	tutorpress_pmpro_lds_assert(
		$inc( $d( $a, 'reconcile_course' ) )
		&& empty( $d( $h, 'auto_create' )['incomplete'] )
		&& array( $e, $s, $lid + 3 ) === $d( $h, 'auto_create' )['ids'],
		'p10-noinc'
	);
	$wpdb->pmpro_memberships_pages = $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_memberships_pages'];
	$r = $d( $b, 'reconcile_bundle' ); tutorpress_pmpro_lds_assert( empty( $r['incomplete'] ) && array( $g ) === $r['ids'] && array( $g ) === $r['one_time_ids'], 'rb-rev' );
	tutorpress_pmpro_lds_pass( '12A1' );
	update_post_meta( $h, '_tutor_course_price_type', 'paid' ); update_post_meta( $h, 'tutor_course_selling_option', 'one_time' ); update_post_meta( $lid + 8, '_tutor_course_price_type', 'paid' );
	$wpdb->insert( $wpdb->pmpro_memberships_users, array( 'user_id' => 0, 'membership_id' => $lid + 13, 'status' => 'active', 'code_id' => 0, 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'startdate' => '2000-01-01 00:00:00' ) );
	$wpdb->insert( $wpdb->pmpro_memberships_users, array( 'user_id' => 0, 'membership_id' => $e, 'status' => 'active', 'code_id' => 0, 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'startdate' => '2000-01-01 00:00:00' ) );
	update_post_meta( $h, '_tutorpress_pmpro_levels', array( $lid + 3 ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $j, $h ) );
	$w = $lid + 14; $wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $w, 'name' => 'tp12a3-' . $w, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $w, 'page_id' => $h ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $w, 'meta_key' => 'tutorpress_managed', 'meta_value' => '1' ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $w, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $h ) );
	update_post_meta( $lid + 8, '_tutor_course_price_type', 'free' ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $lid + 13, 'page_id' => $lid + 8 ) );
	$srcf = function( $n ) use ( $i ) { $m = new ReflectionMethod( $i, $n ); $m->setAccessible( true ); return implode( '', array_slice( file( $m->getFileName() ), $m->getStartLine() - 1, $m->getEndLine() - $m->getStartLine() + 1 ) ); };
	$cs = file_get_contents( dirname( __DIR__, 2 ) . '/includes/init.php' ); tutorpress_pmpro_lds_assert( false !== strpos( $srcf( 'reconcile_course_levels' ), "discover_pmpro_levels( \$course_id, 'reconcile_course' )" ) && false !== strpos( $srcf( 'reconcile_bundle_levels' ), "discover_pmpro_levels( \$bundle_id, 'reconcile_bundle' )" ) && false === strpos( $cs, '$this->get_course_pmpro_state(' ) && false === strpos( $cs, '$this->get_bundle_pmpro_state(' ) && false === strpos( $srcf( 'reconcile_course_levels' ), "\$state['valid_ids']" ) && false === strpos( $srcf( 'reconcile_bundle_levels' ), "\$state['valid_ids']" ) && false === strpos( $srcf( 'handle_free_branch' ), 'delete_post_meta' ) && false === strpos( $srcf( 'handle_membership_branch' ), 'delete_post_meta' ) && false === strpos( $srcf( 'handle_subscription_branch' ), 'update_post_meta' ) && false === strpos( $srcf( 'handle_one_time_branch' ), 'delete_post_meta' ) && false === strpos( $srcf( 'handle_one_time_branch' ), "update_post_meta( \$object_id, '_tutorpress_pmpro_levels', array( \$level_id ) )" ) && false === strpos( $srcf( 'handle_both_and_all_branch' ), '$all_ids' ), '13a1-src' );
	$hm = get_post_meta( $h, '_tutorpress_pmpro_levels', true ); $wex = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $lid + 14 ) ); unset( $wpdb->pmpro_memberships_pages ); $i->reconcile_course_levels( $h ); $wpdb->pmpro_memberships_pages = $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_memberships_pages']; tutorpress_pmpro_lds_assert( $hm === get_post_meta( $h, '_tutorpress_pmpro_levels', true ) && (string) $wex === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $lid + 14 ) ), 'inc-nomut' );
	delete_post_meta( $h, 'tutor_course_selling_option' ); delete_post_meta( $h, '_tutor_course_price_type' ); update_post_meta( $h, '_tutorpress_pmpro_levels', array( $lid + 3, $lid + 14 ) ); $i->reconcile_course_levels( $h ); tutorpress_pmpro_lds_assert( array( $lid + 14 ) === array_map( 'intval', (array) get_post_meta( $h, '_tutorpress_pmpro_levels', true ) ) && (string) ( $lid + 14 ) === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $lid + 14 ) ), 'keep-meta' ); update_post_meta( $h, '_tutorpress_pmpro_levels', array( $lid + 3, $lid + 14 ) );
	tutorpress_pmpro_lds_pass( '13A1' );
	$hf = function( $id, $st ) use ( $i ) { $m = new ReflectionMethod( $i, 'handle_free_branch' ); $m->setAccessible( true ); return $m->invoke( $i, $id, $st ); }; $mb = function( $id, $st ) use ( $i ) { $m = new ReflectionMethod( $i, 'handle_membership_branch' ); $m->setAccessible( true ); return $m->invoke( $i, $id, $st ); };
	$x = $lid + 15; $wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $x, 'name' => 'tp13a2-' . $x, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $x, 'page_id' => $h ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $x, 'meta_key' => 'tutorpress_managed', 'meta_value' => '1' ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $x, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $h ) ); $wpdb->insert( $wpdb->pmpro_memberships_users, array( 'user_id' => 0, 'membership_id' => $x, 'status' => 'active', 'code_id' => 0, 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'startdate' => '2000-01-01 00:00:00' ) );
	$wpdb->delete( $wpdb->pmpro_memberships_users, array( 'membership_id' => $x ) ); $fn = function() { $GLOBALS['tutorpress_pmpro_lds_in_txn'] = true; }; add_action( 'tutorpress_pmpro_membership_level_deleted', $fn ); $r = $hf( $h, array( 'valid_ids' => array( $x, $lid + 14 ), 'stale_ids' => array( $lid + 3 ) ) ); remove_action( 'tutorpress_pmpro_membership_level_deleted', $fn ); unset( $GLOBALS['tutorpress_pmpro_lds_in_txn'] ); tutorpress_pmpro_lds_assert( array( array( $x, 'ok' ), array( $lid + 14, 'outer_transaction_active' ) ) === $r && ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $x ) ) && (string) ( $lid + 14 ) === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $lid + 14 ) ), 'runtime-mix' );
	tutorpress_pmpro_lds_pass( '13A2' );
	$sb = function( $id, $st, $pt = 'courses' ) use ( $i ) { $m = new ReflectionMethod( $i, 'handle_subscription_branch' ); $m->setAccessible( true ); return $m->invoke( $i, $id, $st, $pt ); };
	$y = $lid + 16; $z = $lid + 17; $wpdb->insert( $wpdb->pmpro_groups, array( 'id' => $gid, 'name' => 'tp13b1-' . $gid ) ); $wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $y, 'name' => 'tp13b1-' . $y, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 5, 'cycle_number' => 1, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $y, 'page_id' => $h ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $y, 'meta_key' => 'tutorpress_managed', 'meta_value' => '1' ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $y, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $h ) ); $wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $z, 'name' => 'tp13b1-' . $z, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $z, 'page_id' => $h ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $z, 'meta_key' => 'tutorpress_managed', 'meta_value' => '1' ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $z, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $h ) ); $wpdb->insert( $wpdb->pmpro_memberships_users, array( 'user_id' => 0, 'membership_id' => $z, 'status' => 'active', 'code_id' => 0, 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'startdate' => '2000-01-01 00:00:00' ) );
	$wpdb->delete( $wpdb->pmpro_memberships_users, array( 'membership_id' => $z ) ); if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); } $r = $sb( $h, array( 'one_time_ids' => array( $z ), 'recurring_ids' => array( $y, $j ), 'stale_ids' => array( $lid + 3 ) ) ); $yg = (int) $wpdb->get_var( $wpdb->prepare( "SELECT `group` FROM {$wpdb->pmpro_membership_levels_groups} WHERE level = %d", $y ) ); tutorpress_pmpro_lds_assert( array( array( $z, 'ok' ) ) === $r && ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $z ) ) && (string) $y === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $y ) ) && (string) ( $lid + 14 ) === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $lid + 14 ) ) && $yg > 0 && $yg === (int) get_post_meta( $h, '_tutorpress_pmpro_group_id', true ) && 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels_groups} WHERE `group` = %d AND level = %d", $yg, $j ) ) && array( $lid + 3, $lid + 14 ) === array_map( 'intval', (array) get_post_meta( $h, '_tutorpress_pmpro_levels', true ) ), 'sub-ok' );
	tutorpress_pmpro_lds_assert( false === strpos( $srcf( 'handle_subscription_branch' ), 'full_delete_level' ) && false !== strpos( $srcf( 'handle_subscription_branch' ), 'apply_typed_live_deletes' ) && false !== strpos( $srcf( 'handle_subscription_branch' ), "'allowed'" ) && false === strpos( $srcf( 'handle_subscription_branch' ), 'update_post_meta' ), '13b1-src' );
	tutorpress_pmpro_lds_pass( '13B1' );
	$inv = function( $n, ...$a ) use ( $i ) { $m = new ReflectionMethod( $i, $n ); $m->setAccessible( true ); return $m->invoke( $i, ...$a ); };
	tutorpress_pmpro_lds_assert( true === $inv( 'update_one_time_survivor_level', $lid + 14 ) && false === $inv( 'update_one_time_survivor_level', 0 ), 'upd' );
	$nid = (int) $inv( 'insert_one_time_level', $h ); if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); } tutorpress_pmpro_lds_assert( $nid > 0 && 0 === (int) $inv( 'insert_one_time_level', 0 ) && (string) $nid === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $nid ) ), 'ins' );
	tutorpress_pmpro_lds_assert( true === $inv( 'append_current_pmpro_level_meta', $h, $nid ) && in_array( $nid, array_map( 'intval', (array) get_post_meta( $h, '_tutorpress_pmpro_levels', true ) ), true ), 'meta' ); update_post_meta( $h, '_tutorpress_pmpro_levels', array( $lid + 3, $lid + 14 ) );
	tutorpress_pmpro_lds_assert( true === $inv( 'write_one_time_ownership_markers', $h, $nid ) && '' === (string) get_pmpro_membership_level_meta( $nid, 'tutorpress_managed', true ) && (string) $h === (string) get_pmpro_membership_level_meta( $nid, 'tutorpress_course_id', true ), 'mark' );
	tutorpress_pmpro_lds_assert( false === $inv( 'set_one_time_sale_pricing', $lid + 8, $nid, 9 ) && true === $inv( 'set_one_time_sale_pricing', $h, $nid, 9 ) && 9.0 === (float) $wpdb->get_var( $wpdb->prepare( "SELECT initial_payment FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $nid ) ), 'sale' );
	tutorpress_pmpro_lds_assert( true === $inv( 'set_one_time_bundle_pricing', $lid + 8, $nid, 4 ) && 4.0 === (float) $wpdb->get_var( $wpdb->prepare( "SELECT initial_payment FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $nid ) ) && 'paid' === get_post_meta( $lid + 8, '_tutor_course_price_type', true ), 'bundle' );
	tutorpress_pmpro_lds_pass( '13B2' );
	$levels = $wpdb->pmpro_membership_levels;
	$wpdb->update( $levels, array( 'billing_limit' => 7 ), array( 'id' => $w ), array( '%d' ), array( '%d' ) );
	$wpdb->update( $levels, array( 'billing_amount' => 3 ), array( 'id' => $nid ), array( '%f' ), array( '%d' ) );
	$wpdb->delete( $wpdb->pmpro_memberships_users, array( 'membership_id' => $y ) ); if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$ots = array( 'one_time_ids' => array( $w, $nid ), 'recurring_ids' => array( $y ), 'stale_ids' => array( $lid + 3 ) );
	$r = $inv( 'handle_one_time_branch', $h, $ots );
	$q_id = "SELECT id FROM {$levels} WHERE id = %d";
	$q_lim = "SELECT billing_limit FROM {$levels} WHERE id = %d";
	$q_bill = "SELECT billing_amount FROM {$levels} WHERE id = %d";
	tutorpress_pmpro_lds_assert(
		array( array( $y, 'ok' ) ) === $r
		&& ! $wpdb->get_var( $wpdb->prepare( $q_id, $y ) )
		&& (string) $w === (string) $wpdb->get_var( $wpdb->prepare( $q_id, $w ) )
		&& 0 === (int) $wpdb->get_var( $wpdb->prepare( $q_lim, $w ) )
		&& 3.0 === (float) $wpdb->get_var( $wpdb->prepare( $q_bill, $nid ) )
		&& array( $lid + 3, $w ) === array_map( 'intval', (array) get_post_meta( $h, '_tutorpress_pmpro_levels', true ) ),
		'ot-ok'
	);
	update_post_meta( $h, 'tutor_course_price', 9 );
	$r = $inv( 'handle_one_time_branch', $h, array( 'one_time_ids' => array(), 'recurring_ids' => array(), 'stale_ids' => array() ) ); if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$diff = array_values( array_diff( array_map( 'intval', (array) get_post_meta( $h, '_tutorpress_pmpro_levels', true ) ), array( $lid + 3, $w ) ) ); $nid2 = (int) ( $diff[0] ?? 0 ); tutorpress_pmpro_lds_assert( array() === $r && $nid2 > 0 && (string) $w === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $w ) ) && (string) $h === (string) $wpdb->get_var( $wpdb->prepare( "SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $nid2, $h ) ) && (string) $h === (string) get_pmpro_membership_level_meta( $nid2, 'tutorpress_course_id', true ) && 9.0 === (float) $wpdb->get_var( $wpdb->prepare( "SELECT initial_payment FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $nid2 ) ), 'ot-ins' );
	tutorpress_pmpro_lds_assert( false === strpos( $srcf( 'handle_one_time_branch' ), 'full_delete_level' ) && false !== strpos( $srcf( 'handle_one_time_branch' ), 'apply_typed_live_deletes' ) && false !== strpos( $srcf( 'handle_one_time_branch' ), 'update_one_time_survivor_level' ) && false !== strpos( $srcf( 'handle_one_time_branch' ), 'insert_one_time_level' ) && false !== strpos( $srcf( 'handle_one_time_branch' ), 'append_current_pmpro_level_meta' ) && false !== strpos( $srcf( 'handle_one_time_branch' ), 'write_one_time_ownership_markers' ) && false !== strpos( $srcf( 'handle_one_time_branch' ), 'price_one_time_level' ) && false !== strpos( $srcf( 'handle_one_time_branch' ), 'classify_relationship' ) && false === strpos( $srcf( 'handle_one_time_branch' ), 'Deletion_Guard::evaluate' ) && false === strpos( $srcf( 'handle_one_time_branch' ), 'set_one_time_sale_pricing' ) && false === strpos( $srcf( 'handle_one_time_branch' ), 'set_one_time_bundle_pricing' ) && false === strpos( $srcf( 'handle_one_time_branch' ), 'handle_sale_price_for_one_time' ) && false === strpos( $srcf( 'handle_one_time_branch' ), 'set_bundle_pricing_meta' ) && false === strpos( $srcf( 'reconcile_bundle_levels' ), '$sale_price' ) && false === strpos( $srcf( 'set_one_time_bundle_pricing' ), 'tutor_course_sale_price' ), '13b3-src' );
	tutorpress_pmpro_lds_pass( '13B3' );
	$cap = array(); $hm = get_post_meta( $h, '_tutorpress_pmpro_levels', true ); $p20fn = function( $p ) use ( &$cap ) { $cap[] = $p; throw new \RuntimeException( 'x' ); }; add_action( 'tutorpress_pmpro_level_deletion_blocked', $p20fn );
	$base = array( 'object_id' => $h, 'branch' => 'free', 'intent' => array( 'selling_option' => 'free', 'price_type' => 'free', 'amount' => 9 ), 'intended_ids' => array( $w ), 'committed_ids' => array(), 'blocked_ids' => array( $w ), 'unprocessed_ids' => array(), 'failed_code' => 'protected', 'failed_stage' => 'pricing', 'warnings' => array( 'x' ), 'user_id' => 1, 'events' => array( 'skipped_non_allowed_survivor' ) );
	foreach ( array( 'incomplete_discovery', 'preflight_halt', 'runtime_failure', 'dependent_write_failure' ) as $r ) { $inv( 'report_reconcile_result', array_merge( $base, array( 'reason' => $r ) ) ); }
	tutorpress_pmpro_lds_assert( 4 === count( $cap ) && 'incomplete_discovery' === $cap[0]['reason'] && 'dependent_write_failure' === $cap[3]['reason'] && 'pricing' === $cap[3]['failed_stage'] && '' === $cap[0]['failed_stage'] && ! isset( $cap[0]['amount'] ) && ! isset( $cap[0]['user_id'] ) && ! isset( $cap[0]['intent']['amount'] ) && $h === $cap[0]['object_id'] && 'free' === $cap[0]['branch'] && array( $w ) === $cap[0]['intended_ids'] && array( $w ) === $cap[0]['blocked_ids'], 'act' );
	$inv( 'report_reconcile_result', array( 'reason' => '', 'events' => array( 'skipped_non_allowed_survivor', 'non_target_extra', 'postmeta_append_ambiguous' ), 'extra_one_time_ids' => array( $nid ), 'object_id' => $h, 'branch' => 'one_time' ) ); $inv( 'report_reconcile_result', array( 'reason' => 'nope', 'object_id' => $h ) ); $inv( 'report_reconcile_result', array() ); $inv( 'report_reconcile_result', array_merge( $base, array( 'reason' => 'preflight_halt', 'extra_one_time_ids' => array( $nid ) ) ) );
	tutorpress_pmpro_lds_assert( 5 === count( $cap ) && $hm === get_post_meta( $h, '_tutorpress_pmpro_levels', true ) && '' === get_post_meta( $h, '_tutorpress_pmpro_deletion_blocked', true ), 'logonly' );
	tutorpress_pmpro_lds_assert( false !== strpos( $srcf( 'reconcile_course_levels' ), 'report_reconcile_result' ) && false !== strpos( $srcf( 'reconcile_bundle_levels' ), 'report_reconcile_result' ) && false === strpos( $srcf( 'handle_free_branch' ), 'report_reconcile_result' ) && false === strpos( $srcf( 'handle_membership_branch' ), 'report_reconcile_result' ) && false === strpos( $srcf( 'handle_subscription_branch' ), 'report_reconcile_result' ) && false === strpos( $srcf( 'handle_one_time_branch' ), 'report_reconcile_result' ) && false !== strpos( $srcf( 'report_reconcile_result' ), 'incomplete_discovery' ) && false !== strpos( $srcf( 'report_reconcile_result' ), 'skipped_non_allowed_survivor' ) && false !== strpos( $srcf( 'report_reconcile_result' ), 'catch ( \\Throwable' ) && false === strpos( $srcf( 'report_reconcile_result' ), 'update_post_meta' ), '13c1-src' );
	tutorpress_pmpro_lds_pass( '13C1' );
	$n0 = count( $cap ); $hm = get_post_meta( $h, '_tutorpress_pmpro_levels', true ); unset( $wpdb->pmpro_memberships_pages ); $i->reconcile_course_levels( $h ); $wpdb->pmpro_memberships_pages = $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_memberships_pages']; tutorpress_pmpro_lds_assert( $n0 + 1 === count( $cap ) && 'incomplete_discovery' === $cap[ $n0 ]['reason'] && $h === $cap[ $n0 ]['object_id'] && ! isset( $cap[ $n0 ]['amount'] ) && ! isset( $cap[ $n0 ]['intent']['amount'] ) && $hm === get_post_meta( $h, '_tutorpress_pmpro_levels', true ) && false === get_transient( 'tp_pmpro_lock_' . $h ), 'inc-rep' );
	set_transient( 'tp_pmpro_lock_' . $h, 1, 5 ); $n1 = count( $cap ); $i->reconcile_course_levels( $h ); tutorpress_pmpro_lds_assert( $n1 === count( $cap ) && false !== get_transient( 'tp_pmpro_lock_' . $h ), 'lock-hit' ); delete_transient( 'tp_pmpro_lock_' . $h );
	unset( $wpdb->pmpro_memberships_pages ); $i->reconcile_bundle_levels( $h ); $wpdb->pmpro_memberships_pages = $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_memberships_pages']; tutorpress_pmpro_lds_assert( $n1 + 1 === count( $cap ) && 'incomplete_discovery' === $cap[ $n1 ]['reason'] && false !== get_transient( 'tp_pmpro_lock_bundle_' . $h ), 'b-inc-lock' ); delete_transient( 'tp_pmpro_lock_bundle_' . $h );
	$n2 = count( $cap ); $i->reconcile_course_levels( $h ); tutorpress_pmpro_lds_assert( $n2 === count( $cap ) && false === get_transient( 'tp_pmpro_lock_' . $h ) && ! in_array( $lid + 3, array_map( 'intval', (array) get_post_meta( $h, '_tutorpress_pmpro_levels', true ) ), true ), 'default-silent' ); update_post_meta( $h, '_tutorpress_pmpro_levels', $hm );
	$op = $inv( 'build_reconcile_result', $h, 'membership', array( 'selling_option' => 'membership', 'price_type' => 'paid' ), array( array( $w, 'ok' ), array( $nid2, 'outer_transaction_active' ) ) ); $ok = $inv( 'build_reconcile_result', $h, 'subscription', array( 'selling_option' => 'subscription', 'price_type' => 'paid' ), array( array( $w, 'ok' ) ) ); tutorpress_pmpro_lds_assert( 'runtime_failure' === $op['reason'] && 'outer_transaction_active' === $op['failed_code'] && array( $w ) === $op['committed_ids'] && array( $nid2 ) === $op['blocked_ids'] && '' === $ok['reason'] && ! isset( $op['failed_stage'] ) && ! isset( $op['amount'] ), 'rt-cls' );
	tutorpress_pmpro_lds_assert( 5 === substr_count( $srcf( 'reconcile_course_levels' ), 'report_reconcile_result' ) && 5 === substr_count( $srcf( 'reconcile_bundle_levels' ), 'report_reconcile_result' ) && false !== strpos( $srcf( 'reconcile_course_levels' ), "build_reconcile_result( \$course_id, 'free'" ) && false !== strpos( $srcf( 'reconcile_course_levels' ), "build_reconcile_result( \$course_id, 'membership'" ) && false !== strpos( $srcf( 'reconcile_course_levels' ), "build_reconcile_result( \$course_id, 'subscription'" ) && false !== strpos( $srcf( 'reconcile_course_levels' ), "build_reconcile_result( \$course_id, 'one_time'" ) && false !== strpos( $srcf( 'reconcile_bundle_levels' ), "build_reconcile_result( \$bundle_id, 'free'" ) && false !== strpos( $srcf( 'reconcile_bundle_levels' ), "build_reconcile_result( \$bundle_id, 'membership'" ) && false !== strpos( $srcf( 'reconcile_bundle_levels' ), "build_reconcile_result( \$bundle_id, 'subscription'" ) && false !== strpos( $srcf( 'reconcile_bundle_levels' ), "build_reconcile_result( \$bundle_id, 'one_time'" ) && false === strpos( $srcf( 'build_reconcile_result' ), 'dependent_write_failure' ) && false === strpos( $srcf( 'reconcile_course_levels' ), 'if ( ! set_transient' ), '13c2-src' );
	tutorpress_pmpro_lds_pass( '13C2' );
	$p20cb = null; foreach ( (array) ( $GLOBALS['wp_filter']['rest_after_insert_courses']->callbacks[20] ?? array() ) as $cb ) { if ( is_array( $cb['function'] ) && $cb['function'][0] instanceof \TUTORPRESS_PMPRO\Init && 'reconcile_course_levels_rest' === $cb['function'][1] ) { $p20cb = $cb['function']; break; } }
	tutorpress_pmpro_lds_assert( $p20cb && false !== has_filter( 'rest_after_insert_courses', $p20cb ), 'p20-on' ); tutorpress_pmpro_lds_unhook_p20_shutdown(); tutorpress_pmpro_lds_assert( false === has_filter( 'rest_after_insert_courses', $p20cb ) && false === has_filter( 'save_post_courses', array( $p20cb[0], 'schedule_reconcile_course_levels' ) ), 'p20-off' );
	update_post_meta( $a, 'tutor_course_selling_option', 'one_time' ); update_post_meta( $a, 'tutor_course_price', 9 ); update_post_meta( $a, '_tutorpress_pmpro_levels', array( $e ) ); $inv( 'auto_create_one_time_level', $a, 'course' ); tutorpress_pmpro_lds_assert( '1' !== (string) get_pmpro_membership_level_meta( $e, 'tutorpress_managed', true ), 'no-repair' );
	delete_post_meta( $a, '_tutorpress_pmpro_levels' ); $inv( 'auto_create_one_time_level', $a, 'course' ); if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); } $p10id = (int) ( array_map( 'intval', (array) get_post_meta( $a, '_tutorpress_pmpro_levels', true ) )[0] ?? 0 ); tutorpress_pmpro_lds_assert( $p10id > 0 && (string) $a === (string) get_pmpro_membership_level_meta( $p10id, 'tutorpress_course_id', true ) && (string) $a === (string) $wpdb->get_var( $wpdb->prepare( "SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $p10id, $a ) ), 'c-ev' );
	delete_post_meta( $lid + 8, '_tutorpress_pmpro_group_id' ); delete_post_meta( $lid + 8, '_tutorpress_pmpro_levels' ); update_post_meta( $lid + 8, '_tutor_course_price_type', 'paid' ); update_post_meta( $lid + 8, 'tutor_course_selling_option', 'one_time' ); update_post_meta( $lid + 8, 'tutor_course_price', 9 ); $inv( 'auto_create_one_time_level', $lid + 8, 'bundle' ); if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); } $p10bid = (int) ( array_map( 'intval', (array) get_post_meta( $lid + 8, '_tutorpress_pmpro_levels', true ) )[0] ?? 0 ); $kg = (int) get_post_meta( $lid + 8, '_tutorpress_pmpro_group_id', true ); tutorpress_pmpro_lds_assert( $p10bid > 0 && (string) ( $lid + 8 ) === (string) get_pmpro_membership_level_meta( $p10bid, 'tutorpress_bundle_id', true ) && $kg > 0 && (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels_groups} WHERE `group` = %d AND level = %d", $kg, $p10bid ) ) > 0 && ! $wpdb->get_var( $wpdb->prepare( "SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $p10bid, $lid + 8 ) ), 'b-ev' );
	tutorpress_pmpro_lds_assert( false !== strpos( $srcf( 'auto_create_one_time_level' ), 'link_new_one_time_level' ) && false !== strpos( $srcf( 'auto_create_one_time_level' ), 'append_current_pmpro_level_meta' ) && false === strpos( $srcf( 'auto_create_one_time_level' ), "update_post_meta( \$object_id, '_tutorpress_pmpro_levels', array( \$level_id ) )" ) && false === strpos( $srcf( 'auto_create_one_time_level' ), 'report_reconcile_result' ) && false === strpos( $srcf( 'auto_create_one_time_level_for_course' ), 'report_reconcile_result' ) && false === strpos( $srcf( 'auto_create_one_time_level_for_bundle' ), 'report_reconcile_result' ) && function_exists( 'tutorpress_pmpro_lds_unhook_p20_shutdown' ), '14a-src' );
	tutorpress_pmpro_lds_pass( '14A' );
	tutorpress_pmpro_lds_unhook_p20_shutdown();
	$lv = $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_membership_levels']; $am = get_post_meta( $a, '_tutorpress_pmpro_levels', true ); unset( $wpdb->pmpro_membership_levels ); $inv( 'auto_create_one_time_level', $a, 'course' ); tutorpress_pmpro_lds_assert( $am === get_post_meta( $a, '_tutorpress_pmpro_levels', true ), 'inc-unset' );
	$wpdb->pmpro_membership_levels = 'tp_lds_missing'; $inv( 'auto_create_one_time_level', $a, 'course' ); $wpdb->pmpro_membership_levels = $lv; tutorpress_pmpro_lds_assert( $am === get_post_meta( $a, '_tutorpress_pmpro_levels', true ) && (string) $p10id === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $p10id ) ), 'inc-nomut' );
	$hm = get_post_meta( $h, '_tutorpress_pmpro_levels', true ); $inv( 'auto_create_one_time_level', $h, 'course' ); tutorpress_pmpro_lds_assert( $hm === get_post_meta( $h, '_tutorpress_pmpro_levels', true ) && in_array( $lid + 3, array_map( 'intval', (array) $hm ), true ) && (string) ( $lid + 14 ) === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $lid + 14 ) ), 'no-del' );
	update_post_meta( $h, '_tutorpress_pmpro_levels', array( $lid + 3 ) ); $inv( 'auto_create_one_time_level', $h, 'course' ); tutorpress_pmpro_lds_assert( array( $lid + 3 ) === array_map( 'intval', (array) get_post_meta( $h, '_tutorpress_pmpro_levels', true ) ), 'stale' );
	tutorpress_pmpro_lds_unhook_p20_shutdown(); update_post_meta( $a, '_tutor_course_price_type', 'free' ); $wpdb->insert( $wpdb->pmpro_memberships_users, array( 'user_id' => 0, 'membership_id' => $p10id, 'status' => 'active', 'code_id' => 0, 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'startdate' => '2000-01-01 00:00:00' ) ); $inv( 'auto_create_one_time_level', $a, 'course' ); tutorpress_pmpro_lds_assert( (string) $p10id === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $p10id ) ) && in_array( $p10id, array_map( 'intval', (array) get_post_meta( $a, '_tutorpress_pmpro_levels', true ) ), true ), 'free' ); $wpdb->delete( $wpdb->pmpro_memberships_users, array( 'membership_id' => $p10id ) ); delete_post_meta( $a, '_tutor_course_price_type' );
	$s2 = $lid + 18; $wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $s2, 'name' => 'tp14b2-' . $s2, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $s2, 'meta_key' => 'tutorpress_managed', 'meta_value' => '1' ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $s2, 'meta_key' => 'tutorpress_bundle_id', 'meta_value' => (string) ( $lid + 8 ) ) ); $wpdb->insert( $wpdb->pmpro_membership_levels_groups, array( 'group' => (int) get_post_meta( $lid + 8, '_tutorpress_pmpro_group_id', true ), 'level' => $s2 ) ); if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); } update_post_meta( $lid + 8, '_tutorpress_pmpro_levels', array( $p10bid, $s2 ) ); update_post_meta( $lid + 8, 'tutor_course_selling_option', 'subscription' ); $fn = function() { $GLOBALS['tutorpress_pmpro_lds_in_txn'] = true; }; add_action( 'tutorpress_pmpro_membership_level_deleted', $fn ); $inv( 'auto_create_one_time_level', $lid + 8, 'bundle' ); remove_action( 'tutorpress_pmpro_membership_level_deleted', $fn ); unset( $GLOBALS['tutorpress_pmpro_lds_in_txn'] ); tutorpress_pmpro_lds_assert( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $p10bid ) ) && (string) $s2 === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $s2 ) ) && in_array( $s2, array_map( 'intval', (array) get_post_meta( $lid + 8, '_tutorpress_pmpro_levels', true ) ), true ), 'sub' );
	update_post_meta( $a, 'tutor_course_selling_option', 'both' ); $am = get_post_meta( $a, '_tutorpress_pmpro_levels', true ); $inv( 'auto_create_one_time_level', $a, 'course' ); tutorpress_pmpro_lds_assert( $am === get_post_meta( $a, '_tutorpress_pmpro_levels', true ) && (string) $p10id === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $p10id ) ), 'both' );
	$src = $srcf( 'auto_create_one_time_level' );
	tutorpress_pmpro_lds_assert( false !== strpos( $src, "discover_pmpro_levels( \$object_id, 'auto_create' )" ) && false === strpos( $src, 'report_reconcile_result' ) && 3 === substr_count( $src, 'apply_typed_live_deletes' ) && false === strpos( $src, 'handle_free_branch' ) && false === strpos( $src, 'handle_subscription_branch' ) && false === strpos( $src, 'handle_one_time_branch' ) && false === strpos( $srcf( 'auto_create_one_time_level_for_course' ), 'report_reconcile_result' ) && false === strpos( $srcf( 'auto_create_one_time_level_for_bundle' ), 'report_reconcile_result' ), '14b1-src' );
	tutorpress_pmpro_lds_pass( '14B1' );
	tutorpress_pmpro_lds_unhook_p20_shutdown(); $ncap = count( $cap );
	update_post_meta( $a, 'tutor_course_selling_option', 'one_time' ); update_post_meta( $a, 'tutor_course_price', 0 ); $wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $y, 'name' => 'tp14b3-' . $y, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 5, 'cycle_number' => 1, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $y, 'page_id' => $a ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $y, 'meta_key' => 'tutorpress_managed', 'meta_value' => '1' ) ); $wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $y, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $a ) ); update_post_meta( $a, '_tutorpress_pmpro_levels', array( $p10id, $y ) ); $inv( 'auto_create_one_time_level', $a, 'course' ); tutorpress_pmpro_lds_assert( (string) $y === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $y ) ) && array( $p10id, $y ) === array_map( 'intval', (array) get_post_meta( $a, '_tutorpress_pmpro_levels', true ) ), 'price' );
	update_post_meta( $a, 'tutor_course_price', 9 ); update_post_meta( $a, '_tutorpress_pmpro_levels', array( $e, $p10id ) ); $inv( 'auto_create_one_time_level', $a, 'course' ); tutorpress_pmpro_lds_assert( '1' !== (string) get_pmpro_membership_level_meta( $e, 'tutorpress_managed', true ) && array( $e, $p10id ) === array_map( 'intval', (array) get_post_meta( $a, '_tutorpress_pmpro_levels', true ) ) && (string) $p10id === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $p10id ) ), 'no-adopt' );
	update_pmpro_membership_level_meta( $p10id, 'tutorpress_signups_off_by', 'retire' );
	update_post_meta( $a, '_tutorpress_pmpro_levels', array( $lid + 3 ) ); $inv( 'auto_create_one_time_level', $a, 'course' ); if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); } $diff = array_values( array_diff( array_map( 'intval', (array) get_post_meta( $a, '_tutorpress_pmpro_levels', true ) ), array( $lid + 3 ) ) ); $p10nid = (int) ( $diff[0] ?? 0 ); tutorpress_pmpro_lds_assert( $p10nid > 0 && in_array( $lid + 3, array_map( 'intval', (array) get_post_meta( $a, '_tutorpress_pmpro_levels', true ) ), true ) && (string) $a === (string) get_pmpro_membership_level_meta( $p10nid, 'tutorpress_course_id', true ) && (string) $a === (string) $wpdb->get_var( $wpdb->prepare( "SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $p10nid, $a ) ) && 9.0 === (float) $wpdb->get_var( $wpdb->prepare( "SELECT initial_payment FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $p10nid ) ) && $ncap === count( $cap ), 'ot-p10' );
	tutorpress_pmpro_lds_assert( false === strpos( $src, 'remove_associations_for_level' ) && false === strpos( $src, '$wpdb->delete' ) && false === strpos( $src, '$wpdb->update' ) && false === strpos( $src, '$wpdb->insert' ) && false !== strpos( $src, 'append_current_pmpro_level_meta' ) && false !== strpos( $src, 'update_one_time_survivor_level' ) && false !== strpos( $src, 'insert_one_time_level' ) && false !== strpos( $src, 'price_one_time_level' ) && false !== strpos( $src, 'classify_relationship' ) && false === strpos( $src, 'Deletion_Guard::evaluate' ) && false === strpos( $src, 'set_one_time_sale_pricing' ) && false === strpos( $src, 'set_one_time_bundle_pricing' ) && $ncap === count( $cap ), '14b3-src' );
	tutorpress_pmpro_lds_pass( '14B3' );
	tutorpress_pmpro_lds_unhook_p20_shutdown(); $n15 = count( $cap ); $st = array( 'stale_ids' => array( $lid + 3, $n ) );
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $lid + 3, 'page_id' => $h ) );
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $n, 'page_id' => $h ) );
	update_post_meta( $h, '_tutorpress_pmpro_levels', array( $lid + 3, $w ) );
	update_post_meta( $h, '_tutor_course_price_type', 'free' );
	$GLOBALS['tutorpress_pmpro_lds_in_txn'] = true;
	$i->reconcile_course_levels( $h );
	unset( $GLOBALS['tutorpress_pmpro_lds_in_txn'] );
	$pg = "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d";
	$lv = "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
	tutorpress_pmpro_lds_assert(
		$n15 + 1 === count( $cap )
		&& 'runtime_failure' === $cap[ $n15 ]['reason']
		&& 1 === (int) $wpdb->get_var( $wpdb->prepare( $pg, $lid + 3, $h ) )
		&& (string) $w === (string) $wpdb->get_var( $wpdb->prepare( $lv, $w ) )
		&& (string) $e === (string) $wpdb->get_var( $wpdb->prepare( $lv, $e ) ),
		'live-gate'
	);
	$wpdb->delete( $wpdb->pmpro_memberships_users, array( 'membership_id' => $w ) ); delete_post_meta( $h, '_tutor_course_price_type' ); $inv( 'clean_up_stale_level_ids', $h, $st, array( 'reason' => 'runtime_failure' ) ); $inv( 'clean_up_stale_level_ids', $h, $st, array( 'reason' => 'dependent_write_failure' ) ); $inv( 'clean_up_stale_level_ids', $h, $st, array( 'reason' => '', 'unprocessed_ids' => array( $w ) ) ); $GLOBALS['tutorpress_pmpro_lds_in_txn'] = true; $inv( 'clean_up_stale_level_ids', $h, $st ); unset( $GLOBALS['tutorpress_pmpro_lds_in_txn'] ); $wpdb->pmpro_membership_levels = 'tp_lds_missing'; $inv( 'clean_up_stale_level_ids', $h, $st ); $wpdb->pmpro_membership_levels = $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb']['pmpro_membership_levels']; $pm = $wpdb->postmeta; $wpdb->postmeta = 'tp_lds_missing'; $inv( 'clean_up_stale_level_ids', $h, $st ); $wpdb->postmeta = $pm; $GLOBALS['tutorpress_pmpro_lds_txn'] = false; $inv( 'clean_up_stale_level_ids', $h, $st ); unset( $GLOBALS['tutorpress_pmpro_lds_txn'] ); tutorpress_pmpro_lds_assert( $n15 + 1 === count( $cap ) && 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $n, $h ) ) && 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $lid + 3, $h ) ), 'stale-skip' );
	$inv( 'clean_up_stale_level_ids', $h, array( 'stale_ids' => array( $j, $n ) ) ); tutorpress_pmpro_lds_assert( (string) $j === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $j ) ) && 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $n, $h ) ) && $n15 + 1 === count( $cap ), 'reappear-stop' );
	if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); } update_post_meta( $h, '_tutorpress_pmpro_levels', array( $lid + 3, $n ) ); $i->reconcile_course_levels( $h ); if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); } tutorpress_pmpro_lds_assert( $n15 + 1 === count( $cap ) && 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $lid + 3, $h ) ) && 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d", $n, $h ) ) && ! in_array( $lid + 3, array_map( 'intval', (array) get_post_meta( $h, '_tutorpress_pmpro_levels', true ) ), true ) && (string) $p10id === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $p10id ) ) && (string) $w === (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $w ) ), 'stale-ok' );
	$src = $srcf( 'clean_up_stale_level_ids' ); tutorpress_pmpro_lds_assert( false !== strpos( $srcf( 'reconcile_course_levels' ), 'clean_up_stale_level_ids' ) && false !== strpos( $srcf( 'reconcile_bundle_levels' ), 'clean_up_stale_level_ids' ) && 5 === substr_count( $srcf( 'reconcile_course_levels' ), 'report_reconcile_result' ) && 5 === substr_count( $srcf( 'reconcile_bundle_levels' ), 'report_reconcile_result' ) && false === strpos( $srcf( 'auto_create_one_time_level' ), 'clean_up_stale_level_ids' ) && false === strpos( $src, 'get_course_pmpro_state' ) && false === strpos( $src, 'tutorpress_pmpro_level_deletion_blocked' ) && false === strpos( $src, 'pmpro_delete_membership_level' ) && 1 === substr_count( $src, 'delete_owned_empty_group' ) && 1 === substr_count( $src, 'cleanup_missing_level' ) && false === strpos( $srcf( 'apply_typed_live_deletes' ), 'cleanup_missing_level' ), '15-src' );
	tutorpress_pmpro_lds_pass( '15' );
	$rst = '\\TUTORPRESS_PMPRO\\PMPro_Level_Removal_State'; $c12 = $lid + 19; $ot = $lid + 20; $rc = $lid + 21; $op = $lid + 22;
	tutorpress_pmpro_lds_assert( $c12 === (int) wp_insert_post( array( 'import_id' => $c12, 'post_type' => 'courses', 'post_status' => 'publish', 'post_title' => 'tp12a-' . $c12 ) ), '12a-cpost' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $c12; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $ot, 'name' => 'tp12a-' . $ot, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) );
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $rc, 'name' => 'tp12a-' . $rc, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 5, 'cycle_number' => 1, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) );
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $op, 'name' => 'tp12a-' . $op, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) );
	update_post_meta( $c12, '_tutorpress_pmpro_levels', array( $ot, $rc, $op ) );
	$r = $d( $c12, 'permanent_course' ); tutorpress_pmpro_lds_assert( empty( $r['incomplete'] ) && array( $ot, $rc, $op ) === $r['ids'] && array( $ot, $op ) === $r['one_time_ids'] && array( $rc ) === $r['recurring_ids'] && isset( $r['rows'][ $ot ], $r['rows'][ $rc ], $r['rows'][ $op ] ) && array() === $r['marked_one_time_ids'] && array() === $r['marked_recurring_ids'], '12a-perm-c' );
	$bn = $lid + 23; $bo = $lid + 24;
	tutorpress_pmpro_lds_assert( $bn === (int) wp_insert_post( array( 'import_id' => $bn, 'post_type' => 'course-bundle', 'post_status' => 'publish', 'post_title' => 'tp12a-' . $bn ) ), '12a-bpost' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $bn; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $bo, 'name' => 'tp12a-' . $bo, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) );
	update_post_meta( $bn, '_tutorpress_pmpro_levels', array( $bo ) );
	$r = $d( $bn, 'permanent_bundle' ); tutorpress_pmpro_lds_assert( empty( $r['incomplete'] ) && array( $bo ) === $r['ids'] && array( $bo ) === $r['one_time_ids'] && array() === $r['recurring_ids'] && isset( $r['rows'][ $bo ] ) && array() === $r['marked_one_time_ids'] && array() === $r['marked_recurring_ids'], '12a-perm-b' );
	tutorpress_pmpro_lds_pass( '12A' );
	$p2 = $lid + 27; $rc = $lid + 28; $ot = $lid + 29;
	tutorpress_pmpro_lds_assert( $p2 === (int) wp_insert_post( array( 'import_id' => $p2, 'post_type' => 'courses', 'post_status' => 'publish', 'post_title' => 'tp12b-' . $p2 ) ), '12b-p10post' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $p2; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $rc, 'name' => 'tp12b-' . $rc, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 5, 'cycle_number' => 1, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) );
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $ot, 'name' => 'tp12b-' . $ot, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => -1, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) );
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $rc, 'page_id' => $p2 ) ); $wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $ot, 'page_id' => $p2 ) );
	$wpdb->insert( $wpdb->pmpro_membership_levelmeta, array( 'pmpro_membership_level_id' => $rc, 'meta_key' => 'tutorpress_managed', 'meta_value' => '1' ) ); $wpdb->insert( $wpdb->pmpro_membership_levelmeta, array( 'pmpro_membership_level_id' => $rc, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $p2 ) );
	$wpdb->insert( $wpdb->pmpro_membership_levelmeta, array( 'pmpro_membership_level_id' => $ot, 'meta_key' => 'tutorpress_managed', 'meta_value' => '1' ) ); $wpdb->insert( $wpdb->pmpro_membership_levelmeta, array( 'pmpro_membership_level_id' => $ot, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $p2 ) );
	update_post_meta( $p2, '_tutorpress_pmpro_levels', array( $rc, $ot ) ); update_post_meta( $p2, 'tutor_course_selling_option', 'one_time' ); update_post_meta( $p2, 'tutor_course_price', 9 );
	update_pmpro_membership_level_meta( $rc, 'tutorpress_signups_off_by', 'switch' );
	$wpdb->update( $levels, array( 'billing_amount' => 0, 'billing_limit' => 7 ), array( 'id' => $ot ) );
	$inv( 'auto_create_one_time_level', $p2, 'course' );
	tutorpress_pmpro_lds_assert(
		array( $rc, $ot ) === array_map( 'intval', (array) get_post_meta( $p2, '_tutorpress_pmpro_levels', true ) )
		&& 5.0 === (float) $wpdb->get_var( $wpdb->prepare( $q_bill, $rc ) )
		&& 0 === (int) $wpdb->get_var( $wpdb->prepare( $q_lim, $ot ) ),
		'12b-p10'
	);
	update_pmpro_membership_level_meta( $ot, 'tutorpress_signups_off_by', 'retire' );
	$wpdb->update( $wpdb->pmpro_membership_levels, array( 'billing_amount' => -1 ), array( 'id' => $ot ), array( '%f' ), array( '%d' ) ); unset( $GLOBALS['pmpro_levels'][ $ot ] );
	$inv( 'auto_create_one_time_level', $p2, 'course' );
	$q12b = "SELECT id FROM {$levels} WHERE name = %s";
	$k12b = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( $q12b, get_the_title( $p2 ) . ' (One-time)' ) ) );
	$m12b = array_map( 'intval', (array) get_post_meta( $p2, '_tutorpress_pmpro_levels', true ) );
	tutorpress_pmpro_lds_assert(
		1 === count( $k12b ) && array( $rc, $ot, $k12b[0] ) === $m12b
		&& -1.0 === (float) $wpdb->get_var( $wpdb->prepare( $q_bill, $ot ) ),
		'12b-tomb'
	);
	tutorpress_pmpro_lds_pass( '12B' );
	$c12c = $lid + 30; $r12 = $lid + 31; $o12 = $lid + 32;
	tutorpress_pmpro_lds_assert( $c12c === (int) wp_insert_post( array( 'import_id' => $c12c, 'post_type' => 'courses', 'post_status' => 'publish', 'post_title' => 'tp12c-' . $c12c ) ), '12c-post' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $c12c; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $r12, 'name' => 'tp12c-' . $r12, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 5, 'cycle_number' => 1, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) );
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $o12, 'name' => 'tp12c-' . $o12, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => -1, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) );
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $o12, 'page_id' => $c12c ) );
	$wpdb->insert( $wpdb->pmpro_membership_levelmeta, array( 'pmpro_membership_level_id' => $o12, 'meta_key' => 'tutorpress_managed', 'meta_value' => '1' ) );
	$wpdb->insert( $wpdb->pmpro_membership_levelmeta, array( 'pmpro_membership_level_id' => $o12, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $c12c ) );
	update_post_meta( $c12c, '_tutorpress_pmpro_levels', array( $r12, $o12 ) );
	update_post_meta( $c12c, 'tutor_course_selling_option', 'one_time' );
	update_post_meta( $c12c, 'tutor_course_price', 9 );
	update_pmpro_membership_level_meta( $r12, 'tutorpress_signups_off_by', 'switch' );
	update_pmpro_membership_level_meta( $o12, 'tutorpress_signups_off_by', 'retire' );
	$wpdb->update( $wpdb->pmpro_membership_levels, array( 'billing_amount' => -1, 'initial_payment' => 0 ), array( 'id' => $o12 ), array( '%f', '%f' ), array( '%d' ) ); unset( $GLOBALS['pmpro_levels'][ $o12 ] );
	$i->reconcile_course_levels( $c12c );
	$m12c = function () use ( $c12c ) {
		return array_map( 'intval', (array) get_post_meta( $c12c, '_tutorpress_pmpro_levels', true ) );
	};
	$q12c = "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE name = %s";
	$x12c = function () use ( $wpdb, $q12c, $c12c ) {
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( $q12c, get_the_title( $c12c ) . ' (One-time)' ) ) );
	};
	$t12c = "SELECT billing_amount, initial_payment FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
	$k12c = $x12c();
	tutorpress_pmpro_lds_assert(
		1 === count( $k12c ) && array( $r12, $o12, $k12c[0] ) === $m12c()
		&& array( -1.0, 0.0 ) === array_map( 'floatval', (array) $wpdb->get_row( $wpdb->prepare( $t12c, $o12 ), ARRAY_N ) ),
		'12c-tomb'
	);
	update_post_meta( $c12c, 'tutor_course_selling_option', 'both' );
	$i->reconcile_course_levels( $c12c );
	tutorpress_pmpro_lds_assert(
		$k12c === $x12c() && array( $r12, $o12, $k12c[0] ) === $m12c()
		&& array( -1.0, 0.0 ) === array_map( 'floatval', (array) $wpdb->get_row( $wpdb->prepare( $t12c, $o12 ), ARRAY_N ) ),
		'12c-both'
	);
	tutorpress_pmpro_lds_pass( '12C' );
	$c12e = $lid + 39; $o12e = $lid + 40; $u12e = $lid + 41;
	tutorpress_pmpro_lds_assert( $c12e === (int) wp_insert_post( array( 'import_id' => $c12e, 'post_type' => 'courses', 'post_status' => 'publish', 'post_title' => 'tp12d2-' . $c12e ) ), '12d2-post' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $c12e; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $o12e, 'name' => 'tp12d2-' . $o12e, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => -1, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) );
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $o12e, 'page_id' => $c12e ) );
	$wpdb->insert( $wpdb->pmpro_membership_levelmeta, array( 'pmpro_membership_level_id' => $o12e, 'meta_key' => 'tutorpress_managed', 'meta_value' => '1' ) );
	$wpdb->insert( $wpdb->pmpro_membership_levelmeta, array( 'pmpro_membership_level_id' => $o12e, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $c12e ) );
	update_post_meta( $c12e, '_tutorpress_pmpro_levels', array( $o12e ) );
	update_post_meta( $c12e, 'tutor_course_selling_option', 'one_time' );
	update_post_meta( $c12e, 'tutor_course_price', 9 );
	$wpdb->update( $levels, array( 'billing_amount' => 0 ), array( 'id' => $o12e ), array( '%f' ), array( '%d' ) );
	$inv( 'auto_create_one_time_level', $c12e, 'course' );
	tutorpress_pmpro_lds_assert(
		array( $o12e ) === array_map( 'intval', (array) get_post_meta( $c12e, '_tutorpress_pmpro_levels', true ) )
		&& array() === get_post_meta( $c12e, $rst::META_KEY, false ),
		'12d2-empty-p10'
	);
	$i->reconcile_course_levels( $c12e );
	tutorpress_pmpro_lds_assert(
		array( $o12e ) === array_map( 'intval', (array) get_post_meta( $c12e, '_tutorpress_pmpro_levels', true ) )
		&& array() === get_post_meta( $c12e, $rst::META_KEY, false )
		&& false === get_transient( 'tp_pmpro_lock_' . $c12e ),
		'12d2-empty-p20'
	);
	tutorpress_pmpro_lds_pass( '12D2' );
	$p15 = $lid + 42; $lv_ins = $lid + 43; $lv_fb = $lid + 44; $lv_dup = $lid + 45; $lv_oth = $lid + 46; $g_tgt = $lid + 47; $g_oth = $lid + 48;
	tutorpress_pmpro_lds_assert( $p15 === (int) wp_insert_post( array( 'import_id' => $p15, 'post_type' => 'courses', 'post_status' => 'publish', 'post_title' => 'tp15a-' . $p15 ) ), '15a-post' ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $p15; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$wpdb->insert( $wpdb->pmpro_groups, array( 'id' => $g_tgt, 'name' => 'tp15a-' . $g_tgt ) ); $wpdb->insert( $wpdb->pmpro_groups, array( 'id' => $g_oth, 'name' => 'tp15a-' . $g_oth ) );
	foreach ( array( $lv_ins, $lv_fb, $lv_dup, $lv_oth ) as $lv15 ) { $wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $lv15, 'name' => 'tp15a-' . $lv15, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); }
	update_post_meta( $p15, '_tutorpress_pmpro_group_id', $g_tgt );
	$wpdb->insert( $wpdb->pmpro_membership_levels_groups, array( 'group' => $g_tgt, 'level' => $lv_dup ) ); $lo = (int) $wpdb->insert_id; $wpdb->insert( $wpdb->pmpro_membership_levels_groups, array( 'group' => $g_tgt, 'level' => $lv_dup ) ); $hi = (int) $wpdb->insert_id; $wpdb->insert( $wpdb->pmpro_membership_levels_groups, array( 'group' => $g_oth, 'level' => $lv_dup ) ); $oid = (int) $wpdb->insert_id; $wpdb->insert( $wpdb->pmpro_membership_levels_groups, array( 'group' => $g_tgt, 'level' => $lv_oth ) ); $xid = (int) $wpdb->insert_id; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$dup = $inv( 'add_level_to_course_group', $p15, $lv_dup, 'courses', null ); $kept = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels_groups} WHERE level = %d AND `group` = %d ORDER BY id ASC", $lv_dup, $g_tgt ) ) ); tutorpress_pmpro_lds_assert( true === $dup && $lo > 0 && $hi > $lo && array( $lo ) === $kept && 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels_groups} WHERE id = %d", $hi ) ) && 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels_groups} WHERE id = %d AND level = %d AND `group` = %d", $oid, $lv_dup, $g_oth ) ) && 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels_groups} WHERE id = %d AND level = %d AND `group` = %d", $xid, $lv_oth, $g_tgt ) ), '15a-dup' );
	$one = $inv( 'add_level_to_course_group', $p15, $lv_ins, 'courses', null ); tutorpress_pmpro_lds_assert( true === $one && 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels_groups} WHERE level = %d AND `group` = %d", $lv_ins, $g_tgt ) ), '15a-one' );
	$seen = 0; $fn = function( $sql ) use ( &$seen, $lv_fb, $g_tgt ) { if ( $seen || false === stripos( $sql, 'insert' ) || false === strpos( $sql, 'pmpro_membership_levels_groups' ) || false === strpos( $sql, (string) $lv_fb ) || false === strpos( $sql, (string) $g_tgt ) ) { return $sql; } $seen = 1; return 'SELECT 1'; }; $GLOBALS['tutorpress_pmpro_lds_reg']['hooks'][] = array( 'query', $fn ); add_filter( 'query', $fn ); $wpdb->last_error = ''; $fb = $inv( 'add_level_to_course_group', $p15, $lv_fb, 'courses', null ); remove_filter( 'query', $fn ); $wpdb->last_error = ''; tutorpress_pmpro_lds_assert( true === $fb && 1 === $seen && 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels_groups} WHERE level = %d AND `group` = %d", $lv_fb, $g_tgt ) ), '15a-fb' );
	tutorpress_pmpro_lds_pass( '15A' );
	$tp15b_map = $wpdb->pmpro_membership_levels_groups;
	$tp15b_fail = 'SELECT 1 FROM tp_lds_missing_15b';
	$tp15b_has = function ( $sql, $level, $group ) use ( $tp15b_map ) {
		return false !== strpos( $sql, $tp15b_map ) && false !== strpos( $sql, (string) (int) $level ) && false !== strpos( $sql, (string) (int) $group );
	};
	$tp15b_run = function ( $fn, $level ) use ( $inv, $p15, $wpdb ) {
		$GLOBALS['tutorpress_pmpro_lds_reg']['hooks'][] = array( 'query', $fn );
		add_filter( 'query', $fn );
		$wpdb->last_error = '';
		$result = $inv( 'add_level_to_course_group', $p15, $level, 'courses', null );
		remove_filter( 'query', $fn );
		$wpdb->last_error = '';
		return $result;
	};
	$tp15b_seen = 0;
	$tp15b_pre = function ( $sql ) use ( &$tp15b_seen, $tp15b_has, $lv_oth, $g_tgt, $tp15b_fail ) {
		if ( $tp15b_seen || false === stripos( $sql, 'select' ) || ! $tp15b_has( $sql, $lv_oth, $g_tgt ) ) { return $sql; }
		$tp15b_seen = 1;
		return $tp15b_fail;
	};
	tutorpress_pmpro_lds_assert( false === $tp15b_run( $tp15b_pre, $lv_oth ) && 1 === $tp15b_seen, '15b-pre' );
	$wpdb->delete( $tp15b_map, array( 'level' => (int) $lv_fb, 'group' => (int) $g_tgt ), array( '%d', '%d' ) );
	tutorpress_pmpro_lds_assert( '' === $wpdb->last_error && '0' === (string) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$tp15b_map} WHERE level = %d AND `group` = %d", $lv_fb, $g_tgt ) ), '15b-fb-absent' );
	$tp15b_seen = 0;
	$tp15b_fb = function ( $sql ) use ( &$tp15b_seen, $tp15b_has, $lv_fb, $g_tgt, $tp15b_fail ) {
		if ( $tp15b_seen > 1 || false === stripos( $sql, 'insert' ) || ! $tp15b_has( $sql, $lv_fb, $g_tgt ) ) { return $sql; }
		++$tp15b_seen;
		return 1 === $tp15b_seen ? 'SELECT 1' : $tp15b_fail;
	};
	tutorpress_pmpro_lds_assert( false === $tp15b_run( $tp15b_fb, $lv_fb ) && 2 === $tp15b_seen, '15b-fb' );
	$wpdb->insert( $tp15b_map, array( 'group' => (int) $g_tgt, 'level' => (int) $lv_dup ), array( '%d', '%d' ) );
	$tp15b_hi = (int) $wpdb->insert_id;
	$tp15b_seen = 0;
	$tp15b_del = function ( $sql ) use ( &$tp15b_seen, $tp15b_hi, $lv_dup, $g_tgt, $tp15b_map, $tp15b_has, $tp15b_fail ) {
		if ( $tp15b_seen || false === stripos( $sql, 'delete' ) || false === strpos( $sql, $tp15b_map ) || false === strpos( $sql, '`id` = ' . $tp15b_hi . ' AND' ) || ! $tp15b_has( $sql, $lv_dup, $g_tgt ) ) { return $sql; }
		$tp15b_seen = 1;
		return $tp15b_fail;
	};
	tutorpress_pmpro_lds_assert( false === $tp15b_run( $tp15b_del, $lv_dup ) && 1 === $tp15b_seen && $tp15b_hi > 0, '15b-del' );
	$tp15b_seen = 0;
	$tp15b_fin = function ( $sql ) use ( &$tp15b_seen, $tp15b_has, $lv_ins, $g_tgt, $tp15b_fail ) {
		if ( $tp15b_seen > 1 || false === stripos( $sql, 'select' ) || ! $tp15b_has( $sql, $lv_ins, $g_tgt ) ) { return $sql; }
		++$tp15b_seen;
		return 1 === $tp15b_seen ? $sql : $tp15b_fail;
	};
	tutorpress_pmpro_lds_assert( false === $tp15b_run( $tp15b_fin, $lv_ins ) && 2 === $tp15b_seen, '15b-fin' );
	tutorpress_pmpro_lds_pass( '15B-seams' );
	$tp15b_ids = function ( $level, $group ) use ( $wpdb, $tp15b_map ) {
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$tp15b_map} WHERE level = %d AND `group` = %d ORDER BY id ASC", $level, $group ) ) );
	};
	tutorpress_pmpro_lds_assert( array( (int) $oid ) === $tp15b_ids( $lv_dup, $g_oth ) && array( (int) $xid ) === $tp15b_ids( $lv_oth, $g_tgt ), '15b-unrelated' );
	tutorpress_pmpro_lds_assert( array() === $tp15b_ids( $lv_fb, $g_tgt ) && array( (int) $lo, (int) $tp15b_hi ) === $tp15b_ids( $lv_dup, $g_tgt ) && 1 === count( $tp15b_ids( $lv_ins, $g_tgt ) ), '15b-no-success' );
	$tp15b_seen = 0;
	$GLOBALS['tutorpress_pmpro_lds_reg']['hooks'][] = array( 'query', $tp15b_pre );
	add_filter( 'query', $tp15b_pre );
	$wpdb->last_error = '';
	$tp15b_arm = $inv( 'link_new_one_time_level', $p15, $lv_oth, 'course-bundle' );
	remove_filter( 'query', $tp15b_pre );
	$wpdb->last_error = '';
	tutorpress_pmpro_lds_assert( false === $tp15b_arm && 1 === $tp15b_seen && array( (int) $xid ) === $tp15b_ids( $lv_oth, $g_tgt ), '15b-caller' ); delete_pmpro_membership_level_meta( $lv_oth, 'tutorpress_bundle_id' ); delete_pmpro_membership_level_meta( $lv_oth, 'tutorpress_managed' );
	$tp15b_inner_seen = 0; $tp15b_outer_seen = 0; $tp15b_inner_obs = array(); $tp15b_outer_obs = array(); $tp15b_inner = null; $tp15b_zero = false;
	$tp15b_make_cap = function ( &$seen, &$obs ) use ( $tp15b_has, $lv_dup, $g_tgt, $wpdb ) {
		$fn = function ( $sql ) use ( &$fn, &$seen, &$obs, $tp15b_has, $lv_dup, $g_tgt, $wpdb ) {
			if ( false === stripos( $sql, 'select' ) || ! $tp15b_has( $sql, $lv_dup, $g_tgt ) ) { return $sql; }
			++$seen;
			remove_filter( 'query', $fn );
			$obs = array_map( 'intval', (array) $wpdb->get_col( $sql ) );
			add_filter( 'query', $fn );
			return $sql;
		};
		return $fn;
	};
	$tp15b_inner_cap = $tp15b_make_cap( $tp15b_inner_seen, $tp15b_inner_obs );
	$tp15b_outer_cap = $tp15b_make_cap( $tp15b_outer_seen, $tp15b_outer_obs );
	$tp15b_overlap = function ( $sql ) use ( &$tp15b_overlap, &$tp15b_outer_cap, &$tp15b_inner_cap, &$tp15b_inner, &$tp15b_zero, $inv, $p15, $lv_dup, $g_tgt, $tp15b_hi, $tp15b_has, $tp15b_map, $wpdb ) {
		if ( false === stripos( $sql, 'delete' ) || false === strpos( $sql, '`id` = ' . $tp15b_hi . ' AND' ) || ! $tp15b_has( $sql, $lv_dup, $g_tgt ) ) { return $sql; }
		remove_filter( 'query', $tp15b_overlap );
		remove_filter( 'query', $tp15b_outer_cap );
		$GLOBALS['tutorpress_pmpro_lds_reg']['hooks'][] = array( 'query', $tp15b_inner_cap );
		add_filter( 'query', $tp15b_inner_cap );
		$wpdb->last_error = '';
		$tp15b_inner = $inv( 'add_level_to_course_group', $p15, $lv_dup, 'courses', null );
		remove_filter( 'query', $tp15b_inner_cap );
		$tp15b_zero = ( '' === $wpdb->last_error && '0' === (string) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$tp15b_map} WHERE id = %d", $tp15b_hi ) ) );
		$wpdb->last_error = '';
		add_filter( 'query', $tp15b_outer_cap );
		add_filter( 'query', $tp15b_overlap );
		return $sql;
	};
	foreach ( array( $tp15b_outer_cap, $tp15b_overlap ) as $tp15b_fn ) { $GLOBALS['tutorpress_pmpro_lds_reg']['hooks'][] = array( 'query', $tp15b_fn ); add_filter( 'query', $tp15b_fn ); }
	$wpdb->last_error = '';
	$tp15b_outer = $inv( 'add_level_to_course_group', $p15, $lv_dup, 'courses', null );
	remove_filter( 'query', $tp15b_outer_cap );
	remove_filter( 'query', $tp15b_overlap );
	$wpdb->last_error = '';
	tutorpress_pmpro_lds_assert( true === $tp15b_inner && true === $tp15b_outer && true === $tp15b_zero && 2 === $tp15b_inner_seen && 2 === $tp15b_outer_seen && array( (int) $lo ) === $tp15b_inner_obs && array( (int) $lo ) === $tp15b_outer_obs, '15b-observed' );
	tutorpress_pmpro_lds_pass( '15B-completion' );
	$c15n = $lid + 49; $c15v = $lid + 50; $c15s = $lid + 51; $lv15s = $lid + 52;
	foreach ( array( '15c-npost' => $c15n, '15c-vpost' => $c15v, '15c-spost' => $c15s ) as $tp15c_mark => $c15 ) {
		$tp15c_id = (int) wp_insert_post( array( 'import_id' => $c15, 'post_type' => 'courses', 'post_status' => 'publish', 'post_title' => 'tp15c-' . $c15 ) );
		$GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $tp15c_id;
		tutorpress_pmpro_lds_assert( $tp15c_id === $c15, $tp15c_mark );
	}
	if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$tp15c_pay = function ( $level ) use ( $wpdb ) {
		return (float) $wpdb->get_var( $wpdb->prepare( "SELECT initial_payment FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $level ) );
	};
	$tp15c_pages = function ( $level ) use ( $wpdb ) {
		return array_map( 'strval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d", $level ) ) );
	};
	$tp15c_map = function ( $level ) use ( $wpdb ) {
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels_groups} WHERE level = %d", $level ) );
	};
	update_post_meta( $c15n, 'tutor_course_selling_option', 'one_time' ); update_post_meta( $c15n, 'tutor_course_price', 9 ); delete_post_meta( $c15n, 'tutor_course_sale_price' ); delete_post_meta( $c15n, '_tutorpress_pmpro_levels' );
	$inv( 'auto_create_one_time_level', $c15n, 'course' );
	if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$ns15 = (int) ( array_map( 'intval', (array) get_post_meta( $c15n, '_tutorpress_pmpro_levels', true ) )[0] ?? 0 );
	$gn15 = (int) get_post_meta( $c15n, '_tutorpress_pmpro_group_id', true ); tutorpress_pmpro_lds_assert( $ns15 > 0 && 9.0 === $tp15c_pay( $ns15 ) && 9.0 === (float) get_pmpro_membership_level_meta( $ns15, 'tutorpress_regular_price', true ) && 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d AND meta_key = %s", $ns15, 'tutorpress_sale_price' ) ) && array( (string) $c15n ) === $tp15c_pages( $ns15 ) && $gn15 > 0 && 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels_groups} WHERE `group` = %d AND level = %d", $gn15, $ns15 ) ) && 1 === $tp15c_map( $ns15 ), '15c-nosale' );
	update_post_meta( $c15v, 'tutor_course_selling_option', 'one_time' ); update_post_meta( $c15v, 'tutor_course_price', 9 ); update_post_meta( $c15v, 'tutor_course_sale_price', 4 ); delete_post_meta( $c15v, '_tutorpress_pmpro_levels' );
	$inv( 'auto_create_one_time_level', $c15v, 'course' );
	if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$vs15 = (int) ( array_map( 'intval', (array) get_post_meta( $c15v, '_tutorpress_pmpro_levels', true ) )[0] ?? 0 );
	$gv15 = (int) get_post_meta( $c15v, '_tutorpress_pmpro_group_id', true ); tutorpress_pmpro_lds_assert( $vs15 > 0 && 9.0 === $tp15c_pay( $vs15 ) && 9.0 === (float) get_pmpro_membership_level_meta( $vs15, 'tutorpress_regular_price', true ) && 4.0 === (float) get_pmpro_membership_level_meta( $vs15, 'tutorpress_sale_price', true ) && array( (string) $c15v ) === $tp15c_pages( $vs15 ) && $gv15 > 0 && 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels_groups} WHERE `group` = %d AND level = %d", $gv15, $vs15 ) ) && 1 === $tp15c_map( $vs15 ), '15c-sale' );
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $lv15s, 'name' => 'tp15c-' . $lv15s, 'description' => '', 'confirmation' => '', 'initial_payment' => 3, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 1 ) );
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $lv15s, 'page_id' => $c15s ) );
	$wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $lv15s, 'meta_key' => 'tutorpress_managed', 'meta_value' => '1' ) );
	$wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $lv15s, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $c15s ) );
	$wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $lv15s, 'meta_key' => 'tutorpress_regular_price', 'meta_value' => '3' ) );
	$wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $lv15s, 'meta_key' => 'tutorpress_sale_price', 'meta_value' => '1' ) );
	update_post_meta( $c15s, 'tutor_course_selling_option', 'one_time' ); update_post_meta( $c15s, 'tutor_course_price', 9 ); update_post_meta( $c15s, 'tutor_course_sale_price', 4 ); update_post_meta( $c15s, '_tutorpress_pmpro_levels', array( $lv15s ) );
	if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'COMMIT' ); }
	$inv( 'auto_create_one_time_level', $c15s, 'course' );
	tutorpress_pmpro_lds_assert( array( $lv15s ) === array_map( 'intval', (array) get_post_meta( $c15s, '_tutorpress_pmpro_levels', true ) ) && 9.0 === $tp15c_pay( $lv15s ) && 9.0 === (float) get_pmpro_membership_level_meta( $lv15s, 'tutorpress_regular_price', true ) && 4.0 === (float) get_pmpro_membership_level_meta( $lv15s, 'tutorpress_sale_price', true ) && array( (string) $c15s ) === $tp15c_pages( $lv15s ) && '' === (string) get_post_meta( $c15s, '_tutorpress_pmpro_group_id', true ) && 0 === $tp15c_map( $lv15s ), '15c-survivor' );
	require_once dirname( __DIR__, 2 ) . '/includes/rest/class-pmpro-subscriptions-controller.php';
	$tp15c_ctl = new TutorPress_PMPro_Subscriptions_Controller();
	$tp15c_plans = function ( $course ) use ( $tp15c_ctl ) {
		$r = new WP_REST_Request( 'GET', '/tutorpress/v1/subscriptions' );
		$r->set_param( 'course_id', $course );
		$d = $tp15c_ctl->get_course_subscriptions( $r )->get_data();
		return (array) ( is_array( $d ) && isset( $d['data']['plans'] ) ? $d['data']['plans'] : array() );
	};
	$tp15c_plan = function ( $course, $level ) use ( $tp15c_plans ) {
		$plans = $tp15c_plans( $course );
		return ( 1 === count( $plans ) && (int) ( $plans[0]['id'] ?? 0 ) === (int) $level ) ? $plans[0] : null;
	};
	$tp15c_col = $tp15c_plan( $c15n, $ns15 );
	tutorpress_pmpro_lds_assert( is_array( $tp15c_col ) && null === $tp15c_col['sale_price'] && 9.0 === (float) $tp15c_col['enrollment_fee'] && 0.0 === (float) $tp15c_col['regular_price'], '15c-col-nosale' );
	update_pmpro_membership_level_meta( $vs15, 'sale_price', '99' );
	$tp15c_col = $tp15c_plan( $c15v, $vs15 );
	tutorpress_pmpro_lds_assert( is_array( $tp15c_col ) && 4.0 === (float) $tp15c_col['sale_price'] && 9.0 === (float) $tp15c_col['enrollment_fee'] && 0.0 === (float) $tp15c_col['regular_price'], '15c-col-sale' );
	$tp15c_col = $tp15c_plan( $c15s, $lv15s );
	tutorpress_pmpro_lds_assert( is_array( $tp15c_col ) && 4.0 === (float) $tp15c_col['sale_price'] && 9.0 === (float) $tp15c_col['enrollment_fee'] && 0.0 === (float) $tp15c_col['regular_price'], '15c-col-survivor' );
	update_pmpro_membership_level_meta( $ns15, 'tutorpress_sale_price', '9' );
	update_pmpro_membership_level_meta( $ns15, 'sale_price', '2' );
	$tp15c_col = $tp15c_plan( $c15n, $ns15 );
	tutorpress_pmpro_lds_assert( is_array( $tp15c_col ) && 2.0 === (float) $tp15c_col['sale_price'] && 9.0 === (float) $tp15c_col['enrollment_fee'] && 0.0 === (float) $tp15c_col['regular_price'], '15c-col-not-below' );
	delete_pmpro_membership_level_meta( $ns15, 'tutorpress_sale_price' );
	$tp15c_col = $tp15c_plan( $c15n, $ns15 );
	tutorpress_pmpro_lds_assert( is_array( $tp15c_col ) && 2.0 === (float) $tp15c_col['sale_price'] && 9.0 === (float) $tp15c_col['enrollment_fee'] && 0.0 === (float) $tp15c_col['regular_price'], '15c-col-legacy' );
	tutorpress_pmpro_lds_pass( '15C-fixtures' );
} catch ( Throwable $ex ) { fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $tutorpress_pmpro_lds_failed = true; } finally { $tutorpress_pmpro_lds_automatic_cleanup(); }
register_shutdown_function( $tutorpress_pmpro_lds_automatic_cleanup );
if ( $tutorpress_pmpro_lds_failed ) { exit( 1 ); }
