=== Payment Comeback for WooCommerce ===
Contributors: rishadbitcode
Tags: woocommerce, subscriptions, failed payments, dunning, payment retry
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Failed payment recovery for WooCommerce Subscriptions. Turn on automatic retries and see how much money comes back.

== Description ==

Failed payment recovery for WooCommerce Subscriptions: Payment Comeback tries failed renewal payments again at good times, and shows how much money came back.

Cards expire. Banks say no for a day. When that happens to a renewal, a subscription can end although the customer wanted to keep it. Many stores never see how much this costs.

= What you get =

* **One button turns on retries.** WooCommerce Subscriptions can try a failed payment again by itself, but this is off at first.
* **A money report for the last 90 days.** Failed, won back, still open and lost. It reads your existing orders, so it is useful on the first day.
* **A list of failed payments.** Customer, amount, reason when it is known, next try and a link to the order.
* **Three ready retry schedules.** Or set each try yourself, within safe limits.
* **No tries on lost or stolen cards.** When the bank says that a card can never be charged again, the plugin stops trying.
* **No double payment by a retry.** While a customer is paying, a retry waits.
* **An activity list** that says what happened and when.

= Honest numbers =

A payment counts as won back only when a renewal failed first and the same order was paid later. Refunds are taken off. When old data cannot prove a number, the screen says so.

= What you need =

* WooCommerce
* [WooCommerce Subscriptions](https://woocommerce.com/products/woocommerce-subscriptions/) 7.0 or newer. It is a paid plugin by WooCommerce and is not part of this one.
* A payment method that can charge renewals by itself. The Retries screen names the ones in your store that cannot.

Payment Comeback never charges a card itself. WooCommerce Subscriptions and your payment method do that.

= Your data =

Everything stays in your own database. The plugin sends nothing to us. It works with the WordPress tools for exporting and erasing personal data. When you delete the plugin, its data is deleted too.

= Payment Comeback Pro =

A separate add-on sends customers a short series of emails with a payment link that needs no login. This plugin is complete without it.

= For developers =

The admin screens are built from the readable source in the folder `resources/js` of this plugin. To build them again, you need Node.js 24. In the plugin folder, run `npm install` and then `npm run build`. The result goes to `public/build`.

The code is also public on [GitHub](https://github.com/hookstack-pro/payment-comeback). You can report a bug there.

== External services ==

Payment Comeback has no service of its own. It contacts one other service, and only when your store takes payments with the [WooCommerce Stripe plugin](https://wordpress.org/plugins/woocommerce-gateway-stripe/).

**Stripe** is a payment service. Before a failed renewal is tried again, the plugin can ask your own Stripe account, through the connection of the Stripe plugin:

* What became of the last payment of that order, so nobody pays twice. It sends the id of that payment. If the customer never confirmed that payment, the plugin asks Stripe to cancel it.
* Whether a saved card still belongs to the customer. It sends the id of that card at Stripe.

It sends no name, address, email or card number. Without the Stripe plugin, it contacts nobody.

Stripe: [terms of service](https://stripe.com/legal/ssa) and [privacy policy](https://stripe.com/privacy).

== Installation ==

1. Install and activate WooCommerce and WooCommerce Subscriptions.
2. Install and activate Payment Comeback.
3. Open **Payment Comeback** in the menu and press **Turn on retries**.

== Frequently Asked Questions ==

= Does it work without WooCommerce Subscriptions? =

No. It wins back the failed renewals of that plugin. Without it, you see one screen that says what to do.

= Can a customer be charged twice? =

A retry never runs for an order that is already paid. While a customer is paying, the next try waits for 15 minutes. If the payment has no result after that, it waits longer. With Stripe, the plugin asks Stripe for the result.

= Why does it say "Reason not known"? =

Some payment methods do not tell WordPress why a card was refused. We do not guess.

= Do the emails of WooCommerce Subscriptions still go out? =

Yes. This plugin does not change them.

= How often is a card tried? =

You choose. The normal schedule is a good start. A schedule can hold 8 tries in 28 days at most, because banks do not like more.

= What happens on a copy of my store? =

WooCommerce Subscriptions charges no cards on a copied store, and Payment Comeback follows it.

= Does it support High-Performance Order Storage and the checkout block? =

Yes, both.

== Screenshots ==

1. Overview: how much money failed and how much came back
2. Failed payments with the reason and the next try
3. Retries: three ready schedules

== Changelog ==

= 1.0.0 =
* First version.
