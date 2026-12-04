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

/**
 * Tests the design settings and the header and footer of a Dash block.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash
 * @covers     \block_dash\local\block_builder
 */
final class block_design_test extends \advanced_testcase {
    protected function setUp(): void {
        global $CFG;
        require_once($CFG->libdir . '/blocklib.php');

        parent::setUp();
        block_load_class('dash');
    }

    /**
     * Creates a Dash block.
     *
     * @param \context $parent
     * @param array $config
     * @return \block_dash
     */
    protected function create_block(\context $parent, array $config = []): \block_dash {
        global $DB;

        $id = $DB->insert_record('block_instances', (object) [
            'blockname' => 'dash',
            'parentcontextid' => $parent->id,
            'showinsubcontexts' => 0,
            'pagetypepattern' => '*',
            'defaultregion' => 'side-pre',
            'defaultweight' => 0,
            'configdata' => base64_encode(serialize((object) $config)),
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        return block_instance_by_id($id);
    }

    public function test_clean_css_value(): void {
        $valid = ['center top', '50% auto', 'linear-gradient(45deg, #e66465 0%, rgba(0,0,0,.5) 100%)', '2px dashed #ccc',
            'calc(100vh - 10px)', 'red !important'];
        foreach ($valid as $value) {
            $this->assertSame($value, \block_dash::clean_css_value(" $value "));
        }
        $invalid = ['red} body {display: none', 'red; color: blue', 'url(//example.com/a.png)', '"x"', 'a\\62', '<b>', '', null,
            ['red']];
        foreach ($invalid as $value) {
            $this->assertNull(\block_dash::clean_css_value($value));
        }
    }

    public function test_extra_css_leaves_out_unsafe_values(): void {
        $this->resetAfterTest();
        $block = $this->create_block(\context_system::instance(), [
            'backgroundimage_position' => 'custom',
            'backgroundimage_customposition' => 'left} body {display: none',
            'backgroundimage_size' => 'custom',
            'backgroundimage_customsize' => '50% auto',
            'backgroundgradient' => 'linear-gradient(#e66465, #9198e5)',
            'headerfootercolor' => 'red; background: blue',
            'border_option' => 1,
            'border' => '2px dashed #ccc',
            'css' => ['min-height' => '200px', 'color' => 'red'],
        ]);

        $css = $block->get_extra_css();
        $this->assertStringContainsString('background-size: 50% auto;', $css);
        $this->assertStringContainsString('background-image: linear-gradient(#e66465, #9198e5);', $css);
        $this->assertStringContainsString('border: 2px dashed #ccc;', $css);
        $this->assertStringContainsString('min-height: 200px;', $css);
        $this->assertStringNotContainsString('background-position', $css);
        $this->assertStringNotContainsString('display', $css);
        $this->assertStringNotContainsString('blue', $css);
        $this->assertStringNotContainsString('color: red', $css);
    }

    public function test_header_is_cleaned_on_other_users_pages(): void {
        $this->resetAfterTest();
        $owner = $this->getDataGenerator()->create_user();
        $visitor = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();

        $onprofile = local\block_builder::create($this->create_block(\context_user::instance($owner->id)));
        $incourse = local\block_builder::create($this->create_block(\context_course::instance($course->id)));

        $this->setUser($owner);
        $this->assertTrue($onprofile->content_is_trusted());
        $this->assertTrue($incourse->content_is_trusted());

        $this->setUser($visitor);
        $this->assertFalse($onprofile->content_is_trusted());
        $this->assertTrue($incourse->content_is_trusted());
    }
}
