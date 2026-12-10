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
 * The URL of a file of a plugin, from values of the row.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\data_grid\field\attribute;

use moodle_url;

/**
 * The URL of a file of a plugin, from values of the row, such as the image of a badge.
 *
 * Options: component and filearea of the file; contextid_field, itemid_field and filename_field name the fields of
 * the row that hold the context id, item id and file name, or filename gives a fixed name; filepath defaults to /.
 * The field's own value is the item id when itemid_field isn't set. It needs no query: whoever opens the URL is
 * checked by the plugin that serves the file.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pluginfile_url_attribute extends abstract_field_attribute {
    /**
     * The URL of the file, or null when the row has no file.
     *
     * @param mixed $data
     * @param \stdClass $record
     * @return moodle_url|null
     */
    public function transform_data($data, \stdClass $record) {
        $component = (string) $this->get_option('component');
        $filearea = (string) $this->get_option('filearea');
        $contextid = $this->value_of($record, 'contextid_field');
        $itemid = $this->get_option('itemid_field') ? $this->value_of($record, 'itemid_field') : $data;
        $filename = $this->get_option('filename_field') ? $this->value_of($record, 'filename_field')
            : $this->get_option('filename');
        $filepath = $this->get_option('filepath') ?: '/';

        if (
            !preg_match('/^[a-z][a-z0-9_]*$/', $component) || $filearea === ''
            || !is_numeric($contextid) || $filename === null || $filename === ''
        ) {
            return null;
        }
        return moodle_url::make_pluginfile_url(
            (int) $contextid,
            $component,
            $filearea,
            is_numeric($itemid) ? (int) $itemid : null,
            $filepath,
            (string) $filename,
            false
        );
    }

    /**
     * The value of the row's field that an option names.
     *
     * @param \stdClass $record
     * @param string $option
     * @return mixed|null
     */
    private function value_of(\stdClass $record, string $option) {
        $field = $this->get_option($option);
        return $field && property_exists($record, $field) ? $record->$field : null;
    }
}
