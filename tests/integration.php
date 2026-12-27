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
	$order->set_total( 10 );
	$order->save();
	$gateway->process_payment( $id );
	$order = wc_get_order( $id );
	$ref = $order->get_meta( '_wfp_reference' );
	wfp_expect( as_has_scheduled_action( 'wfp_checkout_check', [ $id, $ref ], 'wfp_checkout' ), 'scheduled status check' );
	do_action( 'wfp_checkout_check', $id, $ref );
	wfp_expect( ! wc_get_order( $id )->is_paid(), 'bad response rejected' );
	$bad = false;
	do_action( 'woocommerce_order_action_wfp_check', $order );
	wfp_expect( wc_get_order( $id )->get_transaction_id() === $ref, 'manual check confirms payment' );
} finally {
	if ( isset( $ref ) ) {
		as_unschedule_all_actions( 'wfp_checkout_check', [ $id, $ref ], 'wfp_checkout' );
	}
	wc_get_order( $id )->delete( true );
}
