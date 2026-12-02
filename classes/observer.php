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

use core\event\course_reset_ended;
use mod_quiz\event\attempt_deleted;

/**
 * Event observer for quizaccess_examguardian.
 *
 * Ensures automatic cascade cleanup of ExamGuardian records when quiz attempts are deleted
 * or when a course is reset with quiz attempt deletion enabled.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {

    /**
     * Clean up incident logs and attempt supervision state when a quiz attempt is deleted.
     *
     * @param attempt_deleted $event Quiz attempt deleted event.
     * @return void
     * @throws \dml_exception If database deletion fails.
     */
    public static function attempt_deleted(attempt_deleted $event): void {
        $attemptid = (int) $event->objectid;
        if ($attemptid > 0) {
            incident_manager::delete_attempt_data($attemptid);
        }
    }

    /**
     * Clean up incident logs and attempt supervision states when a course reset removes quiz attempts.
     *
     * Moodle's quiz_reset_userdata() deletes attempts via direct SQL without firing attempt_deleted,
     * so subscribing to course_reset_ended prevents previous cohorts' incidents from leaking into new runs.
     * Per-quiz ExamGuardian configuration rows are preserved.
     *
     * @param course_reset_ended $event Course reset completed event.
     * @return void
     * @throws \dml_exception If database deletion fails.
     */
    public static function course_reset_ended(course_reset_ended $event): void {
        global $DB;

        $resetoptions = $event->other['reset_options'] ?? [];
        if (empty($resetoptions['reset_quiz_attempts'])) {
            return;
        }

        $courseid = (int) $event->courseid;
        if ($courseid <= 0) {
            return;
        }

        $quizids = $DB->get_fieldset_select('quiz', 'id', 'course = :courseid', ['courseid' => $courseid]);
        if (empty($quizids)) {
            return;
        }

        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records_list(settings_manager::TABLE_LOG, 'quizid', $quizids);
        $DB->delete_records_list(settings_manager::TABLE_STATE, 'quizid', $quizids);
        $transaction->allow_commit();
    }
}
