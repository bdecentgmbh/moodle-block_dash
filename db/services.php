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
 * Define external service functions.
 *
 * @package    block_dash
 * @copyright  2019 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'block_dash_get_block_content' => [
        'classname'     => 'block_dash\external',
        'methodname'    => 'get_block_content',
        'description'   => 'Get rendered block content',
        'type'          => 'read',
        'ajax'          => true,
        'loginrequired' => false,
    ],

    'block_dash_submit_preferences_form' => [
        'classname'     => 'block_dash\external',
        'methodname'    => 'submit_preferences_form',
        'description'   => 'Handle preferences form submission.',
        'ajax'          => true,
        'type'          => 'write',
        'capabilities'  => 'block/dash:addinstance',
    ],

    'block_dash_groups_get_non_members' => [
        'classname' => 'block_dash\local\widget\groups\external',
        'methodname' => 'get_non_members',
        'description' => 'Search the users of a group\'s course who can be added to the group from the My groups widget.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'block/dash:mygroups_addusers',
    ],

    'block_dash_groups_add_members' => [
        'classname' => 'block_dash\local\widget\groups\external',
        'methodname' => 'add_members',
        'description' => 'Add users to a group from the My groups widget.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'block/dash:mygroups_addusers',
    ],

    'block_dash_groups_leave_group' => [
        'classname' => 'block_dash\local\widget\groups\external',
        'methodname' => 'leave_group',
        'description' => 'Leave one of the current user\'s groups from the My groups widget.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'block/dash:mygroups_leavegroup',
    ],

    'block_dash_groups_create_group' => [
        'classname' => 'block_dash\local\widget\groups\external',
        'methodname' => 'create_group',
        'description' => 'Create a group in one of the current user\'s courses from the My groups widget.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'block/dash:mygroups_creategroup',
    ],

    'block_dash_get_block_pagination' => [
        'classname'     => 'block_dash\external',
        'methodname'    => 'get_block_pagination',
        'description'   => 'Get rendered block pagination',
        'type'          => 'read',
        'ajax'          => true,
        'loginrequired' => false,
    ],

    'block_dash_addblock_options' => [
        'classname'   => 'block_dash\\external\\addblock_options',
        'description' => 'List the blocks and Dash gallery items that can be added to a page.',
        'type'        => 'read',
        'ajax'        => true,
    ],

    'block_dash_gallery_list' => [
        'classname'   => 'block_dash\\external\\gallery_list',
        'description' => 'List the gallery items the user may put into a Dash block.',
        'type'        => 'read',
        'ajax'        => true,
    ],

    'block_dash_gallery_preview' => [
        'classname'   => 'block_dash\\external\\gallery_preview',
        'description' => 'Render a gallery item, for previews.',
        'type'        => 'read',
        'ajax'        => true,
    ],

    'block_dash_gallery_use' => [
        'classname'   => 'block_dash\\external\\gallery_use',
        'description' => 'Copy a gallery item into a Dash block.',
        'type'        => 'write',
        'ajax'        => true,
    ],
];
