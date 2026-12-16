<?php
/**
 * Database updates for stored plugin data, tracked by tutorpress_pmpro_db_version.
 *
 * @package TutorPress_PMPro
 */

namespace TUTORPRESS_PMPRO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs each database update once, in order. An update that throws does not advance the version.
 */
class Upgrade {

	/**
	 * Run each update numbered above the stored database version, in ascending order.
	 *
	 * Reads and writes tutorpress_pmpro_db_version with get_option and update_option, after each update.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		$version = (int) get_option( 'tutorpress_pmpro_db_version', 0 );
		$updates = self::db_updates();
		ksort( $updates, SORT_NUMERIC );
		foreach ( $updates as $number => $update ) {
			$number = (int) $number;
			if ( $number <= $version ) {
				continue;
			}
			call_user_func( $update );
			update_option( 'tutorpress_pmpro_db_version', $number );
			$version = $number;
		}
	}

	/**
	 * Database version to update callback.
	 *
	 * @return array<int, callable>
	 */
	private static function db_updates() {
		return array( 1 => array( self::class, 'update_1_0_8_level_data' ) );
	}

	/**
	 * Removes 1.0.8 removal records and the managed-level flag, and marks the levels of unpublished
	 * courses and bundles whose sales are off, so that publishing turns them back on.
	 *
	 * On each course or bundle that isn't published, adopts as the publish and unpublish events do,
	 * then marks unpublish on each owned level with signups 0, no marker, and an offered kind.
	 * Safe to run again.
	 *
	 * @return void
	 */
	private static function update_1_0_8_level_data() {
		global $wpdb;
		$levels = $wpdb->get_col(
			$wpdb->prepare( "SELECT pmpro_membership_level_id FROM {$wpdb->pmpro_membership_levelmeta} WHERE meta_key = %s", 'tutorpress_managed' )
		);
		foreach ( array_unique( array_map( 'absint', $levels ) ) as $level_id ) {
			delete_pmpro_membership_level_meta( $level_id, 'tutorpress_managed' );
		}
		delete_metadata( 'post', 0, '_tutorpress_pmpro_level_removal_state', '', true );
		$posts = $wpdb->get_col(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( 'courses', 'course-bundle' )
			AND post_status NOT IN ( 'publish', 'trash', 'auto-draft' )"
		);
		foreach ( array_map( 'absint', $posts ) as $post_id ) {
			$resolved = PMPro_Level_Resolver::resolve( $post_id, true );
			foreach ( $resolved['owned'] as $level_id ) {
				$kind    = in_array( $level_id, $resolved['one_time'], true ) ? 'one_time' : 'recurring';
				$signups = $wpdb->get_var(
					$wpdb->prepare( "SELECT allow_signups FROM {$wpdb->pmpro_membership_levels} WHERE id = %d", $level_id )
				);
				if ( '0' === (string) $signups && '' === PMPro_Level_Sale_Rule::get_marker( $level_id )
					&& PMPro_Level_Sale_Rule::kind_offered( $post_id, $kind ) ) {
					PMPro_Level_Sale_Rule::set_marker( $level_id, 'unpublish' );
				}
			}
		}
	}
}
