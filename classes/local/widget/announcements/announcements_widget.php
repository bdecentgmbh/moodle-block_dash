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
 * Announcements widget: the latest posts of the Announcements forums of the user's courses and of the site.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\widget\announcements;

use block_dash\local\widget\glance_widget;
use moodle_url;

/**
 * Announcements widget: the latest posts of the Announcements forums of the user's courses and of the site.
 *
 * On a course page only those of that course. Only discussions the user may see count: of forums the user can see
 * and view discussions of, of the user's groups in forums with separate groups, and within their display period.
 *
 * @package    block_dash
 */
class announcements_widget extends glance_widget {
    /** Number of posts shown by default. */
    public const DEFAULT_POSTS = 5;

    /**
     * Short name of the widget.
     *
     * @return string
     */
    public static function get_shortname(): string {
        return 'announcements';
    }

    /**
     * Layout of the widget.
     *
     * @return announcements_layout
     */
    public function layout() {
        return new announcements_layout($this);
    }

    /**
     * Number of posts the widget shows.
     *
     * @return int
     */
    public function get_number_of_posts(): int {
        return $this->get_int_preference('numposts', self::DEFAULT_POSTS, 1, 20);
    }

    /**
     * Setting of the number of posts.
     *
     * @param \MoodleQuickForm $mform
     */
    protected function add_settings(\MoodleQuickForm $mform): void {
        $options = array_combine(range(1, 20), range(1, 20));
        $mform->addElement(
            'select',
            'config_preferences[numposts]',
            get_string('widget:announcements:numposts', 'block_dash'),
            $options
        );
        $mform->setType('config_preferences[numposts]', PARAM_INT);
        $mform->setDefault('config_preferences[numposts]', self::DEFAULT_POSTS);
    }

    /**
     * Announcements forums the user can read, with the SQL condition of the discussions they may see in each.
     *
     * @param int $userid
     * @return array [forums keyed by id, each with cm, course, tracked and where; SQL; params]
     */
    public function get_forums(int $userid): array {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/mod/forum/lib.php');

        $user = $userid == $USER->id ? $USER : \core_user::get_user($userid, '*', MUST_EXIST);

        if ($course = $this->get_page_course()) {
            $courses = [$course->id => $course];
        } else {
            $courses = isloggedin() ? enrol_get_my_courses() : [];
            $courses[SITEID] = get_site();
        }
        if (!$courses) {
            return [[], '', []];
        }

        [$insql, $params] = $DB->get_in_or_equal(array_keys($courses), SQL_PARAMS_NAMED, 'c');
        $params['type'] = 'news';
        $records = $DB->get_records_select('forum', "type = :type AND course $insql", $params);

        $forums = $where = [];
        $params = [];
        $now = time();
        foreach ($records as $forum) {
            $modinfo = get_fast_modinfo($forum->course, $userid);
            $cm = $modinfo->instances['forum'][$forum->id] ?? null;
            if (!$cm || !$cm->uservisible || !has_capability('mod/forum:viewdiscussion', $cm->context, $userid)) {
                continue;
            }

            $i = count($forums);
            $condition = "d.forum = :forum$i";
            $params["forum$i"] = $forum->id;
            if (
                groups_get_activity_groupmode($cm) == SEPARATEGROUPS
                && !has_capability('moodle/site:accessallgroups', $cm->context, $userid)
            ) {
                $groups = array_keys(groups_get_all_groups($forum->course, $userid, $cm->groupingid, 'g.id'));
                if ($groups) {
                    [$groupsql, $groupparams] = $DB->get_in_or_equal($groups, SQL_PARAMS_NAMED, "g{$i}_");
                    $condition .= " AND (d.groupid = -1 OR d.groupid $groupsql)";
                    $params += $groupparams;
                } else {
                    $condition .= ' AND d.groupid = -1';
                }
            }
            if (!has_capability('mod/forum:viewhiddentimedposts', $cm->context, $userid)) {
                $condition .= " AND ((d.timestart <= :start$i AND (d.timeend = 0 OR d.timeend > :end$i)) OR d.userid = :user$i)";
                $params += ["start$i" => $now, "end$i" => $now, "user$i" => $userid];
            }
            $where[] = "($condition)";

            $forum->cm = $cm;
            $forum->tracked = forum_tp_is_tracked($forum, $user);
            $forum->coursename = format_string(
                $courses[$forum->course]->fullname,
                true,
                ['context' => $cm->context->get_course_context()]
            );
            $forums[$forum->id] = $forum;
        }

        return [$forums, $where ? '(' . implode(' OR ', $where) . ')' : '', $params];
    }

