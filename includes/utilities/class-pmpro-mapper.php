<?php
/**
 * PMPro Mapper
 *
 * Small mapping helpers to translate between TutorPress UI subscription
 * shape and PMPro membership level arrays/objects.
 *
 * @package TutorPress-PMPro
 */

defined( 'ABSPATH' ) || exit;

class TutorPress_PMPro_Mapper {

    /**
     * Map TutorPress UI payload to PMPro membership level array suitable for DB/API.
     *
     * @param array $ui
     * @return array
     */
    public function map_ui_to_pmpro( array $ui ): array {
        $regular_price      = isset( $ui['regular_price'] ) ? floatval( $ui['regular_price'] ) : 0.0;
        $recurring_value    = isset( $ui['recurring_value'] ) ? intval( $ui['recurring_value'] ) : 0;
        $recurring_interval = isset( $ui['recurring_interval'] ) ? ucfirst( strtolower( $ui['recurring_interval'] ) ) : '';
        $recurring_limit    = isset( $ui['recurring_limit'] ) ? intval( $ui['recurring_limit'] ) : 0;

        $payment_type = isset( $ui['payment_type'] ) ? $ui['payment_type'] : null;

        // One-time purchase mapping: initial payment is the one-time price, no recurring billing
        if ( 'one_time' === $payment_type ) {
            return array(
                'name'            => sanitize_text_field( $ui['plan_name'] ?? $ui['name'] ?? '' ),
                'description'     => sanitize_textarea_field( $ui['description'] ?? $ui['short_description'] ?? '' ),
                'initial_payment' => isset( $ui['regular_price'] ) ? floatval( $ui['regular_price'] ) : $regular_price,
                'billing_amount'  => 0,
                'cycle_number'    => 0,
                'cycle_period'    => '',
                'billing_limit'   => 0,
                'trial_limit'     => isset( $ui['trial_value'] ) ? intval( $ui['trial_value'] ) : 0,
                'trial_amount'    => isset( $ui['trial_fee'] ) ? floatval( $ui['trial_fee'] ) : 0.0,
                'meta'            => array(
                    'sale_price' => isset( $ui['sale_price'] ) ? $ui['sale_price'] : null,
                    'sale_price_from' => isset( $ui['sale_price_from'] ) ? $ui['sale_price_from'] : null,
                    'sale_price_to' => isset( $ui['sale_price_to'] ) ? $ui['sale_price_to'] : null,
                    'provide_certificate' => isset( $ui['provide_certificate'] ) ? (bool) $ui['provide_certificate'] : null,
                    'is_featured' => isset( $ui['is_featured'] ) ? (bool) $ui['is_featured'] : null,
                ),
            );
        }

        // Recurring/default mapping
        return array(
            'name'            => sanitize_text_field( $ui['plan_name'] ?? $ui['name'] ?? '' ),
            'description'     => sanitize_textarea_field( $ui['description'] ?? $ui['short_description'] ?? '' ),
            // initial_payment is enrollment_fee when provided, otherwise 0 (recurring plans often have no initial payment)
            'initial_payment' => isset( $ui['enrollment_fee'] ) ? floatval( $ui['enrollment_fee'] ) : 0.0,
            // Prefer explicit recurring monetary amount, fall back to regular price as last resort
            'billing_amount'  => isset( $ui['recurring_price'] ) ? floatval( $ui['recurring_price'] ) : ( isset( $ui['regular_price'] ) ? floatval( $ui['regular_price'] ) : 0.0 ),
            'cycle_number'    => $recurring_value,
            'cycle_period'    => $recurring_interval,
            'billing_limit'   => $recurring_limit,
            'trial_limit'     => isset( $ui['trial_value'] ) ? intval( $ui['trial_value'] ) : 0,
            'trial_amount'    => isset( $ui['trial_fee'] ) ? floatval( $ui['trial_fee'] ) : 0.0,
            'meta'            => array(
                'sale_price' => isset( $ui['sale_price'] ) ? $ui['sale_price'] : null,
                'sale_price_from' => isset( $ui['sale_price_from'] ) ? $ui['sale_price_from'] : null,
                'sale_price_to' => isset( $ui['sale_price_to'] ) ? $ui['sale_price_to'] : null,
                'provide_certificate' => isset( $ui['provide_certificate'] ) ? (bool) $ui['provide_certificate'] : null,
                'is_featured' => isset( $ui['is_featured'] ) ? (bool) $ui['is_featured'] : null,
            ),
        );
    }

