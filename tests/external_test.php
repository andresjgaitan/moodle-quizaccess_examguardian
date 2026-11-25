<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace quizaccess_examguardian;

use advanced_testcase;
use core_external\external_api;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use moodle_exception;
use quizaccess_examguardian\external\cancel_incident;
use quizaccess_examguardian\external\purge_quiz_logs;
use quizaccess_examguardian\external\submit_justification;
use quizaccess_examguardian\external\sync;

/**
 * PHPUnit tests for ExamGuardian External API endpoints (security, anti-IDOR, capabilities, validation).
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class external_test extends advanced_testcase {

    /**
     * Test sync, justification truncation, anti-IDOR isolation, teacher cancellation, and purge.
     */
    public function test_external_api_security_and_lifecycle(): void {
        global $DB;

        $this->resetAfterTest();

        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $student1 = $this->getDataGenerator()->create_user();
        $student2 = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student1->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($student2->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');

        $quizgen = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $quiz = $quizgen->create_instance([
            'course' => $course->id,
            'questionsperpage' => 0,
            'grade' => 10.0,
            'sumgrades' => 1,
        ]);
        $qgen = $this->getDataGenerator()->get_plugin_generator('core_question');
        $cat = $qgen->create_question_category();
        $saq = $qgen->create_question('shortanswer', null, ['category' => $cat->id]);
        quiz_add_quiz_question($saq->id, $quiz);

        settings_manager::save_quiz_settings((object) [
            'id' => $quiz->id,
            'examguardian_enabled' => 1,
            'examguardian_profilemode' => settings_manager::MODE_BALANCED,
            'examguardian_logincidents' => 1,
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 5,
            'examguardian_autoclose' => 0,
        ]);

        $quizobj = quiz_settings::create($quiz->id, $student1->id);
        $attempt = quiz_prepare_and_start_new_attempt($quizobj, 1, null, false, [], [], $student1->id, time());

        // Student1 logs an event via sync External API.
        $this->setUser($student1);
        $syncres = external_api::clean_returnvalue(
            sync::execute_returns(),
            sync::execute((int) $attempt->id, 'tab-student1', 'focus_loss', 9)
        );
        $this->assertTrue($syncres['ok']);
        $this->assertEquals(1, $syncres['activecount']);
        $logid = (int) $syncres['logid'];
        $this->assertGreaterThan(0, $logid);

        // Student1 submits an overly long justification (> 300 chars) -> strictly truncated to 300.
        $longtext = str_repeat('A', 450);
        $justres = external_api::clean_returnvalue(
            submit_justification::execute_returns(),
            submit_justification::execute($logid, $longtext)
        );
        $this->assertTrue($justres['ok']);
        $this->assertEquals(300, $justres['savedlength']);

        // Anti-IDOR: Student2 MUST NOT be able to sync student1's attempt.
        $this->setUser($student2);
        $idorblocked = false;
        try {
            sync::execute((int) $attempt->id, 'tab-attacker', 'focus_loss', 5);
        } catch (moodle_exception $e) {
            $idorblocked = true;
        }
        $this->assertTrue($idorblocked, 'Another student must not be able to sync an attempt they do not own.');

        // Anti-IDOR: Student2 MUST NOT be able to cancel incidents.
        $capblocked = false;
        try {
            cancel_incident::execute($logid);
        } catch (\required_capability_exception $e) {
            $capblocked = true;
        }
        $this->assertTrue($capblocked, 'Student must not be able to cancel incidents.');

        // Teacher cancels incident via External API.
        $this->setUser($teacher);
        $cancelres = external_api::clean_returnvalue(
            cancel_incident::execute_returns(),
            cancel_incident::execute($logid)
        );
        $this->assertTrue($cancelres['ok']);
        $this->assertEquals(0, $cancelres['activecount']);
        $this->assertEquals(incident_manager::STATUS_CANCELLED, $cancelres['status']);

        // Teacher purges all quiz logs via External API (settings must remain intact).
        $purgeres = external_api::clean_returnvalue(
            purge_quiz_logs::execute_returns(),
            purge_quiz_logs::execute((int) $quiz->cmid)
        );
        $this->assertTrue($purgeres['ok']);
        $this->assertEquals(1, $purgeres['deletedcount']);
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_LOG, ['quizid' => $quiz->id]));
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_SETTINGS, ['quizid' => $quiz->id]));
    }
}
