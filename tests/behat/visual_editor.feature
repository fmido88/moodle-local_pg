@local @local_pg @javascript
Feature: Edit a page with the visual editor
  In order to build pages without writing HTML
  As a site administrator
  I need to edit the page content inside the real page and save it

  Background:
    Given the following config values are set as admin:
      | forcelogin | 0 |
    And the following "local_pg > pages" exist:
      | shortname  | header      | content                  | visible | layout   |
      | aboutpage  | About us    | <p>Old introduction</p>  | public  | standard |

  Scenario: The editor opens on the page, edits only its content and saves it
    Given I log in as "admin"
    When I open the visual editor of the local_pg page "aboutpage"
    Then only the content of the page can be selected in the visual editor
    When I set the first paragraph to "New introduction" in the visual editor
    And I add the "html/alert" component with "type" set to "alert-danger" in the visual editor
    And I save the visual editor
    And I open the local_pg page "aboutpage"
    Then I should see "New introduction"
    And I should not see "Old introduction"
    And "#region-main .alert.alert-danger" "css_element" should exist

  Scenario: Build a page from a Moodle block and Bootstrap settings and publish it with its SEO data
    Given the following "categories" exist:
      | name    | idnumber |
      | Science | SCI      |
    And the following "courses" exist:
      | fullname        | shortname | category |
      | Physics for all | PHY       | SCI      |
    And I log in as "admin"
    When I open the visual editor of the local_pg page "aboutpage"
    And I add the "local_pg/courses" component with "localpg_block_sort" set to "name" in the visual editor
    Then the "courses" block should show "Physics for all" in the visual editor
    When I add the "html/alert" component with "type" set to "alert-info" in the visual editor
    And I set the "localpg_p" property to "4" in the visual editor
    And I set the "localpg_textalign" property to "text{bp}-center" in the visual editor
    And I set the SEO "description" to "Learn physics online with our teachers." in the visual editor
    And I set the SEO "keywords" to "physics, online courses" in the visual editor
    Then the visual editor should show an SEO score
    And the SEO panel of the visual editor should show aeo results with a score
    And I save the visual editor
    And I log out
    And I open the local_pg page "aboutpage"
    Then I should see "Physics for all" in the ".local-pg-courses" "css_element"
    And "#region-main .alert.alert-info.p-4.text-center" "css_element" should exist
    And I log in as "admin"
    And I open the visual editor of the local_pg page "aboutpage"
    And the SEO "description" should be "Learn physics online with our teachers." in the visual editor
    And the SEO "keywords" should be "physics, online courses" in the visual editor

  Scenario: Edit the content of a page in one language
    Given I log in as "admin"
    When I open the visual editor of the local_pg page "aboutpage" in "en"
    And I set the first paragraph to "English introduction" in the visual editor
    And I set the SEO "title" to "About us in English" in the visual editor
    And I save the visual editor
    And I open the local_pg page "aboutpage"
    Then I should see "English introduction"
    And I should see "About us in English"
    And I should not see "Old introduction"
