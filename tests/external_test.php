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
use quizaccess_examguardian\external\finish_attempt;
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
#[\PHPUnit\Framework\Attributes\CoversClass(sync::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(cancel_incident::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(finish_attempt::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(purge_quiz_logs::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(submit_justification::class)]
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

    /**
     * Test Separate Groups isolation in report rows, cancel_incident (anti-IDOR across groups),
     * purge_quiz_logs (blocked without accessallgroups), and non-editing teacher capability boundaries (SEC-01 / GDPR-03).
     */
    public function test_separate_groups_isolation_and_role_capabilities(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course([
            'groupmode' => SEPARATEGROUPS,
            'groupmodeforce' => 1,
        ]);
        $groupa = $this->getDataGenerator()->create_group(['courseid' => $course->id]);
        $groupb = $this->getDataGenerator()->create_group(['courseid' => $course->id]);

        $studenta = $this->getDataGenerator()->create_user();
        $studentb = $this->getDataGenerator()->create_user();
        $tutora = $this->getDataGenerator()->create_user();
        $readonlyteacher = $this->getDataGenerator()->create_user();
        $courselead = $this->getDataGenerator()->create_user();

        $this->getDataGenerator()->enrol_user($studenta->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($studentb->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($tutora->id, $course->id, 'editingteacher');
        $this->getDataGenerator()->enrol_user($readonlyteacher->id, $course->id, 'teacher');
        $this->getDataGenerator()->enrol_user($courselead->id, $course->id, 'editingteacher');

        groups_add_member($groupa->id, $studenta->id);
        groups_add_member($groupa->id, $tutora->id);
        groups_add_member($groupa->id, $readonlyteacher->id);
        groups_add_member($groupb->id, $studentb->id);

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

        $cm = get_coursemodule_from_id('quiz', $quiz->cmid, 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);

        // Restrict tutora to separate groups by prohibiting accessallgroups on a dedicated role in this module.
        $restrictedroleid = $this->getDataGenerator()->create_role();
        assign_capability('quizaccess/examguardian:viewreports', CAP_ALLOW, $restrictedroleid, $context->id);
        assign_capability('quizaccess/examguardian:manageincidents', CAP_ALLOW, $restrictedroleid, $context->id);
        assign_capability('quizaccess/examguardian:purgelogs', CAP_ALLOW, $restrictedroleid, $context->id);
        assign_capability('moodle/site:accessallgroups', CAP_PROHIBIT, $restrictedroleid, $context->id);
        role_assign($restrictedroleid, $tutora->id, $context->id);

        settings_manager::save_quiz_settings((object) [
            'id' => $quiz->id,
            'examguardian_enabled' => 1,
            'examguardian_profilemode' => settings_manager::MODE_BALANCED,
            'examguardian_logincidents' => 1,
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 5,
            'examguardian_autoclose' => 0,
        ]);
        $settings = settings_manager::get_effective_settings((int) $quiz->id);

        $att1 = quiz_prepare_and_start_new_attempt(
            quiz_settings::create($quiz->id, $studenta->id),
            1,
            null,
            false,
            [],
            [],
            $studenta->id,
            time()
        );
        $att2 = quiz_prepare_and_start_new_attempt(
            quiz_settings::create($quiz->id, $studentb->id),
            1,
            null,
            false,
            [],
            [],
            $studentb->id,
            time()
        );
        $resa = incident_manager::sync_attempt(quiz_attempt::create($att1->id), $settings, 'tab-a', 'focus_loss', 5);
        $resb = incident_manager::sync_attempt(quiz_attempt::create($att2->id), $settings, 'tab-b', 'copy_cut', 0);

        // 1. Report rows for tutora must contain ONLY studenta (Group A), never studentb (Group B).
        $allowed = incident_manager::get_allowed_group_ids($course, $cm, $context, (int) $tutora->id, 0);
        $this->assertEquals([(int) $groupa->id], $allowed);
        $rows = incident_manager::get_quiz_report_rows((int) $quiz->id, $settings, 'violations', 'DESC', $allowed);
        $this->assertCount(1, $rows);
        $this->assertEquals((int) $studenta->id, (int) $rows[0]['userid']);

        // 2. Tutor A MUST NOT cancel Student B's incident (cross-group IDOR blocked).
        $this->setUser($tutora);
        $crossblocked = false;
        try {
            cancel_incident::execute((int) $resb['logid']);
        } catch (moodle_exception $e) {
            $crossblocked = true;
        }
        $this->assertTrue($crossblocked, 'Tutor in Group A must not cancel Group B incidents.');

        // 3. Tutor A MUST NOT purge global quiz logs without accessallgroups in SEPARATEGROUPS.
        $purgeblocked = false;
        try {
            purge_quiz_logs::execute((int) $quiz->cmid);
        } catch (moodle_exception $e) {
            $purgeblocked = true;
        }
        $this->assertTrue($purgeblocked, 'Tutor without accessallgroups must not purge all quiz logs in Separate Groups.');

        // 4. Tutor A CAN cancel Student A's incident and emits incident_cancelled audit event.
        $sink = $this->redirectEvents();
        $cancelok = cancel_incident::execute((int) $resa['logid']);
        $this->assertTrue($cancelok['ok']);
        $events = $sink->get_events();
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(\quizaccess_examguardian\event\incident_cancelled::class, $events[0]);

        // 5. Read-only non-editing teacher lacks exportreports, manageincidents, and purgelogs (GDPR-03).
        $this->assertTrue(has_capability('quizaccess/examguardian:viewreports', $context, $readonlyteacher->id));
        $this->assertFalse(has_capability('quizaccess/examguardian:exportreports', $context, $readonlyteacher->id));
        $this->assertFalse(has_capability('quizaccess/examguardian:manageincidents', $context, $readonlyteacher->id));
        $this->assertFalse(has_capability('quizaccess/examguardian:purgelogs', $context, $readonlyteacher->id));

        // 6. Course lead (editingteacher with accessallgroups) CAN purge all logs and emits quiz_logs_purged event.
        $this->setUser($courselead);
        $sink2 = $this->redirectEvents();
        $purged = purge_quiz_logs::execute((int) $quiz->cmid);
        $this->assertTrue($purged['ok']);
        $this->assertEquals(2, $purged['deletedcount']);
        $purgeevents = $sink2->get_events();
        $sink2->close();
        $this->assertCount(1, $purgeevents);
        $this->assertInstanceOf(\quizaccess_examguardian\event\quiz_logs_purged::class, $purgeevents[0]);
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_LOG, ['quizid' => $quiz->id]));
    }

    /**
     * Test finish_attempt rejection when logging is enabled (SEC-04), volatile finish audit event & zero notifications (GDPR-07),
     * and justification immutability / anti-IDOR / anti-oracle rules (SEC-08).
     */
    public function test_finish_attempt_security_and_justification_immutability(): void {
        global $DB, $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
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

        // Case A: logging = 1 -> finish_attempt MUST be rejected so students cannot forge premature closures.
        settings_manager::save_quiz_settings((object) [
            'id' => $quiz->id,
            'examguardian_enabled' => 1,
            'examguardian_profilemode' => settings_manager::MODE_STRICT,
            'examguardian_logincidents' => 1,
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 3,
            'examguardian_autoclose' => 1,
            'examguardian_notifyteacher' => 1,
        ]);

        $att1 = quiz_prepare_and_start_new_attempt(
            quiz_settings::create($quiz->id, $student->id),
            1,
            null,
            false,
            [],
            [],
            $student->id,
            time()
        );

        $this->setUser($student);
        $blocked = false;
        try {
            finish_attempt::execute((int) $att1->id);
        } catch (moodle_exception $e) {
            $blocked = true;
        }
        $this->assertTrue($blocked, 'finish_attempt must be rejected when logincidents is enabled.');

        // Justification single-write immutability (SEC-08).
        $sync = sync::execute((int) $att1->id, 'tab-j1', 'focus_loss', 6);
        $logid = (int) $sync['logid'];
        $explanation = 'Screen dark for <5 s, p<0.05 & <b>no</b> sound';
        submit_justification::execute($logid, $explanation);
        $this->assertSame($explanation, $DB->get_field(settings_manager::TABLE_LOG, 'justification', ['id' => $logid]));

        // The text is kept as typed and escaped in the report.
        $renderer = $PAGE->get_renderer('core');
        $report = new output\report_page(
            (int) $quiz->cmid,
            (int) $quiz->id,
            settings_manager::get_effective_settings((int) $quiz->id),
            true
        );
        $html = $renderer->render_from_template(
            'quizaccess_examguardian/report_dashboard',
            $report->export_for_template($renderer)
        );
        $this->assertStringContainsString(s($explanation), $html);
        $this->assertStringNotContainsString('<b>no</b>', $html);

        $editblocked = false;
        try {
            submit_justification::execute($logid, 'Tampered explanation');
        } catch (moodle_exception $e) {
            $editblocked = true;
        }
        $this->assertTrue($editblocked, 'Already submitted justification must not be editable.');

        // Non-existent logid returns uniform nopermissions (no existence oracle).
        $oracleblocked = false;
        try {
            submit_justification::execute(999999, 'Probe');
        } catch (moodle_exception $e) {
            $oracleblocked = ($e->errorcode === 'nopermissions');
        }
        $this->assertTrue($oracleblocked, 'Missing logid must raise uniform nopermissions.');

        // Case B: volatile mode (logincidents = 0, autoclose = 1) -> finishes authoritatively with 0 DB rows & 0 messages.
        $this->setAdminUser();
        settings_manager::save_quiz_settings((object) [
            'id' => $quiz->id,
            'examguardian_enabled' => 1,
            'examguardian_profilemode' => settings_manager::MODE_STRICT,
            'examguardian_logincidents' => 0,
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 2,
            'examguardian_autoclose' => 1,
            'examguardian_notifyteacher' => 1,
        ]);
        $DB->delete_records(settings_manager::TABLE_LOG, ['quizid' => $quiz->id]);
        $DB->delete_records(settings_manager::TABLE_STATE, ['quizid' => $quiz->id]);

        $this->setUser($student);
        $msgsink = $this->redirectMessages();
        $evtsink = $this->redirectEvents();
        $fin = external_api::clean_returnvalue(
            finish_attempt::execute_returns(),
            finish_attempt::execute((int) $att1->id)
        );
        $this->assertTrue($fin['finished']);
        $this->assertNotEmpty($fin['reviewurl']);
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_LOG, ['quizid' => $quiz->id]));
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_STATE, ['quizid' => $quiz->id]));
        $this->assertCount(0, $msgsink->get_messages(), 'No teacher notifications may be sent when logincidents = 0.');
        $autocloseevents = array_filter(
            $evtsink->get_events(),
            static fn($ev) => $ev instanceof \quizaccess_examguardian\event\attempt_autoclosed
        );
        $this->assertCount(1, $autocloseevents);
        $msgsink->close();
        $evtsink->close();
    }
}
