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

namespace block_dash\local\widget\contacts;

/**
 * Tests the contacts the My contacts widget suggests.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\local\widget\contacts\contacts_widget
 */
final class suggestions_test extends \advanced_testcase {
    public function test_suggestions_are_limited_per_source(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/cohort/lib.php');
        $this->resetAfterTest();

        set_config('suggestinterests', 1, 'block_dash');
        set_config('suggestcohort', 1, 'block_dash');
        set_config('suggestgroups', 2, 'block_dash');

        $generator = $this->getDataGenerator();
        $current = $generator->create_user();
        $users = [];
        foreach (['a', 'b', 'c', 'd', 'e', 'x'] as $key) {
            $users[$key] = $generator->create_user(['firstname' => strtoupper($key)]);
        }

        foreach ([$current, $users['b'], $users['x']] as $user) {
            \core_tag_tag::set_item_tags('core', 'user', $user->id, \context_user::instance($user->id), ['Python']);
        }

        $cohort = $generator->create_cohort();
        foreach ([$current, $users['a'], $users['e']] as $user) {
            cohort_add_member($cohort->id, $user->id);
        }

        $course = $generator->create_course();
        $visible = $generator->create_group(['courseid' => $course->id, 'name' => 'Visible']);
        $own = $generator->create_group(['courseid' => $course->id, 'name' => 'Own', 'visibility' => GROUPS_VISIBILITY_OWN]);
        foreach ([$current, $users['a'], $users['b'], $users['c']] as $user) {
            $generator->enrol_user($user->id, $course->id);
            $generator->create_group_member(['groupid' => $visible->id, 'userid' => $user->id]);
        }
        foreach ([$current, $users['d']] as $user) {
            $generator->enrol_user($user->id, $course->id);
            $generator->create_group_member(['groupid' => $own->id, 'userid' => $user->id]);
        }

        $this->setUser($current);
        $widget = new contacts_widget(\context_system::instance());
        $widget->include_suggest_contacts();
        $suggestions = (new \ReflectionProperty($widget, 'data'))->getValue($widget)['suggestions'];

        $suggested = [];
        foreach ($suggestions as $suggestion) {
            $suggested[$suggestion->firstname] = count($suggestion->suggestinfo);
        }
        ksort($suggested);
        // B shares the interest, A the cohort, C only the visible group, which A and B are in too.
        $this->assertSame(['A' => 2, 'B' => 2, 'C' => 1], $suggested);
    }
}
