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
use quizaccess_examguardian\settings_manager;

/**
 * External API endpoint allowing a teacher to cancel/discount an incident without deleting the record.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cancel_incident extends external_api {

    /**
     * Define input parameters for the cancel_incident external function.
     *
     * @return external_function_parameters Parameter definition.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'logid' => new external_value(PARAM_INT, 'Incident log ID to cancel'),
        ]);
    }

    /**
     * Cancel an active violation after verifying manageincidents capability and Separate Groups isolation.
     *
     * Avoids existence oracles by throwing uniform nopermissions errors when the log does not exist
     * or belongs to a student outside the teacher's allowed groups.
     *
     * @param int $logid Incident log ID to cancel.
     * @return array<string, mixed> Cancellation result payload including refreshed violation count.
     * @throws moodle_exception If the log is not accessible, not permitted by group mode, or invalid.
     * @throws \required_capability_exception If the user lacks quizaccess/examguardian:manageincidents.
     * @throws \dml_exception If a database query or update fails.
     */
    public static function execute(int $logid): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'logid' => $logid,
        ]);

        $log = $DB->get_record(settings_manager::TABLE_LOG, ['id' => $params['logid']]);
        if (!$log) {
            throw new moodle_exception('nopermissions', 'error', '', 'cancel incident');
        }

        $cm = get_coursemodule_from_instance('quiz', (int) $log->quizid, 0, false, IGNORE_MISSING);
        if (!$cm) {
            throw new moodle_exception('nopermissions', 'error', '', 'cancel incident');
        }

        $course = $DB->get_record('course', ['id' => (int) $cm->course]);
        if (!$course) {
            throw new moodle_exception('nopermissions', 'error', '', 'cancel incident');
        }

        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('quizaccess/examguardian:manageincidents', $context);

        if (!incident_manager::can_teacher_access_student($course, $cm, $context, (int) $USER->id, (int) $log->userid)) {
            throw new moodle_exception('nopermissions', 'error', '', 'cancel incident');
        }

        $result = incident_manager::cancel_incident((int) $log->id, (int) $USER->id);
        $settings = settings_manager::get_effective_settings((int) $log->quizid);
        $level = incident_manager::compute_traffic_light((int) $result['activecount'], (int) $settings->maxwarnings);

        return [
            'ok' => true,
            'logid' => $result['logid'],
            'attemptid' => $result['attemptid'],
            'status' => $result['status'],
            'statuslabel' => incident_manager::get_status_label($result['status']),
            'activecount' => $result['activecount'],
            'maxwarnings' => (int) $settings->maxwarnings,
            'level' => $level,
            'cancelledby' => fullname($USER),
            'timecancelledformatted' => userdate(
                (int) $result['timecancelled'],
                get_string('strftimedatetimeshort', 'langconfig')
            ),
        ];
    }

    /**
     * Define return structure for the cancel_incident external function.
     *
     * @return external_single_structure Return schema definition.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Whether cancellation succeeded'),
            'logid' => new external_value(PARAM_INT, 'Cancelled incident log ID'),
            'attemptid' => new external_value(PARAM_INT, 'Associated attempt ID'),
            'status' => new external_value(PARAM_ALPHA, 'Updated incident status'),
            'statuslabel' => new external_value(PARAM_TEXT, 'Translated status label'),
            'activecount' => new external_value(PARAM_INT, 'Updated active violation count for attempt'),
            'maxwarnings' => new external_value(PARAM_INT, 'Configured violation limit'),
            'level' => new external_value(PARAM_ALPHA, 'Updated traffic light level (danger, warning, info)'),
            'cancelledby' => new external_value(PARAM_TEXT, 'Teacher full name'),
            'timecancelledformatted' => new external_value(PARAM_TEXT, 'Formatted cancellation timestamp'),
        ]);
    }
}
