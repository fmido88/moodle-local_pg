@local @local_pg
Feature: Visitors answer the collector forms placed in pages
  In order to hear from the people reading a page
  As a site administrator
  I need the forms placed in pages to collect answers

  Background:
    Given the following config values are set as admin:
      | forcelogin   | 0 |
      | enablemyhome | 1 |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "local_pg > collector forms" exist:
      | name      | label       | submit_label | requireslogin | elements                                         |
      | contactus | Contact us  | Send         | 0             | text fullname* Full name, textarea message Message |
      | members   | Members say | Send         | 1             | text opinion* Your opinion                       |
    And the following "local_pg > pages" exist:
      | shortname   | header      | content                                     | visible |
      | contactpage | Contact     | <p>Write to us</p>[collector:contactus]     | public  |
      | memberpage  | Member form | <p>Members only form</p>[collector:members] | public  |

  Scenario: A visitor sends a form with a contact
    When I open the local_pg page "contactpage"
    And I set the following fields to these values:
      | Contact information | not a contact |
      | Full name           | Sam Visitor   |
    And I press "Send"
    Then I should see "Enter a valid email address or phone number."
    And I set the field "Contact information" to "visitor@example.com"
    And I press "Send"
    And I should see "Thank you, your answers were sent."

  Scenario: A logged in user is not asked for a contact
    Given I log in as "student1"
    When I open the local_pg page "contactpage"
    Then I should not see "Contact information"
    And I set the field "Full name" to "Sam Student"
    And I press "Send"
    And I should see "Thank you, your answers were sent."

  Scenario: A form that needs login asks visitors to log in
    When I open the local_pg page "memberpage"
    Then I should see "Log in to fill in this form."
    And I should not see "Your opinion"
    And I log in as "student1"
    And I open the local_pg page "memberpage"
    And I should see "Your opinion"
