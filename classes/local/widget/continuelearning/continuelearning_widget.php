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
 * Continue learning widget: the course the user was in last, and what comes next there.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\widget\continuelearning;

use block_dash\local\widget\glance_widget;
use moodle_url;

/**
 * Continue learning widget: the course the user was in last, and what comes next there.
 *
 * @package    block_dash
 */
class continuelearning_widget extends glance_widget {
    /** Number of the most recently accessed courses looked at to find one the user is still enrolled in. */
    public const RECENT_COURSES = 20;

    /**
     * Short name of the widget.
     *
     * @return string
     */
    public static function get_shortname(): string {
        return 'continuelearning';
    }

    /**
     * Layout of the widget.
     *
     * @return continuelearning_layout
     */
    public function layout() {
        return new continuelearning_layout($this);
    }

    /**
     * Greeting by the time of day in the user's time zone, such as "Good morning, Mara".
     *
     * @param \stdClass $user
     * @param int|null $now
     * @return string
     */
    public static function get_greeting(\stdClass $user, ?int $now = null): string {
        $date = new \DateTime('@' . ($now ?? time()));
        $date->setTimezone(\core_date::get_user_timezone_object($user));
        $hour = (int) $date->format('G');
        if ($hour >= 5 && $hour < 12) {
            $identifier = 'widget:continuelearning:morning';
        } else if ($hour >= 12 && $hour < 18) {
            $identifier = 'widget:continuelearning:afternoon';
        } else {
            $identifier = 'widget:continuelearning:evening';
        }
        return get_string($identifier, 'block_dash', format_string($user->firstname));
    }

    /**
     * The course the user accessed last of those they are enrolled in and can access, else a course to start.
     *
     * @param int $userid
     * @return \stdClass|null Course, with the time of the access as lastaccess.
     */
    public static function get_last_course(int $userid): ?\stdClass {
        global $DB;

        $accesses = $DB->get_records_sql(
            'SELECT courseid, timeaccess
               FROM {user_lastaccess}
              WHERE userid = :userid AND courseid <> :siteid
           ORDER BY timeaccess DESC, courseid DESC',
            ['userid' => $userid, 'siteid' => SITEID],
            0,
            self::RECENT_COURSES
        );
        if ($accesses) {
            $courses = enrol_get_my_courses(['enablecompletion', 'startdate', 'enddate'], null, 0, array_keys($accesses));
            foreach ($accesses as $courseid => $access) {
                if (isset($courses[$courseid]) && can_access_course($courses[$courseid], null, '', true)) {
                    $course = get_course($courseid);
                    $course->lastaccess = $access->timeaccess;
                    return $course;
                }
            }
        }
        return self::get_course_to_start($userid);
    }

    /**
     * For users who haven't opened any of their courses yet: the unfinished course that has started, where they did
     * something last, else the one that started last.
     *
     * @param int $userid
     * @return \stdClass|null Course, with lastaccess 0.
     */
    public static function get_course_to_start(int $userid): ?\stdClass {
        global $DB;

        $courses = enrol_get_my_courses(['enablecompletion', 'startdate', 'enddate']);
        $now = time();
        $courses = array_filter($courses, fn($course) => $course->id != SITEID && $course->startdate <= $now
            && can_access_course($course, null, '', true));
        if (!$courses) {
            return null;
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($courses), SQL_PARAMS_NAMED);
        $params['userid'] = $userid;
        $completed = $DB->get_records_select_menu(
            'course_completions',
            "userid = :userid AND course $insql AND timecompleted IS NOT NULL",
            $params,
            '',
            'course, timecompleted'
        );
        $lastdone = $DB->get_records_sql_menu(
            "SELECT cm.course, MAX(cmc.timemodified)
               FROM {course_modules_completion} cmc
               JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
              WHERE cmc.userid = :userid AND cm.course $insql
           GROUP BY cm.course",
            $params
        );
        $courses = array_filter($courses, fn($course) => !isset($completed[$course->id]));
        if (!$courses) {
            return null;
        }
        usort(
            $courses,
            fn($a, $b) => [$lastdone[$b->id] ?? 0, $b->startdate, $b->id] <=> [$lastdone[$a->id] ?? 0, $a->startdate, $a->id]
        );
        $course = get_course(reset($courses)->id);
        $course->lastaccess = 0;
        return $course;
    }