    /**
     * Map a PMPro level (object|array) to TutorPress UI shape.
     *
     * @param object|array $level
     * @return array
     */
    public function map_pmpro_to_ui( $level ): array {
        $l = is_object( $level ) ? (array) $level : (array) $level;
        // Read level meta values (UI-only fields)
        $meta_sale = null;
        $meta_tutorpress_sale = null;
        $meta_provide_certificate = null;
        $meta_is_featured = null;
        $meta_regular_initial_payment = null;
        $meta_regular_price = null;
        $meta_sale_from = null;
        $meta_sale_to = null;
        
        if ( function_exists( 'get_pmpro_membership_level_meta' ) ) {
            $meta_sale = get_pmpro_membership_level_meta( $l['id'] ?? 0, 'sale_price', true );
            $meta_tutorpress_sale = get_pmpro_membership_level_meta( $l['id'] ?? 0, 'tutorpress_sale_price', true );
            $meta_provide_certificate = get_pmpro_membership_level_meta( $l['id'] ?? 0, 'provide_certificate', true );
            $meta_is_featured = get_pmpro_membership_level_meta( $l['id'] ?? 0, 'is_featured', true );
            
            // A one-time bundle level keeps its course total here. On any other level it is an old copy of the price.
            $meta_regular_price = get_pmpro_membership_level_meta( $l['id'] ?? 0, 'tutorpress_regular_price', true );

            // Sale window dates, used when a sale is scheduled.
            $meta_sale_from = get_pmpro_membership_level_meta( $l['id'] ?? 0, 'tutorpress_sale_price_from', true );
            $meta_sale_to = get_pmpro_membership_level_meta( $l['id'] ?? 0, 'tutorpress_sale_price_to', true );
        }

        // Derive payment_type from PMPro level data
        // If billing_amount is 0 and cycle_number is 0, it's a one-time purchase
        $billing_amount = isset( $l['billing_amount'] ) ? floatval( $l['billing_amount'] ) : 0.0;
        $cycle_number = isset( $l['cycle_number'] ) ? intval( $l['cycle_number'] ) : 0;
        $payment_type = ( $billing_amount <= 0 && $cycle_number === 0 ) ? 'one_time' : 'recurring';

        // enrollment_fee is initial_payment, except on a one-time bundle level with a higher course total
        $enrollment_fee = isset( $l['initial_payment'] ) ? floatval( $l['initial_payment'] ) : 0.0;

        $sale_price = ( $meta_sale !== '' && $meta_sale !== null && $meta_sale !== false ) ? $meta_sale : null;
        if ( is_scalar( $meta_tutorpress_sale ) && '' !== $meta_tutorpress_sale && null !== $meta_tutorpress_sale && false !== $meta_tutorpress_sale ) {
            $checkout_sale_amount = floatval( $meta_tutorpress_sale );
            if ( $checkout_sale_amount > 0 && $checkout_sale_amount < $enrollment_fee ) {
                $sale_price = $meta_tutorpress_sale;
            }
        }

        // A one-time bundle level sells at initial_payment, as in Sale_Price_Handler. Any stored sale is ignored.
        if ( function_exists( 'get_pmpro_membership_level_meta' ) && $this->is_one_time_bundle_level( (int) ( $l['id'] ?? 0 ) ) ) {
            $course_total = floatval( $meta_regular_price );
            $sale_price   = null;
            if ( $enrollment_fee > 0 && $course_total > $enrollment_fee ) {
                $sale_price     = (string) $enrollment_fee;
                $enrollment_fee = $course_total;
            }
        }

        // Delay and expiration. An empty id or a missing reader is the empty result.
        $level_id = $l['id'] ?? 0;

        $subscription_delay = '';
        if ( ! empty( $level_id ) && function_exists( 'pmpro_get_subscription_delay' ) ) {
            $subscription_delay = pmpro_get_subscription_delay( $level_id );
        }
        if ( empty( $subscription_delay ) ) {
            $subscription_delay_type = 'none';
        } elseif ( is_numeric( $subscription_delay ) ) {
            $subscription_delay_type = 'days';
        } else {
            $subscription_delay_type = 'date';
        }

        $expiration_date_pattern = '';
        if ( ! empty( $level_id ) && function_exists( 'pmpro_get_set_expiration_date' ) ) {
            $expiration_date_pattern = pmpro_get_set_expiration_date( $level_id );
        }
        if ( empty( $expiration_date_pattern ) ) {
            $expiration_date_pattern = '';
        } else {
            $expiration_date_pattern = (string) $expiration_date_pattern;
        }

        $expiration_number = isset( $l['expiration_number'] ) ? intval( $l['expiration_number'] ) : 0;
        $allowed_periods   = array( 'Hour', 'Day', 'Week', 'Month', 'Year' );
        $raw_period        = isset( $l['expiration_period'] ) ? (string) $l['expiration_period'] : '';
        $expiration_period = in_array( $raw_period, $allowed_periods, true ) ? $raw_period : 'Month';

        if ( ! empty( $expiration_date_pattern ) ) {
            $expiration_type = 'date';
        } elseif ( $expiration_number > 0 ) {
            $expiration_type = 'duration';
        } else {
            $expiration_type = 'none';
        }

        return array(
            'id'                => (int) ( $l['id'] ?? 0 ),
            'plan_name'         => $l['name'] ?? '',
            'description'       => $l['description'] ?? '',
            // regular_price here represents the recurring/renewal price (billing_amount)
            'regular_price'     => $billing_amount,
            // enrollment_fee is the regular price (not the sale price)
            'enrollment_fee'    => $enrollment_fee,
            'payment_type'      => $payment_type,
            'recurring_value'   => $cycle_number,
            // Normalize interval to lowercase token expected by the UI (e.g. 'month', 'week')
            'recurring_interval'=> isset( $l['cycle_period'] ) ? strtolower( trim( $l['cycle_period'] ) ) : '',
            'recurring_limit'   => isset( $l['billing_limit'] ) ? intval( $l['billing_limit'] ) : 0,
            'trial_value'       => isset( $l['trial_limit'] ) ? intval( $l['trial_limit'] ) : 0,
            'trial_fee'         => isset( $l['trial_amount'] ) ? floatval( $l['trial_amount'] ) : 0.0,
            'sale_price'        => $sale_price,
            'sale_price_from'   => ( $meta_sale_from !== '' && $meta_sale_from !== null && $meta_sale_from !== false ) ? $meta_sale_from : null,
            'sale_price_to'     => ( $meta_sale_to !== '' && $meta_sale_to !== null && $meta_sale_to !== false ) ? $meta_sale_to : null,
            'provide_certificate'=> is_null( $meta_provide_certificate ) ? null : (bool) $meta_provide_certificate,
            'is_featured'       => is_null( $meta_is_featured ) ? null : (bool) $meta_is_featured,
            'status'            => 'active',
            'subscription_delay_type'    => $subscription_delay_type,
            'subscription_delay_days'    => ( 'days' === $subscription_delay_type ) ? max( 1, intval( $subscription_delay ) ) : 0,
            'subscription_delay_pattern' => ( 'date' === $subscription_delay_type ) ? (string) $subscription_delay : '',
            'expiration_type'            => $expiration_type,
            'expiration_number'          => $expiration_number,
            'expiration_period'          => $expiration_period,
            'expiration_date_pattern'    => $expiration_date_pattern,
        );
    }

    /**
     * Whether only a bundle owns the level and its stored row bills once.
     *
     * Reads the row, because pmpro_getLevel rounds a tiny billing amount to 0. A failed read is false.
     *
     * @param int $level_id PMPro level ID.
     * @return bool
     */
    public function is_one_time_bundle_level( int $level_id ): bool {
        global $wpdb;
        if ( (int) get_pmpro_membership_level_meta( $level_id, 'tutorpress_bundle_id', true ) <= 0 || (int) get_pmpro_membership_level_meta( $level_id, 'tutorpress_course_id', true ) > 0 ) {
            return false;
        }
        return 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels} WHERE id = %d AND billing_amount = 0 AND cycle_number = 0", $level_id ) );
    }

}


