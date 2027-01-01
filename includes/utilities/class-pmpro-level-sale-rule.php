<?php
/**
 * Sale rule for owned levels.
 *
 * @package TutorPress_PMPro
 */

namespace TUTORPRESS_PMPRO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Owns the signups-off marker and the allow_signups rule for a course or bundle.
 *
 * @since 1.0.9
 */
class PMPro_Level_Sale_Rule {

	/**
	 * Stored marker, or an empty string when the level has none.
	 *
	 * @since 1.0.9
	 *
	 * @param int $level_id Level id.
	 * @return string
	 */
	public static function get_marker( int $level_id ): string {
		if ( $level_id <= 0 || ! function_exists( 'get_pmpro_membership_level_meta' ) ) {
			return '';
		}
		return (string) get_pmpro_membership_level_meta( $level_id, 'tutorpress_signups_off_by', true );
	}

	/**
	 * Whether the saved selling option offers this kind.
	 *
	 * @since 1.0.9
	 *
	 * @param int    $object_id Course or bundle id.
	 * @param string $kind      `one_time` or `recurring`.
	 * @return bool
	 */
	public static function kind_offered( int $object_id, string $kind ): bool {
		if ( $object_id <= 0 ) {
			return false;
		}
		$post_type = get_post_type( $object_id );
		if ( 'courses' !== $post_type && 'course-bundle' !== $post_type ) {
			return false;
		}
		$selling_option = (string) get_post_meta( $object_id, 'tutor_course_selling_option', true );
		$price_type     = (string) get_post_meta( $object_id, '_tutor_course_price_type', true );
		if ( 'free' === $price_type && 'courses' === $post_type ) {
			return false;
		}
		if ( 'one_time' === $kind ) {
			return in_array( $selling_option, array( 'one_time', 'both', 'all' ), true );
		}
		if ( 'recurring' === $kind ) {
			return in_array( $selling_option, array( 'subscription', 'both', 'all' ), true );
		}
		return false;
	}

	/**
	 * 1 when the object is published and the kind is offered.
	 *
	 * @since 1.0.9
	 *
	 * @param int    $object_id Course or bundle id.
	 * @param string $kind      `one_time` or `recurring`.
	 * @return int
	 */
	public static function rule_value( int $object_id, string $kind ): int {
		if ( $object_id <= 0 || 'publish' !== get_post_status( $object_id ) ) {
			return 0;
		}
		return self::kind_offered( $object_id, $kind ) ? 1 : 0;
	}

