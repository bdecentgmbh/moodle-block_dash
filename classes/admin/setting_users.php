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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * A setting of users, chosen by searching: only the chosen users are loaded, not every user of the site.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_users extends \admin_setting_configmultiselect {
    /**
     * The setting, with no choices yet.
     *
     * @param string $name
     * @param string $visiblename
     * @param string $description
     */
    public function __construct($name, $visiblename, $description) {
        parent::__construct($name, $visiblename, $description, [], null);
    }

    /**
     * The chosen users only; the others are found by searching.
     *
     * @return bool
     */
    public function load_choices() {
        // The parent reads the setting as an array of ids already, or null before it is saved.
        $this->choices = self::get_users(array_filter((array) $this->get_setting()));
        return true;
    }

    /**
     * Save the chosen users that exist.
     *
     * @param array $data
     * @return string Empty, or an error.
     */
    public function write_setting($data) {
        if (!is_array($data)) {
            return '';
        }
        $ids = array_keys(self::get_users(array_filter($data, 'is_numeric')));
        return $this->config_write($this->name, implode(',', $ids)) ? '' : get_string('errorsetting', 'admin');
    }

    /**
     * The select, searching users as it is typed in.
     *
     * @param mixed $data
     * @param string $query
     * @return string
     */
    public function output_html($data, $query = '') {
        global $OUTPUT, $PAGE;
        $PAGE->requires->js_call_amd('core/form-autocomplete', 'enhance', [
            '#' . $this->get_id(), false, 'core_user/form_user_selector', get_string('search'),
        ]);
        $this->load_choices();
        if ($this->choices) {
            return parent::output_html($data, $query);
        }
        // Core leaves out a select without choices. Before anybody is chosen this one has none, the search fills it.
        $element = $OUTPUT->render_from_template('core_admin/setting_configmultiselect', (object) [
            'id' => $this->get_id(),
            'name' => $this->get_full_name(),
            'size' => 1,
            'options' => [],
        ]);
        return format_admin_setting($this, $this->visiblename, $element, $this->description, true, '', null, $query);
    }

    /**
     * Names of the users who exist, are confirmed and aren't the guest, by id.
     *
     * @param array $ids
     * @return string[]
     */
    private static function get_users(array $ids): array {
        global $DB, $CFG;
        if (!$ids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_map('intval', $ids), SQL_PARAMS_NAMED);
        $namefields = \core_user\fields::for_name()->get_sql('u')->selects;
        $users = $DB->get_records_sql("SELECT u.id $namefields
                                         FROM {user} u
                                        WHERE u.id $insql AND u.confirmed = 1 AND u.deleted = 0 AND u.id <> :guest
                                     ORDER BY u.lastname, u.firstname", $params + ['guest' => $CFG->siteguest]);
        return array_map('fullname', $users);
    }
}
