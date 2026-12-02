@mod @mod_quiz @quizaccess @quizaccess_examguardian @javascript
Feature: Student completes preflight checklist and supervised attempt
  As a student
  I must review and acknowledge the supervision rules before starting a supervised quiz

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
      | questioncategory | qtype     | name | questiontext   |
      | Test questions   | truefalse | TF1  | First question |
    And the following "activities" exist:
      | activity | name            | course | idnumber | questionsperpage |
      | quiz     | Supervised Quiz | C1     | QSUP     | 0                |
    And quiz "Supervised Quiz" contains the following questions:
      | question | page |
      | TF1      | 1    |
    And examguardian is configured on quiz "Supervised Quiz" with:
      | enabled           | 1        |
      | profilemode       | balanced |
      | logincidents      | 1        |
      | retentiondays     | 1460     |
      | requirefullscreen | 0        |
      | detectagents      | 0        |
      | initialgrace      | 1        |

  Scenario: Student sees dynamic retention notice on preflight and enters attempt
    Given I am on the "Supervised Quiz" "quiz activity" page logged in as student1
    When I press "Attempt quiz"
    Then I should see "Exam supervision conditions"
    And I should see "1460"
    When I set the field "I have read and understood the exam supervision rules and privacy notice for this exam." to "1"
    And I press "Start attempt"
    Then I should see "First question"
