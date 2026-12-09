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

namespace block_dash\external;

use block_dash\local\chooser;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Web service starring or unstarring an item of the feature chooser for the current user.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class chooser_star extends gallery_base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'blockid' => new external_value(PARAM_INT, 'Id of the Dash block the chooser is open for'),
            'shortname' => new external_value(PARAM_RAW_TRIMMED, 'Shortname of the item'),
            'starred' => new external_value(PARAM_BOOL, 'Whether the item is starred now'),
        ]);
    }

    /**
     * Star or unstar an item the user may put into the block.
     *
     * @param int $blockid
     * @param string $shortname
     * @param bool $starred
     * @return array
     */
    public static function execute(int $blockid, string $shortname, bool $starred): array {
        ['blockid' => $blockid, 'shortname' => $shortname, 'starred' => $starred] = self::validate_parameters(
            self::execute_parameters(),
            ['blockid' => $blockid, 'shortname' => $shortname, 'starred' => $starred]
        );
        [, $parentcontext] = self::get_editable_block($blockid);
        self::get_usable_item($shortname, $parentcontext);

        chooser::set_starred($shortname, $starred);
        return ['starred' => $starred];
    }

    /**
     * Returned structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'starred' => new external_value(PARAM_BOOL, 'Whether the item is starred now'),
        ]);
    }
}
