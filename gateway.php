<?php
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

final class Gateway extends \WC_Payment_Gateway {
	public function __construct() {
		$this->id = ID;
		$this->method_title = 'WayForPay Checkout';
		$this->method_description = 'WayForPay Purchase. Для підтвердження оплати потрібен публічний HTTPS URL. Service URL: ' . esc_url( WC()->api_request_url( ID ) );
		$this->has_fields = false;
		$this->supports = [ 'products', 'refunds' ];
		$this->form_fields = [
			'enabled'          => [
				'title' => 'Увімкнути WayForPay', 'type' => 'checkbox', 'default' => 'no',
			],
			'title'            => [
				'title' => 'Назва', 'type' => 'text', 'default' => 'WayForPay',
			],
			'description'      => [
				'title' => 'Опис', 'type' => 'textarea',
				'default' => 'Оплата карткою, Apple Pay або Google Pay на сторінці WayForPay.',
			],
			'logging' => [
				'title' => 'Enable diagnostic logging', 'type' => 'checkbox', 'default' => 'no',
				'description' => 'WooCommerce → Status → Logs → wfp-checkout',
			],
			'logos' => [
				'title' => 'Show payment logos', 'type' => 'checkbox', 'default' => 'yes',
			],
			'test_mode' => [
				'title' => 'Test mode', 'type' => 'checkbox', 'default' => test_mode() ? 'yes' : 'no',
				'description' => 'Use the public demo merchant on local or staging sites only.',
			],
			'merchant_account' => [ 'title' => 'Merchant Account', 'type' => 'text' ],
			'secret_key'       => [ 'title' => 'Merchant Secret Key', 'type' => 'password' ],
			'domain'           => [
				'title' => 'Домен магазину', 'type' => 'text',
				'placeholder' => wp_parse_url( home_url(), PHP_URL_HOST ),
				'description' => 'Домен у WayForPay без https://. За замовчуванням використовується домен сайту.',
			],
		];
		$this->init_settings();
		$this->enabled = $this->get_option( 'enabled' );
		$this->title = $this->get_option( 'title' ) . ( test_mode() ? ' (TEST)' : '' );
		$this->description = $this->get_option( 'description' );
		add_action( 'woocommerce_update_options_payment_gateways_' . ID, [ $this, 'process_admin_options' ] );
		add_action( 'woocommerce_receipt_' . ID, [ $this, 'receipt' ] );
	}

	public function logos() {
		if ( 'yes' !== $this->get_option( 'logos' ) ) {
			return [];
		}
		$logos = [ 'WayForPay' => plugins_url( 'assets/wayforpay.png', __FILE__ ) ];
		foreach ( [ 'Visa', 'Mastercard', 'Apple Pay', 'Google Pay' ] as $brand ) {
			$path = '/assets/images/payment-methods/' . strtolower( str_replace( ' ', '', $brand ) ) . '.svg';
			if ( file_exists( WC_ABSPATH . ltrim( $path, '/' ) ) ) {
				$logos[ $brand ] = WC()->plugin_url() . $path;
			}
		}
		return $logos;
	}

	public function get_icon() {
		$html = '';
		foreach ( $this->logos() as $brand => $url ) {
			$html .= sprintf( '<img src="%s" alt="%s" style="float:none;height:22px;width:auto;margin:2px;vertical-align:middle">', esc_url( $url ), esc_attr( $brand ) );
		}
		return apply_filters( 'woocommerce_gateway_icon', $html, $this->id );
	}

	public function is_available() {
		return parent::is_available() && credentials( test_mode() ? 'test' : 'live' );
	}

	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		return with_order_lock( $order_id, static function ( $order ) use ( $amount, $reason ) {
			return refund_payment( $order, $amount, $reason );
		} ) ?? new \WP_Error( 'wfp_busy', __( 'The order is busy. Try again later.', 'wfp-checkout' ) );
	}

	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $this->is_available() || ! $order->needs_payment() ) {
			throw new \Exception( 'Оплата WayForPay недоступна.' );
		}

		// A new checkout attempt gets its own reference. Refreshing the form reuses it.
		$reference = $order_id . '_' . bin2hex( random_bytes( 12 ) );
		$order->update_meta_data( '_wfp_reference', $reference );
		$order->add_meta_data( '_wfp_attempt', $reference );
		$order->update_meta_data( '_wfp_mode_' . $reference, test_mode() ? 'test' : 'live' );
		$order->save_meta_data();
		schedule_checks( $order->get_id(), $reference );
		log_event( 'Payment attempt created', $order_id );
		return [
			'result'   => 'success',
			'redirect' => $order->get_checkout_payment_url( true ),
		];
	}

	public function receipt( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ID !== $order->get_payment_method() || ! $order->needs_payment()
			|| ! $this->is_available() || ! $order->get_meta( '_wfp_reference' )
			|| attempt_mode( $order, $order->get_meta( '_wfp_reference' ) ) !== ( test_mode() ? 'test' : 'live' ) ) {
			wc_print_notice( 'Оплата WayForPay недоступна.', 'error' );
			return;
		}

		[ $account, $key ] = credentials( test_mode() ? 'test' : 'live' );
		// One line keeps shipping, discounts, fees and tax in the exact order total.
		$amount = wc_format_decimal( $order->get_total(), 2 );
		$fields = [
			'merchantAccount'    => $account,
			'merchantDomainName' => $this->get_option( 'domain' ) ?: wp_parse_url( home_url(), PHP_URL_HOST ),
			'orderReference'     => $order->get_meta( '_wfp_reference' ),
			'orderDate'          => $order->get_date_created()->getTimestamp(),
			'amount'             => $amount,
			'currency'           => $order->get_currency(),
			'productName[]'      => 'Замовлення №' . $order->get_id(),
			'productCount[]'     => 1,
			'productPrice[]'     => $amount,
		];
		$fields['merchantSignature'] = hash_hmac( 'md5', implode( ';', $fields ), $key );
		$fields['merchantAuthType'] = 'SimpleSignature';
		$fields['merchantTransactionType'] = 'SALE';
		$fields['returnUrl'] = $this->get_return_url( $order );
		$fields['serviceUrl'] = WC()->api_request_url( ID );
		$fields['language'] = 'uk' === substr( get_locale(), 0, 2 ) ? 'UA' : 'AUTO';
		$fields['clientEmail'] = $order->get_billing_email();

		echo '<form id="wfp-payment" method="post" action="https://secure.wayforpay.com/pay" accept-charset="UTF-8">';
		foreach ( $fields as $name => $value ) {
			printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $name ), esc_attr( $value ) );
		}
		echo '<button class="button alt" type="submit">Перейти до оплати WayForPay</button></form>';
		wp_print_inline_script_tag( 'document.getElementById("wfp-payment").submit();' );
	}
}
