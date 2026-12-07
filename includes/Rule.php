<?php

declare(strict_types=1);

namespace WooShippingRules;

/**
 * One shipping rule: a set of conditions that must all hold, and the rate to
 * charge when they do.
 *
 * Rules are stored as plain arrays because they come from a form post and go
 * into an option, so this class is the single place that knows what a valid
 * rule looks like.
 */
final class Rule
{
    public const TYPE_FLAT = 'flat';

    public const TYPE_PER_KG = 'per_kg';

    public const TYPE_PERCENT = 'percent';

    public const TYPE_FREE = 'free';

    public const TYPES = [self::TYPE_FLAT, self::TYPE_PER_KG, self::TYPE_PERCENT, self::TYPE_FREE];

    public const CATEGORY_ANY = 'any';

    public const CATEGORY_ALL = 'all';

    public const CATEGORY_MODES = [self::CATEGORY_ANY, self::CATEGORY_ALL];

    /**
     * @param  list<int>  $zones
     * @param  list<int>  $categories
     */
    private function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly bool $enabled,
        public readonly array $zones,
        public readonly ?float $weightMin,
        public readonly ?float $weightMax,
        public readonly ?float $subtotalMin,
        public readonly ?float $subtotalMax,
        public readonly ?int $itemsMin,
        public readonly ?int $itemsMax,
        public readonly array $categories,
        public readonly string $categoryMode,
        public readonly string $type,
        public readonly float $amount,
    ) {
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function fromArray(array $raw, int $index = 0): self
    {
        $conditions = is_array($raw['conditions'] ?? null) ? $raw['conditions'] : [];
        $action = is_array($raw['action'] ?? null) ? $raw['action'] : [];
        $type = is_string($action['type'] ?? null) ? $action['type'] : self::TYPE_FLAT;

        if (! in_array($type, self::TYPES, true)) {
            $type = self::TYPE_FLAT;
        }

        $mode = is_string($conditions['category_mode'] ?? null) ? $conditions['category_mode'] : self::CATEGORY_ANY;

        return new self(
            id: self::text($raw['id'] ?? null) !== '' ? self::text($raw['id'] ?? null) : 'rule-' . ($index + 1),
            label: self::text($raw['label'] ?? null),
            enabled: self::truthy($raw['enabled'] ?? false),
            zones: self::ids($conditions['zones'] ?? []),
            weightMin: self::number($conditions['weight_min'] ?? null),
            weightMax: self::number($conditions['weight_max'] ?? null),
            subtotalMin: self::number($conditions['subtotal_min'] ?? null),
            subtotalMax: self::number($conditions['subtotal_max'] ?? null),
            itemsMin: self::integer($conditions['items_min'] ?? null),
            itemsMax: self::integer($conditions['items_max'] ?? null),
            categories: self::ids($conditions['categories'] ?? []),
            categoryMode: in_array($mode, self::CATEGORY_MODES, true) ? $mode : self::CATEGORY_ANY,
            type: $type,
            amount: self::number($action['amount'] ?? null) ?? 0.0,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'enabled' => $this->enabled ? '1' : '',
            'conditions' => [
                'zones' => $this->zones,
                'weight_min' => self::formatNumber($this->weightMin),
                'weight_max' => self::formatNumber($this->weightMax),
                'subtotal_min' => self::formatNumber($this->subtotalMin),
                'subtotal_max' => self::formatNumber($this->subtotalMax),
                'items_min' => $this->itemsMin === null ? '' : (string) $this->itemsMin,
                'items_max' => $this->itemsMax === null ? '' : (string) $this->itemsMax,
                'categories' => $this->categories,
                'category_mode' => $this->categoryMode,
            ],
            'action' => [
                'type' => $this->type,
                'amount' => self::formatNumber($this->amount) ?? '0',
            ],
        ];
    }

    /**
     * Null when the rule applies, otherwise the first condition that failed,
     * written as a sentence for the rule tester.
     */
    public function explain(CartContext $cart): ?string
    {
        if (! $this->enabled) {
            return 'the rule is switched off';
        }

        if ($this->zones !== [] && ! in_array($cart->zoneId, $this->zones, true)) {
            return 'the cart is not in a zone this rule covers';
        }

        if ($this->weightMin !== null && $cart->weight < $this->weightMin) {
            return sprintf('the weight %s kg is under the %s kg minimum', self::numberText($cart->weight), self::numberText($this->weightMin));
        }

        if ($this->weightMax !== null && $cart->weight > $this->weightMax) {
            return sprintf('the weight %s kg is over the %s kg maximum', self::numberText($cart->weight), self::numberText($this->weightMax));
        }

        if ($this->subtotalMin !== null && $cart->subtotal < $this->subtotalMin) {
            return sprintf('the subtotal %s is under the %s minimum', self::numberText($cart->subtotal), self::numberText($this->subtotalMin));
        }

        if ($this->subtotalMax !== null && $cart->subtotal > $this->subtotalMax) {
            return sprintf('the subtotal %s is over the %s maximum', self::numberText($cart->subtotal), self::numberText($this->subtotalMax));
        }

        if ($this->itemsMin !== null && $cart->itemCount < $this->itemsMin) {
            return sprintf('the cart has %d items, fewer than the %d the rule needs', $cart->itemCount, $this->itemsMin);
        }

        if ($this->itemsMax !== null && $cart->itemCount > $this->itemsMax) {
            return sprintf('the cart has %d items, more than the %d the rule allows', $cart->itemCount, $this->itemsMax);
        }

        if ($this->categories !== []) {
            $present = array_values(array_intersect($this->categories, $cart->categoryIds));

            if ($this->categoryMode === self::CATEGORY_ALL && count($present) !== count($this->categories)) {
                return 'the cart is missing one of the categories the rule requires';
            }

            if ($this->categoryMode === self::CATEGORY_ANY && $present === []) {
                return 'the cart has none of the categories the rule covers';
            }
        }

        return null;
    }

    public function matches(CartContext $cart): bool
    {
        return $this->explain($cart) === null;
    }

    /**
     * A short human summary for the rules table and the readme. The maps turn
     * zone and category ids into the names a merchant recognises.
     *
     * @param  array<int, string>  $zoneNames
     * @param  array<int, string>  $categoryNames
     */
    public function summary(array $zoneNames = [], array $categoryNames = []): string
    {
        $parts = [];

        if ($this->zones !== []) {
            $parts[] = self::names($this->zones, $zoneNames);
        }

        if ($this->weightMin !== null || $this->weightMax !== null) {
            $parts[] = 'weight ' . $this->rangeText($this->weightMin, $this->weightMax) . ' kg';
        }

        if ($this->subtotalMin !== null || $this->subtotalMax !== null) {
            $parts[] = 'subtotal ' . $this->rangeText($this->subtotalMin, $this->subtotalMax);
        }

        if ($this->itemsMin !== null || $this->itemsMax !== null) {
            $parts[] = 'items ' . $this->rangeText(
                $this->itemsMin === null ? null : (float) $this->itemsMin,
                $this->itemsMax === null ? null : (float) $this->itemsMax,
            );
        }

        if ($this->categories !== []) {
            $parts[] = ($this->categoryMode === self::CATEGORY_ALL ? 'all of ' : 'any of ')
                . self::names($this->categories, $categoryNames);
        }

        return $parts === [] ? 'every cart' : implode(', ', $parts);
    }

    /**
     * "Cairo", "Bags, Leather bags", "Bags, Belts +3 more". Falls back to the
     * raw id when no name is known, which is what a unit test without a
     * WordPress install sees.
     *
     * @param  list<int>  $ids
     * @param  array<int, string>  $names
     */
    public static function names(array $ids, array $names = []): string
    {
        $labels = [];

        foreach ($ids as $id) {
            $labels[] = $names[$id] ?? ('#' . $id);
        }

        if (count($labels) > 2) {
            return implode(', ', array_slice($labels, 0, 2)) . sprintf(' +%d more', count($labels) - 2);
        }

        return implode(', ', $labels);
    }

    public function actionSummary(): string
    {
        return match ($this->type) {
            self::TYPE_FREE => 'Free',
            self::TYPE_PER_KG => self::numberText($this->amount) . ' per kg',
            self::TYPE_PERCENT => self::numberText($this->amount) . '% of the subtotal',
            default => self::numberText($this->amount) . ' flat',
        };
    }

    private function rangeText(?float $min, ?float $max): string
    {
        if ($min !== null && $max !== null) {
            return self::numberText($min) . '-' . self::numberText($max);
        }

        if ($min !== null) {
            return 'from ' . self::numberText($min);
        }

        return 'up to ' . self::numberText((float) $max);
    }

    private static function numberText(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') ?: '0';
    }

    /**
     * @param  mixed  $value
     * @return list<int>
     */
    private static function ids($value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $ids = [];

        foreach ($value as $id) {
            if (is_numeric($id) && (int) $id > 0) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  mixed  $value
     */
    private static function number($value): ?float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        return max(0.0, (float) $value);
    }

    /**
     * @param  mixed  $value
     */
    private static function integer($value): ?int
    {
        $number = self::number($value);

        return $number === null ? null : (int) round($number);
    }

    /**
     * @param  mixed  $value
     */
    private static function formatNumber(?float $value): ?string
    {
        return $value === null ? null : self::numberText($value);
    }

    /**
     * @param  mixed  $value
     */
    private static function text($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * @param  mixed  $value
     */
    private static function truthy($value): bool
    {
        return in_array($value, [true, 1, '1', 'yes', 'on'], true);
    }
}
