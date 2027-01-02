<?php
/** Catches a price box that sells a visitor the wrong plan, or shows the wrong price for it. */
require_once __DIR__ . '/wp4-helpers.php';
use TUTORPRESS_PMPRO\PMPro_Level_Sale_Rule as Rule;
use TUTORPRESS_PMPRO\PMPro_Level_Writer as Writer;
$failed = false; $base = tpwp4_base(); $wrong = array(); $one = array();
$box = function ( $post ) { // The box's HTML, and the plans it has a Buy link for.
	$html = (string) apply_filters( 'tutor/course/single/entry-box/purchasable', '', $post );
	preg_match_all( '~[?&;](?:pmpro_)?level=(\d+)~', $html, $links );
	return array( $html, array_map( 'intval', $links[1] ) );
};
$set = function ( $level, $fields ) { tutorpress_pmpro_lds_assert( Writer::update( $level, $fields ), 'write' ); };
try {
	wp_set_current_user( 0 );
	rest_get_server(); // The server call registers the plugin's display hooks.
	foreach ( array( 'course' => 'courses', 'bundle' => 'course-bundle' ) as $kind => $type ) {
		$post = $base + ( 'course' === $kind ? 1 : 2 );
		$one[ $kind ] = $post + 10;
		$recurring = $post + 20;
		$unowned = $post + 30;
		tpwp4_post( $post, $type, 'publish', 'one_time' );
		update_post_meta( $post, '_tutor_course_price_type', 'paid' );
		tpwp4_level( $one[ $kind ], 0, 0, 1, '' );
		tpwp4_level( $recurring, 10, 1, 1, '' );
		tpwp4_level( $unowned, 0, 0, 1, '' );
		$set( $one[ $kind ], array( 'initial_payment' => 20, 'cycle_period' => '' ) );
		foreach ( array( $one[ $kind ], $recurring ) as $id ) {
			update_pmpro_membership_level_meta( $id, "tutorpress_{$kind}_id", $post );
		}
		foreach ( array( $one[ $kind ], $recurring, $unowned ) as $id ) { tpwp4_page( $id, $post ); }
		update_post_meta( $post, '_tutorpress_pmpro_levels', array( $unowned, $recurring, $one[ $kind ] ) );
		if ( array( $one[ $kind ] ) !== $box( $post )[1] ) { $wrong[] = $kind; }
	}
	tutorpress_pmpro_lds_assert( array() === $wrong, 'box-owned ' . implode( ', ', $wrong ) );

	$post = $base + 1;
	$id = $one['course'];
	$recurring = $post + 20;
	$before = $box( $post )[0];

	// A second plan stays on sale. Without one, the "not available" message would hide a closed plan that is still sold.
	update_post_meta( $post, 'tutor_course_selling_option', 'both' );
	Rule::set_marker( $id, 'retire' );
	$set( $id, array( 'allow_signups' => 0 ) );
	$off = $box( $post )[1];
	$set( $id, array( 'allow_signups' => 1 ) );
	$on = $box( $post )[1];
	sort( $on );
	$marked = 'retire' === Rule::get_marker( $id );
	$right = array( $recurring ) === $off && array( $id, $recurring ) === $on;
	tutorpress_pmpro_lds_assert( $right && $marked, 'box-signups' );

	$set( $id, array( 'initial_payment' => 35 ) );
	$after = $box( $post )[0];
	$old = str_contains( $before, '20.00' ) && ! str_contains( $before, '35.00' );
	$new = str_contains( $after, '35.00' ) && ! str_contains( $after, '20.00' );
	tutorpress_pmpro_lds_assert( $old && $new, 'box-price' );

	update_pmpro_membership_level_meta( $id, 'tutorpress_regular_price', 80 );
	update_pmpro_membership_level_meta( $id, 'tutorpress_sale_price', 60 );
	$sale = $box( $post )[0];
	$struck = 1 === preg_match( '~(?:<del\b|line-through)[^>]*>[^<]*80\.00~', $sale );
	tutorpress_pmpro_lds_assert( $struck && str_contains( $sale, '60.00' ), 'box-sale' );
	tutorpress_pmpro_lds_pass( 'wp7-storefront-plans' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" ); $failed = true;
} finally { tpwp4_cleanup(); }
if ( $failed ) { exit( 1 ); }
