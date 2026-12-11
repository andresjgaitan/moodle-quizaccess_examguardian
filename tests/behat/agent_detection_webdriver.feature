@mod @mod_quiz @quizaccess @quizaccess_examguardian @javascript
Feature: Automated browser WebDriver detection on preflight checklist
  As a teacher enabling automated browser and AI agent detection
  Students running WebDriver-driven browsers should fail the automated browser preflight check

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
      | activity | name       | course | idnumber | questionsperpage |
      | quiz     | Agent Quiz | C1     | QAGT     | 0                |
    And quiz "Agent Quiz" contains the following questions:
      | question | page |
      | TF1      | 1    |
    And examguardian is configured on quiz "Agent Quiz" with:
      | enabled           | 1        |
      | profilemode       | balanced |
      | logincidents      | 1        |
      | requirefullscreen | 0        |
      | detectagents      | 1        |

  Scenario: WebDriver browser is flagged by the preflight agent check
    Given I am on the "Agent Quiz" "quiz activity" page logged in as student1
    When I press "Attempt quiz"
    Then I should see "Standard browser without automation or AI agents"
    And I should see "Inactive"
