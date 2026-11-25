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

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_quiz\quiz_attempt;
use moodle_exception;
use quizaccess_examguardian\incident_manager;
use quizaccess_examguardian\settings_manager;

/**
 * External API endpoint to authoritatively finish an attempt when logging is disabled and auto-close triggers.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class finish_attempt extends external_api {

    /**
     * Define input parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'Quiz attempt ID'),
        ]);
    }

    /**
     * Finish the student's attempt without writing any ExamGuardian incident records.
     *
     * @param int $attemptid
     * @return array<string, mixed>
     */
    public static function execute(int $attemptid): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'attemptid' => $attemptid,
        ]);

        $attemptobj = quiz_attempt::create($params['attemptid']);
        $context = $attemptobj->get_context();
        self::validate_context($context);

        if ((int) $attemptobj->get_userid() !== (int) $USER->id) {
            throw new moodle_exception('notyourattempt', 'quiz');
        }

        if ($attemptobj->is_preview()) {
            return [
                'finished' => false,
                'reviewurl' => '',
            ];
        }

        $settings = settings_manager::get_effective_settings((int) $attemptobj->get_quizid());

        return incident_manager::finish_attempt_without_logging($attemptobj, $settings);
    }

    /**
     * Define return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'finished' => new external_value(PARAM_BOOL, 'Whether attempt was finished'),
            'reviewurl' => new external_value(PARAM_URL, 'URL to attempt review page', VALUE_DEFAULT, ''),
        ]);
    }
}
