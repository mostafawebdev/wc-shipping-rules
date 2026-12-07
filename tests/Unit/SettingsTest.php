<?php

declare(strict_types=1);

namespace WooShippingRules\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WooShippingRules\Settings;

final class SettingsTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['wcsr_options'] = [];
        $GLOBALS['wcsr_settings_errors'] = [];
        $GLOBALS['wcsr_registered_settings'] = [];
    }

    public function test_it_registers_one_option_with_its_own_sanitiser(): void
    {
        Settings::register();

        $registered = $GLOBALS['wcsr_registered_settings'][Settings::OPTION];

        $this->assertSame(Settings::GROUP, $registered['group']);
        $this->assertSame([Settings::class, 'sanitize'], $registered['sanitize_callback']);
        $this->assertFalse($registered['show_in_rest']);
    }

    public function test_a_valid_rule_is_stored_as_it_was_written(): void
    {
        $clean = Settings::sanitize([$this->row()]);

        $this->assertCount(1, $clean);
        $this->assertSame('Cairo flat rate', $clean[0]['label']);
        $this->assertSame(['3'], array_map('strval', $clean[0]['conditions']['zones']));
        $this->assertSame('60', $clean[0]['action']['amount']);
        $this->assertSame([], $GLOBALS['wcsr_settings_errors']);
    }

    public function test_an_untouched_template_row_is_dropped(): void
    {
        $clean = Settings::sanitize([[
            'id' => 'rule-x',
            'label' => '',
            'enabled' => '0',
            'conditions' => ['weight_min' => '', 'zones' => [], 'categories' => []],
            'action' => ['type' => 'flat', 'amount' => ''],
        ]]);

        $this->assertSame([], $clean);
        $this->assertSame([], $GLOBALS['wcsr_settings_errors'], 'a blank row is not an error, it is just empty');
    }

    public function test_a_rule_with_only_an_amount_is_kept(): void
    {
        $clean = Settings::sanitize([[
            'label' => '',
            'enabled' => '1',
            'conditions' => [],
            'action' => ['type' => 'flat', 'amount' => '25'],
        ]]);

        $this->assertCount(1, $clean);
    }

    public function test_an_unknown_charge_type_is_refused_with_a_reason(): void
    {
        $row = $this->row();
        $row['action']['type'] = 'teleport';

        $this->assertSame([], Settings::sanitize([$row]));
        $this->assertCount(1, $GLOBALS['wcsr_settings_errors']);
        $this->assertStringContainsString('Rule 1 was not saved', $GLOBALS['wcsr_settings_errors'][0][2]);
        $this->assertStringContainsString('not a charge type this plugin knows', $GLOBALS['wcsr_settings_errors'][0][2]);
    }

    public function test_a_reversed_weight_range_is_refused(): void
    {
        $row = $this->row();
        $row['conditions']['weight_min'] = '9';
        $row['conditions']['weight_max'] = '2';

        $this->assertSame([], Settings::sanitize([$row]));
        $this->assertStringContainsString('minimum weight is higher than the maximum', $GLOBALS['wcsr_settings_errors'][0][2]);
    }

    public function test_a_reversed_subtotal_range_is_refused(): void
    {
        $row = $this->row();
        $row['conditions']['subtotal_min'] = '900';
        $row['conditions']['subtotal_max'] = '100';

        $this->assertSame([], Settings::sanitize([$row]));
        $this->assertStringContainsString('minimum subtotal is higher than the maximum', $GLOBALS['wcsr_settings_errors'][0][2]);
    }

    public function test_a_reversed_item_range_is_refused(): void
    {
        $row = $this->row();
        $row['conditions']['items_min'] = '6';
        $row['conditions']['items_max'] = '2';

        $this->assertSame([], Settings::sanitize([$row]));
        $this->assertStringContainsString('minimum item count is higher than the maximum', $GLOBALS['wcsr_settings_errors'][0][2]);
    }

    public function test_good_rules_are_kept_when_a_bad_one_is_between_them(): void
    {
        $bad = $this->row();
        $bad['action']['type'] = 'nonsense';

        $clean = Settings::sanitize([$this->row('First'), $bad, $this->row('Third')]);

        $this->assertSame(['First', 'Third'], array_column($clean, 'label'));
        $this->assertCount(1, $GLOBALS['wcsr_settings_errors']);
    }

    public function test_negative_numbers_become_zero_rather_than_a_credit(): void
    {
        $row = $this->row();
        $row['action']['amount'] = '-40';

        $clean = Settings::sanitize([$row]);

        $this->assertSame('0', $clean[0]['action']['amount']);
    }

    public function test_something_that_is_not_an_array_is_not_stored(): void
    {
        $this->assertSame([], Settings::sanitize('rules go here'));
        $this->assertSame([], Settings::sanitize(null));
    }

    public function test_stored_rules_come_back_in_order(): void
    {
        $GLOBALS['wcsr_options'][Settings::OPTION] = [
            $this->row('First'),
            $this->row('Second'),
        ];

        $stored = Settings::stored();

        $this->assertSame(['First', 'Second'], array_column($stored, 'label'));
    }

    public function test_a_corrupted_option_reads_as_no_rules(): void
    {
        $GLOBALS['wcsr_options'][Settings::OPTION] = 'not an array';

        $this->assertSame([], Settings::stored());
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $label = 'Cairo flat rate'): array
    {
        return [
            'id' => 'rule-1',
            'label' => $label,
            'enabled' => '1',
            'conditions' => [
                'zones' => ['3'],
                'weight_min' => '0',
                'weight_max' => '5',
                'subtotal_min' => '',
                'subtotal_max' => '',
                'items_min' => '',
                'items_max' => '',
                'categories' => ['12'],
                'category_mode' => 'any',
            ],
            'action' => ['type' => 'flat', 'amount' => '60'],
        ];
    }
}
