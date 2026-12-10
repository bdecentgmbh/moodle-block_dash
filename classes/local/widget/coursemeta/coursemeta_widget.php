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
 * Course details widget: chosen fields of the course of the page.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\widget\coursemeta;

use block_dash\local\widget\glance_widget;
use core_course\customfield\course_handler;
use moodle_url;

/**
 * Course details widget: chosen fields of the course of the page.
 *
 * The fields are core fields of the course, its custom course fields, and the people with a role in it. Custom fields
 * follow their visibility setting, and empty fields are left out.
 *
 * @package    block_dash
 */
class coursemeta_widget extends glance_widget {
    /** Display as a list with labels, for the block drawer. */
    public const DISPLAY_LIST = 'list';

    /** Display as a row of chips, for a strip above the course content. */
    public const DISPLAY_CHIPS = 'chips';

    /** Core fields of the course that can be shown. */
    public const CORE_FIELDS = ['fullname', 'shortname', 'idnumber', 'category', 'startdate', 'enddate'];

    /** Fields shown when none are chosen. */
    public const DEFAULT_FIELDS = ['shortname', 'category', 'startdate', 'customfields'];

    /**
     * Short name of the widget.
     *
     * @return string
     */
    public static function get_shortname(): string {
        return 'coursemeta';
    }

    /**
     * Layout of the widget.
     *
     * @return coursemeta_layout
     */
    public function layout() {
        return new coursemeta_layout($this);
    }

    /**
     * Fields that can be chosen, in the order they're shown.
     *
     * @return array Of identifier => name
     */
    public static function get_field_options(): array {
        $options = [];
        foreach (self::CORE_FIELDS as $field) {
            $options[$field] = get_string('widget:coursemeta:field:' . $field, 'block_dash');
        }
        $options['customfields'] = get_string('widget:coursemeta:field:customfields', 'block_dash');
        foreach (course_handler::create()->get_fields() as $field) {
            $options['customfield_' . $field->get('shortname')] = get_string(
                'widget:coursemeta:field:customfield',
                'block_dash',
                $field->get_formatted_name()
            );
        }
        $courseroles = get_roles_for_contextlevels(CONTEXT_COURSE);
        foreach (role_fix_names(get_all_roles()) as $role) {
            if (in_array($role->id, $courseroles)) {
                $options['role_' . $role->id] = get_string('widget:coursemeta:field:role', 'block_dash', $role->localname);
            }
        }
        return $options;
    }

    /**
     * Settings of the widget: the fields, how they're shown, and whether with labels.
     *
     * @param \MoodleQuickForm $mform
     */
    protected function add_settings(\MoodleQuickForm $mform): void {
        $mform->addElement(
            'autocomplete',
            'config_preferences[fields]',
            get_string('widget:coursemeta:fields', 'block_dash'),
            self::get_field_options(),
            ['multiple' => true]
        );
        $mform->setDefault('config_preferences[fields]', self::DEFAULT_FIELDS);
        $mform->addHelpButton('config_preferences[fields]', 'widget:coursemeta:fields', 'block_dash');

        $mform->addElement('select', 'config_preferences[display]', get_string('widget:coursemeta:display', 'block_dash'), [
            self::DISPLAY_LIST => get_string('widget:coursemeta:display:list', 'block_dash'),
            self::DISPLAY_CHIPS => get_string('widget:coursemeta:display:chips', 'block_dash'),
        ]);
        $mform->setDefault('config_preferences[display]', self::DISPLAY_LIST);

        $mform->addElement(
            'advcheckbox',
            'config_preferences[showlabels]',
            get_string('widget:coursemeta:showlabels', 'block_dash')
        );
        $mform->setDefault('config_preferences[showlabels]', 1);
    }

    /**
     * The chosen fields, in the order of the options.
     *
     * @return string[]
     */
    public function get_fields(): array {
        $fields = $this->get_preferences('fields');
        if (!is_array($fields) || !$fields) {
            $fields = self::DEFAULT_FIELDS;
        }
        return array_values(array_intersect(array_keys(self::get_field_options()), $fields));
    }

    /**
     * Data of the widget.
     *
     * @return array
     */
    protected function get_glance_data(): array {
        $course = $this->get_page_course();
        if (!$course) {
            return [];
        }
        $items = self::get_items($course, $this->get_fields());
        if (!$items) {
            return [];
        }
        $display = $this->get_preferences('display') === self::DISPLAY_CHIPS ? self::DISPLAY_CHIPS : self::DISPLAY_LIST;
        $showlabels = $this->get_preferences('showlabels');
        return [
            'items' => $items,
            'chips' => $display === self::DISPLAY_CHIPS,
            'list' => $display === self::DISPLAY_LIST,
            'showlabels' => $showlabels === null || !empty($showlabels),
        ];
    }

