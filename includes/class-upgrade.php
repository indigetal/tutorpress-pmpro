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
	 * Stores tutorpress_pmpro_db_version after each update, then reads it back from the options table, because
	 * update_option also returns false when another request already stored the number.
	 * An error is logged and ends the run, so the next load continues from the stored version.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		global $wpdb;
		$version = (int) get_option( 'tutorpress_pmpro_db_version', 0 );
		$updates = self::db_updates();
		ksort( $updates, SORT_NUMERIC );
		foreach ( $updates as $number => $update ) {
			$number = (int) $number;
			if ( $number <= $version ) {
				continue;
			}
			try {
				call_user_func( $update );
				update_option( 'tutorpress_pmpro_db_version', $number );
				self::run_query(
					$wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'tutorpress_pmpro_db_version' )
				);
				if ( (int) $wpdb->get_var() < $number ) {
					throw new \RuntimeException( 'The database version was not stored.' );
				}
			} catch ( \Throwable $error ) {
				error_log( '[TP-PMPRO] Database update ' . $number . ' failed: ' . $error->getMessage() );
				return;
			}
			$version = $number;
		}
	}

	/**
	 * Database version to update callback.
	 *
	 * @return array<int, callable>
	 */
	private static function db_updates() {
		return array(
			1 => array( self::class, 'update_1_0_8_level_data' ),
			2 => array( self::class, 'update_1_0_9_level_data' ),
		);
	}

	/**
	 * Runs one SQL statement and throws if it failed, so that the update runs again on the next load.
	 *
	 * After a SELECT, call get_var or get_col without a query to read the result. With a query, they hide a failure.
	 *
	 * @param string $sql Prepared or fixed SQL.
	 * @return void
	 * @throws \RuntimeException When the statement failed.
	 */
	private static function run_query( $sql ) {
		global $wpdb;
		if ( false === $wpdb->query( $sql ) ) {
			throw new \RuntimeException( 'A database query failed. ' . $wpdb->last_error );
		}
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

	/**
	 * Deletes duplicate level group rows. The lowest id of each level and group pair stays.
	 * Also deletes group rows whose level no longer exists, old copies of a bundle's price and course total,
	 * and the stored sale price of a bundle level that bills once, which sells at initial_payment.
	 * That level's tutorpress_regular_price is its course total and stays. On every other level that a course
	 * or bundle owns, it is an old copy of the price and is deleted, so PMPro's price is used.
	 * Exception: a level that bills once and whose price in PMPro is its stored sale price keeps a higher copy,
	 * because only the copy holds the regular price.
	 * On every level that a course or bundle owns, also deletes the sale keys without the tutorpress_ prefix.
	 * Their values are never copied, because that could bring back a sale that has ended.
	 * Safe to run again.
	 *
	 * @return void
	 * @throws \RuntimeException When a query failed.
	 */
	private static function update_1_0_9_level_data() {
		global $wpdb;
		$groups = $wpdb->pmpro_membership_levels_groups;
		self::run_query(
			"DELETE extra FROM {$groups} extra
			INNER JOIN {$groups} kept ON kept.level = extra.level AND kept.`group` = extra.`group` AND kept.id < extra.id"
		);
		self::run_query(
			"DELETE orphan FROM {$groups} orphan
			LEFT JOIN {$wpdb->pmpro_membership_levels} existing ON existing.id = orphan.level WHERE existing.id IS NULL"
		);
		$unprefixed = array( 'sale_price', 'sale_price_from', 'sale_price_to' );
		self::run_query(
			$wpdb->prepare(
				"SELECT DISTINCT pmpro_membership_level_id FROM {$wpdb->pmpro_membership_levelmeta} WHERE meta_key IN ( %s, %s, %s, %s, %s, %s, %s )",
				array_merge( array( 'tutorpress_bundle_price', 'tutorpress_bundle_total_value', 'tutorpress_sale_price', 'tutorpress_regular_price' ), $unprefixed )
			)
		);
		foreach ( array_map( 'absint', $wpdb->get_col() ) as $level_id ) {
			$keys = array( 'tutorpress_bundle_price', 'tutorpress_bundle_total_value' );
			self::run_query(
				$wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d ORDER BY meta_id DESC", $level_id )
			);
			// Where a key has several rows, the lowest meta_id wins and is unserialized, as in the metadata API.
			$meta = array_combine( $wpdb->get_col( null, 0 ), $wpdb->get_col( null, 1 ) );
			$value = fn( $key ) => maybe_unserialize( $meta[ $key ] ?? '' );
			$course = (int) $value( 'tutorpress_course_id' ) > 0;
			$bundle = (int) $value( 'tutorpress_bundle_id' ) > 0;
			if ( $course || $bundle ) {
				$keys = array_merge( $keys, $unprefixed );
				self::run_query(
					$wpdb->prepare(
						"SELECT billing_amount = 0 AND cycle_number = 0 AS bills_once,
						initial_payment > 0 AND initial_payment = CAST( %s AS DECIMAL(65,30) )
						AND initial_payment < CAST( %s AS DECIMAL(65,30) ) AS copy_held
						FROM {$wpdb->pmpro_membership_levels} WHERE id = %d",
						array( $value( 'tutorpress_sale_price' ), $value( 'tutorpress_regular_price' ), $level_id )
					)
				);
				$once = '1' === $wpdb->get_var( null, 0 ); // Also false when the level's row is missing.
				if ( $once && $bundle && ! $course ) {
					$keys[] = 'tutorpress_sale_price';
				} elseif ( ! $once || '1' !== $wpdb->get_var( null, 1 ) ) {
					$keys[] = 'tutorpress_regular_price';
				}
			}
			$in = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
			self::run_query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->pmpro_membership_levelmeta}
					WHERE pmpro_membership_level_id = %d AND CAST( meta_key AS BINARY ) IN ( {$in} )",
					array_merge( array( $level_id ), $keys )
				)
			);
			wp_cache_delete( $level_id, 'pmpro_membership_level_meta' );
		}
	}
}
