# Woo URL Coupon

A lightweight WordPress/WooCommerce plugin that auto-applies a coupon passed via a URL query parameter (`?coupon=CODE`) and provides a **Shareable Links** meta box inside each coupon's edit screen.

## Features

- Captures `?coupon=CODE` from any page and stores it in the WooCommerce session.
- Automatically applies the coupon when the customer reaches checkout — no manual entry needed.
- Adds a **Shareable Links** sidebar meta box on the coupon edit screen so you can copy pre-built links without leaving WooCommerce → Coupons.

## Requirements

- WordPress 5.0+
- WooCommerce 6.0+
- PHP 7.4+

## Installation

1. Download or clone this repository.
2. Upload the `dai-coupon-links` folder (or just `dai-coupon-links.php`) to `wp-content/plugins/`.
3. Activate the plugin from **Plugins → Installed Plugins**.

## Usage

Append `?coupon=YOURCODE` to any page URL on your site and share the link. When the customer clicks the link and proceeds to checkout the coupon is applied automatically.

Example:

```
https://yoursite.com/?coupon=SAVE20
https://yoursite.com/tickets/?coupon=SAVE20
```

The **Shareable Links** meta box on each coupon's edit screen generates ready-made links for your key pages so you can copy them in one click.

## Customising the Link Pages

Edit the `$pages` array inside `dai_coupon_links_meta_box()` in `dai-coupon-links.php` to match your own pages:

```php
$pages = [
    home_url( '/' )            => 'Home',
    home_url( '/shop/' )       => 'Shop',
    home_url( '/checkout/' )   => 'Checkout',
];
```

## License

GPLv2 or later — see [https://www.gnu.org/licenses/gpl-2.0.html](https://www.gnu.org/licenses/gpl-2.0.html).

## Author

[Rajib Ahmed](https://rajibs.com)
