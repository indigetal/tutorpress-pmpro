<?php
/** Catches a save that stores a wrong expiration on a one-time level, which would end paid access early or never. */
require_once __DIR__ . '/wp4-helpers.php';
require_once __DIR__ . '/wp6-helpers.php';
tpwp6_run( function () {
	$init = ( new ReflectionClass( '\TUTORPRESS_PMPRO\Init' ) )->newInstanceWithoutConstructor();
	$init->path = dirname( __DIR__, 2 ) . '/';
	foreach ( array( 'courses' => 'course', 'course-bundle' => 'bundle' ) as $type => $kind ) {
		$post = tpwp4_base() + ( 'course' === $kind ? 1 : 2 ); $level = $post + 30;
		// No price is set, so these also show that the expiration doesn't wait for one.
		tpwp4_post( $post, $type, 'publish', 'one_time' ); tpwp4_level( $level, 0, 0, 1, '' );
		tpwp6_note( 'levels', $level ); update_post_meta( $post, '_tutor_course_price_type', 'paid' );
		update_pmpro_membership_level_meta( $level, "tutorpress_{$kind}_id", $post ); tpwp4_page( $level, $post );
		if ( 'bundle' === $kind ) {
			$group = (int) pmpro_create_level_group( 'tpwp6-' . $post ); tpwp6_note( 'groups', $group );
			pmpro_add_level_to_group( $level, $group ); update_post_meta( $post, '_tutorpress_pmpro_group_id', $group );
		}
		$check = function ( $label, $want, $ctx ) use ( $init, $kind, $post, $level ) {
			$init->{"reconcile_{$kind}_levels"}( $post, $ctx ); $got = tpwp6_stored( $level );
			tutorpress_pmpro_lds_assert( $want === $got, "$kind-$label: $got" );
		};
		$edit = array( 'type' => 'duration', 'number' => 3, 'period' => 'Month' );
		$check( 'no-member', '3|Month|none', array( 'expiration' => $edit ) );
		tpwp4_member( $post + 60, $level, null ); // No account has this id, so there is no user to clean up.
		$edit = array( 'type' => 'date', 'pattern' => '2031-12-31' );
		$check( 'member', '3|Month|2031-12-31', array( 'expiration' => $edit ) );
		$check( 'no-edit', '3|Month|2031-12-31', array() );
		tpwp4_page( $level, $post + 90 ); // Now another post links to the level too, so this save may not write it.
		$check( 'shared', '3|Month|2031-12-31', array( 'expiration' => array( 'type' => 'none' ) ) );
	}
	// Levels that reconcile creates. They come last: their generated ids could otherwise take a fixed id used above.
	foreach ( array( 'courses' => 'course', 'course-bundle' => 'bundle' ) as $type => $kind ) {
		$post = tpwp4_base() + ( 'course' === $kind ? 11 : 12 ); tpwp4_post( $post, $type, 'publish', '' );
		update_post_meta( $post, '_tutor_course_price_type', 'paid' ); update_post_meta( $post, 'tutor_course_price', 9 );
		$save = function ( $option, $edit = null ) use ( $init, $kind, $post ) {
			update_post_meta( $post, 'tutor_course_selling_option', $option );
			$init->{"reconcile_{$kind}_levels"}( $post, array( 'expiration' => $edit ) ); tpwp4_commit();
			return (int) ( ( (array) get_post_meta( $post, '_tutorpress_pmpro_levels', true ) )[0] ?? 0 );
		};
		$again = function ( $old, $edit = null ) use ( $save, $kind ) {
			global $wpdb; $save( 'subscription' );
			$count = "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels} WHERE id = %d"; // Null if the read fails.
			tutorpress_pmpro_lds_assert( '0' === $wpdb->get_var( $wpdb->prepare( $count, $old ) ), "$kind-deleted" );
			return $save( 'one_time', $edit );
		};
		$id = $save( 'one_time', array( 'type' => 'duration', 'number' => 3, 'period' => 'Month' ) );
		tutorpress_pmpro_lds_assert( '3|Month|none' === tpwp6_stored( $id ), "$kind-new-duration" );
		$id = $again( $id );
		tutorpress_pmpro_lds_assert( '0|0|none' === tpwp6_stored( $id ), "$kind-recreated-off" );
		$id = $again( $id, array( 'type' => 'date', 'pattern' => '2031-12-31' ) );
		tutorpress_pmpro_lds_assert( '0|0|2031-12-31' === tpwp6_stored( $id ), "$kind-new-date" );
	}
	tutorpress_pmpro_lds_pass('wp6-expiration-one-time' );
} );
