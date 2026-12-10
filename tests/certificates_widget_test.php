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
 * Unit tests for the My certificates widget.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash;

use block_dash\gallery\embed;
use block_dash\gallery\gallery;
use block_dash\local\data_source\data_source_factory;
use block_dash\local\widget\certificates\certificates_widget;

/**
 * Unit tests for the My certificates widget.
 *
 * @covers \block_dash\local\widget\certificates\certificates_widget
 * @covers \block_dash\local\widget\certificates\certificates_layout
 */
final class certificates_widget_test extends \advanced_testcase {
    /**
     * This method is called before each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Skip unless the Certificate manager is installed.
     */
    private function require_toolcertificate(): void {
        if (!\core_component::get_component_directory('tool_certificate')) {
            $this->markTestSkipped('tool_certificate is not installed.');
        }
    }

    /**
     * The widget is registered and a gallery item where a certificate plugin is installed.
     */
    public function test_registered_and_in_gallery(): void {
        $this->setAdminUser();
        gallery::purge_shipped_items();
        $supported = certificates_widget::is_supported();
        $this->assertSame($supported, data_source_factory::exists(certificates_widget::class));
        $item = gallery::get_item('block_dash:certificates');
        if (!$supported) {
            $this->assertNull($item);
            return;
        }
        $this->assertNotNull($item);
        $this->assertTrue($item->is_available());
        $html = embed::render('block_dash:certificates', \context_system::instance());
        $this->assertStringContainsString('dash-glance-certificates', $html);
        $this->assertStringContainsString(get_string('widget:certificates:empty', 'block_dash'), $html);
    }

    /**
     * Course certificates: the user's own, newest first, with expiry, archive and links; not another user's.
     */
    public function test_course_certificates(): void {
        global $DB;
        $this->require_toolcertificate();

        $generator = $this->getDataGenerator();
        $certgenerator = $generator->get_plugin_generator('tool_certificate');
        $course = $generator->create_course(['fullname' => 'Marketing 101']);
        $user = $generator->create_user();
        $other = $generator->create_user();
        $now = time();

        $templates = [];
        foreach (['First aid', 'Fire safety', 'Data protection', 'Site welcome'] as $name) {
            $templates[$name] = $certgenerator->create_template((object) ['name' => $name]);
        }
        $issues = [
            'First aid' => $certgenerator->issue(
                $templates['First aid'],
                $user,
                $now - DAYSECS,
                [],
                'mod_coursecertificate',
                $course->id
            ),
            'Fire safety' => $certgenerator->issue(
                $templates['Fire safety'],
                $user,
                $now + 10 * DAYSECS,
                [],
                'mod_coursecertificate',
                $course->id
            ),
            'Data protection' => $certgenerator->issue(
                $templates['Data protection'],
                $user,
                $now + 90 * DAYSECS,
                [],
                'mod_coursecertificate',
                $course->id
            ),
            'Site welcome' => $certgenerator->issue($templates['Site welcome'], $user),
        ];
        $certgenerator->issue($templates['First aid'], $other);
        // Issued on different days, the oldest first; Data protection was archived by a course reset.
        $day = 0;
        foreach ($issues as $name => $issue) {
            $DB->update_record('tool_certificate_issues', ['id' => $issue->id, 'timecreated' => $now - (10 - $day++) * DAYSECS,
                'archived' => (int) ($name === 'Data protection')]);
        }

        $this->setUser($user);
        $certificates = certificates_widget::get_certificates($user->id, $now);
        $this->assertSame(['Site welcome', 'Data protection', 'Fire safety', 'First aid'], array_column($certificates, 'name'));
        $byname = array_column($certificates, null, 'name');

        $this->assertTrue($byname['First aid']['expired']);
        $this->assertFalse($byname['First aid']['expiressoon']);
        $this->assertTrue($byname['Fire safety']['expiressoon']);
        $this->assertFalse($byname['Fire safety']['expired']);
        $this->assertFalse($byname['Data protection']['expiressoon']);
        $this->assertTrue($byname['Data protection']['archived']);
        $this->assertSame('', $byname['Site welcome']['expiry']);
        $this->assertSame('Marketing 101', $byname['First aid']['coursename']);
        $this->assertSame('', $byname['Site welcome']['coursename']);
        $this->assertSame('Download First aid, PDF', $byname['First aid']['downloadlabel']);
        $this->assertStringContainsString(
            'admin/tool/certificate/view.php?code=' . $issues['First aid']->code,
            $byname['First aid']['downloadurl']
        );
        $this->assertStringContainsString('admin/tool/certificate/index.php?code=', $byname['First aid']['verifyurl']);

        // The widget shows two, the rest behind "Show all".
        $widget = new certificates_widget(\context_system::instance());
        $widget->set_preferences(['numitems' => 2]);
        $data = $widget->build_widget();
        $this->assertSame(['Site welcome', 'Data protection'], array_column($data['certificates'], 'name'));
        $this->assertSame(['Fire safety', 'First aid'], array_column($data['more'], 'name'));
        $this->assertTrue($data['hasmore']);
        $this->assertSame('Show all 4', $data['showall']);

        // Without the capability to verify, no verification link.
        $userrole = $DB->get_field('role', 'id', ['shortname' => 'user']);
        assign_capability('tool/certificate:verify', CAP_PROHIBIT, $userrole, \context_system::instance()->id, true);
        $this->assertSame([''], array_unique(array_column(certificates_widget::get_certificates($user->id, $now), 'verifyurl')));

        // Another user has one certificate, and nobody sees the user's on their own widget.
        $this->setUser($other);
        $this->assertCount(1, certificates_widget::get_certificates($other->id, $now));
    }

