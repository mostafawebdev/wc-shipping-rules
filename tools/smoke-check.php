<?php

// Integration check: boot a real WooCommerce install, put a real product in a
// package for a real zone, and print the rate the shipping method adds.
//
//   wp eval-file tools/smoke-check.php
//
// No declare(strict_types=1): `wp eval-file` evals this file.

if (! defined('ABSPATH')) {
    exit;
}

$products = get_posts(['post_type' => 'product', 'numberposts' => 3, 'post_status' => 'publish']);

if ($products === []) {
    WP_CLI::error('Seed the demo content first: wp eval-file tools/seed-demo.php');
}

foreach ($products as $post) {
    $product = wc_get_product($post->ID);
    $package = [
        'contents' => [['quantity' => 1, 'data' => $product]],
        'contents_weight' => (float) $product->get_weight(),
        'contents_cost' => (float) $product->get_price(),
    ];

    foreach (WC_Shipping_Zones::get_zones() as $zoneData) {
        $zone = WC_Shipping_Zones::get_zone((int) $zoneData['zone_id']);
        $methods = $zone->get_shipping_methods(true);

        foreach ($methods as $method) {
            if ($method->id !== 'wc_shipping_rules') {
                continue;
            }

            $method->rates = [];
            $method->calculate_shipping($package);

            foreach ($method->rates as $rate) {
                WP_CLI::log(sprintf(
                    '%-14s %-10s %s -> %s %s (rule: %s)',
                    $product->get_name(),
                    $zone->get_zone_name(),
                    $product->get_weight() . ' kg / ' . $product->get_price(),
                    $rate->get_cost(),
                    get_woocommerce_currency(),
                    $rate->get_meta_data()['rule_id'] ?? 'none',
                ));
            }

            if ($method->rates === []) {
                WP_CLI::log(sprintf(
                    '%-14s %-10s no rate (no rule matched, no fallback)',
                    $product->get_name(),
                    $zone->get_zone_name(),
                ));
            }
        }
    }
}
