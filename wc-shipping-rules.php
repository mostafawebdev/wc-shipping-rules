<?php
/**
 * Plugin Name: Shipping Rules for WooCommerce
 * Plugin URI: https://github.com/mostafawebdev/wc-shipping-rules
 * Description: Charge shipping from an ordered list of rules: weight, zone, category and subtotal conditions with flat, per kg, percentage or free rates.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Author: Mostafa Ahmed
 * Author URI: https://mostafaweb.info
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 * Text Domain: wc-shipping-rules
 * Domain Path: /languages
 * WC requires at least: 8.0
 * WC tested up to: 11.4
 *
 * @package WooShippingRules
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('WCSR_VERSION', '1.0.0');
define('WCSR_FILE', __FILE__);
define('WCSR_PATH', plugin_dir_path(__FILE__));
define('WCSR_URL', plugin_dir_url(__FILE__));

spl_autoload_register(static function (string $class): void {
    if (! str_starts_with($class, 'WooShippingRules\\')) {
        return;
    }

    $relative = substr($class, strlen('WooShippingRules\\'));
    $file = WCSR_PATH . 'includes/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

add_action('before_woocommerce_init', static function (): void {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

add_action('plugins_loaded', static function (): void {
    if (! class_exists('WC_Shipping_Method')) {
        add_action('admin_notices', static function (): void {
            printf(
                '<div class="notice notice-error"><p>%s</p></div>',
                esc_html__('Shipping Rules for WooCommerce needs WooCommerce to be active.', 'wc-shipping-rules'),
            );
        });

        return;
    }

    add_filter('woocommerce_shipping_methods', static function (array $methods): array {
        $methods[\WooShippingRules\ShippingMethod::METHOD_ID] = '\WooShippingRules\ShippingMethod';

        return $methods;
    });

    $admin = new \WooShippingRules\AdminPage();

    add_action('admin_init', ['\WooShippingRules\Settings', 'register']);
    add_action('admin_menu', [$admin, 'register']);
    add_action('admin_enqueue_scripts', [$admin, 'enqueue']);
});
