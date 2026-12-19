# AGENTS.md

## Project Overview

WC Gift Choice is a WordPress/WooCommerce plugin that lets customers pick one free gift product on the classic cart or checkout page when the order subtotal exceeds a configurable threshold. Block-based cart/checkout is not supported.

Key technologies:

- PHP 8.0+ (typed parameters and return types, procedural style with functions)
- WordPress plugin API (hooks, options, settings API)
- WooCommerce cart/order APIs, AJAX endpoints (`wc_ajax_*`), and template system
- jQuery (frontend JS), plain CSS (no build tooling)

Architecture:

- `wc-gift-choice.php` — plugin header, constants (`WCGC_VERSION`, `WCGC_PLUGIN_DIR`, `WCGC_PLUGIN_URL`, `WCGC_SETTINGS_OPTION_NAME`), HPOS compatibility declaration, requires all includes, registers hooks via `wcgc_init()` on `plugins_loaded` (priority 20, only when WooCommerce is active)
- `includes/helpers.php` — global `wcgc_*` helper functions (settings access, qualifying subtotal, threshold checks, selected gift ID, translatable strings)
- `includes/settings.php` — admin settings page under the WooCommerce menu (`manage_woocommerce` capability), stores all settings in a single option `wcgc_settings` (including `delete_data_on_uninstall`)
- `includes/frontend.php` — enqueues assets on cart/checkout/shop/product pages, renders the gift chooser on the classic cart and checkout, keeps UI in sync via WooCommerce AJAX fragments
- `includes/cart.php` — cart validation, gift item lifecycle (add/remove/zero-price/quantity lock), copies `_wcgc_gift` meta to order items, AJAX endpoint `wcgc_set_gift`, Store API quantity validation
- `uninstall.php` — deletes the `wcgc_settings` option on uninstall only when `delete_data_on_uninstall` is enabled (multisite-aware)
- `templates/gift-choice.php` — chooser markup, loaded via `wc_get_template()` so themes can override it
- `assets/gift-choice.css`, `assets/gift-choice.js` — frontend assets, enqueued with `WCGC_VERSION` as the cache-busting version
- `languages/` — translations for text domain `wc-gift-choice` (`wc-gift-choice.pot`, `wc-gift-choice-pl_PL.po`/`.mo`)
- `README.md`, `readme.txt`, `CHANGELOG.md`, `LICENSE`, `SECURITY.md`, `CONTRIBUTING.md` — repository and WordPress.org documentation
- `bin/build-zip.php` — CLI build script that packages the plugin for WordPress.org (run via `composer zip`)
- `phpcs.xml.dist`, `composer.json`, `.github/` — development tooling and CI
- `.wordpress-org/` — WordPress.org banner/icon SVG sources (export to PNG/JPG before uploading to WordPress.org)

## Setup Commands

There is no build system or runtime dependency installation. The plugin is plain PHP loaded directly by WordPress.

- Run `composer install` to install PHPCS and WPCS for linting; no `npm install` needed
- To run the plugin you need a WordPress installation with WooCommerce active; the plugin lives in `wp-content/plugins/wc-gift-choice/`
- Activate via WP admin (Plugins screen) or WP-CLI: `wp plugin activate wc-gift-choice`
- Settings live at **WooCommerce → Gift Choice** in wp-admin

## Development Workflow

- All PHP files must start with the `ABSPATH` guard:

  ```php
  if ( ! defined( 'ABSPATH' ) ) {
      exit;
  }
  ```

- Register all hooks in the main plugin file (`wc-gift-choice.php`); never hook outside the main plugin file
- New function files must be `require`d from `wc-gift-choice.php` and their hooks registered in `wcgc_init()`
- New global helper functions go in `includes/helpers.php` and must be prefixed `wcgc_`
- Gift items are identified by cart item data key `_wcgc_gift` — any cart/order logic must respect this flag
- AJAX endpoints use the `wc_ajax_` hook suffix (e.g. `wc_ajax_wcgc_set_gift`) and must call `check_ajax_referer( 'wcgc_set_gift', 'nonce' )` first
- Frontend changes that alter markup must keep the AJAX fragments working: the chooser wrapper `div.wcgc-gift-choice-wrapper` and the threshold-notice wrapper `div.wcgc-threshold-notice-wrapper` must always be present in fragment output (empty when hidden) so stale UI gets replaced
- Shop archives and single product pages are commonly page-cached, so their server-rendered chooser/notice can be stale; the JS syncs both via the `wcgc_get_chooser` AJAX endpoint on page load (`isShop`/`isProduct` flags from `wp_localize_script`)
- Template changes go in `templates/gift-choice.php`; it is overridable by themes, so keep the template path stable
- All user-facing strings must use the `wc-gift-choice` text domain: `__( '...', 'wc-gift-choice' )`
- Settings are read via `wcgc_get_setting( $key, $default )`; new settings must be added to `wcgc_sanitize_settings()` or they will be silently dropped on save
- The plugin targets classic cart/checkout only; do not assume block cart/checkout hooks or Store API fragments are available for rendering

