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

namespace block_dash\local\registry;

use block_dash\hook\register_data_components;
use block_dash\local\data_grid\field\attribute\abstract_field_attribute;
use block_dash\local\data_grid\field\attribute\date_attribute;
use block_dash\local\data_grid\field\attribute\moodle_url_attribute;
use block_dash\local\data_grid\filter\condition;
use block_dash\local\data_grid\filter\date_filter;
use block_dash\local\data_grid\filter\filter_interface;

/**
 * Tests the registry of field attributes, filters and conditions.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_dash\local\registry\registry
 * @covers     \block_dash\local\registry\entry
 * @covers     \block_dash\local\registry\builtin_components
 * @covers     \block_dash\hook\register_data_components
 */
final class registry_test extends \advanced_testcase {
    /**
     * Build the registry afresh for each test.
     */
    protected function setUp(): void {
        parent::setUp();
        registry::reset();
    }

    /**
     * Forget the registry, which may hold entries of a test.
     */
    protected function tearDown(): void {
        registry::reset();
        parent::tearDown();
    }

    /**
     * Every registered entry can be created with no options, and is of its kind.
     */
    public function test_all_entries_can_be_created(): void {
        $registry = registry::instance();
        $this->assertNotEmpty($registry->get_all(registry::ATTRIBUTE));
        $this->assertNotEmpty($registry->get_all(registry::FILTER));
        $this->assertNotEmpty($registry->get_all(registry::CONDITION));

        foreach ($registry->get_all(registry::ATTRIBUTE) as $name => $entry) {
            $this->assertInstanceOf(abstract_field_attribute::class, $registry->create_attribute($name), $name);
        }
        foreach ([registry::FILTER, registry::CONDITION] as $kind) {
            foreach ($registry->get_all($kind) as $name => $entry) {
                $filter = $registry->create_filter($kind, $name, "test_$name", 'c.id');
                $this->assertInstanceOf($kind === registry::CONDITION ? condition::class : filter_interface::class, $filter);
                $this->assertSame("test_$name", $filter->get_name());
            }
        }
    }

    /**
     * Internal entries are registered, but definitions can't use them.
     */
    public function test_internal_entries(): void {
        $registry = registry::instance();
        $this->assertNotNull($registry->get(registry::ATTRIBUTE, 'widget'));
        $this->assertArrayNotHasKey('widget', $registry->get_all(registry::ATTRIBUTE));
        $this->assertArrayHasKey('widget', $registry->get_all(registry::ATTRIBUTE, true));
        $this->assertArrayNotHasKey('user_field', $registry->get_all(registry::FILTER));

        $this->expectException(\coding_exception::class);
        $registry->create_attribute('widget', []);
    }

    /**
     * Options are turned into the values their type stands for.
     */
    public function test_attribute_options(): void {
        $registry = registry::instance();

        $url = $registry->create_attribute('moodle_url', ['url' => '/course/view.php?id=c_id']);
        $this->assertInstanceOf(moodle_url_attribute::class, $url);
        $this->assertInstanceOf(\moodle_url::class, $url->get_option('url'));
        $this->assertSame('c_id', $url->get_option('url')->param('id'));

        $date = $registry->create_attribute('date', ['format' => 'string:langconfig/strftimedate']);
        $this->assertInstanceOf(date_attribute::class, $date);
        $this->assertInstanceOf(\lang_string::class, $date->get_option('format'));
        $this->assertSame(
            userdate(86400 * 400, get_string('strftimedate', 'langconfig')),
            $date->transform_data(86400 * 400, new \stdClass())
        );

        $button = $registry->create_attribute('button', ['label' => 'Open']);
        $this->assertSame('Open', $button->get_option('label'));

        $percent = $registry->create_attribute('percent', ['outof' => '4']);
        $this->assertSame(4, $percent->get_option('outof'));
    }

    /**
     * Options that aren't declared or don't fit their type are refused.
     *
     * @dataProvider invalid_options_provider
     * @param string $name
     * @param array $options
     */
    public function test_invalid_attribute_options(string $name, array $options): void {
        $this->expectException(\coding_exception::class);
        registry::instance()->create_attribute($name, $options);
    }

    /**
     * Options a definition must not give.
     *
     * @return array
     */
    public static function invalid_options_provider(): array {
        return [
            'undeclared option' => ['date', ['callback' => 'unlink']],
            'external url' => ['moodle_url', ['url' => 'https://example.com/']],
            'protocol relative url' => ['moodle_url', ['url' => '//example.com/']],
            'missing string' => ['button', ['label' => 'string:block_dash/nosuchstringatall']],
            'not a number' => ['percent', ['outof' => 'many']],
            'not a field name' => ['image', ['label_field' => 'a b; drop']],
            'unknown attribute' => ['nosuchattribute', []],
        ];
    }

