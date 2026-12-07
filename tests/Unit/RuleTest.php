<?php

declare(strict_types=1);

namespace WooShippingRules\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WooShippingRules\CartContext;
use WooShippingRules\Rule;

final class RuleTest extends TestCase
{
    public function test_a_rule_with_no_conditions_covers_every_cart(): void
    {
        $rule = $this->rule();

        $this->assertTrue($rule->matches($this->cart()));
        $this->assertSame('every cart', $rule->summary());
    }

    public function test_an_empty_row_gets_safe_defaults(): void
    {
        $rule = Rule::fromArray([]);

        $this->assertSame('rule-1', $rule->id);
        $this->assertFalse($rule->enabled);
        $this->assertSame([], $rule->zones);
        $this->assertSame([], $rule->categories);
        $this->assertSame(Rule::CATEGORY_ANY, $rule->categoryMode);
        $this->assertSame(Rule::TYPE_FLAT, $rule->type);
        $this->assertSame(0.0, $rule->amount);
    }

    public function test_it_survives_a_round_trip_through_its_own_array_form(): void
    {
        $rule = $this->rule([
            'label' => 'Heavy parcels',
            'conditions' => [
                'zones' => ['3', '4'],
                'weight_min' => '5',
                'weight_max' => '20',
                'subtotal_min' => '',
                'subtotal_max' => '2000',
                'items_min' => '1',
                'items_max' => '',
                'categories' => ['12'],
                'category_mode' => 'all',
            ],
            'action' => ['type' => 'per_kg', 'amount' => '12.5'],
        ]);

        $copy = Rule::fromArray($rule->toArray());

        $this->assertSame($rule->toArray(), $copy->toArray());
        $this->assertSame([3, 4], $copy->zones);
        $this->assertSame(5.0, $copy->weightMin);
        $this->assertSame(12.5, $copy->amount);
    }

    public function test_the_weight_maximum_includes_the_boundary(): void
    {
        $rule = $this->rule(['conditions' => ['weight_min' => '1', 'weight_max' => '2']]);

        $this->assertTrue($rule->matches($this->cart(weight: 2.0)));
        $this->assertTrue($rule->matches($this->cart(weight: 1.0)));
        $this->assertFalse($rule->matches($this->cart(weight: 0.9)));
        $this->assertFalse($rule->matches($this->cart(weight: 2.1)));
    }

    public function test_it_checks_the_subtotal_and_the_item_count(): void
    {
        $rule = $this->rule(['conditions' => ['subtotal_min' => '500', 'subtotal_max' => '1000', 'items_min' => '2', 'items_max' => '5']]);

        $this->assertTrue($rule->matches($this->cart(subtotal: 750, items: 3)));
        $this->assertFalse($rule->matches($this->cart(subtotal: 499, items: 3)));
        $this->assertFalse($rule->matches($this->cart(subtotal: 1001, items: 3)));
        $this->assertFalse($rule->matches($this->cart(subtotal: 750, items: 1)));
        $this->assertFalse($rule->matches($this->cart(subtotal: 750, items: 6)));
    }

    public function test_a_zone_condition_only_lets_that_zone_through(): void
    {
        $rule = $this->rule(['conditions' => ['zones' => ['3']]]);

        $this->assertTrue($rule->matches($this->cart(zoneId: 3)));
        $this->assertFalse($rule->matches($this->cart(zoneId: 5)));
    }

    public function test_any_of_means_at_least_one_category(): void
    {
        $rule = $this->rule(['conditions' => ['categories' => ['12', '13'], 'category_mode' => 'any']]);

        $this->assertTrue($rule->matches($this->cart(categories: [13, 40])));
        $this->assertFalse($rule->matches($this->cart(categories: [40])));
    }

    public function test_all_of_means_every_category(): void
    {
        $rule = $this->rule(['conditions' => ['categories' => ['12', '13'], 'category_mode' => 'all']]);

        $this->assertTrue($rule->matches($this->cart(categories: [12, 13, 40])));
        $this->assertFalse($rule->matches($this->cart(categories: [12])));
    }

    public function test_a_disabled_rule_matches_nothing(): void
    {
        $rule = $this->rule(['enabled' => '']);

        $this->assertFalse($rule->matches($this->cart()));
        $this->assertSame('the rule is switched off', $rule->explain($this->cart()));
    }

    public function test_it_says_which_condition_failed(): void
    {
        $weight = $this->rule(['conditions' => ['weight_max' => '2']]);
        $zone = $this->rule(['conditions' => ['zones' => ['9']]]);
        $category = $this->rule(['conditions' => ['categories' => ['77']]]);

        $this->assertSame('the weight 3.5 kg is over the 2 kg maximum', $weight->explain($this->cart(weight: 3.5)));
        $this->assertSame('the cart is not in a zone this rule covers', $zone->explain($this->cart(zoneId: 3)));
        $this->assertSame('the cart has none of the categories the rule covers', $category->explain($this->cart(categories: [1])));
    }

    public function test_the_summary_reads_like_a_sentence(): void
    {
        $rule = $this->rule([
            'conditions' => [
                'zones' => ['3', '4'],
                'weight_min' => '0',
                'weight_max' => '2',
                'categories' => ['12'],
            ],
        ]);

        $this->assertSame(
            'Cairo, Alexandria, weight 0-2 kg, any of Bags',
            $rule->summary([3 => 'Cairo', 4 => 'Alexandria'], [12 => 'Bags']),
        );
    }

    public function test_the_summary_falls_back_to_ids_when_it_has_no_names(): void
    {
        $rule = $this->rule([
            'conditions' => ['zones' => ['3', '4'], 'categories' => ['12']],
        ]);

        $this->assertSame('#3, #4, any of #12', $rule->summary());
    }

    public function test_a_long_zone_list_is_shortened(): void
    {
        $rule = $this->rule(['conditions' => ['zones' => ['3', '4', '5', '6']]]);

        $this->assertSame(
            'Cairo, Alexandria +2 more',
            $rule->summary([3 => 'Cairo', 4 => 'Alexandria', 5 => 'Giza', 6 => 'Tanta']),
        );
    }

    public function test_it_describes_the_charge(): void
    {
        $this->assertSame('50 flat', $this->rule()->actionSummary());
        $this->assertSame('12.5 per kg', $this->rule(['action' => ['type' => 'per_kg', 'amount' => '12.5']])->actionSummary());
        $this->assertSame('10% of the subtotal', $this->rule(['action' => ['type' => 'percent', 'amount' => '10']])->actionSummary());
        $this->assertSame('Free', $this->rule(['action' => ['type' => 'free', 'amount' => '']])->actionSummary());
    }

    public function test_an_unknown_charge_type_falls_back_to_flat_rather_than_breaking(): void
    {
        $rule = $this->rule(['action' => ['type' => 'teleport', 'amount' => '20']]);

        $this->assertSame(Rule::TYPE_FLAT, $rule->type);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function rule(array $overrides = []): Rule
    {
        return Rule::fromArray($overrides + [
            'label' => 'Test rule',
            'enabled' => '1',
            'conditions' => [],
            'action' => ['type' => 'flat', 'amount' => '50'],
        ]);
    }

    /**
     * @param  list<int>  $categories
     */
    private function cart(
        float $weight = 1.5,
        float $subtotal = 450.0,
        int $items = 2,
        array $categories = [12],
        int $zoneId = 3,
    ): CartContext {
        return new CartContext($weight, $subtotal, $items, $categories, $zoneId);
    }
}
