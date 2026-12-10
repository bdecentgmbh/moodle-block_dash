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
 * What's new widget: what changed in the user's courses since their last visit.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\widget\whatsnew;

use block_dash\local\widget\glance_widget;
use moodle_url;

/**
 * What's new widget: what changed in the user's courses since their last visit.
 *
 * In a course it covers that course, elsewhere the courses the user opened in the last months. It lists activities that
 * were added or changed, new forum posts and announcements, and activities that opened, as far as the user may see
 * them, and leaves out the user's own actions.
 *
 * @package    block_dash
 */
class whatsnew_widget extends glance_widget {
    /** User preference with the time the user marked everything as seen. */
    public const SEEN_PREFERENCE = 'block_dash_whatsnew_seen';

    /** Default of the period the widget looks back at least, in days. */
    public const DEFAULT_MIN_DAYS = 7;

    /** Default number of items per course. */
    public const DEFAULT_ITEMS = 5;

    /** Default number of courses outside a course. */
    public const DEFAULT_COURSES = 5;

    /** The widget never looks back further than this. */
    public const MAX_PERIOD = 30 * DAYSECS;

    /** Outside a course, courses the user opened within this period. */
    public const COURSE_PERIOD = 180 * DAYSECS;

    /** Outside a course, at most this many courses. */
    public const MAX_COURSES = 20;

    /** Action of block_recent_activity for an added activity. */
    protected const ACTION_CREATED = 0;

    /** Action of block_recent_activity for a deleted activity. */
    protected const ACTION_DELETED = 2;

    /**
     * Short name of the widget.
     *
     * @return string
     */
    public static function get_shortname(): string {
        return 'whatsnew';
    }

    /**
     * Layout of the widget.
     *
     * @return whatsnew_layout
     */
    public function layout() {
        return new whatsnew_layout($this);
    }

    /**
     * Settings of the widget.
     *
     * @param \MoodleQuickForm $mform
     */
    protected function add_settings(\MoodleQuickForm $mform): void {
        $options = [];
        foreach ([1, 2, 3, 7, 14, 30] as $days) {
            $options[$days] = self::period($days * DAYSECS);
        }
        $mform->addElement('select', 'config_preferences[mindays]', get_string('widget:whatsnew:mindays', 'block_dash'), $options);
        $mform->setType('config_preferences[mindays]', PARAM_INT);
        $mform->setDefault('config_preferences[mindays]', self::DEFAULT_MIN_DAYS);
        $mform->addHelpButton('config_preferences[mindays]', 'widget:whatsnew:mindays', 'block_dash');

        $options = array_combine(range(3, 20), range(3, 20));
        $label = get_string('widget:whatsnew:numitems', 'block_dash');
        $mform->addElement('select', 'config_preferences[numitems]', $label, $options);
        $mform->setType('config_preferences[numitems]', PARAM_INT);
        $mform->setDefault('config_preferences[numitems]', self::DEFAULT_ITEMS);

        $options = array_combine(range(1, self::MAX_COURSES), range(1, self::MAX_COURSES));
        $label = get_string('widget:whatsnew:numcourses', 'block_dash');
        $mform->addElement('select', 'config_preferences[numcourses]', $label, $options);
        $mform->setType('config_preferences[numcourses]', PARAM_INT);
        $mform->setDefault('config_preferences[numcourses]', self::DEFAULT_COURSES);
        $mform->addHelpButton('config_preferences[numcourses]', 'widget:whatsnew:numcourses', 'block_dash');
    }

    /**
     * Since when the widget lists changes: the user's last visit, but at least the minimum period, at most the maximum,
     * and not before the user marked everything as seen.
     *
     * @param int $lastvisit Time of the last visit, 0 if unknown
     * @param int $now
     * @return int
     */
    public function get_since(int $lastvisit, int $now): int {
        $minperiod = $this->get_int_preference('mindays', self::DEFAULT_MIN_DAYS, 1, 30) * DAYSECS;
        $since = $lastvisit ? min($lastvisit, $now - $minperiod) : $now - $minperiod;
        $since = max($since, $now - self::MAX_PERIOD);
        $seen = (int) get_user_preferences(self::SEEN_PREFERENCE, 0);
        return $seen > $since ? min($seen, $now) : $since;
    }

