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

require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

use Behat\Gherkin\Node\TableNode;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use quizaccess_examguardian\incident_manager;
use quizaccess_examguardian\settings_manager;

/**
 * Custom Behat step definitions for quizaccess_examguardian.
 *
 * @package    quizaccess_examguardian
 * @category   test
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_quizaccess_examguardian extends behat_base {

    /**
     * Configure ExamGuardian settings directly for a named quiz activity.
     *
     * @Given /^examguardian is configured on quiz "(?P<quizname>(?:[^"]|\\")*)" with:$/
     * @param string $quizname Quiz activity name.
     * @param TableNode $data Field/value rows (without examguardian_ prefix).
     * @return void
     * @throws dml_exception If the quiz does not exist.
     */
    public function examguardian_is_configured_on_quiz_with(string $quizname, TableNode $data): void {
        global $DB;

        $quiz = $DB->get_record('quiz', ['name' => $quizname], '*', MUST_EXIST);
        $save = (object) [
            'id' => (int) $quiz->id,
            'examguardian_enabled' => 1,
        ];
        foreach ($data->getRowsHash() as $key => $value) {
            $prefixed = str_starts_with($key, 'examguardian_') ? $key : 'examguardian_' . $key;
            $save->$prefixed = $value;
        }
        settings_manager::save_quiz_settings($save);
    }

    /**
     * Record a supervised incident on a new student attempt for teacher dashboard Behat tests.
     *
     * @Given /^examguardian has a recorded incident for user "(?P<username>(?:[^"]|\\")*)" on quiz "(?P<quizname>(?:[^"]|\\")*)" with event "(?P<eventtype>(?:[^"]|\\")*)"$/
     * @param string $username Student username.
     * @param string $quizname Quiz activity name.
     * @param string $eventtype Whitelisted ExamGuardian event type code.
     * @return void
     * @throws dml_exception If user or quiz is not found.
     * @throws moodle_exception If incident sync fails.
     */
    public function examguardian_has_a_recorded_incident(string $username, string $quizname, string $eventtype): void {
        global $DB;

        $user = $DB->get_record('user', ['username' => $username], '*', MUST_EXIST);
        $quiz = $DB->get_record('quiz', ['name' => $quizname], '*', MUST_EXIST);
        $settings = settings_manager::get_effective_settings((int) $quiz->id);

        $quizobj = quiz_settings::create((int) $quiz->id, (int) $user->id);
        $attempt = quiz_prepare_and_start_new_attempt($quizobj, 1, null, false, [], [], (int) $user->id, time());
        $attemptobj = quiz_attempt::create((int) $attempt->id);

        incident_manager::sync_attempt($attemptobj, $settings, 'behat-tab-' . $user->id, $eventtype, 8, time(), true);
    }
}
