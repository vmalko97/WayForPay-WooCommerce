<?php
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

final class Gateway extends \WC_Payment_Gateway {
	public function __construct() {
		$this->id = ID;
		$this->method_title = 'WayForPay Checkout';
		$this->method_description = __( 'WayForPay requires a public HTTPS URL for callbacks. Service URL', 'wfp-checkout' ) . ' ' . esc_url( WC()->api_request_url( ID ) );
		$this->has_fields = true;
		$this->supports = [ 'products', 'refunds' ];
		$this->form_fields = [
			'enabled'          => [
				'title' => __( 'Enable WayForPay', 'wfp-checkout' ), 'type' => 'checkbox', 'default' => 'no',
			],
			'title'            => [
				'title' => __( 'Title', 'wfp-checkout' ), 'type' => 'text', 'default' => 'WayForPay',
			],
			'description'      => [
				'title' => __( 'Description', 'wfp-checkout' ), 'type' => 'textarea',
				'default' => __( 'Pay by card, Apple Pay or Google Pay on WayForPay.', 'wfp-checkout' ),
			],
			'logging' => [
				'title' => __( 'Enable diagnostic logging', 'wfp-checkout' ), 'type' => 'checkbox', 'default' => 'no',
				'description' => __( 'WooCommerce → Status → Logs → wfp-checkout', 'wfp-checkout' ),
			],
			'logos' => [
				'title' => __( 'Show payment logos', 'wfp-checkout' ), 'type' => 'checkbox', 'default' => 'yes',
			],
			'test_mode' => [
				'title' => __( 'Test mode', 'wfp-checkout' ), 'type' => 'checkbox', 'default' => test_mode() ? 'yes' : 'no',
				'description' => __( 'Use the public demo merchant on local or staging sites only.', 'wfp-checkout' ),
			],
			'merchant_account' => [ 'title' => __( 'Merchant Account', 'wfp-checkout' ), 'type' => 'text' ],
			'secret_key'       => [ 'title' => __( 'Merchant Secret Key', 'wfp-checkout' ), 'type' => 'password' ],
			'domain'           => [
				'title' => __( 'Store domain', 'wfp-checkout' ), 'type' => 'text',
				'placeholder' => wp_parse_url( home_url(), PHP_URL_HOST ),
				'description' => __( 'WayForPay domain without https://. Defaults to the site domain.', 'wfp-checkout' ),
			],
		];
		$this->init_settings();
		$this->enabled = $this->get_option( 'enabled' );
		$this->title = $this->get_option( 'title' ) . ( test_mode() ? ' (TEST)' : '' );
		$this->description = $this->get_option( 'description' );
		add_action( 'woocommerce_update_options_payment_gateways_' . ID, [ $this, 'process_admin_options' ] );
		add_action( 'woocommerce_receipt_' . ID, [ $this, 'receipt' ] );
	}

	public function admin_options() {
		require __DIR__ . '/admin/settings.php';
	}

	public function logos() {
		return 'yes' === $this->get_option( 'logos' ) ? $this->brand_images() : [];
	}

	private function brand_images() {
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
		$brand = $this->logos()['WayForPay'] ?? '';
		$html = $brand ? sprintf( '<img class="wfp-wordmark" src="%s" alt="WayForPay">', esc_url( $brand ) ) : '';
		return apply_filters( 'woocommerce_gateway_icon', $html, $this->id );
	}

	public function payment_fields() {
		$this->render_payment_details( $this->logos() );
	}

	private function render_payment_details( $logos ) {
		unset( $logos['WayForPay'] );
		?>
		<div class="wfp-details">
			<p class="wfp-description"><?php echo esc_html( wp_strip_all_tags( $this->get_description() ) ); ?></p>
			<div class="wfp-methods">
				<?php if ( $logos ) : ?>
					<span class="wfp-brands">
						<?php foreach ( $logos as $brand => $url ) : ?>
							<img src="<?php echo esc_url( $url ); ?>" alt="<?php echo esc_attr( $brand ); ?>">
						<?php endforeach; ?>
					</span>
				<?php endif; ?>
				<span class="wfp-secure"><?php esc_html_e( 'Secure payment', 'wfp-checkout' ); ?></span>
			</div>
		</div>
		<?php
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
			throw new \Exception( __( 'WayForPay payment is unavailable.', 'wfp-checkout' ) );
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
			wc_print_notice( __( 'WayForPay payment is unavailable.', 'wfp-checkout' ), 'error' );
			return;
		}

		[ $account, $key ] = credentials( test_mode() ? 'test' : 'live' );
		$amount = wc_format_decimal( $order->get_total(), 2 );
		$fields = [
			'merchantAccount'    => $account,
			'merchantDomainName' => $this->get_option( 'domain' ) ?: wp_parse_url( home_url(), PHP_URL_HOST ),
			'orderReference'     => $order->get_meta( '_wfp_reference' ),
			'orderDate'          => $order->get_date_created()->getTimestamp(),
			'amount'             => $amount,
			'currency'           => $order->get_currency(),
		];
		$items = purchase_items( $order );
		$parts = array_merge( array_values( $fields ), ...array_values( $items ) );
		$fields += $items;
		$fields['merchantSignature'] = hash_hmac( 'md5', implode( ';', $parts ), $key );
		$fields['merchantAuthType'] = 'SimpleSignature';
		$fields['merchantTransactionType'] = 'SALE';
		$fields['returnUrl'] = $this->get_return_url( $order );
		$fields['serviceUrl'] = WC()->api_request_url( ID );
		$language = strtoupper( substr( get_locale(), 0, 2 ) );
		$fields['language'] = 'UK' === $language ? 'UA' : ( in_array( $language, [ 'RU', 'EN', 'DE', 'IT', 'RO', 'ES', 'PL', 'SK', 'FR', 'LV', 'CS' ], true ) ? $language : 'AUTO' );
		$fields['clientEmail'] = $order->get_billing_email();

		echo '<form id="wfp-payment" method="post" action="https://secure.wayforpay.com/pay" accept-charset="UTF-8">';
		foreach ( $fields as $name => $value ) {
			foreach ( (array) $value as $entry ) {
				printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $name ), esc_attr( $entry ) );
			}
		}
		echo '<button class="button alt" type="submit">' . esc_html__( 'Continue to WayForPay', 'wfp-checkout' ) . '</button></form>';
		wp_print_inline_script_tag( 'document.getElementById("wfp-payment").submit();' );
	}
}