    /**
     * Courses the widget covers: the course of the page, or the courses the user opened recently, last opened first.
     *
     * @param int $now
     * @return array [courses keyed by id, time of the user's last visit]
     */
    protected function get_courses(int $now): array {
        global $DB, $USER;

        if ($course = $this->get_page_course()) {
            return [[$course->id => $course], (int) ($USER->lastcourseaccess[$course->id] ?? 0)];
        }
        if (!isloggedin() || isguestuser()) {
            return [[], 0];
        }
        $enrolled = enrol_get_my_courses(['id', 'fullname', 'shortname'], 'visible DESC, sortorder ASC');
        if (!$enrolled) {
            return [[], (int) ($USER->lastlogin ?? 0)];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($enrolled), SQL_PARAMS_NAMED);
        $params += ['userid' => $USER->id, 'after' => $now - self::COURSE_PERIOD];
        $accessed = $DB->get_records_select_menu(
            'user_lastaccess',
            "userid = :userid AND courseid $insql AND timeaccess > :after",
            $params,
            'timeaccess DESC',
            'courseid, timeaccess',
            0,
            self::MAX_COURSES
        );
        $courses = [];
        foreach (array_keys($accessed) as $courseid) {
            $courses[$courseid] = $enrolled[$courseid];
        }
        return [$courses, (int) ($USER->lastlogin ?? 0)];
    }

    /**
     * Data of the widget.
     *
     * @return array
     */
    protected function get_glance_data(): array {
        global $PAGE, $USER;

        $now = time();
        [$courses, $lastvisit] = $this->get_courses($now);
        if (!$courses) {
            return [];
        }
        $since = $this->get_since($lastvisit, $now);
        $numitems = $this->get_int_preference('numitems', self::DEFAULT_ITEMS, 1, 50);
        $incourse = (bool) $this->get_page_course();

        $groups = [];
        foreach ($courses as $course) {
            $items = self::get_course_items($course, $since, $now, (int) $USER->id);
            if (!$items) {
                continue;
            }
            $more = count($items) - $numitems;
            $groups[] = [
                'courseid' => $course->id,
                'coursename' => format_string($course->fullname, true, ['context' => \context_course::instance($course->id)]),
                'courseurl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
                'count' => count($items),
                'countlabel' => get_string('widget:whatsnew:count', 'block_dash', count($items)),
                'items' => array_slice($items, 0, $numitems),
                'latest' => $items[0]['time'],
                'more' => $more > 0 ? get_string('widget:whatsnew:more', 'block_dash', $more) : '',
                'moreurl' => (new moodle_url('/course/recent.php', ['id' => $course->id, 'date' => $since]))->out(false),
            ];
        }
        if (!$groups) {
            return [];
        }
        // Courses with the latest news first, as many as set.
        usort($groups, fn($a, $b) => $b['latest'] <=> $a['latest']);
        $numcourses = $this->get_int_preference('numcourses', self::DEFAULT_COURSES, 1, self::MAX_COURSES);
        $morecourses = count($groups) - $numcourses;
        $groups = array_slice($groups, 0, $numcourses);
        $canmarkseen = isloggedin() && !isguestuser();
        if ($canmarkseen) {
            $PAGE->requires->js_call_amd('block_dash/whatsnew', 'init');
        }
        return [
            'groups' => $groups,
            'showcourses' => !$incourse,
            'morecourses' => $morecourses > 0 ? get_string('widget:whatsnew:morecourses', 'block_dash', $morecourses) : '',
            'since' => get_string(
                'widget:whatsnew:since',
                'block_dash',
                userdate($since, get_string('strftimedaydatetime', 'langconfig'))
            ),
            'canmarkseen' => $canmarkseen,
            'now' => $now,
        ];
    }

