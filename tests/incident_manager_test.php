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
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;

/**
 * PHPUnit tests for ExamGuardian incident_manager, initial grace, debounce, cancellation,
 * authoritative auto-close preserving grades, duplicate session, heartbeat loss, and CSV sanitisation.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(incident_manager::class)]
final class incident_manager_test extends advanced_testcase {
    /**
     * Helper to build a quiz with one gradable shortanswer question and an in-progress student attempt.
     *
     * @param array $egsettings Optional ExamGuardian settings overrides.
     * @return array Fixture data containing quiz, student, teacher, and attemptobj.
     */
    private function create_attempt_fixture(array $egsettings = []): array {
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

        $save = (object) array_merge([
            'id' => $quiz->id,
            'examguardian_enabled' => 1,
            'examguardian_profilemode' => settings_manager::MODE_STRICT,
            'examguardian_logincidents' => 1,
            'examguardian_initialgrace' => 1,
            'examguardian_maxwarnings' => 2,
            'examguardian_autoclose' => 1,
            'examguardian_heartbeatinterval' => 20,
            'examguardian_detectsession' => 1,
        ], $egsettings);
        settings_manager::save_quiz_settings($save);

        $quizobj = quiz_settings::create($quiz->id, $student->id);
        $attempt = quiz_prepare_and_start_new_attempt($quizobj, 1, null, false, [], [], $student->id, 1700000000);
        $attemptobj = quiz_attempt::create($attempt->id);

        return [
            'quiz' => $quiz,
            'student' => $student,
            'teacher' => $teacher,
            'attemptobj' => $attemptobj,
        ];
    }

    /**
     * Test initial grace, debounce, teacher cancellation preserving audit record, and authoritative auto-close
     * keeping saved answers (grade > 0, never forced 0).
     */
    public function test_grace_debounce_cancellation_and_autoclose_preserves_answers(): void {
        global $DB;

        $this->resetAfterTest();

        $fx = $this->create_attempt_fixture();
        $attemptobj = $fx['attemptobj'];
        $settings = settings_manager::get_effective_settings((int) $fx['quiz']->id);

        // Submit a correct answer into the attempt before auto-close ("frog" is the default shortanswer answer).
        $tosubmit = [1 => ['answer' => 'frog']];
        $attemptobj->process_submitted_actions(1700000010, false, $tosubmit);

        // 1st major event -> covered by initial educational grace (activecount stays 0).
        $r1 = incident_manager::sync_attempt($attemptobj, $settings, 'tab-a', 'focus_loss', 8, 1700000020);
        $this->assertEquals(incident_manager::STATUS_GRACE, $r1['status']);
        $this->assertEquals(0, $r1['activecount']);
        $this->assertFalse($r1['finished']);

        // Immediate duplicate within 2 s debounce -> ignored (logid = 0).
        $rdup = incident_manager::sync_attempt($attemptobj, $settings, 'tab-a', 'focus_loss', 8, 1700000021);
        $this->assertEquals(0, $rdup['logid']);
        $this->assertEquals(0, $rdup['activecount']);

        // 2nd major event -> active violation 1 of 2.
        $r2 = incident_manager::sync_attempt($attemptobj, $settings, 'tab-a', 'copy_cut', 0, 1700000030);
        $this->assertEquals(incident_manager::STATUS_ACTIVE, $r2['status']);
        $this->assertEquals(1, $r2['activecount']);
        $this->assertFalse($r2['finished']);

        // Teacher cancels that violation -> row preserved as 'cancelled', activecount drops back to 0.
        $cancel = incident_manager::cancel_incident($r2['logid'], (int) $fx['teacher']->id, 1700000035);
        $this->assertEquals(incident_manager::STATUS_CANCELLED, $cancel['status']);
        $this->assertEquals(0, $cancel['activecount']);
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_LOG, ['id' => $r2['logid']]));

        // Two more active violations reach maxwarnings = 2 -> authoritative auto-close preserving saved answer!
        $r3 = incident_manager::sync_attempt($attemptobj, $settings, 'tab-a', 'print', 0, 1700000040);
        $this->assertEquals(1, $r3['activecount']);
        $this->assertFalse($r3['finished']);

        $r4 = incident_manager::sync_attempt($attemptobj, $settings, 'tab-a', 'devtools', 0, 1700000050);
        $this->assertEquals(2, $r4['activecount']);
        $this->assertTrue($r4['finished']);
        $this->assertNotEmpty($r4['reviewurl']);

        // Reload attempt from DB and verify it is finished and graded > 0 (saved answer preserved, NOT forced 0).
        $reloaded = quiz_attempt::create($attemptobj->get_attemptid());
        $this->assertEquals(quiz_attempt::FINISHED, $reloaded->get_state());
        $this->assertGreaterThan(0.0, (float) $reloaded->get_sum_marks());
    }

    /**
     * Test that when logincidents = 0, ZERO rows are written to ExamGuardian att/log tables.
     */
    public function test_logging_disabled_writes_zero_rows(): void {
        global $DB;

        $this->resetAfterTest();

        $fx = $this->create_attempt_fixture([
            'examguardian_logincidents' => 0,
            'examguardian_autoclose' => 0,
        ]);
        $settings = settings_manager::get_effective_settings((int) $fx['quiz']->id);

        $res = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-x', 'focus_loss', 10, 1700000100);
        $this->assertFalse($res['logging']);
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_LOG));
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_STATE));
    }

    /**
     * Test Deterrent Mode logs informatively when logincidents = 1 without adding violations or closing.
     */
    public function test_deterrent_mode_logs_without_counting(): void {
        $this->resetAfterTest();

        $fx = $this->create_attempt_fixture([
            'examguardian_profilemode' => settings_manager::MODE_DETERRENT,
            'examguardian_logincidents' => 1,
            'examguardian_requirefullscreen' => 0,
            'examguardian_focusgrace' => 10,
            'examguardian_detectoverlays' => 0,
            'examguardian_detectagents' => 0,
            'examguardian_detectinactivity' => 0,
            'examguardian_detectsession' => 0,
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 0,
            'examguardian_autoclose' => 0,
            'examguardian_notifyteacher' => 0,
        ]);
        $settings = settings_manager::get_effective_settings((int) $fx['quiz']->id);

        $res = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-det', 'focus_loss', 15, 1700000200);
        $this->assertEquals(incident_manager::STATUS_INFO, $res['status']);
        $this->assertEquals(0, $res['activecount']);
        $this->assertFalse($res['finished']);
        $this->assertGreaterThan(0, $res['logid']);
    }

    /**
     * Test duplicate simultaneous session detection and prolonged heartbeat loss technical alert (never expels).
     */
    public function test_duplicate_session_and_heartbeat_alert(): void {
        global $DB;

        $this->resetAfterTest();

        $fx = $this->create_attempt_fixture([
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 5,
            'examguardian_autoclose' => 0,
            'examguardian_heartbeatinterval' => 20,
        ]);
        $settings = settings_manager::get_effective_settings((int) $fx['quiz']->id);

        // Tab A establishes active session.
        incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-A', null, null, 1700000100);

        // Tab B connects 5 seconds later simultaneously -> duplicate_session detected.
        $dup = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-B', null, null, 1700000105);
        $this->assertTrue($dup['duplicatesession']);
        $this->assertEquals(1, $dup['activecount']);

        // Prolonged heartbeat gap (120 s > 2.5 * 20 s) -> logs technical alert without closing attempt.
        $hb = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-A', null, null, 1700000230);
        $this->assertFalse($hb['finished']);
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_LOG, [
            'attemptid' => $fx['attemptobj']->get_attemptid(),
            'eventtype' => 'heartbeat_lost',
            'status' => incident_manager::STATUS_TECHNICAL,
        ]));
    }

    /**
     * Test CSV formula injection neutralisation including leading whitespace, pipes, and multi-line formulas (SEC-09).
     */
    public function test_csv_injection_sanitisation(): void {
        $this->assertEquals("'=CMD()", incident_manager::sanitize_csv_cell('=CMD()'));
        $this->assertEquals("'+1+2", incident_manager::sanitize_csv_cell('+1+2'));
        $this->assertEquals("'-2+3", incident_manager::sanitize_csv_cell('-2+3'));
        $this->assertEquals("'@SUM(A1)", incident_manager::sanitize_csv_cell('@SUM(A1)'));
        $this->assertEquals("'|calc", incident_manager::sanitize_csv_cell('|calc'));
        $this->assertEquals("'  =CMD()", incident_manager::sanitize_csv_cell('  =CMD()'));
        $this->assertEquals("Line1\n'+1+1", incident_manager::sanitize_csv_cell("Line1\n+1+1"));
        $this->assertEquals('Normal text', incident_manager::sanitize_csv_cell('Normal text'));
    }

    /**
     * Test cascade deletion via observer when a quiz attempt is deleted.
     */
    public function test_attempt_deleted_observer_cleans_records(): void {
        global $DB;

        $this->resetAfterTest();

        $fx = $this->create_attempt_fixture([
            'examguardian_autoclose' => 0,
            'examguardian_initialgrace' => 0,
        ]);
        $settings = settings_manager::get_effective_settings((int) $fx['quiz']->id);
        $attemptid = $fx['attemptobj']->get_attemptid();

        $res = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-del', 'inactivity', 20, 1700000100);
        $this->assertEquals(incident_manager::STATUS_ACTIVE, $res['status']);
        $this->assertEquals(1, $res['activecount']);
        $this->assertEquals(1, $DB->count_records(settings_manager::TABLE_LOG, ['attemptid' => $attemptid]));
        $this->assertEquals(1, $DB->count_records(settings_manager::TABLE_STATE, ['attemptid' => $attemptid]));

        quiz_delete_attempt($fx['attemptobj']->get_attempt(), $fx['quiz']);

        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_LOG, ['attemptid' => $attemptid]));
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_STATE, ['attemptid' => $attemptid]));
    }

    /**
     * Test that review.php applies lightweight anti-copy body classes for students only, never for teachers.
     */
    public function test_review_page_protection_students_only(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/accessrule/examguardian/rule.php');

        $this->resetAfterTest();

        $fx = $this->create_attempt_fixture();
        $attemptid = $fx['attemptobj']->get_attemptid();
        $_GET['attempt'] = $attemptid;

        // Finish the attempt first so it is reviewable.
        if (method_exists($fx['attemptobj'], 'process_submit')) {
            $fx['attemptobj']->process_submit(1700000100, false, 1700000100, true);
            $fx['attemptobj']->process_grade_submission(1700000100);
        } else {
            $fx['attemptobj']->process_finish(1700000100, false);
        }

        $quizobj = quiz_settings::create($fx['quiz']->id, $fx['student']->id);
        $rule = \quizaccess_examguardian::make($quizobj, time(), false);
        $this->assertNotNull($rule);

        // Student reviewing their own attempt -> gets noprint + noselect body classes, zero DB writes.
        $this->setUser($fx['student']);
        $studentpage = new \moodle_page();
        $studentpage->set_pagetype('mod-quiz-review');
        $rule->setup_attempt_page($studentpage);
        $this->assertStringContainsString('quizaccess-examguardian-noprint', $studentpage->bodyclasses);
        $this->assertStringContainsString('quizaccess-examguardian-noselect', $studentpage->bodyclasses);

        // Teacher reviewing student's attempt -> NOT restricted at all.
        $this->setUser($fx['teacher']);
        $teacherpage = new \moodle_page();
        $teacherpage->set_pagetype('mod-quiz-review');
        $rule->setup_attempt_page($teacherpage);
        $this->assertStringNotContainsString('quizaccess-examguardian-noprint', $teacherpage->bodyclasses);
        $this->assertStringNotContainsString('quizaccess-examguardian-noselect', $teacherpage->bodyclasses);

        unset($_GET['attempt']);
    }

    /**
     * Test teacher Moodle Message API notification: sent strictly once upon reaching limit (anti-spam),
     * GDPR-minimised (no student justifications), and respects notifyteacher = 0.
     */
    public function test_teacher_notification_sent_once_and_minimised(): void {
        $this->resetAfterTest();

        // Case 1: notifyteacher = 1, maxwarnings = 2, autoclose = 0.
        $fx = $this->create_attempt_fixture([
            'examguardian_profilemode' => settings_manager::MODE_BALANCED,
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 2,
            'examguardian_autoclose' => 0,
            'examguardian_notifyteacher' => 1,
        ]);
        $settings = settings_manager::get_effective_settings((int) $fx['quiz']->id);

        $sink = $this->redirectMessages();

        // 1st incident -> below limit -> 0 notifications. Attach a sensitive-like justification to verify it is NEVER emailed.
        $r1 = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-n1', 'focus_loss', 10, 1700000100);
        incident_manager::submit_justification($r1['logid'], (int) $fx['student']->id, 'PRIVATE_STUDENT_NOTE_SHOULD_NOT_LEAK');
        $this->assertCount(0, $sink->get_messages());

        // 2nd incident -> reaches maxwarnings = 2 -> strictly 1 notification sent to teacher.
        incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-n1', 'copy_cut', 0, 1700000120);
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $msg = reset($messages);
        $this->assertEquals((int) $fx['teacher']->id, (int) $msg->useridto);
        $this->assertEquals('quizaccess_examguardian', $msg->component);
        $this->assertEquals('limit_reached', $msg->eventtype);
        $this->assertStringContainsString('report.php', (string) $msg->contexturl);
        $this->assertStringContainsString(fullname($fx['student']), (string) $msg->fullmessage);
        $this->assertStringNotContainsString('PRIVATE_STUDENT_NOTE_SHOULD_NOT_LEAK', (string) $msg->fullmessage);

        // 3rd incident on same attempt -> anti-spam: MUST NOT send a second notification.
        incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-n1', 'print', 0, 1700000140);
        $this->assertCount(1, $sink->get_messages());

        $sink->clear();

        // Case 2: notifyteacher = 0 -> 0 notifications even when limit is reached.
        $fx2 = $this->create_attempt_fixture([
            'examguardian_profilemode' => settings_manager::MODE_BALANCED,
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 1,
            'examguardian_autoclose' => 0,
            'examguardian_notifyteacher' => 0,
        ]);
        $settings2 = settings_manager::get_effective_settings((int) $fx2['quiz']->id);

        incident_manager::sync_attempt($fx2['attemptobj'], $settings2, 'tab-n2', 'devtools', 0, 1700000200);
        $this->assertCount(0, $sink->get_messages());

        $sink->close();
    }

    /**
     * Test resuming an attempt in a newly opened tab (isinit = true) produces ZERO false positives,
     * while a displaced tab that is still open and sends a heartbeat (isinit = false) IS caught as duplicate_session.
     */
    public function test_resuming_attempt_in_new_tab_does_not_false_positive(): void {
        $this->resetAfterTest();

        $fx = $this->create_attempt_fixture([
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 5,
            'examguardian_autoclose' => 0,
            'examguardian_heartbeatinterval' => 20,
            'examguardian_detectsession' => 1,
        ]);
        $settings = settings_manager::get_effective_settings((int) $fx['quiz']->id);

        // 1. Tab A opens the attempt (isinit = true) and sends a regular heartbeat (isinit = false).
        $inita = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-A', null, null, 1700000100, true);
        $this->assertFalse($inita['duplicatesession']);
        $this->assertEquals(0, $inita['activecount']);

        $hba = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-A', null, null, 1700000110, false);
        $this->assertFalse($hba['duplicatesession']);
        $this->assertEquals(0, $hba['activecount']);

        // 2. Student closes Tab A and resumes the attempt in Tab B 5 seconds later (isinit = true) -> NO false positive.
        $initb = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-B', null, null, 1700000115, true);
        $this->assertFalse($initb['duplicatesession']);
        $this->assertEquals(0, $initb['activecount']);

        // Tab B continues sending normal heartbeats cleanly.
        $hbb = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-B', null, null, 1700000125, false);
        $this->assertFalse($hbb['duplicatesession']);
        $this->assertEquals(0, $hbb['activecount']);

        // 3. If Tab A was actually STILL open and sends a subsequent heartbeat (isinit = false) -> CONFIRMED duplicate_session!
        $hbastillalive = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-A', null, null, 1700000130, false);
        $this->assertTrue($hbastillalive['duplicatesession']);
        $this->assertEquals(1, $hbastillalive['activecount']);
    }

    /**
     * Test that rapid duplicate_session heartbeats/events within the server cooldown window
     * count only once and never cascade-close the attempt instantly.
     */
    public function test_duplicate_session_cooldown_prevents_rapid_strikes(): void {
        $this->resetAfterTest();

        $fx = $this->create_attempt_fixture([
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 3,
            'examguardian_autoclose' => 1,
            'examguardian_heartbeatinterval' => 20,
            'examguardian_detectsession' => 1,
        ]);
        $settings = settings_manager::get_effective_settings((int) $fx['quiz']->id);

        // Tab A establishes active session.
        incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-A', null, null, 1700000100, true);

        // Rapid duplicate_session hits within the 20 s cooldown window must only count ONCE.
        $r1 = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-B', 'duplicate_session', 0, 1700000105, false);
        $this->assertEquals(1, $r1['activecount']);
        $this->assertFalse($r1['finished']);

        $r2 = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-B', 'duplicate_session', 0, 1700000110, false);
        $this->assertEquals(0, $r2['logid']);
        $this->assertEquals(1, $r2['activecount']);
        $this->assertFalse($r2['finished']);

        $r3 = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-B', 'duplicate_session', 0, 1700000115, false);
        $this->assertEquals(0, $r3['logid']);
        $this->assertEquals(1, $r3['activecount']);
        $this->assertFalse($r3['finished']);
    }

    /**
     * Test that requirefullscreen is restricted to single-page quizzes both on save and via is_single_page_quiz().
     */
    public function test_requirefullscreen_restricted_to_single_page_quizzes(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $quizgen = $this->getDataGenerator()->get_plugin_generator('mod_quiz');

        $balancedpreset = settings_manager::get_mode_presets()[settings_manager::MODE_BALANCED];
        $baseform = [
            'examguardian_enabled' => 1,
            'examguardian_profilemode' => settings_manager::MODE_BALANCED,
        ];
        foreach ($balancedpreset as $key => $val) {
            $baseform['examguardian_' . $key] = $val;
        }
        $baseform['examguardian_requirefullscreen'] = 1;

        // 1. Multipage quiz (questionsperpage = 1): save_quiz_settings MUST force requirefullscreen = 0
        // while keeping profilemode = balanced (no false fallback to custom).
        $multiquiz = $quizgen->create_instance([
            'course' => $course->id,
            'questionsperpage' => 1,
        ]);
        settings_manager::save_quiz_settings((object) array_merge($baseform, [
            'id' => $multiquiz->id,
            'questionsperpage' => 1,
        ]));
        $multisaved = settings_manager::get_quiz_settings((int) $multiquiz->id);
        $this->assertEquals(0, (int) $multisaved->requirefullscreen);
        $this->assertEquals(settings_manager::MODE_BALANCED, $multisaved->profilemode);
        $this->assertFalse(settings_manager::is_single_page_quiz((int) $multiquiz->id));

        // 2. Single-page quiz (questionsperpage = 0): save_quiz_settings preserves requirefullscreen = 1.
        $singlequiz = $quizgen->create_instance([
            'course' => $course->id,
            'questionsperpage' => 0,
        ]);
        settings_manager::save_quiz_settings((object) array_merge($baseform, [
            'id' => $singlequiz->id,
            'questionsperpage' => 0,
        ]));
        $singlesaved = settings_manager::get_quiz_settings((int) $singlequiz->id);
        $this->assertEquals(1, (int) $singlesaved->requirefullscreen);
        $this->assertTrue(settings_manager::is_single_page_quiz((int) $singlequiz->id));

        // 3. Adding a question and manually placing a slot on page 2 causes is_single_page_quiz() to return false.
        $qgen = $this->getDataGenerator()->get_plugin_generator('core_question');
        $cat = $qgen->create_question_category();
        $q1 = $qgen->create_question('shortanswer', null, ['category' => $cat->id]);
        $q2 = $qgen->create_question('shortanswer', null, ['category' => $cat->id]);
        quiz_add_quiz_question($q1->id, $singlequiz, 1);
        quiz_add_quiz_question($q2->id, $singlequiz, 2);

        $this->assertTrue($DB->record_exists('quiz_slots', ['quizid' => $singlequiz->id, 'page' => 2]));
        $this->assertFalse(settings_manager::is_single_page_quiz((int) $singlequiz->id));
    }

    /**
     * Test that automation_agent is classified as SEVERITY_MAJOR and counts toward active violations.
     */
    public function test_automation_agent_event_is_major_and_countable(): void {
        global $DB;

        $this->resetAfterTest();

        $this->assertTrue(incident_manager::is_valid_event_type('automation_agent'));
        $this->assertEquals(incident_manager::SEVERITY_MAJOR, incident_manager::get_event_severity('automation_agent'));

        $fx = $this->create_attempt_fixture([
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 3,
            'examguardian_autoclose' => 0,
            'examguardian_detectagents' => 1,
        ]);
        $settings = settings_manager::get_effective_settings((int) $fx['quiz']->id);

        $res = incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-agent', 'automation_agent', 0, 1700000300);
        $this->assertEquals(incident_manager::STATUS_ACTIVE, $res['status']);
        $this->assertEquals(1, $res['activecount']);
        $this->assertGreaterThan(0, $res['logid']);
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_LOG, [
            'id' => $res['logid'],
            'eventtype' => 'automation_agent',
            'severity' => incident_manager::SEVERITY_MAJOR,
            'status' => incident_manager::STATUS_ACTIVE,
        ]));
    }

    /**
     * Test per-quiz retentiondays form validation (rejecting negative / out-of-range values),
     * global default inheritance, and independence from the 3 quick profile modes.
     */
    public function test_retentiondays_validation_inheritance_and_mode_independence(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/accessrule/examguardian/rule.php');
        require_once($CFG->dirroot . '/mod/quiz/mod_form.php');

        $this->resetAfterTest();
        $this->setAdminUser();

        // 1. Global retentiondays inheritance for new quizzes.
        set_config('retentiondays', 730, 'quizaccess_examguardian');
        $defaults = settings_manager::get_global_defaults();
        $this->assertSame(730, (int) $defaults->retentiondays);

        // 2. Form validation rejects negative and out-of-range values, accepts 0 and 1460.
        $mockform = $this->createMock(\mod_quiz_mod_form::class);
        $validbase = [
            'examguardian_enabled' => 1,
            'examguardian_logincidents' => 1,
            'examguardian_focusgrace' => 5,
            'examguardian_inactivityseconds' => 15,
            'examguardian_heartbeatinterval' => 20,
            'examguardian_maxwarnings' => 5,
        ];

        $errneg = \quizaccess_examguardian::validate_settings_form_fields(
            [],
            array_merge($validbase, ['examguardian_retentiondays' => -1]),
            [],
            $mockform
        );
        $this->assertArrayHasKey('examguardian_retentiondays_group', $errneg);

        $errover = \quizaccess_examguardian::validate_settings_form_fields(
            [],
            array_merge($validbase, ['examguardian_retentiondays' => settings_manager::MAX_RETENTION_DAYS + 1]),
            [],
            $mockform
        );
        $this->assertArrayHasKey('examguardian_retentiondays_group', $errover);

        $errzero = \quizaccess_examguardian::validate_settings_form_fields(
            [],
            array_merge($validbase, ['examguardian_retentiondays' => 0]),
            [],
            $mockform
        );
        $this->assertEmpty($errzero);

        $errfundae = \quizaccess_examguardian::validate_settings_form_fields(
            [],
            array_merge($validbase, ['examguardian_retentiondays' => 1460]),
            [],
            $mockform
        );
        $this->assertEmpty($errfundae);

        // 3. Changing retentiondays NEVER causes Balanced/Strict/Deterrent modes to fall back to "custom".
        $course = $this->getDataGenerator()->create_course();
        $quizgen = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $quiz = $quizgen->create_instance(['course' => $course->id, 'questionsperpage' => 0]);

        $balancedpreset = settings_manager::get_mode_presets()[settings_manager::MODE_BALANCED];
        $this->assertArrayNotHasKey('retentiondays', $balancedpreset);

        $save = ['id' => $quiz->id, 'examguardian_enabled' => 1, 'examguardian_profilemode' => settings_manager::MODE_BALANCED];
        foreach ($balancedpreset as $key => $val) {
            $save['examguardian_' . $key] = $val;
        }
        $save['examguardian_retentiondays'] = 1460;
        settings_manager::save_quiz_settings((object) $save);

        $saved = settings_manager::get_quiz_settings((int) $quiz->id);
        $this->assertSame(1460, (int) $saved->retentiondays);
        $this->assertSame(settings_manager::MODE_BALANCED, $saved->profilemode);
    }

    /**
     * Test that the report shows one page of attempts with correct totals, order and group restriction.
     */
    public function test_report_is_split_into_pages(): void {
        global $DB, $PAGE;

        $this->resetAfterTest();
        $fx = $this->create_attempt_fixture();
        $quizid = (int) $fx['quiz']->id;
        $courseid = (int) $fx['quiz']->course;
        $settings = settings_manager::get_effective_settings($quizid);
        $group = $this->getDataGenerator()->create_group(['courseid' => $courseid]);
        $perpage = output\report_page::ATTEMPTS_PER_PAGE;

        // Student number n has n active incidents and one cancelled incident.
        $count = $perpage + 3;
        $records = [];
        for ($n = 1; $n <= $count; $n++) {
            $student = $this->getDataGenerator()->create_and_enrol(
                (object) ['id' => $courseid],
                'student',
                ['firstname' => sprintf('Student %02d', $n)]
            );
            if ($n <= 2) {
                groups_add_member($group->id, $student->id);
            }
            for ($i = 0; $i <= $n; $i++) {
                $records[] = [
                    'quizid' => $quizid,
                    'attemptid' => 900000 + $n,
                    'userid' => $student->id,
                    'eventtype' => 'focus_loss',
                    'severity' => incident_manager::get_event_severity('focus_loss'),
                    'status' => $i === 0 ? incident_manager::STATUS_CANCELLED : incident_manager::STATUS_ACTIVE,
                    'cancelledby' => 0,
                    'timecancelled' => 0,
                    'timecreated' => 1700000000 + $i,
                ];
            }
        }
        $DB->insert_records(settings_manager::TABLE_LOG, $records);

        $getpage = static fn(string $sort, string $dir, ?array $groups, int $page): array =>
            incident_manager::get_quiz_report_page($quizid, $settings, $sort, $dir, $groups, $page, $perpage);

        // Both pages together equal the complete list, which the CSV export still uses.
        foreach ([['violations', 'DESC'], ['violations', 'ASC'], ['name', 'ASC'], ['name', 'DESC']] as [$sort, $dir]) {
            $first = $getpage($sort, $dir, null, 0);
            $second = $getpage($sort, $dir, null, 1);
            $this->assertCount($perpage, $first['rows']);
            $this->assertCount(3, $second['rows']);
            $this->assertEquals(
                incident_manager::get_quiz_report_rows($quizid, $settings, $sort, $dir),
                array_merge($first['rows'], $second['rows'])
            );
            $this->assertSame($count, $first['attemptscount']);
            $this->assertSame(count($records), $first['totalincidents']);
        }

        // A page after the end shows the last one, and groups limit the rows and the totals.
        $this->assertSame(1, $getpage('name', 'ASC', null, 99)['page']);
        $ingroup = $getpage('name', 'ASC', [(int) $group->id], 0);
        $this->assertCount(2, $ingroup['rows']);
        $this->assertSame(5, $ingroup['totalincidents']);
        $this->assertSame(0, $getpage('name', 'ASC', [], 0)['attemptscount']);

        $report = new output\report_page((int) $fx['quiz']->cmid, $quizid, $settings, true, 'name', 'ASC', page: 1);
        $renderer = $PAGE->get_renderer('core');
        $html = $renderer->render_from_template(
            'quizaccess_examguardian/report_dashboard',
            $report->export_for_template($renderer)
        );
        $this->assertStringContainsString(sprintf('Student %02d', $count), $html);
        $this->assertStringNotContainsString('Student 01', $html);
        $this->assertStringContainsString('sort=name&amp;dir=ASC&amp;page=0', $html);
    }

    /**
     * Test that limit-reached notifications target ONLY enrolled teachers sharing the student's group,
     * never managers, site admins, or teachers from other groups, and never fire when logincidents = 0
     * (SEC-02 / GDPR-02 / GDPR-07).
     */
    public function test_group_scoped_notifications_exclude_managers_and_other_groups(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course(['groupmode' => SEPARATEGROUPS]);
        $groupa = $this->getDataGenerator()->create_group(['courseid' => $course->id]);
        $groupb = $this->getDataGenerator()->create_group(['courseid' => $course->id]);

        $student = $this->getDataGenerator()->create_user();
        $tutora = $this->getDataGenerator()->create_user();
        $tutorb = $this->getDataGenerator()->create_user();
        $manager = $this->getDataGenerator()->create_user();

        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($tutora->id, $course->id, 'teacher');
        $this->getDataGenerator()->enrol_user($tutorb->id, $course->id, 'editingteacher');
        $this->getDataGenerator()->enrol_user($manager->id, $course->id, 'manager');

        // Also assign manager at course category level to verify non-enrolled managers never receive alerts.
        $catctx = \context_coursecat::instance($course->category);
        $managerroleid = $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        role_assign($managerroleid, $manager->id, $catctx->id);

        groups_add_member($groupa->id, $student->id);
        groups_add_member($groupa->id, $tutora->id);
        groups_add_member($groupb->id, $tutorb->id);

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
            'examguardian_maxwarnings' => 1,
            'examguardian_autoclose' => 0,
            'examguardian_notifyteacher' => 1,
        ]);
        $settings = settings_manager::get_effective_settings((int) $quiz->id);

        $att = quiz_prepare_and_start_new_attempt(
            quiz_settings::create($quiz->id, $student->id),
            1,
            null,
            false,
            [],
            [],
            $student->id,
            1700000100
        );
        $attemptobj = quiz_attempt::create($att->id);

        $sink = $this->redirectMessages();
        incident_manager::sync_attempt($attemptobj, $settings, 'tab-ga', 'focus_loss', 5, 1700000110);
        $messages = $sink->get_messages();
        $sink->close();

        $this->assertCount(1, $messages);
        $this->assertEquals((int) $tutora->id, (int) reset($messages)->useridto);

        // When logincidents = 0, notify_teachers_limit_reached must send 0 messages (GDPR-07).
        settings_manager::save_quiz_settings((object) [
            'id' => $quiz->id,
            'examguardian_enabled' => 1,
            'examguardian_profilemode' => settings_manager::MODE_BALANCED,
            'examguardian_logincidents' => 0,
            'examguardian_notifyteacher' => 1,
        ]);
        $sink2 = $this->redirectMessages();
        incident_manager::notify_teachers_limit_reached($attemptobj, 1, 1, false);
        $this->assertCount(0, $sink2->get_messages());
        $sink2->close();
    }

    /**
     * Test course_reset_ended observer cleans up incident logs/states when reset_quiz_attempts is enabled
     * while preserving per-quiz ExamGuardian configuration (GDPR-05).
     */
    public function test_course_reset_observer_cleans_logs_and_preserves_settings(): void {
        global $DB;

        $this->resetAfterTest();
        $fx = $this->create_attempt_fixture(['examguardian_autoclose' => 0]);
        $settings = settings_manager::get_effective_settings((int) $fx['quiz']->id);

        incident_manager::sync_attempt($fx['attemptobj'], $settings, 'tab-rst', 'focus_loss', 5, 1700000100);
        $this->assertEquals(1, $DB->count_records(settings_manager::TABLE_LOG, ['quizid' => $fx['quiz']->id]));
        $this->assertEquals(1, $DB->count_records(settings_manager::TABLE_STATE, ['quizid' => $fx['quiz']->id]));

        $coursecontext = \context_course::instance($fx['quiz']->course);

        // Reset WITHOUT reset_quiz_attempts -> records must remain untouched.
        $noresetevent = \core\event\course_reset_ended::create([
            'context' => $coursecontext,
            'courseid' => $fx['quiz']->course,
            'other' => ['reset_options' => ['reset_quiz_attempts' => 0]],
        ]);
        observer::course_reset_ended($noresetevent);
        $this->assertEquals(1, $DB->count_records(settings_manager::TABLE_LOG, ['quizid' => $fx['quiz']->id]));

        // Reset WITH reset_quiz_attempts -> logs & states purged, settings preserved.
        $resetevent = \core\event\course_reset_ended::create([
            'context' => $coursecontext,
            'courseid' => $fx['quiz']->course,
            'other' => ['reset_options' => ['reset_quiz_attempts' => 1]],
        ]);
        observer::course_reset_ended($resetevent);
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_LOG, ['quizid' => $fx['quiz']->id]));
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_STATE, ['quizid' => $fx['quiz']->id]));
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_SETTINGS, ['quizid' => $fx['quiz']->id]));
    }

    /**
     * Test hook_callbacks print notice injection, preflight_panel dynamic GDPR retention notice,
     * report_page flags, and enabled=0 non-regression (QA-14 / GDPR-04 / ACC-12).
     */
    public function test_hooks_panels_and_disabled_quiz_non_regression(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/mod/quiz/accessrule/examguardian/rule.php');

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');

        $quizgen = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $quiz = $quizgen->create_instance(['course' => $course->id, 'questionsperpage' => 0]);

        // 1. Disabled quiz without historical data -> rule::make returns null for student and teacher.
        settings_manager::save_quiz_settings((object) [
            'id' => $quiz->id,
            'examguardian_enabled' => 0,
        ]);
        $this->setUser($student);
        $this->assertNull(\quizaccess_examguardian::make(quiz_settings::create($quiz->id, $student->id), time(), false));
        $this->setUser($teacher);
        $this->assertNull(\quizaccess_examguardian::make(quiz_settings::create($quiz->id, $teacher->id), time(), false));

        // 2. preflight_panel dynamic retention notice (1460 days vs 0).
        $context = \context_module::instance($quiz->cmid);
        $PAGE->set_url('/mod/quiz/view.php', ['id' => $quiz->cmid]);
        $PAGE->set_context($context);
        $renderer = $PAGE->get_renderer('core');

        $settings = settings_manager::get_global_defaults();
        $settings->quizid = $quiz->id;
        $settings->logincidents = 1;
        $settings->initialgrace = 1;
        $settings->retentiondays = 1460;

        $panel = new \quizaccess_examguardian\output\preflight_panel($settings, $context, false);
        $exported = $panel->export_for_template($renderer);
        $this->assertStringContainsString('1460', $exported->privacynote);
        $this->assertTrue($exported->initialgrace);

        $settings->retentiondays = 0;
        $panel0 = new \quizaccess_examguardian\output\preflight_panel($settings, $context, false);
        $exported0 = $panel0->export_for_template($renderer);
        $this->assertStringNotContainsString('1460', $exported0->privacynote);

        // 3. report_page exports canexport, canpurge, and unified honestyparagraphs.
        $reportpage = new \quizaccess_examguardian\output\report_page(
            (int) $quiz->cmid,
            (int) $quiz->id,
            $settings,
            true,
            'violations',
            'DESC',
            true,
            false
        );
        $repdata = $reportpage->export_for_template($renderer);
        $this->assertTrue($repdata->canexport);
        $this->assertFalse($repdata->canpurge);
        $this->assertNotEmpty($repdata->honestyparagraphs);

        // 4. hook_callbacks injects localised print-disabled notice when detectprint is active.
        hook_callbacks::set_monitor_config(['detectprint' => true, 'attemptid' => 1]);
        $hook = new \core\hook\output\before_standard_top_of_body_html_generation($renderer);
        hook_callbacks::before_top_of_body_html($hook);
        $html = $hook->get_output();
        $this->assertStringContainsString('quizaccess-examguardian-print-notice', $html);
        $this->assertStringContainsString(get_string('print_disabled_notice', 'quizaccess_examguardian'), $html);
    }
}
