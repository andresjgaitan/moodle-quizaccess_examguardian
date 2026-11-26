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
final class cleanup_task_test extends advanced_testcase {

    /**
     * Create a quiz with three attempts:
     * 1. Finished attempt with expired records (45 days old).
     * 2. Finished attempt with recent records (10 days old).
     * 3. In-progress attempt with old records (45 days old) that MUST NEVER be deleted.
     *
     * @param int $now Reference timestamp.
     * @return array{expiredid: int, recentid: int, inprogressid: int}
     */
    private function create_retention_fixture(int $now): array {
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

        settings_manager::save_quiz_settings((object) [
            'id' => $quiz->id,
            'examguardian_enabled' => 1,
            'examguardian_profilemode' => settings_manager::MODE_BALANCED,
            'examguardian_logincidents' => 1,
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 5,
            'examguardian_autoclose' => 0,
            'examguardian_notifyteacher' => 0,
        ]);
        $settings = settings_manager::get_effective_settings((int) $quiz->id);

        $oldts = $now - (45 * DAYSECS);
        $recentts = $now - (10 * DAYSECS);

        // 1. Expired finished attempt (45 days old).
        $quizobj1 = quiz_settings::create($quiz->id, $student1->id);
        $att1 = quiz_prepare_and_start_new_attempt($quizobj1, 1, null, false, [], [], $student1->id, $oldts);
        $attemptobj1 = quiz_attempt::create($att1->id);
        incident_manager::sync_attempt($attemptobj1, $settings, 'tab-old', 'focus_loss', 10, $oldts + 5, true);
        $attemptobj1->process_submit($oldts + 20, false, $oldts + 20, true);
        $attemptobj1->process_grade_submission($oldts + 20);
        $DB->set_field(settings_manager::TABLE_STATE, 'timemodified', $oldts + 5, ['attemptid' => $att1->id]);

        // 2. Recent finished attempt (10 days old).
        $quizobj2 = quiz_settings::create($quiz->id, $student2->id);
        $att2 = quiz_prepare_and_start_new_attempt($quizobj2, 1, null, false, [], [], $student2->id, $recentts);
        $attemptobj2 = quiz_attempt::create($att2->id);
        incident_manager::sync_attempt($attemptobj2, $settings, 'tab-recent', 'copy_cut', 0, $recentts + 5, true);
        $attemptobj2->process_submit($recentts + 20, false, $recentts + 20, true);
        $attemptobj2->process_grade_submission($recentts + 20);
        $DB->set_field(settings_manager::TABLE_STATE, 'timemodified', $recentts + 5, ['attemptid' => $att2->id]);

        // 3. Old but STILL IN-PROGRESS attempt (45 days old) -> MUST NEVER be deleted.
        $quizobj3 = quiz_settings::create($quiz->id, $student3->id);
        $att3 = quiz_prepare_and_start_new_attempt($quizobj3, 1, null, false, [], [], $student3->id, $oldts);
        $attemptobj3 = quiz_attempt::create($att3->id);
        incident_manager::sync_attempt($attemptobj3, $settings, 'tab-live', 'devtools', 0, $oldts + 5, true);
        $DB->set_field(settings_manager::TABLE_STATE, 'timemodified', $oldts + 5, ['attemptid' => $att3->id]);

        return [
            'expiredid' => (int) $att1->id,
            'recentid' => (int) $att2->id,
            'inprogressid' => (int) $att3->id,
        ];
    }

    /**
     * Test that retentiondays = 0 disables automatic age-based cleanup and deletes nothing.
     */
    public function test_retention_zero_deletes_nothing(): void {
        global $DB;

        $this->resetAfterTest();

        $now = 1750000000;
        $this->create_retention_fixture($now);

        set_config('retentiondays', 0, 'quizaccess_examguardian');

        $task = new cleanup_incidents_task();
        $result = $task->cleanup_expired($now);

        $this->assertEquals(['logs' => 0, 'states' => 0], $result);
        $this->assertEquals(3, $DB->count_records(settings_manager::TABLE_LOG));
        $this->assertEquals(3, $DB->count_records(settings_manager::TABLE_STATE));
    }

    /**
     * Test that retentiondays = 30 deletes only expired finished attempts while preserving
     * recent finished attempts (< 30 days) and all in-progress attempts.
     */
    public function test_retention_deletes_expired_finished_and_preserves_recent_and_inprogress(): void {
        global $DB;

        $this->resetAfterTest();

        $now = 1750000000;
        $fx = $this->create_retention_fixture($now);

        set_config('retentiondays', 30, 'quizaccess_examguardian');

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
}