    /**
     * Nothing for guests or on another user's profile; the user's own on their profile.
     */
    public function test_hidden(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $other = $generator->create_user();

        $this->setGuestUser();
        $this->assertTrue((new certificates_widget(\context_system::instance()))->is_hidden());

        $this->setUser($user);
        $this->assertFalse((new certificates_widget(\context_system::instance()))->is_hidden());
        foreach ([$other->id => true, $user->id => false] as $profileid => $hidden) {
            $context = \context_user::instance($profileid);
            $record = $generator->get_plugin_generator('block_dash')->create_dash_block([
                'parentcontextid' => \context_system::instance()->id,
                'pagetypepattern' => 'user-profile',
                'configdata' => (object) ['data_source_idnumber' => certificates_widget::class, 'preferences' => []],
            ]);
            $page = new \moodle_page();
            $page->set_context($context);
            $page->set_pagetype('user-profile');
            $page->set_url(new \moodle_url('/user/profile.php', ['id' => $profileid]));
            $block = block_instance('dash', $DB->get_record('block_instances', ['id' => $record->instance->id]), $page);
            $widget = new certificates_widget($context);
            $widget->set_block_instance($block);
            $this->assertSame($hidden, $widget->is_hidden(), "Profile of user $profileid");
            $this->assertSame(
                $hidden ? '' : get_string('widget:certificates:empty', 'block_dash'),
                strip_tags(explode('</p>', $widget->get_empty_message())[0])
            );
        }
    }

    /**
     * Custom certificates, where the plugin is installed: name, course, download, and verification only where anyone
     * may verify.
     */
    public function test_custom_certificates(): void {
        global $DB;
        if (!\core_component::get_component_directory('mod_customcert')) {
            $this->markTestSkipped('mod_customcert is not installed.');
        }

        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => 'Leadership']);
        $user = $generator->create_and_enrol($course, 'student');
        $open = $generator->create_module('customcert', ['course' => $course->id, 'name' => 'Leadership basics',
            'verifyany' => 1]);
        $closed = $generator->create_module('customcert', ['course' => $course->id, 'name' => 'Leadership advanced',
            'verifyany' => 0]);
        $now = time();
        foreach ([$open, $closed] as $i => $customcert) {
            $DB->insert_record('customcert_issues', ['userid' => $user->id, 'customcertid' => $customcert->id,
                'code' => 'CODE' . $i, 'emailed' => 0, 'timecreated' => $now - $i * DAYSECS]);
        }

        $this->setUser($user);
        $certificates = array_column(certificates_widget::get_certificates($user->id, $now), null, 'name');
        $this->assertSame('Leadership', $certificates['Leadership basics']['coursename']);
        $this->assertStringContainsString('mod/customcert/my_certificates.php', $certificates['Leadership basics']['downloadurl']);
        $this->assertStringContainsString('certificateid=' . $open->id, $certificates['Leadership basics']['downloadurl']);
        $this->assertStringContainsString('verify_certificate.php', $certificates['Leadership basics']['verifyurl']);
        $this->assertSame('', $certificates['Leadership advanced']['verifyurl']);
        $this->assertFalse($certificates['Leadership basics']['expired']);
    }
}
