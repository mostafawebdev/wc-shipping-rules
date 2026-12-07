<?php

declare(strict_types=1);

namespace WooShippingRules\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WooShippingRules\CartContext;
use WooShippingRules\Settings;
use WooShippingRules\ShippingMethod;

/**
 * A product stand-in: the method only ever asks for its category ids.
 */
final class StubProduct
{
    /**
     * @param  list<int>  $categoryIds
     */
    public function __construct(private readonly array $categoryIds)
    {
    }

    /**
     * @return list<int>
     */
    public function get_category_ids(): array
    {
        return $this->categoryIds;
    }
}

final class ShippingMethodTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['wcsr_options'] = [];
        $GLOBALS['wcsr_method_settings'] = [];
        $GLOBALS['wcsr_ancestors'] = [];
        $GLOBALS['wcsr_instance_zones'] = [];
        $GLOBALS['wcsr_decimals'] = 2;
    }

    public function test_it_turns_a_package_into_a_cart_context(): void
    {
        $GLOBALS['wcsr_ancestors'] = [12 => [10]];
        $GLOBALS['wcsr_instance_zones'] = [7 => 3];

        $method = new ShippingMethod(7);
        $cart = $method->context($this->package());

        $this->assertSame(2.5, $cart->weight);
        $this->assertSame(300.0, $cart->subtotal);
        $this->assertSame(3, $cart->itemCount);
        $this->assertSame([12, 10], $cart->categoryIds);
        $this->assertSame(3, $cart->zoneId);
    }

    public function test_a_package_without_a_product_does_not_break_the_context(): void
    {
        $cart = (new ShippingMethod(0))->context([
            'contents' => [['quantity' => 1]],
            'contents_weight' => 1,
            'contents_cost' => 10,
        ]);

        $this->assertSame(1, $cart->itemCount);
        $this->assertSame([], $cart->categoryIds);
    }

    public function test_it_adds_the_rate_the_matching_rule_asks_for(): void
    {
        $GLOBALS['wcsr_options'][Settings::OPTION] = [$this->rule('Cairo express', ['zones' => ['3']], 'flat', '60')];
        $GLOBALS['wcsr_instance_zones'] = [7 => 3];

        $method = new ShippingMethod(7);
        $method->calculate_shipping($this->package());

        $this->assertCount(1, $method->rates);
        $this->assertSame('Cairo express', $method->rates[0]['label']);
        $this->assertSame(60.0, $method->rates[0]['cost']);
        $this->assertStringEndsWith(':rule-1', $method->rates[0]['id']);
        $this->assertSame('rule-1', $method->rates[0]['meta_data']['rule_id']);
    }

    public function test_a_free_rule_costs_nothing(): void
    {
        $GLOBALS['wcsr_options'][Settings::OPTION] = [$this->rule('Free', [], 'free', '0')];

        $method = new ShippingMethod(1);
        $method->calculate_shipping($this->package());

        $this->assertSame(0.0, $method->rates[0]['cost']);
    }

    public function test_without_a_match_and_without_a_fallback_it_offers_no_rate(): void
    {
        $GLOBALS['wcsr_options'][Settings::OPTION] = [$this->rule('Alexandria only', ['zones' => ['4']], 'flat', '60')];
        $GLOBALS['wcsr_instance_zones'] = [7 => 3];

        $method = new ShippingMethod(7);
        $method->calculate_shipping($this->package());

        $this->assertSame([], $method->rates);
    }

    public function test_without_a_match_it_charges_the_fallback(): void
    {
        $GLOBALS['wcsr_options'][Settings::OPTION] = [];
        $GLOBALS['wcsr_method_settings'] = ['title' => 'Delivery', 'fallback_cost' => '35'];

        $method = new ShippingMethod(7);
        $method->calculate_shipping($this->package());

        $this->assertCount(1, $method->rates);
        $this->assertSame('Delivery', $method->rates[0]['label']);
        $this->assertSame(35.0, $method->rates[0]['cost']);
        $this->assertSame('fallback', $method->rates[0]['meta_data']['rule_id']);
    }

    public function test_the_method_declares_the_settings_it_needs(): void
    {
        $method = new ShippingMethod(2);

        $this->assertSame('wc_shipping_rules', $method->id);
        $this->assertSame(2, $method->instance_id);
        $this->assertArrayHasKey('title', $method->form_fields);
        $this->assertArrayHasKey('fallback_cost', $method->form_fields);
    }

    /**
     * @return array<string, mixed>
     */
    private function package(): array
    {
        return [
            'contents' => [
                ['quantity' => 2, 'data' => new StubProduct([12])],
                ['quantity' => 1, 'data' => new StubProduct([12])],
            ],
            'contents_weight' => 2.5,
            'contents_cost' => 300,
        ];
    }

    /**
     * @param  array<string, mixed>  $conditions
     * @return array<string, mixed>
     */
    private function rule(string $label, array $conditions, string $type, string $amount): array
    {
        return [
            'label' => $label,
            'enabled' => '1',
            'conditions' => $conditions,
            'action' => ['type' => $type, 'amount' => $amount],
        ];
    }
}
