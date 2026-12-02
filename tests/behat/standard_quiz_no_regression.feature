@mod @mod_quiz @quizaccess @quizaccess_examguardian
Feature: Standard Moodle quizzes have zero regression when ExamGuardian is disabled
  As a student
  I should take standard quizzes without ExamGuardian enabled completely undisturbed

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype     | name | questiontext |
      | Test questions   | truefalse | TF1  | First question |
    And the following "activities" exist:
      | activity | name          | course | idnumber |
      | quiz     | Standard Quiz | C1     | QSTD     |
    And quiz "Standard Quiz" contains the following questions:
      | question | page |
      | TF1      | 1    |

  Scenario: Student completes a standard quiz with ExamGuardian disabled
    Given I am on the "Standard Quiz" "quiz activity" page logged in as student1
    Then I should not see "This exam applies supervision rules."
    When I press "Attempt quiz"
    Then I should see "First question"
    And I should not see "Exam supervision conditions"
