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
 * Unit tests for the widgets that show the user's own situation at a glance.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash;

use block_dash\gallery\embed;
use block_dash\gallery\gallery;
use block_dash\local\data_source\data_source_factory;
use block_dash\local\widget\announcements\announcements_widget;
use block_dash\local\widget\continuelearning\continuelearning_widget;
use block_dash\local\widget\courseprogress\courseprogress_widget;
use block_dash\local\widget\coursemeta\coursemeta_widget;
use block_dash\local\widget\courseteam\courseteam_widget;
use block_dash\local\widget\duesoon\duesoon_widget;
use block_dash\local\widget\glance_widget;
use block_dash\local\widget\tograde\tograde_widget;
use block_dash\local\widget\whatsnew\whatsnew_widget;

/**
 * Unit tests for the widgets that show the user's own situation at a glance.
 *
 * @covers \block_dash\local\widget\glance_widget
 * @covers \block_dash\local\widget\glance_layout
 * @covers \block_dash\local\widget\continuelearning\continuelearning_widget
 * @covers \block_dash\local\widget\courseprogress\courseprogress_widget
 * @covers \block_dash\local\widget\duesoon\duesoon_widget
 * @covers \block_dash\local\widget\courseteam\courseteam_widget
 * @covers \block_dash\local\widget\coursemeta\coursemeta_widget
 * @covers \block_dash\local\widget\announcements\announcements_widget
 * @covers \block_dash\local\widget\tograde\tograde_widget
 * @covers \block_dash\local\widget\whatsnew\whatsnew_widget
 */
