# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-19

### Added

- Initial release.
- Gift chooser on the classic cart and checkout pages.
- Below-threshold notice on the classic cart/checkout, shop archives, and single product pages.
- AJAX updates that keep the chooser and notice in sync without a page reload.
- Page-cache-resistant notice sync on shop and product pages.
- Settings page at **WooCommerce → Gift Choice** with gift products, cart subtotal threshold, section heading, section description, threshold notice, and delete data on uninstall options.
- Template override support via `your-theme/woocommerce/gift-choice.php`.
- HPOS (`custom_order_tables`) compatibility declaration.
- Polish translation.
- Uninstall option to delete the `wcgc_settings` option.

### Changed

- Renamed the plugin prefix to `WCGC_`/`wcgc_` across constants, options, AJAX actions, cart item data, CSS classes, JS globals, and documentation.
- Converted the settings, frontend, and cart classes to procedural functions in `includes/settings.php`, `includes/frontend.php`, and `includes/cart.php`.

### Fixed

- Gift quantity is locked to 1 on the classic cart and through the Store API quantity validation.
- Extra or invalid gift items are removed, and the gift is removed automatically when the cart drops below the threshold.
- Gift price is forced to 0 and the product is marked sold individually on every totals calculation.

### Security

- AJAX endpoints verify the `wcgc_set_gift` nonce before processing requests.
- Settings page requires the `manage_woocommerce` capability.
- Settings input is sanitized and output is escaped.
- Store API quantity validation rejects non-1 quantities for gift items.
