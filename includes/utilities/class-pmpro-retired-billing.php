<?php
/**
 * Queues one retired-billing task. The handler is registered.
 *
 * @package TutorPress_PMPro
 */
namespace TUTORPRESS_PMPRO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 1.0.9
 */
class PMPro_Retired_Billing {
	/** @var bool One log when the scheduler class is missing. */
	private static $logged_missing_scheduler = false;

	/**
	 * Queue the billing-stop task for one user and level.
	 *
	 * @param int $user_id  User id.
	 * @param int $level_id Level id.
	 * @return void
	 */
	private static function queue_task( int $user_id, int $level_id ): void {
		if ( $user_id <= 0 || $level_id <= 0 ) {
			return;
		}
		if ( ! class_exists( 'PMPro_Action_Scheduler' ) ) {
			if ( ! self::$logged_missing_scheduler ) {
				self::$logged_missing_scheduler = true;
				error_log( '[TP-PMPRO] retired billing not queued; PMPro_Action_Scheduler is missing' );
			}
			return;
		}
		\PMPro_Action_Scheduler::instance()->maybe_add_task(
			'tutorpress_pmpro_stop_retired_billing',
			array(
				'user_id'  => $user_id,
				'level_id' => $level_id,
			),
			'pmpro_async_tasks'
		);
	}

	/**
	 * One task per user with an active subscription for this level.
	 *
	 * @param int $level_id Level id.
	 * @return void
	 */
	public static function queue_for_level( int $level_id ): void {
		if ( $level_id <= 0 || ! class_exists( 'PMPro_Subscription' ) ) {
			return;
		}
		$subscriptions = \PMPro_Subscription::get_subscriptions(
			array(
				'membership_level_id' => $level_id,
				'status'              => 'active',
				'limit'               => 0,
			)
		);
		$seen = array();
		foreach ( $subscriptions as $subscription ) {
			$user_id = (int) $subscription->get_user_id();
			if ( isset( $seen[ $user_id ] ) ) {
				continue;
			}
			$seen[ $user_id ] = true;
			self::queue_task( $user_id, $level_id );
		}
	}

	/**
	 * Queue one task when a retired recurring level is checked out.
	 *
	 * @param int    $user_id User id.
	 * @param object $order   Checkout order.
	 * @return void
	 */
	public static function on_checkout( $user_id, $order ): void {
		$user_id  = (int) $user_id;
		$level_id = is_object( $order ) ? (int) $order->membership_id : 0;
		if ( $user_id <= 0 || $level_id <= 0 || ! function_exists( 'pmpro_getLevel' ) ) {
			return;
		}
		$level = pmpro_getLevel( $level_id );
		if ( empty( $level ) || 0 !== (int) $level->allow_signups ) {
			return;
		}
		$billing = isset( $level->billing_amount ) ? (float) $level->billing_amount : 0.0;
		$cycle   = isset( $level->cycle_number ) ? (int) $level->cycle_number : 0;
		if ( $billing <= 0 && 0 === $cycle ) {
			return;
		}
		if ( 'retire' !== PMPro_Level_Sale_Rule::get_marker( $level_id ) ) {
			return;
		}
		self::queue_task( $user_id, $level_id );
	}

	/**
	 * Re-read state for one queued user. Cancel at period end, immediately, or at the gateway only.
	 *
	 * @param int $user_id  User id.
	 * @param int $level_id Level id.
	 * @return void
	 */
	public static function stop( $user_id, $level_id ): void {
		$user_id  = (int) $user_id;
		$level_id = (int) $level_id;
		if ( $user_id <= 0 || $level_id <= 0 || ! function_exists( 'pmpro_getLevel' ) ) {
			return;
		}
		$level = pmpro_getLevel( $level_id );
		if ( empty( $level ) || 0 !== (int) $level->allow_signups ) {
			return;
		}
		if ( 'retire' !== PMPro_Level_Sale_Rule::get_marker( $level_id ) ) {
			return;
		}
		if ( ! class_exists( 'PMPro_Subscription' ) ) {
			return;
		}
		$subscriptions = \PMPro_Subscription::get_subscriptions_for_user( $user_id, $level_id );
		if ( empty( $subscriptions ) ) {
			return;
		}
		$next_payment_date = self::next_payment_date( $subscriptions );
		$has_level         = function_exists( 'pmpro_getSpecificMembershipLevelForUser' )
			&& pmpro_getSpecificMembershipLevelForUser( $user_id, $level_id );
		$cancel_later      = $has_level
			&& ! empty( $next_payment_date )
			&& apply_filters( 'pmpro_cancel_on_next_payment_date', true, $level_id, $user_id );
		if ( ! $cancel_later ) {
			if ( $has_level ) {
				$cancelled = function_exists( 'pmpro_cancelMembershipLevel' )
					&& pmpro_cancelMembershipLevel( $level_id, $user_id, 'cancelled' );
				$user      = get_userdata( $user_id );
				if ( $cancelled && $user instanceof \WP_User ) {
					$email = new \PMProEmail();
					$email->sendCancelEmail( $user, $level_id );
					$email = new \PMProEmail();
					$email->sendCancelAdminEmail( $user, $level_id );
				}
				return;
			}
			foreach ( $subscriptions as $subscription ) {
				$subscription->cancel_at_gateway();
			}
			return;
		}
		pmpro_set_expiration_date( $user_id, $level_id, $next_payment_date );
		foreach ( $subscriptions as $subscription ) {
			$subscription->cancel_at_gateway();
		}
		$user = get_userdata( $user_id );
		if ( ! $user instanceof \WP_User ) {
			return;
		}
		$email = new \PMProEmail();
		$email->sendCancelOnNextPaymentDateEmail( $user, $level_id );
		$email = new \PMProEmail();
		$email->sendCancelOnNextPaymentDateAdminEmail( $user, $level_id );
	}

	/**
	 * Furthest future next payment date with no pending order.
	 *
	 * @param array $subscriptions Active subscriptions.
	 * @return int|false
	 */
	private static function next_payment_date( array $subscriptions ) {
		$next_payment_date = false;
		foreach ( $subscriptions as $subscription ) {
			$candidate = $subscription->get_next_payment_date();
			$pending   = $subscription->get_orders(
				array(
					'status' => 'pending',
					'limit'  => 1,
				)
			);
			$later = empty( $next_payment_date ) || $candidate > $next_payment_date;
			if ( ! empty( $candidate ) && $candidate > current_time( 'timestamp' ) && $later && empty( $pending ) ) {
				$next_payment_date = $candidate;
			}
		}
		return $next_payment_date;
	}
}
