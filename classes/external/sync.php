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
 * Unified External API endpoint for heartbeat, single-session verification, incident logging, and auto-close.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync extends external_api {
    /**
     * Define input parameters for the sync external function.
     *
     * @return external_function_parameters Parameter definition.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'Quiz attempt ID'),
            'tabtoken' => new external_value(PARAM_ALPHANUMEXT, 'Per-tab browser session token'),
            'eventtype' => new external_value(PARAM_ALPHANUMEXT, 'Optional whitelisted event type code', VALUE_DEFAULT, ''),
            'duration' => new external_value(PARAM_INT, 'Optional duration in seconds', VALUE_DEFAULT, 0),
            'isinit' => new external_value(PARAM_BOOL, 'True on initial page load to claim session cleanly', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Execute attempt sync / heartbeat / event registration.
     *
     * Enforces strict anti-IDOR ownership, explicit mod/quiz:attempt capability (except previews),
     * and uniform nopermissions errors to avoid attempt ID existence oracles (SEC-08).
     *
     * @param int $attemptid Quiz attempt ID.
     * @param string $tabtoken Per-tab browser session token.
     * @param string $eventtype Optional whitelisted event code.
     * @param int $duration Optional duration away/inactive in seconds.
     * @param bool $isinit True on initial page load to claim session ownership cleanly.
     * @return array<string, mixed> Sync state payload returned to the client monitor.
     * @throws moodle_exception If the attempt is missing, not owned by user, or parameters are invalid.
     * @throws \required_capability_exception If the student lacks mod/quiz:attempt.
     * @throws \dml_exception If a database read or write fails.
     */
    public static function execute(
        int $attemptid,
        string $tabtoken,
        string $eventtype = '',
        int $duration = 0,
        bool $isinit = false
    ): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'attemptid' => $attemptid,
            'tabtoken' => $tabtoken,
            'eventtype' => $eventtype,
            'duration' => $duration,
            'isinit' => $isinit,
        ]);

        try {
            $attemptobj = quiz_attempt::create($params['attemptid']);
        } catch (\Throwable $e) {
            throw new moodle_exception('nopermissions', 'error', '', 'sync attempt');
        }

        $context = $attemptobj->get_context();
        self::validate_context($context);

        // Strict anti-IDOR check: only the owner of the attempt may sync it.
        if ((int) $attemptobj->get_userid() !== (int) $USER->id) {
            throw new moodle_exception('nopermissions', 'error', '', 'sync attempt');
        }

        // Teacher preview attempts are never restricted or logged.
        if ($attemptobj->is_preview()) {
            return self::neutral_response();
        }

        require_capability('mod/quiz:attempt', $context);

        $settings = settings_manager::get_effective_settings((int) $attemptobj->get_quizid());

        // If attempt is already finished (e.g. closed by timer or previous race request), inform client cleanly.
        if ($attemptobj->get_state() !== quiz_attempt::IN_PROGRESS) {
            $logging = !empty($settings->logincidents);
            return [
                'ok' => true,
                'logging' => $logging,
                'logid' => 0,
                'status' => '',
                'activecount' => $logging ? incident_manager::get_active_violation_count((int) $attemptobj->get_attemptid()) : 0,
                'maxwarnings' => (int) $settings->maxwarnings,
                'remaining' => 0,
                'graceused' => $logging ? incident_manager::has_used_initial_grace((int) $attemptobj->get_attemptid()) : false,
                'duplicatesession' => false,
                'finished' => true,
                'reviewurl' => $attemptobj->review_url()->out(false),
            ];
        }

        // If rule was disabled after attempt started, respond neutrally with zero writes.
        if (empty($settings->enabled)) {
            return self::neutral_response();
        }

        $cleanevent = $params['eventtype'] !== '' ? $params['eventtype'] : null;
        // Heartbeat gaps are measured on the server and never reported by the browser.
        if ($cleanevent === 'heartbeat_lost') {
            throw new moodle_exception('invalidparameter', 'debug');
        }
        $cleanduration = $params['duration'] > 0 ? $params['duration'] : null;

        return incident_manager::sync_attempt(
            $attemptobj,
            $settings,
            $params['tabtoken'],
            $cleanevent,
            $cleanduration,
            null,
            (bool) $params['isinit']
        );
    }

    /**
     * Define return structure for the sync external function.
     *
     * @return external_single_structure Return schema definition.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Whether sync succeeded'),
            'logging' => new external_value(PARAM_BOOL, 'Whether DB incident logging is enabled'),
            'logid' => new external_value(PARAM_INT, 'Inserted incident log ID, or 0'),
            'status' => new external_value(PARAM_ALPHA, 'Recorded status (active, grace, info, technical, or empty)'),
            'activecount' => new external_value(PARAM_INT, 'Current active countable violation count'),
            'maxwarnings' => new external_value(PARAM_INT, 'Configured violation limit (0 = no automatic limit)'),
            'remaining' => new external_value(PARAM_INT, 'Remaining opportunities (-1 if no limit)'),
            'graceused' => new external_value(PARAM_BOOL, 'Whether initial educational grace has been consumed'),
            'duplicatesession' => new external_value(PARAM_BOOL, 'Whether duplicate concurrent session was detected'),
            'finished' => new external_value(PARAM_BOOL, 'Whether the attempt has been finished on server'),
            'reviewurl' => new external_value(PARAM_URL, 'Review URL if attempt is finished', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Build a neutral non-persisting sync payload for previews or disabled rules.
     *
     * @return array<string, mixed> Neutral sync response.
     */
    private static function neutral_response(): array {
        return [
            'ok' => true,
            'logging' => false,
            'logid' => 0,
            'status' => '',
            'activecount' => 0,
            'maxwarnings' => 0,
            'remaining' => -1,
            'graceused' => false,
            'duplicatesession' => false,
            'finished' => false,
            'reviewurl' => '',
        ];
    }
}
