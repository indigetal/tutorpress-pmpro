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
	 * A legacy one-time match is returned in owned and adopted.
	 *
	 * @since 1.0.9
	 *
	 * @param int  $object_id Course or bundle id.
	 * @param bool $adopt     Write this type's reverse key on each adopted level.
	 * @return array{one_time: int[], recurring: int[], owned: int[], adopted: int[], shared: int[]}
	 */
	public static function resolve( int $object_id, bool $adopt = false ): array {
		$out = array(
			'one_time'  => array(),
			'recurring' => array(),
			'owned'     => array(),
			'adopted'   => array(),
			'shared'    => array(),
		);
		$object_id = absint( $object_id );
		$post_type = $object_id > 0 ? get_post_type( $object_id ) : '';
		if ( 'courses' !== $post_type && 'course-bundle' !== $post_type ) {
			return $out;
		}

		global $wpdb;
		$ids = array();
		if ( ! empty( $wpdb->pmpro_memberships_pages ) ) {
			$pages = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT membership_id FROM {$wpdb->pmpro_memberships_pages} WHERE page_id = %d",
					$object_id
				)
			);
			$ids = array_merge( $ids, array_map( 'absint', (array) $pages ) );
		}
		$list = get_post_meta( $object_id, '_tutorpress_pmpro_levels', true );
		if ( is_array( $list ) ) {
			$ids = array_merge( $ids, array_map( 'absint', $list ) );
		}
		$reverse_key = 'course-bundle' === $post_type ? 'tutorpress_bundle_id' : 'tutorpress_course_id';
		if ( ! empty( $wpdb->pmpro_membership_levelmeta ) ) {
			$reverse = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT pmpro_membership_level_id FROM {$wpdb->pmpro_membership_levelmeta} WHERE meta_key = %s AND meta_value = %s",
					$reverse_key,
					(string) $object_id
				)
			);
			$ids = array_merge( $ids, array_map( 'absint', (array) $reverse ) );
		}
		$group_id = absint( get_post_meta( $object_id, '_tutorpress_pmpro_group_id', true ) );
		if ( $group_id > 0 && ! empty( $wpdb->pmpro_membership_levels_groups ) ) {
			$grouped = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT `level` FROM {$wpdb->pmpro_membership_levels_groups} WHERE `group` = %d",
					$group_id
				)
			);
			$ids = array_merge( $ids, array_map( 'absint', (array) $grouped ) );
		}
		$ids = array_values( array_unique( array_filter( $ids ) ) );
		sort( $ids, SORT_NUMERIC );

		if ( ! empty( $wpdb->pmpro_membership_levels ) ) {
			foreach ( $ids as $level_id ) {
				$row = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT id, name, billing_amount, cycle_number FROM {$wpdb->pmpro_membership_levels} WHERE id = %d",
						$level_id
					),
					ARRAY_A
				);
				if ( ! is_array( $row ) || empty( $row['id'] ) ) {
					continue;
				}
				$model = function_exists( 'get_pmpro_membership_level_meta' ) ? get_pmpro_membership_level_meta( (int) $row['id'], 'TUTORPRESS_PMPRO_membership_model', true ) : '';
				if ( is_string( $model ) ? '' !== $model : ! empty( $model ) ) {
					continue;
				}
				$billing       = isset( $row['billing_amount'] ) ? (float) $row['billing_amount'] : null;
				$cycle         = isset( $row['cycle_number'] ) ? (int) $row['cycle_number'] : null;
				$key           = ( 0.0 === $billing && 0 === $cycle ) ? 'one_time' : 'recurring';
				$out[ $key ][] = (int) $row['id'];
				$owner_value   = '';
				if ( ! empty( $wpdb->pmpro_membership_levelmeta ) ) {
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
				$other        = ( ! $owner_failed && ! $is_owned ) ? self::another_object_links( (int) $row['id'], $object_id ) : false;
				if ( true === $other ) {
					$out['shared'][] = (int) $row['id'];
				}
				$name = isset( $row['name'] ) ? (string) $row['name'] : '';
				if ( 'one_time' === $key && ! $is_owned && ! $owner_failed && false === $other && str_ends_with( $name, ' (One-time)' ) && self::legacy_level_meta( (int) $row['id'] ) ) {
					$out['adopted'][] = (int) $row['id'];
					$out['owned'][]   = (int) $row['id'];
					if ( $adopt && function_exists( 'update_pmpro_membership_level_meta' ) ) {
						update_pmpro_membership_level_meta( (int) $row['id'], $reverse_key, (int) $object_id );
					}
				}
			}
		}

		return $out;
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
	private static function another_object_links( int $level_id, int $object_id ): ?bool {
		global $wpdb;
		$ids = array();
		$failed = false;
		if ( empty( $wpdb->pmpro_memberships_pages ) ) {
			$failed = true;
		} else {
			$pages = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT page_id FROM {$wpdb->pmpro_memberships_pages} WHERE membership_id = %d",
					$level_id
				)
			);
			if ( '' !== $wpdb->last_error || ! is_array( $pages ) ) {
				$failed = true;
			} else {
				$ids = array_merge( $ids, $pages );
			}
		}
		if ( empty( $wpdb->pmpro_membership_levelmeta ) ) {
			$failed = true;
		} else {
			$reverse = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT meta_value FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d AND meta_key IN (%s, %s)",
					$level_id,
					'tutorpress_course_id',
					'tutorpress_bundle_id'
				)
			);
			if ( '' !== $wpdb->last_error || ! is_array( $reverse ) ) {
				$failed = true;
			} else {
				$ids = array_merge( $ids, $reverse );
			}
		}
		if ( empty( $wpdb->postmeta ) ) {
			$failed = true;
		} else {
			$listed = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s",
					'_tutorpress_pmpro_levels'
				),
				ARRAY_A
			);
			if ( '' !== $wpdb->last_error || ! is_array( $listed ) ) {
				$failed = true;
			} else {
				foreach ( $listed as $list_row ) {
					$list = maybe_unserialize( $list_row['meta_value'] );
					if ( is_array( $list ) && in_array( $level_id, array_map( 'absint', $list ), true ) ) {
						$ids[] = $list_row['post_id'];
					}
				}
			}
		}
		if ( empty( $wpdb->pmpro_membership_levels_groups ) ) {
			$failed = true;
		} elseif ( ! empty( $wpdb->postmeta ) ) {
			$groups = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT `group` FROM {$wpdb->pmpro_membership_levels_groups} WHERE `level` = %d",
					$level_id
				)
			);
			if ( '' !== $wpdb->last_error || ! is_array( $groups ) ) {
				$failed = true;
			} else {
				$groups = array_values( array_filter( array_map( 'absint', $groups ) ) );
				if ( $groups ) {
					$grouped = $wpdb->get_results(
						$wpdb->prepare(
							"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s",
							'_tutorpress_pmpro_group_id'
						),
						ARRAY_A
					);
					if ( '' !== $wpdb->last_error || ! is_array( $grouped ) ) {
						$failed = true;
					} else {
						foreach ( $grouped as $group_row ) {
							if ( in_array( absint( $group_row['meta_value'] ), $groups, true ) ) {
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
			$post_type = get_post_type( $id );
			if ( false === $post_type && '' !== $wpdb->last_error ) {
				$failed = true;
				continue;
			}
			if ( in_array( $post_type, array( 'courses', 'course-bundle' ), true ) ) {
				return true;
			}
		}
		return $failed ? null : false;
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
	private static function legacy_level_meta( int $level_id ): bool {
		global $wpdb;
		if ( empty( $wpdb->pmpro_membership_levelmeta ) ) {
			return false;
		}
		$keys = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT meta_key FROM {$wpdb->pmpro_membership_levelmeta} WHERE pmpro_membership_level_id = %d",
				$level_id
			)
		);
		if ( ! is_array( $keys ) || '' !== $wpdb->last_error ) {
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
