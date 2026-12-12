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

  Scenario: A page for guests is shown to the guest user but not to visitors who are not logged in
    Given the following config values are set as admin:
      | guestloginbutton | 1 |
    And the following "local_pg > pages" exist:
      | shortname | header      | content                  | visible |
      | guestpage | Guest page  | <p>Guests read this</p>  | guests  |
    Then trying to open "index.php?shortname=guestpage" of local_pg shows "Sorry, but you do not currently have permissions to do that"
    And I log in as "guest"
    And I open the local_pg page "guestpage"
    And I should see "Guests read this"

  Scenario: Pages shown in the primary navigation follow their visibility
    Given the following "local_pg > pages" exist:
      | shortname | header       | content            | visible | pnav |
      | navopen   | Open menu    | <p>Open</p>        | public  | 1    |
      | navmember | Member menu  | <p>Member</p>      | users   | 1    |
    When I am on site homepage
    Then I should see "Open menu" in the ".primary-navigation" "css_element"
    And I should not see "Member menu" in the ".primary-navigation" "css_element"
    And I log in as "student1"
    And I open the local_pg page "navmember"
    And I should see "Member menu" in the ".primary-navigation" "css_element"
    And ".primary-navigation a.active[href$='/navmember']" "css_element" should exist

  Scenario: Only managers can open the collector form builder
    Given I log in as "student1"
    Then trying to open "create_form.php" of local_pg shows "Sorry, but you do not currently have permissions to do that"
