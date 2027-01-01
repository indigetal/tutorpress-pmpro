<?php
require_once __DIR__ . '/bootstrap.php';
require_once dirname( __DIR__, 2 ) . '/includes/utilities/class-pmpro-level-removal-state.php';
require_once dirname( __DIR__, 2 ) . '/includes/utilities/class-pmpro-level-cleanup.php';
$lid = 980000000 + (int) getmypid();
try {
	tutorpress_pmpro_lds_require_local_site();
	global $wpdb;
	$p = $lid + 1;
	wp_insert_post( array( 'import_id' => $p, 'post_type' => 'courses', 'post_status' => 'draft', 'post_title' => 'tp1d-' . $p ) );
	$GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $p;
	$u = $lid + 2; $x = $lid + 3; $r = $lid + 5;
	foreach ( array( $u, $x ) as $id ) { wp_insert_post( array( 'import_id' => $id, 'post_type' => 'courses', 'post_status' => 'draft', 'post_title' => 'tp1d2-' . $id ) ); $GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $id; }
	$lv = function( $id, $ba, $cn ) use ( $wpdb ) { $wpdb->insert( $wpdb->pmpro_membership_levels, array( 'id' => $id, 'name' => 'tp1d2-' . $id, 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => $ba, 'cycle_number' => $cn, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'allow_signups' => 0 ) ); };
	$lv( $lid, 0, 0 ); $lv( $r, 5, 1 );
	$lm = $wpdb->pmpro_membership_levelmeta;
	$b = $lid + 4;
	wp_insert_post( array( 'import_id' => $b, 'post_type' => 'course-bundle', 'post_status' => 'draft', 'post_title' => 'tp6d3-' . $b ) );
	$GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $b;
	$e = $lid + 7;
	$ac  = new \TUTORPRESS_PMPRO\Access\Access_Checker();
	$uid = $lid + 6;
	$ckp = 'course_' . $p . '_user_' . $uid . '_access';
	$ckx = 'course_' . $x . '_user_' . $uid . '_access';
	$wpdb->insert( $wpdb->pmpro_memberships_users, array( 'user_id' => $uid, 'membership_id' => $lid, 'status' => 'active', 'code_id' => 0, 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'startdate' => '2000-01-01 00:00:00' ) );
	$GLOBALS['tutorpress_pmpro_lds_reg']['cache'][] = array( 'user_' . $uid . '_levels_active', 'pmpro' );
	$GLOBALS['tutorpress_pmpro_lds_reg']['cache'][] = array( $ckp, 'tutorpress_pmpro' );
	$GLOBALS['tutorpress_pmpro_lds_reg']['cache'][] = array( $ckx, 'tutorpress_pmpro' );
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $lid, 'page_id' => $x ) );
	$ax1 = $ac->has_course_access( $x, $uid );
	$ax2 = $ac->has_course_access( $x, $uid );
	tutorpress_pmpro_lds_assert( true === $ax1 && true === $ax2, 'ac-unmarked' );
	wp_cache_set( $ckx, false, 'tutorpress_pmpro', 300 );
	tutorpress_pmpro_lds_assert( true === $ac->has_course_access( $x, $uid ), 'ac-false' );
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $lid, 'page_id' => $p ) );
	wp_cache_delete( $ckp, 'tutorpress_pmpro' );
	$pg = "SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d";
	tutorpress_pmpro_lds_assert(
		true === $ac->has_course_access( $p, $uid )
			&& (string) $p === (string) $wpdb->get_var( $wpdb->prepare( $pg, $lid, $p ) ),
		'ac-retire'
	);
	tutorpress_pmpro_lds_pass( 'has_course_access unmarked cache and retired holder' );
	wp_cache_delete( $ckp, 'tutorpress_pmpro' );
	$lv( $e, 0, 0 );
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $e, 'page_id' => $p ) );
	$wpdb->insert( $wpdb->pmpro_memberships_users, array( 'user_id' => $uid, 'membership_id' => $e, 'status' => 'active', 'code_id' => 0, 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => 'Month', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'startdate' => '2000-01-01 00:00:00' ) );
	wp_cache_delete( 'user_' . $uid . '_levels_active', 'pmpro' );
	$ai  = $ac->has_course_access( $p, $uid );
	tutorpress_pmpro_lds_assert(
		true === $ai
			&& (string) $p === (string) $wpdb->get_var( $wpdb->prepare( $pg, $lid, $p ) )
			&& (string) $p === (string) $wpdb->get_var( $wpdb->prepare( $pg, $e, $p ) ),
		'ac-indep'
	);
	$wpdb->delete( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $e, 'page_id' => $p ), array( '%d', '%d' ) );
	$wpdb->delete( $wpdb->pmpro_memberships_users, array( 'membership_id' => $e, 'user_id' => $uid ), array( '%d', '%d' ) );
	wp_cache_delete( 'user_' . $uid . '_levels_active', 'pmpro' );
	$enr = wp_insert_post( array( 'post_type' => 'tutor_enrolled', 'post_status' => 'completed', 'post_parent' => $p, 'post_author' => $uid, 'post_title' => 'tp8b2-' . $p ) );
	$GLOBALS['tutorpress_pmpro_lds_reg']['posts'][] = $enr;
	update_post_meta( $enr, '_tutorpress_pmpro_membership_enrollment', 1 );
	wp_cache_delete( $ckp, 'tutorpress_pmpro' );
	tutorpress_pmpro_lds_assert( false === $ac->should_deny_membership_enrollment( $p, $uid ) && true === $ac->has_course_access( $p, $uid ), 'ac-deny-rt' );
	tutorpress_pmpro_lds_pass( 'has_course_access independent invalid and stored enrollment' );
	$wpdb->delete( $wpdb->pmpro_memberships_pages, array( 'page_id' => $b ), array( '%d' ) );
	$wpdb->delete( $wpdb->pmpro_membership_levelmeta, array( 'meta_key' => 'tutorpress_bundle_id', 'meta_value' => (string) $b ), array( '%s', '%s' ) );
	$wpdb->delete( $wpdb->postmeta, array( 'post_id' => $b, 'meta_key' => '_tutorpress_pmpro_levels' ), array( '%d', '%s' ) );
	wp_cache_delete( $b, 'post_meta' );
	update_post_meta( $b, '_tutor_course_price_type', 'paid' );
	update_post_meta( $b, 'tutor_course_selling_option', 'one_time' );
	update_post_meta( $b, '_tutorpress_pmpro_levels', array( $lid ) );
	update_pmpro_membership_level_meta( $lid, 'tutorpress_bundle_id', $b );
	// Put both objects on sale with $e open and $lid closed. Direct writes, so no status hook reconciles the levels.
	foreach ( array( $b, $p ) as $id ) {
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'publish' ), array( 'ID' => $id ) );
		clean_post_cache( $id );
	}
	$wpdb->update( $wpdb->pmpro_membership_levels, array( 'allow_signups' => 1 ), array( 'id' => $e ) );
	unset( $GLOBALS['pmpro_levels'][ $e ] );
	do_action( 'rest_api_init' );
	tutorpress_pmpro_lds_assert( false === apply_filters( 'is_course_purchasable', false, $b ), 'fe-marked' );
	update_post_meta( $b, '_tutorpress_pmpro_levels', array( $lid, $e ) );
	tutorpress_pmpro_lds_assert( true === apply_filters( 'is_course_purchasable', false, $b ), 'fe-open' );
	$html = apply_filters( 'tutor/course/single/entry-box/purchasable', '', $b );
	$mk   = (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $lid ) );
	$op   = (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $e ) );
	tutorpress_pmpro_lds_assert( '' !== $mk && '' !== $op && false === strpos( $html, $mk ) && false === strpos( $html, '?level=' . $lid ) && false !== strpos( $html, $op ) && false !== strpos( $html, '?level=' . $e ), 'fe-render' );
	tutorpress_pmpro_lds_pass( 'frontend sale filter' );
	$wpdb->update( $wpdb->pmpro_membership_levels, array( 'description' => 'tp10c-marked', 'initial_payment' => 11 ), array( 'id' => $lid ), array( '%s', '%f' ), array( '%d' ) );
	$wpdb->update( $wpdb->pmpro_membership_levels, array( 'description' => 'tp10c-open', 'initial_payment' => 22 ), array( 'id' => $e ), array( '%s', '%f' ), array( '%d' ) );
	unset( $GLOBALS['pmpro_levels'][ $lid ], $GLOBALS['pmpro_levels'][ $e ] );
	$mp  = number_format_i18n( 11, 2 );
	$opx = number_format_i18n( 22, 2 );
	$has = function( $html, $id, $name, $desc, $amt ) {
		$html = (string) $html;
		return '' !== $name && false !== strpos( $html, $name ) && false !== strpos( $html, $desc ) && false !== strpos( $html, $amt ) && false !== strpos( $html, 'TUTORPRESS_PMPRO_level_radio_' . $id ) && false !== strpos( $html, '?level=' . $id );
	};
	$miss = function( $html, $id, $name, $desc, $amt ) {
		$html = (string) $html;
		return false === strpos( $html, $name ) && false === strpos( $html, $desc ) && false === strpos( $html, $amt ) && false === strpos( $html, 'TUTORPRESS_PMPRO_level_radio_' . $id ) && false === strpos( $html, '?level=' . $id );
	};
	update_post_meta( $b, '_tutorpress_pmpro_levels', array( $lid, $e ) );
	$bh = apply_filters( 'tutor/course/single/entry-box/purchasable', '', $b );
	tutorpress_pmpro_lds_assert( $has( $bh, $e, $op, 'tp10c-open', $opx ) && $miss( $bh, $lid, $mk, 'tp10c-marked', $mp ), 'fe-bundle' );
	$wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $e, 'meta_key' => 'tutorpress_bundle_id', 'meta_value' => (string) $b ) );
	delete_pmpro_membership_level_meta( $lid, 'tutorpress_bundle_id' );
	$bi = apply_filters( 'tutor_course_mini_info', array( 'plans' => array( array( 'id' => (string) $lid ) ) ), get_post( $b ) );
	$bp = ( isset( $bi['plans'] ) && is_array( $bi['plans'] ) ) ? $bi['plans'] : array();
	tutorpress_pmpro_lds_assert( 1 === count( $bp ) && $e === (int) $bp[0]['id'] && 'tp10c-open' === $bp[0]['description'] && 22.0 === (float) $bp[0]['enrollment_fee'], 'be-bundle' );
	update_post_meta( $p, '_tutor_course_price_type', 'paid' );
	update_post_meta( $p, 'tutor_course_selling_option', 'one_time' );
	update_post_meta( $p, '_tutorpress_pmpro_levels', array( $lid, $e ) );
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $e, 'page_id' => $p ) );
	update_pmpro_membership_level_meta( $lid, 'tutorpress_course_id', $p );
	$ch = apply_filters( 'tutor/course/single/entry-box/purchasable', '', $p );
	tutorpress_pmpro_lds_assert( $has( $ch, $e, $op, 'tp10c-open', $opx ) && $miss( $ch, $lid, $mk, 'tp10c-marked', $mp ), 'fe-course' );
	$wpdb->insert( $lm, array( 'pmpro_membership_level_id' => $e, 'meta_key' => 'tutorpress_course_id', 'meta_value' => (string) $p ) );
	delete_pmpro_membership_level_meta( $lid, 'tutorpress_course_id' );
	$ci = apply_filters( 'tutor_course_mini_info', array( 'plans' => array( array( 'id' => (string) $lid ) ) ), get_post( $p ) );
	$cp = ( isset( $ci['plans'] ) && is_array( $ci['plans'] ) ) ? $ci['plans'] : array();
	tutorpress_pmpro_lds_assert( 1 === count( $cp ) && $e === (int) $cp[0]['id'] && 'tp10c-open' === $cp[0]['description'] && 22.0 === (float) $cp[0]['enrollment_fee'], 'be-course' );
	$cr = apply_filters( 'tutor_rest_course_single_post', (object) array( 'ID' => $p, 'price' => 'tp10c-rest' ) );
	tutorpress_pmpro_lds_assert( is_object( $cr ) && 22.0 === (float) $cr->price, 'be-course-price' );
	tutorpress_pmpro_lds_pass( 'sale provider regression' );
	$wpdb->delete( $lm, array( 'pmpro_membership_level_id' => $e, 'meta_key' => 'tutorpress_bundle_id' ), array( '%d', '%s' ) );
	$wpdb->delete( $lm, array( 'pmpro_membership_level_id' => $e, 'meta_key' => 'tutorpress_course_id' ), array( '%d', '%s' ) );
	wp_cache_delete( $e, 'pmpro_membership_level_meta' );
	global $wp_filter;
	$sale = false;
	$hook = $wp_filter['pmpro_checkout_level'];
	if ( isset( $hook->callbacks[10] ) ) {
		foreach ( $hook->callbacks[10] as $cb ) {
			$fn = $cb['function'];
			if ( is_array( $fn ) && is_object( $fn[0] ) && $fn[0] instanceof \TUTORPRESS_PMPRO\Pricing\Sale_Price_Handler && 'filter_checkout_level_sale_price' === $fn[1] ) {
				$sale = true;
			}
		}
	}
	tutorpress_pmpro_lds_assert( true === $sale, 'ck-hook' );
} catch ( Throwable $e ) { exit( 1 ); } finally { global $wpdb; if ( '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' ) ) { $wpdb->query( 'ROLLBACK' ); } unset( $GLOBALS['tutorpress_pmpro_lds_in_txn'], $GLOBALS['tutorpress_pmpro_lds_lock'], $GLOBALS['tutorpress_pmpro_lds_object_lock'], $GLOBALS['tutorpress_pmpro_lds_txn'], $GLOBALS['tutorpress_pmpro_lds_flush_group'], $GLOBALS['tutorpress_pmpro_lds_inject'], $GLOBALS['tutorpress_pmpro_lds_injecting'] ); foreach ( $GLOBALS['tutorpress_pmpro_lds_reg']['wpdb'] as $prop => $v ) { $wpdb->$prop = $v; } $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels} WHERE id IN ( %d, %d, %d )", $lid, $lid + 5, $lid + 7 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id IN ( %d, %d, %d )", $lid, $lid + 5, $lid + 7 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ( %d, %d, %d, %d ) AND meta_key = %s", $lid + 1, $lid + 2, $lid + 3, $lid + 4, '_tutorpress_pmpro_level_removal_state' ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ( %d, %d ) AND meta_key = %s", $lid + 1, $lid + 4, '_tutorpress_pmpro_levels' ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s", $lid + 4, '_tutorpress_pmpro_group_id' ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_users} WHERE membership_id IN ( %d, %d, %d )", $lid, $lid + 5, $lid + 7 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id IN ( %d, %d, %d )", $lid, $lid + 5, $lid + 7 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels_groups} WHERE `group` = %d", $lid + 8 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_groups} WHERE id = %d", $lid + 8 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels} WHERE id IN ( %d, %d, %d )", $lid + 11, $lid + 12, $lid + 13 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id IN ( %d, %d, %d )", $lid + 11, $lid + 12, $lid + 13 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id IN ( %d, %d, %d )", $lid + 11, $lid + 12, $lid + 13 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels} WHERE id IN ( %d, %d, %d )", $lid + 18, $lid + 19, $lid + 20 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id IN ( %d, %d, %d )", $lid + 18, $lid + 19, $lid + 20 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levels} WHERE id IN ( %d, %d )", $lid + 23, $lid + 28 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id IN ( %d, %d )", $lid + 23, $lid + 28 ) ); $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id IN ( %d, %d )", $lid + 23, $lid + 28 ) ); tutorpress_pmpro_lds_cleanup(); }
