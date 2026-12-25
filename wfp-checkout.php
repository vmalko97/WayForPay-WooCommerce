<?php
/**
 * Plugin Name: WayForPay Checkout for WooCommerce
 * Description: Оплата через WayForPay у класичному та блоковому оформленні замовлення.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC tested up to: 11.4
 * License: GPL-2.0-or-later
 */
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

const ID = 'wfp_checkout';

// The legacy demo account has a publicly documented secret.
function merchant_allowed( $account ) {
	if ( ! $account ) {
		return false;
	}
	if ( ! in_array( strtolower( $account ), [ 'test_merch_n1', 'test_merchant' ], true ) ) {
		return true;
	}
	return 'production' !== wp_get_environment_type()
		|| preg_match( '/(?:\.local|\.test|^localhost|^127\.0\.0\.1)$/iD', wp_parse_url( home_url(), PHP_URL_HOST ) );
}

add_action( 'before_woocommerce_init', static function () {
	if ( class_exists( FeaturesUtil::class ) ) {
		foreach ( [ 'custom_order_tables', 'cart_checkout_blocks' ] as $feature ) {
			FeaturesUtil::declare_compatibility( $feature, __FILE__, true );
		}
	}
} );

add_filter( 'woocommerce_payment_gateways', static function ( $gateways ) {
	require_once __DIR__ . '/gateway.php';
	$gateways[] = Gateway::class;
	return $gateways;
} );

add_action( 'woocommerce_blocks_payment_method_type_registration', static function ( $registry ) {
	require_once __DIR__ . '/blocks.php';
	$registry->register( new Blocks() );
} );

add_action( 'woocommerce_api_wfp_checkout', static function () {
	require_once __DIR__ . '/callback.php';
	handle_callback();
} );
