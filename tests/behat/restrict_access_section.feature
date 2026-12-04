@block @block_dash @dash_restrict_access_section @javascript
Feature: The restrict access section of a Dash block opens only when asked for
  In order to see the settings I came for first
  As an admin
  I find the restrict access section of a Dash block collapsed until I open it

  Scenario: Restrict access is collapsed when the configuration opens, and applies Any by default
    Given I log in as "admin"
    And I create dash "Users" datasource
    When I configure the "New Dash" block
    Then I should not see "Restrict by cohort"
    And I click on "Restrict access" "link"
    And I should see "Restrict by cohort"
    And the field "Operator" matches value "Any"
