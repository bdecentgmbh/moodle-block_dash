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

namespace block_dash\form;

use block_dash\local\data_source\users_data_source;

/**
 * Tests the table that downloads the data of a block.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\form\block_dash_download_table
 */
final class block_dash_download_table_test extends \advanced_testcase {
    /**
     * A download has no more rows than the block shows at most.
     */
    public function test_row_limit(): void {
        $this->resetAfterTest();
        for ($i = 0; $i < 5; $i++) {
            $this->getDataGenerator()->create_user();
        }
        $source = new users_data_source(\context_system::instance());
        $source->set_preferences(['maxlimit' => 3]);
        $source->before_data();
        $source->get_query()->limitfrom(0)->limitnum((int) $source->get_max_limit());

        $table = new block_dash_download_table('dash_downloadtable_test');
        $table->set_datasource($source);
        [$sql, $params] = $source->get_query()->get_sql_and_params();
        $table->set_data($sql, $params);
        $table->query_db(0);
        $this->assertCount(3, $table->rawdata);

        $source->get_query()->limitnum(0);
        $table->query_db(0);
        $this->assertGreaterThanOrEqual(5, count($table->rawdata));
    }
}
