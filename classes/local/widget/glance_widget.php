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
 * Base of the widgets that show the current user's own situation at a glance.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\widget;

use block_dash\local\data_source\form\preferences_form;

/**
 * Base of the widgets that show the current user's own situation at a glance.
 *
 * They read Moodle's own data only, have next to no settings and build their data once per request. Whether the block
 * is on a course page or on the dashboard or front page is told by the context of the page the block is on.
 *
 * @package    block_dash
 */
abstract class glance_widget extends abstract_widget {
    /** @var bool Whether the data has been built. */
    protected $built = false;

    /**
     * Short name of the widget, used for its preferences, template and strings.
     *
     * @return string
     */
    abstract public static function get_shortname(): string;

    /**
     * Data of the widget for the current user, or an empty array when there is nothing to show.
     *
     * @return array
     */
    abstract protected function get_glance_data(): array;

    /**
     * Name of the widget.
     *
     * @return string
     */
    public function get_name() {
        return get_string('widget:' . static::get_shortname(), 'block_dash');
    }

    /**
     * The widgets don't use the query builder.
     *
     * @return bool
     */
    public function supports_query() {
        return false;
    }

    /**
     * Preferences of the widget before the block's own.
     *
     * @return array
     */
    public function widget_preferences() {
        return [
            'datasource' => static::get_shortname(),
            'layout' => static::get_shortname(),
        ];
    }

    /**
     * Build the data once.
     *
     * @return array
     */
    public function build_widget() {
        if (!$this->built) {
            $this->data = $this->get_glance_data();
            $this->built = true;
        }
        return $this->data;
    }

    /**
     * Data used to render the widget.
     *
     * @return array
     */
    public function get_widget_data() {
        return $this->build_widget();
    }

    /**
     * Forget the built data, so that the next call builds it again, e.g. for another user.
     */
    public function reset(): void {
        $this->built = false;
        $this->data = [];
    }

    /**
     * Course of the page the block is on, or null on the dashboard, the front page and other pages outside a course.
     *
     * @return \stdClass|null
     */
    public function get_page_course(): ?\stdClass {
        $coursecontext = $this->get_context()->get_course_context(false);
        if (!$coursecontext || $coursecontext->instanceid == SITEID) {
            return null;
        }
        return get_course($coursecontext->instanceid);
    }

    /**
     * Whether the block shows nothing at all to the current user, whatever its setting to hide when empty, as for
     * those the widget is of no use to. Editing users still see the block.
     *
     * @return bool
     */
    public function is_hidden(): bool {
        return false;
    }

    /**
     * Message shown when the widget has nothing to show, unless the block has an empty state of its own.
     *
     * @return string HTML
     */
    public function get_empty_message(): string {
        return \html_writer::tag('p', get_string('widget:' . static::get_shortname() . ':empty', 'block_dash'), [
            'class' => 'text-muted mb-0',
        ]);
    }

    /**
     * Elements of the widget's own settings on the General tab.
     *
     * @param \MoodleQuickForm $mform
     */
    protected function add_settings(\MoodleQuickForm $mform): void {
    }

    /**
     * Preference form: the name of the widget and its own settings.
     *
     * @param \moodleform $form
     * @param \MoodleQuickForm $mform
     */
    public function build_preferences_form(\moodleform $form, \MoodleQuickForm $mform) {
        if ($form->get_tab() == preferences_form::TAB_GENERAL) {
            $mform->addElement('static', 'data_source_name', get_string('widget', 'block_dash'), $this->get_name());
            $this->add_settings($mform);
        }
    }

    /**
     * The widgets only need the General tab.
     *
     * @return array
     */
    public function get_preferences_form_tabs(): array {
        return [preferences_form::TAB_GENERAL];
    }

    /**
     * A whole number preference within bounds, or its default.
     *
     * @param string $name
     * @param int $default
     * @param int $min
     * @param int $max
     * @return int
     */
    protected function get_int_preference(string $name, int $default, int $min, int $max): int {
        $value = $this->get_preferences($name);
        if ($value === null || $value === '' || !is_numeric($value)) {
            return $default;
        }
        return max($min, min($max, (int) $value));
    }

    /**
     * A time relative to now, such as "in 3 days" or "2 hours ago", in the largest unit that fits.
     *
     * @param int $time
     * @param int|null $now
     * @return string
     */
    public static function relative_time(int $time, ?int $now = null): string {
        $now = $now ?? time();
        $diff = $time - $now;
        if (abs($diff) < MINSECS) {
            return get_string('glance:justnow', 'block_dash');
        }
        return get_string($diff < 0 ? 'glance:ago' : 'glance:in', 'block_dash', self::period(abs($diff)));
    }

    /**
     * A period in the largest unit that fits, such as "3 days" or "2 hours".
     *
     * @param int $seconds At least a minute.
     * @return string
     */
    public static function period(int $seconds): string {
        foreach ([YEARSECS, DAYSECS, HOURSECS, MINSECS] as $unit) {
            if ($seconds >= $unit) {
                break;
            }
        }
        return format_time(max(1, (int) floor($seconds / $unit)) * $unit);
    }

    /**
     * Number of days, as in "3 days", rounding up.
     *
     * @param int $seconds
     * @return string
     */
    public static function days_period(int $seconds): string {
        return format_time(max(1, (int) ceil($seconds / DAYSECS)) * DAYSECS);
    }

    /**
     * Progress of a user in the activities of a course that have completion and that the user can see.
     *
     * Core's own progress counts activities the user can't see too (MDL-60912). Here only those count that are
     * visible and available to the user.
     *
     * @param \stdClass $course
     * @param int $userid
     * @return array|null ['total', 'done', 'percent', 'next' => cm_info|null], or null when completion is off.
     */
    public static function get_completion_progress(\stdClass $course, int $userid): ?array {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');

        $completion = new \completion_info($course);
        if (!$completion->is_enabled()) {
            return null;
        }

        $modinfo = get_fast_modinfo($course, $userid);
        $total = $done = 0;
        $next = null;
        foreach ($modinfo->get_cms() as $cm) {
            if ($cm->completion == COMPLETION_TRACKING_NONE || !$cm->uservisible || $cm->deletioninprogress) {
                continue;
            }
            $total++;
            $data = $completion->get_data($cm, true, $userid);
            if (in_array($data->completionstate, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS])) {
                $done++;
            } else if (!$next) {
                $next = $cm;
            }
        }

        return [
            'total' => $total,
            'done' => $done,
            'percent' => $total ? (int) floor($done * 100 / $total) : 0,
            'next' => $next,
        ];
    }

    /**
     * Name, link and icon of a course module for the templates.
     *
     * @param \cm_info $cm
     * @return array
     */
    protected static function export_cm(\cm_info $cm): array {
        $url = $cm->url ?? new \moodle_url('/course/view.php', ['id' => $cm->course], 'module-' . $cm->id);
        return [
            'id' => $cm->id,
            'name' => $cm->get_formatted_name(),
            'url' => $url->out(false),
            'iconurl' => $cm->get_icon_url()->out(false),
            'modname' => get_string('modulename', $cm->modname),
        ];
    }
}
