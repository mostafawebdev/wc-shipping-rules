<?php
/**
 * The rules screen.
 *
 * @var array<int, array<string, mixed>> $rules
 * @var array<int, string> $zones
 * @var array<int, string> $categories
 * @var array<string, mixed>|null $tester
 */

declare(strict_types=1);

use WooShippingRules\AdminPage;
use WooShippingRules\Rule;
use WooShippingRules\Settings;

if (! defined('ABSPATH')) {
    exit;
}

$money = static function (float $amount): string {
    $symbol = function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '';

    return trim(number_format($amount, 2) . ' ' . $symbol);
};
?>
<div class="wrap wcsr-wrap">
    <h1><?php esc_html_e('Shipping rules', 'wc-shipping-rules'); ?></h1>

    <p class="wcsr-lede">
        <?php esc_html_e('Rules are checked from top to bottom, and the first one whose conditions all hold sets the shipping price. Drag a rule by its handle to change the order.', 'wc-shipping-rules'); ?>
        <?php esc_html_e('Add the "Shipping rules" method to a zone under WooCommerce > Settings > Shipping to use them at checkout.', 'wc-shipping-rules'); ?>
    </p>

    <form method="post" action="<?php echo esc_url(admin_url('options.php')); ?>" class="wcsr-form">
        <?php settings_fields(Settings::GROUP); ?>

        <div class="wcsr-rules" id="wcsr-rules">
            <?php if ($rules === []) : ?>
                <p class="wcsr-empty" id="wcsr-empty">
                    <?php esc_html_e('No rules yet. Every cart will fall back to the method\'s fallback cost, if it has one.', 'wc-shipping-rules'); ?>
                </p>
            <?php endif; ?>

            <?php foreach ($rules as $index => $rule) : ?>
                <?php require __DIR__ . '/rule-card.php'; ?>
            <?php endforeach; ?>
        </div>

        <p class="wcsr-actions">
            <button type="button" class="button" id="wcsr-add"><?php esc_html_e('Add rule', 'wc-shipping-rules'); ?></button>
            <?php submit_button(__('Save rules', 'wc-shipping-rules'), 'primary', 'submit', false); ?>
        </p>
    </form>

    <template id="wcsr-template">
        <?php
        $index = '__INDEX__';
        $rule = Rule::fromArray([], 0)->toArray();
        $rule['id'] = '__ID__';
        require __DIR__ . '/rule-card.php';
        ?>
    </template>

    <hr class="wcsr-divider">

    <h2><?php esc_html_e('Rule tester', 'wc-shipping-rules'); ?></h2>
    <p class="wcsr-lede">
        <?php esc_html_e('Runs a made-up cart through the saved rules and shows which one wins. It reads the saved rules, not the ones in the form above.', 'wc-shipping-rules'); ?>
    </p>

    <form method="get" class="wcsr-tester">
        <input type="hidden" name="page" value="<?php echo esc_attr(Settings::PAGE); ?>">
        <input type="hidden" name="wcsr_test" value="1">
        <?php wp_nonce_field('wcsr_test', 'wcsr_nonce'); ?>

        <div class="wcsr-tester-grid">
            <label>
                <span><?php esc_html_e('Weight (kg)', 'wc-shipping-rules'); ?></span>
                <input type="number" step="0.01" min="0" name="weight" value="<?php echo esc_attr((string) ($tester['cart']->weight ?? 1.5)); ?>">
            </label>
            <label>
                <span><?php esc_html_e('Subtotal', 'wc-shipping-rules'); ?></span>
                <input type="number" step="0.01" min="0" name="subtotal" value="<?php echo esc_attr((string) ($tester['cart']->subtotal ?? 450)); ?>">
            </label>
            <label>
                <span><?php esc_html_e('Items', 'wc-shipping-rules'); ?></span>
                <input type="number" step="1" min="0" name="items" value="<?php echo esc_attr((string) ($tester['cart']->itemCount ?? 2)); ?>">
            </label>
            <label>
                <span><?php esc_html_e('Zone', 'wc-shipping-rules'); ?></span>
                <select name="zone">
                    <option value="0"><?php esc_html_e('Rest of the world', 'wc-shipping-rules'); ?></option>
                    <?php foreach ($zones as $zoneId => $zoneName) : ?>
                        <option value="<?php echo esc_attr((string) $zoneId); ?>" <?php selected((int) ($tester['cart']->zoneId ?? 0), $zoneId); ?>>
                            <?php echo esc_html($zoneName); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span><?php esc_html_e('Category', 'wc-shipping-rules'); ?></span>
                <select name="categories[]">
                    <option value="0"><?php esc_html_e('None', 'wc-shipping-rules'); ?></option>
                    <?php foreach ($categories as $termId => $termName) : ?>
                        <option value="<?php echo esc_attr((string) $termId); ?>" <?php selected(in_array($termId, (array) ($tester['cart']->categoryIds ?? []), true)); ?>>
                            <?php echo esc_html($termName); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php submit_button(__('Test', 'wc-shipping-rules'), 'secondary', 'wcsr-run', false); ?>
        </div>
    </form>

    <?php if ($tester !== null) : ?>
        <div class="wcsr-tester-result">
            <p class="wcsr-verdict">
                <?php if ($tester['rate'] !== null) : ?>
                    <?php
                    printf(
                        /* translators: 1: rule label, 2: formatted cost */
                        esc_html__('Rule "%1$s" applies: shipping is %2$s.', 'wc-shipping-rules'),
                        esc_html($tester['rate']->label),
                        esc_html($money($tester['rate']->cost)),
                    );
                    ?>
                <?php else : ?>
                    <?php esc_html_e('No rule matches. The method would charge its fallback cost, or not appear at all.', 'wc-shipping-rules'); ?>
                <?php endif; ?>
            </p>

            <table class="widefat striped wcsr-trace">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Rule', 'wc-shipping-rules'); ?></th>
                        <th><?php esc_html_e('Conditions', 'wc-shipping-rules'); ?></th>
                        <th><?php esc_html_e('Charge', 'wc-shipping-rules'); ?></th>
                        <th><?php esc_html_e('Result', 'wc-shipping-rules'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tester['trace'] as $step) : ?>
                        <tr class="<?php echo $step['matched'] ? 'wcsr-match' : ''; ?>">
                            <td><strong><?php echo esc_html($step['rule']->label !== '' ? $step['rule']->label : __('(no name)', 'wc-shipping-rules')); ?></strong></td>
                            <td><?php echo esc_html($step['rule']->summary($zones, AdminPage::categoryNames())); ?></td>
                            <td><?php echo esc_html($step['rule']->actionSummary()); ?></td>
                            <td>
                                <?php if ($step['matched']) : ?>
                                    <span class="wcsr-yes"><?php echo esc_html(sprintf(__('matches, %s', 'wc-shipping-rules'), $money((float) $step['cost']))); ?></span>
                                <?php else : ?>
                                    <span class="wcsr-no"><?php echo esc_html((string) $step['reason']); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
