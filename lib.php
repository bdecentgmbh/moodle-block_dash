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
 * Common functions.
 *
 * @package    block_dash
 * @copyright  2019 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_dash\local\data_source\categories_data_source;
use block_dash\local\data_source\form\preferences_form;
use block_dash\local\layout\grid_layout;
use block_dash\local\layout\cards_layout;
use block_dash\local\layout\cards_slider_layout;
use block_dash\local\layout\cards_masonry_layout;
use block_dash\local\layout\accordion_layout;
use block_dash\local\layout\accordion_layout2;
use block_dash\local\layout\one_stat_layout;
use block_dash\local\layout\two_stat_layout;
use block_dash\local\layout\timeline_layout;
use block_dash\local\data_source\users_data_source;
use block_dash\local\widget\mylearning\mylearning_widget;
use block_dash\local\widget\groups\groups_widget;
use block_dash\local\widget\contacts\contacts_widget;
use block_dash\local\widget\skillprogress\skillprogress_widget;

/**
 * Register field definitions.
 *
 * @return array
 */
function block_dash_register_field_definitions() {
    global $CFG;

    if (PHPUNIT_TEST) {
        return require("$CFG->dirroot/blocks/dash/field_definitions_phpunit.php");
    }

    return require("$CFG->dirroot/blocks/dash/field_definitions.php");
}

/**
 * Register data sources.
 *
 * @return array
 * @throws coding_exception
 */
function block_dash_register_data_sources() {
    return [
        [
            'name' => get_string('users'),
            'help' => ['name' => 'users', 'component' => 'block_dash'],
            'identifier' => users_data_source::class,
        ],
    ];
}

/**
 * Register layouts.
 *
 * @return array
 * @throws coding_exception
 */
function block_dash_register_layouts() {
    return [
        [
            'name' => get_string('layoutgrid', 'block_dash'),
            'identifier' => grid_layout::class,
        ],
        [
            'name' => get_string('layoutcards', 'block_dash'),
            'identifier' => cards_layout::class,
        ],
        [
            'name' => get_string('layoutcards_slider', 'block_dash'),
            'identifier' => cards_slider_layout::class,
        ],
        [
            'name' => get_string('layoutcards_masonry', 'block_dash'),
            'identifier' => cards_masonry_layout::class,
        ],
        [
            'name' => get_string('layoutaccordion', 'block_dash'),
            'identifier' => accordion_layout::class,
        ],
        [
            'name' => get_string('layoutaccordion2', 'block_dash'),
            'identifier' => accordion_layout2::class,
        ],
        [
            'name' => get_string('layoutonestat', 'block_dash'),
            'identifier' => one_stat_layout::class,
        ],
        [
            'name' => get_string('layouttwostat', 'block_dash'),
            'identifier' => two_stat_layout::class,
        ],
        [
            'name' => get_string('layouttimeline', 'block_dash'),
            'identifier' => timeline_layout::class,
        ],
    ];
}

/**
 * Register widgets.
 *
 * @return array
 * @throws coding_exception
 */
function block_dash_register_widget() {

    $widgets = [
        [
            'name' => get_string('widget:mylearning', 'block_dash'),
            'identifier' => mylearning_widget::class,
            'help' => 'widget:mylearning',
        ],
        [
            'name' => get_string('widget:mycontacts', 'block_dash'),
            'identifier' => contacts_widget::class,
            'help' => 'widget:mycontacts',
        ],
        [
            'name' => get_string('widget:mygroups', 'block_dash'),
            'identifier' => groups_widget::class,
            'help' => 'widget:mygroups',
        ],
        [
            'name' => get_string('widget:continuelearning', 'block_dash'),
            'identifier' => \block_dash\local\widget\continuelearning\continuelearning_widget::class,
            'help' => 'widget:continuelearning',
        ],
        [
            'name' => get_string('widget:courseprogress', 'block_dash'),
            'identifier' => \block_dash\local\widget\courseprogress\courseprogress_widget::class,
            'help' => 'widget:courseprogress',
        ],
        [
            'name' => get_string('widget:duesoon', 'block_dash'),
            'identifier' => \block_dash\local\widget\duesoon\duesoon_widget::class,
            'help' => 'widget:duesoon',
        ],
        [
            'name' => get_string('widget:courseteam', 'block_dash'),
            'identifier' => \block_dash\local\widget\courseteam\courseteam_widget::class,
            'help' => 'widget:courseteam',
        ],
        [
            'name' => get_string('widget:coursemeta', 'block_dash'),
            'identifier' => \block_dash\local\widget\coursemeta\coursemeta_widget::class,
            'help' => 'widget:coursemeta',
        ],
        [
            'name' => get_string('widget:whatsnew', 'block_dash'),
            'identifier' => \block_dash\local\widget\whatsnew\whatsnew_widget::class,
            'help' => 'widget:whatsnew',
        ],
        [
            'name' => get_string('widget:announcements', 'block_dash'),
            'identifier' => \block_dash\local\widget\announcements\announcements_widget::class,
            'help' => 'widget:announcements',
        ],
        [
            'name' => get_string('widget:tograde', 'block_dash'),
            'identifier' => \block_dash\local\widget\tograde\tograde_widget::class,
            'help' => 'widget:tograde',
        ],
    ];
    // The user's certificates, where a certificate plugin it reads is installed.
    if (\block_dash\local\widget\certificates\certificates_widget::is_supported()) {
        $widgets[] = [
            'name' => get_string('widget:certificates', 'block_dash'),
            'identifier' => \block_dash\local\widget\certificates\certificates_widget::class,
            'help' => 'widget:certificates',
        ];
    }
    return $widgets;
}

