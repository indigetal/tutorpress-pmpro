<?php
/**
 * PMPro Level Removal State
 *
 * Storefront pricing still reads off-sale levels through get_marked.
 *
 * @package TutorPress_PMPro
 * @subpackage Utilities
 * @since 1.0.9
 */

namespace TUTORPRESS_PMPRO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PMPro_Level_Removal_State
 *
 * @deprecated 1.0.9 Remaining caller is class-pricing-display.php.
 */
class PMPro_Level_Removal_State {

	/**
	 * Owned level ids of one course or bundle whose allow_signups is 0.
	 *
	 * @since 1.0.9
	 * @deprecated 1.0.9 Remaining caller is class-pricing-display.php.
	 *
	 * @param int $object_id Course or bundle post ID.
	 * @return array{result: string, level_ids?: int[]} A query error returns state_read_error.
	 */
	public static function get_marked( $object_id ) {
		$owned = PMPro_Level_Resolver::resolve( (int) $object_id )['owned'];
		if ( array() === $owned ) {
			return array( 'result' => 'ok', 'level_ids' => array() );
		}
		global $wpdb;
		$in  = implode( ',', array_fill( 0, count( $owned ), '%d' ) );
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE allow_signups = 0 AND id IN ($in)", ...$owned ) );
		if ( '' !== $wpdb->last_error ) {
			return array( 'result' => 'state_read_error' );
		}
		return array( 'result' => 'ok', 'level_ids' => array_map( 'intval', $ids ) );
	}
}
