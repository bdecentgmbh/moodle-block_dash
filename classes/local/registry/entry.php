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
 * A field attribute, filter or condition, registered under a name.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\registry;

/**
 * A field attribute, filter or condition, registered under a name.
 *
 * Its options say what a data source definition may set. Each option has a type, see registry::OPTION_TYPES.
 * An internal entry takes PHP values, such as callbacks or objects, and can only be used by data sources in PHP.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class entry {
    /**
     * Constructor.
     *
     * @param string $kind One of registry::KINDS.
     * @param string $name Name in lower case letters, digits and underscores.
     * @param string $class Class that the entry creates.
     * @param array $options Option names and their types.
     * @param bool $internal Whether only PHP may use it.
     * @param \Closure|null $factory Creates a filter or condition from its name, select and options, when its
     *      constructor takes more than name, select and label.
     */
    public function __construct(
        /** @var string One of registry::KINDS. */
        public readonly string $kind,
        /** @var string Name in lower case letters, digits and underscores. */
        public readonly string $name,
        /** @var string Class that the entry creates. */
        public readonly string $class,
        /** @var array Option names and their types. */
        public readonly array $options = [],
        /** @var bool Whether only PHP may use it. */
        public readonly bool $internal = false,
        /** @var \Closure|null Creates a filter or condition from its name, select and options. */
        public readonly ?\Closure $factory = null,
    ) {
    }

    /**
     * The plugin that the class belongs to, from its namespace.
     *
     * @return string
     */
    public function get_component(): string {
        return explode('\\', ltrim($this->class, '\\'))[0];
    }
}
