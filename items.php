<?php
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

function purchase_items( $order ) {
	$lines = [];
	$total = cents( $order->get_total() );
	foreach ( $order->get_items( [ 'line_item', 'shipping', 'fee' ] ) as $item ) {
		// WooCommerce line totals already include coupon discounts.
		$sum = cents( (float) $item->get_total() + (float) $item->get_total_tax() );
		if ( $sum <= 0 ) {
			continue;
		}
		$name = html_entity_decode( wp_strip_all_tags( $item->get_name(), true ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$name = trim( str_replace( [ ';', "\r", "\n" ], [ ',', ' ', ' ' ], $name ) );
		$qty = max( 1, (int) $item->get_quantity() );
		$lines[] = [ 'name' => $name ?: '#' . $item->get_id(), 'qty' => $qty, 'sum' => $sum ];
	}
	if ( ! $lines ) {
		$lines[] = [ 'name' => '#' . $order->get_id(), 'qty' => 1, 'sum' => $total ];
	}

	// Allocate negative fees and tax rounding across positive lines in minor units.
	$base = array_sum( array_column( $lines, 'sum' ) );
	$remaining = $total;
	$items = [ 'productName[]' => [], 'productCount[]' => [], 'productPrice[]' => [] ];
	foreach ( $lines as $line ) {
		$sum = (int) round( $remaining * $line['sum'] / $base );
		$remaining -= $sum;
		$base -= $line['sum'];
		$qty = $line['qty'];
		$price = intdiv( $sum, $qty );
		$extra = $sum % $qty;
		// Split a line if equal unit prices would lose a cent.
		foreach ( [ $price => $qty - $extra, ( $price + 1 ) => $extra ] as $unit => $count ) {
			if ( $count && $unit ) {
				$items['productName[]'][] = $line['name'];
				$items['productCount[]'][] = $count;
				$items['productPrice[]'][] = wc_format_decimal( $unit / 100, 2 );
			}
		}
	}
	return $items;
}
