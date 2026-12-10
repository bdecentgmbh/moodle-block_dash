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
 * Layout of the widgets that show the current user's own situation at a glance.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\widget;

/**
 * Layout of the widgets that show the current user's own situation at a glance.
 *
 * Without fields, filters, sorting or pagination. When the widget has nothing to show, its own message is shown,
 * unless the block has an empty state of its own.
 *
 * @package    block_dash
 */
abstract class glance_layout extends abstract_layout {
    /**
     * Data for the template.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template($output) {
        $templatedata = parent::export_for_template($output);

        $config = $this->get_data_source()->get_block_instance()->config ?? null;
        $ownemptystate = isset($config->emptystate['text']) && trim(strip_tags($config->emptystate['text'], '<img>')) !== '';
        $datasource = $this->get_data_source();
        if (!$ownemptystate && $datasource instanceof glance_widget) {
            $templatedata['noresult'] = $datasource->get_empty_message();
        }
        return $templatedata;
    }

    /**
     * The widgets have no fields to choose.
     *
     * @return bool
     */
    public function supports_field_visibility() {
        return false;
    }

    /**
     * The widgets have no filters.
     *
     * @return bool
     */
    public function supports_filtering() {
        return false;
    }

    /**
     * The widgets show everything at once.
     *
     * @return bool
     */
    public function supports_pagination() {
        return false;
    }

    /**
     * The widgets sort themselves.
     *
     * @return bool
     */
    public function supports_sorting() {
        return false;
    }
}
