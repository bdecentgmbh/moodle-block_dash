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
 * To grade widget: assignment submissions and quiz attempts waiting for the user to grade them.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\widget\tograde;

use block_dash\local\widget\glance_widget;
use moodle_url;

/**
 * To grade widget: assignment submissions and quiz attempts waiting for the user to grade them.
 *
 * On a course page for that course, elsewhere for the courses the user is enrolled in. Only activities the user may
 * grade count, and in activities with separate groups only the user's groups unless they may access all groups.
 *
 * Submissions wait as in the assignment's own grading summary: submitted, and not graded since. Attempts wait as in
 * the quiz reports' "Requires grading": finished, without a total mark yet.
 *
 * @package    block_dash
 */
class tograde_widget extends glance_widget {
    /** @var bool[] Whether a user grades anywhere the widget looks, by user id. */
    protected $gradesanywhere = [];

    /**
     * Short name of the widget.
     *
     * @return string
     */
    public static function get_shortname(): string {
        return 'tograde';
    }

    /**
     * Layout of the widget.
     *
     * @return tograde_layout
     */
    public function layout() {
        return new tograde_layout($this);
    }

    /**
     * Activities the user may grade, by course, with the groups they may grade in each.
     *
     * @param int $userid
     * @return array Of course id => ['course' => stdClass, 'cms' => [cmid => ['cm' => cm_info, 'groups' => int[]|null]]]
     */
    public function get_gradable_activities(int $userid): array {
        if ($course = $this->get_page_course()) {
            $courses = [$course->id => $course];
        } else {
            $courses = enrol_get_my_courses();
        }

        $capabilities = ['assign' => 'mod/assign:grade', 'quiz' => 'mod/quiz:grade'];
        $result = [];
        foreach ($courses as $course) {
            $modinfo = get_fast_modinfo($course, $userid);
            foreach ($capabilities as $modname => $capability) {
                foreach ($modinfo->get_instances_of($modname) as $cm) {
                    if (!$cm->uservisible || $cm->deletioninprogress || !has_capability($capability, $cm->context, $userid)) {
                        continue;
                    }
                    $groups = null;
                    if (
                        groups_get_activity_groupmode($cm) == SEPARATEGROUPS
                        && !has_capability('moodle/site:accessallgroups', $cm->context, $userid)
                    ) {
                        $groups = array_keys(groups_get_all_groups($cm->course, $userid, $cm->groupingid, 'g.id'));
                        if (!$groups) {
                            continue;
                        }
                        sort($groups);
                    }
                    $result[$course->id]['course'] = $modinfo->get_course();
                    $result[$course->id]['cms'][$cm->id] = ['cm' => $cm, 'groups' => $groups];
                }
            }
        }
        return $result;
    }

    /**
     * What waits to be graded in some activities of a course that share the groups the user may grade in.
     *
     * @param \stdClass $course
     * @param string $modname 'assign' or 'quiz'.
     * @param int[] $instances Ids of the activities.
     * @param int[]|null $groups Groups the users must be in, or null for all.
     * @return array Of instance id => record with waiting and oldest.
     */
    protected static function count_waiting(\stdClass $course, string $modname, array $instances, ?array $groups): array {
        global $DB;

        [$esql, $params] = get_enrolled_sql(\context_course::instance($course->id), '', $groups ?? 0, true);
        [$insql, $inparams] = $DB->get_in_or_equal($instances, SQL_PARAMS_NAMED, 'tgi');
        $params += $inparams;

        if ($modname === 'assign') {
            $params['submitted'] = ASSIGN_SUBMISSION_STATUS_SUBMITTED;
            $params['notset'] = ASSIGN_GRADE_NOT_SET;
            $sql = "SELECT s.assignment AS instance, COUNT(s.userid) AS waiting, MIN(s.timemodified) AS oldest
                      FROM {assign_submission} s
                      JOIN {assign} a ON a.id = s.assignment
                      JOIN ($esql) e ON e.id = s.userid
                 LEFT JOIN {assign_grades} g
                           ON g.assignment = s.assignment AND g.userid = s.userid AND g.attemptnumber = s.attemptnumber
                     WHERE s.assignment $insql
                           AND s.latest = 1
                           AND s.status = :submitted
                           AND s.timemodified IS NOT NULL
                           AND (s.timemodified >= g.timemodified OR g.timemodified IS NULL OR g.grade IS NULL
                                OR (a.grade < 0 AND g.grade = :notset))
                  GROUP BY s.assignment";
        } else {
            $params['finished'] = 'finished';
            $sql = "SELECT qa.quiz AS instance, COUNT(qa.id) AS waiting, MIN(qa.timefinish) AS oldest
                      FROM {quiz_attempts} qa
                      JOIN ($esql) e ON e.id = qa.userid
                     WHERE qa.quiz $insql
                           AND qa.preview = 0
                           AND qa.state = :finished
                           AND qa.sumgrades IS NULL
                  GROUP BY qa.quiz";
        }
        return $DB->get_records_sql($sql, $params);
    }

