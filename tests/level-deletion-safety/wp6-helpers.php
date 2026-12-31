<?php
/** WP6 fixtures. Never load wp4-helpers.php here: loading it removes the REST callbacks that WP6 tests. */
require_once __DIR__ . '/bootstrap.php';
/** Deletes one post with this plugin's delete hooks off, so production can't delete levels or groups along with it. */
function tpwp6_delete_post( int $id ): void {
	$saved = array_intersect_key( $GLOBALS['wp_filter'], array( 'pre_delete_post' => 1, 'before_delete_post' => 1 ) );
	$saved = array_map( fn( $hook ) => clone $hook, $saved );
	foreach ( $saved as $name => $hook ) {
		foreach ( array_column( $hook->callbacks[10] ?? array(), 'function' ) as $call ) {
			$ours = is_array( $call ) && $call[0] instanceof \TUTORPRESS_PMPRO\Init;
			if ( $ours ) { remove_filter( $name, $call, 10 ); }
		}
	}
	try { wp_delete_post( $id, true ); }
	finally { $GLOBALS['wp_filter'] = array_replace( $GLOBALS['wp_filter'], $saved ); }
}
/** Deletes exactly these ids and returns what is left, by kind. Callers must fail unless it is an empty array. */
function tpwp6_cleanup( array $ids ): array {
	global $wpdb; $left = array();
	// Deletes inside an open transaction would look done, then be lost when the connection closes.
	$open = '1' === (string) $wpdb->get_var( 'SELECT @@session.in_transaction' );
	if ( $open ) { $wpdb->query( 'ROLLBACK' ); }
	$posts = array_unique( array_filter( array_map( 'absint', $ids['posts'] ?? array() ) ) );
	$levels = array_unique( array_filter( array_map( 'absint', $ids['levels'] ?? array() ) ) );
	$groups = array_unique( array_filter( array_map( 'absint', $ids['groups'] ?? array() ) ) );
	$rows = array(
		'levelmeta' => array( $wpdb->pmpro_membership_levelmeta, 'pmpro_membership_level_id', $levels ),
		'pages' => array( $wpdb->pmpro_memberships_pages, 'membership_id', $levels ),
		'members' => array( $wpdb->pmpro_memberships_users, 'membership_id', $levels ),
		'level-groups' => array( $wpdb->pmpro_membership_levels_groups, 'level', $levels ),
		'group-levels' => array( $wpdb->pmpro_membership_levels_groups, 'group', $groups ),
		'groups' => array( $wpdb->pmpro_groups, 'id', $groups ),
		'levels' => array( $wpdb->pmpro_membership_levels, 'id', $levels ),
	);
	foreach ( $rows as list( $table, $column, $values ) ) {
		foreach ( $values as $value ) { $wpdb->delete( $table, array( $column => $value ), array( '%d' ) ); }
	}
	$options = array();
	foreach ( $levels as $id ) { array_push( $options, 'pmprosed_' . $id, 'pmpro_subscription_delay_' . $id ); }
	foreach ( $posts as $id ) {
		// Name both rows of each lock: delete_transient() leaves a timeout whose value is already gone.
		foreach ( array( 'tp_pmpro_lock_' . $id, 'tp_pmpro_lock_bundle_' . $id ) as $lock ) {
			array_push( $options, '_transient_' . $lock, '_transient_timeout_' . $lock );
		}
	}
	array_map( 'delete_option', $options );
	foreach ( $posts as $id ) {
		// PMPro deletes a post's page rows with it, which would hide a level the caller didn't record. Keep the post.
		$n = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE %i = %s', $rows['pages'][0], 'page_id', $id ) );
		if ( '0' !== $n ) {
			$kind = null === $n ? 'post-pages-count-failed' : 'post-pages';
			$left[ $kind ] = ( $left[ $kind ] ?? 0 ) + max( 1, (int) $n );
			continue;
		}
		tpwp6_delete_post( $id );
		delete_metadata( 'user', 0, '_tutor_instructor_course_id', $id, true );
	}
	$rows['posts'] = array( $wpdb->posts, 'ID', $posts );
	$rows['options'] = array( $wpdb->options, 'option_name', $options );
	foreach ( $rows as $kind => list( $table, $column, $values ) ) {
		foreach ( $values as $value ) {
			// COUNT(*) is null only when the query failed, and a failed count is never clean.
			$n = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE %i = %s', $table, $column, $value ) );
			if ( null === $n ) { $left[ $kind . '-count-failed' ] = 1; }
			elseif ( $n > 0 ) { $left[ $kind ] = ( $left[ $kind ] ?? 0 ) + (int) $n; }
		}
	}
	if ( $left ) { fwrite( STDERR, 'cleanup: left ' . wp_json_encode( $left ) . "\n" ); }
	return $left;
}
/** Records an id that the run created. Does nothing once the run has ended. */
function tpwp6_note( string $kind, int $id ): void {
	if ( $GLOBALS['tpwp6_open'] ) { $GLOBALS['tpwp6'][ $kind ][ $id ] = $id; }
}
/**
 * Records the group that this connection's last statement inserted. A failed insert has no id.
 * An insert directly followed by another $wpdb->insert() is missed: the fixture must add that id itself.
 */
