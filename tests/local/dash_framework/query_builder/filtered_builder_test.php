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

namespace block_dash\local\dash_framework\query_builder;

use block_dash\local\row_filter\row_filter;

/**
 * Tests paging and counting the rows a row filter keeps.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\local\dash_framework\query_builder\filtered_builder
 * @covers     \block_dash\local\row_filter\row_filter
 */
final class filtered_builder_test extends \advanced_testcase {
    /**
     * A row filter that keeps the courses with an even number, in batches of 3, and counts the rows it was given.
     *
     * @return row_filter
     */
    private static function even_filter(): row_filter {
        return new class (['number_field' => 'number']) extends row_filter {
            /** @var int Rows given to filter(). */
            public int $seen = 0;

            /**
             * Keep the even ones.
             *
             * @param array $rows
             * @return array
             */
            public function filter(array $rows): array {
                $this->seen += count($rows);
                $kept = array_filter($rows, fn($row) => $this->get_row_value($row, 'number_field') % 2 == 0);
                foreach ($kept as $row) {
                    $row->rf_half = $row->number / 2;
                }
                return $kept;
            }

            /**
             * Small batches, to read several.
             *
             * @return int
             */
            public function get_batch_size(): int {
                return 3;
            }
        };
    }

    /**
     * The query of 10 courses numbered 1 to 10, in their order.
     *
     * @param row_filter $filter
     * @param \ArrayObject|null $scans
     * @param int $maxscan
     * @param int $maxkeep
     * @return filtered_builder
     */
    private static function builder(
        row_filter $filter,
        ?\ArrayObject $scans = null,
        int $maxscan = 0,
        int $maxkeep = 0
    ): filtered_builder {
        $builder = new filtered_builder($filter, $scans, $maxscan, $maxkeep);
        $builder->select('c.id', 'c_id')
            ->select('c.idnumber', 'number')
            ->from('course', 'c')
            ->where_raw('c.id <> :siteid', ['siteid' => SITEID])
            ->orderby('c.id', 'ASC');
        return $builder;
    }

    /**
     * Create the courses.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        for ($i = 1; $i <= 10; $i++) {
            $this->getDataGenerator()->create_course(['idnumber' => (string) $i]);
        }
    }

    /**
     * Pages are slices of the rows kept, and the count is the number of rows kept.
     */
    public function test_pages_and_count(): void {
        $filter = self::even_filter();
        $numbers = fn(array $rows) => array_map('intval', array_column($rows, 'number'));

        $this->assertSame([2, 4], $numbers(self::builder($filter)->limitfrom(0)->limitnum(2)->query()));
        $this->assertSame([6, 8], $numbers(self::builder($filter)->limitfrom(2)->limitnum(2)->query()));
        $this->assertSame([10], $numbers(self::builder($filter)->limitfrom(4)->limitnum(2)->query()));
        $this->assertSame([], self::builder($filter)->limitfrom(6)->limitnum(2)->query());
        $this->assertSame([2, 4, 6, 8, 10], $numbers(self::builder($filter)->query()));
        $this->assertSame(5, self::builder($filter)->count(false));

        // Rows keep their keys, and get the fields the filter computes.
        $rows = self::builder($filter)->limitnum(1)->query();
        $row = reset($rows);
        $this->assertEquals($row->c_id, key($rows));
        $this->assertEquals(1, $row->rf_half);
    }

    /**
     * Builders of a data source share what they read: a page reads only until it is full, the count goes on from there,
     * and a later page reads nothing again.
     */
    public function test_shared_scans(): void {
        $filter = self::even_filter();
        $scans = new \ArrayObject();

        $this->assertCount(2, self::builder($filter, $scans)->limitfrom(0)->limitnum(2)->query());
        // Two kept rows, 2 and 4, need 4 rows, read in batches of 3.
        $this->assertSame(6, $filter->seen);
        $this->assertSame(5, self::builder($filter, $scans)->count(false));
        $this->assertSame(10, $filter->seen);
        $this->assertCount(1, self::builder($filter, $scans)->limitfrom(4)->limitnum(2)->query());
        $this->assertSame(10, $filter->seen);

        // Another query is another scan.
        $other = self::builder($filter, $scans)->where_raw('c.idnumber <> :ten', ['ten' => '10']);
        $this->assertSame(4, $other->count(false));
        $this->assertSame(19, $filter->seen);
    }

    /**
     * Reading stops at the most rows that may be read, which the count then says, and at the most rows kept.
     */
    public function test_limits(): void {
        $filter = self::even_filter();

        // Of the first 5 rows, 2 and 4 are kept.
        $builder = self::builder($filter, null, 5);
        $this->assertSame(2, $builder->count(false));
        $this->assertTrue($builder->is_truncated());
        $this->assertCount(2, self::builder($filter, null, 5)->query());

        $builder = self::builder($filter, null, 10);
        $this->assertSame(5, $builder->count(false));
        $this->assertFalse($builder->is_truncated());

        // At most 3 rows kept, of which a page shows what is left.
        $this->assertSame(3, self::builder($filter, null, 0, 3)->count(false));
        $this->assertCount(1, self::builder($filter, null, 0, 3)->limitfrom(2)->limitnum(2)->query());
    }

    /**
     * Options the row filter needs must be given.
     */
    public function test_required_options(): void {
        $this->expectException(\coding_exception::class);
        new class ([]) extends row_filter {
            /**
             * Needs an option.
             *
             * @return string[]
             */
            public function get_required_options(): array {
                return ['cmid_field'];
            }

            /**
             * Keep all.
             *
             * @param array $rows
             * @return array
             */
            public function filter(array $rows): array {
                return $rows;
            }
        };
    }
}