    /**
     * Values of the fields of a course the current user may see, leaving out empty ones.
     *
     * @param \stdClass $course
     * @param string[] $fields Identifiers of the fields, see get_field_options()
     * @return array Of ['key', 'label', 'value' (HTML), and for roles 'people']
     */
    public static function get_items(\stdClass $course, array $fields): array {
        $context = \context_course::instance($course->id);
        $customdata = [];
        foreach (course_handler::create()->export_instance_data($course->id) as $data) {
            $customdata[$data->get_shortname()] = $data;
        }

        $items = [];
        foreach ($fields as $field) {
            if (in_array($field, self::CORE_FIELDS)) {
                $value = self::get_core_value($course, $field);
                if ($value !== '') {
                    $items[] = [
                        'key' => $field,
                        'label' => get_string('widget:coursemeta:field:' . $field, 'block_dash'),
                        'value' => $value,
                    ];
                }
            } else if ($field === 'customfields' || str_starts_with($field, 'customfield_')) {
                $shortnames = $field === 'customfields' ? array_keys($customdata) : [substr($field, strlen('customfield_'))];
                foreach ($shortnames as $shortname) {
                    if (isset($items['customfield_' . $shortname]) || !isset($customdata[$shortname])) {
                        continue;
                    }
                    $value = $customdata[$shortname]->get_value();
                    if ($value === null || trim(strip_tags((string) $value, '<img>')) === '') {
                        continue;
                    }
                    $items['customfield_' . $shortname] = [
                        'key' => 'customfield_' . $shortname,
                        'label' => $customdata[$shortname]->get_name(),
                        'value' => (string) $value,
                    ];
                }
            } else if (str_starts_with($field, 'role_')) {
                $item = self::get_role_item($course, $context, (int) substr($field, strlen('role_')));
                if ($item) {
                    $items[] = $item;
                }
            }
        }
        return array_values($items);
    }

    /**
     * Formatted value of a core field.
     *
     * @param \stdClass $course
     * @param string $field
     * @return string HTML, empty when the course has no value
     */
    protected static function get_core_value(\stdClass $course, string $field): string {
        $context = \context_course::instance($course->id);
        switch ($field) {
            case 'fullname':
            case 'shortname':
                return format_string($course->$field, true, ['context' => $context]);
            case 'idnumber':
                return s($course->idnumber ?? '');
            case 'category':
                $category = \core_course_category::get($course->category, IGNORE_MISSING, true);
                return $category ? $category->get_formatted_name() : '';
            case 'startdate':
            case 'enddate':
                return empty($course->$field) ? '' : userdate($course->$field, get_string('strftimedate', 'langconfig'));
        }
        return '';
    }

    /**
     * The people with a role in the course: course contacts for everyone, other roles for those who may see participants.
     *
     * @param \stdClass $course
     * @param \context_course $context
     * @param int $roleid
     * @return array|null
     */
    protected static function get_role_item(\stdClass $course, \context_course $context, int $roleid): ?array {
        global $CFG, $DB, $OUTPUT;

        $role = $DB->get_record('role', ['id' => $roleid]);
        if (!$role) {
            return null;
        }
        // Course contacts are public, as on the course listings; other roles only for those who may see participants.
        $contactroles = array_filter(explode(',', $CFG->coursecontact ?? ''));
        if (!in_array($roleid, $contactroles) && !has_capability('moodle/course:viewparticipants', $context)) {
            return null;
        }
        $fields = 'u.id, ' . \core_user\fields::for_userpic()->get_sql('u', false, '', '', false)->selects;
        $users = get_role_users($roleid, $context, false, $fields, 'u.lastname, u.firstname');
        $people = [];
        foreach ($users as $user) {
            if (!empty($user->deleted) || !empty($user->suspended)) {
                continue;
            }
            $people[] = [
                'fullname' => fullname($user),
                'picture' => $OUTPUT->user_picture($user, ['courseid' => $course->id, 'size' => 35, 'link' => false,
                    'alttext' => false]),
                'profileurl' => (new moodle_url('/user/view.php', ['id' => $user->id, 'course' => $course->id]))->out(false),
            ];
        }
        if (!$people) {
            return null;
        }
        return [
            'key' => 'role_' . $roleid,
            'label' => role_get_name($role, $context),
            'value' => implode(', ', array_map('s', array_column($people, 'fullname'))),
            'people' => $people,
        ];
    }

    /**
     * Message when the course has none of the fields.
     *
     * @return string HTML
     */
    public function get_empty_message(): string {
        $identifier = $this->get_page_course() ? 'widget:coursemeta:empty' : 'widget:coursemeta:nocourse';
        return \html_writer::tag('p', get_string($identifier, 'block_dash'), ['class' => 'text-muted mb-0']);
    }
}
