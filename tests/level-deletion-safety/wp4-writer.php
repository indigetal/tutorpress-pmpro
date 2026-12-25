<?php
/** WP4 writer rules: what a bundle save sells, stores and leaves alone, and the one group a course keeps. */
require_once __DIR__ . '/wp4-helpers.php';
global $wpdb; $failed = false; $posts = array(); $token = bin2hex( random_bytes( 8 ) );
$read = function ( $sql, ...$a ) use ( $wpdb ) {
	$wpdb->last_error = ''; $ids = $wpdb->get_col( $wpdb->prepare( $sql, ...$a ) );
	if ( '' !== (string) $wpdb->last_error || ! is_array( $ids ) ) { throw new RuntimeException( 'read: ' . $sql ); }
	return array_map( 'intval', $ids );
};
$lv = $wpdb->pmpro_membership_levels; $lm = $wpdb->pmpro_membership_levelmeta; $mark = array();
$lg = $wpdb->pmpro_membership_levels_groups; $gr = $wpdb->pmpro_groups; $held = array(); $level = 0;
$mine = array( $lv => array(), $gr => array() );
// Rows this run created: they carry its token in their name and have an id above the starting id.
$own = fn( $t, $above ) => $read( "SELECT id FROM {$t} WHERE name LIKE %s AND id > %d", "%{$token}%", $above );
$drop = function ( $sql, ...$a ) use ( $wpdb, &$failed ) {
	if ( false === $wpdb->query( $wpdb->prepare( $sql, ...$a ) ) ) { fwrite( STDERR, "drop: {$sql}\n" ); $failed = true; }
};
// Registers each post before asserting on it, so a failed fixture is still cleaned up.
$make = function ( $key, $type ) use ( &$posts, $token ) {
	$title = 'tpwp4-' . $key . '-' . $token;
	$id = wp_insert_post( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $title ) );
	if ( is_int( $id ) && $id > 0 ) { $posts[ $key ] = $id; $GLOBALS['tpwp4']['posts'][] = $id; }
	tutorpress_pmpro_lds_assert( isset( $posts[ $key ] ), 'post-' . $key ); tpwp4_commit();
};
try {
	$make( 'part', 'courses' ); $make( 'free', 'course-bundle' ); $make( 'both', 'course-bundle' );
	$make( 'kept', 'courses' );
	// Nothing may already link a level or group to these posts: reconcile would act on it.
	foreach ( $posts as $key => $id ) {
		$links = fn( $id ) => array_merge(
			$read( "SELECT membership_id FROM {$wpdb->pmpro_memberships_pages} WHERE page_id = %d", $id ),
			$read( "SELECT pmpro_membership_level_id FROM {$wpdb->pmpro_membership_levelmeta}
				WHERE meta_key IN ( 'tutorpress_course_id', 'tutorpress_bundle_id' ) AND meta_value = %s", (string) $id )
		);
		$linked = metadata_exists( 'post', $id, '_tutorpress_pmpro_levels' )
			|| metadata_exists( 'post', $id, '_tutorpress_pmpro_group_id' );
		tutorpress_pmpro_lds_assert( array() === $links( $id ) && ! $linked, 'preflight-' . $key );
	}
	// The included course has no level, so each bundle's course total is this 30.
	$part = $posts['part'];
	update_post_meta( $part, '_tutor_course_price_type', 'paid' ); update_post_meta( $part, 'tutor_course_price', 30 );
	update_post_meta( $posts['free'], 'bundle-course-ids', (string) $part );
	update_post_meta( $posts['both'], 'bundle-course-ids', (string) $part );
	$ok = 'paid' === get_post_meta( $part, '_tutor_course_price_type', true )
		&& 30.0 === (float) get_post_meta( $part, 'tutor_course_price', true )
		&& (string) $part === get_post_meta( $posts['free'], 'bundle-course-ids', true )
		&& (string) $part === get_post_meta( $posts['both'], 'bundle-course-ids', true );
	tutorpress_pmpro_lds_assert( $ok, 'fixture' );
	tutorpress_pmpro_lds_assert( array() === array_merge( $own( $lv, 0 ), $own( $gr, 0 ) ), 'preflight-names' );
	foreach ( array( $lv => 'id', $lm => 'meta_id', $lg => 'id', $gr => 'id' ) as $t => $key ) {
		$max[ $t ] = $read( "SELECT COALESCE( MAX( {$key} ), 0 ) FROM {$t} WHERE {$key} > %d", 0 )[0];
	}
	$mark = $max; $free = $posts['free'];
	update_post_meta( $free, '_tutor_course_price_type', 'paid' ); update_post_meta( $free, 'tutor_course_price', 20 );
	update_post_meta( $free, 'tutor_course_selling_option', 'one_time' );
	$init = ( new ReflectionClass( '\TUTORPRESS_PMPRO\Init' ) )->newInstanceWithoutConstructor();
	$init->path = WP_PLUGIN_DIR . '/tutorpress-pmpro/'; $init->reconcile_bundle_levels( $free ); tpwp4_commit();
	$ids = $own( $lv, $mark[ $lv ] ); $level = $ids[0] ?? 0; $group = $own( $gr, $mark[ $gr ] );
	$on = "SELECT id FROM {$lv} WHERE id = %d AND initial_payment = 20 AND allow_signups = 1";
	$ok = 1 === count( $ids )
		&& $ids === get_post_meta( $free, '_tutorpress_pmpro_levels', true )
		&& $ids === $read( $on, $level )
		&& (string) $free === get_pmpro_membership_level_meta( $level, 'tutorpress_bundle_id', true )
		&& 1 === count( $group )
		&& $group === $read( "SELECT `group` FROM {$lg} WHERE level = %d", $level )
		&& $group[0] === (int) get_post_meta( $free, '_tutorpress_pmpro_group_id', true );
	tutorpress_pmpro_lds_assert( $ok, 'seed' );
	$held = array( tpwp4_user( 1 ), $level ); tpwp4_member( $held[0], $held[1], null );
	$save = function ( $post, $price_type ) use ( $init ) {
		update_post_meta( $post, '_tutor_course_price_type', $price_type );
		$init->reconcile_bundle_levels( $post ); tpwp4_commit();
	};
	$type = fn( $post ) => get_post_meta( $post, '_tutor_course_price_type', true );
	$col = fn( $c ) => $wpdb->get_var( $wpdb->prepare( "SELECT {$c} FROM {$lv} WHERE id = %d", $level ) );
	$sale = fn() => $col( 'allow_signups' ) . ':'
		. get_pmpro_membership_level_meta( $level, 'tutorpress_signups_off_by', true );
	$same = fn() => $ids === $own( $lv, 0 ) && $ids === get_post_meta( $free, '_tutorpress_pmpro_levels', true );
	$save( $free, 'free' ); $got = array( 'free' => array( $sale(), $type( $free ), $same() ) );
	// Reconcile drops a missing id from the list, so an absent list proves this save ran and inserted nothing.
	$both = $posts['both']; $gone = $level + 1000000;
	update_post_meta( $both, 'tutor_course_selling_option', 'both' );
	update_post_meta( $both, '_tutor_course_price_type', 'free' );
	update_post_meta( $both, '_tutorpress_pmpro_levels', array( $gone ) );
	$ok = array( $gone ) === get_post_meta( $both, '_tutorpress_pmpro_levels', true )
		&& array() === $read( "SELECT id FROM {$lv} WHERE id = %d", $gone )
		&& 'both' === get_post_meta( $both, 'tutor_course_selling_option', true )
		&& 'free' === $type( $both )
		&& (float) get_post_meta( $both, 'tutor_course_price', true ) <= 0;
	tutorpress_pmpro_lds_assert( $ok, 'both-fixture' );
	$save( $both, 'free' ); $none = ! metadata_exists( 'post', $both, '_tutorpress_pmpro_levels' );
	$got['both'] = array( $type( $both ), $none && $same() );
	$save( $free, 'paid' ); $got['back'] = array( $sale(), (float) $col( 'initial_payment' ), $same() );
	$want = array(
		'free' => array( '0:switch', 'free', true ),
		'both' => array( 'free', true ),
		'back' => array( '1:', 20.0, true ),
	);
	$seen = wp_json_encode( $got, JSON_PRESERVE_ZERO_FRACTION );
	tutorpress_pmpro_lds_assert( $want === $got, 'bundle-free ' . $seen );
	// The included course's price is the course total. Returns every level this run created except the seed.
	$total = function ( $price, $option ) use ( $part, $both, $save, $own, $lv, $ids ) {
		update_post_meta( $part, 'tutor_course_price', $price );
		update_post_meta( $both, 'tutor_course_selling_option', $option ); $save( $both, 'paid' );
		return array_values( array_diff( $own( $lv, 0 ), $ids ) );
	};
	$paid = "SELECT id FROM {$lv} WHERE id = %d AND initial_payment = %d AND allow_signups = 1";
	$at = fn( $new, $price ) => 1 === count( $new ) && $new === $read( $paid, $new[0], $price )
		&& $new === get_post_meta( $both, '_tutorpress_pmpro_levels', true )
		&& (string) $both === get_pmpro_membership_level_meta( $new[0], 'tutorpress_bundle_id', true );
	update_post_meta( $both, '_tutorpress_pmpro_levels', array( $gone ) );
	$ok = array( $gone ) === get_post_meta( $both, '_tutorpress_pmpro_levels', true );
	tutorpress_pmpro_lds_assert( $ok, 'zero-fixture' );
	$got = array( 'zero' => array( $total( 0, 'both' ), metadata_exists( 'post', $both, '_tutorpress_pmpro_levels' ) ) );
	$new = $total( 30, 'both' ); $got['insert'] = $at( $new, 30 );
	$got['reprice'] = $new === $total( 45, 'all' ) && $at( $new, 45 );
	$got['sale'] = metadata_exists( 'post', $both, 'tutor_course_sale_price' );
	$want = array( 'zero' => array( array(), false ), 'insert' => true, 'reprice' => true, 'sale' => false );
	tutorpress_pmpro_lds_assert( $want === $got, 'bundle-total ' . wp_json_encode( $got ) );
	// PMPro ends a member's other levels in a group at checkout, so every switch must keep the course's one group.
	$kept = $posts['kept']; $meta = fn( $key ) => get_post_meta( $kept, $key, true ); $now = array();
	$old = array( $lv => $own( $lv, 0 ), $gr => $own( $gr, 0 ) );
	$once = array( 'one_time', 20, 1 );
	$steps = array( $once, array( 'subscription', 20, 0 ), $once, array( 'both', 25, 1 ) );
	foreach ( $steps as $n => list( $option, $price, $count ) ) {
		update_post_meta( $kept, '_tutor_course_price_type', 'paid' );
		update_post_meta( $kept, 'tutor_course_price', $price );
		update_post_meta( $kept, 'tutor_course_selling_option', $option );
		$ok = 'paid' === $type( $kept ) && $option === $meta( 'tutor_course_selling_option' );
		tutorpress_pmpro_lds_assert( $ok, 'kept-fixture ' . $option );
		$init->reconcile_course_levels( $kept ); tpwp4_commit(); $was = $now;
		$now = array_values( array_diff( $own( $lv, $mark[ $lv ] ), $old[ $lv ] ) );
		$groups = array_values( array_diff( $own( $gr, $mark[ $gr ] ), $old[ $gr ] ) );
		array_push( $mine[ $lv ], ...$now ); array_push( $mine[ $gr ], ...$groups );
		if ( 0 === $n ) { $first = $now[0] ?? 0; $home = $groups[0] ?? 0; }
		$got = array(
			'group' => $home > 0 && array( $home ) === $groups,
			'stored' => (string) $home === $meta( '_tutorpress_pmpro_group_id' ),
			'levels' => $count === count( $now ) && $now === ( $meta( '_tutorpress_pmpro_levels' ) ?: array() ),
			'mapped' => $now === $read( "SELECT level FROM {$lg} WHERE `group` = %d", $home ),
			'price' => $now === $read( $paid, $now[0] ?? 0, $price ),
			'first' => ( 0 === $n ? $now : array() ) === $read( "SELECT id FROM {$lv} WHERE id = %d", $first ),
			'same' => 3 !== $n || $now === $was,
		);
		tutorpress_pmpro_lds_assert( ! in_array( false, $got, true ), "group-kept {$option} " . wp_json_encode( $got ) );
	}
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	tutorpress_pmpro_lds_pass( 'wp4-writer' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally {
	try { tpwp4_commit();
		// The member pair, the seeded level and the ids in $mine are cleaned even if their own row is gone.
		$member = "DELETE FROM {$wpdb->pmpro_memberships_users} WHERE user_id = %d AND membership_id = %d";
		if ( $held ) { $drop( $member, ...$held ); }
		if ( $mark ) {
			$levels = array_unique( array_filter( array( $level, ...$mine[ $lv ], ...$own( $lv, $mark[ $lv ] ) ) ) );
			$groups = array_unique( array( ...$mine[ $gr ], ...$own( $gr, $mark[ $gr ] ) ) );
			$pair = "DELETE FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d AND page_id = %d";
			foreach ( $levels as $id ) {
				foreach ( $posts as $pid ) { $drop( $pair, $id, $pid ); }
				$drop( "DELETE FROM {$lg} WHERE level = %d AND id > %d", $id, $mark[ $lg ] );
				$drop( "DELETE FROM {$lm} WHERE pmpro_membership_level_id = %d AND meta_id > %d", $id, $mark[ $lm ] );
				$drop( "DELETE FROM {$lv} WHERE id = %d AND name LIKE %s", $id, "%{$token}%" );
			}
			foreach ( $groups as $id ) {
				$drop( "DELETE FROM {$lg} WHERE `group` = %d AND id > %d", $id, $mark[ $lg ] );
				$drop( "DELETE FROM {$gr} WHERE id = %d AND name LIKE %s", $id, "%{$token}%" );
			}
			$left = array_merge( $own( $lv, 0 ), $own( $gr, 0 ), ...array_map( $links, array_values( $posts ) ) );
			if ( $left ) { throw new RuntimeException( 'left behind: ' . implode( ',', $left ) ); }
		}
	} catch ( Throwable $ex ) { fwrite( STDERR, 'cleanup: ' . $ex->getMessage() . "\n" ); $failed = true; }
	tpwp4_commit(); tpwp4_cleanup();
}
if ( $failed ) { exit( 1 ); }
