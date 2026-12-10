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

/**
 * The course custom fields as fields and filters of a data source.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\data_grid\fieldset;

use block_dash\local\dash_framework\query_builder\builder;
use block_dash\local\dash_framework\query_builder\join;
use block_dash\local\dash_framework\structure\field;
use block_dash\local\dash_framework\structure\table;
use block_dash\local\data_grid\field\attribute\bool_attribute;
use block_dash\local\data_grid\field\attribute\customfield_select_attribute;
use block_dash\local\data_grid\field\attribute\date_attribute;
use block_dash\local\data_grid\filter\bool_filter;
use block_dash\local\data_grid\filter\customfield_filter;
use block_dash\local\data_grid\filter\date_filter;
use block_dash\local\data_grid\filter\filter_collection_interface;
use lang_string;

/**
 * The course custom fields as fields and filters of a data source.
 *
 * Every data source that lists courses, or rows of a course, offers each course custom field as a field and as a
 * filter. A field reads its value with a subquery. A filter needs a join of the field's data, which is only added
 * while the filter is enabled in the block.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_customfields {
    /**
     * @var string SQL of the course id that the custom field data belongs to.
     */
    protected $courseid;

    /**
     * Constructor.
     *
     * @param string $courseid SQL of the course id the data belongs to, such as c.id.
     */
    public function __construct(string $courseid = 'c.id') {
        $this->courseid = $courseid;
    }

    /**
     * The course custom fields of the site.
     *
     * @return \core_customfield\field_controller[]
     */
    protected function get_customfields(): array {
        return \core_course\customfield\course_handler::create()->get_fields();
    }

    /**
     * Name of the filter of a custom field, which is also the alias of its join.
     *
     * @param \core_customfield\field_controller $customfield
     * @return string
     */
    public static function get_filter_name($customfield): string {
        return 'c_f_' . strtolower($customfield->get('shortname'));
    }

    /**
     * Name of the field of a custom field.
     *
     * @param \core_customfield\field_controller $customfield
     * @return string
     */
    public static function get_field_name($customfield): string {
        return 'f_' . strtolower($customfield->get('shortname'));
    }

    /**
     * Whether the multicategory field plugin is installed, which brings its own attribute and filters.
     *
     * @return bool
     */
    protected static function has_multicategory(): bool {
        $plugin = \core_plugin_manager::instance()->get_plugin_info('customfield_multicategory');
        return $plugin && $plugin->get_status() !== \core_plugin_manager::PLUGIN_STATUS_MISSING;
    }

    /**
     * The fields of the custom fields, for a table of a data source.
     *
     * @param table $table The table the fields belong to.
     * @return field[]
     */
    public function get_fields(table $table): array {
        $fields = [];
        $multicategory = self::has_multicategory();
        foreach (array_values($this->get_customfields()) as $i => $customfield) {
            $select = "(SELECT coursecustom$i.value FROM {customfield_data} coursecustom$i
                   WHERE coursecustom$i.instanceid = {$this->courseid} AND coursecustom$i.fieldid = "
                . $customfield->get('id') . ")";

            $attributes = [];
            switch ($customfield->get('type')) {
                case 'checkbox':
                    $attributes[] = new bool_attribute();
                    break;
                case 'date':
                    $attributes[] = new date_attribute();
                    break;
                case 'select':
                    $attributes[] = new customfield_select_attribute(['field' => $customfield]);
                    break;
                case 'multicategory':
                    if ($multicategory) {
                        $attributes[] = new \customfield_multicategory\multicategory_attribute();
                    }
                    break;
            }

            $fields[] = new field(
                self::get_field_name($customfield),
                new lang_string('customfield', 'block_dash', ['name' => format_string($customfield->get('name'))]),
                $table,
                $select,
                $attributes,
                ['supports_sorting' => false]
            );
        }
        return $fields;
    }

    /**
     * Add the filters of the custom fields to a filter collection.
     *
     * Checkboxes are a yes or no filter. Text areas have no filter, and multicategory fields bring their own.
     *
     * @param filter_collection_interface $collection
     */
    public function add_filters(filter_collection_interface $collection): void {
        foreach ($this->get_customfields() as $customfield) {
            $name = self::get_filter_name($customfield);
            $select = $name . '.value';
            switch ($customfield->get('type')) {
                case 'checkbox':
                    // Courses that never saved the field have its default.
                    $default = $customfield->get_configdata_property('checkbydefault') ? 1 : 0;
                    $collection->add_filter(new bool_filter(
                        $name,
                        "COALESCE($select, '$default')",
                        $customfield->get_formatted_name()
                    ));
                    break;
                case 'textarea':
                    break;
                case 'date':
                    $collection->add_filter(
                        new date_filter($name, $select, date_filter::DATE_FUNCTION_FLOOR, $customfield->get_formatted_name())
                    );
                    break;
                default:
                    if (
                        class_exists('\customfield_multicategory\condition_helper') &&
                        \customfield_multicategory\condition_helper::should_skip_default_filter($customfield->get('type'))
                    ) {
                        break;
                    }
                    $collection->add_filter(
                        new customfield_filter($name, $select, $customfield, $customfield->get_formatted_name())
                    );
                    break;
            }
        }
    }

    /**
     * Join the data of each custom field whose filter the block enabled.
     *
     * @param builder $builder The query of the data source.
     * @param array|null $filterpreferences The filter preferences of the block.
     */
    public function add_filter_joins(builder $builder, ?array $filterpreferences): void {
        foreach ($this->get_customfields() as $customfield) {
            $alias = self::get_filter_name($customfield);
            if (empty($filterpreferences[$alias]['enabled'])) {
                continue;
            }
            $builder->join('customfield_data', $alias, 'instanceid', $this->courseid, join::TYPE_LEFT_JOIN)
                ->join_condition($alias, "$alias.fieldid = " . $customfield->get('id'));
        }
    }
}
