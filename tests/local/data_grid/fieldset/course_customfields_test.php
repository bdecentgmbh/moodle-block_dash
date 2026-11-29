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

namespace block_dash\local\data_grid\fieldset;

use block_dash\local\dash_framework\query_builder\builder;
use block_dash\local\dash_framework\structure\table;
use block_dash\local\data_grid\field\attribute\bool_attribute;
use block_dash\local\data_grid\field\attribute\customfield_select_attribute;
use block_dash\local\data_grid\field\attribute\date_attribute;
use block_dash\local\data_grid\filter\bool_filter;
use block_dash\local\data_grid\filter\customfield_filter;
use block_dash\local\data_grid\filter\date_filter;
use block_dash\local\data_grid\filter\filter_collection;

/**
 * Tests the course custom fields as fields and filters of a data source.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\local\data_grid\fieldset\course_customfields
 * @covers     \block_dash\local\data_grid\filter\customfield_filter
 * @covers     \block_dash\local\data_grid\field\attribute\customfield_select_attribute
 */
final class course_customfields_test extends \advanced_testcase {
    /**
     * Create one course custom field of each type that matters, and a course that uses some of them.
     *
     * @return \stdClass The course.
     */
    private function create_fields(): \stdClass {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_customfield');
        $category = $generator->create_category(['component' => 'core_course', 'area' => 'course']);
        $fields = [
            'level' => ['type' => 'select', 'configdata' => ['options' => "Beginner\nExpert", 'defaultvalue' => '']],
            'starts' => ['type' => 'date'],
            'paid' => ['type' => 'checkbox'],
            'room' => ['type' => 'text'],
            'notes' => ['type' => 'textarea'],
        ];
        foreach ($fields as $shortname => $field) {
            $generator->create_field($field + [
                'categoryid' => $category->get('id'),
                'shortname' => $shortname,
                'name' => ucfirst($shortname),
            ]);
        }
        return $this->getDataGenerator()->create_course(['customfield_level' => 2, 'customfield_room' => 'B12']);
    }

    /**
     * A table of courses for the fields.
     *
     * @return table
     */
    private function course_table(): table {
        return new class ('course', 'c') extends table {
            /**
             * Title.
             *
             * @return string
             */
            public function get_title(): string {
                return 'Courses';
            }

            /**
             * Fields.
             *
             * @return array
             */
            public function get_fields(): array {
                return [];
            }
        };
    }

    /**
     * Every custom field is a field, read with a subquery, with the attribute of its type.
     */
    public function test_fields(): void {
        $this->resetAfterTest();
        $this->create_fields();

        $fields = [];
        foreach ((new course_customfields())->get_fields($this->course_table()) as $field) {
            $fields[$field->get_name()] = $field;
        }
        $this->assertSame(['f_level', 'f_starts', 'f_paid', 'f_room', 'f_notes'], array_keys($fields));
        $this->assertInstanceOf(customfield_select_attribute::class, $fields['f_level']->get_attributes()[0]);
        $this->assertInstanceOf(date_attribute::class, $fields['f_starts']->get_attributes()[0]);
        $this->assertInstanceOf(bool_attribute::class, $fields['f_paid']->get_attributes()[0]);
        $this->assertEmpty($fields['f_room']->get_attributes());
        $this->assertStringContainsString('instanceid = c.id', $fields['f_room']->get_select());
        $this->assertStringContainsString('{customfield_data}', $fields['f_room']->get_select());

        $other = (new course_customfields('cm.course'))->get_fields($this->course_table());
        $this->assertStringContainsString('instanceid = cm.course', $other[0]->get_select());
    }

    /**
     * Select, text, date and checkbox fields are filters; text areas are not.
     */
    public function test_filters(): void {
        $this->resetAfterTest();
        $this->create_fields();

        $collection = new filter_collection('test', \context_system::instance());
        (new course_customfields())->add_filters($collection);

        $names = array_map(fn($filter) => $filter->get_name(), $collection->get_filters());
        $this->assertSame(['c_f_level', 'c_f_starts', 'c_f_paid', 'c_f_room'], array_values($names));
        $this->assertInstanceOf(customfield_filter::class, $collection->get_filter('c_f_level'));
        $this->assertInstanceOf(date_filter::class, $collection->get_filter('c_f_starts'));
        $this->assertInstanceOf(bool_filter::class, $collection->get_filter('c_f_paid'));
        $this->assertInstanceOf(customfield_filter::class, $collection->get_filter('c_f_room'));
    }

