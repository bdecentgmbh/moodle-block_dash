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
 * My certificates widget: the user's own certificates, one click to download each.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\widget\certificates;

use block_dash\local\widget\glance_widget;
use moodle_url;

/**
 * My certificates widget: the user's own certificates, one click to download each.
 *
 * The certificates come from Custom certificate (mod_customcert) and from Course certificate and the Certificate
 * manager (mod_coursecertificate with tool_certificate), each where it's installed. Every issue the plugins keep is
 * listed, also of hidden courses and archived after a course reset, as the certificate was earned. Only the current
 * user's own certificates are shown, never another user's.
 *
 * @package    block_dash
 */
class certificates_widget extends glance_widget {
    /** Certificates shown before "Show all". */
    public const DEFAULT_ITEMS = 5;

    /** Most certificates read of each source. */
    public const MAX_ISSUES = 200;

    /** Period before the expiry in which a certificate expires soon. */
    public const EXPIRES_SOON = 30 * DAYSECS;

    /**
     * Short name of the widget.
     *
     * @return string
     */
    public static function get_shortname(): string {
        return 'certificates';
    }

    /**
     * Whether a certificate plugin the widget reads is installed.
     *
     * @return bool
     */
    public static function is_supported(): bool {
        return self::has_customcert() || self::has_toolcertificate();
    }

    /**
     * Whether Custom certificate is installed.
     *
     * @return bool
     */
    protected static function has_customcert(): bool {
        return \core_component::get_component_directory('mod_customcert') && get_config('mod_customcert', 'version');
    }

    /**
     * Whether the Certificate manager, which Course certificate issues through, is installed.
     *
     * @return bool
     */
    protected static function has_toolcertificate(): bool {
        return \core_component::get_component_directory('tool_certificate') && get_config('tool_certificate', 'version')
            && class_exists('\tool_certificate\template');
    }

    /**
     * Layout of the widget.
     *
     * @return certificates_layout
     */
    public function layout() {
        return new certificates_layout($this);
    }

    /**
     * Settings of the widget: how many certificates show before "Show all".
     *
     * @param \MoodleQuickForm $mform
     */
    protected function add_settings(\MoodleQuickForm $mform): void {
        $mform->addElement('text', 'config_preferences[numitems]', get_string('widget:certificates:numitems', 'block_dash'));
        $mform->setType('config_preferences[numitems]', PARAM_INT);
        $mform->setDefault('config_preferences[numitems]', self::DEFAULT_ITEMS);
        $mform->addHelpButton('config_preferences[numitems]', 'widget:certificates:numitems', 'block_dash');
    }

    /**
     * Hidden on the profile page of another user, whose certificates the widget doesn't show, and for guests.
     *
     * @return bool
     */
    public function is_hidden(): bool {
        global $USER;

        if (!isloggedin() || isguestuser()) {
            return true;
        }
        $block = $this->get_block_instance();
        $page = $block->page ?? null;
        return $page && $page->pagetype === 'user-profile' && $page->context->contextlevel == CONTEXT_USER
            && $page->context->instanceid != $USER->id;
    }

    /**
     * Nothing to say where the widget is hidden.
     *
     * @return string HTML
     */
    public function get_empty_message(): string {
        if ($this->is_hidden()) {
            return '';
        }
        return \html_writer::tag('p', get_string('widget:certificates:empty', 'block_dash'), ['class' => 'text-muted mb-1'])
            . \html_writer::tag('p', get_string('widget:certificates:emptyhint', 'block_dash'), [
                'class' => 'small text-muted mb-0',
            ]);
    }

    /**
     * Data of the widget.
     *
     * @return array
     */
    protected function get_glance_data(): array {
        global $USER;

        if ($this->is_hidden()) {
            return [];
        }
        $certificates = self::get_certificates((int) $USER->id);
        if (!$certificates) {
            return [];
        }
        $numitems = $this->get_int_preference('numitems', self::DEFAULT_ITEMS, 1, 50);
        $more = array_slice($certificates, $numitems);
        return [
            'certificates' => array_slice($certificates, 0, $numitems),
            'more' => $more,
            'hasmore' => !empty($more),
            'showall' => get_string('widget:certificates:showall', 'block_dash', count($certificates)),
        ];
    }

    /**
     * The certificates of a user from all sources, newest first.
     *
     * @param int $userid
     * @param int|null $now
     * @return array Of ['name', 'coursename', 'date', 'datetitle', 'expired', 'expiressoon', 'expiry', 'archived',
     *     'downloadurl', 'downloadlabel', 'verifyurl', 'verifylabel', 'source', 'time']
     */
    public static function get_certificates(int $userid, ?int $now = null): array {
        $now = $now ?? time();
        $issues = [];
        if (self::has_customcert()) {
            $issues = array_merge($issues, self::get_customcert_issues($userid));
        }
        if (self::has_toolcertificate()) {
            $issues = array_merge($issues, self::get_toolcertificate_issues($userid));
        }
        usort($issues, function ($a, $b) {
            return [$b['time'], $b['name']] <=> [$a['time'], $a['name']];
        });

        $dateformat = get_string('strftimedate', 'langconfig');
        foreach ($issues as &$issue) {
            $issue['date'] = userdate($issue['time'], $dateformat);
            $issue['datetitle'] = userdate($issue['time']);
            $expires = $issue['expires'] ?? 0;
            $issue['expired'] = $expires && $expires <= $now;
            $issue['expiressoon'] = $expires && !$issue['expired'] && $expires - $now <= self::EXPIRES_SOON;
            $issue['expiry'] = $expires ? userdate($expires, $dateformat) : '';
            $issue['downloadlabel'] = get_string('widget:certificates:download', 'block_dash', $issue['plainname']);
            $issue['verifylabel'] = get_string('widget:certificates:verifylabel', 'block_dash', $issue['plainname']);
            unset($issue['expires'], $issue['plainname']);
        }
        return $issues;
    }

