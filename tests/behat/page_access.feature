@local @local_pg
Feature: Pages are only shown to the users allowed to see them
  In order to keep drafts and member pages private
  As a site administrator
  I need the visibility of each page to be enforced

  Background:
    Given the following config values are set as admin:
      | forcelogin   | 0 |
      | enablemyhome | 1 |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "local_pg > pages" exist:
      | shortname   | header         | content                        | visible     |
      | openpage    | Open page      | <p>Everyone reads this</p>     | public      |
      | memberspage | Members page   | <p>Only members read this</p>  | users       |
      | draftpage   | Draft page     | <p>Still writing this</p>      | unpublished |

  Scenario: A visitor sees public pages only
    When I open the local_pg page "openpage"
    Then I should see "Everyone reads this"
    And trying to open "index.php?shortname=draftpage" of local_pg shows "Sorry, but you do not currently have permissions to do that"

  Scenario: A logged in user sees member pages but not drafts
    Given I log in as "student1"
    When I open the local_pg page "memberspage"
    Then I should see "Only members read this"
    And trying to open "index.php?shortname=draftpage" of local_pg shows "Sorry, but you do not currently have permissions to do that"

  Scenario: An administrator sees drafts
    Given I log in as "admin"
    When I open the local_pg page "draftpage"
    Then I should see "Still writing this"

  Scenario: Only managers can open the collector form builder
    Given I log in as "student1"
    Then trying to open "create_form.php" of local_pg shows "Sorry, but you do not currently have permissions to do that"
