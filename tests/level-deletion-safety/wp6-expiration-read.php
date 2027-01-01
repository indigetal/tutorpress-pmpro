<?php
/** Catches a read that shows the wrong expiration, which the next edit would store on the level. */
require_once __DIR__ . '/wp4-helpers.php';
require_once __DIR__ . '/wp6-helpers.php';
use TUTORPRESS_PMPRO\PMPro_Level_Expiration as Store;
use TUTORPRESS_PMPRO\PMPro_Level_Sale_Rule as Rule;
tpwp6_run( function () {
	$init = ( new ReflectionClass( '\TUTORPRESS_PMPRO\Init' ) )->newInstanceWithoutConstructor();
	$init->path = dirname( __DIR__, 2 ) . '/';
	global $wpdb; $cases = array( // Number, period and date as Edit Level stores them, then what the read returns.
		'off'           => array( 0, '0', '', array( 'none', 0, 'Month', '' ) ),
		'duration'      => array( 3, 'Week', '', array( 'duration', 3, 'Week', '' ) ),
		'duration-zero' => array( 0, 'Day', '', array( 'none', 0, 'Day', '' ) ),
		'date'          => array( 3, 'Week', 'Y-12-31', array( 'date', 3, 'Week', 'Y-12-31' ) ),
	);
	foreach ( array( 'course' => 'courses', 'bundle' => 'course-bundle' ) as $kind => $type ) {
		$post = tpwp4_base() + ( 'course' === $kind ? 1 : 2 ); tpwp4_post( $post, $type, 'publish', 'one_time' );
		$check = fn( $label, $want ) => tutorpress_pmpro_lds_assert( $want === ( method_exists( Store::class, 'read' )
			? array_values( Store::read( $post ) ) : null ), "$label $kind" );
		$check( 'no-level', array( 'none', 0, 'Month', '', 0 ) );
		update_post_meta( $post, '_tutor_course_price_type', 'paid' ); // Without it, reconcile can take the free branch.
		$markers = array( 10 => 'retire', 14 => 'switch', 16 => 'create', 30 => '', 20 => 'unpublish' );
		foreach ( $markers as $add => $marker ) { // The last one is shown.
			$id = $post + $add; tpwp4_level( $id, 0, 0, (int) ( '' === $marker ), $marker ); tpwp6_note( 'levels', $id );
			update_pmpro_membership_level_meta( $id, "tutorpress_{$kind}_id", $post );
		}
		foreach ( $cases as $label => list( $number, $period, $date, $want ) ) {
			$columns = array( 'expiration_number' => $number, 'expiration_period' => $period );
			$wpdb->update( $wpdb->pmpro_membership_levels, $columns, array( 'id' => $id ) );
			unset( $GLOBALS['pmpro_levels'][ $id ] ); if ( $date ) { update_option( "pmprosed_$id", $date, false ); }
			$check( $label, array_merge( $want, array( $id ) ) );
		}
		$GLOBALS['pmpro_levels'][ $id ] = false; $check( 'unreadable', array( 'none', 0, 'Month', '', 0 ) );
		Rule::set_marker( $post + 20, 'retire' ); Rule::set_marker( $post + 30, 'retire' );
		$id = $post + 14; update_option( "pmprosed_$id", 'Y-06-30', false );
		$check( 'preview', array( 'date', 0, 'Month', 'Y-06-30', $id ) );
		$init->{"reconcile_{$kind}_levels"}( $post );
		$sql = "SELECT allow_signups FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
		$on = '1' === $wpdb->get_var( $wpdb->prepare( $sql, $id ) ) && '' === Rule::get_marker( $id );
		tutorpress_pmpro_lds_assert( $on, "turned-on $kind" );
		$check( 'reactivated', array( 'date', 0, 'Month', 'Y-06-30', $id ) );
		Rule::set_marker( $id, 'retire' ); $check( 'preview-create', array( 'none', 0, 'Month', '', $post + 16 ) );
		Rule::set_marker( $post + 16, 'retire' ); $check( 'retired', array( 'none', 0, 'Month', '', 0 ) );
	}
	tutorpress_pmpro_lds_pass( 'wp6-expiration-read' );
} );
