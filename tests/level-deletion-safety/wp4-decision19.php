<?php
/** WP4 Edit Level price: saving an owned one-time level on PMPro's screen sets its course's or bundle's price. */
require_once __DIR__ . '/wp4-helpers.php';
global $wpdb; $failed = false; $claim = null; $token = 'tpwp4-' . bin2hex( random_bytes( 8 ) );
$lv = $wpdb->pmpro_membership_levels; $ids = array();
$read = function ( $sql, ...$a ) use ( $wpdb ) {
	$wpdb->last_error = ''; $got = $wpdb->get_col( $a ? $wpdb->prepare( $sql, ...$a ) : $sql );
	if ( '' !== (string) $wpdb->last_error || ! is_array( $got ) ) { throw new RuntimeException( 'read: ' . $sql ); }
	return $got;
};
$one = fn( ...$a ) => (int) ( $read( ...$a )[0] ?? throw new RuntimeException( 'empty read: ' . $a[0] ) );
try {
	$post_mark = $one( "SELECT COALESCE( MAX( ID ), 0 ) FROM {$wpdb->posts}" );
	$level_mark = $one( "SELECT COALESCE( MAX( id ), 0 ) FROM {$lv}" );
	// Cleanup deletes by id, so nothing may already refer to an id above these marks.
	$refs = array( array( $wpdb->posts, 'post_parent', $post_mark ), array( $wpdb->postmeta, 'post_id', $post_mark ),
		array( $wpdb->comments, 'comment_post_ID', $post_mark ), array( $wpdb->term_relationships, 'object_id', $post_mark ),
		array( $wpdb->pmpro_memberships_pages, 'page_id', $post_mark ),
		array( $wpdb->pmpro_memberships_pages, 'membership_id', $level_mark ),
		array( $wpdb->pmpro_discount_codes_levels, 'level_id', $level_mark ),
		array( $wpdb->pmpro_membership_levelmeta, 'pmpro_membership_level_id', $level_mark ) );
	$hits = $one( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = '_tutor_instructor_course_id'
		AND CAST( meta_value AS UNSIGNED ) > %d", $post_mark );
	$hits += $one( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levelmeta} WHERE meta_key IN (
		'tutorpress_course_id', 'tutorpress_bundle_id' ) AND CAST( meta_value AS UNSIGNED ) > %d", $post_mark );
	foreach ( $refs as $ref ) { $hits += $one( 'SELECT COUNT(*) FROM %i WHERE %i > %d', ...$ref ); }
	tutorpress_pmpro_lds_assert( 0 === $hits, 'references' );
	// Registers only rows that carry this run's token and have an id above the marks.
	$own = fn( $sql, $mark ) => array_map( 'intval', $read( $sql, $token, $mark ) );
	$claim = fn() => array(
		$GLOBALS['tpwp4']['posts'] = $own( "SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND ID > %d", $post_mark ),
		$GLOBALS['tpwp4']['levels'] = $own( "SELECT id FROM {$lv} WHERE name = %s AND id > %d", $level_mark ),
	);
	foreach ( array( 'courses', 'course-bundle' ) as $type ) {
		$post = wp_insert_post( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $token ) );
		$wpdb->insert( $lv, array( 'name' => $token, 'description' => '', 'confirmation' => '', 'allow_signups' => 1 ) );
		$ids[0][] = $post; $ids[1][] = (int) $wpdb->insert_id; tpwp4_commit();
	}
	tutorpress_pmpro_lds_assert( $ids === $claim(), 'fixture' );
	// Cleanup finds levels by exact name, so it would miss one PMPro adds. This fires before PMPro writes the row.
	add_action( 'pmpro_add_membership_level', fn() => tutorpress_pmpro_lds_fail( 'unexpected insert' ) );
	foreach ( array( 'tutorpress_course_id', 'tutorpress_bundle_id' ) as $n => $key ) {
		update_post_meta( $ids[0][ $n ], 'tutor_course_price', 12 );
		update_pmpro_membership_level_meta( $ids[1][ $n ], $key, $ids[0][ $n ] );
		$wpdb->update( $lv, array( 'initial_payment' => 12 ), array( 'id' => $ids[1][ $n ] ) );
	}
	$course = $ids[0][0]; update_post_meta( $course, 'tutor_course_selling_option', 'one_time' );
	update_post_meta( $course, '_tutorpress_pmpro_levels', array( $ids[1][0] ) );
	tpwp4_page( $ids[1][0], $course );
	$paid = fn( $n ) => array_map( 'floatval', $read( "SELECT initial_payment FROM {$lv} WHERE id = %d", $ids[1][ $n ] ) );
	$price = fn( $n ) => array_map( 'floatval', $read( "SELECT meta_value FROM {$wpdb->postmeta}
		WHERE meta_key = 'tutor_course_price' AND post_id = %d", $ids[0][ $n ] ) );
	// Edit Level replaces the row, then fires the action. PMPro's cached level still holds the old price.
	foreach ( $ids[1] as $lid ) {
		$row = array( 'initial_payment' => 37.5 ) + (array) pmpro_getLevel( $lid );
		pmpro_insert_or_replace( $lv, $row, array() );
	}
	tpwp4_commit(); $want = array( array( 37.5 ), array( 37.5 ) ); $got = array( $paid( 0 ), $paid( 1 ) );
	tutorpress_pmpro_lds_assert( $want === $got, 'edit-level rows ' . wp_json_encode( $got ) );
	$want = $got; // Both labels compare with the prices read from the saved rows.
	foreach ( $ids[1] as $lid ) {
		tutorpress_pmpro_lds_assert( 12.0 === (float) pmpro_getLevel( $lid )->initial_payment, 'edit-level cache' );
		do_action( 'pmpro_save_membership_level', $lid );
	}
	tpwp4_commit(); $got = array( $price( 0 ), $price( 1 ) );
	tutorpress_pmpro_lds_assert( $want === $got, 'edit-level ' . wp_json_encode( $got ) );
	foreach ( (array) ( $GLOBALS['wp_filter']['pre_delete_post']->callbacks[10] ?? array() ) as $h ) {
		if ( ( $h['function'][0] ?? null ) instanceof \TUTORPRESS_PMPRO\Init ) { $init = $h['function'][0]; }
	}
	add_action( 'rest_after_insert_courses', array( $init, 'reconcile_course_levels_rest' ), 20, 3 );
	wp_set_current_user( 1 ); $req = new WP_REST_Request( 'PUT', '/wp/v2/courses/' . $course );
	$req->set_body_params( array( 'status' => 'publish' ) ); $code = rest_do_request( $req )->get_status();
	tutorpress_pmpro_lds_assert( 200 === $code, 'edit-keep save ' . $code );
	tpwp4_commit(); $got = array( $paid( 0 ), $price( 0 ) );
	tutorpress_pmpro_lds_assert( $want === $got, 'edit-keep ' . wp_json_encode( $got ) );
	tutorpress_pmpro_lds_assert( array() === $GLOBALS['tpwp4']['http'], 'no-http' );
	tutorpress_pmpro_lds_pass( 'wp4-decision19' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally {
	try {
		list( $posts, $levels ) = $claim ? $claim() : array( array(), array() ); tpwp4_commit();
		foreach ( $levels as $lid ) { foreach ( $posts as $pid ) { $GLOBALS['tpwp4']['pages'][] = array( $lid, $pid ); } }
	} catch ( Throwable $ex ) { fwrite( STDERR, "cleanup {$token}: " . $ex->getMessage() . "\n" ); $failed = true; }
	tpwp4_cleanup();
}
if ( $failed ) { exit( 1 ); }
