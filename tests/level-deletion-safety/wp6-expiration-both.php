<?php
/** Catches a both/all save that stores a wrong expiration, which would end paid access early or never. */
require_once __DIR__ . '/wp4-helpers.php';
require_once __DIR__ . '/wp6-helpers.php';
tpwp6_run( function () {
	global $wpdb;
	$init = ( new ReflectionClass( '\TUTORPRESS_PMPRO\Init' ) )->newInstanceWithoutConstructor();
	$init->path = dirname( __DIR__, 2 ) . '/';
	foreach ( array( 'courses' => 'course', 'course-bundle' => 'bundle' ) as $type => $kind ) {
		$post = tpwp4_base() + ( 'course' === $kind ? 1 : 2 ); $level = $post + 30;
		// No price is set, so these also show that the expiration doesn't wait for one.
		tpwp4_post( $post, $type, 'publish', 'course' === $kind ? 'all' : 'both' );
		update_post_meta( $post, '_tutor_course_price_type', 'paid' );
		tpwp4_level( $level, 0, 0, 1, '' ); tpwp6_note( 'levels', $level );
		update_pmpro_membership_level_meta( $level, "tutorpress_{$kind}_id", $post );
		$reconcile = array( $init, "reconcile_{$kind}_levels" );
		$reconcile( $post, array( 'expiration' => array( 'type' => 'duration', 'number' => 3, 'period' => 'Month' ) ) );
		tutorpress_pmpro_lds_assert( '3|Month|none' === tpwp6_stored( $level ), "$kind-no-member" );
		tpwp4_member( $post + 60, $level, null ); // No account has this id, so there is no user to clean up.
		$reconcile( $post, array( 'expiration' => array( 'type' => 'date', 'pattern' => '2031-12-31' ) ) );
		tutorpress_pmpro_lds_assert( '3|Month|2031-12-31' === tpwp6_stored( $level ), "$kind-member" );
		// The next save adopts this legacy level. Its lower id makes it the first level from the save after that.
		$legacy = $post + 10; tpwp4_level( $legacy, 0, 0, 1, '' ); tpwp6_note( 'levels', $legacy );
		$set = fn( $row ) => $wpdb->update( $wpdb->pmpro_membership_levels, $row, array( 'id' => $legacy ) );
		$set( array( 'name' => "tpwp4-$legacy (One-time)" ) ); tpwp4_page( $legacy, $post );
		$stored = fn() => array( tpwp6_stored( $level ), tpwp6_stored( $legacy ) );
		$reconcile( $post, array( 'expiration' => array( 'type' => 'duration', 'number' => 6, 'period' => 'Month' ) ) );
		tutorpress_pmpro_lds_assert( array( '6|Month|none', '6|Month|none' ) === $stored(), "$kind-adopted" );
		$reconcile( $post );
		$owned = \TUTORPRESS_PMPRO\PMPro_Level_Resolver::resolve( $post );
		$first = \TUTORPRESS_PMPRO\PMPro_Level_Sale_Rule::in_extras_order( $owned, 'one_time' )[0];
		$seen = ( $first - $post ) . ' ' . tpwp6_stored( $first );
		tutorpress_pmpro_lds_assert( '10 6|Month|none' === $seen, "$kind-second-save $seen" );
		$set( array( 'expiration_number' => 3 ) );
		$reconcile( $post, array( 'expiration' => array( 'type' => 'date', 'pattern' => '2031-12-31' ) ) );
		$dated = $stored();
		$reconcile( $post, array( 'expiration' => array( 'type' => 'date', 'pattern' => '' ) ) );
		tutorpress_pmpro_lds_assert(
			array( '6|Month|2031-12-31', '3|Month|2031-12-31' ) === $dated
			&& array( '6|Month|none', '3|Month|none' ) === $stored(),
			"$kind-blank-date"
		);
	}
	// Levels that reconcile creates. They come last: their generated ids could otherwise take a fixed id used above.
	$price = null;
	add_action( 'pmpro_added_membership_level', function ( $level ) use ( &$price ) {
		global $wpdb; $sql = "SELECT initial_payment FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
		$price = (float) $wpdb->get_var( $wpdb->prepare( $sql, $level->id ) );
	}, PHP_INT_MIN );
	foreach ( array( 'courses' => 'course', 'course-bundle' => 'bundle' ) as $type => $kind ) {
		$post = tpwp4_base() + ( 'course' === $kind ? 3 : 4 ); $price = null;
		tpwp4_post( $post, $type, 'publish', 'course' === $kind ? 'all' : 'both' );
		update_post_meta( $post, '_tutor_course_price_type', 'paid' ); update_post_meta( $post, 'tutor_course_price', 9 );
		$edit = array( 'type' => 'duration', 'number' => 3, 'period' => 'Month' );
		$init->{"reconcile_{$kind}_levels"}( $post, array( 'expiration' => $edit ) ); tpwp4_commit();
		$new = (int) ( ( (array) get_post_meta( $post, '_tutorpress_pmpro_levels', true ) )[0] ?? 0 );
		tutorpress_pmpro_lds_assert( '3|Month|none' === tpwp6_stored( $new ), "$kind-new-expiration" );
		// The price PMPro stored with the insert. If grouping fails, no later pricing corrects it.
		tutorpress_pmpro_lds_assert( 9.0 === $price, "$kind-new-price" );
	}
	tutorpress_pmpro_lds_pass( 'wp6-expiration-both' );
} );
