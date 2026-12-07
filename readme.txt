=== Shipping Rules for WooCommerce ===
Contributors: mostafaweb
Tags: woocommerce, shipping, shipping rules, zones, weight
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
WC requires at least: 8.0
WC tested up to: 11.4
Stable tag: 1.0.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Charge shipping from an ordered list of rules: weight, zone, category, subtotal and item count conditions with flat, per kg, percentage or free rates.

== Description ==

Most stores start with a flat rate and a free shipping threshold, then discover that the real prices depend on the zone, the weight and what is in the cart at the same time. This plugin replaces that with a list of rules you can read top to bottom.

Each rule has conditions and a charge:

* **Conditions:** zones, weight range, subtotal range, item count, product categories (any or all).
* **Charges:** flat amount, per kg, percent of the subtotal, or free.
* **Order matters.** The first rule whose conditions all hold is the one that charges the customer. Nothing stacks.

The rules screen includes a tester: it runs a made-up cart through the saved rules and shows, rule by rule, which one wins and why the others did not. It uses the same engine the checkout uses, so what you see there is what the customer is charged.

== Installation ==

1. Upload the `wc-shipping-rules` folder to `/wp-content/plugins/`, or install the zip through **Plugins → Add New**.
2. Activate the plugin.
3. Add your rules under **WooCommerce → Shipping rules**.
4. Add the **Shipping rules** method to a zone under **WooCommerce → Settings → Shipping**.

== Frequently Asked Questions ==

= Do rules apply to every zone? =

A rule applies to the zones you tick on it. Leave the zone list empty and it applies to every zone, including "rest of the world".

= What happens when no rule matches? =

The method charges the fallback cost you set on it. Leave the fallback empty and the method does not appear at checkout for that cart.

= Does a rule on a parent category cover its children? =

Yes. A rule on **Bags** also matches a product in **Bags → Leather bags**.

= Can two rules apply at once? =

No. The first matching rule sets the price and the rest are skipped. Reorder the list to change which one wins.

= What does "per kg" round to? =

The store's price decimals. A 2.5 kg cart at 3.333 per kg is charged 8.33 with two decimals.

= Is a rule that is switched off deleted? =

No. Unticking **On** keeps the rule and its place in the order, and skips it when matching.

== Screenshots ==

1. The rule builder, with six rules across three zones.
2. The rule tester explaining why each rule did or did not apply.

== Changelog ==

= 1.0.0 =
* First release: rule builder, ordered matching, four charge types, rule tester, fallback cost.
