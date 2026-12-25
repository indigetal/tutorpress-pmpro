<?php
/**
 * Writer for PMPro membership level rows.
 *
 * @package TutorPress_PMPro
 */

namespace TUTORPRESS_PMPRO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes `pmpro_membership_levels` rows for this plugin.
 *
 * @since 1.0.9
 */
class PMPro_Level_Writer {

	/** Writable columns and their formats, as in `PMPro_Membership_Level::save()`. */
	private const COLUMNS = array(
		'name' => '%s', 'description' => '%s', 'confirmation' => '%s', 'initial_payment' => '%f', 'billing_amount' => '%f',
		'cycle_number' => '%d', 'cycle_period' => '%s', 'billing_limit' => '%d', 'trial_amount' => '%f', 'trial_limit' => '%d',
		'allow_signups' => '%d', 'expiration_number' => '%d', 'expiration_period' => '%s',
	);

	/**
	 * Inserts a new level through PMPro's own save.
	 *
	 * Expiration defaults to 0 and '0', PMPro's values for no expiration. Any other omitted column is
	 * stored empty, so a level without `allow_signups` is closed to signups.
	 *
	 * @since 1.0.9
	 * @param array $fields Column values, keyed by column name. An `id` is refused: PMPro would replace that level.
	 * @return int New level id, or 0 when nothing was inserted.
	 */
	public static function insert( array $fields ): int {
		if ( ! $fields || array_diff_key( $fields, self::COLUMNS ) ) {
			return 0;
		}
		$level = new \PMPro_Membership_Level();
		foreach ( array_merge( array( 'expiration_number' => 0, 'expiration_period' => '0' ), $fields ) as $column => $value ) {
			$level->$column = $value;
		}
		// After a failed insert, PMPro would clear the category links of a level with a blank name. Null skips that.
		$level->categories = null;
		$level->save();
		// A listener on PMPro's add hook may already have linked a discount code to the new level.
		if ( $level->id && function_exists( 'pmpro_refresh_discount_code_level_snapshots' ) ) {
			pmpro_refresh_discount_code_level_snapshots( (int) $level->id );
		}
		return (int) $level->id;
	}

	/**
	 * Updates only the named columns. PMPro's own save replaces the whole row, which can restore a deleted level.
	 *
	 * @since 1.0.9
	 * @param int   $level_id Level id.
	 * @param array $fields   Column values, keyed by column name.
	 * @return bool True when the stored row holds every value. False means not confirmed.
	 */
	public static function update( int $level_id, array $fields ): bool {
		global $wpdb;
		if ( ! $fields || array_diff_key( $fields, self::COLUMNS ) ) {
			return false;
		}
		// wpdb pairs formats with values by position, so they follow the order of $fields.
		$formats = array_values( array_replace( $fields, array_intersect_key( self::COLUMNS, $fields ) ) );
		$wpdb->update( $wpdb->pmpro_membership_levels, $fields, array( 'id' => $level_id ), $formats, array( '%d' ) );
		unset( $GLOBALS['pmpro_levels'][ $level_id ] );
		// PMPro reads the stored row here, so discount codes match it even when the check below fails.
		if ( function_exists( 'pmpro_refresh_discount_code_level_snapshots' ) ) {
			pmpro_refresh_discount_code_level_snapshots( $level_id );
		}
		$stored = pmpro_getLevel( $level_id );
		foreach ( $fields as $column => $value ) {
			// The write stores prices to 6 decimals, which can change how they round.
			$value = '%f' === self::COLUMNS[ $column ] ? pmpro_round_price( sprintf( '%F', $value ) ) : $value;
			if ( ! isset( $stored->$column ) || (string) $value !== (string) $stored->$column ) {
				return false;
			}
		}
		return true;
	}
}
