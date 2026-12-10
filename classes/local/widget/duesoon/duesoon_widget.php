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
 * Due soon widget: what the user has to do, overdue first, as the Timeline block knows it.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\widget\duesoon;

use block_dash\local\widget\glance_widget;
use core_calendar\local\event\entities\action_event_interface;
use moodle_url;

/**
 * Due soon widget: what the user has to do, overdue first, as the Timeline block knows it.
 *
 * On a course page for that course, elsewhere for all the user's courses.
 *
 * @package    block_dash
 */
class duesoon_widget extends glance_widget {
    /** Days ahead shown by default. */
    public const DEFAULT_DAYS = 7;

    /** Days back that overdue items are looked for, as in the Timeline block. */
    public const OVERDUE_DAYS = 14;

    /** Most items fetched, the most the calendar gives at once. */
    public const LIMIT = 50;

    /**
     * Short name of the widget.
     *
     * @return string
     */
    public static function get_shortname(): string {
        return 'duesoon';
    }

    /**
     * Layout of the widget.
     *
     * @return duesoon_layout
     */
    public function layout() {
        return new duesoon_layout($this);
    }

    /**
     * Days ahead the widget shows.
     *
     * @return int
     */
    public function get_days_ahead(): int {
        return $this->get_int_preference('daysahead', self::DEFAULT_DAYS, 1, 90);
    }

    /**
     * Setting of the days ahead.
     *
     * @param \MoodleQuickForm $mform
     */
    protected function add_settings(\MoodleQuickForm $mform): void {
        $options = [];
        foreach ([1, 2, 3, 5, 7, 10, 14, 21, 30, 60, 90] as $days) {
            $options[$days] = self::period($days * DAYSECS);
        }
        $mform->addElement(
            'select',
            'config_preferences[daysahead]',
            get_string('widget:duesoon:daysahead', 'block_dash'),
            $options
        );
        $mform->setType('config_preferences[daysahead]', PARAM_INT);
        $mform->setDefault('config_preferences[daysahead]', self::DEFAULT_DAYS);
        $mform->addHelpButton('config_preferences[daysahead]', 'widget:duesoon:daysahead', 'block_dash');
    }

    /**
     * Action events the user has to act on, from the course of the page or from all their courses.
     *
     * @param int $from
     * @param int $to
     * @return action_event_interface[]
     */
    public function get_events(int $from, int $to): array {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/calendar/lib.php');

        if ($course = $this->get_page_course()) {
            $events = \core_calendar\local\api::get_action_events_by_course($course, $from, $to, null, self::LIMIT);
        } else {
            $events = \core_calendar\local\api::get_action_events_by_timesort($from, $to, null, self::LIMIT, true, $USER);
        }
        return array_values(array_filter($events, function ($event) {
            return $event instanceof action_event_interface && $event->get_action()->is_actionable();
        }));
    }

    /**
     * Data of the widget.
     *
     * @return array
     */
    protected function get_glance_data(): array {
        if (!isloggedin() || isguestuser()) {
            return [];
        }
        $now = time();
        $days = $this->get_days_ahead();
        $from = usergetmidnight($now) - self::OVERDUE_DAYS * DAYSECS;
        $events = $this->get_events($from, $now + $days * DAYSECS);

        $overdue = $upcoming = [];
        foreach ($events as $event) {
            $item = $this->export_event($event, $now);
            if ($item['overdue']) {
                $overdue[] = $item;
            } else {
                $upcoming[] = $item;
            }
        }
        if (!$overdue && !$upcoming) {
            return [];
        }

        return [
            'overdue' => $overdue,
            'hasoverdue' => !empty($overdue),
            'upcoming' => $upcoming,
            'hasupcoming' => !empty($upcoming),
            'upcomingtitle' => get_string('widget:duesoon:nextdays', 'block_dash', self::period($days * DAYSECS)),
            'calendarurl' => $this->get_calendar_url()->out(false),
        ];
    }

    /**
     * An event for the template.
     *
     * @param action_event_interface $event
     * @param int $now
     * @return array
     */
    protected function export_event(action_event_interface $event, int $now): array {
        $time = $event->get_times()->get_sort_time()->getTimestamp();
        $action = $event->get_action();
        $item = [
            'name' => format_string($event->get_name()),
            'url' => $action->get_url()->out(false),
            'actionname' => $action->get_name(),
            'iconurl' => '',
            'coursename' => '',
            'overdue' => $time < $now,
            'when' => self::relative_time($time, $now),
            'date' => userdate($time, get_string('strftimedatetimeshort', 'langconfig')),
        ];

        if ($courseproxy = $event->get_course()) {
            $courseid = $courseproxy->get('id');
            $item['coursename'] = format_string(
                $courseproxy->get('fullname'),
                true,
                ['context' => \context_course::instance($courseid)]
            );
            if ($cmproxy = $event->get_course_module()) {
                $cm = get_fast_modinfo($courseid)->get_cm($cmproxy->get('id'));
                $item['name'] = $cm->get_formatted_name();
                $item['eventname'] = format_string($event->get_name(), true, ['context' => $cm->context]);
                $item['iconurl'] = $cm->get_icon_url()->out(false);
                $item['modname'] = get_string('modulename', $cm->modname);
            }
        }
        return $item;
    }

    /**
     * The calendar's upcoming view, of the course of the page or of all courses.
     *
     * @return moodle_url
     */
    protected function get_calendar_url(): moodle_url {
        $params = ['view' => 'upcoming'];
        if ($course = $this->get_page_course()) {
            $params['course'] = $course->id;
        }
        return new moodle_url('/calendar/view.php', $params);
    }

    /**
     * Message when nothing is due.
     *
     * @return string HTML
     */
    public function get_empty_message(): string {
        $html = \html_writer::tag(
            'p',
            get_string('widget:duesoon:empty', 'block_dash', self::period($this->get_days_ahead() * DAYSECS)),
            ['class' => 'text-muted']
        );
        $html .= \html_writer::link($this->get_calendar_url(), get_string('widget:duesoon:calendar', 'block_dash'));
        return $html;
    }
}