## Testing Instructions

There is no automated test suite in this plugin. Verify changes manually:

- Cart page: add products to cross the threshold, confirm the chooser appears, select a gift, confirm it is added at quantity 1 with price 0 and the quantity input is not editable
- Shop and single product pages: with the cart below the threshold, confirm the below-threshold notice appears; add a product to cross the threshold via AJAX and confirm the notice disappears without a page reload
- Page-cache resistance: hard-reload a shop or product page after changing the cart in another tab and confirm the notice matches the live cart state (JS syncs it on page load)
- Checkout page: confirm the chooser renders above the order review table and survives the AJAX order-review refresh
- Threshold edge cases: remove items so the cart drops below the threshold — the gift must be removed automatically and the below-threshold notice must appear
- Store API quantity lock: select a gift, then try to update the gift quantity via `POST /wp-json/wc/store/v1/cart/update-item` (or the block cart); confirm the quantity stays 1 or the request is rejected
- Admin: save settings with edge-case input (empty products, comma decimal in threshold, checkbox on/off) and confirm values persist correctly
- Uninstall: enable "Delete data on uninstall", uninstall the plugin, and confirm the `wcgc_settings` option is deleted; disable it, uninstall, and confirm the option remains
- AJAX: confirm gift selection/deselection works without page reload and returns proper JSON errors for invalid selections

Run PHPCS with the WordPress standards:

```sh
composer install
vendor/bin/phpcs
```

## Code Style

- Follow WordPress coding standards: single-quoted strings, `Yoda conditions` (`null !== $notice`), spaces inside parentheses for control structures and function calls
- Every function gets a docblock comment describing what it does — do not use section-divider comments (e.g. `// ---------- handling ----------`); comment each function individually instead
- Use type hints on function signatures where practical (return types, parameter types), matching the existing code
- Function naming: `wcgc_<area>_<action>`; file naming: `includes/<area>.php`
- Helper functions: lowercase with `wcgc_` prefix, one function per concern
- Escape all output with the appropriate WordPress function (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`); the only sanctioned exceptions are the pre-escaped template HTML in `wcgc_render_gift_choice()` and `wcgc_render_threshold_notice()`, and the WooCommerce product image HTML in `templates/gift-choice.php`, which carry `phpcs:ignore` annotations
- Sanitize all input (`absint`, `sanitize_text_field`, `wp_unslash`) before use
- Use `WC()->cart` only after confirming it exists (`function_exists( 'WC' ) && WC()->cart`), as in `helpers.php`

## Build and Deployment

- No build step — deploy by copying the plugin directory (or committing it) as-is
- Run `composer zip` to create `dist/wc-gift-choice-<version>.zip` for upload to the WordPress.org plugin directory; the archive contains only runtime files under a single `wc-gift-choice/` folder (version read from `WCGC_VERSION`)
- Bump the version in two places when releasing: the `Version:` header and `WCGC_VERSION` in `wc-gift-choice.php` (the constant is used for asset cache-busting, so it must change whenever CSS/JS changes)
- Keep `Stable tag` in `readme.txt` in sync with `Version`
- The plugin declares HPOS (`custom_order_tables`) compatibility — do not remove that declaration
- The plugin requires WordPress 6.5+ (`Requires Plugins` header), PHP 8.0+, and WooCommerce 7.1+; `WC tested up to` is declared in the plugin header
- `uninstall.php` deletes `wcgc_settings` only when the `delete_data_on_uninstall` setting is enabled

## Additional Notes

- The plugin depends on WooCommerce (`Requires Plugins: woocommerce` header); all hook registration is gated on WooCommerce being loaded
- `wcgc_maintain_gift_item()` runs on `woocommerce_before_calculate_totals`; the invariant loop (price 0, quantity 1, sold individually) runs on every call, while the removal logic is guarded with `did_action()` — be careful adding logic there, as the hook fires multiple times per request
- Only one gift per order is allowed; the code enforces this by removing extra gift items — do not weaken this invariant without a deliberate product decision
- The gift's price is forced to 0 and quantity locked to 1 on every totals calculation, and the Store API quantity validation filter rejects non-1 quantities; any change here affects order totals and payment gateway payloads
- The plugin supports classic cart/checkout only; block cart/checkout is not supported
