# Contributing

Thank you for considering contributing to WC Gift Choice.

## Development Setup

There is no build system or runtime dependency installation. The plugin is plain PHP loaded directly by WordPress.

Install the development tools:

```sh
composer install
```

Run the WordPress Coding Standards checks:

```sh
vendor/bin/phpcs
```

Check PHP syntax:

```sh
php -l wc-gift-choice.php
```

Build a WordPress.org-ready plugin ZIP (outputs `dist/wc-gift-choice-<version>.zip`):

```sh
composer zip
```

There is no automated test suite. Verify changes manually using the checklist below.

## Coding Standards

- Follow the WordPress Coding Standards.
- Every function gets a docblock comment describing what it does. Do not use section-divider comments.
- Escape all output with the appropriate WordPress function (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`).
- Sanitize all input (`absint`, `sanitize_text_field`, `wp_unslash`) before use.
- Verify nonces on AJAX endpoints (`check_ajax_referer( 'wcgc_set_gift', 'nonce' )`).
- Check capabilities on admin actions (`manage_woocommerce` for the settings page).
- Use the `wc-gift-choice` text domain for all user-facing strings.
- Keep the `ABSPATH` guard at the top of every PHP file.

## Manual Testing Checklist

- Cart: add products to cross the threshold, confirm the chooser appears, select a gift, confirm it is added at quantity 1 with price 0 and the quantity input is not editable.
- Checkout: confirm the chooser renders above the order review table and survives the AJAX order-review refresh.
- Shop and single product pages: with the cart below the threshold, confirm the below-threshold notice appears; add a product to cross the threshold via AJAX and confirm the notice disappears without a page reload.
- Page-cache resistance: hard-reload a shop or product page after changing the cart in another tab and confirm the notice matches the live cart state.
- Threshold edge cases: remove items so the cart drops below the threshold and confirm the gift is removed automatically and the below-threshold notice appears.
- Store API quantity lock: select a gift, then try to update the gift quantity via the Store API or block cart and confirm the quantity stays 1 or the request is rejected.
- Admin settings: save settings with edge-case input and confirm values persist correctly.
- Uninstall: enable "Delete data on uninstall", uninstall the plugin, and confirm the `wcgc_settings` option is deleted; disable it, uninstall, and confirm the option remains.

## Pull Request Process

1. Fork the repository and create a branch for your change.
2. Make your changes following the coding standards above.
3. Run `vendor/bin/phpcs` and `php -l` on changed PHP files.
4. Complete the manual testing checklist relevant to your change.
5. Open a pull request with a clear description of the change and how it was tested.

## Scope

The plugin supports the classic cart and checkout only. Block-based cart and checkout support is out of scope unless discussed first.

## License

By contributing, you agree that your contributions are licensed under the GPL-2.0-or-later license.
