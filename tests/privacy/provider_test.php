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

namespace quizaccess_examguardian\privacy;

use context_module;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use core_privacy\tests\request\approved_contextlist;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use quizaccess_examguardian\incident_manager;
use quizaccess_examguardian\settings_manager;

/**
 * PHPUnit tests for the quizaccess_examguardian Privacy API provider.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    /**
     * Create a quiz with ExamGuardian enabled and a real student attempt.
     *
     * @param \stdClass $course Course record.
     * @param \stdClass $student Student user record.
     * @param \stdClass $teacher Teacher user record.
     * @return array Fixture data containing quiz, context, and attemptobj.
     */
    private function create_supervised_attempt(\stdClass $course, \stdClass $student, \stdClass $teacher): array {
        $this->setUser($teacher);
        $quizgenerator = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $quiz = $quizgenerator->create_instance([
            'course' => $course->id,
            'questionsperpage' => 0,
            'grade' => 10.0,
            'sumgrades' => 1,
        ]);

        $questiongenerator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $cat = $questiongenerator->create_question_category();
        $saq = $questiongenerator->create_question('shortanswer', null, ['category' => $cat->id]);
        quiz_add_quiz_question($saq->id, $quiz);

        $save = (object) [
            'id' => $quiz->id,
            'examguardian_enabled' => 1,
            'examguardian_profilemode' => settings_manager::MODE_BALANCED,
            'examguardian_logincidents' => 1,
            'examguardian_initialgrace' => 0,
            'examguardian_maxwarnings' => 5,
            'examguardian_autoclose' => 0,
        ];
        settings_manager::save_quiz_settings($save);

        $quizobj = quiz_settings::create($quiz->id, $student->id);
        $timenow = time();
        $attempt = quiz_prepare_and_start_new_attempt($quizobj, 1, null, false, [], [], $student->id, $timenow);
        $attemptobj = quiz_attempt::create($attempt->id);
        $context = context_module::instance($quiz->cmid);

        return [
            'quiz' => $quiz,
            'context' => $context,
            'attemptobj' => $attemptobj,
        ];
    }

    /**
     * Verify get_metadata declares all 3 ExamGuardian tables (including sessiontoken/lasteventtime)
     * plus the core_message subsystem link (GDPR-01).
     */
    public function test_get_metadata(): void {
        $collection = new collection('quizaccess_examguardian');
        $result = provider::get_metadata($collection);
        $items = $result->get_collection();
        $this->assertCount(4, $items);

        $bytable = [];
        $hascoremessage = false;
        foreach ($items as $item) {
            if ($item->get_name() === 'core_message') {
                $hascoremessage = true;
            } else {
                $bytable[$item->get_name()] = $item->get_privacy_fields();
            }
        }

        $this->assertTrue($hascoremessage, 'core_message subsystem link must be declared.');
        $this->assertArrayHasKey(settings_manager::TABLE_STATE, $bytable);
        $this->assertArrayHasKey('sessiontoken', $bytable[settings_manager::TABLE_STATE]);
        $this->assertArrayHasKey('lasteventtime', $bytable[settings_manager::TABLE_STATE]);
    }

    /**
     * Verify contexts discovery, userlist discovery, export, teacher anonymisation, and student deletion.
     */
    public function test_export_and_deletion_with_teacher_anonymisation(): void {
        global $DB;

        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student1 = $this->getDataGenerator()->create_user();
        $student2 = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student1->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($student2->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');

        $data = $this->create_supervised_attempt($course, $student1, $teacher);
        $quiz = $data['quiz'];
        $context = $data['context'];
        $attempt1 = $data['attemptobj'];

        $quizobj2 = quiz_settings::create($quiz->id, $student2->id);
        $rawatt2 = quiz_prepare_and_start_new_attempt($quizobj2, 1, null, false, [], [], $student2->id, time());
        $attempt2 = quiz_attempt::create($rawatt2->id);

        $settings = settings_manager::get_effective_settings((int) $quiz->id);

        // Record an active incident for student1 and cancel it as teacher.
        $res1 = incident_manager::sync_attempt($attempt1, $settings, 'tab-student1', 'focus_loss', 12, 1700000100);
        incident_manager::submit_justification($res1['logid'], (int) $student1->id, 'System update notification');
        incident_manager::cancel_incident($res1['logid'], (int) $teacher->id, 1700000200);

        // Record an active incident for student2.
        incident_manager::sync_attempt($attempt2, $settings, 'tab-student2', 'copy_cut', 0, 1700000300);

        // Contexts for student1 and teacher must both include the quiz module context.
        $s1contexts = provider::get_contexts_for_userid((int) $student1->id);
        $this->assertEquals([$context->id], $s1contexts->get_contextids());

        $tcontexts = provider::get_contexts_for_userid((int) $teacher->id);
        $this->assertEquals([$context->id], $tcontexts->get_contextids());

        // Userlist in context must contain student1, student2, and teacher.
        $userlist = new userlist($context, 'quizaccess_examguardian');
        provider::get_users_in_context($userlist);
        $uids = $userlist->get_userids();
        $this->assertContains((int) $student1->id, $uids);
        $this->assertContains((int) $student2->id, $uids);
        $this->assertContains((int) $teacher->id, $uids);

        // Export data for student1.
        $approveds1 = new approved_contextlist($student1, 'quizaccess_examguardian', [$context->id]);
        provider::export_user_data($approveds1);
        $writer = writer::with_context($context);
        $this->assertTrue($writer->has_any_data());
        $exported = $writer->get_data([
            get_string('pluginname', 'quizaccess_examguardian'),
            'attempt-' . $attempt1->get_attemptid(),
        ]);
        $this->assertNotEmpty($exported);
        $this->assertCount(1, $exported->incidents);
        $this->assertEquals('System update notification', $exported->incidents[0]->justification);
        $this->assertObjectHasProperty('lasteventtime', $exported->supervisionstate);
        $this->assertNotEmpty($exported->supervisionstate->lasteventtime);

        // Export data for teacher: must include cancelled-actions timestamps WITHOUT leaking student data (Art. 15.4).
        writer::reset();
        $approvedteacher = new approved_contextlist($teacher, 'quizaccess_examguardian', [$context->id]);
        provider::export_user_data($approvedteacher);
        $teacherwriter = writer::with_context($context);
        $cancelledactions = $teacherwriter->get_data([
            get_string('pluginname', 'quizaccess_examguardian'),
            'cancelled-actions',
        ]);
        $this->assertNotEmpty($cancelledactions);
        $this->assertEquals(1, $cancelledactions->cancelledcount);
        $this->assertCount(1, $cancelledactions->timecancelledlist);
        $encoded = json_encode($cancelledactions);
        $this->assertStringNotContainsString('System update notification', $encoded);
        $this->assertStringNotContainsString($student1->firstname, $encoded);

        // Delete data for teacher: must anonymise cancelledby & usermodified to 0 WITHOUT deleting student1's log!
        provider::delete_data_for_user($approvedteacher);

        $log1 = $DB->get_record(settings_manager::TABLE_LOG, ['id' => $res1['logid']], '*', MUST_EXIST);
        $this->assertEquals(0, (int) $log1->cancelledby);
        $this->assertEquals(incident_manager::STATUS_CANCELLED, $log1->status);
        $settingsrow = $DB->get_record(settings_manager::TABLE_SETTINGS, ['quizid' => $quiz->id], '*', MUST_EXIST);
        $this->assertEquals(0, (int) $settingsrow->usermodified);

        // Delete data for student1: must remove student1's logs and state, leaving student2 intact.
        provider::delete_data_for_user($approveds1);
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_LOG, ['userid' => $student1->id]));
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_STATE, ['userid' => $student1->id]));
        $this->assertEquals(1, $DB->count_records(settings_manager::TABLE_LOG, ['userid' => $student2->id]));

        // Delete data for users (student2 via userlist).
        $approvedul = new approved_userlist($context, 'quizaccess_examguardian', [(int) $student2->id]);
        provider::delete_data_for_users($approvedul);
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_LOG, ['userid' => $student2->id]));
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_STATE, ['userid' => $student2->id]));
    }

    /**
     * Verify delete_data_for_all_users_in_context clears all logs and attempt states while preserving quiz settings.
     */
    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;

        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');

        $data = $this->create_supervised_attempt($course, $student, $teacher);
        $settings = settings_manager::get_effective_settings((int) $data['quiz']->id);

        incident_manager::sync_attempt($data['attemptobj'], $settings, 'tab-1', 'devtools', 0, 1700001000);
        $this->assertEquals(1, $DB->count_records(settings_manager::TABLE_LOG, ['quizid' => $data['quiz']->id]));

        provider::delete_data_for_all_users_in_context($data['context']);

        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_LOG, ['quizid' => $data['quiz']->id]));
        $this->assertEquals(0, $DB->count_records(settings_manager::TABLE_STATE, ['quizid' => $data['quiz']->id]));
        $this->assertTrue($DB->record_exists(settings_manager::TABLE_SETTINGS, ['quizid' => $data['quiz']->id]));
    }
}
