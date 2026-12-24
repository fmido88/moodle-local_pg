@local @local_pg
Feature: The links of pages that the Moodle app opens also work in a browser
  In order to share one link of a page that works in the Moodle app and on the website
  As a visitor
  I need every form of the page link to open the page and obey its visibility

  Background:
    Given the following config values are set as admin:
      | forcelogin | 0 |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "local_pg > pages" exist:
      | shortname   | header       | content                       | visible |
      | openpage    | Open page    | <p>Everyone reads this</p>    | public  |
      | memberspage | Members page | <p>Only members read this</p> | users   |

  Scenario: A visitor opens a public page by every link form the app handles
    Then trying to open "p.php/openpage" of local_pg shows "Everyone reads this"
    And trying to open "index.php/openpage" of local_pg shows "Everyone reads this"
    And trying to open "index.php?shortname=openpage" of local_pg shows "Everyone reads this"

  Scenario: A visitor cannot open a members page by any link form
    Then trying to open "p.php/memberspage" of local_pg shows "Sorry, but you do not currently have permissions to do that"
    And trying to open "index.php?shortname=memberspage" of local_pg shows "Sorry, but you do not currently have permissions to do that"

  Scenario: A user opens a members page by the link of the app
    Given I log in as "student1"
    Then trying to open "p.php/memberspage" of local_pg shows "Only members read this"