    /**
     * What changed in a course since a time that the user may see, newest first.
     *
     * @param \stdClass $course
     * @param int $since
     * @param int $now
     * @param int $userid The user, whose own actions are left out.
     * @return array Of ['name', 'url', 'iconurl', 'modname', 'what', 'when', 'date', 'time']
     */
    public static function get_course_items(\stdClass $course, int $since, int $now, int $userid): array {
        $modinfo = get_fast_modinfo($course, $userid);
        $items = array_merge(
            self::get_activity_changes($modinfo, $since, $userid),
            self::get_forum_posts($modinfo, $since, $userid),
            self::get_opened_activities($modinfo, $since, $now)
        );
        usort($items, fn($a, $b) => $b['time'] <=> $a['time']);
        foreach ($items as &$item) {
            $item['when'] = self::relative_time($item['time'], $now);
            $item['date'] = userdate($item['time'], get_string('strftimedatetimeshort', 'langconfig'));
        }
        return $items;
    }

    /**
     * An item for an activity.
     *
     * @param \cm_info $cm
     * @param string $what What happened, as shown.
     * @param int $time
     * @param moodle_url|null $url Where the item leads, the activity if not given.
     * @param string|null $name Name of the item, the activity's if not given.
     * @return array
     */
    protected static function item(\cm_info $cm, string $what, int $time, ?moodle_url $url = null, ?string $name = null): array {
        $activity = self::export_cm($cm);
        return [
            'name' => $name ?? $activity['name'],
            'url' => $url ? $url->out(false) : $activity['url'],
            'iconurl' => $activity['iconurl'],
            'modname' => $activity['modname'],
            'what' => $what,
            'time' => $time,
        ];
    }

    /**
     * Activities added or changed by others, as core's Recent activity block records them.
     *
     * @param \course_modinfo $modinfo
     * @param int $since
     * @param int $userid
     * @return array
     */
    protected static function get_activity_changes(\course_modinfo $modinfo, int $since, int $userid): array {
        global $DB;

        if (!$DB->get_manager()->table_exists('block_recent_activity')) {
            return [];
        }
        $logs = $DB->get_records_sql(
            "SELECT cmid, MIN(action) AS minaction, MAX(action) AS maxaction, MAX(timecreated) AS timecreated
               FROM {block_recent_activity}
              WHERE courseid = :courseid AND cmid > 0 AND timecreated > :since AND userid <> :userid
           GROUP BY cmid",
            ['courseid' => $modinfo->get_course_id(), 'since' => $since, 'userid' => $userid]
        );
        $items = [];
        foreach ($logs as $log) {
            if ($log->maxaction == self::ACTION_DELETED || !isset($modinfo->cms[$log->cmid])) {
                continue;
            }
            $cm = $modinfo->get_cm($log->cmid);
            if (!$cm->uservisible || !$cm->has_view() || $cm->deletioninprogress) {
                continue;
            }
            $what = $log->minaction == self::ACTION_CREATED ? 'widget:whatsnew:added' : 'widget:whatsnew:updated';
            $items[] = self::item($cm, get_string($what, 'block_dash'), (int) $log->timecreated);
        }
        return $items;
    }

