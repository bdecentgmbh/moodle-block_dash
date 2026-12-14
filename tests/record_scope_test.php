<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace block_dash;

use block_dash\local\record_scope;

/**
 * Unit tests for the restriction of records that Dash reads outside the query of a data source.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \block_dash\local\record_scope
 */
final class record_scope_test extends \advanced_testcase {
    /**
     * Without a plugin that restricts records, all are offered.
     */
    public function test_no_restriction(): void {
        $this->resetAfterTest();
        $this->getDataGenerator()->create_user(['city' => 'Hamburg']);
        $this->getDataGenerator()->create_user(['city' => 'Lisbon']);

        $this->assertSame(['', []], record_scope::get_sql('user', 'u.id'));

        $filter = new \block_dash\local\data_grid\filter\user_field_filter('u_city', 'u.city', 'city');
        $filter->init();
        $this->assertTrue($filter->is_valid_value('Hamburg'));
        $this->assertTrue($filter->is_valid_value('Lisbon'));
    }
}