function tpwp6_note_group(): void {
	global $wpdb;
	$made = str_starts_with( (string) $wpdb->last_query, "INSERT INTO `{$wpdb->pmpro_groups}` " );
	if ( $made && $wpdb->insert_id ) { tpwp6_note( 'groups', $wpdb->insert_id ); }
}
/** Ends recording and returns the ids to clean up, so nothing made after the run is deleted. */
function tpwp6_ids(): array {
	tpwp6_note_group(); $GLOBALS['tpwp6_open'] = false;
	return $GLOBALS['tpwp6'];
}
/** Collects one expiration report. It has a name so that a second run in the same process can't add it twice. */
function tpwp6_note_report( array $payload ): void {
	$ours = 'expiration' === ( $payload['failed_stage'] ?? '' );
	if ( $ours && $GLOBALS['tpwp6_open'] ) { $GLOBALS['tpwp6']['reports'][] = $payload; }
}
/** Returns the expiration reports since the last call, then clears them. */
function tpwp6_reports(): array {
	$reports = $GLOBALS['tpwp6']['reports'] ?? array(); unset( $GLOBALS['tpwp6']['reports'] );
	return $reports;
}
/** A level's stored expiration as number|period|pattern, 'none' without an option row, '' if it can't be read. */
function tpwp6_stored( int $id ): string {
	global $wpdb;
	return implode( '|', (array) $wpdb->get_row( $wpdb->prepare(
		"SELECT expiration_number, expiration_period,
			COALESCE( ( SELECT option_value FROM {$wpdb->options} WHERE option_name = %s ), 'none' )
			FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", 'pmprosed_' . $id, $id
	), ARRAY_N ) );
}
/** Runs the cases as an administrator, then cleans up. Exits 1 if a case throws or anything is left. */
function tpwp6_run( callable $cases ): void {
	tutorpress_pmpro_lds_require_local_site();
	$GLOBALS['tpwp6'] = array( 'posts' => array(), 'levels' => array(), 'groups' => array() ); $failed = false;
	$GLOBALS['wpdb']->flush(); // Forgets the last statement, which could have inserted a group before the run.
	$GLOBALS['tpwp6_open'] = true;
	// Best effort after an early exit or a fatal error, which can end the process first. The baselines are the real check.
	register_shutdown_function( fn() => tpwp6_cleanup( tpwp6_ids() ) );
	add_filter( 'pre_wp_mail', '__return_true' );
	add_filter( 'pre_http_request', fn() => new WP_Error( 'tpwp6', 'blocked' ) );
	// Records each new course or bundle before the save hooks, which could throw. An updated post is never recorded.
	add_action( 'transition_post_status', function ( $new, $old, $post ) {
		$ours = 'new' === $old && in_array( $post->post_type, array( 'courses', 'course-bundle' ), true );
		if ( $ours ) { tpwp6_note( 'posts', $post->ID ); }
	}, PHP_INT_MIN, 3 );
	// PMPro fires this only for a level it has just inserted, so a level that is only listed on a post is never recorded.
	add_action( 'pmpro_added_membership_level', fn( $level ) => tpwp6_note( 'levels', (int) $level->id ), PHP_INT_MIN );
	add_action( 'tutorpress_pmpro_level_deletion_blocked', 'tpwp6_note_report' );
	// Runs before each statement, while $wpdb still describes the one before it.
	add_filter( 'query', function ( $sql ) {
		tpwp6_note_group();
		// When PMPro reads no groups, it inserts this one and moves every level into it. Stop that before it starts.
		$group = str_starts_with( $sql, "INSERT INTO `{$GLOBALS['wpdb']->pmpro_groups}` " );
		if ( $GLOBALS['tpwp6_open'] && $group && str_contains( $sql, "'Main Group'" ) ) {
			tpwp6_note( 'refused', 1 ); // So the run fails even if something catches this.
			throw new RuntimeException( 'Main Group refused' );
		}
		return $sql;
	}, PHP_INT_MIN );
	try {
		wp_set_current_user( 1 );
		tutorpress_pmpro_lds_assert( current_user_can( 'manage_options' ), 'admin' );
		$cases();
	} catch ( Throwable $ex ) {
		fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
	} finally { $failed = array() !== tpwp6_cleanup( tpwp6_ids() ) || $failed || isset( $GLOBALS['tpwp6']['refused'] ); }
	if ( $failed ) { exit( 1 ); }
}
/** Sends one REST save during a run: a new post when $id is 0, otherwise an update of a post the run recorded. */
function tpwp6_save( string $type, int $id, array $params ): array {
	$ours = 0 === $id || isset( $GLOBALS['tpwp6']['posts'][ $id ] );
	$ours = $ours && in_array( $type, array( 'courses', 'course-bundle' ), true );
	// Anything else could change real content, or make a post that cleanup never hears about.
	if ( ! $ours || ! ( $GLOBALS['tpwp6_open'] ?? false ) ) { throw new RuntimeException( 'save refused' ); }
	$request = new WP_REST_Request( $id ? 'PUT' : 'POST', "/wp/v2/$type" . ( $id ? "/$id" : '' ) );
	// WordPress reads the body before the URL, so an id in $params would otherwise pick the post.
	$request->set_body_params( $id ? array( 'id' => $id ) + $params : $params );
	$response = rest_do_request( $request );
	return array( 'status' => $response->get_status(), 'data' => $response->get_data() );
}
