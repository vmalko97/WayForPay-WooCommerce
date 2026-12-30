<?php
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

function schedule_checks( $id, $ref ) {
	foreach ( [ 5, 20, 50 ] as $minutes ) {
		as_schedule_single_action( time() + $minutes * MINUTE_IN_SECONDS, 'wfp_checkout_check', [ $id, $ref ], ID );
	}
}

function check_payment( $id, $ref, $manual = false ) {
	$order = wc_get_order( $id );
	if ( ! $order || ! $ref || ( ! $manual && ( $order->get_transaction_id() || $order->has_status( 'refunded' ) ) ) ) {
		return;
	}
	$data = api_request( $order, $ref, 'CHECK_STATUS' );
	$ok = $data && with_order_lock( $id, static function ( $fresh ) use ( $data ) {
		return apply_notification( $fresh, $data, true );
	} );
	if ( $manual ) {
		$order->add_order_note( $ok
			/* translators: %s is the transaction status returned by WayForPay. */
			? sprintf( __( 'WayForPay status: %s', 'wfp-checkout' ), sanitize_text_field( $data['transactionStatus'] ) )
			: __( 'WayForPay could not verify the payment status.', 'wfp-checkout' ) );
	}
	if ( ! $ok ) {
		log_event( 'Status check failed', $id, 'warning' );
	}
}

add_action( 'wfp_checkout_check', __NAMESPACE__ . '\\check_payment', 10, 2 );
add_filter( 'woocommerce_order_actions', static function ( $actions, $order = null ) {
	if ( $order instanceof \WC_Order && ID === $order->get_payment_method() && $order->get_meta( '_wfp_reference' ) ) {
		$actions['wfp_check'] = __( 'Check WayForPay payment', 'wfp-checkout' );
	}
	return $actions;
}, 10, 2 );
add_action( 'woocommerce_order_action_wfp_check', static function ( $order ) {
	check_payment( $order->get_id(), $order->get_transaction_id() ?: $order->get_meta( '_wfp_reference' ), true );
} );
