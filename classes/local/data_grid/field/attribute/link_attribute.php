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
 * Transforms data to URL.
 *
 * @package    block_dash
 * @copyright  2019 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\data_grid\field\attribute;

use block_dash\local\data_source\abstract_data_source;

/**
 * The field's value, a web or relative URL, linked with the label option or the field that label_field names as its
 * text; customurl gives the URL instead, with {placeholders} for fields of the row.
 *
 * @package block_dash
 */
class link_attribute extends abstract_field_attribute {
    /**
     * After records are relieved from database each field has a chance to transform the data.
     * Example: Convert unix timestamp into a human readable date format
     *
     * @param mixed $data Raw data associated with this field definition.
     * @param \stdClass $record Full record from database.
     * @return mixed
     */
    public function transform_data($data, \stdClass $record) {

        if ($data) {
            if ($label = $this->get_option('label')) {
                return $this->link($this->link_url($data), $this->format_text_content($label));
            }

            if (($url = $this->get_option('customurl')) && ($labelfield = $this->get_option('label_field'))) {
                $url = $this->link_url($this->update_placeholders($record, urldecode($url)));
                return $this->link($url, format_string((string) $record->$labelfield, true));
            }

            if ($labelfield = $this->get_option('label_field')) {
                return $this->link($this->link_url($data), format_string((string) $record->$labelfield, true));
            }

            // Without a label the data stays as it is, but it is output unchanged like the links.
            return $this->format_text_content($data);
        }

        return $data;
    }

    /**
     * Builds the link, or only its text when the URL is neither a web address nor relative.
     *
     * @param \moodle_url|string|null $url
     * @param string $text Escaped link text.
     * @return string
     */
    protected function link($url, string $text): string {
        return $url ? \html_writer::link($url, $text) : $text;
    }

    /**
     * This attribute builds HTML markup and escapes the values it contains.
     *
     * @return bool
     */
    public function returns_html(): bool {
        return true;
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
            $this->set_option('customurl', new \moodle_url($customvalue));
        }
    }
}
