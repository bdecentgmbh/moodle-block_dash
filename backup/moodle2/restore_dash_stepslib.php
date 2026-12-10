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
 * Restore steps of a Dash block.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_dash\local\data_source\data_source_factory;

/**
 * Create the block's data source when this site lacks it and the backup carries it.
 *
 * Only if the restoring user may create it: a definition can read any table that isn't denied, so a course backup
 * must not let anyone who can restore a course write one. Otherwise the restore says so, and the block shows that
 * its data source is missing.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_dash_block_structure_step extends restore_structure_step {
    /**
     * The element of the backup.
     *
     * @return restore_path_element[]
     */
    protected function define_structure() {
        return [new restore_path_element('dash', '/block/dash')];
    }

    /**
     * Create the data source, if needed and allowed.
     *
     * @param array $data
     */
    public function process_dash($data) {
        $data = (object) $data;
        if (empty($data->datasource) || data_source_factory::exists($data->datasource) || empty($data->portablefactory)) {
            return;
        }
        $portable = ['factory' => $data->portablefactory, 'data' => json_decode((string) $data->portabledata, true)];
        try {
            data_source_factory::import_portable($portable);
        } catch (\moodle_exception $e) {
            $this->log(get_string('restorewarningportable', 'block_dash', (object) [
                'datasource' => s($data->datasource),
                'reason' => $e->getMessage(),
            ]), backup::LOG_WARNING);
        }
    }
}