	/**
	 * Owned levels a course or bundle lists: saved order, then ascending, each once.
	 *
	 * Leaves out the kind the selling option excludes. An empty or unknown option excludes none.
	 * Published objects list only levels open to signups, and none when that read fails.
	 *
	 * @since 1.0.9
	 *
	 * @param int  $object_id    Course or bundle id.
	 * @param bool $on_sale_only List nothing for an unpublished object, instead of every level.
	 * @return int[]
	 */
	public static function listed_level_ids( int $object_id, bool $on_sale_only = false ): array {
		$published = 'publish' === get_post_status( $object_id );
		if ( $object_id <= 0 || ( $on_sale_only && ! $published ) ) {
			return array();
		}
		$resolved = PMPro_Level_Resolver::resolve( $object_id );
		$excluded = array(
			'one_time'     => $resolved['recurring'],
			'subscription' => $resolved['one_time'],
			'membership'   => $resolved['owned'],
		);
		$option   = (string) get_post_meta( $object_id, 'tutor_course_selling_option', true );
		$ids      = array_diff( $resolved['owned'], $excluded[ $option ] ?? array() );
		sort( $ids, SORT_NUMERIC );
		$stored = get_post_meta( $object_id, '_tutorpress_pmpro_levels', true );
		$stored = is_array( $stored ) ? array_map( 'intval', $stored ) : array();
		$ids    = array_values( array_unique( array_merge( array_intersect( $stored, $ids ), $ids ) ) );
		if ( ! $published || array() === $ids ) {
			return $ids;
		}
		global $wpdb;
		$in = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// A query that is stopped before it runs would otherwise return the previous query's rows.
		$wpdb->flush();
		$open = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->pmpro_membership_levels} WHERE allow_signups = 1 AND id IN ($in)", ...$ids ) );
		return array_values( array_intersect( $ids, $open ) );
	}

	/**
	 * Stores one signups-off marker value.
	 *
	 * @since 1.0.9
	 *
	 * @param int    $level_id Level id.
	 * @param string $value    `unpublish`, `switch`, `retire`, or `create`.
	 * @return bool
	 */
	public static function set_marker( int $level_id, string $value ): bool {
		if ( $level_id <= 0 || ! function_exists( 'update_pmpro_membership_level_meta' ) ) {
			return false;
		}
		if ( ! in_array( $value, array( 'unpublish', 'switch', 'retire', 'create' ), true ) ) {
			return false;
		}
		update_pmpro_membership_level_meta( $level_id, 'tutorpress_signups_off_by', $value );
		return $value === self::get_marker( $level_id );
	}

	/**
	 * Deletes the signups-off marker.
	 *
	 * @since 1.0.9
	 *
	 * @param int $level_id Level id.
	 * @return void
	 */
	public static function clear_marker( int $level_id ): void {
		if ( $level_id <= 0 || ! function_exists( 'delete_pmpro_membership_level_meta' ) ) {
			return;
		}
		delete_pmpro_membership_level_meta( $level_id, 'tutorpress_signups_off_by' );
	}

	/**
	 * Writes allow_signups on one level.
	 *
	 * @since 1.0.9
	 *
	 * @param int $level_id Level id.
	 * @param int $value    1 or 0.
	 * @return bool
	 */
	public static function set_signups( int $level_id, int $value ): bool {
		global $wpdb;
		if ( $level_id <= 0 || ( 0 !== $value && 1 !== $value ) || empty( $wpdb->pmpro_membership_levels ) ) {
			return false;
		}
		return PMPro_Level_Writer::update( $level_id, array( 'allow_signups' => $value ) );
	}

	/**
	 * Turns owned signups-1 levels off and marks them unpublish.
	 *
	 * A level already off is left unchanged.
	 *
	 * @since 1.0.9
	 *
	 * @param int $object_id Course or bundle id.
	 * @param PMPro_Level_Resolution_Operation|null $operation Optional checked operation.
	 * @return void
	 */
	public static function on_unpublish( int $object_id, ?PMPro_Level_Resolution_Operation $operation = null ): void {
		if ( $object_id <= 0 ) {
			return;
		}
		$resolved    = PMPro_Level_Resolver::resolve( $object_id, true, $operation );
		$reverse_key = 'course-bundle' === get_post_type( $object_id ) ? 'tutorpress_bundle_id' : 'tutorpress_course_id';
		global $wpdb;
		if ( empty( $wpdb->pmpro_membership_levels ) ) {
			return;
		}
		foreach ( $resolved['owned'] as $level_id ) {
			$level_id = (int) $level_id;
			$wpdb->last_error = '';
			$signups          = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT allow_signups FROM {$wpdb->pmpro_membership_levels} WHERE id = %d",
					$level_id
				)
			);
			if ( null === $signups || false === $signups || '' !== (string) $wpdb->last_error ) {
				continue;
			}
			if ( 1 !== (int) $signups ) {
				continue;
			}
			$adopted = in_array( $level_id, $resolved['adopted'], true );
			$owner   = $operation ? (string) $object_id : ( function_exists( 'get_pmpro_membership_level_meta' ) ? get_pmpro_membership_level_meta( $level_id, $reverse_key, true ) : '' );
			if ( $adopted && (string) $object_id !== (string) $owner ) {
				continue;
			}
			if ( ! self::set_marker( $level_id, 'unpublish' ) ) {
				continue;
			}
			self::set_signups( $level_id, 0 );
		}
	}

	/**
	 * Turns on owned unpublish levels whose kind is offered.
	 *
	 * Any other marker stays, including retire and an admin pause.
	 *
	 * @since 1.0.9
	 *
	 * @param int $object_id Course or bundle id.
	 * @param PMPro_Level_Resolution_Operation|null $operation Optional checked operation.
	 * @return void
	 */
	public static function on_publish( int $object_id, ?PMPro_Level_Resolution_Operation $operation = null ): void {
		if ( $object_id <= 0 ) {
			return;
		}
		$resolved = PMPro_Level_Resolver::resolve( $object_id, true, $operation );
		$one_time = array_flip( $resolved['one_time'] );
		foreach ( $resolved['owned'] as $level_id ) {
			$level_id = (int) $level_id;
			if ( 'unpublish' !== ( $operation ? (string) $resolved['rows'][ $level_id ]['marker'] : self::get_marker( $level_id ) ) ) {
				continue;
			}
			$kind = isset( $one_time[ $level_id ] ) ? 'one_time' : 'recurring';
			if ( 1 !== self::rule_value( $object_id, $kind ) ) {
				continue;
			}
			if ( ! self::set_signups( $level_id, 1 ) ) {
				continue;
			}
			self::clear_marker( $level_id );
		}
	}

	/**
	 * Turns on owned switch and create levels of an offered kind.
	 *
	 * On an unpublished object it marks them unpublish instead. One-time
	 * takes only the first level in extras order.
	 *
	 * @since 1.0.9
	 *
	 * @param int    $object_id Course or bundle id.
	 * @param string $kind      `one_time` or `recurring`.
	 * @param PMPro_Level_Resolution_Operation|null $operation Optional checked operation.
	 * @return int[] Level ids turned on or marked unpublish.
	 */
	public static function reactivate( int $object_id, string $kind, ?PMPro_Level_Resolution_Operation $operation = null ): array {
		$status = get_post_status( $object_id );
		if ( 'trash' === $status || ! self::kind_offered( $object_id, $kind ) ) {
			return array();
		}
		$on = array();
		$resolved = PMPro_Level_Resolver::resolve( $object_id, true, $operation );
		foreach ( self::in_extras_order( $resolved, $kind ) as $level_id ) {
			if ( 'one_time' === $kind && $on ) {
				break;
			}
			if ( ! in_array( $operation ? (string) $resolved['rows'][ $level_id ]['marker'] : self::get_marker( $level_id ), array( 'switch', 'create' ), true ) ) {
				continue;
			}
			if ( 'publish' !== $status ) {
				if ( self::set_marker( $level_id, 'unpublish' ) ) {
					$on[] = $level_id;
				}
				continue;
			}
			if ( ! self::set_signups( $level_id, 1 ) ) {
				continue;
			}
			self::clear_marker( $level_id );
			$on[] = $level_id;
		}
		return $on;
	}

	/**
	 * Owned levels of one kind in extras order: owned-not-adopted, then adopted, each ascending.
	 *
	 * @since 1.0.9
	 *
	 * @param array  $resolved A `PMPro_Level_Resolver::resolve()` result.
	 * @param string $kind     `one_time` or `recurring`.
	 * @return int[]
	 */
	public static function in_extras_order( array $resolved, string $kind ): array {
		$owned = array_merge( array_diff( $resolved['owned'], $resolved['adopted'] ), $resolved['adopted'] );
		return array_values( array_map( 'intval', array_intersect( $owned, (array) ( $resolved[ $kind ] ?? array() ) ) ) );
	}
}
