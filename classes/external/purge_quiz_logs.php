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

namespace quizaccess_examguardian\external;

use context_module;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use moodle_exception;
use quizaccess_examguardian\incident_manager;

/**
 * External API endpoint to delete all stored ExamGuardian incident data for a quiz.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class purge_quiz_logs extends external_api {

    /**
     * Define input parameters for the purge_quiz_logs external function.
     *
     * @return external_function_parameters Parameter definition.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Quiz course module ID'),
        ]);
    }

    /**
     * Purge all incident logs and attempt states for the given quiz.
     *
     * Requires the dedicated quizaccess/examguardian:purgelogs capability, and additionally
     * requires moodle/site:accessallgroups when the quiz uses Separate Groups (SEC-01).
     *
     * @param int $cmid Quiz course module ID.
     * @return array<string, mixed> Purge summary with ok flag and deletedcount.
     * @throws moodle_exception If the quiz does not exist or Separate Groups restricts global purge.
     * @throws \required_capability_exception If the user lacks quizaccess/examguardian:purgelogs.
     * @throws \dml_exception If database deletion fails.
     */
    public static function execute(int $cmid): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
        ]);

        $cm = get_coursemodule_from_id('quiz', $params['cmid'], 0, false, IGNORE_MISSING);
        if (!$cm) {
            throw new moodle_exception('nopermissions', 'error', '', 'purge quiz logs');
        }
        $course = $DB->get_record('course', ['id' => (int) $cm->course]);
        if (!$course) {
            throw new moodle_exception('nopermissions', 'error', '', 'purge quiz logs');
        }

        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('quizaccess/examguardian:purgelogs', $context);

        $groupmode = groups_get_activity_groupmode($cm, $course);
        if ($groupmode == SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups', $context)) {
            throw new moodle_exception('nopermissions', 'error', '', 'purge quiz logs');
        }

        $deleted = incident_manager::purge_quiz_logs((int) $cm->instance, (int) $USER->id);

        return [
            'ok' => true,
            'deletedcount' => $deleted,
        ];
    }

    /**
     * Define return structure for the purge_quiz_logs external function.
     *
     * @return external_single_structure Return schema definition.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Whether purge succeeded'),
            'deletedcount' => new external_value(PARAM_INT, 'Number of deleted incident rows'),
        ]);
    }
}