/**
 * Serve the new group form as a fragment.
 *
 * @param array $args List of named arguments for the fragment loader.
 * @return string
 */
function block_dash_output_fragment_block_preferences_form($args) {
    global $DB, $OUTPUT;

    $args = (object) $args;
    $context = $args->context;

    $blockinstance = block_dash_get_block_instance_by_context($context);
    $block = block_instance('dash', $blockinstance);
    require_capability('block/dash:addinstance', $context);
    if (!block_dash_user_can_edit_block($block)) {
        throw new required_capability_exception($context, 'moodle/block:edit', 'nopermissions', '');
    }

    if (!$args->tab) {
        $args->tab = preferences_form::TAB_GENERAL;
    }

    $form = new preferences_form(null, ['block' => $block, 'tab' => $args->tab], 'post', '', [
        'class' => 'dash-preferences-form',
        'data-double-submit-protection' => 'off',
    ]);

    if (isset($block->config->preferences)) {
        $data = block_dash_flatten_array($block->config->preferences, 'config_preferences');
        $form->set_data($data);
    }

    ob_start();
    $form->display();
    $formhtml = ob_get_contents();
    ob_end_clean();

    // Allow datasources and widgets to restrict which tabs are shown.
    $configuration = \block_dash\local\configuration\configuration::create_from_instance($block);
    $activetabs = preferences_form::TABS;
    if ($configuration->is_fully_configured()) {
        $datasource = $configuration->get_data_source();
        if (method_exists($datasource, 'get_preferences_form_tabs')) {
            $activetabs = $datasource->get_preferences_form_tabs();
        }
    }

    $tabs = [];
    foreach ($activetabs as $tab) {
        $tabs[] = [
            'label' => get_string($tab, 'block_dash'),
            'active' => $tab == $args->tab,
            'tabid' => $tab,
        ];
    }

    return $OUTPUT->render_from_template('block_dash/preferences_form', [
        'formhtml' => $formhtml,
        'tabs' => $tabs,
    ]);
}

/**
 * File serving callback
 *
 * @param stdClass $course course object
 * @param stdClass $cm course module object
 * @param stdClass $context context object
 * @param string $filearea file area
 * @param array $args extra arguments
 * @param bool $forcedownload whether or not force download
 * @param array $options additional options affecting the file serving
 * @return bool false if the file was not found, just send the file otherwise and do not return anything
 */
function block_dash_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {

    if ($context->contextlevel != CONTEXT_BLOCK && $context->contextlevel != CONTEXT_SYSTEM) {
        return false;
    }

    if ($context->contextlevel == CONTEXT_BLOCK) {
        global $DB;
        // A block's images are for those who can see the block: anybody on a public dashboard, else the block's audience.
        // The images of a gallery item, which its host block holds, are for logged-in users, who see the item.
        $blockinstance = $DB->get_record('block_instances', ['id' => $context->instanceid, 'blockname' => 'dash']);
        if (!$blockinstance) {
            return false;
        }
        if (\block_dash\local\gallery\host_block::is_host($blockinstance)) {
            require_login();
        } else if (!\block_dash\local\dashboard_lookup::is_public_dashboard($blockinstance)) {
            require_login($course, false, $cm);
            require_capability('moodle/block:view', $context);
        }
    } else {
        require_login();
    }

    // Preview images of gallery items live in the system context.
    if ($filearea == 'gallerypreview' && $context->contextlevel != CONTEXT_SYSTEM) {
        return false;
    }

    if ($filearea == 'images' || $filearea == 'categoryimg' || $filearea == 'gallerypreview') {
        $relativepath = implode('/', $args);

        $fullpath = "/$context->id/block_dash/$filearea/$relativepath";

        $fs = get_file_storage();
        $file = $fs->get_file_by_hash(sha1($fullpath));
        if (!$file || $file->is_directory()) {
            return false;
        }

        send_stored_file($file, null, 0, $forcedownload, $options);
    }
}

