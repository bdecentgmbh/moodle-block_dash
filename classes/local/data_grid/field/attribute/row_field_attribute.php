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

namespace block_dash\local\data_grid\field\attribute;

/**
 * The value of another field of the row, such as one a row filter computes, for the attributes that follow.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class row_field_attribute extends abstract_field_attribute {
    /**
     * The value of the field the option field names, or the value itself when the row has no such field.
     *
     * @param mixed $data
     * @param \stdClass $record
     * @return mixed
     */
    public function transform_data($data, \stdClass $record) {
        $field = (string) $this->get_option('field');
        return $field !== '' && property_exists($record, $field) ? $record->$field : $data;
    }
}
