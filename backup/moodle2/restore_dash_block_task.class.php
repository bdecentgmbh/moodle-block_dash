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
 * Restore of a Dash block: its configuration, its background image, and a data source the site lacks.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/blocks/dash/backup/moodle2/restore_dash_stepslib.php');

/**
 * Restore of a Dash block.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_dash_block_task extends restore_block_task {
    /**
     * No settings of its own.
     */
    protected function define_my_settings() {
    }

    /**
     * The data source, when the backup carries it.
     */
    protected function define_my_steps() {
        // Backups from before 3.0 have no dash.xml.
        if (file_exists($this->get_taskbasepath() . '/dash.xml')) {
            $this->add_step(new restore_dash_block_structure_step('dash_structure', 'dash.xml'));
        }
    }

    /**
     * The background image.
     *
     * @return array
     */
    public function get_fileareas() {
        return ['images'];
    }

    /**
     * No attributes of the configuration hold links to decode.
     *
     * @return array
     */
    public function get_configdata_encoded_attributes() {
        return [];
    }

    /**
     * No contents to decode.
     *
     * @return array
     */
    public static function define_decode_contents() {
        return [];
    }

    /**
     * No rules to decode.
     *
     * @return array
     */
    public static function define_decode_rules() {
        return [];
    }
}
