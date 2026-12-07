<?php

declare(strict_types=1);

namespace WooShippingRules;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * The shipping method a merchant adds to a zone. It is deliberately thin: turn
 * the package into a CartContext, ask the engine, add the rate. Everything
 * that decides a price lives in the engine, where it can be tested.
 */
final class ShippingMethod extends \WC_Shipping_Method
{
    public const METHOD_ID = 'wc_shipping_rules';

    /**
     * @var string
     */
    public $fallback_cost;

    public function __construct($instance_id = 0)
    {
        $this->id = self::METHOD_ID;
        $this->instance_id = absint($instance_id);
        $this->method_title = __('Shipping rules', 'wc-shipping-rules');
        $this->method_description = __('Charges the first matching rule from WooCommerce > Shipping rules.', 'wc-shipping-rules');
        $this->supports = ['shipping-zones', 'instance-settings', 'instance-settings-modal'];

        $this->init();
    }

    private function init(): void
    {
        $this->init_form_fields();
        $this->init_settings();

        $this->title = (string) $this->get_option('title', __('Shipping', 'wc-shipping-rules'));
        $this->fallback_cost = (string) $this->get_option('fallback_cost', '');

        add_action('woocommerce_update_options_shipping_' . $this->id, [$this, 'process_admin_options']);
    }

    public function init_form_fields(): void
    {
        $this->form_fields = [
            'title' => [
                'title' => __('Label', 'wc-shipping-rules'),
                'type' => 'text',
                'default' => __('Shipping', 'wc-shipping-rules'),
                'description' => __('Used at checkout when no rule matches and a fallback cost is set.', 'wc-shipping-rules'),
            ],
            'fallback_cost' => [
                'title' => __('Fallback cost', 'wc-shipping-rules'),
                'type' => 'text',
                'default' => '',
                'description' => __('Charged when no rule matches. Leave empty to hide this method when nothing matches.', 'wc-shipping-rules'),
                'desc_tip' => true,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $package
     */
    public function calculate_shipping($package = []): void
    {
        $cart = $this->context(is_array($package) ? $package : []);
        $rate = Settings::engine($this->decimals())->evaluate($cart);

        if ($rate === null) {
            if (trim($this->fallback_cost) === '') {
                return;
            }

            $rate = new Rate($this->title, (float) $this->fallback_cost, 'fallback');
        }

        $this->add_rate([
            'id' => $this->get_rate_id() . ':' . $rate->ruleId,
            'label' => $rate->label,
            'cost' => $rate->cost,
            'meta_data' => [
                'rule_id' => $rate->ruleId,
                'zone_id' => $cart->zoneId,
            ],
        ]);
    }

    /**
     * WooCommerce hands the method a package, not a cart, so everything the
     * rules can look at has to come out of it.
     *
     * @param  array<string, mixed>  $package
     */
    public function context(array $package): CartContext
    {
        $items = 0;
        $categories = [];

        foreach ((array) ($package['contents'] ?? []) as $line) {
            $items += (int) ($line['quantity'] ?? 0);
            $product = $line['data'] ?? null;

            if (! is_object($product) || ! method_exists($product, 'get_category_ids')) {
                continue;
            }

            foreach ((array) $product->get_category_ids() as $categoryId) {
                $categories[] = (int) $categoryId;

                // A rule on "Bags" should also cover "Leather bags".
                foreach ((array) get_ancestors((int) $categoryId, 'product_cat', 'taxonomy') as $parentId) {
                    $categories[] = (int) $parentId;
                }
            }
        }

        return new CartContext(
            weight: (float) ($package['contents_weight'] ?? 0),
            subtotal: (float) ($package['contents_cost'] ?? 0),
            itemCount: $items,
            categoryIds: array_values(array_unique($categories)),
            zoneId: $this->zone_id(),
        );
    }

    public function zone_id(): int
    {
        if (! class_exists('\WC_Shipping_Zones')) {
            return 0;
        }

        $zone = \WC_Shipping_Zones::get_zone_by('instance_id', $this->instance_id);

        return $zone instanceof \WC_Shipping_Zone ? (int) $zone->get_id() : 0;
    }

    private function decimals(): int
    {
        return function_exists('wc_get_price_decimals') ? (int) wc_get_price_decimals() : 2;
    }
}
