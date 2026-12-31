<?php
/**
 * Levels linked to one course or bundle.
 *
 * @package TutorPress_PMPro
 */

namespace TUTORPRESS_PMPRO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** State shared by checked resolutions for one object. */
class PMPro_Level_Resolution_Operation {
	public int $object_id;
	public array $adopted = array();
	public bool $incomplete = false;
	/** What each written level's expiration should now be, by level id. Null means the level couldn't be read. */
	public array $expiration_targets = array();
	public function __construct( int $object_id ) { $this->object_id = $object_id; }
	public function fail(): void { $this->incomplete = true; throw new PMPro_Level_Resolution_Failure(); }
}

/** Signals an incomplete checked resolution. */
class PMPro_Level_Resolution_Failure extends \RuntimeException {}

/**
 * Collects PMPro level ids for a course or bundle and splits them by kind.
 *
 * @since 1.0.9
 */
class PMPro_Level_Resolver {

	/**
	 * Linked levels, split by kind.
	 *
	 * Page rows, the level list, the reverse key, and the object's group.
	 * A level with a membership model is left out.
	 * Ordinary calls return legacy matches in owned and adopted; checked calls require verified ownership.
	 *
	 * @since 1.0.9
	 *
	 * @param int  $object_id Course or bundle id.
	 * @param bool $adopt     Write this type's reverse key on each adopted level.
	 * @param PMPro_Level_Resolution_Operation|null $operation Optional checked operation.
	 * @return array Level lists; checked adopted is current owned intersected with verified operation history.
	 *               Checked calls also return `listed_ids`, the positive ids in the object's own level list.
	 */
	public static function resolve( int $object_id, bool $adopt = false, ?PMPro_Level_Resolution_Operation $operation = null ): array {
		$out = array(
			'one_time'  => array(),
			'recurring' => array(),
			'owned'     => array(),
			'adopted'   => array(),
			'shared'    => array(),
		);
		global $wpdb;
		if ( $operation ) {
			if ( $operation->incomplete || $object_id <= 0 || $operation->object_id !== $object_id || empty( $wpdb->posts ) ) { $operation->fail(); }
			$wpdb->last_error = '';
			$post_type = $wpdb->get_var( $wpdb->prepare( "SELECT post_type FROM {$wpdb->posts} WHERE ID = %d", $object_id ) );
			if ( '' !== (string) $wpdb->last_error || ! in_array( $post_type, array( 'courses', 'course-bundle' ), true ) ) { $operation->fail(); }
		} else {
			$object_id = absint( $object_id );
			$post_type = $object_id > 0 ? get_post_type( $object_id ) : '';
		}
		if ( 'courses' !== $post_type && 'course-bundle' !== $post_type ) {
			return $out;
		}

		$ids = array();
		if ( $operation && empty( $wpdb->pmpro_memberships_pages ) ) { $operation->fail(); }
		if ( ! empty( $wpdb->pmpro_memberships_pages ) ) {
			if ( $operation ) { $wpdb->last_error = ''; }
			$pages = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT membership_id FROM {$wpdb->pmpro_memberships_pages} WHERE page_id = %d",
					$object_id
				)
			);
			if ( $operation && ( '' !== (string) $wpdb->last_error || ! is_array( $pages ) ) ) { $operation->fail(); }
			$ids = array_merge( $ids, array_map( $operation ? 'intval' : 'absint', (array) $pages ) );
		}
		$list = $operation ? self::checked_post_meta( $object_id, '_tutorpress_pmpro_levels', $operation ) : get_post_meta( $object_id, '_tutorpress_pmpro_levels', true );
		$listed = is_array( $list ) ? array_map( $operation ? 'intval' : 'absint', $list ) : array();
		$ids = array_merge( $ids, $listed );
		$reverse_key = 'course-bundle' === $post_type ? 'tutorpress_bundle_id' : 'tutorpress_course_id';
		if ( $operation && empty( $wpdb->pmpro_membership_levelmeta ) ) { $operation->fail(); }
		if ( ! empty( $wpdb->pmpro_membership_levelmeta ) ) {
			if ( $operation ) { $wpdb->last_error = ''; }
			$reverse = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT pmpro_membership_level_id FROM {$wpdb->pmpro_membership_levelmeta} WHERE meta_key = %s AND meta_value = %s",
					$reverse_key,
					(string) $object_id
				)
			);
			if ( $operation && ( '' !== (string) $wpdb->last_error || ! is_array( $reverse ) ) ) { $operation->fail(); }
			$ids = array_merge( $ids, array_map( $operation ? 'intval' : 'absint', (array) $reverse ) );
		}
		if ( $operation ) {
			$positive = static function ( $id ) { return $id > 0; };
			$ids = array_values( array_unique( array_filter( $ids, $positive ) ) );
			$out['original_ids'] = $ids;
			$out['listed_ids'] = array_values( array_unique( array_filter( $listed, $positive ) ) );
			$group = self::checked_post_meta( $object_id, '_tutorpress_pmpro_group_id', $operation );
			$group_id = is_numeric( $group ) ? (int) $group : 0;
			if ( $group_id > 0 && empty( $wpdb->pmpro_membership_levels_groups ) ) { $operation->fail(); }
		} else {
			$group_id = absint( get_post_meta( $object_id, '_tutorpress_pmpro_group_id', true ) );
		}
		if ( $group_id > 0 && ! empty( $wpdb->pmpro_membership_levels_groups ) ) {
			if ( $operation ) { $wpdb->last_error = ''; }
			$grouped = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT `level` FROM {$wpdb->pmpro_membership_levels_groups} WHERE `group` = %d",
					$group_id
				)
			);
			if ( $operation && ( '' !== (string) $wpdb->last_error || ! is_array( $grouped ) ) ) { $operation->fail(); }
			$ids = array_merge( $ids, array_map( 'absint', (array) $grouped ) );
		}
		$ids = array_values( array_unique( array_filter( $ids ) ) );
		sort( $ids, SORT_NUMERIC );

		if ( $operation && empty( $wpdb->pmpro_membership_levels ) ) { $operation->fail(); }
		if ( $operation ) { $out['rows'] = array(); $out['stale_ids'] = array(); $out['excluded_ids'] = array(); $missing = array(); $candidates = array(); }
		if ( ! empty( $wpdb->pmpro_membership_levels ) ) {
			foreach ( $ids as $level_id ) {
				if ( $operation ) { $wpdb->last_error = ''; }
				$row = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT id, name, billing_amount, cycle_number FROM {$wpdb->pmpro_membership_levels} WHERE id = %d",
						$level_id
					),
					ARRAY_A
				);
				if ( $operation && ( '' !== (string) $wpdb->last_error || ( null !== $row && ( ! is_array( $row ) || ! isset( $row['id'], $row['name'], $row['billing_amount'], $row['cycle_number'] ) || (int) $row['id'] !== $level_id ) ) ) ) { $operation->fail(); }
				if ( ! is_array( $row ) || empty( $row['id'] ) ) {
					if ( $operation ) { $missing[] = $level_id; }
					continue;
				}
				if ( $operation ) { $row['marker'] = self::checked_post_meta( $level_id, 'tutorpress_signups_off_by', $operation, true ); }
				$model = $operation ? self::checked_post_meta( $level_id, 'TUTORPRESS_PMPRO_membership_model', $operation, true ) : ( function_exists( 'get_pmpro_membership_level_meta' ) ? get_pmpro_membership_level_meta( (int) $row['id'], 'TUTORPRESS_PMPRO_membership_model', true ) : '' );
				if ( is_string( $model ) ? '' !== $model : ! empty( $model ) ) {
					if ( $operation ) { $out['excluded_ids'][] = $level_id; }
					continue;
				}
				if ( $operation ) { $out['rows'][ $level_id ] = $row; }
				$billing       = isset( $row['billing_amount'] ) ? (float) $row['billing_amount'] : null;
				$cycle         = isset( $row['cycle_number'] ) ? (int) $row['cycle_number'] : null;
				$key           = ( 0.0 === $billing && 0 === $cycle ) ? 'one_time' : 'recurring';
				$out[ $key ][] = (int) $row['id'];
				$owner_value   = '';
				if ( $operation ) {
					$owner_value = self::checked_post_meta( $level_id, $reverse_key, $operation, true, true );
				} elseif ( ! empty( $wpdb->pmpro_membership_levelmeta ) ) {
					$owner_value = $wpdb->get_var(
						$wpdb->prepare(
							"SELECT meta_value FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d AND meta_key = %s ORDER BY meta_id ASC LIMIT 1",
							(int) $row['id'],
							$reverse_key
						)
					);
				}
				if ( is_string( $owner_value ) && (string) $object_id === $owner_value ) {
					$out['owned'][] = (int) $row['id'];
				}
				$owner_failed = empty( $wpdb->pmpro_membership_levelmeta ) || ( null === $owner_value && '' !== $wpdb->last_error );
				$is_owned     = is_string( $owner_value ) && (string) $object_id === $owner_value;
				$other        = ( ! $owner_failed && ! $is_owned ) ? self::another_object_links( (int) $row['id'], $object_id, $operation ) : false;
				if ( true === $other ) {
					$out['shared'][] = (int) $row['id'];
				}
				$name = isset( $row['name'] ) ? (string) $row['name'] : '';
				if ( 'one_time' === $key && ! $is_owned && ! $owner_failed && false === $other && str_ends_with( $name, ' (One-time)' ) && self::legacy_level_meta( (int) $row['id'], $operation ) ) {
					if ( $operation ) {
						$candidates[] = (int) $row['id'];
						continue;
					}
					$out['adopted'][] = (int) $row['id'];
					$out['owned'][]   = (int) $row['id'];
					if ( $adopt && function_exists( 'update_pmpro_membership_level_meta' ) ) {
						update_pmpro_membership_level_meta( (int) $row['id'], $reverse_key, (int) $object_id );
					}
				}
			}
		}

		if ( $operation ) {
			$out['stale_ids'] = array_values( array_intersect( $out['original_ids'], $missing ) );
			if ( $adopt ) {
				foreach ( $candidates as $level_id ) {
					if ( ! function_exists( 'update_pmpro_membership_level_meta' ) || false === update_pmpro_membership_level_meta( $level_id, $reverse_key, $object_id ) ) {
						$operation->fail();
					}
					if ( (string) $object_id !== self::checked_post_meta( $level_id, $reverse_key, $operation, true, true ) ) {
						$operation->fail();
					}
					$operation->adopted[] = $level_id;
					$out['owned'][] = $level_id;
				}
			}
			sort( $out['owned'], SORT_NUMERIC );
			$out['adopted'] = array_values( array_intersect( $out['owned'], $operation->adopted ) );
		}
		return $out;
	}

	/** Read the first stored metadata value, or fail the checked operation. */
	private static function checked_post_meta( int $object_id, string $key, PMPro_Level_Resolution_Operation $operation, bool $level = false, bool $raw = false ) {
		global $wpdb;
		if ( $level ? empty( $wpdb->pmpro_membership_levelmeta ) || empty( $wpdb->pmpro_membership_levels ) : empty( $wpdb->postmeta ) ) { $operation->fail(); }
		$wpdb->last_error = '';
		$sql = $level
			? "SELECT ( SELECT meta_value FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d AND meta_key = %s ORDER BY meta_id ASC LIMIT 1 ) AS meta_value FROM {$wpdb->pmpro_membership_levels} WHERE id = %d"
			: "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s ORDER BY meta_id ASC LIMIT 1";
		$row = $wpdb->get_row( $level ? $wpdb->prepare( $sql, $object_id, $key, $object_id ) : $wpdb->prepare( $sql, $object_id, $key ), ARRAY_A );
		if ( '' !== (string) $wpdb->last_error || ( $level && null === $row ) || ( null !== $row && ( ! is_array( $row ) || ! array_key_exists( 'meta_value', $row ) ) ) ) { $operation->fail(); }
		$value = null === $row || null === $row['meta_value'] ? '' : $row['meta_value'];
		return $raw ? $value : maybe_unserialize( $value );
	}

	/**
	 * Whether another course or bundle links the level.
	 *
	 * Page rows, either reverse key, the level list, and group rows. Null when a read did not finish and no other object was found.
	 *
	 * @since 1.0.9
	 *
	 * @param int $level_id  Level id.
	 * @param int $object_id Object already being resolved.
	 * @return bool|null
	 */
	private static function another_object_links( int $level_id, int $object_id, ?PMPro_Level_Resolution_Operation $operation = null ): ?bool {
		global $wpdb;
		$ids = array();
		$failed = false;
		$found = false;
		if ( empty( $wpdb->pmpro_memberships_pages ) ) {
			if ( $operation ) { $operation->fail(); }
			$failed = true;
		} else {
			if ( $operation ) { $wpdb->last_error = ''; }
			$pages = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d",
					$level_id
				)
			);
			if ( '' !== $wpdb->last_error || ! is_array( $pages ) ) {
				if ( $operation ) { $operation->fail(); }
				$failed = true;
			} else {
				$ids = array_merge( $ids, $pages );
			}
		}
		if ( empty( $wpdb->pmpro_membership_levelmeta ) ) {
			if ( $operation ) { $operation->fail(); }
			$failed = true;
		} else {
			if ( $operation ) { $wpdb->last_error = ''; }
			$reverse = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT meta_value FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d AND meta_key IN (%s, %s)",
					$level_id,
					'tutorpress_course_id',
					'tutorpress_bundle_id'
				)
			);
			if ( '' !== $wpdb->last_error || ! is_array( $reverse ) ) {
				if ( $operation ) { $operation->fail(); }
				$failed = true;
			} else {
				$ids = array_merge( $ids, $reverse );
			}
		}
		if ( empty( $wpdb->postmeta ) ) {
			if ( $operation ) { $operation->fail(); }
			$failed = true;
		} else {
			if ( $operation ) { $wpdb->last_error = ''; }
			$listed = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s",
					'_tutorpress_pmpro_levels'
				),
				ARRAY_A
			);
			if ( '' !== $wpdb->last_error || ! is_array( $listed ) ) {
				if ( $operation ) { $operation->fail(); }
				$failed = true;
			} else {
				foreach ( $listed as $list_row ) {
					if ( $operation && ( ! is_array( $list_row ) || ! isset( $list_row['post_id'] ) || ! array_key_exists( 'meta_value', $list_row ) ) ) { $operation->fail(); }
					$list = maybe_unserialize( $list_row['meta_value'] );
					if ( is_array( $list ) && in_array( $level_id, array_map( $operation ? 'intval' : 'absint', $list ), true ) ) {
						$ids[] = $list_row['post_id'];
					}
				}
			}
		}
		if ( empty( $wpdb->pmpro_membership_levels_groups ) ) {
			if ( $operation ) { $operation->fail(); }
			$failed = true;
		} elseif ( ! empty( $wpdb->postmeta ) ) {
			if ( $operation ) { $wpdb->last_error = ''; }
			$groups = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT `group` FROM {$wpdb->pmpro_membership_levels_groups} WHERE `level` = %d",
					$level_id
				)
			);
			if ( '' !== $wpdb->last_error || ! is_array( $groups ) ) {
				if ( $operation ) { $operation->fail(); }
				$failed = true;
			} else {
				$groups = array_values( array_filter( array_map( 'absint', $groups ) ) );
				if ( $groups ) {
					if ( $operation ) { $wpdb->last_error = ''; }
					$grouped = $wpdb->get_results(
						$wpdb->prepare(
							"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s",
							'_tutorpress_pmpro_group_id'
						),
						ARRAY_A
					);
					if ( '' !== $wpdb->last_error || ! is_array( $grouped ) ) {
						if ( $operation ) { $operation->fail(); }
						$failed = true;
					} else {
						foreach ( $grouped as $group_row ) {
							if ( $operation && ( ! is_array( $group_row ) || ! isset( $group_row['post_id'] ) || ! array_key_exists( 'meta_value', $group_row ) ) ) { $operation->fail(); }
							if ( $operation ? ( is_string( $group_row['meta_value'] ) && preg_match( '/^[+]?[0-9]+$/D', $group_row['meta_value'] ) && (int) $group_row['meta_value'] > 0 && in_array( (int) $group_row['meta_value'], $groups, true ) ) : in_array( absint( $group_row['meta_value'] ), $groups, true ) ) {
								$ids[] = $group_row['post_id'];
							}
						}
					}
				}
			}
		}
		foreach ( array_map( 'absint', $ids ) as $id ) {
			if ( $id <= 0 || $id === $object_id ) {
				continue;
			}
			if ( $operation ) { $wpdb->last_error = ''; }
			$post_type = $operation ? $wpdb->get_var( $wpdb->prepare( "SELECT post_type FROM {$wpdb->posts} WHERE ID = %d", $id ) ) : get_post_type( $id );
			if ( $operation && ( '' !== (string) $wpdb->last_error || ( null !== $post_type && ! is_string( $post_type ) ) ) ) { $operation->fail(); }
			if ( false === $post_type && '' !== $wpdb->last_error ) {
				$failed = true;
				continue;
			}
			if ( in_array( $post_type, array( 'courses', 'course-bundle' ), true ) ) {
				if ( ! $operation ) { return true; }
				$found = true;
			}
		}
		return $found ? true : ( $failed ? null : false );
	}

	/**
	 * Whether level meta is only PMPro's level-screen keys.
	 *
	 * No rows matches. A failed read does not.
	 *
	 * @since 1.0.9
	 *
	 * @param int $level_id Level id.
	 * @return bool
	 */
	private static function legacy_level_meta( int $level_id, ?PMPro_Level_Resolution_Operation $operation = null ): bool {
		global $wpdb;
		if ( empty( $wpdb->pmpro_membership_levelmeta ) ) {
			if ( $operation ) { $operation->fail(); }
			return false;
		}
		if ( $operation ) { $wpdb->last_error = ''; }
		$keys = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT meta_key FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d",
				$level_id
			)
		);
		if ( ! is_array( $keys ) || '' !== $wpdb->last_error ) {
			if ( $operation ) { $operation->fail(); }
			return false;
		}
		foreach ( $keys as $meta_key ) {
			if ( ! in_array( (string) $meta_key, array( 'confirmation_in_email', 'membership_account_message', 'level_image', 'enable_avatars' ), true ) ) {
				return false;
			}
		}
		return true;
	}
}
