<?php

// No declare(strict_types=1) here: `wp eval-file` evals this file, and a
// declare has to be the first statement of the script it appears in.

/**
 * Seeds the local WordPress install used for the screenshots in this repo:
 * three shipping zones, three product categories, three products, the shipping
 * method on each zone, and a set of demo rules. Fictional data only.
 *
 *   wp eval-file seed.php
 */

if (! defined('ABSPATH')) {
    exit;
}

function wcsr_make_term(string $name, int $parent = 0): int
{
    $existing = get_term_by('name', $name, 'product_cat');

    if ($existing instanceof WP_Term) {
        return (int) $existing->term_id;
    }

    $created = wp_insert_term($name, 'product_cat', $parent > 0 ? ['parent' => $parent] : []);

    if (is_wp_error($created)) {
        WP_CLI::error('category: ' . $created->get_error_message());
    }

    return (int) $created['term_id'];
}

function wcsr_make_product(string $name, float $weight, int $categoryId, string $price): int
{
    $existing = get_page_by_title($name, OBJECT, 'product');

    if ($existing instanceof WP_Post) {
        return (int) $existing->ID;
    }

    $product = new WC_Product_Simple();
    $product->set_name($name);
    $product->set_regular_price($price);
    $product->set_price($price);
    $product->set_weight((string) $weight);
    $product->set_category_ids([$categoryId]);
    $product->set_status('publish');
    $product->set_description('A demo product for the shipping rules screenshots.');

    return (int) $product->save();
}

/**
 * @param  array<int, array{code: string, type: string}>  $locations
 */
function wcsr_make_zone(string $name, array $locations): int
{
    $zone = null;

    foreach (WC_Shipping_Zones::get_zones() as $existing) {
        if ($existing['zone_name'] === $name) {
            $zone = WC_Shipping_Zones::get_zone((int) $existing['zone_id']);
        }
    }

    if (! $zone instanceof WC_Shipping_Zone) {
        $zone = new WC_Shipping_Zone();
        $zone->set_zone_name($name);
    }

    $zone->set_locations($locations);
    $zone->save();

    return (int) $zone->get_id();
}

// An Egyptian store, so prices in the screenshots read in EGP.
update_option('woocommerce_currency', 'EGP');
update_option('woocommerce_price_num_decimals', 2);

$bags = wcsr_make_term('Bags');
$leather = wcsr_make_term('Leather bags', $bags);
$belts = wcsr_make_term('Belts');
$small = wcsr_make_term('Small leather goods');

wcsr_make_product('Weekender bag', 2.4, $leather, '1450');
wcsr_make_product('Card holder', 0.2, $small, '320');
wcsr_make_product('Everyday belt', 0.4, $belts, '480');

// Egyptian postcode ranges for the two cities, and the GCC for the Gulf zone.
$cairo = wcsr_make_zone('Cairo', [['code' => '11*', 'type' => 'postcode']]);
$alexandria = wcsr_make_zone('Alexandria', [['code' => '21*', 'type' => 'postcode']]);
$gulf = wcsr_make_zone('Gulf', [
    ['code' => 'AE', 'type' => 'country'],
    ['code' => 'SA', 'type' => 'country'],
    ['code' => 'KW', 'type' => 'country'],
]);

foreach ([$cairo, $alexandria, $gulf] as $zoneId) {
    $zone = WC_Shipping_Zones::get_zone($zoneId);

    foreach ($zone->get_shipping_methods() as $method) {
        if ($method->id === 'wc_shipping_rules') {
            continue 2;
        }
    }

    $instanceId = $zone->add_shipping_method('wc_shipping_rules');

    update_option('woocommerce_wc_shipping_rules_' . $instanceId . '_settings', [
        'title' => 'Delivery',
        'fallback_cost' => $zoneId === $gulf ? '400' : '45',
    ]);
}

$rules = [
    [
        'id' => 'rule-free-cairo',
        'label' => 'Free delivery in Cairo over 1,500 EGP',
        'enabled' => '1',
        'conditions' => [
            'zones' => [(string) $cairo],
            'subtotal_min' => '1500',
            'category_mode' => 'any',
        ],
        'action' => ['type' => 'free', 'amount' => '0'],
    ],
    [
        'id' => 'rule-cairo-flat',
        'label' => 'Cairo flat rate up to 5 kg',
        'enabled' => '1',
        'conditions' => [
            'zones' => [(string) $cairo],
            'weight_max' => '5',
            'category_mode' => 'any',
        ],
        'action' => ['type' => 'flat', 'amount' => '60'],
    ],
    [
        'id' => 'rule-cairo-heavy',
        'label' => 'Cairo heavy parcels',
        'enabled' => '1',
        'conditions' => [
            'zones' => [(string) $cairo],
            'weight_min' => '5',
            'category_mode' => 'any',
        ],
        'action' => ['type' => 'per_kg', 'amount' => '15'],
    ],
    [
        'id' => 'rule-gulf-bags',
        'label' => 'Gulf: bags ship at a premium',
        'enabled' => '1',
        'conditions' => [
            'zones' => [(string) $gulf],
            'categories' => [(string) $bags, (string) $leather],
            'category_mode' => 'any',
        ],
        'action' => ['type' => 'flat', 'amount' => '350'],
    ],
    [
        'id' => 'rule-gulf-flat',
        'label' => 'Gulf flat rate',
        'enabled' => '1',
        'conditions' => [
            'zones' => [(string) $gulf],
            'category_mode' => 'any',
        ],
        'action' => ['type' => 'flat', 'amount' => '250'],
    ],
    [
        'id' => 'rule-alexandria',
        'label' => 'Alexandria flat rate',
        'enabled' => '1',
        'conditions' => [
            'zones' => [(string) $alexandria],
            'category_mode' => 'any',
        ],
        'action' => ['type' => 'flat', 'amount' => '45'],
    ],
];

update_option('wc_shipping_rules', $rules);

WP_CLI::success(sprintf(
    'zones: cairo=%d alexandria=%d gulf=%d | categories: bags=%d leather=%d belts=%d small=%d',
    $cairo,
    $alexandria,
    $gulf,
    $bags,
    $leather,
    $belts,
    $small,
));
