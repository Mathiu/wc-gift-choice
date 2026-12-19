=== WC Gift Choice ===
Contributors:
Tags: woocommerce, free gift, gift, cart, checkout
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lets customers choose a free gift product on the classic cart/checkout page when the order subtotal exceeds a configurable threshold.

== Description ==

WC Gift Choice lets customers pick one free gift product on the classic cart or checkout page when the order subtotal exceeds a configurable threshold.

**Classic cart and checkout only.** Block-based cart and checkout are not supported.

Features:

* Gift chooser on the classic cart and checkout pages.
* Below-threshold notice on the classic cart/checkout, shop archives, and single product pages.
* AJAX updates keep the chooser and notice in sync without a page reload.
* Page-cache-resistant notice sync on shop and product pages: the frontend JS refreshes the notice on page load.
* One gift per order; the gift price is forced to 0 and the quantity is locked to 1 (classic cart validation and Store API quantity validation).
* HPOS (`custom_order_tables`) compatible.
* Template override support via `your-theme/woocommerce/gift-choice.php`.
* Polish translation included.
* Optional data deletion on uninstall.

Requirements:

* WordPress 6.5 or later.
* PHP 8.0 or later.
* WooCommerce 7.1 or later.
* Classic cart and checkout (block cart/checkout is not supported).

Settings live at **WooCommerce → Gift Choice** in wp-admin:

* **Gift products** — searchable multiselect of simple products. Variable, grouped, and external products are excluded.
* **Cart subtotal threshold** — currency amount. The gift chooser is shown when the qualifying subtotal is greater than or equal to this value.
* **Section heading** — optional; falls back to a translatable default.
* **Section description** — optional; falls back to a translatable default.
* **Threshold notice** — optional; `%s` is a placeholder for the threshold amount; falls back to a translatable default.
* **Delete data on uninstall** — checkbox, off by default. When enabled, uninstalling the plugin deletes the `wcgc_settings` option.

Template override: copy `templates/gift-choice.php` to `your-theme/woocommerce/gift-choice.php`.

Gift cart items are identified by the cart item data key `_wcgc_gift`; order items store `_wcgc_gift` meta.

== Installation ==

1. Upload the `wc-gift-choice` folder to `/wp-content/plugins/`, or install the plugin ZIP via **Plugins → Add New → Upload Plugin**.
2. Activate the plugin on the **Plugins** screen.
3. Configure the plugin at **WooCommerce → Gift Choice**.

== Frequently Asked Questions ==

= Does it work with block cart/checkout? =

No. The plugin supports the classic cart and checkout only. Block-based cart and checkout are not supported.

= How do I override the template? =

Copy `templates/gift-choice.php` to `your-theme/woocommerce/gift-choice.php` and customize it there.

= How is the threshold calculated? =

The qualifying subtotal excludes the gift item itself and includes tax. Coupons do not reduce the qualifying subtotal.

= Does it work with page caching? =

Yes. Shop archives and single product pages are commonly page-cached, so the frontend JS syncs the below-threshold notice via the `wcgc_get_chooser` AJAX endpoint on page load.

= How do I remove data on uninstall? =

Enable **Delete data on uninstall** in the plugin settings. When the plugin is uninstalled, the `wcgc_settings` option is deleted.

= Is HPOS supported? =

Yes. The plugin declares compatibility with WooCommerce High-Performance Order Storage (`custom_order_tables`).

== Screenshots ==

1. Gift chooser on the classic cart page.
2. Below-threshold notice on the shop page.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
* Initial release.