    /**
     * What waits for the user to grade it, by course and activity.
     *
     * @param int $userid
     * @return array Of course id => ['course', 'waiting', 'oldest', 'activities' => [cmid => ['cm', 'waiting', 'oldest']]]
     */
    public function get_waiting(int $userid): array {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');

        $result = [];
        $allgradable = $this->get_gradable_activities($userid);
        $this->gradesanywhere[$userid] = (bool) $allgradable;
        foreach ($allgradable as $courseid => $gradable) {
            // One query per kind of activity and set of groups, which is mostly one per kind.
            $batches = [];
            foreach ($gradable['cms'] as $cmid => $info) {
                $key = $info['cm']->modname . ':' . ($info['groups'] === null ? '*' : implode(',', $info['groups']));
                $batches[$key]['modname'] = $info['cm']->modname;
                $batches[$key]['groups'] = $info['groups'];
                $batches[$key]['cms'][$info['cm']->instance] = $info['cm'];
            }

            $activities = [];
            foreach ($batches as $batch) {
                $counts = self::count_waiting($gradable['course'], $batch['modname'], array_keys($batch['cms']), $batch['groups']);
                foreach ($counts as $instance => $count) {
                    if (!$count->waiting) {
                        continue;
                    }
                    $cm = $batch['cms'][$instance];
                    $activities[$cm->id] = ['cm' => $cm, 'waiting' => (int) $count->waiting, 'oldest' => (int) $count->oldest];
                }
            }
            if (!$activities) {
                continue;
            }

            // In the order of the course.
            $modinfoorder = array_flip(array_keys(get_fast_modinfo($gradable['course'], $userid)->get_cms()));
            uksort($activities, function ($a, $b) use ($modinfoorder) {
                return $modinfoorder[$a] <=> $modinfoorder[$b];
            });

            $result[$courseid] = [
                'course' => $gradable['course'],
                'waiting' => array_sum(array_column($activities, 'waiting')),
                'oldest' => min(array_column($activities, 'oldest')),
                'activities' => $activities,
            ];
        }
        return $result;
    }

    /**
     * Grading page of an activity.
     *
     * @param \cm_info $cm
     * @return moodle_url
     */
    protected static function get_grading_url(\cm_info $cm): moodle_url {
        if ($cm->modname === 'quiz') {
            return new moodle_url('/mod/quiz/report.php', ['id' => $cm->id, 'mode' => 'grading']);
        }
        return new moodle_url('/mod/assign/view.php', ['id' => $cm->id, 'action' => 'grading']);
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
        $waiting = $this->get_waiting($USER->id);
        if (!$waiting) {
            return [];
        }

        $courses = [];
        foreach ($waiting as $courseid => $info) {
            $activities = [];
            foreach ($info['activities'] as $activity) {
                $activities[] = self::export_cm($activity['cm']) + [
                    'waiting' => $activity['waiting'],
                    'gradingurl' => self::get_grading_url($activity['cm'])->out(false),
                ];
            }
            $courses[] = [
                'id' => $courseid,
                'name' => format_string($info['course']->fullname, true, ['context' => \context_course::instance($courseid)]),
                'url' => (new moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
                'waiting' => $info['waiting'],
                'activities' => $activities,
            ];
        }
        $oldest = min(array_column($waiting, 'oldest'));

        return [
            'courses' => $courses,
            'oldest' => get_string('widget:tograde:oldest', 'block_dash', self::period(max(MINSECS, time() - $oldest))),
        ];
    }

    /**
     * Whether the current user grades nowhere the widget looks, so that the block is hidden from them.
     *
     * @return bool
     */
    public function is_hidden(): bool {
        global $USER;

        if (!isloggedin() || isguestuser()) {
            return true;
        }
        if (!isset($this->gradesanywhere[$USER->id])) {
            $this->gradesanywhere[$USER->id] = (bool) $this->get_gradable_activities($USER->id);
        }
        return !$this->gradesanywhere[$USER->id];
    }

    /**
     * Message when nothing waits to be graded, or nothing to tell those who grade nowhere.
     *
     * @return string HTML
     */
    public function get_empty_message(): string {
        return $this->is_hidden() ? '' : parent::get_empty_message();
    }
}
