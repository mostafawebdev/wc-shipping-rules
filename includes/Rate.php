<?php

declare(strict_types=1);

namespace WooShippingRules;

/**
 * The outcome of a matched rule: what the customer is charged and which rule
 * decided it, so the rate label can say why.
 */
final class Rate
{
    public function __construct(
        public readonly string $label,
        public readonly float $cost,
        public readonly string $ruleId,
    ) {
    }
}
