<?php
/**
 * Membership expiration of a PMPro level.
 *
 * @package TutorPress_PMPro
 */

namespace TUTORPRESS_PMPRO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and stores a level's expiration where PMPro's Edit Level screen stores it.
 *
 * @since 1.0.9
 */
class PMPro_Level_Expiration {

	/** The REST field that carries a course's or bundle's expiration. */
	public const FIELD = 'tutorpress_pmpro_expiration';

	/** The periods PMPro's Edit Level screen offers. */
	private const PERIODS = array( 'Hour', 'Day', 'Week', 'Month', 'Year' );

	/** What the unsigned `expiration_number` column can hold. */
	private const NUMBER_RANGE = array( 'options' => array( 'min_range' => 0, 'max_range' => 4294967295 ) );

	/**
	 * Returns what an edit stores: the option's `pattern`, blank for none, and the `columns` to write.
	 *
	 * @since 1.0.9
	 * @param array $edit The edit: `type`, and the values that type needs.
	 * @param bool  $new  Whether the level is being created. If not, a date returns no columns.
	 * @return array|null Null for an edit it can't read, which is never treated as Off.
	 */
	public static function normalize( array $edit, bool $new ): ?array {
		$type    = $edit['type'] ?? null;
		$pattern = '';
		$columns = array( 'expiration_number' => 0, 'expiration_period' => '0' );
		if ( 'duration' === $type ) {
			$number = $edit['number'] ?? null;
			$number = '' === $number ? 0 : filter_var( $number, FILTER_VALIDATE_INT, self::NUMBER_RANGE );
			$period = $edit['period'] ?? null;
			if ( false === $number || ! in_array( $period, self::PERIODS, true ) ) {
				return null;
			}
			if ( $number > 0 ) {
				$columns = array( 'expiration_number' => $number, 'expiration_period' => $period );
			}
		} elseif ( 'date' === $type ) {
			$raw     = $edit['pattern'] ?? null;
			$pattern = is_string( $raw ) ? strtoupper( trim( sanitize_text_field( $raw ) ) ) : null;
			if ( null === $pattern || ( '' === $pattern && '' !== trim( $raw ) ) ) {
				return null;
			}
			$columns = $new ? $columns : array(); // An existing level keeps its own duration, as on Edit Level.
		} elseif ( 'none' !== $type ) {
			return null;
		}
		return array( 'columns' => $columns, 'pattern' => $pattern );
	}

	/**
	 * Writes one expiration edit to a level. An edit it can't read is refused.
	 *
	 * @since 1.0.9
	 * @param int   $level_id Level id.
	 * @param array $edit     The edit, as for normalize().
	 * @param PMPro_Level_Resolution_Operation $operation The save's operation, which records what to expect.
	 * @param bool  $new      True right after an insert that already holds the columns. Only the option is written.
	 * @return bool True when the edit is confirmed as stored. For a new level, that covers only the option.
	 */
	public static function write( int $level_id, array $edit, PMPro_Level_Resolution_Operation $operation, bool $new = false ): bool {
		global $wpdb;
		$values = self::normalize( $edit, $new );
		if ( null === $values ) {
			return false;
		}
		list( 'columns' => $columns, 'pattern' => $pattern ) = $values;
		$sql    = "SELECT expiration_number, expiration_period FROM {$wpdb->pmpro_membership_levels} WHERE id = %d";
		$expect = $columns ? $columns : $wpdb->get_row( $wpdb->prepare( $sql, $level_id ), ARRAY_A );
		$target = $expect ? array_map( 'strval', $expect + array( 'pattern' => $pattern ) ) : null;
		$operation->expiration_targets[ $level_id ] = $target; // Before the write, so a failed write is noticed too.
		// If the columns fail or the level can't be read, keep the date, so paid access doesn't lose its end.
		if ( ! $expect || ( $columns && ! $new && ! PMPro_Level_Writer::update( $level_id, $columns ) ) ) {
			return false;
		}
		$option = 'pmprosed_' . $level_id;
		if ( '' === $pattern ) {
			delete_option( $option );
		} else {
			update_option( $option, $pattern, false );
			// An unchanged value skips the autoload argument above. This function needs WordPress 6.4.
			if ( function_exists( 'wp_set_option_autoload' ) ) {
				wp_set_option_autoload( $option, false );
			}
		}
		// WordPress caches the option as missing even when deleting it failed, so read the stored row.
		$sql    = "SELECT COUNT(*), MAX(option_value), MAX(autoload) IN ( 'off', 'no' ) FROM {$wpdb->options} WHERE option_name = %s";
		$wanted = '' === $pattern ? array( '0', null, null ) : array( '1', $pattern, '1' );
		if ( $wanted === $wpdb->get_row( $wpdb->prepare( $sql, $option ), ARRAY_N ) ) { // Null means the read failed.
			return true;
		}
		// Otherwise PMPro, and the next save, could read a cached value that isn't the stored one.
		wp_cache_delete( $option, 'options' );
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		return false;
	}

