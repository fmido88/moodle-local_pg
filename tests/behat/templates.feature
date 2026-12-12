@local @local_pg @javascript
Feature: Reuse pages, sections and blocks as templates
  In order to build pages faster
  As a site administrator
  I need to save parts of a page as templates and use them in other pages

  Background:
    Given the following config values are set as admin:
      | forcelogin | 0 |
    And the following "categories" exist:
      | name    | idnumber |
      | Science | SCI      |
    And the following "courses" exist:
      | fullname        | shortname | category |
      | Physics for all | PHY       | SCI      |
    And the following "local_pg > pages" exist:
      | shortname | header    | content                                                                                                                        | visible | layout   |
      | promopage | Promotion | <p>Intro</p><section class="promo"><h2>Spring offer</h2><div data-local-pg-block="courses" data-local-pg-params="{}"></div></section> | public  | standard |
      | newspage  | News      | <p>Latest news</p>                                                                                                             | public  | standard |

  Scenario: Save a section with a Moodle block and use it in another page
    Given I log in as "admin"
    And I open the visual editor of the local_pg page "promopage"
    When I save "section.promo" of the visual editor as a "section" template named "Spring promotion"
    And I open the visual editor of the local_pg page "newspage"
    And I insert the "Spring promotion" template in the visual editor
    Then the "courses" block should show "Physics for all" in the visual editor
    And I save the visual editor
    And I log out
    And I open the local_pg page "newspage"
    And I should see "Spring offer"
    And I should see "Physics for all" in the ".local-pg-courses" "css_element"

  Scenario: Rename and delete a saved template
    Given I log in as "admin"
    And I open the visual editor of the local_pg page "promopage"
    And I save "section.promo" of the visual editor as a "section" template named "Spring promotion"
    When I visit "/local/pg/templates.php"
    Then I should see "Spring promotion"
    And I click on "Rename template" "link" in the "Spring promotion" "table_row"
    And I set the field "Template name" to "Summer promotion"
    And I press "Save changes"
    And I should see "Summer promotion"
    And I click on "Delete" "link" in the "Summer promotion" "table_row"
    And I press "Continue"
    And I should see "Template deleted"
    And I should not see "Summer promotion"

  Scenario: Start a new page from a built-in template
    Given I log in as "admin"
    When I visit "/local/pg/edit.php"
    And I set the following fields to these values:
      | Short name             | landing      |
      | Title                  | Landing      |
      | Start from template    | Landing page |
    And I press "Save changes"
    Then I should see "Learn something new"
    And I should see "Physics for all" in the ".local-pg-courses" "css_element"

  Scenario: Preview a new page before it is saved
    Given I log in as "admin"
    When I visit "/local/pg/edit.php"
    And I set the following fields to these values:
      | Short name             | draftpage    |
      | Title                  | Draft        |
      | Start from template    | Landing page |
    And I press "Preview"
    Then the page preview should show "Learn something new"
    And the page preview should be large
