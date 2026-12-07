<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * The rules are the only thing this plugin owns; orders and their shipping
 * lines stay untouched, because they are the store's records, not ours.
 *
 * @package WooShippingRules
 */

declare(strict_types=1);

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('wc_shipping_rules');
