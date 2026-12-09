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

use block_dash\gallery\feature_item;
use block_dash\gallery\gallery;
use block_dash\local\chooser;

/**
 * The feature chooser of new blocks.
 *
 * @package    block_dash
 * @copyright  2026 bdecent GmbH <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\local\chooser
 * @covers     \block_dash\gallery\feature_item
 * @covers     \block_dash\external\chooser_star
 */
final class chooser_test extends \advanced_testcase {
    /**
     * This method is called before each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        gallery::purge_shipped_items();
    }

    /**
     * The kind of page comes from the page type, and for a course's own pages from the page's course.
     */
    public function test_get_place(): void {
        $course = $this->getDataGenerator()->create_course();
        $page = function (string $pagetype, ?\stdClass $course = null): \moodle_page {
            $page = new \moodle_page();
            if ($course) {
                $page->set_course($course);
            } else {
                $page->set_context(\context_system::instance());
            }
            $page->set_pagetype($pagetype);
            return $page;
        };
        $this->assertSame('frontpage', chooser::get_place($page('site-index')));
        $this->assertSame('dashboard', chooser::get_place($page('my-index')));
        $this->assertSame('dashboard', chooser::get_place($page('dashaddon-dashboard-learners')));
        $this->assertSame('course', chooser::get_place($page('course-view-topics', $course)));
        $this->assertSame('course', chooser::get_place($page('enrol-index', $course)), 'A course\'s own page');
        $this->assertSame('profile', chooser::get_place($page('user-profile')));
        $this->assertSame('category', chooser::get_place($page('course-index-category')));
        $this->assertSame(chooser::PLACE_OTHER, chooser::get_place($page('admin-setting-blocksettingdash')));
    }

    /**
     * Widgets with a ready-made setup are offered once, data sources as items of their own; hidden items aren't.
     */
    public function test_get_items(): void {
        $items = chooser::get_items(\context_system::instance());

        $this->assertArrayHasKey('block_dash:due-soon', $items);
        $this->assertArrayNotHasKey('feature:block_dash\local\widget\duesoon\duesoon_widget', $items, 'Once, by its setup');
        $users = 'feature:block_dash\local\data_source\users_data_source';
        $this->assertArrayHasKey($users, $items);
        $this->assertInstanceOf(feature_item::class, $items[$users]);
        $this->assertSame('build', chooser::get_kind($items[$users]));
        $this->assertSame('basic', chooser::get_product($items[$users]));
        $this->assertSame('ready', chooser::get_kind($items['block_dash:due-soon']));
        $this->assertFalse($items[$users]->is_embeddable());

        set_config('chooserhidden', 'block_dash:due-soon,' . $users, 'block_dash');
        $items = chooser::get_items(\context_system::instance());
        $this->assertArrayNotHasKey('block_dash:due-soon', $items);
        $this->assertArrayNotHasKey($users, $items);
        $this->assertNull(chooser::get_item($users, \context_system::instance()));
        $this->assertArrayHasKey($users, chooser::get_items(\context_system::instance(), false), 'For the settings');
    }

    /**
     * A feature item sets up a block with its data source alone.
     */
    public function test_use_feature_item(): void {
        $course = $this->getDataGenerator()->create_course();
        $block = $this->getDataGenerator()->get_plugin_generator('block_dash')->create_dash_block([
            'parentcontextid' => \context_course::instance($course->id)->id,
            'configdata' => (object) [],
        ]);
        $instance = block_instance('dash', $block->instance);
        $users = 'feature:block_dash\local\data_source\users_data_source';
        $item = chooser::get_item($users, $instance->context->get_parent_context());
        $this->assertNotNull($item);
        gallery::copy_into_block($item, $instance);

        $instance = block_instance('dash', $GLOBALS['DB']->get_record('block_instances', ['id' => $block->instance->id]));
        $this->assertSame('block_dash\local\data_source\users_data_source', $instance->config->data_source_idnumber);
    }

    /**
     * Suggestions follow the recommendations of the page, Dash's defaults or the admin's; the chooser lists starred
     * items first, then the suggestions in their order.
     */
    public function test_suggestions_and_stars(): void {
        $items = chooser::get_items(\context_system::instance());
        $suggestions = chooser::get_suggestions('dashboard', $items);
        $this->assertSame(
            ['block_dash:my-learning', 'block_dash:continue-learning', 'block_dash:due-soon', 'block_dash:announcements'],
            array_keys($suggestions)
        );

        set_config('chooserrecommended_dashboard', 'block_dash:to-grade,missing:item,block_dash:due-soon', 'block_dash');
        $this->assertSame(
            ['block_dash:to-grade', 'block_dash:due-soon'],
            array_keys(chooser::get_suggestions('dashboard', $items)),
            'Items that aren\'t installed are left out.'
        );

        chooser::set_starred('block_dash:participants', true);
        $this->assertSame(['block_dash:participants'], chooser::get_starred($items));
        $exported = chooser::export_items($items, 'dashboard');
        $this->assertSame('block_dash:participants', $exported[0]['shortname']);
        $this->assertTrue($exported[0]['starred']);
        $this->assertSame(['block_dash:to-grade', 'block_dash:due-soon'], [$exported[1]['shortname'], $exported[2]['shortname']]);
        $this->assertSame([1, 3], [$exported[1]['recommended'], $exported[2]['recommended']]);

        chooser::set_starred('block_dash:participants', false);
        $this->assertSame([], chooser::get_starred($items));
    }

    /**
     * Only items the user may put into the block can be starred.
     */
    public function test_star_service(): void {
        $course = $this->getDataGenerator()->create_course();
        $block = $this->getDataGenerator()->get_plugin_generator('block_dash')->create_dash_block([
            'parentcontextid' => \context_course::instance($course->id)->id,
            'configdata' => (object) [],
        ]);
        $result = \block_dash\external\chooser_star::execute($block->instance->id, 'block_dash:course-team', true);
        $this->assertTrue($result['starred']);
        $this->assertSame(['block_dash:course-team'], chooser::get_starred(chooser::get_items(\context_system::instance())));

        $this->expectException(\moodle_exception::class);
        \block_dash\external\chooser_star::execute($block->instance->id, 'missing:item', true);
    }
}
