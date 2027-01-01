<?php
/** Catches a save that loses, invents or misplaces an expiration edit, so paid access ends at the wrong time. */
require_once __DIR__ . '/wp6-helpers.php';
tpwp6_run( function () {
	global $wpdb; $field = 'tutorpress_pmpro_expiration';
	$meta = array( 'tutor_course_price' => 33, 'tutor_course_selling_option' => 'one_time' );
	$meta['_tutor_course_price_type'] = 'paid'; $new = array( 'title' => 'new', 'status' => 'publish', 'meta' => $meta );
	$shown = fn( ...$values ) => array_combine( array( 'type', 'number', 'period', 'pattern', 'level_id' ), $values );
	foreach ( array( 'courses' => 'tp_pmpro_lock_', 'course-bundle' => 'tp_pmpro_lock_bundle_' ) as $type => $lock ) {
		$check = function ( $label, $saved, ...$want ) use ( $type, $field, &$level ) {
			$got = array( $saved['status'], tpwp6_stored( $level ), $saved['data'][ $field ] ?? null );
			$got[] = array_column( tpwp6_reports(), 'object_id' ); // Also clears them for the next check.
			$same = fn( $part, $is, $should ) => tutorpress_pmpro_lds_assert( $is === $should, "$label $part $type" );
			array_map( $same, array( 'status', 'stored', 'returned', 'reports' ), $got, $want );
		};
		$edit = array( 'type' => 'duration', 'number' => 5, 'period' => 'Year' );
		$made = tpwp6_save( $type, 0, $new + array( $field => $edit ) );
		$level = $other = array_key_last( $GLOBALS['tpwp6']['levels'] );
		$check( 'create', $made, 201, '5|Year|none', $shown( 'duration', 5, 'Year', '', $level ), array() );
		$edit = array( 'type' => 'date', 'pattern' => 'Y-12-31', 'level_id' => $other );
		$made = tpwp6_save( $type, 0, $new + array( $field => $edit ) ); $id = $made['data']['id'];
		tutorpress_pmpro_lds_assert( '5|Year|none' === tpwp6_stored( $other ), "other-level $type" );
		$level = array_key_last( $GLOBALS['tpwp6']['levels'] );
		$check( 'create-date', $made, 201, '0|0|Y-12-31', $shown( 'date', 0, 'Month', 'Y-12-31', $level ), array() );
		$put = fn( $edit ) => tpwp6_save( $type, $id, array( $field => $edit ) ); $off = array( 'type' => 'none' );
		$check( 'off', $put( $off ), 200, '0|0|none', $shown( 'none', 0, 'Month', '', $level ), array() );
		$columns = array( 'expiration_number' => 4, 'expiration_period' => 'Week' );
		$wpdb->update( $wpdb->pmpro_membership_levels, $columns, array( 'id' => $level ) );
		unset( $GLOBALS['pmpro_levels'][ $level ] ); $kept = $shown( 'duration', 4, 'Week', '', $level );
		$title = fn() => tpwp6_save( $type, $id, array( 'title' => 'tpwp6' ) );
		$check( 'title-only', $title(), 200, '4|Week|none', $kept, array() );
		$check( 'null', $put( null ), 200, '4|Week|none', $kept, array() );
		$bad = array(
			'bad-period' => array( 'type' => 'duration', 'number' => 1, 'period' => 'Decade' ),
			'no-number'  => array( 'type' => 'duration', 'period' => 'Week' ),
			'no-pattern' => array( 'type' => 'date' ), 'empty' => array(),
			'blanked'    => array( 'type' => 'date', 'pattern' => '<b>' ),
		);
		foreach ( $bad as $label => $edit ) { $check( $label, $put( $edit ), 400, '4|Week|none', null, array() ); }
		set_transient( $lock . $id, 1, 60 );
		$check( 'locked-edit', $put( $off ), 200, '4|Week|none', $kept, array( $id ) );
		$check( 'locked-title', $title(), 200, '4|Week|none', $kept, array() ); delete_transient( $lock . $id );
	}
	tutorpress_pmpro_lds_pass( 'wp6-expiration-rest' );
} );
