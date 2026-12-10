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

namespace block_dash\hook;

use block_dash\local\registry\entry;
use block_dash\local\registry\registry;
use core\attribute\label;
use core\attribute\tags;

/**
 * Lets plugins register field attributes, filters and conditions for Dash data sources under a name.
 *
 * Data source definitions name what they use, such as "date" or "badge_image_url". Plugins add their own here,
 * for example format_designer its activity icon. A name that is already taken is not replaced.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[label('Register field attributes, filters and conditions for Dash data sources under a name.')]
#[tags('block_dash')]
final class register_data_components {
    /**
     * Constructor.
     *
     * @param registry $registry The registry being built.
     */
    public function __construct(
        /** @var registry The registry being built. */
        private readonly registry $registry,
    ) {
    }

    /**
     * Register a field attribute.
     *
     * @param string $name
     * @param string $class A subclass of abstract_field_attribute.
     * @param array $options Option names and their types, see registry::OPTION_TYPES.
     * @param bool $internal Whether only data sources in PHP may use it, for options that are PHP values.
     */
    public function add_attribute(string $name, string $class, array $options = [], bool $internal = false): void {
        $this->registry->add(new entry(registry::ATTRIBUTE, $name, $class, $options, $internal));
    }

    /**
     * Register a filter.
     *
     * @param string $name
     * @param string $class A class implementing filter_interface.
     * @param array $options Option names and their types, besides label and operation.
     * @param \Closure|null $factory Creates the filter from name, select and options, if its constructor takes more.
     * @param bool $internal Whether only data sources in PHP may use it.
     */
    public function add_filter(
        string $name,
        string $class,
        array $options = [],
        ?\Closure $factory = null,
        bool $internal = false
    ): void {
        $this->registry->add(new entry(registry::FILTER, $name, $class, $options, $internal, $factory));
    }

    /**
     * Register a table whose fields PHP defines, with the alias the data sources join it under.
     *
     * @param string $name
     * @param string $class A class extending block_dash's table, whose constructor takes no arguments.
     */
    public function add_table(string $name, string $class): void {
        $this->registry->add(new entry(registry::TABLE, $name, $class));
    }

    /**
     * Register a row filter, which drops the rows of a definition's query that the current user may not see.
     *
     * @param string $name
     * @param string $class A subclass of \block_dash\local\row_filter\row_filter.
     * @param array $options Option names and their types, see registry::OPTION_TYPES.
     */
    public function add_row_filter(string $name, string $class, array $options = []): void {
        $this->registry->add(new entry(registry::ROW_FILTER, $name, $class, $options));
    }

    /**
     * Register a condition.
     *
     * @param string $name
     * @param string $class A subclass of condition.
     * @param array $options Option names and their types, besides label.
     * @param \Closure|null $factory Creates the condition from name, select and options, if its constructor takes more.
     * @param bool $internal Whether only data sources in PHP may use it.
     */
    public function add_condition(
        string $name,
        string $class,
        array $options = [],
        ?\Closure $factory = null,
        bool $internal = false
    ): void {
        $this->registry->add(new entry(registry::CONDITION, $name, $class, $options, $internal, $factory));
    }
}