    /**
     * Data of the widget.
     *
     * @return array
     */
    protected function get_glance_data(): array {
        global $CFG, $DB, $USER;

        [$forums, $where, $params] = $this->get_forums($USER->id);
        if (!$forums) {
            return [];
        }

        $trackedids = array_keys(array_filter($forums, function ($forum) {
            return $forum->tracked;
        }));
        $cutoff = time() - ($CFG->forum_oldpostdays ?? 14) * DAYSECS;
        $params += ['userid' => $USER->id, 'cutoff' => $cutoff];

        $userfields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $posttime = 'CASE WHEN d.timestart > p.created THEN d.timestart ELSE p.created END';
        $posts = $DB->get_records_sql(
            "SELECT d.id, d.forum, d.course, p.subject, p.modified, $posttime AS posttime, fr.id AS readid, p.userid AS authorid,
                    $userfields
               FROM {forum_discussions} d
               JOIN {forum_posts} p ON p.id = d.firstpost AND p.deleted = 0
               JOIN {user} u ON u.id = p.userid
          LEFT JOIN {forum_read} fr ON fr.postid = p.id AND fr.userid = :userid
              WHERE $where
           ORDER BY posttime DESC, d.id DESC",
            $params,
            0,
            $this->get_number_of_posts()
        );
        if (!$posts) {
            return [];
        }

        $unread = 0;
        if ($trackedids) {
            [$trackedsql, $trackedparams] = $DB->get_in_or_equal($trackedids, SQL_PARAMS_NAMED, 'tr');
            $unread = $DB->count_records_sql(
                "SELECT COUNT(d.id)
                   FROM {forum_discussions} d
                   JOIN {forum_posts} p ON p.id = d.firstpost AND p.deleted = 0
              LEFT JOIN {forum_read} fr ON fr.postid = p.id AND fr.userid = :userid
                  WHERE $where AND d.forum $trackedsql AND fr.id IS NULL AND p.modified >= :cutoff",
                $params + $trackedparams
            );
        }

        $items = [];
        foreach ($posts as $post) {
            $forum = $forums[$post->forum];
            $author = (object) ['id' => $post->authorid];
            foreach (\core_user\fields::get_name_fields() as $field) {
                $author->$field = $post->$field;
            }
            $coursecontext = $forum->cm->context->get_course_context();
            $items[] = [
                'id' => $post->id,
                'subject' => format_string($post->subject, true, ['context' => $forum->cm->context]),
                'url' => (new moodle_url('/mod/forum/discuss.php', ['d' => $post->id]))->out(false),
                'coursename' => $forum->coursename,
                'author' => fullname($author, has_capability('moodle/site:viewfullnames', $coursecontext)),
                'when' => self::relative_time((int) $post->posttime),
                'date' => userdate($post->posttime, get_string('strftimedatetimeshort', 'langconfig')),
                'unread' => $forum->tracked && empty($post->readid) && $post->modified >= $cutoff,
            ];
        }

        $data = [
            'posts' => $items,
            'unread' => $unread,
            'unreadtext' => $unread ? get_string('widget:announcements:unread', 'block_dash', $unread) : '',
        ];
        if ($olderurl = $this->get_older_url($forums)) {
            $data['olderurl'] = $olderurl->out(false);
        }
        return $data;
    }

    /**
     * Where to read older announcements: the forum of the course of the page, or the site's.
     *
     * @param array $forums Forums the user can read.
     * @return moodle_url|null
     */
    protected function get_older_url(array $forums): ?moodle_url {
        $courseid = ($course = $this->get_page_course()) ? $course->id : SITEID;
        foreach ($forums as $forum) {
            if ($forum->course == $courseid) {
                return new moodle_url('/mod/forum/view.php', ['id' => $forum->cm->id]);
            }
        }
        return null;
    }
}
