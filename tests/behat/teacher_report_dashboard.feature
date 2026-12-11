@mod @mod_quiz @quizaccess @quizaccess_examguardian @javascript
Feature: Teacher reviews and cancels incidents on the ExamGuardian dashboard
  As an editing teacher
  I need to review student incidents, expand details, and cancel false positives while preserving audit history

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
      | student1 | Student   | One      | student1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype     | name | questiontext   |
      | Test questions   | truefalse | TF1  | First question |
    And the following "activities" exist:
      | activity | name        | course | idnumber | questionsperpage |
      | quiz     | Report Quiz | C1     | QREP     | 0                |
    And quiz "Report Quiz" contains the following questions:
      | question | page |
      | TF1      | 1    |
    And examguardian is configured on quiz "Report Quiz" with:
      | enabled      | 1        |
      | profilemode  | balanced |
      | logincidents | 1        |
      | initialgrace | 0        |
      | maxwarnings  | 5        |
    And examguardian has a recorded incident for user "student1" on quiz "Report Quiz" with event "focus_loss"

  Scenario: Teacher opens ExamGuardian dashboard, expands attempt details, and cancels an incident
    Given I am on the "Report Quiz" "quiz activity" page logged in as teacher1
    When I follow "View ExamGuardian incident dashboard"
    Then I should see "ExamGuardian incident dashboard"
    And I should see "Student One"
    And I should see "Export CSV"
    And I should see "Delete all incident data"
    When I click on "[data-action='eg-toggle-detail']" "css_element"
    Then I should see "Tab switch or window change"
    When I click on "[data-action='eg-cancel-incident']" "css_element"
    Then I should see "Cancelled by teacher"
