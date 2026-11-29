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
 * Text of the database shown as Moodle formats it: in its format, with its files and filters.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\data_grid\field\attribute;

/**
 * Text of the database shown as Moodle formats it, such as the description of a category or course.
 *
 * Options: format_field names the field of the row that holds the text's format (FORMAT_MOODLE when missing).
 * contextlevel (coursecat, course, module, user or system) and context_field, the field that holds the instance id,
 * give the context whose filters apply and whose files the text links to. component, filearea and itemid_field
 * name those files, as the text's plugin stores them.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class formatted_text_attribute extends abstract_field_attribute {
    /** Context levels by the name an option gives them. */
    private const LEVELS = [
        'system' => CONTEXT_SYSTEM,
        'coursecat' => CONTEXT_COURSECAT,
        'course' => CONTEXT_COURSE,
        'module' => CONTEXT_MODULE,
        'user' => CONTEXT_USER,
    ];

    /**
     * The formatted text.
     *
     * @param mixed $data The text.
     * @param \stdClass $record
     * @return string
     */
    public function transform_data($data, \stdClass $record) {
        if ($data === null || $data === '') {
            return '';
        }
        $format = $this->value_of($record, 'format_field') ?? FORMAT_MOODLE;
        $context = $this->get_context($record);
        $text = (string) $data;
        $component = (string) $this->get_option('component');
        $filearea = (string) $this->get_option('filearea');
        if ($component !== '' && $filearea !== '') {
            $itemid = $this->value_of($record, 'itemid_field');
            $text = file_rewrite_pluginfile_urls(
                $text,
                'pluginfile.php',
                $context->id,
                $component,
                $filearea,
                is_numeric($itemid) ? (int) $itemid : null
            );
        }
        return format_text($text, (int) $format, ['context' => $context, 'overflowdiv' => true]);
    }

    /**
     * The text is HTML.
     *
     * @return bool
     */
    public function returns_html(): bool {
        return true;
    }

    /**
     * The context of the text: the one the options name, else the system context.
     *
     * @param \stdClass $record
     * @return \context
     */
    private function get_context(\stdClass $record): \context {
        $level = self::LEVELS[(string) $this->get_option('contextlevel')] ?? CONTEXT_SYSTEM;
        $instanceid = $this->value_of($record, 'context_field');
        if ($level !== CONTEXT_SYSTEM && is_numeric($instanceid)) {
            $class = \context_helper::get_class_for_level($level);
            $context = $class::instance((int) $instanceid, IGNORE_MISSING);
            if ($context) {
                return $context;
            }
        }
        return \context_system::instance();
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
