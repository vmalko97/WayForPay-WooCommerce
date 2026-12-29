<?php
// Run with wp eval-file tests/integration.php on a disposable local site.
defined( 'WP_CLI' ) && WP_CLI || exit;
if ( ! WFPCheckout\test_mode() || ! WFPCheckout\credentials( 'test' ) ) {
	WP_CLI::error( 'Requires local demo mode.' );
}

function wfp_expect( $ok, $description ) {
	if ( ! $ok ) {
		throw new RuntimeException( $description );
	}
	WP_CLI::log( 'OK ' . $description );
}

add_filter( 'pre_wp_mail', '__return_true' );
$bad = true;
$refunded = 0;
add_filter( 'pre_http_request', static function ( $result, $args, $url ) use ( &$bad, &$refunded ) {
	if ( 'https://api.wayforpay.com/api' !== $url ) {
		return $result;
	}
	$body = json_decode( $args['body'], true );
	$parts = [ $body['merchantAccount'], $body['orderReference'] ];
	$sign = static function ( $values ) {
		return hash_hmac( 'md5', implode( ';', $values ), WFPCheckout\DEMO_KEY );
	};
	$data = [ 'merchantAccount' => $parts[0], 'orderReference' => $parts[1] ];
	if ( 'REFUND' === $body['transactionType'] ) {
		$parts[] = $body['amount'];
		$parts[] = $body['currency'];
		wfp_expect( $sign( $parts ) === $body['merchantSignature'], 'refund request signature' );
		$refunded += $body['amount'];
		$data += [ 'transactionStatus' => 'Refunded', 'reasonCode' => 1100 ];
		if ( 10 == $refunded ) {
			$data['merchantSignature'] = $sign( $data );
		}
		return [ 'response' => [ 'code' => 200 ], 'body' => wp_json_encode( $data ) ];
	}
	wfp_expect( 'CHECK_STATUS' === $body['transactionType'] && $sign( $parts ) === $body['merchantSignature'], 'status request signature' );
	$data += [ 'amount' => 10, 'currency' => 'UAH', 'authCode' => '123', 'cardPan' => '41***22', 'transactionStatus' => 'Approved', 'reasonCode' => 1100 ];
	$data['merchantSignature'] = $bad ? 'invalid' : $sign( $data );
	$data['refundAmount'] = $refunded;
	return [ 'response' => [ 'code' => 200 ], 'body' => wp_json_encode( $data ) ];
}, 10, 3 );

$gateway = WC()->payment_gateways()->payment_gateways()['wfp_checkout'];
$order = wc_create_order();
$id = $order->get_id();
try {
	$order->set_payment_method( $gateway );
	$order->set_currency( 'UAH' );
	$product = new WC_Order_Item_Product();
	$product->set_name( 'Tea; A & B' );
	$product->set_quantity( 3 );
	$product->set_subtotal( 12 );
	$product->set_total( 8 );
	$order->add_item( $product );
	$shipping = new WC_Order_Item_Shipping();
	$shipping->set_method_title( 'Delivery' );
	$shipping->set_total( 2 );
	$order->add_item( $shipping );
	$order->set_total( 10 );
	$order->save();
	$gateway->process_payment( $id );
	$order = wc_get_order( $id );
	$ref = $order->get_meta( '_wfp_reference' );
	$items = WFPCheckout\purchase_items( $order );
	wfp_expect( [ 'Tea, A & B', 'Tea, A & B', 'Delivery' ] === $items['productName[]'], 'item names and shipping' );
	wfp_expect( [ 1, 2, 1 ] === $items['productCount[]'] && [ '2.66', '2.67', '2.00' ] === $items['productPrice[]'], 'discount and cent allocation' );
	ob_start();
	$gateway->receipt( $id );
	$form = ob_get_clean();
	preg_match_all( '/name="([^"]+)" value="([^"]*)"/', $form, $inputs );
	$values = array_map( 'html_entity_decode', $inputs[2] );
	$index = array_search( 'merchantSignature', $inputs[1], true );
	wfp_expect( $index === 15 && hash_hmac( 'md5', implode( ';', array_slice( $values, 0, $index ) ), WFPCheckout\DEMO_KEY ) === $values[ $index ], 'signed purchase form' );
	wfp_expect( as_has_scheduled_action( 'wfp_checkout_check', [ $id, $ref ], 'wfp_checkout' ), 'scheduled status check' );
	do_action( 'wfp_checkout_check', $id, $ref );
	wfp_expect( ! wc_get_order( $id )->is_paid(), 'bad response rejected' );
	$bad = false;
	do_action( 'woocommerce_order_action_wfp_check', $order );
	wfp_expect( wc_get_order( $id )->get_transaction_id() === $ref, 'manual check confirms payment' );
	foreach ( [ 3.25, 6.75 ] as $amount ) {
		$result = wc_create_refund( [ 'order_id' => $id, 'amount' => $amount, 'refund_payment' => true ] );
		wfp_expect( ! is_wp_error( $result ), 'refund ' . $amount );
		do_action( 'woocommerce_order_action_wfp_check', wc_get_order( $id ) );
		wfp_expect( (float) wc_get_order( $id )->get_total_refunded() === (float) $refunded, 'no duplicate refunds' );
	}
	wfp_expect( wc_get_order( $id )->has_status( 'refunded' ), 'fully refunded' );
} finally {
	if ( isset( $ref ) ) {
		as_unschedule_all_actions( 'wfp_checkout_check', [ $id, $ref ], 'wfp_checkout' );
	}
	wc_get_order( $id )->delete( true );
}
