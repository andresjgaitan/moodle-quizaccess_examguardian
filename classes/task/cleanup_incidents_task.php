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

namespace quizaccess_examguardian\task;

use core\task\scheduled_task;
use mod_quiz\quiz_attempt;
use quizaccess_examguardian\settings_manager;

/**
 * Scheduled GDPR data retention cleanup task for quizaccess_examguardian.
 *
 * Deletes expired incident logs and supervision state records from finished attempts
 * in bounded batches while strictly preserving active in-progress attempts.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup_incidents_task extends scheduled_task {

    /** @var int Maximum number of rows deleted per batch. */
    public const BATCH_SIZE = 5000;

    /** @var int Fallback retention period in days when not explicitly configured. */
    public const DEFAULT_RETENTION_DAYS = 180;

    /**
     * Return localised task name shown in Scheduled tasks administration.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_cleanup_incidents', 'quizaccess_examguardian');
    }

    /**
     * Execute the scheduled retention cleanup.
     *
     * @return void
     */
    public function execute(): void {
        $result = $this->cleanup_expired();
        mtrace(sprintf(
            'quizaccess_examguardian cleanup completed: deleted %d incident log(s) and %d attempt state(s).',
            $result['logs'],
            $result['states']
        ));
    }

    /**
     * Delete expired incident logs and supervision states older than the configured retention period,
     * strictly excluding attempts still in progress.
     *
     * @param int|null $now Optional reference Unix timestamp (defaults to time()).
     * @return array{logs: int, states: int}
     */
    public function cleanup_expired(?int $now = null): array {
        global $DB;

        $configured = get_config('quizaccess_examguardian', 'retentiondays');
        $retentiondays = ($configured === false || $configured === null || $configured === '')
            ? self::DEFAULT_RETENTION_DAYS
            : (int) $configured;

        if ($retentiondays <= 0) {
            return ['logs' => 0, 'states' => 0];
        }

        $now = $now ?? time();
        $cutoff = $now - ($retentiondays * DAYSECS);
        $params = [
            'cutoff' => $cutoff,
            'inprogress' => quiz_attempt::IN_PROGRESS,
        ];

        $deletedlogs = 0;
        $logsql = "SELECT l.id
                     FROM {" . settings_manager::TABLE_LOG . "} l
                LEFT JOIN {quiz_attempts} qa ON qa.id = l.attemptid
                    WHERE l.timecreated < :cutoff
                      AND (qa.id IS NULL OR qa.state <> :inprogress)";

        while ($ids = $DB->get_fieldset_sql($logsql, $params, 0, self::BATCH_SIZE)) {
            $DB->delete_records_list(settings_manager::TABLE_LOG, 'id', $ids);
            $deletedlogs += count($ids);
        }

        $deletedstates = 0;
        $statesql = "SELECT s.id
                       FROM {" . settings_manager::TABLE_STATE . "} s
                  LEFT JOIN {quiz_attempts} qa ON qa.id = s.attemptid
                      WHERE s.timemodified < :cutoff
                        AND (qa.id IS NULL OR qa.state <> :inprogress)";

        while ($ids = $DB->get_fieldset_sql($statesql, $params, 0, self::BATCH_SIZE)) {
            $DB->delete_records_list(settings_manager::TABLE_STATE, 'id', $ids);
            $deletedstates += count($ids);
        }

        return [
            'logs' => $deletedlogs,
            'states' => $deletedstates,
        ];
    }
}
