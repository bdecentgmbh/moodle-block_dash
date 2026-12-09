@block @block_dash @dash_chooser @javascript
Feature: Choose what a new Dash block shows
  In order to set up a Dash block quickly
  As a teacher or admin
  I need suggestions for the page and a chooser with search and filters

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And I log in as "admin"
    And I am on "Course 1" course homepage with editing mode on
    And I add the "Dash" block

  Scenario: A suggestion for the course page sets up the block in one click
    Then I should see "What should this block show?" in the "New Dash" "block"
    And I should see "Suggested for a course page" in the "New Dash" "block"
    When I click on "Course team" "button" in the "New Dash" "block"
    Then I should see "Set up from the gallery item \"Course team\"."
    And I should not see "What should this block show?"

  Scenario: The chooser finds a feature by search and sets up the block with it
    When I click on "See all features" "button" in the "New Dash" "block"
    Then I should see "Choose what this block shows" in the ".modal-dialog" "css_element"
    And I should see "Course team" in the ".modal-dialog" "css_element"
    And I set the field "Search features" to "due"
    And I should see "Due soon" in the ".modal-dialog" "css_element"
    And I should not see "Course team" in the ".modal-dialog" "css_element"
    And I click on "Due soon" "button" in the ".modal-dialog" "css_element"
    And I click on "Use this item" "button" in the ".modal-dialog" "css_element"
    Then I should see "Set up from the gallery item \"Due soon\"."

  Scenario: The chooser filters by kind and keeps stars
    When I click on "See all features" "button" in the "New Dash" "block"
    And I click on "This page" "button" in the ".modal-dialog" "css_element"
    And I click on "Build your own" "button" in the ".modal-dialog" "css_element"
    Then I should see "Users" in the ".modal-dialog" "css_element"
    And I should not see "Due soon" in the ".modal-dialog" "css_element"
    And I click on "Star Users" "button" in the ".modal-dialog" "css_element"
    And I click on "Build your own" "button" in the ".modal-dialog" "css_element"
    And I click on "Starred" "button" in the ".modal-dialog" "css_element"
    And I should see "Users" in the ".modal-dialog" "css_element"
    And I should not see "Due soon" in the ".modal-dialog" "css_element"

  Scenario: The classic list stays available
    When I click on "Classic list" "button" in the "New Dash" "block"
    And I click on "Users" "radio" in the "New Dash" "block"
    And I wait until the page is ready
    And I reload the page
    Then I should not see "What should this block show?"
