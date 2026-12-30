=== WFP Checkout – Payments via WayForPay for WooCommerce ===
Contributors: vmalko97
Tags: wayforpay, woocommerce, payments, checkout, refunds
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Accept payments through WayForPay in WooCommerce classic checkout and the Checkout block. Check payment status and issue full or partial refunds.

== Description ==

WFP Checkout adds a hosted payment option to WooCommerce. Customers place an order in your store and enter payment details on WayForPay. Your store confirms payment from a signed notification or a verified status response. Visiting the order confirmation page alone does not mark an order as paid.

This independent integration is not affiliated with or endorsed by WayForPay or WooCommerce. Live payments require a WayForPay merchant account. Provider fees may apply.

= Store features =

* Use the same gateway in the Checkout block and the classic checkout shortcode.
* Preview the checkout title, description and optional payment logos in WooCommerce settings.
* Send item prices after discounts, with taxes, shipping and fees included in the total.
* Check an order manually or let Action Scheduler check unpaid attempts after 5, 20 and 50 minutes.
* Issue full and partial refunds from the WooCommerce order screen.
* Use High-Performance Order Storage (HPOS).
* Choose English, Ukrainian or Russian through your WordPress locale.

= External services =

This plugin uses [WayForPay](https://wayforpay.com/) to process payments. No request is made to WayForPay simply by activating the plugin.

* When the customer starts payment, their browser submits a form to https://secure.wayforpay.com/pay with the merchant account and domain, order reference, date, total, currency, product names, prices, quantities, billing email, language, return URL including the order key, notification URL and a signature. Card details are entered on the provider's page.
* For scheduled or manual status checks, the store sends the merchant account, order reference and signature to https://api.wayforpay.com/api. The same endpoint receives the amount, currency and refund comment when a merchant requests a refund.
* WayForPay sends order and payment information to the store's Service URL. The plugin verifies the signature, merchant, order reference, amount and currency before applying a payment confirmation.
* Demo mode also uses WayForPay servers. Use fictional order and customer data only.

Review the [WayForPay terms](https://wayforpay.com/en/terms) and [privacy policy](https://help.wayforpay.com/view/755229227). Explain this data transfer in your store's privacy notice.

== Installation ==

1. Install and activate WooCommerce, then install and activate WFP Checkout.
2. Open WooCommerce > Settings > Payments > WayForPay Checkout.
3. On a private test site, enable test mode and place a test order. Use the [WayForPay test details](https://wiki.wayforpay.com/view/852472).
4. For live payments, disable test mode, enter your Merchant Account and Merchant Secret Key, and set the registered domain if it differs from the store domain.
5. Enable the gateway and save changes. Allow public HTTPS POST requests to the displayed Service URL without caching or redirects. Keep the Action Scheduler queue running.
6. Verify the order status and a refund on your test site before accepting customer payments.

== Frequently Asked Questions ==

= Why is the payment option missing? =

Check that the gateway is enabled and live credentials are present. The public demo account is disabled on production domains except localhost, 127.0.0.1, .local and .test. Only use demo mode on isolated sites. Never fulfill a demo order.

= Why is an order still pending? =

Use the Check WayForPay payment action on the order and read the order notes. Check that WayForPay can reach the Service URL and that scheduled actions run. Optional diagnostic events are available under WooCommerce > Status > Logs with the source wfp-checkout.

= What if a refund is not confirmed? =

Check the refund total in the WayForPay merchant portal and run the order status action before retrying. External refund reconciliation requires the cumulative refund amount in the status response.

= What payment methods are available? =

WayForPay controls card and wallet availability based on the merchant account and customer device. The gateway uses single-stage sales and two-decimal monetary amounts. It does not provide recurring billing.

== Screenshots ==

1. Gateway settings with a live preview of the payment option.
2. WayForPay selected in the WooCommerce Checkout block.
3. WayForPay in classic checkout on a mobile screen.

== Changelog ==

= 1.3.1 =
* Prepared the first directory release with localized settings, classic and block checkout, status checks and refunds.
* Updated translations and WooCommerce integration.

== Credits ==

The bundled WayForPay wordmark comes from the [WayForPay WooCommerce integration](https://github.com/wayforpay/Word-Press-Woocommerce) under GPLv3. Other payment logos are loaded from the installed WooCommerce plugin. All trademarks belong to their respective owners.
