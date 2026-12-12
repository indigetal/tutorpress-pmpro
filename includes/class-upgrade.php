<?php
/**
 * Ordered upgrade steps for tutorpress_pmpro_db_version.
 *
 * @package TutorPress_PMPro
 */

namespace TUTORPRESS_PMPRO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stored upgrade chain. A step that throws does not advance the version.
 */
class Upgrade {

	/**
	 * Run steps().
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		self::run_steps( self::steps() );
	}

	/**
	 * Registered steps. Empty until a real step is added.
	 *
	 * @return array<int, callable>
	 */
	public static function steps() {
		return array();
	}

	/**
	 * Run each step numbered above the stored version.
	 *
	 * Reads and writes tutorpress_pmpro_db_version with get_option and update_option.
	 *
	 * @param array<int, callable> $steps Step number to callable.
	 * @return void
	 */
	public static function run_steps( array $steps ) {
		$version = (int) get_option( 'tutorpress_pmpro_db_version', 0 );
		ksort( $steps, SORT_NUMERIC );
		foreach ( $steps as $number => $step ) {
			$number = (int) $number;
			if ( $number <= $version ) {
				continue;
			}
			call_user_func( $step );
			update_option( 'tutorpress_pmpro_db_version', $number );
			$version = $number;
		}
	}
}
