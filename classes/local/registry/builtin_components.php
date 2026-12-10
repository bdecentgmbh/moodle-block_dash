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
 * The field attributes, filters and conditions of block_dash, by name.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\registry;

use block_dash\hook\register_data_components;
use block_dash\local\data_grid\field\attribute;
use block_dash\local\data_grid\filter;

/**
 * The field attributes, filters and conditions of block_dash, by name.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class builtin_components {
    /**
     * Register them.
     *
     * @param register_data_components $hook
     */
    public static function register(register_data_components $hook): void {
        // Attributes that definitions may use, with the options they take.
        $hook->add_attribute('bool', attribute\bool_attribute::class);
        $hook->add_attribute(
            'button',
            attribute\button_attribute::class,
            ['label' => 'langstring', 'label_field' => 'field', 'customurl' => 'text', 'aria-label' => 'field']
        );
        $hook->add_attribute('category_image_url', attribute\category_image_url_attribute::class);
        $hook->add_attribute('category_recent_course', attribute\category_recent_course_attribute::class);
        $hook->add_attribute('color', attribute\color_attribute::class, ['badgemode' => 'bool', 'prefix' => 'text']);
        $hook->add_attribute('context', attribute\context_attribute::class);
        $hook->add_attribute('course_information_url', attribute\course_information_url_attribute::class);
        $hook->add_attribute('date', attribute\date_attribute::class, ['format' => 'langstring']);
        $hook->add_attribute('formatted_text', attribute\formatted_text_attribute::class, [
            'format_field' => 'field',
            'contextlevel' => 'text',
            'context_field' => 'field',
            'component' => 'field',
            'filearea' => 'field',
            'itemid_field' => 'field',
        ]);
        $hook->add_attribute('identifier', attribute\identifier_attribute::class);
        $hook->add_attribute(
            'image',
            attribute\image_attribute::class,
            ['customurl' => 'text', 'label_field' => 'field', 'title' => 'langstring']
        );
        $hook->add_attribute('image_url', attribute\image_url_attribute::class);
        $hook->add_attribute(
            'link',
            attribute\link_attribute::class,
            ['label' => 'langstring', 'label_field' => 'field', 'customurl' => 'text']
        );
        $hook->add_attribute('linked_data', attribute\linked_data_attribute::class, ['url' => 'url', 'label_field' => 'field']);
        $hook->add_attribute('linked_icon', attribute\linked_icon_attribute::class, ['icon' => 'pix', 'title' => 'langstring']);
        $hook->add_attribute('moodle_url', attribute\moodle_url_attribute::class, ['url' => 'url']);
        $hook->add_attribute('percent', attribute\percent_attribute::class, ['outof' => 'int']);
        $hook->add_attribute('pluginfile_url', attribute\pluginfile_url_attribute::class, [
            'component' => 'field',
            'filearea' => 'field',
            'filepath' => 'text',
            'filename' => 'text',
            'contextid_field' => 'field',
            'itemid_field' => 'field',
            'filename_field' => 'field',
        ]);
        $hook->add_attribute('row_field', attribute\row_field_attribute::class, ['field' => 'field']);
        $hook->add_attribute('time', attribute\time_attribute::class);
        $hook->add_attribute('user_image_url', attribute\user_image_url_attribute::class);
        $hook->add_attribute(
            'user_privacy',
            attribute\user_privacy_attribute::class,
            ['identity' => 'text', 'hidden' => 'text', 'profilefield' => 'int']
        );

        // Attributes that take PHP values or run what they are given: only for data sources in PHP.
        $hook->add_attribute('customfield_select', attribute\customfield_select_attribute::class, [], true);
        $hook->add_attribute('details_button', attribute\details_button_attribute::class, [], true);
        $hook->add_attribute('details_link', attribute\details_link_attribute::class, [], true);
        $hook->add_attribute('rename_group_ids', attribute\rename_group_ids_attribute::class, [], true);
        $hook->add_attribute('rename_ids', attribute\rename_ids_attribute::class, [], true);
        $hook->add_attribute('widget', attribute\widget_attribute::class, [], true);

        // Filters.
        $hook->add_filter('bool', filter\bool_filter::class);
        $hook->add_filter(
            'choice',
            filter\choice_filter::class,
            ['choices' => 'list'],
            fn(string $name, string $select, array $options) => new filter\choice_filter(
                $name,
                $select,
                array_combine($options['choices'] ?? [], $options['choices'] ?? [])
            )
        );
        $hook->add_filter(
            'date',
            filter\date_filter::class,
            ['function' => 'text'],
            function (string $name, string $select, array $options) {
                $function = $options['function'] ?? filter\date_filter::DATE_FUNCTION_FLOOR;
                $functions = [
                    filter\date_filter::DATE_FUNCTION_FLOOR,
                    filter\date_filter::DATE_FUNCTION_CEIL,
                    filter\date_filter::DATE_FUNCTION_NONE,
                ];
                if (!in_array($function, $functions, true)) {
                    throw new \coding_exception("Unknown function of the date filter: $function");
                }
                return new filter\date_filter($name, $select, $function);
            }
        );
        $hook->add_filter('group', filter\group_filter::class);
        // The user field filters put the column into their SQL, and the fields need the visibility checks of
        // the users data source. Definitions get them once the compiler applies those checks.
        $hook->add_filter('user_field', filter\user_field_filter::class, [], null, true);
        $hook->add_filter('user_profile_field', filter\user_profile_field_filter::class, [], null, true);
        $hook->add_filter('customfield', filter\customfield_filter::class, [], null, true);

        // Tables whose fields PHP defines: the users, with their privacy rules.
        $hook->add_table('user', \block_dash\local\dash_framework\structure\user_table::class);

        // Conditions.
        $hook->add_condition('course', filter\course_condition::class);
        $hook->add_condition('current_course', filter\current_course_condition::class);
        $hook->add_condition('current_course_context', filter\current_course_context_condition::class);
        $hook->add_condition('hide_suspended_users', filter\hide_suspended_users_condition::class);
        $hook->add_condition('logged_in_user', filter\logged_in_user_condition::class);
        $hook->add_condition('my_groups', filter\my_groups_condition::class);
        $hook->add_condition('online_users', filter\online_users_condition::class);
        $hook->add_condition('participants', filter\participants_condition::class);
    }
}