    /**
     * The activity of a course the user visited last and can still see, as core's recently accessed items know it.
     *
     * @param \stdClass $course
     * @param int $userid
     * @return array|null ['cm' => cm_info, 'time' => int]
     */
    public static function get_last_visited(\stdClass $course, int $userid): ?array {
        global $DB;

        if (!class_exists(\block_recentlyaccesseditems\helper::class)) {
            return null;
        }
        $items = $DB->get_records_sql(
            'SELECT id, cmid, timeaccess
               FROM {block_recentlyaccesseditems}
              WHERE userid = :userid AND courseid = :courseid
           ORDER BY timeaccess DESC, id DESC',
            ['userid' => $userid, 'courseid' => $course->id],
            0,
            10
        );
        $modinfo = get_fast_modinfo($course, $userid);
        foreach ($items as $item) {
            $cm = $modinfo->cms[$item->cmid] ?? null;
            if ($cm && $cm->uservisible) {
                return ['cm' => $cm, 'time' => (int) $item->timeaccess];
            }
        }
        return null;
    }

    /**
     * Data of the widget.
     *
     * @return array
     */
    protected function get_glance_data(): array {
        global $USER;

        if (!isloggedin() || isguestuser()) {
            return [];
        }
        $course = self::get_last_course($USER->id);
        if (!$course) {
            return [];
        }

        $context = \context_course::instance($course->id);
        $courseurl = new moodle_url('/course/view.php', ['id' => $course->id]);
        $data = [
            'greeting' => self::get_greeting($USER),
            'coursename' => format_string($course->fullname, true, ['context' => $context]),
            'courseurl' => $courseurl->out(false),
            'continueurl' => $courseurl->out(false),
            // A course the user hasn't opened yet is started, one they have is continued.
            'buttonlabel' => get_string('widget:continuelearning:' . ($course->lastaccess ? 'continue' : 'start'), 'block_dash'),
        ];

        $progress = self::get_completion_progress($course, $USER->id);
        if ($progress && $progress['total']) {
            $data['progress'] = [
                'done' => $progress['done'],
                'total' => $progress['total'],
                'percent' => $progress['percent'],
                'summary' => get_string('widget:courseprogress:summary', 'block_dash', [
                    'done' => $progress['done'],
                    'total' => $progress['total'],
                ]),
            ];
            if ($progress['next']) {
                $data['next'] = self::export_cm($progress['next']);
                $data['continueurl'] = $data['next']['url'];
            }
        }

        if ($visited = self::get_last_visited($course, $USER->id)) {
            $data['lastvisited'] = get_string('widget:continuelearning:lastvisited', 'block_dash', [
                'name' => $visited['cm']->get_formatted_name(),
                'when' => self::relative_time($visited['time']),
            ]);
        }

        return $data;
    }

    /**
     * Message when there is nothing to continue: the greeting and a link to the user's courses.
     *
     * @return string HTML
     */
    public function get_empty_message(): string {
        global $USER;

        $html = '';
        if (isloggedin() && !isguestuser()) {
            // The greeting is safe HTML: the name in it is formatted.
            $html .= \html_writer::tag('h4', self::get_greeting($USER), ['class' => 'h5 mb-2']);
        }
        $html .= \html_writer::tag('p', get_string('widget:continuelearning:empty', 'block_dash'), ['class' => 'text-muted']);
        $html .= \html_writer::link(
            new moodle_url('/my/courses.php'),
            get_string('widget:continuelearning:mycourses', 'block_dash'),
            ['class' => 'btn btn-secondary btn-sm']
        );
        return $html;
    }
}
