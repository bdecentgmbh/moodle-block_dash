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

namespace block_dash;

use block_dash\local\course_image;

/**
 * The image Dash shows for a course.
 *
 * @package    block_dash
 * @copyright  2026 bdecent GmbH <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\local\course_image
 */
final class course_image_test extends \advanced_testcase {
    /**
     * The course's own image first, then Dash's default course image, then Moodle's generated pattern.
     */
    public function test_get_url(): void {
        global $CFG, $OUTPUT;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $this->assertSame($OUTPUT->get_generated_image_for_id($course->id), course_image::get_url($course));
        $this->assertStringStartsWith('data:image/svg+xml;base64,', course_image::get_url($course));

        set_config('courseimage', '/default.png', 'local_dash');
        $this->assertStringEndsWith('/local_dash/courseimage/default.png', course_image::get_url($course));

        // Another course, as Moodle caches a course's image.
        $course = $this->getDataGenerator()->create_course();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_course::instance($course->id)->id,
            'component' => 'course',
            'filearea' => 'overviewfiles',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'own.png',
        ], file_get_contents($CFG->dirroot . '/lib/tests/fixtures/gd-logo.png'));
        $this->assertStringEndsWith('/course/overviewfiles/own.png', course_image::get_url($course));
    }
}
