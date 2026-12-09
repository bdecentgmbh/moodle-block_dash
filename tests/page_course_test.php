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

use block_dash\local\block_builder;
use block_dash\local\data_source\users_data_source;
use block_dash\local\widget\courseteam\courseteam_widget;

/**
 * The course a block is shown in comes from its page, where the block's own context is outside the course.
 *
 * A course's enrolment page is in the course's category, and a block of a category or the site is shown on the pages
 * of its courses. There the "current course" is the course of the page.
 *
 * @package    block_dash
 * @copyright  2026 bdecent GmbH <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\local\data_source\abstract_data_source::get_page_course
 * @covers     \block_dash\local\data_grid\filter\filter::get_course_context
 * @covers     \block_dash\local\data_grid\filter\current_course_condition
 * @covers     \block_dash\local\data_grid\filter\current_course_context_condition
 * @covers     \block_dash\external::get_block_content
 * @covers     \block_dash\external::get_block_pagination
 */
final class page_course_test extends \advanced_testcase {
    /**
     * A Dash block in a context, on a page with that context and, if given, a course.
     *
     * @param string $datasource Data source or widget of the block.
     * @param \context $context Parent context of the block, also the context of the page.
     * @param \stdClass|null $course Course of the page.
     * @return \block_base
     */
    private function create_block(string $datasource, \context $context, ?\stdClass $course = null): \block_base {
        global $DB;

        $block = $this->getDataGenerator()->get_plugin_generator('block_dash')->create_dash_block([
            'parentcontextid' => $context->id,
            'pagetypepattern' => 'enrol-index',
            'showinsubcontexts' => 0,
            'configdata' => (object) ['data_source_idnumber' => $datasource, 'preferences' => [], 'hide_when_empty' => 0],
        ]);
        $page = new \moodle_page();
        if ($course) {
            $page->set_course($course);
        }
        $page->set_context($context);
        $page->set_pagetype('enrol-index');
        $page->set_url(new \moodle_url('/enrol/index.php', ['id' => $course->id ?? SITEID]));
        return block_instance('dash', $DB->get_record('block_instances', ['id' => $block->instance->id]), $page);
    }

    /**
     * The data source of a block.
     *
     * @param \block_base $block
     * @return \block_dash\local\data_source\data_source_interface
     */
    private function data_source(\block_base $block) {
        return block_builder::create($block)->get_configuration()->get_data_source();
    }

    /**
     * On a course's enrolment page, whose context is the course's category, the block's data source and its "current
     * course" conditions find the course of the page.
     */
    public function test_enrolment_page(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $categorycontext = \context_coursecat::instance($category->id);

        $datasource = $this->data_source($this->create_block(users_data_source::class, $categorycontext, $course));
        $this->assertEquals($course->id, $datasource->get_page_course()->id);
        $filters = $datasource->get_filter_collection();
        $this->assertEquals([$course->id], $filters->get_filter('current_course')->get_values());
        $this->assertEquals(
            \context_course::instance($course->id)->id,
            $filters->get_filter('current_course')->get_course_context()->id
        );

        // The same block on a page of the category without a course knows no course.
        $datasource = $this->data_source($this->create_block(users_data_source::class, $categorycontext));
        $this->assertNull($datasource->get_page_course());
        $this->assertEquals([null], $datasource->get_filter_collection()->get_filter('current_course')->get_values());
    }

    /**
     * A block of the site shown on a course's page finds that course; on a page of the site it finds none, and the
     * condition keeps the site course as before.
     */
    public function test_site_block(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $systemcontext = \context_system::instance();

        $datasource = $this->data_source($this->create_block(users_data_source::class, $systemcontext, $course));
        $this->assertEquals($course->id, $datasource->get_page_course()->id);
        $this->assertEquals([$course->id], $datasource->get_filter_collection()->get_filter('current_course')->get_values());

        $frontpage = \context_course::instance(SITEID);
        $datasource = $this->data_source($this->create_block(users_data_source::class, $frontpage, get_site()));
        $this->assertNull($datasource->get_page_course());
        $this->assertEquals([SITEID], $datasource->get_filter_collection()->get_filter('current_course')->get_values());
    }

