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
 * in bounded batches aligned with attempt finish time while strictly preserving
 * active in-progress attempts and quizzes configured with retentiondays = 0.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup_incidents_task extends scheduled_task {

    /** @var int Maximum number of rows deleted per batch. */
    public const BATCH_SIZE = 5000;

    /** @var int Fallback retention period in days when not explicitly configured. */
    public const DEFAULT_RETENTION_DAYS = settings_manager::DEFAULT_RETENTION_DAYS;

    /**
     * Return localised task name shown in Scheduled tasks administration.
     *
     * @return string Localised scheduled task name.
     */
    public function get_name(): string {
        return get_string('task_cleanup_incidents', 'quizaccess_examguardian');
    }

    /**
     * Execute the scheduled retention cleanup and log summary counts via mtrace().
     *
     * @return void
     * @throws \dml_exception If a database query or deletion fails.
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
     * Delete expired incident logs and supervision states older than each quiz's configured retention period
     * (falling back to the global retention setting only for orphaned records without quiz settings),
     * strictly excluding quizzes with retentiondays = 0 and attempts still in progress.
     *
     * Expiration uses COALESCE(NULLIF(qa.timefinish, 0), ...) so log and state records expire together
     * from the attempt completion date (aligned with FUNDAE / statutory retention rules).
     * Cutoffs are computed in PHP per distinct retention period for full PostgreSQL/MySQL/MariaDB portability.
     *
     * @param int|null $now Optional reference Unix timestamp (defaults to time()).
     * @return array{logs: int, states: int} Counts of deleted incident logs and attempt state rows.
     * @throws \dml_exception If a database query or deletion fails.
     */
    public function cleanup_expired(?int $now = null): array {
        global $DB;

        $now = $now ?? time();
        $deletedlogs = 0;
        $deletedstates = 0;

        // 1. Clean up quizzes that have an explicit per-quiz retention period > 0 (retentiondays = 0 is skipped).
        $distinctdays = $DB->get_fieldset_select(
            settings_manager::TABLE_SETTINGS,
            'DISTINCT retentiondays',
            'retentiondays > 0'
        );

        $logsql = "SELECT l.id
                     FROM {" . settings_manager::TABLE_LOG . "} l
                     JOIN {" . settings_manager::TABLE_SETTINGS . "} cfg ON cfg.quizid = l.quizid
                LEFT JOIN {quiz_attempts} qa ON qa.id = l.attemptid
                    WHERE cfg.retentiondays = :retentiondays
                      AND COALESCE(NULLIF(qa.timefinish, 0), l.timecreated) < :cutoff
                      AND (qa.id IS NULL OR qa.state <> :inprogress)";

        $statesql = "SELECT s.id
                       FROM {" . settings_manager::TABLE_STATE . "} s
                       JOIN {" . settings_manager::TABLE_SETTINGS . "} cfg ON cfg.quizid = s.quizid
                  LEFT JOIN {quiz_attempts} qa ON qa.id = s.attemptid
                      WHERE cfg.retentiondays = :retentiondays
                        AND COALESCE(NULLIF(qa.timefinish, 0), s.timemodified) < :cutoff
                        AND (qa.id IS NULL OR qa.state <> :inprogress)";

        foreach ($distinctdays as $rawdays) {
            $days = (int) $rawdays;
            if ($days <= 0) {
                continue;
            }
            $params = [
                'retentiondays' => $days,
                'cutoff' => $now - ($days * DAYSECS),
                'inprogress' => quiz_attempt::IN_PROGRESS,
            ];
            $deletedlogs += $this->delete_in_batches(settings_manager::TABLE_LOG, $logsql, $params);
            $deletedstates += $this->delete_in_batches(settings_manager::TABLE_STATE, $statesql, $params);
        }

        // 2. Fallback for any orphaned records lacking a row in quizaccess_examguardian (uses global retentiondays).
        $globaldays = settings_manager::get_global_retention_days();
        if ($globaldays > 0) {
            $orphanparams = [
                'cutoff' => $now - ($globaldays * DAYSECS),
                'inprogress' => quiz_attempt::IN_PROGRESS,
            ];

            $orphanlogsql = "SELECT l.id
                               FROM {" . settings_manager::TABLE_LOG . "} l
                          LEFT JOIN {" . settings_manager::TABLE_SETTINGS . "} cfg ON cfg.quizid = l.quizid
                          LEFT JOIN {quiz_attempts} qa ON qa.id = l.attemptid
                              WHERE cfg.id IS NULL
                                AND COALESCE(NULLIF(qa.timefinish, 0), l.timecreated) < :cutoff
                                AND (qa.id IS NULL OR qa.state <> :inprogress)";

            $orphanstatesql = "SELECT s.id
                                 FROM {" . settings_manager::TABLE_STATE . "} s
                            LEFT JOIN {" . settings_manager::TABLE_SETTINGS . "} cfg ON cfg.quizid = s.quizid
                            LEFT JOIN {quiz_attempts} qa ON qa.id = s.attemptid
                                WHERE cfg.id IS NULL
                                  AND COALESCE(NULLIF(qa.timefinish, 0), s.timemodified) < :cutoff
                                  AND (qa.id IS NULL OR qa.state <> :inprogress)";

            $deletedlogs += $this->delete_in_batches(settings_manager::TABLE_LOG, $orphanlogsql, $orphanparams);
            $deletedstates += $this->delete_in_batches(settings_manager::TABLE_STATE, $orphanstatesql, $orphanparams);
        }

        return [
            'logs' => $deletedlogs,
            'states' => $deletedstates,
        ];
    }

    /**
     * Delete rows matching the given ID-selecting query in bounded batches.
     *
     * @param string $table Target DB table name.
     * @param string $sql SQL query returning a single column of primary key IDs.
     * @param array<string, mixed> $params Bound query parameters.
     * @return int Total number of deleted rows.
     * @throws \dml_exception If a database query or deletion fails.
     */
    private function delete_in_batches(string $table, string $sql, array $params): int {
        global $DB;

        $deleted = 0;
        while ($ids = $DB->get_fieldset_sql($sql, $params, 0, self::BATCH_SIZE)) {
            $DB->delete_records_list($table, 'id', $ids);
            $deleted += count($ids);
        }

        return $deleted;
    }
}
