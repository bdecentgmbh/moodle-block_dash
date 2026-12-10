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
 * Backup steps of a Dash block.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * The block's data source, when a plugin created it on this site, such as a definition written here.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_dash_block_structure_step extends backup_block_structure_step {
    /**
     * The data source as another site needs it, or nothing.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        global $DB;

        $configdata = $DB->get_field('block_instances', 'configdata', ['id' => $this->task->get_blockid()]);
        $config = $configdata ? unserialize_object(base64_decode($configdata)) : null;
        $identifier = is_object($config) ? (string) ($config->data_source_idnumber ?? '') : '';
        $portable = $identifier !== '' ? \block_dash\local\data_source\data_source_factory::export_portable($identifier) : null;

        $dash = new backup_nested_element('dash', ['id'], ['datasource', 'portablefactory', 'portabledata']);
        $dash->set_source_array([(object) [
            'id' => $this->task->get_blockid(),
            'datasource' => $identifier,
            'portablefactory' => $portable['factory'] ?? '',
            'portabledata' => $portable ? json_encode($portable['data']) : '',
        ]]);

        return $this->prepare_block_structure($dash);
    }
}
