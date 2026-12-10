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

/**
 * Runs the queries of a data source with a time limit.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\dash_framework\query_builder;

use block_dash\local\dash_framework\query_builder\exception\query_timeout_exception;
use dml_exception;

/**
 * Runs the queries of a data source with a time limit, so that a slow data source can't hold a database connection.
 *
 * The limit is set for the session of the connection before the query and set back afterwards:
 * statement_timeout on PostgreSQL, max_statement_time on MariaDB and max_execution_time on MySQL. A stopped query
 * leaves a transaction usable: MariaDB and MySQL only fail the statement, and Moodle's PostgreSQL driver rolls back
 * to the savepoint it keeps for each query (MDL-35506). SQL Server has no limit of its own for a session; there the
 * queries run without a limit, as before.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class statement_timeout {
    /**
     * Run a function that queries the database, with the queries limited to a number of seconds.
     *
     * @param int $seconds Seconds a single query may take; 0 for no limit.
     * @param callable $query The function that runs the queries.
     * @return mixed What the function returns.
     * @throws query_timeout_exception When a query took longer.
     */
    public static function run(int $seconds, callable $query) {
        global $DB;

        $variable = $seconds > 0 ? self::get_variable() : null;
        if ($variable === null) {
            return $query();
        }

        [$name, $value] = $variable;
        $previous = $DB->get_field_sql(self::show_sql($name));
        $DB->execute(self::set_sql($name, $value($seconds)));
        try {
            return $query();
        } catch (dml_exception $e) {
            if (self::is_timeout($e)) {
                throw new query_timeout_exception($seconds, $e->getMessage());
            }
            throw $e;
        } finally {
            $DB->execute(self::set_sql($name, $previous));
        }
    }

    /**
     * The session variable that limits a statement on this database, and how it takes seconds.
     *
     * @return array|null The name of the variable and a function that turns seconds into its value, or null.
     */
    private static function get_variable(): ?array {
        global $DB;

        switch ($DB->get_dbfamily()) {
            case 'postgres':
                return ['statement_timeout', fn(int $seconds) => (string) ($seconds * 1000)];
            case 'mysql':
                if (self::is_mariadb()) {
                    return ['max_statement_time', fn(int $seconds) => (string) $seconds];
                }
                return ['max_execution_time', fn(int $seconds) => (string) ($seconds * 1000)];
            default:
                return null;
        }
    }

    /**
     * Whether the MySQL family database is MariaDB, which may also be connected through the mysqli driver.
     *
     * @return bool
     */
    private static function is_mariadb(): bool {
        global $DB;

        if ($DB->get_dbvendor() === 'mariadb') {
            return true;
        }
        $info = $DB->get_server_info();
        return stripos($info['description'] ?? '', 'mariadb') !== false;
    }

    /**
     * SQL that reads the current value of a session variable.
     *
     * @param string $name
     * @return string
     */
    private static function show_sql(string $name): string {
        global $DB;

        return $DB->get_dbfamily() === 'postgres' ? "SHOW $name" : "SELECT @@SESSION.$name";
    }

    /**
     * SQL that sets a session variable. Values are only numbers or what the database returned for the variable.
     *
     * @param string $name
     * @param string $value
     * @return string
     */
    private static function set_sql(string $name, string $value): string {
        global $DB;

        if ($DB->get_dbfamily() === 'postgres') {
            return "SET $name = '" . str_replace("'", "''", $value) . "'";
        }
        return "SET SESSION $name = " . (is_numeric($value) ? $value : 0);
    }

    /**
     * Whether a database error says that the statement took longer than the limit.
     *
     * @param dml_exception $e
     * @return bool
     */
    private static function is_timeout(dml_exception $e): bool {
        $message = strtolower($e->getMessage() . ' ' . ($e->debuginfo ?? ''));
        return str_contains($message, 'statement timeout')
            || str_contains($message, 'max_statement_time')
            || str_contains($message, 'maximum statement execution time exceeded');
    }
}
