<?php
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

// Keep the log schema closed: never serialize requests, responses or credentials.
function log_event( $event, $order_id = 0, $level = 'info' ) {
	$settings = get_option( 'woocommerce_' . ID . '_settings', [] );
	if ( 'yes' === ( $settings['logging'] ?? 'no' ) ) {
		wc_get_logger()->log( $level, $event, [ 'source' => 'wfp-checkout', 'order_id' => absint( $order_id ) ] );
	}
}
