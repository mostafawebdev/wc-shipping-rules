<?php

declare(strict_types=1);

namespace WooShippingRules;

/**
 * What the engine needs to know about a cart. It is a plain value object so the
 * matching rules can be tested without WordPress or WooCommerce anywhere near.
 */
final class CartContext
{
    /**
     * @param  list<int>  $categoryIds  Every product category in the cart, parents included.
     */
    public function __construct(
        public readonly float $weight = 0.0,
        public readonly float $subtotal = 0.0,
        public readonly int $itemCount = 0,
        public readonly array $categoryIds = [],
        public readonly int $zoneId = 0,
    ) {
    }
}
