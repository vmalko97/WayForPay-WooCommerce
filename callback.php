<?php
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

function handle_callback() {
	if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		wp_send_json( [ 'error' => 'POST required' ], 405 );
	}
	$data = json_decode( file_get_contents( 'php://input' ), true );
	$mode = DEMO_ACCOUNT === ( $data['merchantAccount'] ?? '' ) ? 'test' : 'live';
	[ $account, $key ] = credentials( $mode ) ?: [ '', '' ];
	if ( ! $account || $account !== ( $data['merchantAccount'] ?? null ) || ! valid_signature( $data, $key ) ) {
		log_event( 'Callback signature rejected', 0, 'warning' );
		wp_send_json( [ 'error' => 'Invalid signature' ], 403 );
	}

	$ref = $data['orderReference'] ?? '';
	if ( ! preg_match( '/^([1-9][0-9]*)_[a-f0-9]{24}$/D', $ref, $matches )
		|| ! preg_match( '/^[0-9]+(?:\.[0-9]{1,2}0*)?$/D', (string) ( $data['amount'] ?? '' ) ) || empty( $data['transactionStatus'] ) ) {
		wp_send_json( [ 'error' => 'Invalid payment' ], 400 );
	}

	// Serialize retries before loading the order, including on HPOS installations.
	$accepted = with_order_lock( (int) $matches[1], static function ( $order ) use ( $data ) {
		return apply_notification( $order, $data );
	} );
	if ( null === $accepted ) {
		wp_send_json( [ 'error' => 'Retry later' ], 503 );
	}
	if ( ! $accepted ) {
		log_event( 'Callback order mismatch', $matches[1], 'warning' );
		wp_send_json( [ 'error' => 'Order mismatch' ], 409 );
	}
	log_event( 'Callback accepted', $matches[1] );
	$answer = [ 'orderReference' => $ref, 'status' => 'accept', 'time' => time() ];
	$answer['signature'] = hash_hmac( 'md5', implode( ';', $answer ), $key );
	wp_send_json( $answer );
}

function apply_notification( $order, $data ) {
	$ref = $data['orderReference'];
	if ( ! $order instanceof \WC_Order || ID !== $order->get_payment_method()
		|| ! in_array( $ref, wp_list_pluck( $order->get_meta( '_wfp_attempt', false ), 'value' ), true )
		|| ( ! $order->meta_exists( '_wfp_mode_' . $ref ) && DEMO_ACCOUNT === $data['merchantAccount'] )
		|| ( credentials( attempt_mode( $order, $ref ) )[0] ?? null ) !== $data['merchantAccount']
		|| $order->get_currency() !== ( $data['currency'] ?? '' )
		|| ! preg_match( '/^[0-9]+(?:\.[0-9]{1,2}0*)?$/D', (string) ( $data['amount'] ?? '' ) )
		|| wc_format_decimal( $order->get_total(), 2 ) !== wc_format_decimal( $data['amount'], 2 ) ) {
		return false;
	}

	switch ( $data['transactionStatus'] ) {
		case 'Approved':
			if ( $ref === $order->get_transaction_id() ) {
				return true;
			}
			return $order->has_status( [ 'pending', 'failed', 'on-hold', 'cancelled' ] )
				&& $order->payment_complete( $ref );
		case 'Declined':
		case 'Expired':
			if ( $ref === $order->get_meta( '_wfp_reference' ) && $order->has_status( 'pending' ) ) {
				$order->update_status( 'failed', 'WayForPay: ' . $data['transactionStatus'] );
			}
			break;
		case 'Refunded':
			if ( $order->has_status( 'refunded' ) ) {
				return true;
			}
			if ( $ref !== $order->get_transaction_id() || ! $order->is_paid() ) {
				return false;
			}
			$order->update_status( 'refunded', 'WayForPay: кошти повернуто.' );
			break;
	}
	return true;
}
