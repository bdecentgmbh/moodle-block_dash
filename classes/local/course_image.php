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

namespace block_dash\local;

use moodle_url;

/**
 * The image Dash shows for a course.
 *
 * @package    block_dash
 * @copyright  2026 bdecent GmbH <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_image {
    /**
     * The course's own image; else the image set in Dash's settings; else Moodle's generated pattern for the course, as
     * on the My courses page, so that every course has an image.
     *
     * @param \stdClass $course Course record.
     * @return string URL of the image, a data URL for the generated pattern.
     */
    public static function get_url(\stdClass $course): string {
        global $CFG, $OUTPUT;

        require_once($CFG->dirroot . '/course/lib.php');

        $image = \core_course\external\course_summary_exporter::get_course_image($course);
        if ($image) {
            return (string) $image;
        }
        if (($filename = get_config('local_dash', 'courseimage')) != '') {
            return moodle_url::make_pluginfile_url(
                \context_system::instance()->id,
                'local_dash',
                'courseimage',
                null,
                null,
                $filename
            )->out(false);
        }
        return $OUTPUT->get_generated_image_for_id($course->id);
    }
}