    /**
     * The select filter offers the options that courses use, as the field names them.
     */
    public function test_select_filter_options(): void {
        $this->resetAfterTest();
        $this->create_fields();

        $collection = new filter_collection('test', \context_system::instance());
        (new course_customfields())->add_filters($collection);
        $filter = $collection->get_filter('c_f_level');
        $filter->init();
        $options = (new \ReflectionProperty($filter, 'options'))->getValue($filter);
        $this->assertSame('Expert', $options[2] ?? null);
        $this->assertArrayNotHasKey(1, $options);
    }

    /**
     * Only the data of custom fields whose filter is enabled is joined, and the rows can be filtered by it.
     */
    public function test_filter_joins(): void {
        $this->resetAfterTest();
        $course = $this->create_fields();
        $this->getDataGenerator()->create_course();

        $builder = (new builder())->select('c.id', 'c_id')->from('course', 'c')->where_raw('c.id <> :siteid', ['siteid' => SITEID]);
        (new course_customfields())->add_filter_joins($builder, [
            'c_f_room' => ['enabled' => 1],
            'c_f_level' => ['enabled' => 0],
        ]);
        [$sql] = $builder->get_sql_and_params();
        $this->assertStringContainsString('c_f_room', $sql);
        $this->assertStringNotContainsString('c_f_level', $sql);

        $builder->where_raw("c_f_room.value = :room", ['room' => 'B12']);
        $this->assertSame([(int) $course->id], array_map('intval', array_keys($builder->query())));

        $builder = (new builder())->select('c.id', 'c_id')->from('course', 'c');
        (new course_customfields())->add_filter_joins($builder, null);
        [$sql] = $builder->get_sql_and_params();
        $this->assertStringNotContainsString('customfield_data', $sql);
    }

    /**
     * The checkbox filter finds courses that saved no value as the field's default.
     */
    public function test_checkbox_filter(): void {
        $this->resetAfterTest();
        $this->create_fields();
        $paid = $this->getDataGenerator()->create_course(['customfield_paid' => 1]);
        $free = $this->getDataGenerator()->create_course(['customfield_paid' => 0]);

        $collection = new filter_collection('test', \context_system::instance());
        (new course_customfields())->add_filters($collection);
        $select = $collection->get_filter('c_f_paid')->get_select();
        $query = function (int $value) use ($select): array {
            $builder = (new builder())->select('c.id', 'c_id')->from('course', 'c')
                ->where_raw("c.id <> :siteid AND $select = :paid", ['siteid' => SITEID, 'paid' => $value]);
            (new course_customfields())->add_filter_joins($builder, ['c_f_paid' => ['enabled' => 1]]);
            return array_map('intval', array_keys($builder->query()));
        };
        $this->assertSame([(int) $paid->id], $query(1));
        $no = $query(0);
        sort($no);
        $this->assertCount(2, $no);
        $this->assertContains((int) $free->id, $no);
    }

    /**
     * The former classes of local_dash still work under their names.
     */
    public function test_former_names(): void {
        if (!\core_component::get_component_directory('local_dash')) {
            $this->markTestSkipped('local_dash is not installed.');
        }
        $this->assertTrue(class_exists('\local_dash\data_grid\filter\customfield_filter'));
        $this->assertTrue(is_a('\local_dash\data_grid\filter\customfield_filter', customfield_filter::class, true));
        $this->assertTrue(is_a(
            '\local_dash\data_grid\field\attribute\customfield_select_attribute',
            customfield_select_attribute::class,
            true
        ));
        // Moodle says that the former names are deprecated.
        $this->assertDebuggingCalledCount(2);
    }
}
