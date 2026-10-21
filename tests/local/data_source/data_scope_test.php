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

namespace block_dash\local\data_source;

/**
 * Tests the data scope of data sources: which context's data a block shows.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\local\data_source\abstract_data_source
 */
final class data_scope_test extends \advanced_testcase {
    /**
     * Creates a Dash block with the users data source.
     *
     * @param \context $parent
     * @param array $preferences
     * @return users_data_source
     */
    protected function create_data_source(\context $parent, array $preferences = []): users_data_source {
        global $DB;

        $id = $DB->insert_record('block_instances', (object) [
            'blockname' => 'dash',
            'parentcontextid' => $parent->id,
            'showinsubcontexts' => 0,
            'pagetypepattern' => '*',
            'defaultregion' => 'side-pre',
            'defaultweight' => 0,
            'configdata' => base64_encode(serialize((object) [
                'data_source_idnumber' => users_data_source::class,
                'preferences' => $preferences,
            ])),
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $block = block_instance_by_id($id);

        return \block_dash\local\block_builder::create($block)->get_configuration()->get_data_source();
    }

    public function test_course_scope_by_placement(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $coursecontext = \context_course::instance($course->id);

        $incourse = $this->create_data_source($coursecontext);
        $this->assertEquals($coursecontext->id, $incourse->get_data_scope_context()->id);
        $this->assertEquals(\context_system::instance()->id, $incourse->get_data_scope_context('site')->id);

        $sitewide = $this->create_data_source($coursecontext, ['datascope' => 'site']);
        $this->assertEquals(\context_system::instance()->id, $sitewide->get_data_scope_context()->id);

        $user = $this->getDataGenerator()->create_user();
        $ondashboard = $this->create_data_source(\context_user::instance($user->id));
        $this->assertEquals(\context_system::instance()->id, $ondashboard->get_data_scope_context()->id);
    }

    public function test_defaults(): void {
        $this->resetAfterTest();
        $source = $this->create_data_source(\context_system::instance());

        $this->assertFalse($source->has_sensitive_data());
        $this->assertTrue($source->can_configure());
    }
}
