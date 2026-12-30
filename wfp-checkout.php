<?php
/**
 * Plugin Name: WayForPay Checkout for WooCommerce
 * Description: WayForPay payments for classic and block checkout.
 * Version: 1.2.0
 * Text Domain: wfp-checkout
 * Domain Path: /languages
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC tested up to: 11.4
 * License: GPL-2.0-or-later
 */
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

const ID = 'wfp_checkout';

add_action( 'init', static function () {
	load_plugin_textdomain( 'wfp-checkout', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}, 0 );

require_once __DIR__ . '/credentials.php';
require_once __DIR__ . '/logger.php';
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/callback.php';
require_once __DIR__ . '/status.php';
require_once __DIR__ . '/refunds.php';
require_once __DIR__ . '/items.php';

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
	handle_callback();
} );

add_action( 'admin_enqueue_scripts', static function ( $hook ) {
	if ( 'woocommerce_page_wc-settings' !== $hook || 'checkout' !== ( $_GET['tab'] ?? '' ) || ID !== ( $_GET['section'] ?? '' ) ) {
		return;
	}
	wp_enqueue_style( 'wfp-settings', plugins_url( 'admin/settings.css', __FILE__ ), [], '1.2.0' );
	wp_enqueue_script( 'wfp-settings', plugins_url( 'admin/settings.js', __FILE__ ), [], '1.2.0', true );
} );
