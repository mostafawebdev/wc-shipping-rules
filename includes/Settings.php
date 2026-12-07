<?php

declare(strict_types=1);

namespace WooShippingRules;

/**
 * The rules option: one list of rules for the whole store, saved through the
 * WordPress settings API so nonces, capabilities and the redirect are core's
 * job rather than ours.
 */
final class Settings
{
    public const OPTION = 'wc_shipping_rules';

    public const GROUP = 'wc_shipping_rules_group';

    public const PAGE = 'wc-shipping-rules';

    public static function register(): void
    {
        register_setting(self::GROUP, self::OPTION, [
            'type' => 'array',
            'default' => [],
            'show_in_rest' => false,
            'sanitize_callback' => [self::class, 'sanitize'],
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function stored(): array
    {
        $value = get_option(self::OPTION, []);

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, 'is_array'));
    }

    public static function engine(int $decimals = 2): Engine
    {
        return Engine::fromRows(self::stored(), $decimals);
    }

    /**
     * Runs on save. A rule that cannot be read back exactly as it was written
     * is not stored at all: a silently changed shipping price is worse than a
     * missing one, because nobody notices it.
     *
     * @param  mixed  $input
     * @return array<int, array<string, mixed>>
     */
    public static function sanitize($input): array
    {
        if (! is_array($input)) {
            return [];
        }

        $clean = [];

        foreach (array_values($input) as $index => $row) {
            if (! is_array($row) || self::isBlank($row)) {
                continue;
            }

            $position = $index + 1;
            $type = is_array($row['action'] ?? null) ? ($row['action']['type'] ?? '') : '';

            if (! is_string($type) || ! in_array($type, Rule::TYPES, true)) {
                self::reject($position, sprintf('"%s" is not a charge type this plugin knows', is_scalar($type) ? (string) $type : ''));

                continue;
            }

            $rule = Rule::fromArray($row, $index);

            if ($rule->weightMin !== null && $rule->weightMax !== null && $rule->weightMin > $rule->weightMax) {
                self::reject($position, 'the minimum weight is higher than the maximum');

                continue;
            }

            if ($rule->subtotalMin !== null && $rule->subtotalMax !== null && $rule->subtotalMin > $rule->subtotalMax) {
                self::reject($position, 'the minimum subtotal is higher than the maximum');

                continue;
            }

            if ($rule->itemsMin !== null && $rule->itemsMax !== null && $rule->itemsMin > $rule->itemsMax) {
                self::reject($position, 'the minimum item count is higher than the maximum');

                continue;
            }

            $clean[] = $rule->toArray();
        }

        return $clean;
    }

    /**
     * An untouched "add rule" row: no name, no conditions, no amount. Saving it
     * would create a rule that charges every cart zero, which is exactly the
     * accident the blank check is here to prevent.
     *
     * @param  array<string, mixed>  $row
     */
    private static function isBlank(array $row): bool
    {
        $label = trim((string) ($row['label'] ?? ''));
        $action = is_array($row['action'] ?? null) ? $row['action'] : [];
        $amount = trim((string) ($action['amount'] ?? ''));
        $conditions = is_array($row['conditions'] ?? null) ? $row['conditions'] : [];

        if ($label !== '' || $amount !== '') {
            return false;
        }

        foreach (['zones', 'categories'] as $key) {
            if (! empty($conditions[$key])) {
                return false;
            }
        }

        foreach (['weight_min', 'weight_max', 'subtotal_min', 'subtotal_max', 'items_min', 'items_max'] as $key) {
            if (isset($conditions[$key]) && $conditions[$key] !== '') {
                return false;
            }
        }

        return true;
    }

    private static function reject(int $position, string $reason): void
    {
        add_settings_error(
            self::OPTION,
            'wcsr-rule-' . $position,
            sprintf(
                /* translators: 1: rule number, 2: reason the rule was not saved */
                __('Rule %1$d was not saved: %2$s.', 'wc-shipping-rules'),
                $position,
                $reason,
            ),
        );
    }
}
