<?php

declare(strict_types=1);

namespace WooShippingRules;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * WooCommerce > Shipping rules: the rule builder, and a tester that runs a
 * made-up cart through the same engine the checkout uses.
 */
final class AdminPage
{
    public function register(): void
    {
        add_submenu_page(
            'woocommerce',
            __('Shipping rules', 'wc-shipping-rules'),
            __('Shipping rules', 'wc-shipping-rules'),
            'manage_woocommerce',
            Settings::PAGE,
            [$this, 'render'],
        );
    }

    public function enqueue(string $hook): void
    {
        if (! str_contains($hook, Settings::PAGE)) {
            return;
        }

        wp_enqueue_style(
            'wc-shipping-rules-admin',
            WCSR_URL . 'assets/admin.css',
            [],
            WCSR_VERSION,
        );

        wp_enqueue_script(
            'wc-shipping-rules-admin',
            WCSR_URL . 'assets/admin.js',
            ['jquery', 'jquery-ui-sortable'],
            WCSR_VERSION,
            true,
        );
    }

    public function render(): void
    {
        if (! current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You are not allowed to manage shipping rules.', 'wc-shipping-rules'));
        }

        $rules = [];

        foreach (Settings::stored() as $index => $row) {
            $rules[] = Rule::fromArray($row, (int) $index)->toArray();
        }

        $zones = self::zones();
        $categories = self::categories();
        $tester = $this->testerResult();

        require __DIR__ . '/views/rules-page.php';
    }

    /**
     * Shipping zones, minus the "rest of the world" pseudo zone: a rule with no
     * zone selected already covers it.
     *
     * @return array<int, string>
     */
    public static function zones(): array
    {
        if (! class_exists('\WC_Shipping_Zones')) {
            return [];
        }

        $zones = [];

        foreach (\WC_Shipping_Zones::get_zones() as $zone) {
            $zones[(int) $zone['zone_id']] = (string) $zone['zone_name'];
        }

        return $zones;
    }

    /**
     * A comma separated list of names for a set of ids, or the empty text.
     *
     * @param  list<int>  $ids
     * @param  array<int, string>  $names
     */
    public static function labelList(array $ids, array $names, string $empty): string
    {
        return $ids === [] ? $empty : Rule::names($ids, $names);
    }

    /**
     * Category ids and names, indented by depth, for the picker in the builder.
     *
     * @return array<int, string> term id => indented name
     */
    public static function categories(): array
    {
        $options = [];
        self::walk(self::termsByParent(), 0, 0, $options);

        return $options;
    }

    /**
     * The same categories without the indent markers, for sentences such as
     * "any of Bags, Leather bags".
     *
     * @return array<int, string>
     */
    public static function categoryNames(): array
    {
        $names = [];

        foreach (self::termsByParent() as $terms) {
            foreach ($terms as $term) {
                $names[(int) $term->term_id] = (string) $term->name;
            }
        }

        return $names;
    }

    /**
     * @return array<int, array<int, object>>
     */
    private static function termsByParent(): array
    {
        $byParent = [];

        if (! function_exists('get_terms')) {
            return $byParent;
        }

        $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);

        if (! is_array($terms)) {
            return $byParent;
        }

        foreach ($terms as $term) {
            $byParent[(int) $term->parent][] = $term;
        }

        return $byParent;
    }

    /**
     * @param  array<int, array<int, object>>  $byParent
     * @param  array<int, string>  $options
     */
    private static function walk(array $byParent, int $parent, int $depth, array &$options): void
    {
        foreach ($byParent[$parent] ?? [] as $term) {
            $options[(int) $term->term_id] = str_repeat('— ', $depth) . $term->name;
            self::walk($byParent, (int) $term->term_id, $depth + 1, $options);
        }
    }

    /**
     * The tester form is a plain GET: it reads, it never writes.
     *
     * @return array<string, mixed>|null
     */
    private function testerResult(): ?array
    {
        if (! isset($_GET['wcsr_test'], $_GET['wcsr_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_GET['wcsr_nonce'])), 'wcsr_test')) {
            return null;
        }

        $cart = new CartContext(
            weight: (float) ($_GET['weight'] ?? 0),
            subtotal: (float) ($_GET['subtotal'] ?? 0),
            itemCount: (int) ($_GET['items'] ?? 0),
            categoryIds: array_map('intval', (array) ($_GET['categories'] ?? [])),
            zoneId: (int) ($_GET['zone'] ?? 0),
        );

        $engine = Settings::engine(2);

        return [
            'cart' => $cart,
            'rate' => $engine->evaluate($cart),
            'trace' => $engine->trace($cart),
        ];
    }
}