/**
 * Flatten array to form field names.
 *
 * @param array $array
 * @param string $prefix
 * @return array
 */
function block_dash_flatten_array($array, $prefix = '') {
    $result = [];
    foreach ($array as $key => $value) {
        if (is_integer($key)) {
            // Don't flatten arrays with numeric indexes. Otherwise it won't be set on the Moodle form.
            $result[$prefix] = $array;
        } else if (is_array($value)) {
            $result = $result + block_dash_flatten_array($value, $prefix . '[' . $key . ']');
        } else {
            $result[$prefix . '[' . $key . ']'] = $value;
        }
    }
    return $result;
}

/**
 * Check if pro plugin is installed.
 *
 * @return bool
 */
function block_dash_has_pro() {
    global $CFG;
    return file_exists("$CFG->dirroot/local/dash");
}

/**
 * Check if dash output should be disabled.
 *
 * @return bool
 * @throws dml_exception
 */
function block_dash_is_disabled() {
    global $CFG;

    if (get_config('block_dash', 'disableall')) {
        return true;
    }

    if (isset($CFG->block_dash_disableall) && $CFG->block_dash_disableall) {
        return true;
    }

    return false;
}

/**
 * Returns the Dash block a block context belongs to.
 *
 * Fragments and web services receive their context from the request. They use this before loading the block, so a
 * course or user context, or the context of another block, cannot stand in for the context of a Dash block.
 *
 * @param context $context
 * @return stdClass The block_instances record.
 * @throws invalid_parameter_exception If the context is not the context of a Dash block.
 */
function block_dash_get_block_instance_by_context(context $context): stdClass {
    global $DB;

    if (
        $context->contextlevel != CONTEXT_BLOCK
        || !$blockinstance = $DB->get_record('block_instances', ['id' => $context->instanceid, 'blockname' => 'dash'])
    ) {
        throw new invalid_parameter_exception('The context is not the context of a Dash block.');
    }
    \block_dash\local\gallery\host_block::refuse($blockinstance);

    return $blockinstance;
}

/**
 * Whether the current user may change a Dash block's configuration, as its edit form on the block's page would allow.
 *
 * Mirrors block_base::user_can_edit() for requests that do not run on the block's page: on the user's own
 * Dashboard, managing its blocks is enough.
 *
 * @param block_base $block
 * @return bool
 */
function block_dash_user_can_edit_block(block_base $block): bool {
    global $USER;

    if (has_capability('moodle/block:edit', $block->context)) {
        return true;
    }
    $parent = $block->context->get_parent_context();
    return $parent && $parent->contextlevel == CONTEXT_USER && $parent->instanceid == $USER->id
        && has_capability('moodle/my:manageblocks', $parent);
}

/**
 * Data sources, widgets and custom features the current user may choose for a block, as its edit form offers them.
 *
 * Custom features, such as Content, come with the Content add-on of Dash Pro: they count while that add-on is enabled,
 * for users the feature itself allows.
 *
 * @param context $context The block context.
 * @param string $type '' for all, 'datasource', 'widget' or 'custom' for one kind only.
 * @return array Identifier => form option of the data source.
 */
function block_dash_choosable_data_source_options(context $context, string $type = ''): array {
    $factory = \block_dash\local\data_source\data_source_factory::class;
    $options = [];
    if (($type === '' || $type === 'datasource') && has_capability('block/dash:managedatasource', $context)) {
        $options += $factory::get_data_source_form_options();
    }
    if (($type === '' || $type === 'widget') && has_capability('block/dash:managewidget', $context)) {
        $options += $factory::get_data_source_form_options('widget');
    }

    foreach (array_keys($options) as $identifier) {
        // Data sources with sensitive data are only for those who could see that data themselves.
        $datasource = $factory::build_data_source($identifier, $context);
        if (!block_dash_visible_addons($identifier) || ($datasource && !$datasource->can_configure())) {
            unset($options[$identifier]);
        }
    }

    if (
        ($type === '' || $type === 'custom') && block_dash_has_pro() && get_config('dashaddon_content', 'enabled')
        && !in_array('content', block_dash_disabled_addons_list())
    ) {
        foreach ($factory::get_data_source_form_options('custom') as $identifier => $option) {
            if (class_exists($identifier) && $identifier::has_capbility($context)) {
                $options[$identifier] = $option;
            }
        }
    }

    return $options;
}

