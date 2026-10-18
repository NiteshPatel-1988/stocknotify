=== StockNotify ===
Contributors: nitspatel
Tags: woocommerce, back in stock, stock notification, out of stock, email notification
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let customers subscribe for an email alert when an out-of-stock WooCommerce product or variation is back in stock.

== Description ==

StockNotify adds a "Notify me when this product is back in stock" form to WooCommerce product pages whenever a product, or a selected variation, is out of stock.

**Core flow**

1. A product (or variation) goes out of stock.
2. A customer enters their email address on the product page.
3. The product comes back in stock.
4. The customer receives an email notification.
5. Store owners can track who subscribed and who was notified under WooCommerce > StockNotify.

**Features:**

* A back-in-stock subscription form on the single product page.
* Support for simple products.
* Support for variable products, with the form appearing automatically for the selected out-of-stock variation.
* AJAX submission with no page reload.
* Duplicate-subscription protection and per-IP rate limiting.
* A "StockNotify" screen under WooCommerce to browse subscribers, filter by Pending or Notified, search by email, delete, and export to CSV.
* A Settings tab (WooCommerce > StockNotify > Settings) to edit the form heading, placeholder, button text and success message.
* A "Back in Stock Notify" block and a `[stocknotify]` shortcode to place the form anywhere, including block themes.
* A "Waitlist" column on the WooCommerce Products list showing how many customers are waiting.
* WordPress privacy tools support (personal data export and erase).
* Automatic "back in stock" email sent to every pending subscriber as soon as a product or variation returns to stock.
* The notification email is a standard WooCommerce email, editable under WooCommerce > Settings > Emails (subject, heading, extra text, HTML/plain format) and themeable by copying its template into `yourtheme/stocknotify/`.

= Requirements =

* WooCommerce must be installed and active. StockNotify will show an admin notice if it is not.

== Installation ==

1. Upload the `stocknotify` folder to `/wp-content/plugins/`, or install the zip via Plugins > Add New > Upload Plugin.
2. Activate the plugin through the "Plugins" screen in WordPress.
3. Make sure WooCommerce is installed and active.
4. Visit any out-of-stock product to see the subscription form.

== Frequently Asked Questions ==

= Does this work with variable products? =

Yes. When a shopper selects a variation that is out of stock, the subscription form appears automatically for that specific variation. If a different, in-stock variation is selected, the form is hidden again.

= Does this plugin send the "back in stock" email yet? =

Yes. As soon as WooCommerce marks a product or variation as back in stock, every subscriber who is still waiting for it is emailed automatically. Sending happens a short time after the stock change (via WP-Cron) so that saving a product or processing an order is never slowed down by the outgoing emails. Each subscriber is only notified once per subscription.

= Can I customize the notification email? =

Yes. It's a normal WooCommerce email, so it appears under WooCommerce > Settings > Emails, where you can change the subject, heading, additional text, and switch between HTML and plain text. To change the layout itself, copy `templates/email/back-in-stock.php` (and, for plain text, `templates/email/plain/back-in-stock.php`) from the plugin into `yourtheme/stocknotify/email/`.

= How do I place the form myself? =

Turn off "Show the form automatically on product pages" under WooCommerce > StockNotify > Settings, then add the "Back in Stock Notify" block in the editor or the Site Editor, or use the `[stocknotify]` shortcode (`[stocknotify product_id="123"]` for a specific product). The form only appears for out-of-stock products.

= Where are subscriptions stored? =

In a dedicated database table (`{prefix}stocknotify_subscribers`) created on activation, separate from WooCommerce's own tables. You can browse, search, delete and export them to CSV under WooCommerce > StockNotify.

== Screenshots ==

1. Subscription form on an out-of-stock product page.
2. "Waitlist" column on the Products list showing how many customers are waiting for each product.
3. Subscribers tab under WooCommerce > StockNotify, with search, Pending/Notified filters, bulk delete and CSV export.
4. Settings tab to customize the form text and turn automatic placement on or off.
5. "Back in Stock Notify" block in the block editor.

== Changelog ==

= 1.2.0 =
* New: WooCommerce > StockNotify screen with a Subscribers tab to view subscribers, search by email, filter by Pending or Notified, sort, delete and bulk delete.
* New: Export subscribers to CSV (respects the current filter; protected against spreadsheet formula injection).
* New: Settings tab to customize the form heading, placeholder, button text and success message, and to turn automatic placement off.
* New: "Back in Stock Notify" block and `[stocknotify]` shortcode for manual placement, including block themes.
* Fix: The Notify button now lines up with the email field.
* Fix: Multiple forms on one page now get unique field ids.

= 1.1.0 =
* New: "Waitlist" column on the WooCommerce Products list showing the number of customers waiting for each product (including its variations). Visible only to users who can edit products.
* New: WordPress privacy tools support. Subscriber emails are included in Tools > Export Personal Data and removed by Tools > Erase Personal Data, and suggested privacy policy text is added.
* New: The notify box now appears directly above the Add to cart button on variable products.
* Security: Per-IP rate limiting on the subscribe request to prevent bulk enrollment of other people's email addresses.
* Security: Subscriptions are only accepted for published products, and email addresses longer than the stored limit are rejected.
* Fix: A subscriber is now only marked as notified after the email was actually sent, so failed sends are not lost.
* Fix: Deactivating or uninstalling the plugin now removes its scheduled notification events.
* Fix: The notify box is now a plain container instead of a nested form, so it no longer produces invalid HTML inside WooCommerce's add to cart form or sends extra fields with Add to cart.
* Fix: The notify box hides and its message clears correctly when the selected variation changes.
* Improvement: The database table is created or upgraded automatically after a plugin update.
* Improvement: Added the "Requires Plugins: woocommerce" header.
* New: Translation template (languages/stocknotify.pot) and translation loading, so the plugin can be translated.

= 1.0.0 =
* Initial release: back-in-stock subscription form for simple, variable, and individual variation products.
* Automatic email notification, sent to subscribers when a product or variation comes back in stock.

== Upgrade Notice ==

= 1.2.0 =
Adds a Subscribers screen with CSV export, a Settings tab, and a block and shortcode for placing the form. Safe to update; the form looks and behaves the same until you change a setting.

= 1.1.0 =
Adds a Waitlist column, privacy export/erase support, rate limiting and several fixes. Safe to update; no settings change.

= 1.0.0 =
Initial release.
