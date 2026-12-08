@block @block_dash @dash_background_image @javascript @_file_upload
Feature: Keep the background image of a Dash block
  In order to give a Dash block a background image once
  As an admin
  I can open and save the block configuration again without losing the image

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Manager   | One      | manager1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |

  Scenario: The background image is listed when someone opens the configuration again and stays after saving it
    # The block configuration holds the draft area of the form the image was uploaded in. That draft area belongs to
    # the user who uploaded it and is removed by cron after a few days, so another user stands in for a later visit.
    Given I log in as "admin"
    And I create dash "Users" datasource
    And I configure the "New Dash" block
    And I expand all fieldsets
    And I set the field "Block title" to "Pictured users"
    And I upload "blocks/dash/tests/assets/background.jpg" file to "Background image" filemanager
    And I press "Save changes"
    And I check dash css "background.jpg" ".block_dash" "background-image"
    And I log out
    When I log in as "manager1"
    And I navigate to "Appearance > Default Dashboard page" in site administration
    And I turn dash block editing mode on
    And I configure the "Pictured users" block
    And I expand all fieldsets
    Then I should see "background.jpg" in the "Background image" "form_row"
    And I press "Save changes"
    And I check dash css "background.jpg" ".block_dash" "background-image"
    And I configure the "Pictured users" block
    And I expand all fieldsets
    And I should see "background.jpg" in the "Background image" "form_row"
