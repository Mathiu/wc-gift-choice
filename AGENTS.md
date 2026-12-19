# AGENTS.md

## Project Overview

WC Gift Choice is a WordPress/WooCommerce plugin that lets customers pick one free gift product on the cart or checkout page when the order subtotal exceeds a configurable threshold.

Key technologies:

- PHP 8+ (typed properties/parameters, arrow-function-free procedural style with classes)
- WordPress plugin API (hooks, options, settings API)
- WooCommerce cart/order APIs, AJAX endpoints (`wc_ajax_*`), and template system
- jQuery (frontend JS), plain CSS (no build tooling)

Architecture:

- `wc-gift-choice.php` — plugin header, constants (`WGC_VERSION`, `WGC_PLUGIN_DIR`, `WGC_PLUGIN_URL`, `WGC_SETTINGS_OPTION_NAME`), HPOS compatibility declaration, requires all includes, instantiates classes on `plugins_loaded` (priority 20, only when WooCommerce is active)
- `includes/helpers.php` — global `wgc_*` helper functions (settings access, qualifying subtotal, threshold checks, selected gift ID, translatable strings)
- `includes/class-wgc-settings.php` — admin settings page under the WooCommerce menu (`manage_woocommerce` capability), stores all settings in a single option `wgc_settings`
- `includes/class-wgc-frontend.php` — enqueues assets, renders the gift chooser on cart and checkout, keeps UI in sync via WooCommerce AJAX fragments
- `includes/class-wgc-cart.php` — cart validation, gift item lifecycle (add/remove/zero-price), copies `_wgc_gift` meta to order items, AJAX endpoint `wgc_set_gift`
- `templates/gift-choice.php` — chooser markup, loaded via `wc_get_template()` so themes can override it
- `assets/gift-choice.css`, `assets/gift-choice.js` — frontend assets, enqueued with `WGC_VERSION` as the cache-busting version
- `languages/` — translations for text domain `wc-gift-choice`

## Setup Commands

There is no build system, package manager, or dependency installation. The plugin is plain PHP loaded directly by WordPress.

- No `composer install` / `npm install` needed — do not add build tooling unless asked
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

- Register all hooks in class constructors; never hook outside a class or the main plugin file
- New classes must be `require`d from `wc-gift-choice.php` and instantiated in the `plugins_loaded` callback (after the `class_exists( 'WooCommerce' )` check)
- New global helper functions go in `includes/helpers.php` and must be prefixed `wgc_`
- Gift items are identified by cart item data key `_wgc_gift` — any cart/order logic must respect this flag
- AJAX endpoints use the `wc_ajax_` hook suffix (e.g. `wc_ajax_wgc_set_gift`) and must call `check_ajax_referer( 'wgc_set_gift', 'nonce' )` first
- Frontend changes that alter markup must keep the AJAX fragments working: the chooser wrapper `div.wgc-gift-choice-wrapper` and the threshold-notice wrapper `div.wgc-threshold-notice-wrapper` must always be present in fragment output (empty when hidden) so stale UI gets replaced
- Shop archives and single product pages are commonly page-cached, so their server-rendered chooser/notice can be stale; the JS syncs both via the `wgc_get_chooser` AJAX endpoint on page load (`isShop`/`isProduct` flags from `wp_localize_script`)
- Template changes go in `templates/gift-choice.php`; it is overridable by themes, so keep the template path stable
- All user-facing strings must use the `wc-gift-choice` text domain: `__( '...', 'wc-gift-choice' )`
- Settings are read via `wgc_get_setting( $key, $default )`; new settings must be added to `WGC_Settings::sanitize_settings()` or they will be silently dropped on save

## Testing Instructions

There is no automated test suite in this plugin. Verify changes manually:

- Cart page: add products to cross the threshold, confirm the chooser appears, select a gift, confirm it is added at quantity 1 with price 0 and the quantity input is not editable
- Shop and single product pages: with the cart below the threshold, confirm the below-threshold notice appears; add a product to cross the threshold via AJAX and confirm the notice disappears without a page reload
- Page-cache resistance: hard-reload a shop or product page after changing the cart in another tab and confirm the notice matches the live cart state (JS syncs it on page load)
- Checkout page: confirm the chooser renders above the order review table and survives the AJAX order-review refresh
- Threshold edge cases: remove items so the cart drops below the threshold — the gift must be removed automatically and the below-threshold notice must appear
- Admin: save settings with edge-case input (empty products, comma decimal in threshold) and confirm values persist correctly
- AJAX: confirm gift selection/deselection works without page reload and returns proper JSON errors for invalid selections

If PHP_CodeSniffer with the WordPress standards is available, run:

```sh
phpcs --standard=WordPress --extensions=php --ignore=node_modules .
```

## Code Style

- Follow WordPress coding standards: single-quoted strings, `Yoda conditions` (`null !== $notice`), spaces inside parentheses for control structures and function calls
- Every function and method gets a docblock comment describing what it does — do not use section-divider comments (e.g. `// ---------- handling ----------`); comment each function individually instead
- Use type hints on method signatures where practical (return types, parameter types), matching the existing code
- Class naming: `WGC_<Area>` (e.g. `WGC_Cart`, `WGC_Frontend`, `WGC_Settings`); file naming: `class-wgc-<area>.php`
- Helper functions: lowercase with `wgc_` prefix, one function per concern
- Escape all output with the appropriate WordPress function (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`); the only sanctioned exception is the pre-escaped template HTML in `WGC_Frontend::render_gift_choice()`, which carries a `phpcs:ignore` annotation
- Sanitize all input (`absint`, `sanitize_text_field`, `wp_unslash`) before use
- Use `WC()->cart` only after confirming it exists (`function_exists( 'WC' ) && WC()->cart`), as in `helpers.php`

## Build and Deployment

- No build step — deploy by copying the plugin directory (or committing it) as-is
- Bump the version in two places when releasing: the `Version:` header and `WGC_VERSION` in `wc-gift-choice.php` (the constant is used for asset cache-busting, so it must change whenever CSS/JS changes)
- The plugin declares HPOS (`custom_order_tables`) compatibility — do not remove that declaration

## Additional Notes

- The plugin depends on WooCommerce (`Requires Plugins: woocommerce` header); all class instantiation is gated on WooCommerce being loaded
- There is an integration point with the `woocommerce-platon` plugin: `WGC_Cart::dont_skip_gift_in_platon()` ensures zero-priced gift items are included in Platon payment orders — preserve this filter when refactoring cart/order code
- `WGC_Cart::maintain_gift_item()` runs on `woocommerce_before_calculate_totals` and guards against re-entry with `did_action()` — be careful adding logic there, as the hook fires multiple times per request
- Only one gift per order is allowed; the code enforces this by removing extra gift items — do not weaken this invariant without a deliberate product decision
- The gift's price is forced to 0 and quantity locked to 1 on every totals calculation; any change here affects order totals and payment gateway payloads
