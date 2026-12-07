<?php
/**
 * One rule, as a card. Also used as the template the "Add rule" button clones,
 * with $index = '__INDEX__'.
 *
 * @var array<string, mixed> $rule
 * @var int|string $index
 * @var array<int, string> $zones
 * @var array<int, string> $categories
 */

declare(strict_types=1);

use WooShippingRules\AdminPage;
use WooShippingRules\Rule;

if (! defined('ABSPATH')) {
    exit;
}

$name = 'wc_shipping_rules[' . $index . ']';
$conditions = $rule['conditions'];
$action = $rule['action'];
$selectedZones = array_map('intval', (array) $conditions['zones']);
$selectedCategories = array_map('intval', (array) $conditions['categories']);
$chargeTypes = [
    'flat' => __('Flat amount', 'wc-shipping-rules'),
    'per_kg' => __('Per kg', 'wc-shipping-rules'),
    'percent' => __('Percent of subtotal', 'wc-shipping-rules'),
    'free' => __('Free', 'wc-shipping-rules'),
];
?>
<div class="wcsr-rule" data-index="<?php echo esc_attr((string) $index); ?>">
    <div class="wcsr-rule-head">
        <span class="wcsr-handle dashicons dashicons-menu" title="<?php esc_attr_e('Drag to reorder', 'wc-shipping-rules'); ?>"></span>

        <label class="wcsr-toggle">
            <input type="hidden" name="<?php echo esc_attr($name); ?>[enabled]" value="0">
            <input type="checkbox" name="<?php echo esc_attr($name); ?>[enabled]" value="1" <?php checked($rule['enabled'] === '1'); ?>>
            <span><?php esc_html_e('On', 'wc-shipping-rules'); ?></span>
        </label>

        <input type="hidden" name="<?php echo esc_attr($name); ?>[id]" value="<?php echo esc_attr((string) $rule['id']); ?>">

        <input
            type="text"
            class="wcsr-name"
            name="<?php echo esc_attr($name); ?>[label]"
            value="<?php echo esc_attr((string) $rule['label']); ?>"
            placeholder="<?php esc_attr_e('Rule name, e.g. Free over 500 EGP in Cairo', 'wc-shipping-rules'); ?>"
        >

        <span class="wcsr-badge" data-role="badge"><?php echo esc_html(Rule::fromArray($rule)->actionSummary()); ?></span>

        <button type="button" class="button-link wcsr-remove"><?php esc_html_e('Remove', 'wc-shipping-rules'); ?></button>
    </div>

    <div class="wcsr-rule-body">
        <div class="wcsr-field">
            <label class="wcsr-label"><?php esc_html_e('Zones', 'wc-shipping-rules'); ?></label>
            <details class="wcsr-picker" data-role="picker">
                <summary data-role="summary">
                    <?php echo esc_html(AdminPage::labelList($selectedZones, $zones, __('Any zone', 'wc-shipping-rules'))); ?>
                </summary>
                <div class="wcsr-picker-body">
                    <?php foreach ($zones as $zoneId => $zoneName) : ?>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr($name); ?>[conditions][zones][]" value="<?php echo esc_attr((string) $zoneId); ?>" <?php checked(in_array($zoneId, $selectedZones, true)); ?>>
                            <?php echo esc_html($zoneName); ?>
                        </label>
                    <?php endforeach; ?>
                    <?php if ($zones === []) : ?>
                        <em><?php esc_html_e('No shipping zones yet.', 'wc-shipping-rules'); ?></em>
                    <?php endif; ?>
                </div>
            </details>
        </div>

        <div class="wcsr-field">
            <label class="wcsr-label"><?php esc_html_e('Weight (kg)', 'wc-shipping-rules'); ?></label>
            <div class="wcsr-range">
                <input type="number" step="0.01" min="0" name="<?php echo esc_attr($name); ?>[conditions][weight_min]" value="<?php echo esc_attr((string) $conditions['weight_min']); ?>" placeholder="<?php esc_attr_e('min', 'wc-shipping-rules'); ?>">
                <span><?php esc_html_e('to', 'wc-shipping-rules'); ?></span>
                <input type="number" step="0.01" min="0" name="<?php echo esc_attr($name); ?>[conditions][weight_max]" value="<?php echo esc_attr((string) $conditions['weight_max']); ?>" placeholder="<?php esc_attr_e('max', 'wc-shipping-rules'); ?>">
            </div>
        </div>

        <div class="wcsr-field">
            <label class="wcsr-label"><?php esc_html_e('Subtotal', 'wc-shipping-rules'); ?></label>
            <div class="wcsr-range">
                <input type="number" step="0.01" min="0" name="<?php echo esc_attr($name); ?>[conditions][subtotal_min]" value="<?php echo esc_attr((string) $conditions['subtotal_min']); ?>" placeholder="<?php esc_attr_e('min', 'wc-shipping-rules'); ?>">
                <span><?php esc_html_e('to', 'wc-shipping-rules'); ?></span>
                <input type="number" step="0.01" min="0" name="<?php echo esc_attr($name); ?>[conditions][subtotal_max]" value="<?php echo esc_attr((string) $conditions['subtotal_max']); ?>" placeholder="<?php esc_attr_e('max', 'wc-shipping-rules'); ?>">
            </div>
        </div>

        <div class="wcsr-field">
            <label class="wcsr-label"><?php esc_html_e('Items', 'wc-shipping-rules'); ?></label>
            <div class="wcsr-range">
                <input type="number" step="1" min="0" name="<?php echo esc_attr($name); ?>[conditions][items_min]" value="<?php echo esc_attr((string) $conditions['items_min']); ?>" placeholder="<?php esc_attr_e('min', 'wc-shipping-rules'); ?>">
                <span><?php esc_html_e('to', 'wc-shipping-rules'); ?></span>
                <input type="number" step="1" min="0" name="<?php echo esc_attr($name); ?>[conditions][items_max]" value="<?php echo esc_attr((string) $conditions['items_max']); ?>" placeholder="<?php esc_attr_e('max', 'wc-shipping-rules'); ?>">
            </div>
        </div>

        <div class="wcsr-field">
            <label class="wcsr-label"><?php esc_html_e('Categories', 'wc-shipping-rules'); ?></label>
            <details class="wcsr-picker" data-role="picker">
                <summary data-role="summary">
                    <?php echo esc_html(AdminPage::labelList($selectedCategories, $categories, __('Any category', 'wc-shipping-rules'))); ?>
                </summary>
                <div class="wcsr-picker-body">
                    <?php foreach ($categories as $termId => $termName) : ?>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr($name); ?>[conditions][categories][]" value="<?php echo esc_attr((string) $termId); ?>" <?php checked(in_array($termId, $selectedCategories, true)); ?>>
                            <?php echo esc_html($termName); ?>
                        </label>
                    <?php endforeach; ?>
                    <?php if ($categories === []) : ?>
                        <em><?php esc_html_e('No product categories yet.', 'wc-shipping-rules'); ?></em>
                    <?php endif; ?>
                </div>
            </details>
            <select class="wcsr-mode" name="<?php echo esc_attr($name); ?>[conditions][category_mode]">
                <option value="any" <?php selected($conditions['category_mode'], 'any'); ?>><?php esc_html_e('any of them', 'wc-shipping-rules'); ?></option>
                <option value="all" <?php selected($conditions['category_mode'], 'all'); ?>><?php esc_html_e('all of them', 'wc-shipping-rules'); ?></option>
            </select>
        </div>

        <div class="wcsr-field wcsr-charge">
            <label class="wcsr-label"><?php esc_html_e('Charge', 'wc-shipping-rules'); ?></label>
            <div class="wcsr-range">
                <select data-role="type" name="<?php echo esc_attr($name); ?>[action][type]">
                    <?php foreach ($chargeTypes as $value => $label) : ?>
                        <option value="<?php echo esc_attr($value); ?>" <?php selected($action['type'], $value); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    data-role="amount"
                    name="<?php echo esc_attr($name); ?>[action][amount]"
                    value="<?php echo esc_attr((string) $action['amount']); ?>"
                    placeholder="0"
                >
            </div>
        </div>
    </div>
</div>
