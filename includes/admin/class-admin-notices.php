<?php
/**
 * Admin Notices
 *
 * Handles informational notices displayed on PMPro membership level edit pages:
 * - Course association notice (shows which TutorPress course a level is linked to)
 * - Sale price notice (displays active/scheduled sale information)
 *
 * @package TutorPress_PMPro
 * @subpackage Admin
 * @since 1.0.0
 */

namespace TUTORPRESS_PMPRO\Admin;

use TUTOR\Input;
use TUTORPRESS_PMPRO\PMPro_Level_Resolver;
use TUTORPRESS_PMPRO\PMPro_Level_Sale_Rule;

/**
 * Admin Notices class.
 *
 * Displays contextual informational notices on PMPro level edit pages
 * to help admins understand TutorPress-managed levels and pricing.
 *
 * @since 1.0.0
 */
class Admin_Notices {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->register_hooks();
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_hooks() {
		// Display notices on level edit page
		add_action( 'pmpro_membership_level_after_general_information', array( $this, 'display_course_association_notice' ), 10 );
		add_action( 'pmpro_membership_level_after_billing_details_settings', array( $this, 'display_sale_price_notice_on_level_edit' ), 10 );

		// Display warning on bundle edit screen when bundle has no price / no PMPro levels
		add_action( 'admin_notices', array( $this, 'display_bundle_zero_price_notice' ), 10 );
	}

	/**
	 * Display course or bundle association notice on PMPro level edit page.
	 *
	 * Shows a notice when editing a membership level that is managed by TutorPress
	 * for a specific course or bundle. Includes a link to edit the associated item.
	 *
	 * Displays after the "General Information" section.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function display_course_association_notice() {
		// Only run on level edit page
		if ( ! Input::has( 'edit' ) ) {
			return;
		}

		$level_id = intval( Input::sanitize_request_data( 'edit' ) );
		if ( $level_id <= 0 ) {
			return;
		}

		// Check if this level is associated with a TutorPress course or bundle
		$course_id = get_pmpro_membership_level_meta( $level_id, 'tutorpress_course_id', true );
		$bundle_id = get_pmpro_membership_level_meta( $level_id, 'tutorpress_bundle_id', true );

		if ( empty( $course_id ) && empty( $bundle_id ) ) {
			return; // Not a TutorPress-managed level
		}

		// Determine object type (course or bundle) and get appropriate data
		if ( ! empty( $bundle_id ) ) {
			$object_id = $bundle_id;
			$object_title = get_the_title( $bundle_id );
			$object_edit_url = admin_url( 'post.php?post=' . $bundle_id . '&action=edit' );
			$object_type = 'bundle';
			$heading_text = __( 'TutorPress Bundle Level', 'tutorpress-pmpro' );
		} else {
			$object_id = $course_id;
			$object_title = get_the_title( $course_id );
			$object_edit_url = admin_url( 'post.php?post=' . $course_id . '&action=edit' );
			$object_type = 'course';
			$heading_text = __( 'TutorPress Course Level', 'tutorpress-pmpro' );
		}
		$hidden_plan_message = $this->get_hidden_plan_message( $level_id, (int) $object_id, $object_type );

		?>
		<tr>
			<td colspan="2">
				<div class="pmpro_course_association_notice pmpro_message pmpro_info">
					<p>
						<span class="dashicons dashicons-welcome-learn-more"></span>
						<strong><?php echo esc_html( $heading_text ); ?></strong>
						<br>
						<span class="description">
							<?php 
							printf(
								__( 'This membership level is managed by TutorPress for: %s', 'tutorpress-pmpro' ),
								'<a href="' . esc_url( $object_edit_url ) . '" target="_blank">' . esc_html( $object_title ) . ' <span class="dashicons dashicons-external"></span></a>'
							);
							?>
						</span>
					</p>
					<?php if ( '' !== $hidden_plan_message ) : ?>
						<p>
							<?php echo wp_kses_post( $hidden_plan_message ); ?>
						</p>
					<?php endif; ?>
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * Explain why the selling option hides this level's plan, or return an empty string when it doesn't.
	 *
	 * @since 1.0.9
	 *
	 * @param int    $level_id    PMPro level id.
	 * @param int    $object_id   Course or bundle id.
	 * @param string $object_type `course` or `bundle`.
	 * @return string
	 */
	private function get_hidden_plan_message( int $level_id, int $object_id, string $object_type ): string {
		if ( 'free' === get_post_meta( $object_id, '_tutor_course_price_type', true ) ) {
			return '';
		}
		$labels = array(
			'one_time'     => __( 'One-time purchase only', 'tutorpress-pmpro' ),
			'subscription' => __( 'Subscription only', 'tutorpress-pmpro' ),
			'membership'   => __( 'Membership only', 'tutorpress-pmpro' ),
		);
		$option = (string) get_post_meta( $object_id, 'tutor_course_selling_option', true );
		if ( ! isset( $labels[ $option ] ) ) {
			return '';
		}
		$resolved = PMPro_Level_Resolver::resolve( $object_id );
		if ( ! in_array( $level_id, $resolved['owned'], true ) ) {
			return '';
		}
		$kind = in_array( $level_id, $resolved['one_time'], true ) ? 'one_time' : 'recurring';
		if ( PMPro_Level_Sale_Rule::kind_offered( $object_id, $kind ) ) {
			return '';
		}
		if ( 'bundle' === $object_type ) {
			/* translators: %s: the bundle's selling option, such as "Subscription only". */
			$message = __( 'This plan is hidden on the bundle page because the bundle\'s selling option is “%s”. If signups are on, people can still buy it directly through Paid Memberships Pro. To show it on the bundle page, change the bundle\'s selling option.', 'tutorpress-pmpro' );
		} else {
			/* translators: %s: the course's selling option, such as "Subscription only". */
			$message = __( 'This plan is hidden on the course page because the course\'s selling option is “%s”. If signups are on, people can still buy it directly through Paid Memberships Pro. To show it on the course page, change the course\'s selling option.', 'tutorpress-pmpro' );
		}
		return sprintf( $message, $labels[ $option ] );
	}

