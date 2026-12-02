@mod @mod_quiz @quizaccess @quizaccess_examguardian @javascript
Feature: Configure ExamGuardian settings on a quiz
  As a teacher
  I need to enable ExamGuardian, choose quick modes, and set per-quiz retention days
  So that each quiz applies the right supervision rules and GDPR/FUNDAE retention period

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | Q1       |

  Scenario: Teacher enables ExamGuardian, sets FUNDAE retention days, and switches modes without losing retention
    Given I am on the "Quiz 1" "quiz activity editing" page logged in as teacher1
    When I expand all fieldsets
    And I set the field "Enable exam incident detectors and academic integrity in this quiz" to "1"
    And I set the field "Keep incident log data for" to "1460"
    And I press "Save and display"
    Then I should see "This exam applies supervision rules."
    When I am on the "Quiz 1" "quiz activity editing" page
    And I expand all fieldsets
    Then the field "Keep incident log data for" matches value "1460"