	/**
	 * Checks that each level this save wrote an expiration to has it stored, reading the database and not the cache.
	 *
	 * @since 1.0.9
	 * @param PMPro_Level_Resolution_Operation $operation The save's operation, with what write() recorded.
	 * @return bool False if nothing was recorded, or if any level can't be read or differs from what was recorded.
	 */
	public static function check( PMPro_Level_Resolution_Operation $operation ): bool {
		global $wpdb;
		$sql = "SELECT l.expiration_number, l.expiration_period, o.option_value AS pattern
			FROM {$wpdb->pmpro_membership_levels} l LEFT JOIN {$wpdb->options} o ON o.option_name = %s WHERE l.id = %d";
		if ( ! $operation->expiration_targets || in_array( null, $operation->expiration_targets, true ) ) {
			return false;
		}
		foreach ( $operation->expiration_targets as $level_id => $target ) {
			$wpdb->flush(); // Otherwise a read that never runs would return the previous level's row.
			$target['pattern'] = '' === $target['pattern'] ? null : $target['pattern']; // Null means no option row.
			if ( $target !== $wpdb->get_row( $wpdb->prepare( $sql, 'pmprosed_' . $level_id, $level_id ), ARRAY_A ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Returns the expiration of a course's or bundle's live one-time level, in the shape an edit uses. Writes nothing.
	 * With no live level, it reads the switched-off one that PMPro_Level_Sale_Rule::reactivate() would turn on first.
	 *
	 * @since 1.0.9
	 * @param int $object_id Course or bundle id.
	 * @return array `type`, `number`, `period`, `pattern` and `level_id`. Off with id 0 if no level can be read.
	 */
	public static function read( int $object_id ): array {
		$owned   = PMPro_Level_Sale_Rule::in_extras_order( PMPro_Level_Resolver::resolve( $object_id ), 'one_time' );
		$marked  = fn( $markers ) => array_filter( $owned, fn( $id ) => in_array( PMPro_Level_Sale_Rule::get_marker( $id ), $markers, true ) );
		$live    = $marked( array( '', 'unpublish' ) );
		$ids     = $live ? $live : $marked( array( 'switch', 'create' ) );
		$level   = $ids ? pmpro_getLevel( current( $ids ) ) : null;
		$id      = (int) ( $level->id ?? 0 );
		$pattern = $id ? (string) pmpro_get_set_expiration_date( $id ) : '';
		$number  = (int) ( $level->expiration_number ?? 0 );
		$period  = in_array( $level->expiration_period ?? '', self::PERIODS, true ) ? $level->expiration_period : 'Month';
		$type    = $pattern ? 'date' : ( $number > 0 ? 'duration' : 'none' );
		return compact( 'type', 'number', 'period', 'pattern' ) + array( 'level_id' => $id );
	}

	/**
	 * Registers the REST field. An edit that normalize() can't read is refused before the post is saved.
	 * The field has no update callback, because the level may not exist until the post's levels are reconciled.
	 *
	 * @since 1.0.9
	 * @param string[] $post_types Post types to add the field to.
	 */
	public static function register( array $post_types ): void {
		$range      = self::NUMBER_RANGE['options'];
		$properties = array(
			'type'     => array( 'type' => 'string', 'enum' => array( 'none', 'duration', 'date' ), 'required' => true ),
			'number'   => array( 'type' => 'integer', 'minimum' => $range['min_range'], 'maximum' => $range['max_range'] ),
			'period'   => array( 'type' => 'string', 'enum' => self::PERIODS ),
			'pattern'  => array( 'type' => 'string' ),
			'level_id' => array( 'type' => 'integer', 'readonly' => true ),
		);
		$options    = array(
			'validate_callback' => function ( $value, $request, $param ) {
				$valid = rest_validate_request_arg( $value, $request, $param );
				$edit  = true === $valid ? rest_sanitize_request_arg( $value, $request, $param ) : array();
				return true === $valid ? null !== self::normalize( $edit, false ) : $valid;
			},
			// WordPress doesn't validate a null, which means no edit, but its own sanitizer would make it an empty object.
			'sanitize_callback' => fn( $value, $request, $param ) => null === $value ? null : rest_sanitize_request_arg( $value, $request, $param ),
		);
		$schema     = array( 'type' => 'object', 'context' => array( 'edit' ), 'properties' => $properties, 'arg_options' => $options );
		$read       = fn( $post ) => self::read( (int) $post['id'] );
		register_rest_field( $post_types, self::FIELD, array( 'get_callback' => $read, 'schema' => $schema ) );
	}
}
