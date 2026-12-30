<?php
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

trait Admin_Settings {
	public function admin_options() {
		$fields = $this->get_form_fields();
		$toggle = function ( $key ) use ( $fields ) {
			$id = $this->get_field_key( $key );
			?>
			<label class="wfp-switch">
				<span><?php echo esc_html( $fields[ $key ]['title'] ); ?>
					<?php if ( ! empty( $fields[ $key ]['description'] ) ) : ?>
						<small><?php echo esc_html( $fields[ $key ]['description'] ); ?></small>
					<?php endif; ?>
				</span>
				<input type="checkbox" role="switch" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $id ); ?>" value="1" <?php checked( $this->get_option( $key ), 'yes' ); ?>>
			</label>
			<?php
		};
		$inputs = function ( $keys ) use ( $fields ) {
			echo '<table class="form-table"><tbody>';
			$this->generate_settings_html( array_intersect_key( $fields, array_flip( $keys ) ) );
			echo '</tbody></table>';
		};
		wc_back_header( $this->get_method_title(), esc_html__( 'Return to payments', 'wfp-checkout' ), admin_url( 'admin.php?page=wc-settings&tab=checkout' ) );
		?>
		<div class="wfp-settings">
			<div class="wfp-column">
				<section>
					<h3><span class="dashicons dashicons-admin-settings"></span><?php esc_html_e( 'Payment settings', 'wfp-checkout' ); ?></h3>
					<?php $toggle( 'enabled' ); ?>
					<?php $toggle( 'test_mode' ); ?>
					<details class="wfp-access" <?php echo test_mode() ? '' : 'open'; ?>>
						<summary><?php esc_html_e( 'Live credentials', 'wfp-checkout' ); ?></summary>
						<?php $inputs( [ 'merchant_account', 'secret_key', 'domain' ] ); ?>
					</details>
				</section>
				<section>
					<h3><span class="dashicons dashicons-cart"></span><?php esc_html_e( 'Checkout appearance', 'wfp-checkout' ); ?></h3>
					<?php $inputs( [ 'title', 'description' ] ); ?>
					<?php $toggle( 'logos' ); ?>
				</section>
			</div>
			<div class="wfp-column">
				<section class="wfp-preview">
					<h3><span class="dashicons dashicons-visibility"></span><?php esc_html_e( 'Checkout preview', 'wfp-checkout' ); ?></h3>
					<div class="wfp-sample" data-logos="<?php echo esc_attr( $this->get_option( 'logos' ) ); ?>">
						<div class="wfp-heading">
							<strong><?php echo esc_html( $this->title ); ?></strong>
							<img class="wfp-wordmark" src="<?php echo esc_url( $this->brand_images()['WayForPay'] ); ?>" alt="WayForPay">
						</div>
						<?php $this->render_payment_details( $this->brand_images() ); ?>
					</div>
					<small class="wfp-off" <?php echo 'yes' === $this->enabled ? 'hidden' : ''; ?>><?php esc_html_e( 'Hidden from customers while disabled.', 'wfp-checkout' ); ?></small>
				</section>
				<section>
					<h3><span class="dashicons dashicons-rest-api"></span><?php esc_html_e( 'Notifications and logs', 'wfp-checkout' ); ?></h3>
					<label for="wfp-url">Service URL</label>
					<div class="wfp-url">
						<textarea id="wfp-url" rows="1" readonly><?php echo esc_textarea( WC()->api_request_url( ID ) ); ?></textarea>
						<button type="button" class="button" aria-label="<?php esc_attr_e( 'Copy URL', 'wfp-checkout' ); ?>" title="<?php esc_attr_e( 'Copy URL', 'wfp-checkout' ); ?>"><span class="dashicons dashicons-admin-page"></span></button>
					</div>
					<small role="status" data-copied="<?php esc_attr_e( 'URL copied', 'wfp-checkout' ); ?>" data-select="<?php esc_attr_e( 'Select and copy the URL manually.', 'wfp-checkout' ); ?>"><?php esc_html_e( 'Payment notifications require a public HTTPS address.', 'wfp-checkout' ); ?></small>
					<?php $toggle( 'logging' ); ?>
				</section>
			</div>
		</div>
		<?php
	}
}
