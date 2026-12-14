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

namespace block_dash\local;

/**
 * Lets other plugins restrict records that Dash reads outside the query of a data source.
 *
 * A forced condition restricts the rows of a data source. The options of filters and the suggestions of the contacts
 * widget come from queries of their own, which ask here for the same restriction.
 *
 * Plugins implement the callback PLUGIN_dash_restrict_records(string $table, string $idcolumn): array in their lib.php.
 * It returns an SQL condition and its named parameters, or an empty string and an empty array for no restriction.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class record_scope {
    /**
     * Get the condition to append to a WHERE clause.
     *
     * @param string $table Table the ids belong to: user, course or course_categories.
     * @param string $idcolumn SQL of the column that holds the ids, for example u.id or ti.itemid.
     * @return array SQL that is empty or starts with AND, and its named parameters.
     */
    public static function get_sql(string $table, string $idcolumn): array {
        $sql = '';
        $params = [];
        foreach (get_plugins_with_function('dash_restrict_records') as $plugins) {
            foreach ($plugins as $function) {
                [$pluginsql, $pluginparams] = $function($table, $idcolumn);
                if ($pluginsql !== '') {
                    $sql .= " AND ($pluginsql)";
                    $params += $pluginparams;
                }
            }
        }
        return [$sql, $params];
    }
}
