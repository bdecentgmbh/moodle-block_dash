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

/**
 * Tests text of the database shown as Moodle formats it.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\local\data_grid\field\attribute\formatted_text_attribute
 */
final class formatted_text_attribute_test extends \advanced_testcase {
    /**
     * The text in its format and context, with the links to its files.
     */
    public function test_category_description(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $attribute = new formatted_text_attribute([
            'format_field' => 'cc_descriptionformat',
            'contextlevel' => 'coursecat',
            'context_field' => 'cc_id',
            'component' => 'coursecat',
            'filearea' => 'description',
        ]);
        $record = (object) ['cc_id' => $category->id, 'cc_descriptionformat' => FORMAT_HTML];

        $html = $attribute->transform_data('<p>Hello <img src="@@PLUGINFILE@@/a.png"></p><script>x</script>', $record);
        $context = \context_coursecat::instance($category->id);
        $this->assertStringContainsString('<p>Hello', $html);
        $this->assertStringContainsString("/pluginfile.php/{$context->id}/coursecat/description/a.png", $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertTrue($attribute->returns_html());
        $this->assertSame('', $attribute->transform_data(null, $record));
    }

    /**
     * Without a format the text is Moodle's own format; without a context, the system's.
     */
    public function test_defaults(): void {
        $attribute = new formatted_text_attribute([]);
        $this->assertStringContainsString('text_to_html', $attribute->transform_data("Line\nNext", new \stdClass()));
    }
}
