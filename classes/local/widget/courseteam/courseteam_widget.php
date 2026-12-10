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
 * Course team widget: the contacts of the course of the page, by role.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\widget\courseteam;

use block_dash\local\widget\glance_widget;
use moodle_url;

/**
 * Course team widget: the contacts of the course of the page, by role.
 *
 * The contacts are those the course listings show, as set in Site administration > Appearance > Courses > Course
 * contacts.
 *
 * @package    block_dash
 */
class courseteam_widget extends glance_widget {
    /**
     * Short name of the widget.
     *
     * @return string
     */
    public static function get_shortname(): string {
        return 'courseteam';
    }

    /**
     * Layout of the widget.
     *
     * @return courseteam_layout
     */
    public function layout() {
        return new courseteam_layout($this);
    }

    /**
     * Contacts of a course grouped by their role, in the order of the roles.
     *
     * @param \stdClass $course
     * @return array Of ['id', 'name', 'users' => [user records with the fields of user pictures]]
     */
    public static function get_contacts_by_role(\stdClass $course): array {
        global $DB;

        $contacts = (new \core_course_list_element($course))->get_course_contacts();
        if (!$contacts) {
            return [];
        }

        $fields = \core_user\fields::for_userpic()->get_sql('', false, '', '', false)->selects;
        [$insql, $params] = $DB->get_in_or_equal(array_keys($contacts), SQL_PARAMS_NAMED);
        $users = $DB->get_records_select('user', "id $insql AND deleted = 0", $params, '', $fields);

        $roles = [];
        foreach ($contacts as $userid => $contact) {
            if (!isset($users[$userid])) {
                continue;
            }
            $roleid = $contact['role']->id;
            if (!isset($roles[$roleid])) {
                $roles[$roleid] = ['id' => $roleid, 'name' => $contact['rolename'], 'users' => []];
            }
            $user = $users[$userid];
            $user->fullname = $contact['username'];
            $roles[$roleid]['users'][] = $user;
        }
        return array_values($roles);
    }

    /**
     * Data of the widget.
     *
     * @return array
     */
    protected function get_glance_data(): array {
        global $CFG, $OUTPUT, $USER;

        $course = $this->get_page_course();
        if (!$course) {
            return [];
        }
        $roles = self::get_contacts_by_role($course);
        if (!$roles) {
            return [];
        }

        $canmessage = !empty($CFG->messaging) && isloggedin() && !isguestuser();
        foreach ($roles as &$role) {
            $role['users'] = array_map(function ($user) use ($course, $canmessage, $OUTPUT, $USER) {
                $contact = [
                    'id' => $user->id,
                    'fullname' => $user->fullname,
                    'picture' => $OUTPUT->user_picture($user, [
                        'courseid' => $course->id,
                        'size' => 50,
                        'link' => false,
                        'alttext' => false,
                    ]),
                    'profileurl' => (new moodle_url('/user/view.php', ['id' => $user->id, 'course' => $course->id]))->out(false),
                ];
                if ($canmessage && $user->id != $USER->id && \core_message\api::can_send_message($user->id, $USER->id)) {
                    $contact['messageurl'] = (new moodle_url('/message/index.php', ['id' => $user->id]))->out(false);
                    $contact['messagelabel'] = get_string('widget:courseteam:messageuser', 'block_dash', $user->fullname);
                }
                return $contact;
            }, $role['users']);
        }
        unset($role);

        return ['roles' => $roles];
    }

    /**
     * Message when there are no contacts.
     *
     * @return string HTML
     */
    public function get_empty_message(): string {
        $identifier = $this->get_page_course() ? 'widget:courseteam:empty' : 'widget:courseteam:nocourse';
        return \html_writer::tag('p', get_string($identifier, 'block_dash'), ['class' => 'text-muted mb-0']);
    }
}
