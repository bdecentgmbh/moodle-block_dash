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

namespace block_dash\admin;

use block_dash\local\chooser;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * A choice of the feature chooser's items: the gallery's items and the data sources and widgets of the site.
 *
 * The items are loaded only when the setting is shown or saved, as listing them builds every data source.
 *
 * @package    block_dash
 * @copyright  2026 bdecent GmbH <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_chooser_items extends \admin_setting_configmultiselect {
    /**
     * A setting of chooser items.
     *
     * @param string $name
     * @param string $visiblename
     * @param string $description
     * @param string[] $defaultsetting Shortnames chosen by default.
     */
    public function __construct($name, $visiblename, $description, array $defaultsetting = []) {
        parent::__construct($name, $visiblename, $description, $defaultsetting, null);
    }

    /**
     * The items, by name; with "(not installed)" for chosen items the site doesn't have.
     *
     * @return bool
     */
    public function load_choices() {
        if (is_array($this->choices)) {
            return true;
        }
        $this->choices = [];
        foreach (chooser::get_items(\context_system::instance(), false) as $shortname => $item) {
            $this->choices[$shortname] = $item->get_name();
        }
        foreach (array_merge((array) $this->get_setting(), (array) $this->get_defaultsetting()) as $shortname) {
            if ($shortname !== '' && !isset($this->choices[$shortname])) {
                $this->choices[$shortname] = get_string('choosernotinstalled', 'block_dash', $shortname);
            }
        }
        return true;
    }
}
