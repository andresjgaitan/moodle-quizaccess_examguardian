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
final class backup_restore_test extends advanced_testcase {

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

        $newcm = \core_courseformat\formatactions::cm($course)->duplicate($quiz->cmid);
        $this->assertNotNull($newcm);
        $this->assertNotEquals($quiz->id, $newcm->instance);

        $restored = settings_manager::get_quiz_settings((int) $newcm->instance);
        $this->assertNotNull($restored);
        $this->assertEquals(1, (int) $restored->enabled);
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
}