final class glance_widgets_test extends \advanced_testcase {
    /**
     * This method is called before each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('enablecompletion', 1);
        set_config('enableavailability', 1);
    }

    /**
     * A course with activities that have completion: done, hidden, restricted, without completion, and to do.
     *
     * @return array [course, student, cms keyed done, hidden, restricted, nocompletion, todo]
     */
    private function create_course_with_activities(): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1]);
        $student = $generator->create_and_enrol($course, 'student', ['firstname' => 'Mara']);

        $restriction = json_encode(['op' => '&', 'c' => [['type' => 'date', 'd' => '>=', 't' => time() + WEEKSECS]],
            'showc' => [true]]);
        $cms = [
            'done' => $generator->create_module('page', ['course' => $course->id, 'name' => 'Done'], ['completion' => 1]),
            'hidden' => $generator->create_module(
                'page',
                ['course' => $course->id, 'name' => 'Hidden', 'visible' => 0],
                ['completion' => 1]
            ),
            'restricted' => $generator->create_module('page', ['course' => $course->id, 'name' => 'Restricted',
                'availability' => $restriction], ['completion' => 1]),
            'nocompletion' => $generator->create_module('page', ['course' => $course->id, 'name' => 'No completion']),
            'todo' => $generator->create_module('page', ['course' => $course->id, 'name' => 'To do'], ['completion' => 1]),
        ];

        $completion = new \completion_info($course);
        $completion->update_state(get_coursemodule_from_id('page', $cms['done']->cmid), COMPLETION_COMPLETE, $student->id);

        return [$course, $student, $cms];
    }

    /**
     * A Dash block of a widget, on a page of the context, as the current user sees it.
     *
     * @param string $widget Class of the widget.
     * @param \context $context Context of the page, a course or the system.
     * @param array $config Further config of the block.
     * @return \block_base
     */
    private function create_block_of(string $widget, \context $context, array $config = []): \block_base {
        global $DB;

        $block = $this->getDataGenerator()->get_plugin_generator('block_dash')->create_dash_block([
            'parentcontextid' => $context->id,
            'pagetypepattern' => $context->contextlevel == CONTEXT_COURSE ? 'course-view-*' : 'my-index',
            'configdata' => (object) (['data_source_idnumber' => $widget, 'preferences' => []] + $config),
        ]);
        $page = new \moodle_page();
        $page->set_context($context);
        $page->set_pagetype($context->contextlevel == CONTEXT_COURSE ? 'course-view-topics' : 'my-index');
        $page->set_url(new \moodle_url('/'));
        return block_instance('dash', $DB->get_record('block_instances', ['id' => $block->instance->id]), $page);
    }

    /**
     * The widgets are registered, and each is a gallery item that can be used.
     */
    public function test_registered_and_in_gallery(): void {
        $this->setAdminUser();
        gallery::purge_shipped_items();
        $widgets = [
            'continue-learning' => continuelearning_widget::class,
            'course-progress' => courseprogress_widget::class,
            'due-soon' => duesoon_widget::class,
            'course-team' => courseteam_widget::class,
            'course-details' => coursemeta_widget::class,
            'announcements' => announcements_widget::class,
            'to-grade' => tograde_widget::class,
            'whats-new' => whatsnew_widget::class,
        ];
        $course = $this->getDataGenerator()->create_course();
        foreach ($widgets as $name => $class) {
            $this->assertTrue(data_source_factory::exists($class), $class);
            $item = gallery::get_item('block_dash:' . $name);
            $this->assertNotNull($item, $name);
            $this->assertTrue($item->is_available(), $name);
            $this->assertSame($class, $item->get_data_source());
            $this->assertNotEmpty($item->get_name());
            // Each renders as a block would; those hidden when empty show nothing to the admin here, except the course
            // details, as every course has a short name.
            $html = embed::render('block_dash:' . $name, \context_course::instance($course->id));
            if (empty($item->get_data()['config']['hide_when_empty']) || $name === 'course-details') {
                $this->assertStringContainsString('dash-glance', $html, $name);
            } else {
                $this->assertStringNotContainsString('dash-glance', $html, $name);
            }
        }
    }

    /**
     * Relative times and periods are in the largest unit that fits.
     */
    public function test_relative_time(): void {
        $now = 1764403200;
        $this->assertSame('just now', glance_widget::relative_time($now - 10, $now));
        $this->assertSame('5 mins ago', glance_widget::relative_time($now - 5 * MINSECS - 20, $now));
        $this->assertSame('in 3 hours', glance_widget::relative_time($now + 3 * HOURSECS + 100, $now));
        $this->assertSame('2 days ago', glance_widget::relative_time($now - 2 * DAYSECS - HOURSECS, $now));
        $this->assertSame('1 day', glance_widget::days_period(HOURSECS));
        $this->assertSame('3 days', glance_widget::days_period(2 * DAYSECS + 1));
    }

    /**
     * Progress counts only the activities with completion the user can see; hidden and restricted ones don't count.
     */
    public function test_course_progress_counts_visible_activities(): void {
        [$course, $student] = $this->create_course_with_activities();
        $this->setUser($student);

        $progress = glance_widget::get_completion_progress($course, $student->id);
        $this->assertSame(2, $progress['total']);
        $this->assertSame(1, $progress['done']);
        $this->assertSame(50, $progress['percent']);
        $this->assertSame('To do', $progress['next']->name);

        $widget = new courseprogress_widget(\context_course::instance($course->id));
        $data = $widget->build_widget();
        $this->assertSame(50, $data['percent']);
        $this->assertSame('1 of 2 activities done', $data['summary']);

        // Not on pages outside a course.
        $widget = new courseprogress_widget(\context_user::instance($student->id));
        $this->assertSame([], $widget->build_widget());
        $this->assertTrue($widget->is_empty());

        // Not in courses without completion.
        $other = $this->getDataGenerator()->create_course(['enablecompletion' => 0]);
        $this->getDataGenerator()->enrol_user($student->id, $other->id, 'student');
        $widget = new courseprogress_widget(\context_course::instance($other->id));
        $this->assertSame([], $widget->build_widget());
    }

    /**
     * The countdown tells when the course starts, ends, or when the user completed it.
     */
    public function test_course_progress_countdown(): void {
        global $DB;

        $now = time();
        $user = $this->getDataGenerator()->create_user();
        $course = (object) ['id' => 0, 'startdate' => $now + 3 * DAYSECS - HOURSECS, 'enddate' => 0];
        $this->assertStringStartsWith('Starts in 3 days, on ', courseprogress_widget::get_countdown($course, $user->id, $now));

        $course = $this->getDataGenerator()->create_course(['startdate' => $now - WEEKSECS, 'enddate' => $now + 10 * DAYSECS]);
        $this->assertStringStartsWith('Ends in 10 days, on ', courseprogress_widget::get_countdown($course, $user->id, $now));

        $DB->insert_record('course_completions', ['userid' => $user->id, 'course' => $course->id,
            'timeenrolled' => $now - WEEKSECS, 'timestarted' => $now - WEEKSECS, 'timecompleted' => $now - DAYSECS]);
        $this->assertStringStartsWith('Completed on ', courseprogress_widget::get_countdown($course, $user->id, $now));

        $course = $this->getDataGenerator()->create_course(['startdate' => $now - WEEKSECS, 'enddate' => 0]);
        $this->assertSame('', courseprogress_widget::get_countdown($course, $user->id, $now));
    }

    /**
     * Continue learning takes the user to the next activity of the enrolled course they accessed last.
     */
    public function test_continue_learning(): void {
        global $DB;

        [$course, $student, $cms] = $this->create_course_with_activities();
        $older = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($student->id, $older->id, 'student');
        $notenrolled = $this->getDataGenerator()->create_course();
        $now = time();
        foreach ([$older->id => $now - DAYSECS, $course->id => $now - HOURSECS, $notenrolled->id => $now - MINSECS] as $id => $t) {
            $DB->insert_record('user_lastaccess', ['userid' => $student->id, 'courseid' => $id, 'timeaccess' => $t]);
        }
        $DB->insert_record('block_recentlyaccesseditems', ['userid' => $student->id, 'courseid' => $course->id,
            'cmid' => $cms['done']->cmid, 'timeaccess' => $now - 2 * HOURSECS]);
        // The hidden activity visited later doesn't count, the student can't see it any more.
        $DB->insert_record('block_recentlyaccesseditems', ['userid' => $student->id, 'courseid' => $course->id,
            'cmid' => $cms['hidden']->cmid, 'timeaccess' => $now - HOURSECS]);

        $this->setUser($student);
        $widget = new continuelearning_widget(\context_user::instance($student->id));
        $data = $widget->build_widget();

        $this->assertSame($course->fullname, $data['coursename']);
        $this->assertSame(
            ['done' => 1, 'total' => 2, 'percent' => 50, 'summary' => '1 of 2 activities done'],
            $data['progress']
        );
        $this->assertSame('To do', $data['next']['name']);
        $this->assertSame($data['next']['url'], $data['continueurl']);
        $this->assertStringContainsString('mod/page/view.php?id=' . $cms['todo']->cmid, $data['continueurl']);
        $this->assertSame('Last visited: Done, 2 hours ago', $data['lastvisited']);
        $this->assertStringContainsString('Mara', $data['greeting']);
        $this->assertSame('Continue', $data['buttonlabel']);

        // Nothing to continue: a link to the user's courses.
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($other);
        $widget = new continuelearning_widget(\context_user::instance($other->id));
        $this->assertTrue($widget->is_empty());
        $this->assertStringContainsString('/my/courses.php', $widget->get_empty_message());
    }

    /**
     * A user who hasn't opened any course yet is offered to start the unfinished course they did something in last,
     * not one that has not started or that they completed.
     */
    public function test_continue_learning_without_access(): void {
        global $DB;

        [$course, $student, $cms] = $this->create_course_with_activities();
        $started = $this->getDataGenerator()->create_course(['startdate' => time() - MINSECS]);
        $future = $this->getDataGenerator()->create_course(['startdate' => time() + 7 * DAYSECS]);
        $completed = $this->getDataGenerator()->create_course(['startdate' => time() - 2 * DAYSECS]);
        foreach ([$started, $future, $completed] as $other) {
            $this->getDataGenerator()->enrol_user($student->id, $other->id, 'student');
        }
        $DB->insert_record('course_completions', ['userid' => $student->id, 'course' => $completed->id,
            'timeenrolled' => time() - 2 * DAYSECS, 'timestarted' => time() - 2 * DAYSECS, 'timecompleted' => time()]);
        $this->assertSame(0, $DB->count_records('user_lastaccess', ['userid' => $student->id]));

        // The course with the activity the student completed comes first.
        $this->setUser($student);
        $data = (new continuelearning_widget(\context_user::instance($student->id)))->build_widget();
        $this->assertSame($course->fullname, $data['coursename']);
        $this->assertSame('Start', $data['buttonlabel']);
        $this->assertSame('To do', $data['next']['name']);

        // Without any completion, the course that started last.
        $DB->delete_records('course_modules_completion', ['userid' => $student->id]);
        $this->assertSame($started->id, continuelearning_widget::get_course_to_start($student->id)->id);
    }

    /**
     * The greeting is by the time of day in the user's time zone.
     */
    public function test_greeting(): void {
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Mara', 'timezone' => 'Europe/Berlin']);
        $this->setUser($user);
        $day = (new \DateTime('2026-11-29 00:00', new \DateTimeZone('UTC')))->getTimestamp();
        $this->assertSame('Good morning, Mara', continuelearning_widget::get_greeting($user, $day + 8 * HOURSECS));
        $this->assertSame('Good afternoon, Mara', continuelearning_widget::get_greeting($user, $day + 11 * HOURSECS));
        $this->assertSame('Good evening, Mara', continuelearning_widget::get_greeting($user, $day + 20 * HOURSECS));
        // 03:30 UTC is 04:30 in Berlin, still night.
        $this->assertSame('Good evening, Mara', continuelearning_widget::get_greeting($user, $day + 7 * HOURSECS / 2));
    }

    /**
     * Due soon lists overdue items first, then those due within the days ahead; on a course page only that course's.
     */
    public function test_due_soon(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => 'Statistics']);
        $other = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $generator->enrol_user($student->id, $other->id, 'student');
        $now = time();
        $record = ['course' => $course->id, 'assignsubmission_onlinetext_enabled' => 1];
        $generator->create_module('assign', $record + ['name' => 'Overdue', 'duedate' => $now - 2 * DAYSECS]);
        $generator->create_module('assign', $record + ['name' => 'Soon', 'duedate' => $now + 3 * DAYSECS]);
        $generator->create_module('assign', $record + ['name' => 'Later', 'duedate' => $now + 20 * DAYSECS]);
        $generator->create_module('assign', ['course' => $other->id, 'name' => 'Elsewhere',
            'assignsubmission_onlinetext_enabled' => 1, 'duedate' => $now + DAYSECS]);

        $this->setUser($student);
        $widget = new duesoon_widget(\context_user::instance($student->id));
        $data = $widget->build_widget();
        $this->assertSame(['Overdue'], array_column($data['overdue'], 'name'));
        $this->assertSame('2 days ago', $data['overdue'][0]['when']);
        $this->assertSame('Statistics', $data['overdue'][0]['coursename']);
        $this->assertSame(['Elsewhere', 'Soon'], array_column($data['upcoming'], 'name'));
        $this->assertSame('Next 7 days', $data['upcomingtitle']);

        $widget = new duesoon_widget(\context_course::instance($course->id));
        $widget->set_preferences(['daysahead' => 30]);
        $data = $widget->build_widget();
        $this->assertSame(['Overdue'], array_column($data['overdue'], 'name'));
        $this->assertSame(['Soon', 'Later'], array_column($data['upcoming'], 'name'));
        $this->assertStringContainsString('course=' . $course->id, $data['calendarurl']);

        // Nothing due for someone without courses.
        $this->setUser($generator->create_user());
        $widget = new duesoon_widget(\context_system::instance());
        $this->assertTrue($widget->is_empty());
    }

    /**
     * The course team lists the course contacts grouped by role, with messaging where allowed.
     */
    public function test_course_team(): void {
        global $CFG, $DB;

        $editingteacher = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        $teacher = $DB->get_field('role', 'id', ['shortname' => 'teacher']);
        set_config('coursecontact', $editingteacher . ',' . $teacher);

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher1 = $generator->create_and_enrol($course, 'editingteacher', ['lastname' => 'A']);
        $teacher2 = $generator->create_and_enrol($course, 'editingteacher', ['lastname' => 'B']);
        $assistant = $generator->create_and_enrol($course, 'teacher');
        $student = $generator->create_and_enrol($course, 'student');

        $this->setUser($student);
        $widget = new courseteam_widget(\context_course::instance($course->id));
        $roles = $widget->build_widget()['roles'];
        $this->assertCount(2, $roles);
        $this->assertEquals($editingteacher, $roles[0]['id']);
        $this->assertEqualsCanonicalizing([$teacher1->id, $teacher2->id], array_column($roles[0]['users'], 'id'));
        $this->assertEquals([$assistant->id], array_column($roles[1]['users'], 'id'));
        $this->assertArrayHasKey('messageurl', $roles[0]['users'][0]);
        $this->assertArrayHasKey('messageurl', $roles[0]['users'][1]);
        $this->assertStringContainsString('message/index.php?id=' . $assistant->id, $roles[1]['users'][0]['messageurl']);
        $this->assertStringContainsString('user/view.php', $roles[1]['users'][0]['profileurl']);

        // No message buttons when messaging is off.
        set_config('messaging', 0);
        $widget = new courseteam_widget(\context_course::instance($course->id));
        $roles = $widget->build_widget()['roles'];
        $this->assertArrayNotHasKey('messageurl', $roles[0]['users'][0]);

        // Nothing outside a course.
        $widget = new courseteam_widget(\context_user::instance($student->id));
        $this->assertTrue($widget->is_empty());
    }

    /**
     * Course details show the chosen fields the user may see, leave out empty ones, and show people by role.
     */
    public function test_course_details(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $category = $generator->create_custom_field_category(['name' => 'Study']);
        $generator->create_custom_field(['categoryid' => $category->get('id'), 'type' => 'text', 'shortname' => 'ects',
            'name' => 'ECTS', 'configdata' => ['visibility' => 2]]);
        $generator->create_custom_field(['categoryid' => $category->get('id'), 'type' => 'text', 'shortname' => 'internal',
            'name' => 'Internal note', 'configdata' => ['visibility' => 1]]);
        $generator->create_custom_field(['categoryid' => $category->get('id'), 'type' => 'text', 'shortname' => 'exam',
            'name' => 'Exam', 'configdata' => ['visibility' => 2]]);
        $course = $generator->create_course(['shortname' => 'BWL-104', 'startdate' => mktime(0, 0, 0, 10, 12, 2026),
            'enddate' => 0, 'customfield_ects' => '5', 'customfield_internal' => 'Room booked']);
        $editingteacher = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        set_config('coursecontact', $editingteacher);
        $teacher = $generator->create_and_enrol($course, 'editingteacher', ['firstname' => 'Karin', 'lastname' => 'Maier']);
        $student = $generator->create_and_enrol($course, 'student');
        $context = \context_course::instance($course->id);

        // The default fields, for a student: the internal field and the empty ones are left out.
        $this->setUser($student);
        $data = (new coursemeta_widget($context))->build_widget();
        $this->assertSame(['shortname', 'category', 'startdate', 'customfield_ects'], array_column($data['items'], 'key'));
        $this->assertSame('BWL-104', $data['items'][0]['value']);
        $this->assertSame('5', $data['items'][3]['value']);
        $this->assertTrue($data['list']);
        $this->assertTrue($data['showlabels']);

        // Teachers see the field for teachers; chosen fields keep the order of the options.
        $this->setUser($teacher);
        $fields = ['role_' . $editingteacher, 'customfield_internal', 'enddate', 'customfields', 'fullname'];
        $ordered = array_intersect(array_keys(coursemeta_widget::get_field_options()), $fields);
        $items = coursemeta_widget::get_items($course, $ordered);
        $this->assertSame(
            ['fullname', 'customfield_ects', 'customfield_internal', 'role_' . $editingteacher],
            array_column($items, 'key')
        );
        $this->assertSame('Karin Maier', $items[3]['value']);
        $this->assertStringContainsString('user/view.php?id=' . $teacher->id, $items[3]['people'][0]['profileurl']);

        // Students are listed for users who may see the participants, not for others.
        $this->assertCount(1, coursemeta_widget::get_items($course, ['role_' . $studentrole]));
        $this->setUser($generator->create_user());
        $this->assertSame([], coursemeta_widget::get_items($course, ['role_' . $studentrole]));
        $this->assertCount(1, coursemeta_widget::get_items($course, ['role_' . $editingteacher]), 'Course contacts');

        // Chips without labels.
        $this->setUser($student);
        $widget = new coursemeta_widget($context);
        $widget->set_preferences(['fields' => ['customfield_exam', 'shortname'], 'display' => 'chips', 'showlabels' => 0]);
        $data = $widget->build_widget();
        $this->assertSame(['shortname'], array_column($data['items'], 'key'));
        $this->assertTrue($data['chips']);
        $this->assertFalse($data['showlabels']);

        // Nothing outside a course.
        $widget = new coursemeta_widget(\context_user::instance($student->id));
        $this->assertTrue($widget->is_empty());
    }

    /**
     * What's new lists what others changed that the user may see: activities, forum posts and opened activities.
     */
    public function test_whats_new(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $forumgenerator = $generator->get_plugin_generator('mod_forum');
        $course = $generator->create_course(['fullname' => 'Marketing', 'groupmode' => SEPARATEGROUPS]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student');
        $group = $generator->create_group(['courseid' => $course->id]);
        $now = time();

        // The teacher adds a page, a hidden page, a forum with group discussions and a quiz that opened an hour ago.
        $this->setUser($teacher);
        $pages = [
            $generator->create_module('page', ['course' => $course->id, 'name' => 'Slides week 9']),
            $generator->create_module('page', ['course' => $course->id, 'name' => 'Hidden draft', 'visible' => 0]),
        ];
        // What core's Recent activity block records when the activity form adds them; the generator doesn't.
        foreach ($pages as $page) {
            $DB->insert_record('block_recent_activity', ['courseid' => $course->id, 'cmid' => $page->cmid, 'timecreated' => $now,
                'userid' => $teacher->id, 'action' => 0]);
        }
        $forum = $generator->create_module('forum', ['course' => $course->id, 'name' => 'Questions',
            'groupmode' => SEPARATEGROUPS]);
        $forumgenerator->create_discussion(['course' => $course->id, 'forum' => $forum->id, 'userid' => $teacher->id,
            'name' => 'Assignment 2', 'groupid' => -1]);
        $forumgenerator->create_discussion(['course' => $course->id, 'forum' => $forum->id, 'userid' => $teacher->id,
            'name' => 'Group work', 'groupid' => $group->id]);
        $generator->create_module('quiz', ['course' => $course->id, 'name' => 'Quiz 4', 'timeopen' => $now - HOURSECS]);
        $this->setUser($student);
        $forumgenerator->create_discussion(['course' => $course->id, 'forum' => $forum->id, 'userid' => $student->id,
            'name' => 'My own question', 'groupid' => -1]);

        $items = whatsnew_widget::get_course_items($course, $now - DAYSECS, $now, $student->id);
        $names = array_column($items, 'what', 'name');
        $this->assertSame('New', $names['Slides week 9']);
        $this->assertSame('New discussion', $names['Assignment 2']);
        $this->assertSame('Now open', $names['Quiz 4'] ?? null);
        $this->assertArrayNotHasKey('Hidden draft', $names);
        $this->assertArrayNotHasKey('Group work', $names, 'A group the student is not in');
        $this->assertArrayNotHasKey('My own question', $names);
        $this->assertStringContainsString('mod/forum/discuss.php', array_column($items, 'url', 'name')['Assignment 2']);

        // The teacher sees the student's post, but not their own changes; that the quiz opened is news to everyone.
        $items = whatsnew_widget::get_course_items($course, $now - DAYSECS, $now, $teacher->id);
        $this->assertSame(['My own question', 'Quiz 4'], array_column($items, 'name'));

        // In the course, the widget lists the course's items; nothing once marked as seen.
        $widget = new whatsnew_widget(\context_course::instance($course->id));
        $data = $widget->build_widget();
        $this->assertCount(1, $data['groups']);
        $this->assertFalse($data['showcourses']);
        $this->assertTrue($data['canmarkseen']);
        set_user_preference(whatsnew_widget::SEEN_PREFERENCE, $now + 1);
        $widget = new whatsnew_widget(\context_course::instance($course->id));
        $this->assertTrue($widget->is_empty());
    }

    /**
     * What's new looks back to the last visit, at least the minimum period, at most 30 days, not before "seen".
     */
    public function test_whats_new_since(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $now = time();
        $widget = new whatsnew_widget(\context_system::instance());
        $this->assertSame($now - 7 * DAYSECS, $widget->get_since($now - HOURSECS, $now), 'A quick second visit');
        $this->assertSame($now - 10 * DAYSECS, $widget->get_since($now - 10 * DAYSECS, $now));
        $this->assertSame($now - 30 * DAYSECS, $widget->get_since($now - 60 * DAYSECS, $now));
        $this->assertSame($now - 7 * DAYSECS, $widget->get_since(0, $now), 'No visit yet');
        $widget->set_preferences(['mindays' => 1]);
        $this->assertSame($now - DAYSECS, $widget->get_since($now - HOURSECS, $now));
        set_user_preference(whatsnew_widget::SEEN_PREFERENCE, $now - 2 * HOURSECS);
        $this->assertSame($now - 2 * HOURSECS, $widget->get_since($now - 10 * DAYSECS, $now));
    }

    /**
     * Announcements show only the posts the user may read, across courses, groups and display periods.
     */
    public function test_announcements(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $forumgenerator = $generator->get_plugin_generator('mod_forum');
        $course = $generator->create_course(['fullname' => 'Statistics']);
        $notenrolled = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student', ['trackforums' => 1]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $group1 = $generator->create_group(['courseid' => $course->id]);
        $group2 = $generator->create_group(['courseid' => $course->id]);
        $generator->create_group_member(['groupid' => $group1->id, 'userid' => $student->id]);

        $news = $generator->create_module('forum', ['course' => $course->id, 'type' => 'news', 'groupmode' => SEPARATEGROUPS]);
        $othernews = $generator->create_module('forum', ['course' => $notenrolled->id, 'type' => 'news']);
        $sitenews = $generator->create_module('forum', ['course' => SITEID, 'type' => 'news']);

        $now = time();
        $discussions = [];
        $make = function ($forum, $name, $age, $extra = []) use ($forumgenerator, $teacher, $now, $DB, &$discussions) {
            $discussion = $forumgenerator->create_discussion($extra + ['course' => $forum->course, 'forum' => $forum->id,
                'userid' => $teacher->id, 'name' => $name, 'subject' => $name]);
            $DB->set_field('forum_posts', 'created', $now - $age, ['id' => $discussion->firstpost]);
            $DB->set_field('forum_posts', 'modified', $now - $age, ['id' => $discussion->firstpost]);
            $discussions[$name] = $discussion;
        };
        $make($news, 'For all', 3 * HOURSECS);
        $make($news, 'For group 1', 2 * HOURSECS, ['groupid' => $group1->id]);
        $make($news, 'For group 2', HOURSECS, ['groupid' => $group2->id]);
        $make($news, 'Not yet', MINSECS, ['timestart' => $now + DAYSECS]);
        $make($othernews, 'Other course', MINSECS);
        $make($sitenews, 'Site news', 4 * HOURSECS);

        $this->setUser($student);
        $widget = new announcements_widget(\context_user::instance($student->id));
        $data = $widget->build_widget();
        $this->assertSame(['For group 1', 'For all', 'Site news'], array_column($data['posts'], 'subject'));
        $this->assertSame('Statistics', $data['posts'][0]['coursename']);
        $this->assertSame(fullname($teacher), $data['posts'][0]['author']);
        $this->assertStringContainsString('discuss.php?d=' . $discussions['For group 1']->id, $data['posts'][0]['url']);
        $this->assertStringContainsString('mod/forum/view.php?id=' . $sitenews->cmid, $data['olderurl']);

        // Unread posts are marked in the forums the user tracks.
        $this->assertSame(3, $data['unread']);
        $this->assertSame('3 unread', $data['unreadtext']);
        forum_tp_add_read_record($student->id, $discussions['For all']->firstpost);
        $widget = new announcements_widget(\context_user::instance($student->id));
        $data = $widget->build_widget();
        $this->assertSame(2, $data['unread']);
        $this->assertSame([true, false, true], array_column($data['posts'], 'unread'));

        // The number of posts, and on a course page only that course's.
        $widget = new announcements_widget(\context_course::instance($course->id));
        $widget->set_preferences(['numposts' => 1]);
        $data = $widget->build_widget();
        $this->assertSame(['For group 1'], array_column($data['posts'], 'subject'));
        $this->assertStringContainsString('mod/forum/view.php?id=' . $news->cmid, $data['olderurl']);

        // Teachers see all groups and the posts still to come.
        $this->setUser($teacher);
        $widget = new announcements_widget(\context_course::instance($course->id));
        $widget->set_preferences(['numposts' => 10]);
        $this->assertSame(
            ['Not yet', 'For group 2', 'For group 1', 'For all'],
            array_column($widget->build_widget()['posts'], 'subject')
        );
    }

    /**
     * To grade counts what waits for the user to grade it, in the groups they may grade, and only where they grade.
     */
    public function test_to_grade(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');

        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => 'Statistics']);
        $other = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $assistant = $generator->create_and_enrol($course, 'teacher');
        $students = [];
        foreach (range(1, 3) as $i) {
            $students[$i] = $generator->create_and_enrol($course, 'student');
        }
        $group1 = $generator->create_group(['courseid' => $course->id]);
        $group2 = $generator->create_group(['courseid' => $course->id]);
        foreach ([[$group1, $students[1]], [$group2, $students[2]], [$group1, $students[3]], [$group1, $assistant]] as $member) {
            $generator->create_group_member(['groupid' => $member[0]->id, 'userid' => $member[1]->id]);
        }

        $assign = $generator->create_module('assign', ['course' => $course->id, 'name' => 'Essay', 'groupmode' => SEPARATEGROUPS]);
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'name' => 'Exam']);
        $now = time();
        foreach ($students as $i => $student) {
            $DB->insert_record('assign_submission', ['assignment' => $assign->id, 'userid' => $student->id,
                'timecreated' => $now - $i * DAYSECS, 'timemodified' => $now - $i * DAYSECS,
                'status' => ASSIGN_SUBMISSION_STATUS_SUBMITTED, 'latest' => 1, 'attemptnumber' => 0, 'groupid' => 0]);
        }
        // The third student's submission is graded since.
        $DB->insert_record('assign_grades', ['assignment' => $assign->id, 'userid' => $students[3]->id, 'grader' => $teacher->id,
            'timecreated' => $now, 'timemodified' => $now, 'grade' => 50, 'attemptnumber' => 0]);

        $attempt = function ($student, $sumgrades, $preview = 0) use ($DB, $quiz, $now) {
            static $uniqueid = 1000;
            $DB->insert_record('quiz_attempts', ['quiz' => $quiz->id, 'userid' => $student->id, 'attempt' => 1,
                'uniqueid' => $uniqueid++, 'layout' => '1,0', 'currentpage' => 0, 'preview' => $preview, 'state' => 'finished',
                'timestart' => $now - 5 * DAYSECS, 'timefinish' => $now - 4 * DAYSECS, 'timemodified' => $now,
                'sumgrades' => $sumgrades]);
        };
        $attempt($students[1], null);
        $attempt($students[2], 5.0);
        $attempt($teacher, null, 1);

        // The editing teacher may access all groups.
        $this->setUser($teacher);
        $widget = new tograde_widget(\context_user::instance($teacher->id));
        $data = $widget->build_widget();
        $this->assertCount(1, $data['courses']);
        $this->assertSame('Statistics', $data['courses'][0]['name']);
        $this->assertSame(3, $data['courses'][0]['waiting']);
        $activities = array_column($data['courses'][0]['activities'], 'waiting', 'name');
        $this->assertSame(['Essay' => 2, 'Exam' => 1], $activities);
        $this->assertStringContainsString('action=grading', $data['courses'][0]['activities'][0]['gradingurl']);
        $this->assertStringContainsString('mode=grading', $data['courses'][0]['activities'][1]['gradingurl']);
        $this->assertSame('Oldest waiting: 4 days', $data['oldest']);
        $this->assertFalse($widget->is_hidden());

        // The non-editing teacher grades only their group in the assignment with separate groups.
        $this->setUser($assistant);
        $widget = new tograde_widget(\context_course::instance($course->id));
        $activities = array_column($widget->build_widget()['courses'][0]['activities'], 'waiting', 'name');
        $this->assertSame(['Essay' => 1, 'Exam' => 1], $activities);

        // Elsewhere, nothing.
        $widget = new tograde_widget(\context_course::instance($other->id));
        $this->assertTrue($widget->is_empty());
        $this->assertTrue($widget->is_hidden());

        // Students grade nowhere: nothing, not even a message.
        $this->setUser($students[1]);
        $widget = new tograde_widget(\context_user::instance($students[1]->id));
        $this->assertTrue($widget->is_empty());
        $this->assertSame('', $widget->get_empty_message());
        $this->assertTrue($widget->is_hidden());

        // Hidden from them on the page whatever the block's setting to hide when empty, but not while editing.
        $block = $this->create_block_of(tograde_widget::class, \context_course::instance($course->id), ['hide_when_empty' => 0]);
        $this->assertEmpty($block->get_content()->text ?? '');
        $this->setUser($teacher);
        $block = $this->create_block_of(tograde_widget::class, \context_course::instance($course->id), ['hide_when_empty' => 0]);
        $this->assertStringContainsString('Essay', $block->get_content()->text);
    }
}
