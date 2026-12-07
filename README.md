# Shipping Rules for WooCommerce

A shipping method for stores whose delivery prices do not fit in one flat rate or one weight table. You write an ordered list of rules, each with conditions on weight, zone, product category, subtotal and item count, and each with a charge: flat, per kg, a percentage of the subtotal, or free. The first rule whose conditions all hold is the one that charges the customer.

Built for a workshop-style store that ships leather goods inside Cairo, to Alexandria, and to the Gulf, where the price depends on all of those things at once.

![The rule builder](docs/screenshots/rules-builder.png)

## What it does

- **A rule builder, not a settings array.** Every rule is a card with its conditions in the open: zones, weight range, subtotal range, item count, categories, charge. Drag the handle to reorder, untick **On** to switch one off without deleting it.
- **First match wins.** Order is the whole model. No stacking, no "cheapest wins", nothing that is hard to explain when a customer is charged the wrong amount.
- **Four ways to charge.** Flat amount, per kg, percent of subtotal, free.
- **Zones, categories and subtotal** come from the store: the zone list is your WooCommerce shipping zones, the category list is your product categories indented by parent, and a rule on a parent category also covers its children.
- **A rule tester.** A made-up cart, run through the saved rules, with a line per rule saying either "matches" or the first condition that failed. It is the same engine the checkout uses.
- **Saving is strict.** A rule that cannot be read back exactly as written is refused with a message, not silently adjusted. A reversed range, an unknown charge type or an untouched blank row never reaches the database.
- **A fallback cost** on the method itself, for carts that match nothing, and the option to show no rate at all instead.

| The rule tester, after a real submission | 
| --- |
| ![The rule tester](docs/screenshots/rule-tester.png) |

## Requirements

- WordPress 6.4 or newer
- WooCommerce 8.0 or newer
- PHP 8.1 or newer

There is no build step. The admin script is plain JavaScript with jQuery UI sortable, which WordPress already loads.

## Install

1. Copy the `wc-shipping-rules` folder into `wp-content/plugins/`, or zip it and upload it through **Plugins → Add New → Upload Plugin**.
2. Activate **Shipping Rules for WooCommerce**.
3. Go to **WooCommerce → Shipping rules** and add your rules.
4. Go to **WooCommerce → Settings → Shipping**, open a zone, and add the **Shipping rules** method. Set a fallback cost if you want one.

## How a rule is read

A rule holds when every condition you filled in holds. Empty conditions are ignored, so an empty rule covers every cart.

| Condition | Notes |
| --- | --- |
| Zones | Tick one or more zones. Empty means any zone, including "rest of the world". |
| Weight (kg) | Min and max, both optional, both inclusive. `0 to 5` covers exactly 5 kg. |
| Subtotal | Min and max of the cart subtotal, before shipping and tax. |
| Items | Min and max number of items in the package. |
| Categories | Any of the ticked categories, or all of them. A product in a child category matches a rule on its parent. |

| Charge | What the customer pays |
| --- | --- |
| Flat amount | That amount. |
| Per kg | Amount × cart weight, rounded to the store's price decimals. |
| Percent of subtotal | Amount% × cart subtotal. |
| Free | Nothing. |

## The demo store in the screenshots

Six rules, three zones, three products, and the rates the method actually produced on a local WordPress 7.1 and WooCommerce 11.4 install:

```
$ wp eval-file tools/smoke-check.php

Everyday belt  Cairo      0.4 kg / 480  -> 60 EGP  (rule: rule-cairo-flat)
Everyday belt  Alexandria 0.4 kg / 480  -> 45 EGP  (rule: rule-alexandria)
Everyday belt  Gulf       0.4 kg / 480  -> 250 EGP (rule: rule-gulf-flat)
Card holder    Cairo      0.2 kg / 320  -> 60 EGP  (rule: rule-cairo-flat)
Card holder    Alexandria 0.2 kg / 320  -> 45 EGP  (rule: rule-alexandria)
Card holder    Gulf       0.2 kg / 320  -> 250 EGP (rule: rule-gulf-flat)
Weekender bag  Cairo      2.4 kg / 1450 -> 60 EGP  (rule: rule-cairo-flat)
Weekender bag  Alexandria 2.4 kg / 1450 -> 45 EGP  (rule: rule-alexandria)
Weekender bag  Gulf       2.4 kg / 1450 -> 350 EGP (rule: rule-gulf-bags)
```

