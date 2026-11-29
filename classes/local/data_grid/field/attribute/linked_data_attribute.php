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
 * Transforms unix timestamp data to readable date.
 *
 * @package    block_dash
 * @copyright  2019 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\data_grid\field\attribute;

/**
 * The field's value linked to the url option; its params whose values name a field of the row take that field's
 * value, the others the field's own value.
 *
 * @package block_dash
 */
class linked_data_attribute extends abstract_field_attribute {
    /**
     * After records are relieved from database each field has a chance to transform the data.
     * Example: Convert unix timestamp into a human readable date format
     *
     * @param mixed $data Raw data associated with this field definition.
     * @param \stdClass $record Full record from database.
     * @return mixed
     */
    public function transform_data($data, \stdClass $record) {
        if ($url = $this->get_option('url')) {
            $url = clone $url;

            foreach ($url->params() as $key => $value) {
                if (isset($record->$value)) {
                    $url->param($key, $record->$value);
                } else {
                    $url->param($key, $data);
                }
            }

            $data = \html_writer::link($url, $this->format_text_content($data));
        }

        return $data;
    }

    /**
     * With a URL this attribute builds HTML markup and escapes the value it contains.
     *
     * @return bool
     */
    public function returns_html(): bool {
        return (bool) $this->get_option('url');
    }

    /**
     * Need custom value for transform data, which table uses the attribute dynamically.
     *
     * @return bool
     */
    public function is_needs_construct_data() {
        return true;
    }

    /**
     * Does the attribute support direct sql field name to construct the data without receiving the data to transform.
     *
     * @return bool
     */
    public function supports_direct_field() {
        return true;
    }

    /**
     * Set the options before transform the data. this will usefull for dynamic field setup.
     *
     * @param string $field
     * @param string $customvalue
     *
     * @return void
     */
    public function set_transform_field($field, $customvalue = null) {
        $this->set_option('label_field', $field);

        if ($customvalue !== null) {
            $this->set_option('url', new \moodle_url($customvalue));
        }
    }
}
