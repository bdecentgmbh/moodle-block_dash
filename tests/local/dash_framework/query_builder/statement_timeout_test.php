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

use block_dash\local\dash_framework\query_builder\exception\query_timeout_exception;

/**
 * Tests that the queries of a data source can be limited in time.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\local\dash_framework\query_builder\statement_timeout
 * @covers     \block_dash\local\dash_framework\query_builder\builder
 */
final class statement_timeout_test extends \advanced_testcase {
    /**
     * SQL that waits for a number of seconds on this database, or null where the limit isn't supported.
     *
     * MySQL ends SLEEP() early without an error when the limit is reached, so only MariaDB and PostgreSQL are tested.
     *
     * @param int $seconds
     * @return string|null
     */
    private function sleep_sql(int $seconds): ?string {
        global $DB;

        if ($DB->get_dbfamily() === 'postgres') {
            return "SELECT 1 AS id, pg_sleep($seconds) AS slept";
        }
        if ($DB->get_dbfamily() === 'mysql' && stripos($DB->get_server_info()['description'] ?? '', 'mariadb') !== false) {
            return "SELECT 1 AS id, SLEEP($seconds) AS slept";
        }
        return null;
    }

    /**
     * The current value of the session variable that limits statements, as text.
     *
     * @return string
     */
    private function current_limit(): string {
        global $DB;

        if ($DB->get_dbfamily() === 'postgres') {
            return (string) $DB->get_field_sql('SHOW statement_timeout');
        }
        return (string) $DB->get_field_sql('SELECT @@SESSION.max_statement_time');
    }

    /**
     * A query that takes longer than the limit is stopped, and the limit of the session is set back.
     */
    public function test_slow_query_is_stopped(): void {
        global $DB;

        $this->resetAfterTest();
        if (!$sql = $this->sleep_sql(5)) {
            $this->markTestSkipped('Statement limits are only tested on PostgreSQL and MariaDB.');
        }
        $before = $this->current_limit();

        $start = microtime(true);
        try {
            statement_timeout::run(1, fn() => $DB->get_records_sql($sql));
            $this->fail('The query was not stopped.');
        } catch (query_timeout_exception $e) {
            $this->assertStringContainsString('1 seconds', $e->getMessage());
        }
        $this->assertLessThan(4, microtime(true) - $start);
        $this->assertSame($before, $this->current_limit());

        // The connection still works without the limit.
        $this->assertCount(1, $DB->get_records_sql($this->sleep_sql(2)));
    }

    /**
     * A query within the limit returns its rows, and no limit leaves the query alone.
     */
    public function test_fast_query_runs(): void {
        global $DB;

        $this->resetAfterTest();
        if (!$sql = $this->sleep_sql(0)) {
            $this->markTestSkipped('Statement limits are only tested on PostgreSQL and MariaDB.');
        }
        $before = $this->current_limit();
        $this->assertCount(1, statement_timeout::run(5, fn() => $DB->get_records_sql($sql)));
        $this->assertCount(1, statement_timeout::run(0, fn() => $DB->get_records_sql($sql)));
        $this->assertSame($before, $this->current_limit());
    }

    /**
     * Within a transaction a stopped query leaves the transaction usable, and its earlier changes stay.
     */
    public function test_transaction_stays_usable(): void {
        global $DB;

        if (!$sql = $this->sleep_sql(5)) {
            $this->markTestSkipped('Statement limits are only tested on PostgreSQL and MariaDB.');
        }
        $this->resetAfterTest();
        $before = $this->current_limit();
        $transaction = $DB->start_delegated_transaction();
        $DB->set_field('course', 'fullname', 'Changed in the transaction', ['id' => SITEID]);
        try {
            statement_timeout::run(1, fn() => $DB->get_records_sql($sql));
            $this->fail('The query was not stopped.');
        } catch (query_timeout_exception $e) {
            $this->assertStringContainsString('1 seconds', $e->getMessage());
        }
        $this->assertSame('Changed in the transaction', $DB->get_field('course', 'fullname', ['id' => SITEID]));
        $this->assertSame($before, $this->current_limit());
        $this->assertCount(1, statement_timeout::run(5, fn() => $DB->get_records_sql($this->sleep_sql(0))));
        $transaction->allow_commit();
    }

    /**
     * Errors other than the limit are passed on as they are.
     */
    public function test_other_errors_are_passed_on(): void {
        global $DB;

        $this->resetAfterTest();
        if (!$this->sleep_sql(0)) {
            $this->markTestSkipped('Statement limits are only tested on PostgreSQL and MariaDB.');
        }
        $before = $this->current_limit();
        try {
            statement_timeout::run(5, fn() => $DB->get_records_sql('SELECT nosuchcolumn FROM {course}'));
            $this->fail('No error.');
        } catch (\dml_exception $e) {
            $this->assertNotInstanceOf(query_timeout_exception::class, $e);
        }
        $this->assertSame($before, $this->current_limit());
    }

    /**
     * The builder runs its queries and counts with its limit.
     */
    public function test_builder_uses_timeout(): void {
        $this->resetAfterTest();
        $this->getDataGenerator()->create_course();

        $builder = (new builder())->select('c.id', 'c_id')->from('course', 'c');
        $this->assertSame(0, $builder->get_timeout());
        $builder->set_timeout(-3);
        $this->assertSame(0, $builder->get_timeout());
        $builder->set_timeout(10);
        $this->assertSame(10, $builder->get_timeout());
        $this->assertCount(2, $builder->query());
        $this->assertEquals(2, $builder->count(false));
    }
}
