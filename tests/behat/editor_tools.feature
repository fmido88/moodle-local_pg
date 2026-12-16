@local @local_pg @javascript
Feature: Work with the pages, layout, advanced settings, preview and dragging of the visual editor
  In order to build pages with confidence
  As a site administrator
  I need the editor to know my pages, show the page as it is, and never break the content

  Background:
    Given the following config values are set as admin:
      | forcelogin | 0 |
    And the following "local_pg > pages" exist:
      | shortname | header   | content                                           | visible | layout   |
      | editpage  | Edit me  | <p>First paragraph</p><p>Second paragraph</p>     | public  | standard |
      | otherpage | Other    | <p>Other content</p>                              | public  | standard |

  Scenario: The editor lists the pages of the site, leads to the page forms and has working thumbnails
    Given I log in as "admin"
    When I open the visual editor of the local_pg page "editpage"
    Then the pages list of the visual editor should show "Edit me"
    And the pages list of the visual editor should show "Other"
    And the thumbnails of the visual editor should load
    When I click "#new-file-btn" in the visual editor
    Then I should see "Add page"
    And "#id_shortname" "css_element" should exist

  Scenario: Another page of the list opens in the editor
    Given I log in as "admin"
    When I open the visual editor of the local_pg page "editpage"
    And I click "#filemanager li.file:not(.active) label span" in the visual editor
    Then the visual editor should show the local_pg page "otherpage"
    And the paragraphs of the visual editor should be "Other content"

  Scenario: The layout, css and js are advanced settings saved with the page
    Given I log in as "admin"
    When I open the visual editor of the local_pg page "editpage"
    Then the advanced editing of the visual editor should be hidden
    And the layout of the visual editor should be "standard"
    When I select the layout "frontpage" in the visual editor
    Then the canvas of the visual editor should use the "frontpage" layout
    And the paragraphs of the visual editor should be "First paragraph|Second paragraph"
    When I set the advanced "css" of the visual editor to "p{color:rgb(255,0,0)}"
    And I set the advanced "js" of the visual editor to "window.localPgBehat = 1;"
    And I save the visual editor
    And I open the local_pg page "editpage"
    Then the page should use the "frontpage" layout
    And I should see "First paragraph"
    And the paragraphs of the page should be coloured "rgb(255, 0, 0)"
    When I open the visual editor of the local_pg page "editpage"
    Then the layout of the visual editor should be "frontpage"
    And the advanced "css" of the visual editor should be "p{color:rgb(255,0,0)}"
    And the advanced "js" of the visual editor should be "window.localPgBehat = 1;"

  Scenario: The preview shows the unsaved draft as the real page is shown
    Given I log in as "admin"
    When I open the visual editor of the local_pg page "editpage"
    And I set the first paragraph to "Draft text" in the visual editor
    And I select the layout "frontpage" in the visual editor
    And I open the preview of the visual editor
    Then the preview of the visual editor should show "Draft text" in the "frontpage" layout
    When I open the local_pg page "editpage"
    Then I should see "First paragraph"
    And I should not see "Draft text"

  Scenario: Dropping and undoing do not break the content
    Given I log in as "admin"
    When I open the visual editor of the local_pg page "editpage"
    And I drag the "html/heading" component into the visual editor canvas
    Then the visual editor content should have no drag leftovers
    And the content of the visual editor should contain "<h1"
    When I undo in the visual editor
    Then the content of the visual editor should not contain "<h1"
    And the paragraphs of the visual editor should be "First paragraph|Second paragraph"
    When I redo in the visual editor
    Then the content of the visual editor should contain "<h1"
    And the visual editor content should have no drag leftovers

  Scenario: Moving an element is undone and never leaves the drag marks in the content
    Given I log in as "admin"
    When I open the visual editor of the local_pg page "editpage"
    And I move the first paragraph of the visual editor to the end
    Then the paragraphs of the visual editor should be "Second paragraph|First paragraph"
    And the visual editor content should have no drag leftovers
    When I undo in the visual editor
    Then the paragraphs of the visual editor should be "First paragraph|Second paragraph"
    When I redo in the visual editor
    Then the paragraphs of the visual editor should be "Second paragraph|First paragraph"
    When I move the first paragraph of the visual editor outside the canvas
    Then the paragraphs of the visual editor should be "Second paragraph|First paragraph"
    And the visual editor content should have no drag leftovers
    When I move the first paragraph of the visual editor inside itself
    Then the visual editor content should have no drag leftovers
    And the paragraphs of the visual editor should be "Second paragraph|First paragraph"
    And I save the visual editor
    And I open the local_pg page "editpage"
    Then I should see "Second paragraph"
    And I should see "First paragraph"
