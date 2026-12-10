@block @block_dash @block_dash_glance
Feature: Widgets that show the user's own situation at a glance
  In order to see at a glance where I stand and what to do next
  As a student or teacher
  I can see the Continue learning, Course progress, Due soon, Course team, Course details, What's new,
  Announcements and To grade widgets

  Background:
    Given the following "courses" exist:
      | fullname | shortname | enablecompletion | startdate      | enddate         |
      | Course 1 | C1        | 1                | ##yesterday##  | ##+10 days##    |
      | Course 2 | C2        | 0                | ##yesterday##  | 0               |
    And the following "users" exist:
      | username | firstname | lastname | email                | trackforums |
      | student1 | Mara      | Student  | student1@example.com | 1           |
      | student2 | Jonas     | Student  | student2@example.com | 1           |
      | teacher1 | Ada       | Teacher  | teacher1@example.com | 0           |
      | teacher2 | Grace     | Teacher  | teacher2@example.com | 0           |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | teacher1 | C1     | editingteacher |
      | student2 | C2     | student        |
      | teacher2 | C2     | editingteacher |

  Scenario: Continue learning takes the student back to the course they were in last
    Given the following "activities" exist:
      | activity | course | idnumber | name     | completion | completionview |
      | page     | C1     | page1    | Page one | 2          | 1              |
      | page     | C1     | page2    | Page two | 2          | 1              |
    And the following "block_dash > dash blocks default" exist:
      | type   | name             | title             |
      | widget | continuelearning | Continue learning |
    And I am on the "Page one" "page activity" page logged in as student1
    When I follow dashboard
    Then I should see "Mara" in the "Continue learning" "block"
    And I should see "Course 1" in the "Continue learning" "block"
    And I should see "1 of 2 activities done" in the "Continue learning" "block"
    And I should see "Page two" in the "Continue learning" "block"
    And I should see "Last visited: Page one" in the "Continue learning" "block"
    And I click on "Continue" "link" in the "Continue learning" "block"
    And I should see "Page two" in the "page-header" "region"

  Scenario: Continue learning offers a user who has opened no course yet to start one
    Given the following "block_dash > dash blocks default" exist:
      | type   | name             | title             |
      | widget | continuelearning | Continue learning |
    When I log in as "student2"
    Then I should see "Jonas" in the "Continue learning" "block"
    And I should see "Course 2" in the "Continue learning" "block"
    And I click on "Start" "link" in the "Continue learning" "block"
    And I should see "Course 2" in the "page-header" "region"

  Scenario: Continue learning sends a user without a course to continue to their courses
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student3 | Lina      | Student  | student3@example.com |
    And the following "block_dash > dash blocks default" exist:
      | type   | name             | title             |
      | widget | continuelearning | Continue learning |
    When I log in as "student3"
    Then I should see "Lina" in the "Continue learning" "block"
    And I should see "There is nothing to continue right now." in the "Continue learning" "block"
    And "Go to my courses" "link" should exist in the "Continue learning" "block"

  Scenario: Course progress shows the student's progress and how long the course still runs
    Given the following "activities" exist:
      | activity | course | idnumber | name       | completion | completionview |
      | page     | C1     | page1    | Page one   | 2          | 1              |
      | page     | C1     | page2    | Page two   | 2          | 1              |
      | page     | C1     | page3    | Page three | 2          | 1              |
      | page     | C1     | page4    | Page four  | 2          | 1              |
    And the following "block_dash > dash blocks" exist:
      | type   | name           | title           | course | hide_when_empty |
      | widget | courseprogress | Course progress | C1     | 1               |
      | widget | courseprogress | Course progress | C2     | 1               |
      | widget | courseprogress | Progress here   | C2     | 0               |
    And I am on the "Page one" "page activity" page logged in as student1
    When I am on "Course 1" course homepage
    Then I should see "25%" in the "Course progress" "block"
    And I should see "1 of 4 activities done" in the "Course progress" "block"
    And I should see "Ends in 10 days" in the "Course progress" "block"
    And I log out
    And I am on the "Course 2" course page logged in as student2
    And "Course progress" "block" should not exist
    And I should see "Completion tracking is off in this course" in the "Progress here" "block"

  Scenario: Due soon lists the student's overdue and upcoming work, and only their own
    Given the following "activities" exist:
      | activity | course | idnumber | name          | allowsubmissionsfromdate | duedate      | assignsubmission_onlinetext_enabled |
      | assign   | C1     | assign1  | Late essay    | ##-5 days##              | ##-2 days##  | 1                                   |
      | assign   | C1     | assign2  | Next essay    | ##-5 days##              | ##+2 days##  | 1                                   |
      | assign   | C1     | assign3  | Far essay     | ##-5 days##              | ##+20 days## | 1                                   |
      | assign   | C2     | assign4  | Other essay   | ##-5 days##              | ##+2 days##  | 1                                   |
    And the following "block_dash > dash blocks default" exist:
      | type   | name    | title    | preferences |
      | widget | duesoon | Due soon | daysahead=7 |
    And the following "block_dash > dash blocks" exist:
      | type   | name    | title              | course | preferences |
      | widget | duesoon | Due in this course | C2     | daysahead=7 |
    When I log in as "student1"
    Then I should see "Overdue" in the "Due soon" "block"
    And I should see "Late essay" in the "Due soon" "block"
    And I should see "Next 7 days" in the "Due soon" "block"
    And I should see "Next essay" in the "Due soon" "block"
    And I should not see "Far essay" in the "Due soon" "block"
    And I should not see "Other essay" in the "Due soon" "block"
    And I log out
    And I log in as "teacher1"
    And I should see "Nothing is due in the next 7 days." in the "Due soon" "block"
    And I should not see "Next essay" in the "Due soon" "block"
    And I log out
    And I am on the "Course 2" course page logged in as student2
    And I should see "Other essay" in the "Due in this course" "block"

  Scenario: Course team lists the course contacts with a button to message them
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 3 | C3        |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student2 | C3     | student |
    And the following "block_dash > dash blocks" exist:
      | type   | name       | title       | course | hide_when_empty |
      | widget | courseteam | Course team | C1     | 1               |
      | widget | courseteam | Course team | C3     | 1               |
      | widget | courseteam | Our team    | C3     | 0               |
    When I am on the "Course 1" course page logged in as student1
    Then I should see "Teacher" in the "Course team" "block"
    And I should see "Ada Teacher" in the "Course team" "block"
    And "Message" "link" should exist in the "Course team" "block"
    And I log out
    And I am on the "Course 3" course page logged in as student2
    And "Course team" "block" should not exist
    And I should see "This course has no contacts." in the "Our team" "block"

  Scenario: Course details shows the chosen details of the course, without empty ones or those for teachers
    Given the following "custom field categories" exist:
      | name  | component   | area   | itemid |
      | Study | core_course | course | 0      |
    And the following "custom fields" exist:
      | name          | category | type | shortname | configdata           |
      | ECTS          | Study    | text | ects      | {"visibility":"2"}   |
      | Internal note | Study    | text | internal  | {"visibility":"1"}   |
      | Exam          | Study    | text | exam      | {"visibility":"2"}   |
    And the following "courses" exist:
      | fullname | shortname | customfield_ects | customfield_internal |
      | Course 3 | C3        | 5                | Room booked          |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student2 | C3     | student        |
      | teacher2 | C3     | editingteacher |
    And the following "block_dash > dash blocks" exist:
      | type   | name       | title          | course | hide_when_empty | preferences                |
      | widget | coursemeta | Course details | C3     | 1               |                            |
      | widget | coursemeta | Course strip   | C3     | 1               | display=chips,showlabels=0 |
    When I am on the "Course 3" course page logged in as student2
    Then I should see "Short name" in the "Course details" "block"
    And I should see "C3" in the "Course details" "block"
    And I should see "ECTS" in the "Course details" "block"
    And I should see "5" in the "Course details" "block"
    And I should not see "Internal note" in the "Course details" "block"
    And I should not see "Exam" in the "Course details" "block"
    And I should see "C3" in the "Course strip" "block"
    And ".text-muted" "css_element" should not exist in the "Course strip" "block"
    And I log out
    And I am on the "Course 3" course page logged in as teacher2
    And I should see "Room booked" in the "Course details" "block"

  Scenario: Course team on the enrolment page of a course shows the team of that course
    Given the following "categories" exist:
      | name       | category | idnumber |
      | Category A | 0        | CATA     |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 3 | C3        | CATA     |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher2 | C3     | editingteacher |
    And the following "block_dash > dash blocks" exist:
      | type   | name       | title       | category | hide_when_empty |
      | widget | courseteam | Course team | CATA     | 0               |
    # The enrolment page of a course is in the course's category, where the block is.
    When I am on the "Course 3" course page logged in as student1
    Then I should see "Enrolment options"
    And I should see "Grace Teacher" in the "Course team" "block"
    And I should not see "Ada Teacher" in the "Course team" "block"

  @javascript
  Scenario: What's new lists the new posts of others in the course and on the dashboard until marked as seen
    Given the following "activities" exist:
      | activity | course | idnumber | name      |
      | forum    | C1     | forum1   | Questions |
    And the following "mod_forum > discussions" exist:
      | forum  | user     | name         | subject      | message     |
      | forum1 | teacher1 | Assignment 2 | Assignment 2 | Due Friday  |
      | forum1 | student1 | My question  | My question  | Help please |
    And the following "block_dash > dash blocks" exist:
      | type   | name     | title      | course |
      | widget | whatsnew | What's new | C1     |
    And the following "block_dash > dash blocks default" exist:
      | type   | name     | title          |
      | widget | whatsnew | New everywhere |
    When I am on the "Course 1" course page logged in as student1
    Then I should see "Assignment 2" in the "What's new" "block"
    And I should see "New discussion" in the "What's new" "block"
    And I should not see "My question" in the "What's new" "block"
    And I follow dashboard
    And I should see "Course 1" in the "New everywhere" "block"
    And I should see "Assignment 2" in the "New everywhere" "block"
    And I click on "Mark all as seen" "button" in the "New everywhere" "block"
    And I should see "You're all caught up." in the "New everywhere" "block"
    And I reload the page
    And I should see "Nothing new since your last visit." in the "New everywhere" "block"

  Scenario: Announcements shows the posts of the user's courses and of the site, respecting groups and tracking
    Given the following "groups" exist:
      | name    | course | idnumber |
      | Group A | C1     | GA       |
      | Group B | C1     | GB       |
    And the following "group members" exist:
      | user     | group |
      | student1 | GA    |
    And the following "activities" exist:
      | activity | course               | idnumber | name               | type | groupmode | trackingtype |
      | forum    | C1                   | news1    | Announcements      | news | 1         | 1            |
      | forum    | C2                   | news2    | Announcements 2    | news | 0         | 1            |
      | forum    | Acceptance test site | sitenews | Site announcements | news | 0         | 1            |
    And the following "mod_forum > discussions" exist:
      | forum | user     | name               | subject            | message      | group |
      | news1 | teacher1 | Exam dates are out | Exam dates are out | See you then | GA    |
      | news1 | teacher1 | Only for group B   | Only for group B   | Hello B      | GB    |
    And the following "mod_forum > discussions" exist:
      | forum    | user     | name              | subject           | message     |
      | news2    | teacher2 | Other course news | Other course news | Not for you |
      | sitenews | admin    | Site is back up   | Site is back up   | All good    |
    And the following "block_dash > dash blocks default" exist:
      | type   | name          | title         | preferences |
      | widget | announcements | Announcements | numposts=5  |
    When I log in as "student1"
    Then I should see "Exam dates are out" in the "Announcements" "block"
    And I should see "Site is back up" in the "Announcements" "block"
    And I should not see "Only for group B" in the "Announcements" "block"
    And I should not see "Other course news" in the "Announcements" "block"
    And I should see "2 unread" in the "Announcements" "block"
    And I click on "Exam dates are out" "link" in the "Announcements" "block"
    And I follow dashboard
    And I should see "1 unread" in the "Announcements" "block"

  Scenario: Announcements has nothing to show where there are no announcements
    Given the following "block_dash > dash blocks default" exist:
      | type   | name          | title         |
      | widget | announcements | Announcements |
    When I log in as "student2"
    Then I should see "No announcements yet." in the "Announcements" "block"

  Scenario: To grade lists submissions and attempts waiting for the teacher, and is hidden for those who grade nowhere
    Given the following "activities" exist:
      | activity | course | idnumber | name         | assignsubmission_onlinetext_enabled | submissiondrafts |
      | assign   | C1     | assign1  | Essay        | 1                                   | 0                |
      | assign   | C2     | assign2  | Untouched    | 1                                   | 0                |
    And the following "activities" exist:
      | activity | course | idnumber | name   |
      | quiz     | C1     | quiz1    | Quiz 1 |
    And the following "mod_assign > submissions" exist:
      | assign | user     | onlinetext       |
      | Essay  | student1 | My essay is done |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype | name      | questiontext       |
      | Test questions   | essay | Essay 001 | Write about frogs. |
    And quiz "Quiz 1" contains the following questions:
      | question  | page |
      | Essay 001 | 1    |
    And user "student1" has attempted "Quiz 1" with responses:
      | slot | response               |
      | 1    | Frogs are green mostly |
    And the following "block_dash > dash blocks default" exist:
      | type   | name    | title    | hide_when_empty |
      | widget | tograde | To grade | 0               |
    When I log in as "teacher1"
    Then I should see "Course 1" in the "To grade" "block"
    And I should see "Essay" in the "To grade" "block"
    And I should see "Quiz 1" in the "To grade" "block"
    And I should see "1 waiting" in the "To grade" "block"
    And I should see "Oldest waiting:" in the "To grade" "block"
    And I log out
    And I log in as "teacher2"
    And I should see "Nothing is waiting to be graded." in the "To grade" "block"
    And I log out
    And I log in as "student1"
    And "To grade" "block" should not exist

  @javascript
  Scenario: Add a Due soon widget through the block's widget choice and change its days ahead
    Given the following "activities" exist:
      | activity | course | idnumber | name       | allowsubmissionsfromdate | duedate     | assignsubmission_onlinetext_enabled |
      | assign   | C1     | assign1  | Next essay | ##-5 days##              | ##+5 days## | 1                                   |
    And I log in as "admin"
    And I navigate to "Appearance > Default Dashboard page" in site administration
    And I turn dash block editing mode on
    And I add the "Dash" block
    And I click on "Classic list" "button" in the "New Dash" "block"
    And I click on "Due soon" "radio"
    And I configure the "New Dash" block
    And I set the following fields to these values:
      | Block title | Due soon |
      | Region      | content  |
    And I press "Save changes"
    And I open the "Due soon" block preference
    And I set the field "Days ahead" to "3 days"
    And I click on "Save changes" "button" in the ".modal-dialog" "css_element"
    And I click on "Reset Dashboard for all users" "button"
    And I log out
    When I log in as "student1"
    Then I should see "Nothing is due in the next 3 days." in the "Due soon" "block"
    And I should not see "Next essay" in the "Due soon" "block"

  @javascript
  Scenario: Set up a Course team widget on a course page from the gallery
    Given I log in as "admin"
    And I am on "Course 1" course homepage with editing mode on
    And I add the "Dash" block
    And I click on "See all features" "button" in the "New Dash" "block"
    And I click on "Course team" "button" in the ".modal-dialog" "css_element"
    And I click on "Use this item" "button" in the ".modal-dialog" "css_element"
    And I should see "Set up from the gallery item \"Course team\"."
    And I log out
    When I am on the "Course 1" course page logged in as student1
    Then I should see "Ada Teacher" in the "Course team" "block"