The last line is the interesting one: the Weekender bag sits in **Leather bags**, a child of **Bags**, and the Gulf rule is written against the parent, so it matches and the bag ships at the premium instead of the 250 flat rate.

`tools/seed-demo.php` creates that store (zones, categories, products, the method on each zone, the six rules) and `tools/smoke-check.php` prints the table above. Both are development tools; neither ships anything to a customer.

## How it is built

```
wc-shipping-rules.php              plugin header, autoloader, hooks, WooCommerce check
includes/
  Rule.php                         one rule: conditions, action, matching, the reason it failed
  Engine.php                       the ordered walk: first match wins, plus the tester trace
  CartContext.php                  weight, subtotal, items, categories, zone: a plain value object
  Rate.php                         label, cost and the rule that produced them
  Settings.php                     the option, and the sanitiser that runs on save
  ShippingMethod.php               the WC_Shipping_Method: package in, rate out
  AdminPage.php                    the screen, the zone and category lists, the tester
  views/rules-page.php             the page, the form, the tester markup
  views/rule-card.php              one rule, also used as the add-rule template
assets/admin.css                   the card layout
assets/admin.js                    add, remove, reorder, and the little summaries
tools/seed-demo.php                the demo store used for the screenshots
tools/smoke-check.php              prints the rate the method returns for real products
tests/                             51 tests, with WordPress and WooCommerce stubbed
```

A few decisions worth knowing about:

- **The matching engine knows nothing about WordPress.** `Rule`, `Engine`, `CartContext` and `Rate` are plain PHP. `ShippingMethod::context()` turns a WooCommerce package into a `CartContext`, and everything that decides a price happens on the other side of that line, where 51 tests can reach it.
- **`explain()` returns a sentence, not a boolean.** Matching and explaining are the same code path, which is why the tester can say *why* a rule did not apply instead of just showing a grey row.
- **Refuse, do not repair.** `Settings::sanitize()` drops a rule it cannot store faithfully and says which one and why. Swapping a reversed range or guessing at a typo in a charge type would change what a customer pays without anyone noticing.
- **The blank-row check.** The "Add rule" template is a rule with nothing in it. Saving it would create a rule that matches every cart and charges zero, so an untouched row is dropped rather than saved.
- **The zone condition lives in the rule, the zone lives in the method.** A merchant can put the method in one zone and write rules for several, and the tester can try any zone without moving the method around.
- **The tester is a GET.** It reads the saved rules and writes nothing, so it needs no nonce-protected POST and no confirmation step. It reads the *saved* rules on purpose: testing what is on screen before saving would tell you about a rule the checkout cannot see yet.

## Tests

```bash
composer install
composer test
```

```
OK (51 tests, 122 assertions)
```

`tests/stubs.php` defines the handful of WordPress functions and the `WC_Shipping_Method` base class the plugin uses, so the suite runs without a database. What it covers: rule normalisation and round-tripping, every condition including the inclusive boundaries and the any/all category modes, the readable reasons, order deciding between two matching rules, per-kg and percentage maths at two different decimal settings, the sanitiser accepting good rules and refusing blank, reversed and unknown-type ones, the package-to-context conversion including parent categories, and the method adding the right rate, the fallback rate, or no rate at all.

## Limits

- **Rules are store-wide, not per zone.** The method instance is per zone, but the rule list is one list. That keeps "why is Cairo 60 and Alexandria 45" answerable on one screen; it also means a rule with no zone ticked applies everywhere, which is a footgun worth knowing about.
- **"Rest of the world" cannot be targeted on its own.** WooCommerce stores that as zone 0, which the builder leaves out of the zone list; a rule with no zones covers it.
- **No weight tables per class, no dimensional weight, no per-product overrides.** Those are different features, and each one would need its own condition type.
- **Free shipping does not add a coupon or a notice**, it just charges zero. If a store needs "free shipping" to appear in the cart's progress bar, that is WooCommerce's own free shipping method, not this.
- **One currency.** Percent and per-kg maths round to the store's price decimals; multi-currency plugins that change the currency after the rate is calculated will not be re-rounded.
