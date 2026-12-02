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

namespace quizaccess_examguardian\privacy;

use context;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use quizaccess_examguardian\incident_manager;
use quizaccess_examguardian\settings_manager;

/**
 * Privacy Subsystem implementation for quizaccess_examguardian.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {

    /**
     * Declare all personal data tables, fields, and subsystem links stored or used by ExamGuardian.
     *
     * @param collection $collection Initial metadata collection.
     * @return collection Populated metadata collection.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            settings_manager::TABLE_SETTINGS,
            [
                'quizid' => 'privacy:metadata:quizaccess_examguardian:quizid',
                'usermodified' => 'privacy:metadata:quizaccess_examguardian:usermodified',
                'timemodified' => 'privacy:metadata:quizaccess_examguardian:timemodified',
            ],
            'privacy:metadata:quizaccess_examguardian'
        );

        $collection->add_database_table(
            settings_manager::TABLE_STATE,
            [
                'quizid' => 'privacy:metadata:quizaccess_examguardian_att:quizid',
                'attemptid' => 'privacy:metadata:quizaccess_examguardian_att:attemptid',
                'userid' => 'privacy:metadata:quizaccess_examguardian_att:userid',
                'sessiontoken' => 'privacy:metadata:quizaccess_examguardian_att:sessiontoken',
                'lastheartbeat' => 'privacy:metadata:quizaccess_examguardian_att:lastheartbeat',
                'lasteventtime' => 'privacy:metadata:quizaccess_examguardian_att:lasteventtime',
                'autoclosed' => 'privacy:metadata:quizaccess_examguardian_att:autoclosed',
                'teachernotified' => 'privacy:metadata:quizaccess_examguardian_att:teachernotified',
                'timecreated' => 'privacy:metadata:quizaccess_examguardian_att:timecreated',
                'timemodified' => 'privacy:metadata:quizaccess_examguardian_att:timemodified',
            ],
            'privacy:metadata:quizaccess_examguardian_att'
        );

        $collection->add_database_table(
            settings_manager::TABLE_LOG,
            [
                'quizid' => 'privacy:metadata:quizaccess_examguardian_log:quizid',
                'attemptid' => 'privacy:metadata:quizaccess_examguardian_log:attemptid',
                'userid' => 'privacy:metadata:quizaccess_examguardian_log:userid',
                'eventtype' => 'privacy:metadata:quizaccess_examguardian_log:eventtype',
                'severity' => 'privacy:metadata:quizaccess_examguardian_log:severity',
                'status' => 'privacy:metadata:quizaccess_examguardian_log:status',
                'duration' => 'privacy:metadata:quizaccess_examguardian_log:duration',
                'justification' => 'privacy:metadata:quizaccess_examguardian_log:justification',
                'cancelledby' => 'privacy:metadata:quizaccess_examguardian_log:cancelledby',
                'timecancelled' => 'privacy:metadata:quizaccess_examguardian_log:timecancelled',
                'timecreated' => 'privacy:metadata:quizaccess_examguardian_log:timecreated',
            ],
            'privacy:metadata:quizaccess_examguardian_log'
        );

        $collection->add_subsystem_link(
            'core_message',
            [],
            'privacy:metadata:core_message'
        );

        return $collection;
    }

    /**
     * Get the list of module contexts containing personal data for a given user
     * (as student, reviewing teacher, or quiz settings editor).
     *
     * @param int $userid User ID to search for.
     * @return contextlist Context list containing user data.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        $params = [
            'modname' => 'quiz',
            'contextlevel' => CONTEXT_MODULE,
            'userid1' => $userid,
            'userid2' => $userid,
        ];

        // Contexts from incident logs (student or teacher who cancelled an incident).
        $sql = "SELECT DISTINCT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {" . settings_manager::TABLE_LOG . "} l ON l.quizid = cm.instance
                 WHERE l.userid = :userid1 OR l.cancelledby = :userid2";
        $contextlist->add_from_sql($sql, $params);

        // Contexts from attempt supervision state.
        $sql = "SELECT DISTINCT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {" . settings_manager::TABLE_STATE . "} st ON st.quizid = cm.instance
                 WHERE st.userid = :userid";
        $contextlist->add_from_sql($sql, [
            'modname' => 'quiz',
            'contextlevel' => CONTEXT_MODULE,
            'userid' => $userid,
        ]);

        // Contexts from quiz settings usermodified.
        $sql = "SELECT DISTINCT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {" . settings_manager::TABLE_SETTINGS . "} s ON s.quizid = cm.instance
                 WHERE s.usermodified = :userid";
        $contextlist->add_from_sql($sql, [
            'modname' => 'quiz',
            'contextlevel' => CONTEXT_MODULE,
            'userid' => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Get the list of users who have data within a specific module context.
     *
     * @param userlist $userlist Target userlist to populate.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }

        $params = [
            'cmid' => $context->instanceid,
            'modname' => 'quiz',
        ];

        $sql = "SELECT l.userid
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {" . settings_manager::TABLE_LOG . "} l ON l.quizid = cm.instance
                 WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT l.cancelledby
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {" . settings_manager::TABLE_LOG . "} l ON l.quizid = cm.instance
                 WHERE cm.id = :cmid AND l.cancelledby > 0";
        $userlist->add_from_sql('cancelledby', $sql, $params);

        $sql = "SELECT st.userid
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {" . settings_manager::TABLE_STATE . "} st ON st.quizid = cm.instance
                 WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT s.usermodified
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {" . settings_manager::TABLE_SETTINGS . "} s ON s.quizid = cm.instance
                 WHERE cm.id = :cmid AND s.usermodified > 0";
        $userlist->add_from_sql('usermodified', $sql, $params);
    }

    /**
     * Export all personal data for the user in the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts for export.
     * @return void
     * @throws \dml_exception If database read fails.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        if (empty($contextlist->count())) {
            return;
        }

        $userid = (int) $contextlist->get_user()->id;
        $pluginname = get_string('pluginname', 'quizaccess_examguardian');

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_MODULE) {
                continue;
            }

            $quizid = self::get_quizid_from_context($context);
            if ($quizid <= 0) {
                continue;
            }

            self::export_student_attempts($context, $quizid, $userid, $pluginname);
            self::export_teacher_metadata($context, $quizid, $userid, $pluginname);
        }
    }

    /**
     * Delete all personal data for all users in the specified context.
     *
     * @param context $context Target context.
     * @return void
     * @throws \dml_exception If database deletion fails.
     */
    public static function delete_data_for_all_users_in_context(context $context): void {
        global $DB;

        if ($context->contextlevel !== CONTEXT_MODULE) {
            return;
        }

        $quizid = self::get_quizid_from_context($context);
        if ($quizid <= 0) {
            return;
        }

        $DB->delete_records(settings_manager::TABLE_LOG, ['quizid' => $quizid]);
        $DB->delete_records(settings_manager::TABLE_STATE, ['quizid' => $quizid]);
        $DB->set_field(settings_manager::TABLE_SETTINGS, 'usermodified', 0, ['quizid' => $quizid]);
    }

    /**
     * Delete all personal data for a single user in the approved contexts.
     *
     * Student records (userid) are deleted completely; teacher references (cancelledby, usermodified)
     * are anonymised to 0 so student audit records remain intact.
     *
     * @param approved_contextlist $contextlist Approved contexts for deletion.
     * @return void
     * @throws \dml_exception If database deletion or anonymisation fails.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $userid = (int) $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_MODULE) {
                continue;
            }

            $quizid = self::get_quizid_from_context($context);
            if ($quizid <= 0) {
                continue;
            }

            // Delete student's own logs and attempt state.
            $DB->delete_records(settings_manager::TABLE_LOG, [
                'quizid' => $quizid,
                'userid' => $userid,
            ]);
            $DB->delete_records(settings_manager::TABLE_STATE, [
                'quizid' => $quizid,
                'userid' => $userid,
            ]);

            // Anonymise teacher references without destroying student records.
            $DB->set_field(settings_manager::TABLE_LOG, 'cancelledby', 0, [
                'quizid' => $quizid,
                'cancelledby' => $userid,
            ]);
            $DB->set_field(settings_manager::TABLE_SETTINGS, 'usermodified', 0, [
                'quizid' => $quizid,
                'usermodified' => $userid,
            ]);
        }
    }

    /**
     * Delete multiple users' personal data within a single context.
     *
     * @param approved_userlist $userlist Approved users in context for deletion.
     * @return void
     * @throws \dml_exception If database deletion or anonymisation fails.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_MODULE) {
            return;
        }

        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }

        $quizid = self::get_quizid_from_context($context);
        if ($quizid <= 0) {
            return;
        }

        [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params = array_merge(['quizid' => $quizid], $inparams);

        // Delete student rows.
        $DB->delete_records_select(
            settings_manager::TABLE_LOG,
            "quizid = :quizid AND userid {$insql}",
            $params
        );
        $DB->delete_records_select(
            settings_manager::TABLE_STATE,
            "quizid = :quizid AND userid {$insql}",
            $params
        );

        // Anonymise teacher references to 0.
        $DB->set_field_select(
            settings_manager::TABLE_LOG,
            'cancelledby',
            0,
            "quizid = :quizid AND cancelledby {$insql}",
            $params
        );
        $DB->set_field_select(
            settings_manager::TABLE_SETTINGS,
            'usermodified',
            0,
            "quizid = :quizid AND usermodified {$insql}",
            $params
        );
    }

    /**
     * Export a student's own attempt supervision states and incident logs for one quiz context.
     *
     * @param context $context Quiz module context.
     * @param int $quizid Quiz instance ID.
     * @param int $userid Student user ID.
     * @param string $pluginname Localised plugin subcontext root label.
     * @return void
     * @throws \dml_exception If database query fails.
     */
    private static function export_student_attempts(
        context $context,
        int $quizid,
        int $userid,
        string $pluginname
    ): void {
        global $DB;

        $states = $DB->get_records(settings_manager::TABLE_STATE, [
            'quizid' => $quizid,
            'userid' => $userid,
        ], 'attemptid ASC');

        $logs = $DB->get_records(settings_manager::TABLE_LOG, [
            'quizid' => $quizid,
            'userid' => $userid,
        ], 'attemptid ASC, timecreated ASC, id ASC');

        $attemptids = [];
        $statesbyattempt = [];
        foreach ($states as $st) {
            $attid = (int) $st->attemptid;
            $attemptids[$attid] = true;
            $statesbyattempt[$attid] = $st;
        }

        $logsbyattempt = [];
        foreach ($logs as $log) {
            $attid = (int) $log->attemptid;
            $attemptids[$attid] = true;
            $logsbyattempt[$attid][] = (object) [
                'eventtype' => $log->eventtype,
                'event' => incident_manager::get_event_label($log->eventtype),
                'severity' => $log->severity,
                'status' => incident_manager::get_status_label($log->status),
                'duration_seconds' => $log->duration !== null ? (int) $log->duration : null,
                'justification' => $log->justification ?? '',
                'cancelled' => transform::yesno($log->status === incident_manager::STATUS_CANCELLED),
                'timecancelled' => !empty($log->timecancelled) ? transform::datetime((int) $log->timecancelled) : '',
                'timecreated' => transform::datetime((int) $log->timecreated),
            ];
        }

        foreach (array_keys($attemptids) as $attemptid) {
            $exportdata = (object) [
                'attemptid' => $attemptid,
                'incidents' => $logsbyattempt[$attemptid] ?? [],
            ];

            if (isset($statesbyattempt[$attemptid])) {
                $st = $statesbyattempt[$attemptid];
                $exportdata->supervisionstate = (object) [
                    'lastheartbeat' => !empty($st->lastheartbeat) ? transform::datetime((int) $st->lastheartbeat) : '',
                    'lasteventtime' => !empty($st->lasteventtime) ? transform::datetime((int) $st->lasteventtime) : '',
                    'autoclosed' => transform::yesno(!empty($st->autoclosed)),
                    'teachernotified' => transform::yesno(!empty($st->teachernotified)),
                    'timecreated' => transform::datetime((int) $st->timecreated),
                    'timemodified' => transform::datetime((int) $st->timemodified),
                ];
            }

            writer::with_context($context)->export_data(
                [$pluginname, 'attempt-' . $attemptid],
                $exportdata
            );
        }
    }

    /**
     * Export minimal teacher activity metadata (quiz settings edits and incident cancellation timestamps)
     * strictly without disclosing any third-party student data (GDPR Art. 15.4).
     *
     * @param context $context Quiz module context.
     * @param int $quizid Quiz instance ID.
     * @param int $userid Teacher user ID.
     * @param string $pluginname Localised plugin subcontext root label.
     * @return void
     * @throws \dml_exception If database query fails.
     */
    private static function export_teacher_metadata(
        context $context,
        int $quizid,
        int $userid,
        string $pluginname
    ): void {
        global $DB;

        $settings = $DB->get_record(settings_manager::TABLE_SETTINGS, [
            'quizid' => $quizid,
            'usermodified' => $userid,
        ]);
        if ($settings) {
            writer::with_context($context)->export_data(
                [$pluginname, 'settings'],
                (object) [
                    'enabled' => transform::yesno(!empty($settings->enabled)),
                    'profilemode' => $settings->profilemode,
                    'timemodified' => !empty($settings->timemodified)
                        ? transform::datetime((int) $settings->timemodified)
                        : '',
                ]
            );
        }

        // Export only timestamps of incidents cancelled by this teacher — never expose student identifiers or notes.
        $cancellations = $DB->get_records(
            settings_manager::TABLE_LOG,
            ['quizid' => $quizid, 'cancelledby' => $userid],
            'timecancelled ASC, id ASC',
            'id, timecancelled'
        );
        if (!empty($cancellations)) {
            $timestamps = [];
            foreach ($cancellations as $row) {
                $timestamps[] = !empty($row->timecancelled) ? transform::datetime((int) $row->timecancelled) : '';
            }
            writer::with_context($context)->export_data(
                [$pluginname, 'cancelled-actions'],
                (object) [
                    'cancelledcount' => count($timestamps),
                    'timecancelledlist' => $timestamps,
                ]
            );
        }
    }

    /**
     * Resolve quiz instance ID from a module context.
     *
     * @param context $context Quiz module context.
     * @return int Quiz instance ID or 0 if not found.
     * @throws \dml_exception If database query fails.
     */
    private static function get_quizid_from_context(context $context): int {
        global $DB;

        $sql = "SELECT cm.instance
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module
                 WHERE cm.id = :cmid AND m.name = :modname";
        $quizid = $DB->get_field_sql($sql, [
            'cmid' => $context->instanceid,
            'modname' => 'quiz',
        ]);

        return $quizid ? (int) $quizid : 0;
    }
}