/**
 * Data sources, widgets and custom features the current user may choose for a block, as its edit form offers them.
 *
 * @param context $context The block context.
 * @return string[] Identifiers.
 */
function block_dash_choosable_data_sources(context $context): array {
    return array_keys(block_dash_choosable_data_source_options($context));
}

/**
 * Fragment to load the widget methods.
 *
 * Only the methods a widget offers through get_fragment_methods() can be called, each with the capability the widget
 * names for it.
 *
 * @param stdclass $args
 * @return string Returns the widget content.
 */
function block_dash_output_fragment_loadwidget($args) {
    $args = (object) $args;
    $context = $args->context;

    $blockinstance = block_dash_get_block_instance_by_context($context);
    require_capability('moodle/block:view', $context);
    $block = block_instance('dash', $blockinstance);
    $datasource = block_dash\local\block_builder::create($block)->get_configuration()->get_data_source();

    if (!$datasource instanceof \block_dash\local\widget\abstract_widget) {
        return null;
    }

    $methods = $datasource->get_fragment_methods();
    $method = clean_param($args->method, PARAM_ALPHANUMEXT);
    if (!array_key_exists($method, $methods)) {
        throw new invalid_parameter_exception('The widget offers no method ' . $method . '.');
    }
    if ($methods[$method] !== null) {
        require_capability($methods[$method], $context);
    }

    $params = json_decode($args->args);
    if (isset($params->page)) {
        $datasource->get_paginator()->set_current_page((int) $params->page);
    }
    return $datasource->$method($context, $params);
}

/**
 * A new data collection.
 *
 * @return mixed
 */
function block_dash_get_data_collection() {
    return new \block_dash\local\data_grid\data\data_collection();
}

/**
 * Whether the block's edit form offers a data source or widget.
 *
 * The plugin providing it can hide it: a subplugin that is disabled, such as a disabled Dash
 * addon, or any plugin whose extend_added_dependencies callback returns a message, for example
 * because a plugin it needs isn't installed.
 *
 * @param string $id Identifier of the data source or widget, starting with the providing
 *     plugin's component, such as a class name.
 * @return bool
 */
function block_dash_visible_addons($id) {
    if (!preg_match('/^\\\\?([a-z][a-z0-9]*_[a-z0-9_]+)/', $id, $matches)) {
        return true;
    }
    $component = $matches[1];
    if (!core_component::get_component_directory($component)) {
        return true;
    }

    $plugin = core_plugin_manager::instance()->get_plugin_info($component);
    if ($plugin && $plugin->get_parent_plugin() && $plugin->is_enabled() === false) {
        return false;
    }

    return empty(component_callback($component, 'extend_added_dependencies', [], ''));
}

/**
 * Get the disable addons list from the config file parameters.
 *
 * @return array $disabledaddons
 */
function block_dash_disabled_addons_list() {
    global $CFG;

    // Step 1: If a plugin config is present within the plugin, require it.
    // This step might not be necessary as the plugin's config.php might also be loaded already,
    // but better be safe than sorry.
    //
    // Regardless if the plugin's config.php is already loaded or not, a definition of
    // $CFG->dashdisabledaddons in that file will supersede a defition of $CFG->dashdisabledaddons
    // in Moodle's global config.php.
    //
    if (file_exists($CFG->dirroot . '/blocks/dash/config.php')) {
        // phpcs:disable moodle.Files.RequireLogin.Missing
        require_once($CFG->dirroot . '/blocks/dash/config.php');
        // phpcs:enable moodle.Files.RequireLogin.Missing
    }

    // Step 2: Pick disabled addons from the global variable, if it exists.
    $disabledaddons = isset($CFG->dashdisabledaddons) ? $CFG->dashdisabledaddons : [];

    // Return the list.
    return $disabledaddons;
}

/**
 * Get card block column class.
 *
 * @param int $column
 * @return string
 */
function block_dash_get_card_column_customclass($column) {
    switch ($column) {
        case 12:
            return 'one-column-block';
        case 6:
            return 'two-column-block';
        case 4:
            return 'three-column-block';
        case 3:
            return 'four-column-block';
        case 25:
            return 'five-column-block';
        case 2:
            return 'six-column-block';
        case 1:
            return 'twelve-column-block';
        default:
            return '';
    }
}

/**
 * User preferences of Dash that the user may change themselves, such as through web services.
 *
 * @return array
 */
function block_dash_user_preferences(): array {
    return [
        \block_dash\local\widget\whatsnew\whatsnew_widget::SEEN_PREFERENCE => [
            'type' => PARAM_INT,
            'null' => NULL_NOT_ALLOWED,
            'default' => 0,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
    ];
}
