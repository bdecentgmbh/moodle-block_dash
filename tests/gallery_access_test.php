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

use block_dash\gallery\embed_block;
use block_dash\gallery\gallery;
use block_dash\local\data_source\data_source_factory;
use block_dash\local\data_source\users_data_source;
use block_dash\local\gallery\host_block;
use block_dash\local\porter;

/**
 * Tests that gallery items and their host blocks show no more than the block's form would let the user set up.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\local\gallery\host_block
 * @covers     \block_dash\gallery\item
 * @covers     \block_dash\gallery\embed_block
 */
final class gallery_access_test extends \advanced_testcase {
    /**
     * Load the fixtures.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        require_once($CFG->dirroot . '/blocks/dash/lib.php');
        require_once($CFG->dirroot . '/blocks/dash/tests/fixtures/porter_sensitive_data_source.php');
    }

    /**
     * Forget the registered test data source.
     */
    protected function tearDown(): void {
        data_source_factory::reset();
        porter_sensitive_data_source::$allowed = true;
        parent::tearDown();
    }

    /**
     * Register the data source with sensitive data.
     */
    private function register_sensitive_data_source(): void {
        data_source_factory::exists(porter_sensitive_data_source::class);
        $registry = new \ReflectionProperty(data_source_factory::class, 'datasourceregistry');
        $entries = $registry->getValue(null);
        $entries[porter_sensitive_data_source::class] = [
            'identifier' => porter_sensitive_data_source::class,
            'name' => 'Sensitive',
        ];
        $registry->setValue(null, $entries);
    }

    /**
     * A site item of a block of the data source, with the preferences.
     *
     * @param string $shortname
     * @param string $datasource
     * @param array $preferences
     * @return \block_dash\gallery\item
     */
    private function create_item(string $shortname, string $datasource, array $preferences = []) {
        $block = $this->getDataGenerator()->get_plugin_generator('block_dash')->create_dash_block([
            'configdata' => (object) ['title' => $shortname, 'data_source_idnumber' => $datasource,
                'preferences' => $preferences + ['exportdata' => 1]],
        ]);
        return gallery::create_site_item($shortname, $shortname, '', porter::export($block));
    }

    /**
     * Host blocks are no blocks anyone sees: they can't be loaded, downloaded or configured by their id.
     */
    public function test_host_block_is_refused(): void {
        global $PAGE;
        $item = $this->create_item('users', users_data_source::class);
        $host = host_block::get($item);

        $this->assertTrue(host_block::is_host($host->instance));
        $this->assertSame(0, $host->config->preferences['exportdata']);
        try {
            block_dash_get_block_instance_by_context($host->context);
            $this->fail('A host block was loaded by its context.');
        } catch (\moodle_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        $this->expectException(\moodle_exception::class);
        external::get_block_content($host->instance->id, '', 0, null, null);
    }

    /**
     * Items are offered only with data sources the block's form would offer the user.
     */
    public function test_can_use_follows_the_block_form(): void {
        $this->register_sensitive_data_source();
        $item = $this->create_item('sensitive', porter_sensitive_data_source::class);
        $context = \context_system::instance();

        $this->assertTrue($item->can_use($context));
        porter_sensitive_data_source::$allowed = false;
        $this->assertFalse($item->can_use($context));
    }

    /**
     * Items with sensitive data aren't embedded, as embeds have no audience to restrict.
     */
    public function test_sensitive_items_are_not_embedded(): void {
        global $DB;
        $this->register_sensitive_data_source();
        $item = $this->create_item('sensitive', porter_sensitive_data_source::class);
        $DB->set_field('block_dash_gallery', 'embeddable', 1, ['shortname' => 'sensitive']);
        $item = gallery::get_item('sensitive');

        $this->assertTrue($item->is_embeddable());
        $this->assertTrue($item->has_sensitive_data());
        $this->assertFalse($item->can_embed(\context_system::instance()));
    }

    /**
     * Previews and embeds show the data of all courses only to users who could see it.
     */
    public function test_embed_keeps_all_courses_only_when_allowed(): void {
        global $PAGE;
        $this->register_sensitive_data_source();
        $item = $this->create_item('sensitive', porter_sensitive_data_source::class, ['datascope' => 'site']);
        $course = $this->getDataGenerator()->create_course();

        $block = embed_block::create($item, \context_course::instance($course->id), $PAGE);
        $this->assertSame('course', $block->config->preferences['datascope']);
    }
}
