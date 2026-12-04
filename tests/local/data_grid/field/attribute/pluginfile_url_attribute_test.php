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

namespace block_dash\local\data_grid\field\attribute;

use block_dash\local\registry\registry;

/**
 * Tests the URL of a file of a plugin, from values of the row.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\local\data_grid\field\attribute\pluginfile_url_attribute
 */
final class pluginfile_url_attribute_test extends \advanced_testcase {
    /**
     * The image of a badge, as a definition would name it, is the URL that the badges addon builds with a query per row.
     */
    public function test_badge_image(): void {
        $registry = registry::instance();
        $attribute = $registry->create_attribute('pluginfile_url', [
            'component' => 'badges',
            'filearea' => 'badgeimage',
            'filename' => 'f1',
            'contextid_field' => 'bd_contextid',
        ]);
        $record = (object) ['bd_contextid' => \context_system::instance()->id, 'bd_id' => 12];
        $expected = \moodle_url::make_pluginfile_url(\context_system::instance()->id, 'badges', 'badgeimage', 12, '/', 'f1', false);
        $this->assertSame($expected->out(false), $attribute->transform_data(12, $record)->out(false));
    }

    /**
     * Item id and file name can come from fields of the row, and the file path from the options.
     */
    public function test_fields_of_the_row(): void {
        $attribute = new pluginfile_url_attribute([
            'component' => 'mod_resource',
            'filearea' => 'content',
            'filepath' => '/docs/',
            'contextid_field' => 'ctx',
            'itemid_field' => 'item',
            'filename_field' => 'name',
        ]);
        $url = $attribute->transform_data('ignored', (object) ['ctx' => 5, 'item' => 0, 'name' => 'a b.pdf']);
        $this->assertStringEndsWith('/pluginfile.php/5/mod_resource/content/0/docs/a%20b.pdf', $url->out(false));
    }

    /**
     * A row without a context or file name has no URL, and a malformed component none either.
     */
    public function test_missing_values(): void {
        $options = ['component' => 'badges', 'filearea' => 'badgeimage', 'filename' => 'f1', 'contextid_field' => 'ctx'];
        $this->assertNull((new pluginfile_url_attribute($options))->transform_data(1, (object) ['ctx' => null]));
        $this->assertNull((new pluginfile_url_attribute(['filename' => ''] + $options))
            ->transform_data(1, (object) ['ctx' => 1]));
        $this->assertNull((new pluginfile_url_attribute(['component' => '../x'] + $options))
            ->transform_data(1, (object) ['ctx' => 1]));
    }
}
