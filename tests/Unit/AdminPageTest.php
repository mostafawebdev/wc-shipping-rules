<?php

declare(strict_types=1);

namespace WooShippingRules\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WooShippingRules\AdminPage;

final class AdminPageTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['wcsr_zones'] = [];
        $GLOBALS['wcsr_terms'] = [];
    }

    public function test_it_lists_the_zones_by_id(): void
    {
        $GLOBALS['wcsr_zones'] = [
            ['zone_id' => 3, 'zone_name' => 'Cairo'],
            ['zone_id' => 4, 'zone_name' => 'Alexandria'],
        ];

        $this->assertSame([3 => 'Cairo', 4 => 'Alexandria'], AdminPage::zones());
    }

    public function test_categories_are_listed_parent_first_and_indented(): void
    {
        $GLOBALS['wcsr_terms'] = [
            (object) ['term_id' => 10, 'parent' => 0, 'name' => 'Bags'],
            (object) ['term_id' => 11, 'parent' => 10, 'name' => 'Leather bags'],
            (object) ['term_id' => 12, 'parent' => 0, 'name' => 'Belts'],
        ];

        $this->assertSame(
            [10 => 'Bags', 11 => '— Leather bags', 12 => 'Belts'],
            AdminPage::categories(),
        );
    }

    public function test_a_three_level_tree_keeps_its_order(): void
    {
        $GLOBALS['wcsr_terms'] = [
            (object) ['term_id' => 1, 'parent' => 0, 'name' => 'Workshop'],
            (object) ['term_id' => 2, 'parent' => 1, 'name' => 'Tools'],
            (object) ['term_id' => 3, 'parent' => 2, 'name' => 'Saws'],
        ];

        $this->assertSame(
            [1 => 'Workshop', 2 => '— Tools', 3 => '— — Saws'],
            AdminPage::categories(),
        );
    }

    public function test_a_label_list_names_what_is_selected(): void
    {
        $names = [3 => 'Cairo', 4 => 'Alexandria'];

        $this->assertSame('Cairo, Alexandria', AdminPage::labelList([3, 4], $names, 'Any zone'));
        $this->assertSame('Any zone', AdminPage::labelList([], $names, 'Any zone'));
        $this->assertSame('Cairo, #9', AdminPage::labelList([3, 9], $names, 'Any zone'));
    }

    public function test_no_categories_is_an_empty_list_not_an_error(): void
    {
        $this->assertSame([], AdminPage::categories());
    }
}
