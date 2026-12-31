<?php
/** Catches a lost expiration write that the check calls saved, so paid access ends early or never. */
require_once __DIR__ . '/wp4-helpers.php';
require_once __DIR__ . '/wp6-helpers.php';
use TUTORPRESS_PMPRO\PMPro_Level_Expiration as Store;
tpwp6_run( function () {
	global $wpdb; $op = new TUTORPRESS_PMPRO\PMPro_Level_Resolution_Operation( tpwp4_base() );
	$id = tpwp4_base() + 2; // Only this level is altered. The one before it stays correct.
	foreach ( array( $id - 1, $id ) as $level ) {
		tpwp4_level( $level, 0, 0, 1, '' ); tpwp6_note( 'levels', $level );
		Store::write( $level, array( 'type' => 'duration', 'number' => 3, 'period' => 'Week' ), $op );
	}
	$check = function ( $label, $want ) use ( $op ) {
		$got = method_exists( Store::class, 'check' ) ? Store::check( $op ) : null;
		tutorpress_pmpro_lds_assert( $want === $got, $label ); tutorpress_pmpro_lds_pass( $label );
	};
	$check( 'stored', true );
	$wpdb->update( $wpdb->pmpro_membership_levels, array( 'expiration_number' => 6 ), array( 'id' => $id ) );
	$check( 'columns', false );
	Store::write( $id, array( 'type' => 'date', 'pattern' => '2031-12-31' ), $op );
	$check( 'stored-date', true );
	update_option( 'pmprosed_' . $id, '2030-01-01', false );
	$check( 'option-wrong', false );
	Store::write( $id, array( 'type' => 'none' ), $op );
	update_option( 'pmprosed_' . $id, '2030-01-01', false );
	$check( 'option-left', false );
	// Both levels now expect the same values, so the first one's row would also match the second.
	Store::write( $id, array( 'type' => 'duration', 'number' => 3, 'period' => 'Week' ), $op );
	$blank = fn( $sql ) => str_starts_with( $sql, 'SELECT l.' ) && str_ends_with( $sql, "= $id" ) ? '' : $sql;
	add_filter( 'query', $blank );
	try { $check( 'read-failed', false ); } finally { remove_filter( 'query', $blank ); }
	$op->expiration_targets[ $id ] = null;
	$check( 'unread', false );
	$op->expiration_targets = array();
	$check( 'none', false );
	$init = ( new ReflectionClass( '\TUTORPRESS_PMPRO\Init' ) )->newInstanceWithoutConstructor();
	$init->path = dirname( __DIR__, 2 ) . '/'; $posts = array();
	foreach ( array( 'course' => 'courses', 'bundle' => 'course-bundle' ) as $kind => $type ) {
		$posts[ $kind ] = $post = tpwp4_base() + ( 'course' === $kind ? 11 : 12 ); $level = $post + 10;
		tpwp4_post( $post, $type, 'publish', 'both' );
		update_post_meta( $post, '_tutor_course_price_type', 'paid' );
		tpwp4_level( $level, 0, 0, 1, '' ); tpwp6_note( 'levels', $level );
		update_pmpro_membership_level_meta( $level, "tutorpress_{$kind}_id", $post );
	}
	// Saves the course and the bundle. Only the first case may change what their levels store.
	$save = function ( $label, $edit, $reported, $aborted = false ) use ( $init, $posts ) {
		foreach ( $posts as $kind => $post ) {
			$op = $aborted ? null : new TUTORPRESS_PMPRO\PMPro_Level_Resolution_Operation( $post );
			$run = method_exists( $init, 'reconcile_rest_save' );
			$run = $run ? new ReflectionMethod( $init, 'reconcile_rest_save' ) : null;
			$run?->invoke( $init, $post, "reconcile_{$kind}_levels", $edit, $op );
			$ok = ( $reported ? array( $post ) : array() ) === array_column( tpwp6_reports(), 'object_id' );
			tutorpress_pmpro_lds_assert( $ok && '3|Month|none' === tpwp6_stored( $post + 10 ), "$label $kind" );
		}
		tutorpress_pmpro_lds_pass( $label );
	};
	$save( 'save-stored', array( 'type' => 'duration', 'number' => 3, 'period' => 'Month' ), false );
	$save( 'save-aborted', array( 'type' => 'none' ), true, true ); // No lock is held, so a reconcile would store Off.
	set_transient( 'tp_pmpro_lock_' . $posts['course'], 1, 60 );
	set_transient( 'tp_pmpro_lock_bundle_' . $posts['bundle'], 1, 60 );
	$save( 'save-locked', array( 'type' => 'none' ), true );
	$save( 'save-no-edit', null, false );
	foreach ( $posts as $post ) { update_post_meta( $post, 'tutor_course_selling_option', 'subscription' ); }
	$save( 'save-subscription', array( 'type' => 'none' ), false );
	$post = $posts['bundle']; delete_transient( 'tp_pmpro_lock_bundle_' . $post );
	update_post_meta( $post, 'tutor_course_selling_option', 'one_time' );
	update_post_meta( $post, '_tutor_course_price_type', 'free' );
	// Unless it is in the bundle's group, as a real one is, the level is retired instead of deleted.
	$group = (int) pmpro_create_level_group( "tpwp6-$post" ); tpwp6_note( 'groups', $group );
	pmpro_add_level_to_group( $post + 10, $group ); update_post_meta( $post, '_tutorpress_pmpro_group_id', $group );
	$args = array( $post, 'reconcile_bundle_levels', array( 'type' => 'none' ) );
	$args[] = new TUTORPRESS_PMPRO\PMPro_Level_Resolution_Operation( $post );
	( new ReflectionMethod( $init, 'reconcile_rest_save' ) )->invokeArgs( $init, $args );
	$sql = "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels} WHERE id = %d"; // Null means the read failed.
	$gone = '0' === $wpdb->get_var( $wpdb->prepare( $sql, $post + 10 ) );
	tutorpress_pmpro_lds_assert( $gone && array() === tpwp6_reports(), 'save-stored-free' );
	tutorpress_pmpro_lds_pass( 'save-stored-free' );
	tutorpress_pmpro_lds_pass( 'wp6-expiration-check' );
} );
