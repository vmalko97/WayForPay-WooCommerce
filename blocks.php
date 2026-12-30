<?php
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

final class Blocks extends \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {
	protected $name = ID;
	private $gateway;

	public function initialize() {
		$this->gateway = WC()->payment_gateways()->payment_gateways()[ ID ] ?? null;
	}

	public function is_active() {
		return $this->gateway && $this->gateway->is_available();
	}

	public function get_payment_method_script_handles() {
		wp_register_script(
			'wfp-checkout-blocks', plugins_url( 'blocks.js', __FILE__ ),
			[ 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ],
			VERSION, true
		);
		return [ 'wfp-checkout-blocks' ];
	}

	public function get_payment_method_data() {
		return [
			'secure'      => __( 'Secure payment', 'wfp-checkout' ),
			'logos'       => $this->gateway->logos(),
			'title'       => $this->gateway->get_title(),
			'description' => wp_strip_all_tags( $this->gateway->get_description() ),
			'supports'    => $this->get_supported_features(),
		];
	}
}
