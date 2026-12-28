<?php
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

function cents( $amount ) {
	return (int) round( (float) $amount * 100 );
}

// Only use refundAmount from a direct HTTPS status query. It is not signed in callbacks.
function remote_refunds( $order, $data ) {
	if ( ! $data || ! matches_payment( $order, $data ) || $order->get_transaction_id() !== $data['orderReference']
		|| ! in_array( $data['transactionStatus'], [ 'Approved', 'Refunded', 'Voided' ], true ) ) {
		return null;
	}
	$value = $data['refundAmount'] ?? ( 'Approved' === $data['transactionStatus'] ? 0 : null );
	if ( ! is_numeric( $value ) || $value < 0 || $value > $order->get_total() ) {
		return null;
	}
	return cents( $value );
}

function refund_payment( $order, $amount, $reason ) {
	$error = new \WP_Error( 'wfp_refund', __( 'Refund not confirmed. Check the WayForPay status before retrying.', 'wfp-checkout' ) );
	if ( ! $order || ! $order->is_paid() || ! $order->get_transaction_id() || ! is_numeric( $amount )
		|| cents( $amount ) <= 0 || cents( $amount ) > cents( $order->get_total() ) || $order->get_meta( '_wfp_uncertain' ) ) {
		return $error;
	}
	$ref = $order->get_transaction_id();
	$before = remote_refunds( $order, api_request( $order, $ref, 'CHECK_STATUS' ) );
	// WooCommerce saves a provisional refund before calling process_refund().
	$recorded = 0;
	foreach ( $order->get_refunds() as $refund ) {
		if ( $refund->get_refunded_payment() ) {
			$recorded += cents( $refund->get_amount() );
		}
	}
	$target = $recorded + cents( $amount );
	if ( $before !== $recorded || $target > cents( $order->get_total() ) ) {
		return $error;
	}

	$order->update_meta_data( '_wfp_uncertain', $target );
	$order->save_meta_data();
	$result = api_request( $order, $ref, 'REFUND', [
		'amount' => wc_format_decimal( $amount, 2 ),
		'currency' => $order->get_currency(),
		'comment' => sanitize_text_field( $reason ) ?: 'WooCommerce #' . $order->get_id(),
	] );
	$status = strtolower( $result['transactionStatus'] ?? '' );
	$confirmed = in_array( $status, [ 'refunded', 'voided' ], true ) && '1100' === (string) ( $result['reasonCode'] ?? '' );
	if ( ! $confirmed && 'declined' !== $status ) {
		$confirmed = $target === remote_refunds( $order, api_request( $order, $ref, 'CHECK_STATUS' ) );
		if ( ! $confirmed ) {
			log_event( 'Refund requires reconciliation', $order->get_id(), 'warning' );
			return $error;
		}
	}
	$order->delete_meta_data( '_wfp_uncertain' );
	$order->save_meta_data();
	return $confirmed ? true : $error;
}

function reconcile_refunds( $order, $data ) {
	$total = remote_refunds( $order, $data );
	if ( null === $total ) {
		return false;
	}
	$delta = $total - cents( $order->get_total_refunded() );
	if ( $delta > 0 ) {
		$refund = wc_create_refund( [
			'order_id' => $order->get_id(),
			'amount' => $delta / 100,
			'reason' => __( 'Refund confirmed by WayForPay', 'wfp-checkout' ),
			'refund_payment' => false,
		] );
		if ( is_wp_error( $refund ) ) {
			return false;
		}
		$refund->set_refunded_payment( true );
		$refund->save();
	}
	if ( $order->get_meta( '_wfp_uncertain' ) ) {
		$order->delete_meta_data( '_wfp_uncertain' );
		$order->save_meta_data();
	}
	return true;
}

add_action( 'wfp_checkout_reconcile', static function ( $id, $ref ) {
	check_payment( $id, $ref, true );
}, 10, 2 );
