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

namespace block_dash\local\row_filter;

use coding_exception;

/**
 * Drops the rows of a query that the current user may not see, by rules that SQL can't express.
 *
 * Moodle decides some visibility in PHP: whether an activity is available to a user (get_fast_modinfo), whether a module
 * shows a calendar event. A data source definition names a registered row filter, and the query builder runs the rows
 * of each batch through it before it pages and counts them; see filtered_builder. A row filter may also add fields it
 * computes to the rows it keeps, named in get_computed_fields(), which attributes can read through their field options.
 *
 * Rows come in batches, so a filter should look up what it needs for the whole batch at once, not row by row.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class row_filter {
    /** @var array Options, checked and converted by the registry. */
    private array $options;

    /**
     * A row filter with the options a definition gives, as the registry converted them.
     *
     * @param array $options
     * @throws coding_exception When an option it needs is missing.
     */
    public function __construct(array $options = []) {
        $this->options = $options;
        foreach ($this->get_required_options() as $name) {
            if (!isset($options[$name]) || $options[$name] === '') {
                throw new coding_exception("The option $name is required");
            }
        }
    }

    /**
     * An option, or null when it isn't set.
     *
     * @param string $name
     * @return mixed
     */
    public function get_option(string $name) {
        return $this->options[$name] ?? null;
    }

    /**
     * Options that must be set.
     *
     * @return string[]
     */
    public function get_required_options(): array {
        return [];
    }

    /**
     * The rows the current user may see, with the fields this filter computes added to them.
     *
     * @param \stdClass[] $rows Rows of the query, keyed by their first column, in their order.
     * @return \stdClass[] The rows kept, with their keys, in their order.
     */
    abstract public function filter(array $rows): array;

    /**
     * Names of the fields filter() adds to the rows it keeps.
     *
     * @return string[]
     */
    public static function get_computed_fields(): array {
        return [];
    }

    /**
     * How many rows to give filter() at once.
     *
     * @return int
     */
    public function get_batch_size(): int {
        return 200;
    }

    /**
     * The value of a field of a row that an option of type field names.
     *
     * @param \stdClass $row
     * @param string $option
     * @return mixed Null when the row has no such field.
     */
    protected function get_row_value(\stdClass $row, string $option) {
        $field = (string) $this->get_option($option);
        return $field !== '' && property_exists($row, $field) ? $row->$field : null;
    }
}
