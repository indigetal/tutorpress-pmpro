<?php
/** WP4 upgrade 2: the 1.0.9 level-data update through maybe_upgrade(). Every fixture is made in the transaction. */
require_once __DIR__ . '/wp4-helpers-upgrade.php';
$tutorpress_pmpro_lds_failed = false;
try {
	global $wpdb; tpwp4_upgrade_preflight(); tpwp4_upgrade_begin();
	$base = tpwp4_base(); $a = $base + 60; $b = $base + 61;
	tpwp4_level( $a, 0, 0, 0, '' ); tpwp4_level( $b, 0, 0, 0, '' );
	$add = function ( $level, $group ) use ( $wpdb ) {
		$row = array( 'level' => $level, 'group' => $group );
		$wpdb->insert( $wpdb->pmpro_membership_levels_groups, $row ); return (int) $wpdb->insert_id;
	};
	$g = array( $add( $a, $base ), $add( $a, $base ), $add( $a, $base + 1 ), $add( $a, $base ), $add( $b, $base ) );
	$g[] = $add( $base + 62, $base ); // No such level.
	tutorpress_pmpro_lds_assert( min( $g ) > 0, 'group-fixtures' );
	$seed = function ( $n, $billing, $cycle, $meta, $price = '0.00000000' ) use ( $base, $wpdb ) {
		tpwp4_level( $base + $n, $billing, $cycle, 0, '' );
		$table = $wpdb->pmpro_membership_levels; $id = $base + $n;
		$set = $wpdb->update( $table, array( 'initial_payment' => $price ), array( 'id' => $id ) );
		$now = $wpdb->get_var( "SELECT initial_payment FROM {$table} WHERE id = {$id}" );
		tutorpress_pmpro_lds_assert( false !== $set && $price === $now, 'price-fixtures' );
		foreach ( $meta as $key => $value ) {
			$made = add_pmpro_membership_level_meta( $base + $n, $key, $value );
			tutorpress_pmpro_lds_assert( (int) $made > 0, 'price-fixtures' );
		}
	};
	$total = array( 'tutorpress_bundle_id' => $base, 'tutorpress_regular_price' => 90 );
	$plan = array( 'tutorpress_bundle_id' => $base, 'tutorpress_sale_price' => 7 );
	$copy = array( 'tutorpress_regular_price' => 90 ); $course = array( 'tutorpress_course_id' => $base );
	$other = $copy + array( 'tutorpress_sale_price' => 7, 'Tutorpress_Bundle_Price' => 1 );
	$old = array( 'tutorpress_bundle_price' => 40, 'tutorpress_bundle_total_value' => 90 );
	$seed( 63, 0, 0, $total + $old + array( 'tutorpress_sale_price' => 30 ) );
	$seed( 64, 10, 1, $plan + $copy ); $seed( 65, 0, 0, $other + $old );
	$seed( 66, 0, 0, $course + $copy ); // No other key, so only the copy can select this level.
	$want = array( 63 => $total, 64 => $plan, 65 => $other, 66 => $course );
	foreach ( array( // Price, cycle, stored sale, regular copy, and whether the copy stays.
		67 => array( '60.00000000', 0, '60.00', 90, true ),
		68 => array( '1000000000.00000001', 0, '1000000000.00000002', 2000000000, false ),
		69 => array( '0.00000000', 0, 0, 90, false ),
		70 => array( '60.00000000', 1, 60, 90, false ),
		71 => array( '60.00000000', 0, 60, 50, false ),
		72 => array( '60.00000000', 0, 40, 90, false ),
	) as $n => list( $price, $cycle, $sale, $regular, $stays ) ) {
		$meta = $course + array( 'tutorpress_sale_price' => $sale, 'tutorpress_regular_price' => $regular );
		$seed( $n, 10 * $cycle, $cycle, $meta, $price );
		$want[ $n ] = $stays ? $meta : array_diff_key( $meta, $copy );
	}
	// Later rows, not in effect, on 71 and 72, and an unprefixed key on a level that keeps its copy.
	foreach ( array( 71 => 'tutorpress_regular_price', 72 => 'tutorpress_sale_price', 67 => 'sale_price' ) as $n => $k ) {
		$made = add_pmpro_membership_level_meta( $base + $n, $k, 71 === $n ? 90 : 60 );
		tutorpress_pmpro_lds_assert( (int) $made > 0, 'price-fixtures' );
	}
	$want[72]['tutorpress_sale_price'] = '40,60'; // Both rows stay, in order.
	$ended = array( 'sale_price' => 5, 'sale_price_from' => '2025-01-01', 'sale_price_to' => '2025-01-31' );
	foreach ( array_keys( $ended ) as $i => $key ) { // 73 to 75: one key each, so each key must select its level.
		$seed( 73 + $i, 0, 0, $course + array( $key => $ended[ $key ] ) ); $want[ 73 + $i ] = $course;
	}
	$seed( 76, 0, 0, $ended ); $seed( 77, 0, 0, $total + $ended ); $want += array( 76 => $ended, 77 => $total );
	$upgrade = function ( $from = 1 ) {
		$reset = update_option( 'tutorpress_pmpro_db_version', $from );
		\TUTORPRESS_PMPRO\Upgrade::maybe_upgrade(); return $reset;
	};
	$upgrade();
	$left = $wpdb->get_col( "SELECT id FROM {$wpdb->pmpro_membership_levels_groups}
		WHERE id IN (" . implode( ',', $g ) . ') ORDER BY id' );
	tutorpress_pmpro_lds_assert( array( $g[0], $g[2], $g[4] ) === array_map( 'intval', $left ), 'group-rows' );
	foreach ( $want as $n => $kept ) {
		$meta = array_map( fn( $rows ) => implode( ',', $rows ), get_pmpro_membership_level_meta( $base + $n ) );
		tutorpress_pmpro_lds_assert( $kept == $meta, $n < 73 ? 'price-copies' : 'sale-keys' );
	}
	$once = tpwp4_upgrade_digest(); $ran = $upgrade() && 2 === (int) get_option( 'tutorpress_pmpro_db_version' );
	$same = ! in_array( false, $once, true ) && tpwp4_upgrade_digest() === $once;
	tutorpress_pmpro_lds_assert( $ran && $same, 'rerun' );
	// Break one query, run, then run again without the fault. $held: group rows, regular copies and version after it.
	$retry = function ( $n, $from, $break, $held ) use ( $wpdb, $base, $add, $seed, $upgrade, $course, $copy ) {
		$id = $base + $n; $seed( $n, 0, 0, $course + $copy ); $add( $id, $base ); $add( $id, $base );
		$state = fn() => $wpdb->get_row( "SELECT
			( SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levels_groups} WHERE level = {$id} ) AS group_rows,
			( SELECT COUNT(*) FROM {$wpdb->pmpro_membership_levelmeta}
				WHERE pmpro_membership_level_id = {$id} AND meta_key = 'tutorpress_regular_price' ) AS copies,
			( SELECT option_value FROM {$wpdb->options} WHERE option_name = 'tutorpress_pmpro_db_version' ) AS v", ARRAY_N );
		$fired = 0;
		$fault = function ( $sql ) use ( $break, &$fired ) {
			if ( ! preg_match( $break, $sql ) ) { return $sql; }
			++$fired; return 'broken';
		};
		$quiet = $wpdb->suppress_errors(); add_filter( 'query', $fault );
		try { $upgrade( $from ); } finally { remove_filter( 'query', $fault ); $wpdb->suppress_errors( $quiet ); }
		$stopped = $held === $state(); $upgrade( $from );
		$done = array( '1', '0', '2' ) === $state();
		tutorpress_pmpro_lds_assert( 1 === $fired && $stopped && $done, 'retry' );
	};
	$write = "/^UPDATE `{$wpdb->options}` SET `option_value` = '1'.* WHERE `option_name` = 'tutorpress_pmpro_db_version'/";
	$retry( 78, 0, $write, array( '2', '1', '0' ) );
	$id = $base + 79; $where = "WHERE pmpro_membership_level_id = {$id} ";
	$retry( 79, 1, "/^DELETE FROM {$wpdb->pmpro_membership_levelmeta}\s+{$where}/", array( '1', '1', '1' ) );
	$retry( 80, 1, '/^DELETE extra FROM /', array( '2', '1', '1' ) );
	$id = $base + 81; $where = "WHERE pmpro_membership_level_id = {$id} ";
	$read = "/^SELECT meta_key, meta_value FROM {$wpdb->pmpro_membership_levelmeta}\s+{$where}/";
	$retry( 81, 1, $read, array( '1', '1', '1' ) );
	tpwp4_upgrade_close();
	tutorpress_pmpro_lds_pass( 'wp4-upgrade-2' );
} catch ( Throwable $ex ) {
	fwrite( STDERR, $ex->getMessage() . ' ' . $ex->getFile() . ':' . $ex->getLine() . "\n" );
	$tutorpress_pmpro_lds_failed = true;
} finally {
	try { tpwp4_upgrade_close(); } catch ( Throwable $ex ) {
		fwrite( STDERR, $ex->getMessage() . "\n" ); $tutorpress_pmpro_lds_failed = true;
	}
	$GLOBALS['tpwp4']['levels'] = array(); // The rollback removed them. Cleanup would delete by id, outside it.
	tpwp4_cleanup();
}
if ( $tutorpress_pmpro_lds_failed ) {
	exit( 1 );
}
