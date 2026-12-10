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
 * Data source with sensitive data, for porter tests.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash;

/**
 * A data source with sensitive data, which the current user may configure for one course but not for all.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class porter_sensitive_data_source extends \block_dash\local\data_source\users_data_source {
    /** @var bool Whether the current user may configure it at all. */
    public static $allowed = true;

    /**
     * Others' data.
     *
     * @return bool
     */
    public function has_sensitive_data(): bool {
        return true;
    }

    /**
     * Allowed in a course, not for all courses.
     *
     * @param \context|null $scopecontext
     * @return bool
     */
    public function can_configure(?\context $scopecontext = null): bool {
        return self::$allowed && !($scopecontext && $scopecontext->contextlevel == CONTEXT_SYSTEM);
    }
}