    /**
     * The course team widget on a course's enrolment page shows the team of that course.
     */
    public function test_course_team_on_enrolment_page(): void {
        global $DB;
        $this->resetAfterTest();

        $editingteacher = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        set_config('coursecontact', $editingteacher);
        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($this->getDataGenerator()->create_user());

        $block = $this->create_block(courseteam_widget::class, \context_coursecat::instance($category->id), $course);
        $widget = $this->data_source($block);
        $roles = $widget->build_widget()['roles'];
        $this->assertCount(1, $roles);
        $this->assertEquals([$teacher->id], array_column($roles[0]['users'], 'id'));
    }

    /**
     * The block content service takes the course a page names only if it is within the page's context and visible.
     */
    public function test_block_content_page_course(): void {
        global $PAGE;
        $this->resetAfterTest();

        $category = $this->getDataGenerator()->create_category();
        $other = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $elsewhere = $this->getDataGenerator()->create_course(['category' => $other->id]);
        $hidden = $this->getDataGenerator()->create_course(['category' => $category->id, 'visible' => 0]);
        $categorycontext = \context_coursecat::instance($category->id);
        $block = $this->create_block(courseteam_widget::class, $categorycontext, $course);
        $this->setUser($this->getDataGenerator()->create_user());

        $method = new \ReflectionMethod(external::class, 'get_block_page');
        $pagecourse = fn(int $courseid) => $method->invoke(null, $block, $categorycontext->id, $courseid)->course->id;
        $this->assertEquals($course->id, $pagecourse($course->id));
        $this->assertEquals(SITEID, $pagecourse($elsewhere->id), 'A course outside the page context is ignored.');
        $this->assertEquals(SITEID, $pagecourse($hidden->id), 'A course the user may not see is ignored.');
        $this->assertEquals(SITEID, $pagecourse(0));

        // The service renders the block for the course of its page.
        $PAGE = new \moodle_page();
        $result = external::get_block_content(
            $block->instance->id,
            '[]',
            0,
            null,
            null,
            '',
            $categorycontext->id,
            '',
            0,
            $course->id
        );
        $this->assertEquals($course->id, $PAGE->course->id);
        $this->assertStringNotContainsString(get_string('widget:courseteam:nocourse', 'block_dash'), $result['html']);
    }

    /**
     * The web services take the page's course as browsers send it: by name, after the other parameters, so that it
     * isn't taken for another argument of the functions.
     */
    public function test_web_services_page_course(): void {
        $this->resetAfterTest();

        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $categorycontext = \context_coursecat::instance($category->id);
        $block = $this->create_block(users_data_source::class, $categorycontext, $course);
        $this->setAdminUser();

        foreach ([SITEID, $course->id] as $pagecourse) {
            $args = [
                'block_instance_id' => $block->instance->id,
                'filter_form_data' => '[]',
                'page' => 0,
                'sort_field' => null,
                'sort_direction' => null,
                'pagelayout' => 'mydashboard',
                'pagecontext' => $categorycontext->id,
                'gallery_item' => '',
                'context_id' => 0,
                'page_course' => $pagecourse,
            ];
            $content = \core_external\external_api::call_external_function('block_dash_get_block_content', $args);
            $this->assertFalse($content['error'], json_encode($content['exception'] ?? null));
            $this->assertArrayHasKey('scripts', $content['data']);
            $this->assertStringContainsString('dash-table', $content['data']['html'], 'The whole block, not only its paging.');

            $paging = \core_external\external_api::call_external_function('block_dash_get_block_pagination', $args);
            $this->assertFalse($paging['error'], json_encode($paging['exception'] ?? null));
            $this->assertStringNotContainsString('dash-table', $paging['data']['html']);
        }
    }
}
