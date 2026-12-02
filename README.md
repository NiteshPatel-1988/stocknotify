# StockNotify

Let customers subscribe for an email alert when an out-of-stock WooCommerce product or variation is back in stock.

| | |
|---|---|
| Version | 1.3.1 |
| Requires WordPress | 6.2+ |
| Tested up to | 7.1 |
| Requires PHP | 7.4+ |
| Requires plugin | WooCommerce |
| License | [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html) |

## How it works

1. A product (or variation) goes out of stock.
2. A customer enters their email address on the product page.
3. The product comes back in stock.
4. The customer receives an email notification.

## Features

- Back-in-stock subscription form on the single product page.
- Simple and variable product support. For variable products the form appears for the selected out-of-stock variation.
- AJAX submission with no page reload.
- Duplicate-subscription protection and per-IP rate limiting.
- "Waitlist" column on the WooCommerce Products list.
- **WooCommerce > StockNotify** screen with a Subscribers tab listing subscribers (email, product or variation, status, dates) with search, Pending/Notified filters, sorting, delete and bulk delete, plus a CSV export of the current filter.
- **Settings** tab on the WooCommerce > StockNotify screen to edit the form heading, placeholder, button text and success message, and to turn automatic placement on or off.
- "Back in Stock Notify" block and `[stocknotify]` shortcode to place the form anywhere, including block themes. Use `[stocknotify product_id="123"]` for a specific product.
- **Demand** tab ranking products by customers waiting, with a per-variation breakdown for variable products.
- Signed unsubscribe link and one-click List-Unsubscribe headers in every notification email.
- Email field prefilled for logged-in customers (optional setting).
- WordPress privacy tools support (personal data export and erase).
- Pauses itself while the full version, RestockRadar, is running and in charge, so shoppers never see two sign-up boxes or get two emails. The saved list is kept.
- Automatic "back in stock" email to every pending subscriber, sent via WP-Cron so saving a product or processing an order is never slowed down.
- The email is a standard WooCommerce email, editable under **WooCommerce > Settings > Emails**.

## Installation

1. Copy the `stocknotify` folder to `/wp-content/plugins/`, or upload the zip via **Plugins > Add New > Upload Plugin**.
2. Activate the plugin on the **Plugins** screen.
3. Make sure WooCommerce is installed and active.
4. Visit any out-of-stock product to see the subscription form.

## Customizing the email

Copy the templates into your theme to override them:

- `templates/email/back-in-stock.php` to `yourtheme/stocknotify/email/back-in-stock.php`
- `templates/email/plain/back-in-stock.php` to `yourtheme/stocknotify/email/plain/back-in-stock.php`

## Data storage

Subscriptions are stored in a dedicated table, `{prefix}stocknotify_subscribers`, created on activation. Each subscriber is notified only once per subscription.

## Project structure

```
stocknotify.php      Plugin bootstrap
uninstall.php        Cleanup on uninstall
includes/            Core, admin, settings, AJAX, DB, email, notifier, privacy classes
blocks/              "Back in Stock Notify" block (block.json and editor script)
frontend/            Public CSS and JS
templates/           Subscription form and email templates
languages/           Translation template (.pot)
```

## Development notes

- Do not install or update this plugin via the WP admin or a rollback plugin during development. That replaces the whole folder and removes `.git`.
- The WordPress.org description lives in `readme.txt`. See it for the full changelog.

## Roadmap

- Double opt-in confirmation email.
stocknotify/
├── stocknotify.php            Plugin header and bootstrap
├── uninstall.php              Removes the table and options
├── includes/
│   ├── class-stocknotify.php            Wires up the feature classes
│   ├── class-stocknotify-db.php         Subscriptions table access
│   ├── class-stocknotify-ajax.php       Subscribe request handling
│   ├── class-stocknotify-public.php     Front-end assets and form placement
│   ├── class-stocknotify-notifier.php   Stock change detection and cron sending
│   ├── class-stocknotify-email.php      WooCommerce email class
│   ├── class-stocknotify-admin.php      Waitlist column on the Products list
│   ├── class-stocknotify-compat.php     Pauses the plugin while RestockRadar is in charge
│   └── class-stocknotify-privacy.php    Privacy export and erase
├── templates/                 Front-end form and email templates
└── frontend/                  CSS and JavaScript
```

## Security

- Subscribe requests are nonce-checked, sanitized, rate limited and only accepted for published products.
- All database access uses `$wpdb->prepare()` or `$wpdb` helper methods.
- All output is escaped.
- The admin column is only shown to users with the `edit_products` capability.

## Known limitations

- If **WooCommerce > Settings > Products > Inventory > Hide out of stock items from the catalog** is enabled, WooCommerce treats out-of-stock variations as unavailable, so the form does not appear for them.
- Block-based product templates may not fire the classic WooCommerce hooks this plugin uses for form placement.
- Each subscriber is emailed only once per subscription.
- While RestockRadar is in charge, StockNotify is paused. It cannot be used at the same time; deactivate RestockRadar to use StockNotify again.

## Changelog

See [readme.txt](readme.txt) for the full changelog.

## License

GPL v2 or later. See [LICENSE](https://www.gnu.org/licenses/gpl-2.0.html).

## Author

[NitsPatel](https://github.com/NiteshPatel-1988)
