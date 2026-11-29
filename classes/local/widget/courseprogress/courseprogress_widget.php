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
 * Course progress widget: the user's progress in the course of the page, and how long the course still runs.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\widget\courseprogress;

use block_dash\local\widget\glance_widget;

/**
 * Course progress widget: the user's progress in the course of the page, and how long the course still runs.
 *
 * @package    block_dash
 */
class courseprogress_widget extends glance_widget {
    /**
     * Short name of the widget.
     *
     * @return string
     */
    public static function get_shortname(): string {
        return 'courseprogress';
    }

    /**
     * Layout of the widget.
     *
     * @return courseprogress_layout
     */
    public function layout() {
        return new courseprogress_layout($this);
    }

    /**
     * Line counting down to the start or end of the course, or telling when the user completed it.
     *
     * @param \stdClass $course
     * @param int $userid
     * @param int|null $now
     * @return string Empty when there is nothing to tell.
     */
    public static function get_countdown(\stdClass $course, int $userid, ?int $now = null): string {
        global $DB;

        $now = $now ?? time();
        $format = get_string('strftimedate', 'langconfig');
        if ($course->startdate > $now) {
            return get_string('widget:courseprogress:startsin', 'block_dash', [
                'period' => self::days_period($course->startdate - $now),
                'date' => userdate($course->startdate, $format),
            ]);
        }
        $completed = $DB->get_field_select(
            'course_completions',
            'timecompleted',
            'userid = :userid AND course = :course AND timecompleted > 0',
            ['userid' => $userid, 'course' => $course->id]
        );
        if ($completed) {
            return get_string('widget:courseprogress:completedon', 'block_dash', userdate($completed, $format));
        }
        if ($course->enddate) {
            if ($course->enddate > $now) {
                return get_string('widget:courseprogress:endsin', 'block_dash', [
                    'period' => self::days_period($course->enddate - $now),
                    'date' => userdate($course->enddate, $format),
                ]);
            }
            return get_string('widget:courseprogress:endedon', 'block_dash', userdate($course->enddate, $format));
        }
        return '';
    }

    /**
     * Data of the widget.
     *
     * @return array
     */
    protected function get_glance_data(): array {
        global $USER;

        $course = $this->get_page_course();
        if (!$course || !isloggedin() || isguestuser()) {
            return [];
        }
        $progress = self::get_completion_progress($course, $USER->id);
        if (!$progress || !$progress['total']) {
            return [];
        }

        return [
            'percent' => $progress['percent'],
            'done' => $progress['done'],
            'total' => $progress['total'],
            'summary' => get_string('widget:courseprogress:summary', 'block_dash', [
                'done' => $progress['done'],
                'total' => $progress['total'],
            ]),
            'countdown' => self::get_countdown($course, $USER->id),
        ];
    }

    /**
     * Message when there is nothing to show, telling why.
     *
     * @return string HTML
     */
    public function get_empty_message(): string {
        $identifier = $this->get_page_course() ? 'widget:courseprogress:empty' : 'widget:courseprogress:nocourse';
        return \html_writer::tag('p', get_string($identifier, 'block_dash'), ['class' => 'text-muted mb-0']);
    }
}
