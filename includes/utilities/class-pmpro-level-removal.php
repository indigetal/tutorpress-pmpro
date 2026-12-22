<?php
/**
 * Removes one level from a course or bundle.
 *
 * @package TutorPress_PMPro
 */

namespace TUTORPRESS_PMPRO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deletes, retires, or unlinks each level on its own.
 *
 * @since 1.0.9
 */
class PMPro_Level_Removal {

	/**
	 * Remove one level from one course or bundle.
	 *
	 * Resolves with adoption, as save-path writers do, so a legacy one-time
	 * level gets this type's reverse key first, even when it isn't deleted.
	 *
	 * @since 1.0.9
	 *
	 * @param int    $level_id  PMPro level id.
	 * @param int    $object_id Course or bundle id.
	 * @param string $cause     switch or retire.
	 * @param PMPro_Level_Resolution_Operation|null $operation Optional checked operation.
	 * @return string skipped, unlinked, retired, an unlink, retire, or delete_level code, or a guard code.
	 */
	public static function remove( int $level_id, int $object_id, string $cause, ?PMPro_Level_Resolution_Operation $operation = null ): string {
		$resolved = PMPro_Level_Resolver::resolve( $object_id, true, $operation );
		$owned    = in_array( $level_id, $resolved['owned'], true );
		if ( ! $owned && ! in_array( $level_id, $resolved['shared'], true ) ) {
			return 'skipped';
		}
		if ( ! class_exists( '\\TUTORPRESS_PMPRO\\PMPro_Level_Cleanup' ) ) {
			require_once __DIR__ . '/class-pmpro-level-cleanup.php';
		}
		if ( ! $owned ) {
			$unlinked = PMPro_Level_Cleanup::unlink_shared_level( $object_id, $level_id );
			return 'ok' === $unlinked ? 'unlinked' : $unlinked;
		}
		$type = (string) get_post_type( $object_id );
		$code = PMPro_Level_Deletion_Guard::evaluate( $level_id, $object_id, $type );
		if ( 'allowed' === $code || 'shared_unlink' === $code ) {
			return PMPro_Level_Deletion_Coordinator::delete_level( $level_id, $object_id, $type );
		}
		if ( 'protected' === $code || 'ineligible' === $code ) {
			return self::retire( $level_id, $cause, $operation ? (string) $resolved['rows'][ $level_id ]['marker'] : null );
		}
		return $code;
	}

	/**
	 * Turns signups off; a switch marks only a level on or marked unpublish or create.
	 *
	 * @since 1.0.9
	 *
	 * @param int    $level_id Level id.
	 * @param string $cause    switch or retire.
	 * @param string|null $marker Checked marker, or null for ordinary reads.
	 * @return string retired, or partial_failure on a failed read or write.
	 */
	private static function retire( int $level_id, string $cause, ?string $marker = null ): string {
		$level = pmpro_getLevel( $level_id );
		if ( empty( $level ) ) {
			return 'partial_failure';
		}
		$marker = null === $marker ? PMPro_Level_Sale_Rule::get_marker( $level_id ) : $marker;
		$on     = 1 === (int) $level->allow_signups || in_array( $marker, array( 'unpublish', 'create' ), true );
		$mark   = 'retire' === $cause || ( $on && 'retire' !== $marker );
		if ( $mark && ! PMPro_Level_Sale_Rule::set_marker( $level_id, 'retire' === $cause ? 'retire' : 'switch' ) ) {
			return 'partial_failure';
		}
		return PMPro_Level_Sale_Rule::set_signups( $level_id, 0 ) ? 'retired' : 'partial_failure';
	}
}
