# WC Gift Choice

WC Gift Choice is a WordPress/WooCommerce plugin that lets customers choose one free gift product on the classic cart or checkout page when the order subtotal exceeds a configurable threshold.

![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)
![PHP 8.0+](https://img.shields.io/badge/PHP-8.0%2B-777bb4.svg)
![WordPress 6.5+](https://img.shields.io/badge/WordPress-6.5%2B-21759b.svg)
![WooCommerce 7.1+](https://img.shields.io/badge/WooCommerce-7.1%2B-96588a.svg)

> **Classic cart and checkout only.** Block-based cart and checkout are not supported.

## Features

- Gift chooser on the classic cart and checkout pages.
- Below-threshold notice on the classic cart/checkout, shop archives, and single product pages.
- AJAX updates keep the chooser and notice in sync without a page reload.
- Page-cache-resistant notice sync on shop and product pages: the frontend JS refreshes the notice on page load.
- One gift per order; the gift price is forced to 0 and the quantity is locked to 1 (classic cart validation and Store API quantity validation).
- HPOS (`custom_order_tables`) compatible.
- Template override support via `your-theme/woocommerce/gift-choice.php`.
- Polish translation included (`languages/wc-gift-choice-pl_PL.po`/`.mo`).
- Optional data deletion on uninstall.

## Requirements

- WordPress 6.5 or later.
- PHP 8.0 or later.
- WooCommerce 7.1 or later (declared via the `Requires Plugins: woocommerce` header).
- Classic cart and checkout. Block-based cart and checkout are **not** supported.

## Installation

### From WP Admin

1. Upload the `wc-gift-choice` folder to `/wp-content/plugins/`, or install the plugin ZIP via **Plugins → Add New → Upload Plugin**.
2. Activate the plugin on the **Plugins** screen.
3. Configure the plugin at **WooCommerce → Gift Choice**.

### With WP-CLI

Place the plugin in `wp-content/plugins/wc-gift-choice/`, then activate it:

```sh
wp plugin activate wc-gift-choice
```

### Manual

1. Copy the `wc-gift-choice` directory into `wp-content/plugins/`.
2. Activate the plugin from the **Plugins** screen or with WP-CLI.
3. Configure the plugin at **WooCommerce → Gift Choice**.

## Configuration

Settings live at **WooCommerce → Gift Choice** in wp-admin and require the `manage_woocommerce` capability.

- **Gift products** — searchable multiselect of simple products. Variable, grouped, and external products are excluded.
- **Cart subtotal threshold** — currency amount. The gift chooser is shown when the qualifying subtotal is greater than or equal to this value.
- **Section heading** — optional. Falls back to a translatable default.
- **Section description** — optional. Falls back to a translatable default.
- **Threshold notice** — optional. Use `%s` as a placeholder for the threshold amount. Falls back to a translatable default.
- **Delete data on uninstall** — checkbox, off by default. When enabled, uninstalling the plugin deletes the `wcgc_settings` option.

## How it works

- The qualifying subtotal excludes the gift item itself and includes tax. Coupons do not reduce the qualifying subtotal.
- Gift cart items are identified by the cart item data key `_wcgc_gift`. Order items store `_wcgc_gift` meta.
- Only one gift per order is allowed. Extra or invalid gift items are removed, and the gift is removed automatically when the cart drops below the threshold.
- On every totals calculation, the gift price is forced to 0, the quantity is locked to 1, and the product is marked sold individually.
- The Store API quantity validation rejects non-1 quantities for gift items.
- AJAX endpoints `wcgc_set_gift` (select/deselect) and `wcgc_get_chooser` (refresh chooser and notice) keep the UI in sync.
- The wrappers `div.wcgc-gift-choice-wrapper` and `div.wcgc-threshold-notice-wrapper` are always present in fragment output (empty when hidden) so stale UI gets replaced.

## Template override

Copy `templates/gift-choice.php` to `your-theme/woocommerce/gift-choice.php` and customize it there. A child theme is recommended so updates to the parent theme do not overwrite your changes.

The plugin loads the template with `wc_get_template()`, so WooCommerce checks the theme before falling back to the plugin's `templates/` directory. The lookup order is:

1. `your-child-theme/woocommerce/gift-choice.php`
2. `your-parent-theme/woocommerce/gift-choice.php`
3. `your-child-theme/gift-choice.php`
4. `your-parent-theme/gift-choice.php`
5. `wc-gift-choice/templates/gift-choice.php` (plugin default)

The `woocommerce/` folder follows WooCommerce's `woocommerce_template_path` filter if the site customizes it.

The template receives these variables:

- `$products` — array of available gift products, each with `id`, `name`, and `image` (WooCommerce product image HTML).
- `$selected_gift_id` — the currently selected gift product ID (`0` when none is selected).

Keep the template path stable so the plugin can continue to load it via `wc_get_template()`. If the site uses a persistent object cache, clear it after adding or removing an override because WooCommerce caches the located template path.

## FAQ

### Does it work with block cart/checkout?

No. The plugin supports the classic cart and checkout only. Block-based cart and checkout are not supported.

### How is the threshold calculated?

The qualifying subtotal excludes the gift item itself and includes tax. Coupons do not reduce the qualifying subtotal.

### Does it work with page caching?

Yes. Shop archives and single product pages are commonly page-cached, so the frontend JS syncs the below-threshold notice via the `wcgc_get_chooser` AJAX endpoint on page load.

### How do I remove data on uninstall?

Enable **Delete data on uninstall** in the plugin settings. When the plugin is uninstalled, the `wcgc_settings` option is deleted.

### Is HPOS supported?

Yes. The plugin declares compatibility with WooCommerce High-Performance Order Storage (`custom_order_tables`).

### Can the customer change the gift quantity?

No. The gift quantity is locked to 1 in the classic cart and through the Store API quantity validation.

## Development

Install the development tools and run the linter:

```sh
composer install
vendor/bin/phpcs
```

Check PHP syntax with:

```sh
php -l wc-gift-choice.php
```

Build a WordPress.org-ready plugin ZIP with:

```sh
composer zip
```

The archive is written to `dist/wc-gift-choice-<version>.zip`.

There is no automated test suite. See [CONTRIBUTING.md](CONTRIBUTING.md) for the manual testing checklist and contribution guidelines.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## Security

See [SECURITY.md](SECURITY.md).

## License

This project is licensed under the GPL-2.0-or-later license. See [LICENSE](LICENSE).
