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
use quizaccess_examguardian\task\cleanup_incidents_task;

/**
 * PHPUnit tests for the GDPR scheduled incident retention cleanup task.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(cleanup_incidents_task::class)]
final class cleanup_task_test extends advanced_testcase {
    /**
     * Finish and grade a quiz attempt compatibly across Moodle 4.5 LTS and Moodle 5.x.
     *
     * @param quiz_attempt $attemptobj In-progress quiz attempt object.
     * @param int $timestamp Completion Unix timestamp.
     * @return void
     */
    private function finish_attempt_compat(quiz_attempt $attemptobj, int $timestamp): void {
        if (method_exists($attemptobj, 'process_submit')) {
            $attemptobj->process_submit($timestamp, false, $timestamp, true);
            $attemptobj->process_grade_submission($timestamp);
        } else {
            $attemptobj->process_finish($timestamp, false);
        }
    }

    /**
     * Create a quiz with three attempts:
     * 1. Finished attempt with expired records ($olddays days old).
     * 2. Finished attempt with recent records (10 days old).
     * 3. In-progress attempt with old records ($olddays days old) that MUST NEVER be deleted.
     *
     * @param int $now Reference timestamp.
     * @param int|null $retentiondays Explicit per-quiz retentiondays (null = inherit global default).
     * @param int $olddays Age in days of the expired finished and in-progress attempts.
     * @return array Fixture data containing quizid, expiredid, recentid, and inprogressid.
     */
    private function create_retention_fixture(int $now, ?int $retentiondays = null, int $olddays = 45): array {
        global $DB;

        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $student1 = $this->getDataGenerator()->create_user();
        $student2 = $this->getDataGenerator()->create_user();
        $student3 = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student1->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($student2->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($student3->id, $course->id, 'student');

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

        $savedata = [
            'id' => $quiz->id,
            'examguardian_enabled' => 1,
            'examguardian_profilemode' => settings_manager::MODE_BALANCED,
            'examguardian_logincidents' => 1,
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 5,
            'examguardian_autoclose' => 0,
            'examguardian_notifyteacher' => 0,
        ];
        if ($retentiondays !== null) {
            $savedata['examguardian_retentiondays'] = $retentiondays;
        }
        settings_manager::save_quiz_settings((object) $savedata);
        $settings = settings_manager::get_effective_settings((int) $quiz->id);

        $oldts = $now - ($olddays * DAYSECS);
        $recentts = $now - (10 * DAYSECS);

        // 1. Expired finished attempt ($olddays days old).
        $quizobj1 = quiz_settings::create($quiz->id, $student1->id);
        $att1 = quiz_prepare_and_start_new_attempt($quizobj1, 1, null, false, [], [], $student1->id, $oldts);
        $attemptobj1 = quiz_attempt::create($att1->id);
        incident_manager::sync_attempt($attemptobj1, $settings, 'tab-old', 'focus_loss', 10, $oldts + 5, true);
        $this->finish_attempt_compat($attemptobj1, $oldts + 20);
        $DB->set_field(settings_manager::TABLE_STATE, 'timemodified', $oldts + 5, ['attemptid' => $att1->id]);

        // 2. Recent finished attempt (10 days old).
        $quizobj2 = quiz_settings::create($quiz->id, $student2->id);
        $att2 = quiz_prepare_and_start_new_attempt($quizobj2, 1, null, false, [], [], $student2->id, $recentts);
        $attemptobj2 = quiz_attempt::create($att2->id);
        incident_manager::sync_attempt($attemptobj2, $settings, 'tab-recent', 'copy_cut', 0, $recentts + 5, true);
        $this->finish_attempt_compat($attemptobj2, $recentts + 20);
        $DB->set_field(settings_manager::TABLE_STATE, 'timemodified', $recentts + 5, ['attemptid' => $att2->id]);

        // 3. Old but STILL IN-PROGRESS attempt ($olddays days old) -> MUST NEVER be deleted.
        $quizobj3 = quiz_settings::create($quiz->id, $student3->id);
        $att3 = quiz_prepare_and_start_new_attempt($quizobj3, 1, null, false, [], [], $student3->id, $oldts);
        $attemptobj3 = quiz_attempt::create($att3->id);
        incident_manager::sync_attempt($attemptobj3, $settings, 'tab-live', 'devtools', 0, $oldts + 5, true);
        $DB->set_field(settings_manager::TABLE_STATE, 'timemodified', $oldts + 5, ['attemptid' => $att3->id]);

        return [
            'quizid' => (int) $quiz->id,
            'expiredid' => (int) $att1->id,
            'recentid' => (int) $att2->id,
            'inprogressid' => (int) $att3->id,
        ];
    }

    /**
     * Test that per-quiz retentiondays = 0 disables automatic age-based cleanup and deletes nothing.
     */
    public function test_retention_zero_deletes_nothing(): void {
        global $DB;

        $this->resetAfterTest();

        $now = 1750000000;
        $this->create_retention_fixture($now, 0);

        $task = new cleanup_incidents_task();
        $result = $task->cleanup_expired($now);

        $this->assertEquals(['logs' => 0, 'states' => 0], $result);
        $this->assertEquals(3, $DB->count_records(settings_manager::TABLE_LOG));
        $this->assertEquals(3, $DB->count_records(settings_manager::TABLE_STATE));
    }

    /**
     * Test that per-quiz retentiondays = 30 deletes only expired finished attempts while preserving
     * recent finished attempts (< 30 days) and all in-progress attempts.
     */
    public function test_retention_deletes_expired_finished_and_preserves_recent_and_inprogress(): void {
        global $DB;

        $this->resetAfterTest();

        $now = 1750000000;
        $fx = $this->create_retention_fixture($now, 30);

        $task = new cleanup_incidents_task();
        $this->assertNotEmpty($task->get_name());

        $result = $task->cleanup_expired($now);

        $this->assertEquals(1, $result['logs']);
        $this->assertEquals(1, $result['states']);

        // Expired finished attempt was completely purged.
        $this->assertFalse($DB->record_exists(settings_manager::TABLE_LOG, ['attemptid' => $fx['expiredid']]));
        $this->assertFalse($DB->record_exists(settings_manager::TABLE_STATE, ['attemptid' => $fx['expiredid']]));

        // Recent finished attempt (< 30 days) was preserved.
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_LOG, ['attemptid' => $fx['recentid']]));
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_STATE, ['attemptid' => $fx['recentid']]));

        // Old in-progress attempt was strictly preserved.
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_LOG, ['attemptid' => $fx['inprogressid']]));
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_STATE, ['attemptid' => $fx['inprogressid']]));
    }

    /**
     * Test mixed per-quiz retention periods after 180 days:
     * - Quiz A (30 days): finished attempt of 180 days is deleted; in-progress and recent attempts are preserved.
     * - Quiz B (1460 days / FUNDAE 4 years): all 180-day records remain intact.
     * - Quiz C (0 = no automatic deletion): all 180-day records remain intact.
     */
    public function test_per_quiz_retention_mixed_short_fundae_and_zero(): void {
        global $DB;

        $this->resetAfterTest();

        $now = 1750000000;
        $fxa = $this->create_retention_fixture($now, 30, 180);
        $fxb = $this->create_retention_fixture($now, 1460, 180);
        $fxc = $this->create_retention_fixture($now, 0, 180);

        $task = new cleanup_incidents_task();
        $result = $task->cleanup_expired($now);

        // Only Quiz A's expired finished attempt should be removed.
        $this->assertEquals(1, $result['logs']);
        $this->assertEquals(1, $result['states']);

        $this->assertFalse($DB->record_exists(settings_manager::TABLE_LOG, ['attemptid' => $fxa['expiredid']]));
        $this->assertFalse($DB->record_exists(settings_manager::TABLE_STATE, ['attemptid' => $fxa['expiredid']]));
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_LOG, ['attemptid' => $fxa['recentid']]));
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_LOG, ['attemptid' => $fxa['inprogressid']]));

        // Quiz B (FUNDAE 1460 days) kept completely intact.
        $this->assertEquals(3, $DB->count_records(settings_manager::TABLE_LOG, ['quizid' => $fxb['quizid']]));
        $this->assertEquals(3, $DB->count_records(settings_manager::TABLE_STATE, ['quizid' => $fxb['quizid']]));

        // Quiz C (0 = no automatic deletion) kept completely intact.
        $this->assertEquals(3, $DB->count_records(settings_manager::TABLE_LOG, ['quizid' => $fxc['quizid']]));
        $this->assertEquals(3, $DB->count_records(settings_manager::TABLE_STATE, ['quizid' => $fxc['quizid']]));
    }

    /**
     * Test that orphaned records without a quizaccess_examguardian settings row fall back
     * to the global site retentiondays setting.
     */
    public function test_orphan_records_fallback_to_global_retention(): void {
        global $DB;

        $this->resetAfterTest();

        $now = 1750000000;
        $fx = $this->create_retention_fixture($now, 180, 45);

        // Remove the quiz settings row to simulate orphaned incident records.
        $DB->delete_records(settings_manager::TABLE_SETTINGS, ['quizid' => $fx['quizid']]);

        // With global retention = 0, orphans are preserved.
        set_config('retentiondays', 0, 'quizaccess_examguardian');
        $task = new cleanup_incidents_task();
        $this->assertEquals(['logs' => 0, 'states' => 0], $task->cleanup_expired($now));

        // With global retention = 30, expired finished orphan is cleaned while recent & in-progress remain.
        set_config('retentiondays', 30, 'quizaccess_examguardian');
        $result = $task->cleanup_expired($now);
        $this->assertEquals(1, $result['logs']);
        $this->assertEquals(1, $result['states']);
        $this->assertFalse($DB->record_exists(settings_manager::TABLE_LOG, ['attemptid' => $fx['expiredid']]));
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_LOG, ['attemptid' => $fx['recentid']]));
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_LOG, ['attemptid' => $fx['inprogressid']]));
    }
}
