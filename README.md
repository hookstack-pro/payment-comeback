# RenewSteady - Failed payment recovery for WooCommerce Subscriptions

Failed payment recovery for WooCommerce Subscriptions. Turn on automatic retries and see how much money comes back.

- One button turns on retries for failed renewals.
- A money report shows what failed, what was won back and what is still open.
- A list shows each failed payment, the reason when it is known, and the next try.
- Lost and stolen cards are not tried again.

RenewSteady never charges a card itself. WooCommerce Subscriptions and your payment method do that.

## What you need

- WordPress 6.5 and PHP 7.4, or newer
- WooCommerce
- [WooCommerce Subscriptions](https://woocommerce.com/products/woocommerce-subscriptions/) 7.0 or newer, a paid plugin by WooCommerce

## Install

Put the files of this repository in `wp-content/plugins/renewsteady` and activate the plugin. Nothing needs to be built first.

## Build the admin screens

The source is in `resources/js`, the result is in `public/build`. You need Node.js 24.

```sh
npm install
npm run build
```

## Bugs and ideas

[Open an issue](https://github.com/hookstack-pro/renewsteady/issues). Please leave out customer names, emails, order details and keys. Report a security problem in private at https://hookstack.pro/contact.

## Licence

[GPL-2.0-or-later](LICENSE). The licences of the bundled libraries are in [THIRD-PARTY-LICENSES.txt](THIRD-PARTY-LICENSES.txt).