    /**
     * The user's issues of Custom certificate.
     *
     * Its download page checks that the certificate was issued to the user, so it works also for courses the user can
     * no longer enter. Verification links only where the certificate lets anyone verify it.
     *
     * @param int $userid
     * @return array
     */
    protected static function get_customcert_issues(int $userid): array {
        global $DB;

        $moduleid = $DB->get_field('modules', 'id', ['name' => 'customcert']);
        $sql = "SELECT ci.id, ci.code, ci.timecreated, c.id AS customcertid, c.name, c.course, c.verifyany,
                       co.fullname AS coursename, cm.id AS cmid
                  FROM {customcert_issues} ci
                  JOIN {customcert} c ON c.id = ci.customcertid
                  JOIN {course} co ON co.id = c.course
             LEFT JOIN {course_modules} cm ON cm.instance = c.id AND cm.module = :moduleid
                 WHERE ci.userid = :userid
              ORDER BY ci.timecreated DESC, ci.id DESC";
        $records = $DB->get_records_sql($sql, ['userid' => $userid, 'moduleid' => (int) $moduleid], 0, self::MAX_ISSUES);

        $issues = [];
        foreach ($records as $record) {
            $coursecontext = \context_course::instance($record->course, IGNORE_MISSING);
            $context = ($record->cmid ? \context_module::instance($record->cmid, IGNORE_MISSING) : null) ?: $coursecontext;
            $name = format_string($record->name, true, ['context' => $context]);
            $verifyurl = '';
            if ($record->verifyany && $record->cmid && $context instanceof \context_module && $record->code) {
                $verifyurl = (new moodle_url('/mod/customcert/verify_certificate.php', [
                    'contextid' => $context->id,
                    'code' => $record->code,
                ]))->out(false);
            }
            $issues[] = [
                'name' => $name,
                'plainname' => html_entity_decode(strip_tags($name), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'coursename' => $coursecontext ? format_string($record->coursename, true, ['context' => $coursecontext]) : '',
                'time' => (int) $record->timecreated,
                'expires' => 0,
                'archived' => false,
                'downloadurl' => (new moodle_url('/mod/customcert/my_certificates.php', [
                    'userid' => $userid,
                    'certificateid' => $record->customcertid,
                    'downloadcert' => 1,
                ]))->out(false),
                'verifyurl' => $verifyurl,
                'source' => 'customcert',
            ];
        }
        return $issues;
    }

    /**
     * The user's issues of the Certificate manager, as Course certificate or an admin issued them.
     *
     * Its view page makes the PDF the first time it's asked for, so the widget doesn't make any. Its verification page
     * is public where verifying is allowed.
     *
     * @param int $userid
     * @return array
     */
    protected static function get_toolcertificate_issues(int $userid): array {
        global $DB;

        $sql = "SELECT ci.id, ci.code, ci.timecreated, ci.expires, ci.archived, ci.courseid, t.name, t.contextid,
                       co.fullname AS coursename
                  FROM {tool_certificate_issues} ci
                  JOIN {tool_certificate_templates} t ON t.id = ci.templateid
             LEFT JOIN {course} co ON co.id = ci.courseid
                 WHERE ci.userid = :userid
              ORDER BY ci.timecreated DESC, ci.id DESC";
        $records = $DB->get_records_sql($sql, ['userid' => $userid], 0, self::MAX_ISSUES);
        $canverify = \tool_certificate\permission::can_verify();

        $issues = [];
        foreach ($records as $record) {
            $context = \context::instance_by_id($record->contextid, IGNORE_MISSING) ?: \context_system::instance();
            $coursecontext = $record->courseid && $record->coursename !== null
                ? \context_course::instance($record->courseid, IGNORE_MISSING) : null;
            $name = format_string($record->name, true, ['context' => $context]);
            $issues[] = [
                'name' => $name,
                'plainname' => html_entity_decode(strip_tags($name), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'coursename' => $coursecontext ? format_string($record->coursename, true, ['context' => $coursecontext]) : '',
                'time' => (int) $record->timecreated,
                'expires' => (int) $record->expires,
                'archived' => !empty($record->archived),
                'downloadurl' => \tool_certificate\template::view_url($record->code)->out(false),
                'verifyurl' => $canverify ? \tool_certificate\template::verification_url($record->code)->out(false) : '',
                'source' => 'tool_certificate',
            ];
        }
        return $issues;
    }
}
