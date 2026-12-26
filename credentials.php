<?php
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

const DEMO_ACCOUNT = 'test_merch_n1';
// Public sandbox credentials from https://wiki.wayforpay.com/view/852472
const DEMO_KEY = 'flk3409refn54t54t*FNJRET';

function test_mode() {
	$options = get_option( 'woocommerce_' . ID . '_settings', [] );
	return 'yes' === ( $options['test_mode'] ?? ( DEMO_ACCOUNT === ( $options['merchant_account'] ?? '' ) ? 'yes' : 'no' ) );
}

function credentials( $mode ) {
	if ( 'test' === $mode ) {
		// Public demo signatures must never authorize production orders.
		if ( 'production' === wp_get_environment_type()
			&& ! preg_match( '/(?:\.local|\.test|^localhost|^127\.0\.0\.1)$/iD', wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return null;
		}
		return [ DEMO_ACCOUNT, DEMO_KEY ];
	}

	$options = get_option( 'woocommerce_' . ID . '_settings', [] );
	$account = trim( $options['merchant_account'] ?? '' );
	$key = trim( $options['secret_key'] ?? '' );
	if ( 'live' !== $mode || ! $account || ! $key || DEMO_KEY === $key
		|| in_array( strtolower( $account ), [ DEMO_ACCOUNT, 'test_merchant' ], true ) ) {
		return null;
	}
	return [ $account, $key ];
}

function attempt_mode( $order, $ref ) {
	// Orders created by 1.0 had no mode metadata.
	return $order->get_meta( '_wfp_mode_' . $ref ) ?: ( test_mode() ? 'test' : 'live' );
}
