<?php

declare(strict_types=1);

namespace WooShippingRules;

/**
 * Walks the rules in order and returns the first rate that applies.
 *
 * Order is the whole design: a merchant reads the list top to bottom, and the
 * first rule whose conditions all hold is the one that charges the customer.
 * There is no "cheapest wins" or "sum everything", because both are impossible
 * to explain to the person who has to fix a wrong shipping price at 9pm.
 */
final class Engine
{
    /**
     * @param  list<Rule>  $rules
     */
    public function __construct(
        private readonly array $rules,
        private readonly int $decimals = 2,
    ) {
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public static function fromRows(array $rows, int $decimals = 2): self
    {
        $rules = [];

        foreach (array_values($rows) as $index => $row) {
            if (is_array($row)) {
                $rules[] = Rule::fromArray($row, $index);
            }
        }

        return new self($rules, $decimals);
    }

    /**
     * @return list<Rule>
     */
    public function rules(): array
    {
        return $this->rules;
    }

    public function evaluate(CartContext $cart): ?Rate
    {
        foreach ($this->rules as $rule) {
            if (! $rule->matches($cart)) {
                continue;
            }

            return new Rate(
                $rule->label !== '' ? $rule->label : 'Shipping',
                $this->cost($rule, $cart),
                $rule->id,
            );
        }

        return null;
    }

    public function cost(Rule $rule, CartContext $cart): float
    {
        $cost = match ($rule->type) {
            Rule::TYPE_FREE => 0.0,
            Rule::TYPE_PER_KG => $rule->amount * $cart->weight,
            Rule::TYPE_PERCENT => $rule->amount / 100 * $cart->subtotal,
            default => $rule->amount,
        };

        return round(max(0.0, $cost), $this->decimals);
    }

    /**
     * Every rule with its verdict, for the rule tester on the settings screen.
     *
     * @return list<array{rule: Rule, matched: bool, reason: ?string, cost: ?float}>
     */
    public function trace(CartContext $cart): array
    {
        $trace = [];
        $decided = false;

        foreach ($this->rules as $rule) {
            $reason = $rule->explain($cart);
            $matched = $reason === null && ! $decided;

            $trace[] = [
                'rule' => $rule,
                'matched' => $matched,
                'reason' => $reason ?? ($decided ? 'a rule above this one already matched' : null),
                'cost' => $matched ? $this->cost($rule, $cart) : null,
            ];

            $decided = $decided || $matched;
        }

        return $trace;
    }
}