    /**
     * New posts of others in the forums of the course, by discussion, as far as the user may read them.
     *
     * Follows the forum's group mode, timed posts, private replies and Q&A forums, where replies are left out unless
     * the user may see them without posting.
     *
     * @param \course_modinfo $modinfo
     * @param int $since
     * @param int $userid
     * @return array
     */
    protected static function get_forum_posts(\course_modinfo $modinfo, int $since, int $userid): array {
        global $CFG, $DB;

        if (empty($modinfo->instances['forum'])) {
            return [];
        }
        $posts = $DB->get_records_sql(
            "SELECT p.id, p.discussion, p.parent, p.created, p.privatereplyto, d.forum, d.groupid, d.timestart, d.timeend,
                    d.userid AS duserid, d.name AS discussionname, f.type AS forumtype
               FROM {forum_posts} p
               JOIN {forum_discussions} d ON d.id = p.discussion
               JOIN {forum} f ON f.id = d.forum
              WHERE f.course = :courseid AND p.created > :since AND p.userid <> :userid AND p.deleted = 0
           ORDER BY p.created ASC",
            ['courseid' => $modinfo->get_course_id(), 'since' => $since, 'userid' => $userid]
        );

        $now = time();
        $access = [];
        $discussions = [];
        foreach ($posts as $post) {
            $cm = $modinfo->instances['forum'][$post->forum] ?? null;
            if (!$cm || !$cm->uservisible) {
                continue;
            }
            if (!isset($access[$cm->id])) {
                $context = \context_module::instance($cm->id);
                $access[$cm->id] = [
                    'view' => has_capability('mod/forum:viewdiscussion', $context, $userid),
                    'timed' => has_capability('mod/forum:viewhiddentimedposts', $context, $userid),
                    'private' => has_capability('mod/forum:readprivatereplies', $context, $userid),
                    'qanda' => has_capability('mod/forum:viewqandawithoutposting', $context, $userid),
                    'allgroups' => has_capability('moodle/site:accessallgroups', $context, $userid),
                    'groupmode' => groups_get_activity_groupmode($cm),
                ];
            }
            $can = $access[$cm->id];
            if (!$can['view']) {
                continue;
            }
            $hiddentimed = ($post->timestart > 0 && $post->timestart > $now) || ($post->timeend > 0 && $post->timeend < $now);
            if (!empty($CFG->forum_enabletimedposts) && $hiddentimed && $post->duserid != $userid && !$can['timed']) {
                continue;
            }
            if ($post->privatereplyto && $post->privatereplyto != $userid && !$can['private']) {
                continue;
            }
            if ($post->forumtype === 'qanda' && $post->parent && !$can['qanda']) {
                continue;
            }
            if (
                $can['groupmode'] == SEPARATEGROUPS && !$can['allgroups'] && $post->groupid != -1
                && !in_array($post->groupid, $modinfo->get_groups($cm->groupingid))
            ) {
                continue;
            }
            if (!isset($discussions[$post->discussion])) {
                $discussions[$post->discussion] = ['cm' => $cm, 'post' => $post, 'count' => 0, 'new' => false];
            }
            $discussions[$post->discussion]['count']++;
            $discussions[$post->discussion]['new'] = $discussions[$post->discussion]['new'] || !$post->parent;
            $discussions[$post->discussion]['time'] = (int) $post->created;
        }

        $items = [];
        foreach ($discussions as $discussionid => $discussion) {
            $first = $discussion['post'];
            if ($first->forumtype === 'news') {
                $what = get_string('widget:whatsnew:announcement', 'block_dash');
            } else if ($discussion['new']) {
                $what = get_string('widget:whatsnew:newdiscussion', 'block_dash');
            } else {
                $what = get_string('widget:whatsnew:newposts', 'block_dash', $discussion['count']);
            }
            $url = new moodle_url('/mod/forum/discuss.php', ['d' => $discussionid], 'p' . $first->id);
            $name = format_string($first->discussionname, true, ['context' => \context_module::instance($discussion['cm']->id)]);
            $items[] = self::item($discussion['cm'], $what, $discussion['time'], $url, $name);
        }
        return $items;
    }

    /**
     * Activities that opened since then, such as quizzes, from their calendar events.
     *
     * @param \course_modinfo $modinfo
     * @param int $since
     * @param int $now
     * @return array
     */
    protected static function get_opened_activities(\course_modinfo $modinfo, int $since, int $now): array {
        global $DB;

        $events = $DB->get_records_select(
            'event',
            "courseid = :courseid AND eventtype = :eventtype AND modulename <> '' AND timestart > :since AND timestart <= :now",
            ['courseid' => $modinfo->get_course_id(), 'eventtype' => 'open', 'since' => $since, 'now' => $now],
            'timestart DESC',
            'id, modulename, instance, timestart'
        );
        $items = [];
        foreach ($events as $event) {
            $cm = $modinfo->instances[$event->modulename][$event->instance] ?? null;
            if (!$cm || !$cm->uservisible || isset($items[$cm->id])) {
                continue;
            }
            $items[$cm->id] = self::item($cm, get_string('widget:whatsnew:opened', 'block_dash'), (int) $event->timestart);
        }
        return array_values($items);
    }

    /**
     * Message when nothing is new.
     *
     * @return string HTML
     */
    public function get_empty_message(): string {
        return \html_writer::tag('p', get_string('widget:whatsnew:empty', 'block_dash'), ['class' => 'text-muted mb-0']);
    }
}