    /**
     * Filters get their label and operation, and date filters their function.
     */
    public function test_filter_options(): void {
        $registry = registry::instance();

        $filter = $registry->create_filter(registry::FILTER, 'date', 'c_startdate', 'c.startdate', [
            'label' => 'string:moodle/startdate',
            'operation' => date_filter::OPERATION_GREATER_THAN_EQUAL,
            'function' => date_filter::DATE_FUNCTION_CEIL,
        ]);
        $this->assertInstanceOf(date_filter::class, $filter);
        $this->assertSame(get_string('startdate'), (string) $filter->get_label());
        $this->assertSame(date_filter::OPERATION_GREATER_THAN_EQUAL, $filter->get_operation());

        $condition = $registry->create_filter(registry::CONDITION, 'current_course', 'c_current', 'c.id');
        $this->assertInstanceOf(condition::class, $condition);
    }

    /**
     * Invalid filter settings are refused.
     */
    public function test_invalid_filter_options(): void {
        $registry = registry::instance();
        foreach (
            [
            fn() => $registry->create_filter(registry::FILTER, 'date', 'd', 'c.startdate', ['function' => 'sleep']),
            fn() => $registry->create_filter(registry::FILTER, 'bool', 'b', 'c.visible', ['operation' => 'like']),
            fn() => $registry->create_filter(registry::CONDITION, 'current_course', 'c', 'c.id', ['operation' => 'equal']),
            fn() => $registry->create_filter(registry::FILTER, 'current_course', 'c', 'c.id'),
            fn() => $registry->create_filter('attribute', 'date', 'c', 'c.id'),
            ] as $i => $create
        ) {
            try {
                $create();
                $this->fail("Case $i was accepted.");
            } catch (\coding_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    /**
     * Plugins register their own through the hook; a name that is taken keeps its first entry.
     */
    public function test_hook(): void {
        $this->redirectHook(register_data_components::class, function (register_data_components $hook): void {
            $hook->add_attribute('my_plugin_date', date_attribute::class, ['format' => 'langstring']);
            $hook->add_attribute('date', moodle_url_attribute::class);
        });
        $registry = registry::instance();
        $this->assertDebuggingCalled();

        $this->assertSame(date_attribute::class, $registry->get(registry::ATTRIBUTE, 'my_plugin_date')->class);
        $this->assertSame(date_attribute::class, $registry->get(registry::ATTRIBUTE, 'date')->class);
        $this->assertSame('block_dash', $registry->get(registry::ATTRIBUTE, 'date')->get_component());
        $this->assertSame('date', $registry->get_name_of_class(registry::ATTRIBUTE, date_attribute::class));
    }

    /**
     * Row filters are registered through the hook, created with the options they declare, and must be row filters.
     */
    public function test_row_filters(): void {
        $filter = new class ([]) extends \block_dash\local\row_filter\row_filter {
            /**
             * Keep all.
             *
             * @param array $rows
             * @return array
             */
            public function filter(array $rows): array {
                return $rows;
            }
        };
        $class = get_class($filter);
        $this->redirectHook(register_data_components::class, function (register_data_components $hook) use ($class): void {
            $hook->add_row_filter('keep_all', $class, ['id_field' => 'field', 'strict' => 'bool']);
        });
        $registry = registry::instance();
        $this->assertArrayHasKey('keep_all', $registry->get_all(registry::ROW_FILTER));
        $created = $registry->create_row_filter('keep_all', ['id_field' => 'c_id', 'strict' => 1]);
        $this->assertInstanceOf($class, $created);
        $this->assertSame('c_id', $created->get_option('id_field'));
        $this->assertTrue($created->get_option('strict'));

        foreach ([['unknown', []], ['keep_all', ['other' => 1]], ['keep_all', ['id_field' => 'not a name']]] as [$name, $options]) {
            try {
                $registry->create_row_filter($name, $options);
                $this->fail("$name was created.");
            } catch (\coding_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }

        $this->expectException(\coding_exception::class);
        (new registry())->add(new entry(registry::ROW_FILTER, 'not_a_row_filter', date_attribute::class));
    }

    /**
     * Malformed entries are refused when they are registered.
     */
    public function test_malformed_entries(): void {
        $registry = new registry();
        foreach (
            [
            new entry(registry::ATTRIBUTE, 'Bad Name', date_attribute::class),
            new entry(registry::ATTRIBUTE, 'not_an_attribute', \stdClass::class),
            new entry(registry::CONDITION, 'not_a_condition', date_filter::class),
            new entry(registry::ATTRIBUTE, 'bad_option', date_attribute::class, ['format' => 'php']),
            new entry('widget', 'unknown_kind', date_attribute::class),
            ] as $entry
        ) {
            try {
                $registry->add($entry);
                $this->fail("{$entry->name} was accepted.");
            } catch (\coding_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    /**
     * local_dash registers its own, when it is installed.
     */
    public function test_local_dash_entries(): void {
        if (!\core_component::get_component_directory('local_dash')) {
            $this->markTestSkipped('local_dash is not installed.');
        }
        $registry = registry::instance();
        $this->assertSame('local_dash', $registry->get(registry::ATTRIBUTE, 'course_image_url')->get_component());
        $this->assertNotNull($registry->get(registry::FILTER, 'tags_field'));
        $this->assertNotNull($registry->get(registry::CONDITION, 'my_enrolled_courses'));
        $tags = $registry->create_filter(
            registry::CONDITION,
            'tags',
            'c_tags',
            'c.id',
            ['component' => 'core', 'itemtype' => 'course']
        );
        $this->assertSame('c_tags', $tags->get_name());
    }
}
