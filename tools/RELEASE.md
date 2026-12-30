# WordPress.org release

Run `tools/package.sh` from a clean checkout. It packages committed files from HEAD in dist. Verify that the version header, stable tag, translations and changelog match before tagging.

1. Test on a disposable WordPress site with WooCommerce and demo mode enabled. Run `wp eval-file tests/integration.php` from the plugin source directory. The test uses simulated provider responses.
2. Check the extracted plugin with the official Plugin Check CLI in new submission mode. Verify both checkout layouts, language files and the settings form. Use a private HTTPS staging store with fictional data for a provider test. Confirm the callback, manual status check, partial refund and final refund.
3. Submit only the plugin ZIP at https://wordpress.org/plugins/developers/add/ as vmalko97. Request the slug `wfp-checkout`. Confirm the assigned slug before publishing. If it differs, align the text domain, language files and directory name before release.
4. After approval, place the plugin files directly in SVN trunk and copy the approved release to the matching version tag. Extract the separate directory assets bundle at the SVN repository root. Its assets folder is a sibling of trunk. Keep the plugin's own runtime assets in trunk/assets.
5. Check the published listing, screenshots, installation and update path.

## Suggested reviewer notes

WFP Checkout is an independent WooCommerce extension. It uses the WayForPay hosted payment page and API. The external services section in readme.txt describes data transfers, terms and privacy. No private credentials are bundled. The public demo constants are documented at https://wiki.wayforpay.com/view/852472. Test mode is restricted to non-production environments and local development hosts. No real customer data should be used for demo transactions.

The two prepared database queries in api.php use connection-specific GET_LOCK and RELEASE_LOCK to serialize callbacks, status checks and refunds for the same order. Caching either result would skip the actual lock operation. No order data is read or written through SQL. The plugin uses WooCommerce order APIs for storage.

The WayForPay wordmark is distributed with its original GPLv3 notice and license. Other payment logos come from the installed copy of WooCommerce.
