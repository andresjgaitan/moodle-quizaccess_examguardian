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
 * External API endpoint allowing a student to attach a brief justification to their own logged incident.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submit_justification extends external_api {
    /**
     * Define input parameters for the submit_justification external function.
     *
     * @return external_function_parameters Parameter definition.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'logid' => new external_value(PARAM_INT, 'Incident log ID'),
            'justification' => new external_value(PARAM_RAW, 'Brief student justification as plain text (max 300 chars)'),
        ]);
    }

    /**
     * Save student justification after validating attempt capability, ownership, and immutability rules.
     *
     * Avoids existence oracles by throwing uniform nopermissions errors when the log does not exist
     * or is not owned by the current user (SEC-08).
     *
     * @param int $logid Incident log ID.
     * @param string $justification Brief plain-text explanation (truncated to 300 chars).
     * @return array<string, mixed> Result payload with ok flag, logid, and savedlength.
     * @throws moodle_exception If the log is not accessible, not owned by the student, or already locked.
     * @throws \required_capability_exception If the user lacks mod/quiz:attempt.
     * @throws \dml_exception If a database read or update fails.
     */
    public static function execute(int $logid, string $justification): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'logid' => $logid,
            'justification' => $justification,
        ]);

        $log = $DB->get_record(settings_manager::TABLE_LOG, ['id' => $params['logid']]);
        if (!$log || (int) $log->userid !== (int) $USER->id) {
            throw new moodle_exception('nopermissions', 'error', '', 'submit justification');
        }

        $cm = get_coursemodule_from_instance('quiz', (int) $log->quizid, 0, false, IGNORE_MISSING);
        if (!$cm) {
            throw new moodle_exception('nopermissions', 'error', '', 'submit justification');
        }

        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/quiz:attempt', $context);

        $updated = incident_manager::submit_justification((int) $log->id, (int) $USER->id, $params['justification']);

        return [
            'ok' => true,
            'logid' => (int) $updated->id,
            'savedlength' => \core_text::strlen((string) ($updated->justification ?? '')),
        ];
    }

    /**
     * Define return structure for the submit_justification external function.
     *
     * @return external_single_structure Return schema definition.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Whether justification was saved'),
            'logid' => new external_value(PARAM_INT, 'Updated log ID'),
            'savedlength' => new external_value(PARAM_INT, 'Stored character length'),
        ]);
    }
}
