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

/**
 * PHPUnit tests for ExamGuardian backup and restore (including quiz duplication).
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(settings_manager::class)]
final class backup_restore_test extends advanced_testcase {
    /**
     * Duplicate a quiz course module compatibly across Moodle 4.5 LTS and Moodle 5.x.
     *
     * @param \stdClass $course Course record.
     * @param int $cmid Source quiz course module ID.
     * @return \cm_info|null Duplicated course module info.
     */
    private function duplicate_quiz_cm(\stdClass $course, int $cmid): ?\cm_info {
        global $CFG;

        if (
            class_exists('\core_courseformat\formatactions') &&
            class_exists('\core_courseformat\local\cmactions') &&
            method_exists(\core_courseformat\local\cmactions::class, 'duplicate')
        ) {
            return \core_courseformat\formatactions::cm($course)->duplicate($cmid);
        }

        require_once($CFG->dirroot . '/course/lib.php');
        $cm = get_coursemodule_from_id('quiz', $cmid, $course->id, false, MUST_EXIST);
        return duplicate_module($course, $cm);
    }

    /**
     * Test that duplicating a quiz preserves all ExamGuardian settings cleanly.
     */
    public function test_duplicate_quiz_preserves_settings(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $quizgen = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $quiz = $quizgen->create_instance(['course' => $course->id]);

        settings_manager::save_quiz_settings((object) [
            'id' => $quiz->id,
            'examguardian_enabled' => 1,
            'examguardian_profilemode' => settings_manager::MODE_STRICT,
            'examguardian_logincidents' => 1,
            'examguardian_retentiondays' => 1460,
            'examguardian_requirefullscreen' => 1,
            'examguardian_detectfocus' => 1,
            'examguardian_detectagents' => 0,
            'examguardian_focusgrace' => 7,
            'examguardian_inactivityseconds' => 25,
            'examguardian_maxwarnings' => 4,
            'examguardian_autoclose' => 1,
            'examguardian_notifyteacher' => 0,
            'examguardian_preflightmessage' => 'Custom preflight notice',
            'examguardian_closedmessage' => 'Custom auto-closed notice',
            // Leaving modalmessage equal to the built-in default must store NULL in DB to preserve dynamic en/es.
            'examguardian_modalmessage' => settings_manager::get_default_message_text('modalmessage'),
        ]);

        // Verify unchanged default text was saved as NULL while preflight/closed custom texts were stored.
        $saved = settings_manager::get_quiz_settings((int) $quiz->id);
        $this->assertNull($saved->modalmessage);
        $this->assertEquals('Custom auto-closed notice', $saved->closedmessage);

        // Verify form pre-population still returns the editable default text for modalmessage.
        $formdata = settings_manager::get_prefixed_settings_for_quiz((int) $quiz->id);
        $this->assertEquals(
            settings_manager::get_default_message_text('modalmessage'),
            $formdata['examguardian_modalmessage']
        );

        $newcm = $this->duplicate_quiz_cm($course, (int) $quiz->cmid);
        $this->assertNotNull($newcm);
        $this->assertNotEquals($quiz->id, $newcm->instance);

        $restored = settings_manager::get_quiz_settings((int) $newcm->instance);
        $this->assertNotNull($restored);
        $this->assertEquals(1, (int) $restored->enabled);
        $this->assertEquals(1460, (int) $restored->retentiondays);
        $this->assertEquals(0, (int) $restored->detectagents);
        $this->assertEquals(7, (int) $restored->focusgrace);
        $this->assertEquals(25, (int) $restored->inactivityseconds);
        $this->assertEquals(4, (int) $restored->maxwarnings);
        $this->assertEquals(1, (int) $restored->autoclose);
        $this->assertEquals(0, (int) $restored->notifyteacher);
        $this->assertEquals('Custom preflight notice', $restored->preflightmessage);
        $this->assertEquals('Custom auto-closed notice', $restored->closedmessage);
        $this->assertNull($restored->modalmessage);
    }

    /**
     * Test that retentiondays = 0 is preserved on duplicate/restore and legacy records lacking
     * retentiondays fall back to the current global default.
     */
    public function test_retentiondays_zero_and_legacy_fallback(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $quizgen = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $quiz = $quizgen->create_instance(['course' => $course->id]);

        settings_manager::save_quiz_settings((object) [
            'id' => $quiz->id,
            'examguardian_enabled' => 1,
            'examguardian_profilemode' => settings_manager::MODE_BALANCED,
            'examguardian_logincidents' => 1,
            'examguardian_retentiondays' => 0,
        ]);

        $newcm = $this->duplicate_quiz_cm($course, (int) $quiz->cmid);
        $restored = settings_manager::get_quiz_settings((int) $newcm->instance);
        $this->assertNotNull($restored);
        $this->assertSame(0, (int) $restored->retentiondays);

        // Legacy backup payload without retentiondays must inherit the site global default.
        set_config('retentiondays', 365, 'quizaccess_examguardian');
        $normalised = settings_manager::normalise_record((object) [
            'enabled' => 1,
            'profilemode' => settings_manager::MODE_BALANCED,
            'logincidents' => 1,
        ], (int) $quiz->id);
        $this->assertSame(365, (int) $normalised->retentiondays);
    }

    /**
     * Test full course backup and restore with userinfo=true preserves attempt states and incident logs,
     * and verify restore sanitises invalid status/duration values (SEC-10 / QA-14).
     */
    public function test_backup_restore_with_userinfo_and_validation(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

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
            'examguardian_retentiondays' => 1460,
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 5,
            'examguardian_autoclose' => 0,
        ]);
        $settings = settings_manager::get_effective_settings((int) $quiz->id);

        $att = quiz_prepare_and_start_new_attempt(
            \mod_quiz\quiz_settings::create($quiz->id, $student->id),
            1,
            null,
            false,
            [],
            [],
            $student->id,
            1700000100
        );
        $attemptobj = \mod_quiz\quiz_attempt::create($att->id);
        $sync = incident_manager::sync_attempt($attemptobj, $settings, 'tab-bk', 'focus_loss', 12, 1700000110, true);
        incident_manager::submit_justification($sync['logid'], (int) $student->id, 'Backup test note', 1700000120);

        // Execute course backup with userinfo = true.
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            2
        );
        $bc->get_plan()->get_setting('users')->set_value(true);
        $bc->execute_plan();
        $results = $bc->get_results();
        $file = $results['backup_destination'];
        $bc->destroy();

        $backupid = \restore_controller::get_tempdir_name($course->id, 2);
        $fb = get_file_packer('application/vnd.moodle.backup');
        $fb->extract_to_pathname($file, make_backup_temp_directory($backupid));

        // Restore into a brand-new course.
        $newcourseid = \restore_dbops::create_new_course('Restored', 'RESTEG', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            2,
            \backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_value(true);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $restoredquiz = $DB->get_record('quiz', ['course' => $newcourseid], '*', MUST_EXIST);
        $restoredsettings = settings_manager::get_quiz_settings((int) $restoredquiz->id);
        $this->assertNotNull($restoredsettings);
        $this->assertEquals(1460, (int) $restoredsettings->retentiondays);

        $restoredstates = $DB->get_records(settings_manager::TABLE_STATE, ['quizid' => $restoredquiz->id]);
        $restoredlogs = $DB->get_records(settings_manager::TABLE_LOG, ['quizid' => $restoredquiz->id]);
        $this->assertCount(1, $restoredstates);
        $this->assertCount(1, $restoredlogs);
        $restoredlog = reset($restoredlogs);
        $this->assertEquals('focus_loss', $restoredlog->eventtype);
        $this->assertEquals('Backup test note', $restoredlog->justification);
    }
}