	/**
	 * Display sale price notice on PMPro level edit page.
	 *
	 * Shows in Billing Details section when a sale exists (active or scheduled),
	 * including sale price details and schedule.
	 *
	 * Features:
	 * - Displays regular price vs sale price
	 * - Shows sale schedule (active dates or open-ended)
	 * - Different styling for scheduled vs active sales
	 * - Links to associated course/bundle for editing
	 * - Hides if sale has expired
	 *
	 * Note: One-time bundles do NOT show this notice because:
	 * - For one-time bundles, the bundle price = initial_payment (not a sale price in PMPro)
	 * - The sale_price meta is for frontend display only (auto-calculated regular vs instructor-set price)
	 * Subscription bundles DO show this notice because:
	 * - Subscription bundles support full sale pricing logic (same as courses)
	 *
	 * @since 1.5.0
	 * @return void
	 */
	public function display_sale_price_notice_on_level_edit() {
		// Only run on level edit page
		if ( ! Input::has( 'edit' ) ) {
			return;
		}

		$level_id = intval( Input::sanitize_request_data( 'edit' ) );
		if ( $level_id <= 0 ) {
			return;
		}

		// Check if this level is associated with a TutorPress course or bundle
		$course_id = get_pmpro_membership_level_meta( $level_id, 'tutorpress_course_id', true );
		$bundle_id = get_pmpro_membership_level_meta( $level_id, 'tutorpress_bundle_id', true );

		if ( empty( $course_id ) && empty( $bundle_id ) ) {
			return; // Not a TutorPress-managed level
		}

		// IMPORTANT: Bundle pricing differs by type
		// - One-time bundles: bundle_price = initial_payment (NOT a sale price in PMPro)
		//   → Skip sale notice (sale price meta is for frontend display only)
		// - Subscription bundles: Full sale pricing support (like courses)
		//   → Show sale notice (when applicable)
		$level = pmpro_getLevel( $level_id );
		if ( ! empty( $bundle_id ) ) {
			// For bundles, check if this is a one-time or subscription level
			// One-time levels: initial_payment > 0, billing_amount = 0 (no recurring payments)
			if ( $level && empty( $level->billing_amount ) ) {
				// One-time bundle level - skip sale notice (sale price meta is display-only)
				return;
			}
			// Subscription bundle level - continue to show sale notice (if configured)
		}

		// Determine object type for display purposes
		if ( ! empty( $bundle_id ) ) {
			$object_id = $bundle_id;
			$object_type = 'bundle';
		} else {
			$object_id = $course_id;
			$object_type = 'course';
		}

		// Like checkout, ignore a sale that isn't above 0 and below the regular price
		$sale_price = get_pmpro_membership_level_meta( $level_id, 'tutorpress_sale_price', true );
		$regular_price = $level ? floatval( $level->initial_payment ) : 0.0;

		if ( floatval( $sale_price ) <= 0 || floatval( $sale_price ) >= $regular_price ) {
			return;
		}

		// Get sale schedule
		$sale_from = get_pmpro_membership_level_meta( $level_id, 'tutorpress_sale_price_from', true );
		$sale_to = get_pmpro_membership_level_meta( $level_id, 'tutorpress_sale_price_to', true );

		// Determine sale status (active, scheduled, or expired)
		$sale_status = 'active'; // Default for open-ended sales
		$schedule_text = '';
		
		if ( ! empty( $sale_from ) && ! empty( $sale_to ) ) {
			// Get current time in GMT (matching storage format)
			if ( class_exists( '\Tutor\Helpers\DateTimeHelper' ) ) {
				$now = \Tutor\Helpers\DateTimeHelper::now()->format( 'U' );
				$from_timestamp = \Tutor\Helpers\DateTimeHelper::create( $sale_from )->format( 'U' );
				$to_timestamp = \Tutor\Helpers\DateTimeHelper::create( $sale_to )->format( 'U' );
			} else {
				$now = current_time( 'timestamp', true );
				$from_timestamp = strtotime( $sale_from );
				$to_timestamp = strtotime( $sale_to );
			}

			// Determine status
			if ( $now < $from_timestamp ) {
				$sale_status = 'scheduled';
			} elseif ( $now > $to_timestamp ) {
				// Sale expired - don't show notice
				return;
			} else {
				$sale_status = 'active';
			}

			// Format dates for display in local timezone
			if ( class_exists( '\Tutor\Helpers\DateTimeHelper' ) && method_exists( '\Tutor\Helpers\DateTimeHelper', 'get_gmt_to_user_timezone_date' ) ) {
				$from_formatted = \Tutor\Helpers\DateTimeHelper::get_gmt_to_user_timezone_date( $sale_from, 'M j, Y g:i A' );
				$to_formatted = \Tutor\Helpers\DateTimeHelper::get_gmt_to_user_timezone_date( $sale_to, 'M j, Y g:i A' );
			} else {
				// Fallback: Display as-is
				$from_formatted = date( 'M j, Y g:i A', $from_timestamp );
				$to_formatted = date( 'M j, Y g:i A', $to_timestamp );
			}

			if ( $sale_status === 'scheduled' ) {
				$schedule_text = sprintf( 
					__( 'Scheduled: %s to %s', 'tutorpress-pmpro' ), 
					$from_formatted, 
					$to_formatted 
				);
			} else {
				$schedule_text = sprintf( 
					__( 'Active from %s to %s', 'tutorpress-pmpro' ), 
					$from_formatted, 
					$to_formatted 
				);
			}
		} else {
			$schedule_text = __( 'Open-ended (no expiration)', 'tutorpress-pmpro' );
		}

		$sale_price_formatted = function_exists( 'pmpro_formatPrice' ) ? pmpro_formatPrice( floatval( $sale_price ) ) : '$' . number_format( floatval( $sale_price ), 2 );
		$regular_price_formatted = function_exists( 'pmpro_formatPrice' ) ? pmpro_formatPrice( $regular_price ) : '$' . number_format( $regular_price, 2 );

		$object_title = get_the_title( $object_id );
		$object_edit_url = admin_url( 'post.php?post=' . $object_id . '&action=edit' );
		
		// Different styling for scheduled vs active sales
		$notice_class = ( $sale_status === 'scheduled' ) ? 'pmpro_alert' : 'pmpro_info';
		$heading_text = ( $sale_status === 'scheduled' ) ? __( 'Scheduled Sale', 'tutorpress-pmpro' ) : __( 'Sale Price Active', 'tutorpress-pmpro' );
		$icon = ( $sale_status === 'scheduled' ) ? 'clock' : 'tag';
		
		?>
		<div class="pmpro_sale_price_notice pmpro_message <?php echo esc_attr( $notice_class ); ?>">
			<h3>
				<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>"></span>
				<?php echo esc_html( $heading_text ); ?>
			</h3>
			<p>
				<strong><?php esc_html_e( 'Regular Price:', 'tutorpress-pmpro' ); ?></strong>
				<del><?php echo pmpro_escape_price( $regular_price_formatted ); ?></del>
				&nbsp;&nbsp;
				<strong><?php esc_html_e( 'Sale Price:', 'tutorpress-pmpro' ); ?></strong> 
				<strong><?php echo pmpro_escape_price( $sale_price_formatted ); ?></strong>
			</p>
			<?php if ( $schedule_text ) : ?>
				<p>
					<strong><?php esc_html_e( 'Schedule:', 'tutorpress-pmpro' ); ?></strong> 
					<?php echo esc_html( $schedule_text ); ?>
				</p>
			<?php endif; ?>
			<p class="description">
				<?php 
				$associated_label = ( 'bundle' === $object_type ) ? __( 'bundle', 'tutorpress-pmpro' ) : __( 'course', 'tutorpress-pmpro' );
				printf(
					__( 'This sale is managed in the associated %s: %s', 'tutorpress-pmpro' ),
					$associated_label,
					'<a href="' . esc_url( $object_edit_url ) . '" target="_blank">' . esc_html( $object_title ) . '</a>'
				);
				?>
			</p>
			<p class="description">
				<strong><?php esc_html_e( 'Note:', 'tutorpress-pmpro' ); ?></strong>
				<?php 
				if ( $sale_status === 'scheduled' ) {
					esc_html_e( 'The sale price will automatically apply when the scheduled time begins. Until then, customers will be charged the regular price.', 'tutorpress-pmpro' );
				} else {
					esc_html_e( 'The Initial Payment field above shows the regular price. Customers will automatically be charged the sale price at checkout.', 'tutorpress-pmpro' );
				}
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Display warning notice on bundle edit screen when a published bundle
	 * has no price set and no PMPro membership levels.
	 *
	 * This catches edge cases where tutor_course_price was not populated
	 * (e.g. bundles created before upstream auto-populate fix, direct DB
	 * edits, or race conditions) so the instructor can take action.
	 *
	 * @since 1.8.0
	 * @return void
	 */
	public function display_bundle_zero_price_notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'course-bundle' !== $screen->post_type || 'post' !== $screen->base ) {
			return;
		}

		global $post;
		if ( ! $post || 'publish' !== $post->post_status ) {
			return;
		}

		$price = get_post_meta( $post->ID, 'tutor_course_price', true );
		if ( ! empty( $price ) && floatval( $price ) > 0 ) {
			return;
		}

		$levels = get_post_meta( $post->ID, '_tutorpress_pmpro_levels', true );
		if ( ! empty( $levels ) && is_array( $levels ) ) {
			return;
		}

		?>
		<div class="notice notice-warning is-dismissible">
			<p>
				<strong><?php esc_html_e( 'TutorPress PMPro:', 'tutorpress-pmpro' ); ?></strong>
				<?php esc_html_e( 'This bundle has no price set and no PMPro membership level was created. Students cannot purchase this bundle until you enter a bundle price and update the post.', 'tutorpress-pmpro' ); ?>
			</p>
		</div>
		<?php
	}
}

