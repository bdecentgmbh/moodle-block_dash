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
 * External API.
 *
 * @package    block_dash
 * @copyright  2019 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash;

defined('MOODLE_INTERNAL') || die('No direct access');

require_once("$CFG->dirroot/blocks/dash/lib.php");

use block_dash\local\block_builder;
use block_dash\local\dashboard_lookup;
use block_dash\local\data_source\form\preferences_form;
use block_dash\output\renderer;
use block_dash\local\configuration\configuration;
use block_dash\local\data_source\data_source_factory;
use block_dash\local\paginator;
use core_external\external_api;
use core_external\external_description;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * External API class.
 *
 * @package    block_dash
 * @copyright  2019 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class external extends external_api {
    // Region get_block_content.

    /**
     * Returns description of get_database_schema_structure() parameters.
     *
     * @return external_function_parameters
     */
    public static function get_block_pagination_parameters() {
        return self::get_block_content_parameters();
    }

    /**
     * Get block pagination.
     *
     * @param int $blockinstanceid
     * @param string $filterformdata
     * @param int $page
     * @param string $sortfield
     * @param string $sortdirection
     * @param string $pagelayout
     * @param int $pagecontext
     * @param string $galleryitem Shortname of an embedded gallery item.
     * @param int $contextid Context the gallery item is embedded in.
     * @param int $pagecourse Course of the page the block is shown on, where the page's context is outside it.
     *
     * @return array
     * @throws \coding_exception
     * @throws \invalid_parameter_exception
     * @throws \moodle_exception
     * @throws \restricted_context_exception
     */
    public static function get_block_pagination(
        $blockinstanceid,
        $filterformdata,
        $page,
        $sortfield,
        $sortdirection,
        $pagelayout = '',
        $pagecontext = 0,
        $galleryitem = '',
        $contextid = 0,
        $pagecourse = 0
    ) {
        global $PAGE, $DB, $OUTPUT, $SITE;

        return self::get_block_content(
            $blockinstanceid,
            $filterformdata,
            $page,
            $sortfield,
            $sortdirection,
            $pagelayout,
            $pagecontext,
            $galleryitem,
            $contextid,
            $pagecourse,
            true
        );
    }

    /**
     * Returns description of get_block_content() result value.
     *
     * @return external_description
     */
    public static function get_block_pagination_returns() {
        return new external_single_structure([
            'html' => new external_value(PARAM_RAW),
        ]);
    }

    /**
     * Returns a page as the one a block is shown on, for checking the block's restrictions.
     *
     * That is the block's parent context, or the page the request comes from when the block is shown there: the
     * parent context itself, or one of its children when the block is shown in sub contexts.
     *
     * The page's course is that of its context, or the course the request names when the page's context is outside
     * it, as a course's enrolment page is in the course's category. That course is used only if it is within the page's
     * context and the user may see it.
     *
     * @param \block_base $block
     * @param int $pagecontextid Context of the page the request comes from, if known.
     * @param int $pagecourseid Course of the page the request comes from, if its context is outside the course.
     * @return \moodle_page
     */
    protected static function get_block_page(\block_base $block, int $pagecontextid, int $pagecourseid = 0): \moodle_page {
        // An embedded gallery item is shown in the context it is embedded in, not in that of its host block.
        $context = $block instanceof \block_dash\gallery\embed_block
            ? \context::instance_by_id($block->instance->parentcontextid)
            : $block->context->get_parent_context();
        if ($pagecontextid && ($pagecontext = \context::instance_by_id($pagecontextid, IGNORE_MISSING))) {
            if (
                $pagecontext->id == $context->id
                || (!empty($block->instance->showinsubcontexts) && $pagecontext->is_child_of($context, false))
            ) {
                $context = $pagecontext;
            }
        }

        $page = new \moodle_page();
        [$context, $course, $cm] = get_context_info_array($context->id);
        if ((!$course || $course->id == SITEID) && $pagecourseid && $pagecourseid != SITEID) {
            $coursecontext = \context_course::instance($pagecourseid, IGNORE_MISSING);
            if ($coursecontext && $coursecontext->is_child_of($context, false)) {
                $pagecourse = get_course($pagecourseid);
                if ($pagecourse->visible || has_capability('moodle/course:viewhiddencourses', $coursecontext)) {
                    $course = $pagecourse;
                }
            }
        }
        if ($cm) {
            $page->set_cm($cm, $course);
        } else if ($course) {
            $page->set_course($course);
        }
        $page->set_context($context);

        return $page;
    }

    /**
     * Returns description of get_database_schema_structure() parameters.
     *
     * @return external_function_parameters
     */
    public static function get_block_content_parameters() {
        return new external_function_parameters([
            'block_instance_id' => new external_value(PARAM_INT),
            'filter_form_data' => new external_value(PARAM_RAW),
            'page' => new external_value(PARAM_INT, 'Paginator page.', VALUE_DEFAULT, 0),
            'sort_field' => new external_value(PARAM_TEXT, 'Field to sort by', VALUE_DEFAULT, null),
            'sort_direction' => new external_value(PARAM_TEXT, 'Sort direction of field', VALUE_DEFAULT, null),
            'pagelayout' => new external_value(PARAM_TEXT, 'pagelayout', VALUE_DEFAULT, ''),
            'pagecontext' => new external_value(PARAM_INT, 'Page Context', VALUE_DEFAULT, 0),
            'gallery_item' => new external_value(PARAM_RAW_TRIMMED, 'Shortname of an embedded gallery item', VALUE_DEFAULT, ''),
            'context_id' => new external_value(PARAM_INT, 'Context the gallery item is embedded in', VALUE_DEFAULT, 0),
            'page_course' => new external_value(
                PARAM_INT,
                'Course of the page, where the page context is outside it, as on a course\'s enrolment page',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Get block content.
     *
     * @param int $blockinstanceid
     * @param string $filterformdata
     * @param int $page
     * @param string $sortfield
     * @param string $sortdirection
     * @param string $pagelayout
     * @param int $pagecontext
     * @param string $galleryitem Shortname of an embedded gallery item, rendered instead of a block.
     * @param int $contextid Context the gallery item is embedded in.
     * @param int $pagecourse Course of the page the block is shown on, where the page's context is outside it.
     * @param bool $returnpagination If true, only return the pagination html. Not a parameter of the web service, so it
     *     comes after them all: the web service passes its parameters in the order of get_block_content_parameters().
     *
     * @return array
     * @throws \coding_exception
     * @throws \invalid_parameter_exception
     * @throws \moodle_exception
     * @throws \restricted_context_exception
     */
    public static function get_block_content(
        $blockinstanceid,
        $filterformdata,
        $page,
        $sortfield,
        $sortdirection,
        $pagelayout = '',
        $pagecontext = 0,
        $galleryitem = '',
        $contextid = 0,
        $pagecourse = 0,
        $returnpagination = false
    ) {
        global $PAGE, $DB, $OUTPUT, $SITE;

        $params = self::validate_parameters(self::get_block_content_parameters(), [
            'block_instance_id' => $blockinstanceid,
            'page' => $page,
            'filter_form_data' => $filterformdata,
            'sort_field' => $sortfield,
            'sort_direction' => $sortdirection,
            'pagelayout' => $pagelayout,
            'pagecontext' => $pagecontext,
            'gallery_item' => $galleryitem,
            'context_id' => $contextid,
            'page_course' => $pagecourse,
        ]);

        if ($pagecontext) {
            $context = \context::instance_by_id($pagecontext);
            $PAGE->set_context($context);
        }
        if ($pagelayout) {
            $PAGE->set_pagelayout($pagelayout);
        }
        $public = false;
        $item = null;
        if ($params['gallery_item'] !== '') {
            // An embedded gallery item has no block row: it is rebuilt from the item below, and access
            // is checked against the context it is embedded in, not against its host block.
            $item = \block_dash\gallery\gallery::get_item($params['gallery_item']);
            $accesscontext = \context::instance_by_id($params['context_id']);
            if (!$item || !$item->can_embed($accesscontext)) {
                throw new \moodle_exception('galleryerrornotusable', 'block_dash');
            }
        } else {
            $blockinstance = $DB->get_record(
                'block_instances',
                ['id' => $params['block_instance_id'], 'blockname' => 'dash'],
                '*',
                MUST_EXIST
            );
            \block_dash\local\gallery\host_block::refuse($blockinstance);
            $block = block_instance('dash', $blockinstance);
            $public = dashboard_lookup::is_public_dashboard($blockinstance);
            $accesscontext = $block->context;
        }

        if (!$public) {
            // Verify the block created for frontpage. and user not loggedin allow to access the block content.
            [$unused, $course, $cm] = get_context_info_array($accesscontext->id);
            if (isset($course->id) && $course->id == $SITE->id && !isloggedin()) {
                require_course_login($course);
                $coursecontext = \context_course::instance($course->id);
                $PAGE->set_context($coursecontext);
            } else {
                self::validate_context($accesscontext);
            }
        } else {
            $PAGE->set_context($accesscontext);
        }

        if ($item) {
            require_capability('moodle/block:view', $accesscontext);
            $block = \block_dash\gallery\embed_block::create($item, $accesscontext, $PAGE, $params['block_instance_id']);
        }

        // The block's own restrictions apply here as they do when the page shows the block. They depend on that page,
        // for example on the activity of an activity page, so they are checked for the page the block is shown on.
        require_capability('moodle/block:view', $block->context);
        $blockpage = self::get_block_page($block, (int) $params['pagecontext'], (int) $params['page_course']);
        $block->page = $blockpage;
        $visible = $block->verify_access_restrictions();
        $block->page = $PAGE;
        if (!$visible) {
            throw new \moodle_exception('nopermissions', 'error', '', get_string('view'));
        }
        // The data source finds the course the block is shown in through its page, as when the page shows the block.
        if ($blockpage->course->id != SITEID && $PAGE->course->id != $blockpage->course->id) {
            $PAGE->set_course($blockpage->course);
        }

        /** @var renderer $renderer */
        $renderer = $PAGE->get_renderer('block_dash');

        if ($block) {
            if ($params['sort_field']) {
                $block->set_sort($params['sort_field'], $params['sort_direction']);
            }

            $bb = block_builder::create($block);
            $bb->get_configuration()
                ->get_data_source()
                ->get_filter_collection()
                ->apply_filter_form_data($params['filter_form_data']);

            $bb->get_configuration()->get_data_source()->get_paginator()->set_current_page($params['page']);

            $datasource = $bb->get_configuration()->get_data_source();

            // ... Only need to send the pagination html.
            if ($returnpagination) {
                $datasource->set_data_pagination();
                return ['html' => $OUTPUT->render_from_template(paginator::TEMPLATE, $datasource
                    ->get_paginator()->export_for_template($OUTPUT))];
            }

            // Cloned from moodle lib\external\externalib.php 422.
            // Hack alert: Set a default URL to stop the annoying debug.
            $PAGE->set_url('/');
            // Hack alert: Forcing bootstrap_renderer to initiate moodle page.
            $OUTPUT->header();

            $PAGE->start_collecting_javascript_requirements();

            $datarendered = $renderer->render_data_source($bb->get_configuration()->get_data_source());

            $javascript = $PAGE->requires->get_end_code();
            $layout = '';
            if (!empty($block->config->preferences['layout'])) {
                $layout = str_replace('\\', '-', $block->config->preferences['layout']);
            }

            return [
                'html' => $datarendered,
                'scripts' => $javascript,
                'layoutclass' => $layout,
            ];
        }

        return ['html' => 'Error', 'scripts' => ''];
    }

    /**
     * Returns description of get_block_content() result value.
     *
     * @return external_description
     */
    public static function get_block_content_returns() {
        return new external_single_structure([
            'html' => new external_value(PARAM_RAW),
            'scripts' => new external_value(PARAM_RAW),
            'layoutclass' => new external_value(PARAM_TEXT, 'Layout class'),
        ]);
    }

    // Endregion.

    // Region submit_preferences_form.

    /**
     * Describes the parameters for submit_create_group_form webservice.
     * @return external_function_parameters
     */
    public static function submit_preferences_form_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context id for the block'),
            'jsonformdata' => new external_value(PARAM_RAW, 'The form data encoded as a json array'),
        ]);
    }

    /**
     * Submit the preferences form.
     *
     * @param int $contextid The context id for the course.
     * @param string $jsonformdata The data from the form, encoded as a json array.
     * @return array
     * @throws \invalid_parameter_exception
     * @throws \coding_exception
     * @throws \required_capability_exception
     * @throws \moodle_exception
     */
    public static function submit_preferences_form($contextid, $jsonformdata) {
        global $DB;

        $params = self::validate_parameters(self::submit_preferences_form_parameters(), [
            'contextid' => $contextid,
            'jsonformdata' => $jsonformdata,
        ]);

        $context = \context::instance_by_id($params['contextid'], MUST_EXIST);
        $blockinstance = block_dash_get_block_instance_by_context($context);

        self::validate_context($context);
        require_capability('block/dash:addinstance', $context);
        $block = block_instance('dash', $blockinstance);
        if (!block_dash_user_can_edit_block($block)) {
            throw new \required_capability_exception($context, 'moodle/block:edit', 'nopermissions', '');
        }

        $serialiseddata = json_decode($params['jsonformdata']);
        $data = [];
        parse_str($serialiseddata, $data);
        if (!empty($block->config)) {
            $config = clone($block->config);
        } else {
            $config = new \stdClass();
        }

        if (!isset($config->preferences)) {
            $config->preferences = [];
        }

        if (!isset($data['config_preferences']) || is_null($data['config_preferences'])) {
            $data['config_preferences'] = [];
        }

        if (isset($data['config_data_source_idnumber'])) {
            // A block gets only the data sources and widgets its edit form would offer this user.
            $current = $config->data_source_idnumber ?? null;
            if (
                $data['config_data_source_idnumber'] !== $current
                && !in_array($data['config_data_source_idnumber'], block_dash_choosable_data_sources($context), true)
            ) {
                throw new \required_capability_exception($context, 'block/dash:managedatasource', 'nopermissions', '');
            }
            $config->data_source_idnumber = $data['config_data_source_idnumber'];
            $datasource = data_source_factory::build_data_source(
                $config->data_source_idnumber,
                $context
            );
            if ($datasource) {
                if (method_exists($datasource, 'set_default_preferences')) {
                    $datasource->set_default_preferences($data);
                }
            }
        }

        $configpreferences = $data['config_preferences'];
        $config->preferences = self::recursive_config_merge($config->preferences, $configpreferences, '');

        // With the new preferences, such as all courses instead of this course, the user must still be one who may
        // choose the data source.
        $block->config = $config;
        $datasource = block_builder::create($block)->get_configuration()->get_data_source();
        if ($datasource && !$datasource->can_configure()) {
            throw new \required_capability_exception($context, 'block/dash:managedatasource', 'nopermissions', '');
        }
        $block->instance_config_save($config);

        return [
            'validationerrors' => false,
        ];
    }

    /**
     * Recursively merge in new config.
     *
     * @param string $existingconfig
     * @param array|object $newconfig
     * @param bool $recursive
     * @return mixed
     */
    private static function recursive_config_merge($existingconfig, $newconfig, $recursive = false) {
        // If existing config is a scalar value than always overwrite. No point in looping new config.
        // This allows preferences that were a scalar to be assigned as arrays by new preferences.
        if (is_scalar($existingconfig)) {
            return $newconfig;
        }

        // If array contains only scalars, overwrite with new config. No more looping required for this level.
        if (is_array($existingconfig) && !self::is_array_multidimensional($existingconfig)) {
            if (!$recursive) {
                return array_merge($existingconfig, $newconfig);
            } else {
                return $newconfig;
            }
        }

        // Recursively overwrite values.
        foreach ($newconfig as $key => $value) {
            if (is_scalar($value)) {
                $existingconfig[$key] = $value;
            } else if (is_array($value)) {
                $v = self::recursive_config_merge(isset($existingconfig[$key]) ? $existingconfig[$key]
                    : [], $newconfig[$key], true);
                unset($existingconfig[$key]);
                $existingconfig[$key] = $v;
            }
        }

        return $existingconfig;
    }

    /**
     * Check if array is multidimensional. True if it contains an array, false meaning all values are scalar.
     *
     * @param array $array
     * @return bool
     */
    private static function is_array_multidimensional(array $array): bool {
        foreach ($array as $element) {
            if (is_array($element)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns description of method result value.
     *
     * @return external_description
     * @since Moodle 3.0
     */
    public static function submit_preferences_form_returns() {
        return new external_single_structure([
            'validationerrors' => new external_value(PARAM_BOOL, 'Were there validation errors', VALUE_REQUIRED),
        ]);
    }

    // Endregion.
}
