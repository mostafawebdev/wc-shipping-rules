<?php

declare(strict_types=1);

namespace WooShippingRules\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WooShippingRules\CartContext;
use WooShippingRules\Engine;

final class EngineTest extends TestCase
{
    public function test_the_first_matching_rule_wins(): void
    {
        $engine = Engine::fromRows([
            $this->rule('Free in Cairo', ['zones' => ['3']], 'free', '0'),
            $this->rule('Flat 50', [], 'flat', '50'),
            $this->rule('Flat 10', [], 'flat', '10'),
        ]);

        $rate = $engine->evaluate($this->cart());

        $this->assertNotNull($rate);
        $this->assertSame('Free in Cairo', $rate->label);
        $this->assertSame(0.0, $rate->cost);
        $this->assertSame('rule-1', $rate->ruleId);
    }

    public function test_order_is_the_only_thing_that_decides_between_two_matches(): void
    {
        $cheap = $this->rule('Cheap', [], 'flat', '10');
        $dear = $this->rule('Dear', [], 'flat', '90');

        $this->assertSame(10.0, Engine::fromRows([$cheap, $dear])->evaluate($this->cart())->cost);
        $this->assertSame(90.0, Engine::fromRows([$dear, $cheap])->evaluate($this->cart())->cost);
    }

    public function test_switched_off_rules_are_skipped(): void
    {
        $off = $this->rule('Off', [], 'free', '0');
        $off['enabled'] = '';

        $rate = Engine::fromRows([$off, $this->rule('On', [], 'flat', '30')])->evaluate($this->cart());

        $this->assertSame('On', $rate->label);
    }

    public function test_no_match_returns_nothing(): void
    {
        $engine = Engine::fromRows([
            $this->rule('Only in zone 9', ['zones' => ['9']], 'flat', '50'),
        ]);

        $this->assertNull($engine->evaluate($this->cart()));
    }

    public function test_per_kg_multiplies_by_the_weight(): void
    {
        $engine = Engine::fromRows([$this->rule('Per kg', [], 'per_kg', '12.5')]);

        $this->assertSame(31.25, $engine->evaluate($this->cart(weight: 2.5))->cost);
    }

    public function test_percent_takes_a_share_of_the_subtotal(): void
    {
        $engine = Engine::fromRows([$this->rule('Ten percent', [], 'percent', '10')]);

        $this->assertSame(45.0, $engine->evaluate($this->cart(subtotal: 450))->cost);
    }

    public function test_costs_are_rounded_to_the_currency(): void
    {
        $engine = Engine::fromRows([$this->rule('Per kg', [], 'per_kg', '3.333')]);

        $this->assertSame(8.33, $engine->evaluate($this->cart(weight: 2.5))->cost);
        $this->assertSame(8.0, (new Engine($engine->rules(), 0))->evaluate($this->cart(weight: 2.5))->cost);
    }

    public function test_a_percentage_of_nothing_is_nothing(): void
    {
        $engine = Engine::fromRows([$this->rule('Ten percent', [], 'percent', '10')]);

        $this->assertSame(0.0, $engine->evaluate($this->cart(subtotal: 0))->cost);
    }

    public function test_the_trace_explains_every_rule_and_marks_one_winner(): void
    {
        $engine = Engine::fromRows([
            $this->rule('Too heavy', ['weight_max' => '1'], 'flat', '50'),
            $this->rule('Winner', ['weight_max' => '5'], 'flat', '50'),
            $this->rule('Also fine', [], 'flat', '50'),
        ]);

        $trace = $engine->trace($this->cart(weight: 2.5));

        $this->assertCount(3, $trace);
        $this->assertFalse($trace[0]['matched']);
        $this->assertSame('the weight 2.5 kg is over the 1 kg maximum', $trace[0]['reason']);
        $this->assertTrue($trace[1]['matched']);
        $this->assertSame(50.0, $trace[1]['cost']);
        $this->assertFalse($trace[2]['matched']);
        $this->assertSame('a rule above this one already matched', $trace[2]['reason']);
    }

    public function test_the_trace_when_nothing_matches_has_no_winner(): void
    {
        $trace = Engine::fromRows([
            $this->rule('Zone 9', ['zones' => ['9']], 'flat', '50'),
            $this->rule('Zone 8', ['zones' => ['8']], 'flat', '50'),
        ])->trace($this->cart());

        $this->assertSame([false, false], array_column($trace, 'matched'));
        $this->assertNull($trace[0]['cost']);
    }

    public function test_rows_that_are_not_arrays_are_ignored(): void
    {
        $engine = Engine::fromRows(['nonsense', 42, $this->rule('Real', [], 'flat', '5')]);

        $this->assertCount(1, $engine->rules());
        $this->assertSame(5.0, $engine->evaluate($this->cart())->cost);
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

    private function cart(float $weight = 1.5, float $subtotal = 450.0): CartContext
    {
        return new CartContext(weight: $weight, subtotal: $subtotal, itemCount: 2, categoryIds: [12], zoneId: 3);
    }
}
