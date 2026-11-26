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

use core_text;
use mod_quiz\quiz_attempt;
use moodle_exception;
use stdClass;

/**
 * Core business logic for incident tracking, session integrity, cancellation, and authoritative auto-close.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class incident_manager {

    /** @var string Severity: minor preventive event (never counts towards limit). */
    public const SEVERITY_MINOR = 'minor';

    /** @var string Severity: major supervision event. */
    public const SEVERITY_MAJOR = 'major';

    /** @var string Severity: technical integrity alert (heartbeat/JS loss, never counts or expels). */
    public const SEVERITY_TECHNICAL = 'technical';

    /** @var string Status: active countable violation. */
    public const STATUS_ACTIVE = 'active';

    /** @var string Status: first major event covered by educational initial grace. */
    public const STATUS_GRACE = 'grace';

    /** @var string Status: cancelled/discounted by a teacher (retained in audit trail). */
    public const STATUS_CANCELLED = 'cancelled';

    /** @var string Status: informative log (minor events or deterrent mode). */
    public const STATUS_INFO = 'info';

    /** @var string Status: technical alert (heartbeat gap). */
    public const STATUS_TECHNICAL = 'technical';

    /** @var int Server-side debounce window in seconds for duplicate rapid events of same type. */
    public const DEBOUNCE_SECONDS = 2;

    /** @var int Hard cap of logged events per attempt to mitigate AJAX flooding/DoS. */
    public const MAX_EVENTS_PER_ATTEMPT = 200;

    /** @var int Maximum character length of student justification text. */
    public const MAX_JUSTIFICATION_LENGTH = 300;

    /** @var array<string, string> Strict whitelist of event types mapped to their canonical severity. */
    public const EVENT_SEVERITY_MAP = [
        'focus_loss' => self::SEVERITY_MAJOR,
        'fullscreen_exit' => self::SEVERITY_MAJOR,
        'copy_cut' => self::SEVERITY_MAJOR,
        'print' => self::SEVERITY_MAJOR,
        'printscreen' => self::SEVERITY_MAJOR,
        'devtools' => self::SEVERITY_MAJOR,
        'overlay' => self::SEVERITY_MAJOR,
        'automation_agent' => self::SEVERITY_MAJOR,
        'duplicate_session' => self::SEVERITY_MAJOR,
        'inactivity' => self::SEVERITY_MINOR,
        'right_click' => self::SEVERITY_MINOR,
        'selection' => self::SEVERITY_MINOR,
        'paste' => self::SEVERITY_MINOR,
        'heartbeat_lost' => self::SEVERITY_TECHNICAL,
    ];

    /**
     * Validate whether an event type code is in the strict whitelist.
     *
     * @param string $eventtype
     * @return bool
     */
    public static function is_valid_event_type(string $eventtype): bool {
        return array_key_exists($eventtype, self::EVENT_SEVERITY_MAP);
    }

    /**
     * Return severity for a valid event type.
     *
     * @param string $eventtype
     * @return string
     */
    public static function get_event_severity(string $eventtype): string {
        return self::EVENT_SEVERITY_MAP[$eventtype] ?? self::SEVERITY_MINOR;
    }

    /**
     * Get translated display name for an event type.
     *
     * @param string $eventtype
     * @return string
     */
    public static function get_event_label(string $eventtype): string {
        if (!self::is_valid_event_type($eventtype)) {
            return s($eventtype);
        }
        return get_string('event_' . $eventtype, 'quizaccess_examguardian');
    }

    /**
     * Get translated display label for an incident status.
     *
     * @param string $status
     * @return string
     */
    public static function get_status_label(string $status): string {
        $allowed = [
            self::STATUS_ACTIVE,
            self::STATUS_GRACE,
            self::STATUS_CANCELLED,
            self::STATUS_INFO,
            self::STATUS_TECHNICAL,
        ];
        if (!in_array($status, $allowed, true)) {
            return s($status);
        }
        return get_string('status_' . $status, 'quizaccess_examguardian');
    }

    /**
     * Count active (non-cancelled, non-grace, non-info) violations for a given attempt.
     *
     * @param int $attemptid
     * @return int
     */
    public static function get_active_violation_count(int $attemptid): int {
        global $DB;

        return (int) $DB->count_records(settings_manager::TABLE_LOG, [
            'attemptid' => $attemptid,
            'status' => self::STATUS_ACTIVE,
        ]);
    }

    /**
     * Determine whether educational initial grace has already been consumed on this attempt.
     *
     * @param int $attemptid
     * @return bool
     */
    public static function has_used_initial_grace(int $attemptid): bool {
        global $DB;

        $sql = "SELECT 1
                  FROM {" . settings_manager::TABLE_LOG . "}
                 WHERE attemptid = :attemptid
                   AND severity = :severity
                   AND status IN (:sgrace, :sactive, :scancelled)";
        return $DB->record_exists_sql($sql, [
            'attemptid' => $attemptid,
            'severity' => self::SEVERITY_MAJOR,
            'sgrace' => self::STATUS_GRACE,
            'sactive' => self::STATUS_ACTIVE,
            'scancelled' => self::STATUS_CANCELLED,
        ]);
    }

    /**
     * Mark that the student legitimately passed preflight to start/reopen an attempt,
     * allowing a new browser session to claim the attempt token cleanly on next sync.
     *
     * @param int $attemptid
     * @return void
     */
    public static function allow_session_reclaim(int $attemptid): void {
        global $DB;

        if ($attemptid <= 0) {
            return;
        }
        $state = $DB->get_record(settings_manager::TABLE_STATE, ['attemptid' => $attemptid]);
        if ($state) {
            $state->sessiontoken = '';
            $state->lastheartbeat = 0;
            $state->timemodified = time();
            $DB->update_record(settings_manager::TABLE_STATE, $state);
        }
    }

    /**
     * Synchronise attempt heartbeat, check duplicate concurrent session, optionally record an event,
     * and enforce authoritative server-side auto-close when the limit is reached.
     *
     * Strictly performs ZERO database writes when $settings->logincidents is disabled.
     *
     * @param quiz_attempt $attemptobj
     * @param stdClass $settings Effective quiz settings.
     * @param string $tabtoken Per-tab browser token (hex/alnum <= 64 chars).
     * @param string|null $eventtype Optional whitelisted event code.
     * @param int|null $duration Optional duration in seconds (focus loss or inactivity).
     * @param int|null $now Optional timestamp override (for unit tests).
     * @param bool $isinit True on initial page load so a legitimately resumed tab claims ownership without false positive.
     * @return array<string, mixed>
     */
    public static function sync_attempt(
        quiz_attempt $attemptobj,
        stdClass $settings,
        string $tabtoken,
        ?string $eventtype = null,
        ?int $duration = null,
        ?int $now = null,
        bool $isinit = false
    ): array {
        global $DB;

        $now = $now ?? time();
        $attemptid = (int) $attemptobj->get_attemptid();
        $quizid = (int) $attemptobj->get_quizid();
        $userid = (int) $attemptobj->get_userid();
        $maxwarnings = (int) $settings->maxwarnings;
        $isdeterrent = ($settings->profilemode === settings_manager::MODE_DETERRENT);
        $autoclose = !empty($settings->autoclose) && !$isdeterrent && $maxwarnings > 0;
        $notifyteacher = !empty($settings->notifyteacher) && !$isdeterrent && $maxwarnings > 0;

        // GDPR rule: when logincidents is OFF, write ZERO rows to att or log tables.
        if (empty($settings->logincidents)) {
            if ($eventtype === 'limit_reached' && $notifyteacher) {
                self::notify_teachers_once_volatile($attemptobj, $maxwarnings, $maxwarnings, false);
            }
            return [
                'ok' => true,
                'logging' => false,
                'logid' => 0,
                'status' => '',
                'activecount' => 0,
                'maxwarnings' => $maxwarnings,
                'remaining' => $maxwarnings > 0 ? $maxwarnings : -1,
                'graceused' => false,
                'duplicatesession' => false,
                'finished' => false,
                'reviewurl' => '',
            ];
        }

        if ($eventtype !== null && $eventtype !== '' && !self::is_valid_event_type($eventtype)) {
            throw new moodle_exception('invalidparameter', 'debug');
        }

        $cleanToken = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $tabtoken), 0, 64);
        if ($cleanToken === '') {
            $cleanToken = bin2hex(random_bytes(16));
        }

        $transaction = $DB->start_delegated_transaction();

        $state = $DB->get_record(settings_manager::TABLE_STATE, ['attemptid' => $attemptid]);
        $duplicatesession = false;

        if (!$state) {
            $state = new stdClass();
            $state->attemptid = $attemptid;
            $state->quizid = $quizid;
            $state->userid = $userid;
            $state->sessiontoken = $cleanToken;
            $state->lastheartbeat = $now;
            $state->lasteventtime = 0;
            $state->autoclosed = 0;
            $state->teachernotified = 0;
            $state->timecreated = $now;
            $state->timemodified = $now;
            $state->id = $DB->insert_record(settings_manager::TABLE_STATE, $state);
        } else {
            $heartbeatgap = ($state->lastheartbeat > 0) ? ($now - (int) $state->lastheartbeat) : 0;
            $gapthreshold = max(30, (int) round(((int) $settings->heartbeatinterval) * 2.5));

            // 1. Detect prolonged heartbeat silence (technical alert only, never counts or expels).
            if ($state->lastheartbeat > 0 && $heartbeatgap > $gapthreshold) {
                self::insert_log_if_under_cap(
                    $quizid,
                    $attemptid,
                    $userid,
                    'heartbeat_lost',
                    self::SEVERITY_TECHNICAL,
                    self::STATUS_TECHNICAL,
                    min($heartbeatgap, 86400),
                    $now
                );
            }

            // 2. Detect simultaneous duplicate session on active attempt.
            // On initial load ($isinit === true), a new tab cleanly claims ownership (previous tab may have been closed).
            // Only a non-init heartbeat/event from a displaced tab confirms two windows are truly open simultaneously.
            $activewindow = max(25, ((int) $settings->heartbeatinterval) * 2 + 10);
            if ($isinit) {
                $state->sessiontoken = $cleanToken;
            } else if (!empty($settings->detectsession) &&
                $state->sessiontoken !== '' &&
                $state->sessiontoken !== $cleanToken &&
                $state->lastheartbeat > 0 &&
                ($now - (int) $state->lastheartbeat) <= $activewindow
            ) {
                $duplicatesession = true;
                // Record duplicate session if client was not already reporting it explicitly.
                if ($eventtype === null || $eventtype === '') {
                    $eventtype = 'duplicate_session';
                }
            } else if ($state->sessiontoken === '' || ($now - (int) $state->lastheartbeat) > $activewindow) {
                // Legitimate session claim after preflight or expired session.
                $state->sessiontoken = $cleanToken;
            }

            $state->lastheartbeat = $now;
            $state->timemodified = $now;
            $DB->update_record(settings_manager::TABLE_STATE, $state);
        }

        $logid = 0;
        $recordedstatus = '';

        if ($eventtype !== null && $eventtype !== '') {
            $severity = self::get_event_severity($eventtype);

            // Server-side debounce (wider cooldown for duplicate_session to prevent rapid cascading strikes).
            $debounce = ($eventtype === 'duplicate_session')
                ? max(15, (int) $settings->heartbeatinterval)
                : self::DEBOUNCE_SECONDS;
            $recentduplicate = $DB->record_exists_select(
                settings_manager::TABLE_LOG,
                'attemptid = :attemptid AND eventtype = :eventtype AND timecreated >= :since',
                [
                    'attemptid' => $attemptid,
                    'eventtype' => $eventtype,
                    'since' => $now - $debounce,
                ]
            );

            if (!$recentduplicate) {
                if ($severity === self::SEVERITY_TECHNICAL) {
                    $recordedstatus = self::STATUS_TECHNICAL;
                } else if ($severity === self::SEVERITY_MINOR || $isdeterrent) {
                    // Minor events and Deterrent mode are logged informatively without adding violations.
                    $recordedstatus = self::STATUS_INFO;
                } else {
                    // Major event in Balanced, Strict, or Custom mode.
                    if (!empty($settings->initialgrace) && !self::has_used_initial_grace($attemptid)) {
                        $recordedstatus = self::STATUS_GRACE;
                    } else {
                        $recordedstatus = self::STATUS_ACTIVE;
                    }
                }

                $cleanduration = ($duration !== null && $duration > 0) ? min($duration, 86400) : null;
                $logid = self::insert_log_if_under_cap(
                    $quizid,
                    $attemptid,
                    $userid,
                    $eventtype,
                    $severity,
                    $recordedstatus,
                    $cleanduration,
                    $now
                );

                if ($logid > 0) {
                    $state->lasteventtime = $now;
                    $state->timemodified = $now;
                    $DB->update_record(settings_manager::TABLE_STATE, $state);
                }
            }
        }

        $activecount = self::get_active_violation_count($attemptid);
        $graceused = self::has_used_initial_grace($attemptid);
        $finished = false;
        $reviewurl = '';

        // Authoritative server-side auto-close when threshold is reached (never forces 0).
        if ($autoclose && $activecount >= $maxwarnings && $attemptobj->get_state() === quiz_attempt::IN_PROGRESS) {
            self::finish_attempt_authoritatively($attemptobj, $now);
            $state->autoclosed = 1;
            $state->timemodified = $now;
            $DB->update_record(settings_manager::TABLE_STATE, $state);
            $finished = true;
            $reviewurl = $attemptobj->review_url()->out(false);
        }

        // Mark teacher notification flag atomically inside transaction (strictly 1 notification per attempt, anti-spam).
        $shouldnotify = false;
        if ($notifyteacher && $activecount >= $maxwarnings && empty($state->teachernotified)) {
            $state->teachernotified = 1;
            $state->timemodified = $now;
            $DB->update_record(settings_manager::TABLE_STATE, $state);
            $shouldnotify = true;
        }

        $transaction->allow_commit();

        // Dispatch Moodle Message API notification outside the DB transaction so messaging never blocks or rolls back attempt state.
        if ($shouldnotify) {
            self::notify_teachers_limit_reached($attemptobj, $activecount, $maxwarnings, $finished);
        }

        $remaining = $maxwarnings > 0 ? max(0, $maxwarnings - $activecount) : -1;

        return [
            'ok' => true,
            'logging' => true,
            'logid' => $logid,
            'status' => $recordedstatus,
            'activecount' => $activecount,
            'maxwarnings' => $maxwarnings,
            'remaining' => $remaining,
            'graceused' => $graceused,
            'duplicatesession' => $duplicatesession,
            'finished' => $finished,
            'reviewurl' => $reviewurl,
        ];
    }

    /**
     * Authoritatively finish an attempt when incident logging is disabled (logincidents = 0) and autoclose = 1.
     * Writes ZERO records to ExamGuardian state/log tables.
     *
     * @param quiz_attempt $attemptobj
     * @param stdClass $settings
     * @param int|null $now
     * @return array<string, mixed>
     */
    public static function finish_attempt_without_logging(
        quiz_attempt $attemptobj,
        stdClass $settings,
        ?int $now = null
    ): array {
        $now = $now ?? time();

        if (empty($settings->enabled) || empty($settings->autoclose) ||
            $settings->profilemode === settings_manager::MODE_DETERRENT ||
            (int) $settings->maxwarnings <= 0
        ) {
            throw new moodle_exception('autoclosenotenabled', 'quizaccess_examguardian');
        }

        if ($attemptobj->get_state() === quiz_attempt::IN_PROGRESS) {
            self::finish_attempt_authoritatively($attemptobj, $now);
        }

        if (!empty($settings->notifyteacher)) {
            $maxwarnings = (int) $settings->maxwarnings;
            self::notify_teachers_once_volatile($attemptobj, $maxwarnings, $maxwarnings, true);
        }

        return [
            'finished' => true,
            'reviewurl' => $attemptobj->review_url()->out(false),
        ];
    }

    /**
     * Send at most one teacher notification per attempt in volatile mode (logincidents = 0) using PHP session state,
     * ensuring ZERO rows are written to ExamGuardian att/log tables.
     *
     * @param quiz_attempt $attemptobj
     * @param int $activecount
     * @param int $maxwarnings
     * @param bool $autoclosed
     * @return void
     */
    private static function notify_teachers_once_volatile(
        quiz_attempt $attemptobj,
        int $activecount,
        int $maxwarnings,
        bool $autoclosed
    ): void {
        global $SESSION;

        $attemptid = (int) $attemptobj->get_attemptid();
        if (!isset($SESSION->examguardian_notified)) {
            $SESSION->examguardian_notified = [];
        }
        if (!empty($SESSION->examguardian_notified[$attemptid])) {
            return;
        }
        $SESSION->examguardian_notified[$attemptid] = true;

        self::notify_teachers_limit_reached($attemptobj, $activecount, $maxwarnings, $autoclosed);
    }

    /**
     * Notify course teachers with quizaccess/examguardian:receivenotifications when a student reaches the incident limit.
     *
     * GDPR data minimisation: sends only student full name, quiz name, attempt number, count (X / Y),
     * attempt status (auto-submitted or in progress), and link to the teacher report — NEVER student justifications.
     *
     * @param quiz_attempt $attemptobj
     * @param int $activecount
     * @param int $maxwarnings
     * @param bool $autoclosed
     * @return void
     */
    public static function notify_teachers_limit_reached(
        quiz_attempt $attemptobj,
        int $activecount,
        int $maxwarnings,
        bool $autoclosed
    ): void {
        $context = $attemptobj->get_context();
        $userid = (int) $attemptobj->get_userid();
        $recipients = get_users_by_capability(
            $context,
            'quizaccess/examguardian:receivenotifications',
            '',
            '',
            '',
            '',
            '',
            '',
            false,
            true
        );

        if (empty($recipients)) {
            return;
        }

        $student = \core_user::get_user($userid);
        if (!$student) {
            return;
        }

        $studentname = fullname($student);
        $quizname = format_string($attemptobj->get_quiz_name(), true, ['context' => $context]);
        $attemptnumber = (int) $attemptobj->get_attempt_number();
        $reporturl = new \moodle_url('/mod/quiz/accessrule/examguardian/report.php', [
            'id' => $attemptobj->get_cmid(),
        ]);
        $noreply = \core_user::get_noreply_user();
        $stringman = get_string_manager();

        foreach ($recipients as $recipient) {
            if ((int) $recipient->id === $userid) {
                continue;
            }

            $lang = !empty($recipient->lang) ? $recipient->lang : null;
            $statuskey = $autoclosed ? 'notification_status_autoclosed' : 'notification_status_inprogress';
            $a = (object) [
                'studentname' => $studentname,
                'quizname' => $quizname,
                'attemptnumber' => $attemptnumber,
                'activecount' => $activecount,
                'maxwarnings' => $maxwarnings,
                'status' => $stringman->get_string($statuskey, 'quizaccess_examguardian', null, $lang),
                'reporturl' => $reporturl->out(false),
            ];

            $subject = $stringman->get_string('notification_limit_subject', 'quizaccess_examguardian', $a, $lang);
            $fullmessage = $stringman->get_string('notification_limit_body', 'quizaccess_examguardian', $a, $lang);
            $smallmessage = $stringman->get_string('notification_limit_small', 'quizaccess_examguardian', $a, $lang);
            $contexturlname = $stringman->get_string('notification_contexturlname', 'quizaccess_examguardian', null, $lang);

            $message = new \core\message\message();
            $message->component = 'quizaccess_examguardian';
            $message->name = 'limit_reached';
            $message->userfrom = $noreply;
            $message->userto = $recipient;
            $message->subject = $subject;
            $message->fullmessage = $fullmessage;
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = text_to_html($fullmessage, false, false, true);
            $message->smallmessage = $smallmessage;
            $message->notification = 1;
            $message->contexturl = $reporturl;
            $message->contexturlname = $contexturlname;
            $message->courseid = (int) $attemptobj->get_courseid();

            try {
                message_send($message);
            } catch (\Throwable $e) {
                debugging('ExamGuardian teacher notification failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }

    /**
     * Submit a brief, sanitised student justification for a logged incident.
     *
     * @param int $logid
     * @param int $userid
     * @param string $justification
     * @return stdClass Updated log record.
     */
    public static function submit_justification(int $logid, int $userid, string $justification): stdClass {
        global $DB;

        $log = $DB->get_record(settings_manager::TABLE_LOG, ['id' => $logid], '*', MUST_EXIST);
        if ((int) $log->userid !== $userid) {
            throw new moodle_exception('nopermissions', 'error', '', 'submit justification');
        }

        $clean = trim(clean_param($justification, PARAM_TEXT));
        $clean = core_text::substr($clean, 0, self::MAX_JUSTIFICATION_LENGTH);

        $log->justification = $clean === '' ? null : $clean;
        $DB->update_record(settings_manager::TABLE_LOG, $log);

        return $log;
    }

    /**
     * Mark an active incident as cancelled by a teacher without deleting the record.
     *
     * @param int $logid
     * @param int $teacherid
     * @param int|null $now
     * @return array<string, mixed>
     */
    public static function cancel_incident(int $logid, int $teacherid, ?int $now = null): array {
        global $DB;

        $now = $now ?? time();
        $transaction = $DB->start_delegated_transaction();

        $log = $DB->get_record(settings_manager::TABLE_LOG, ['id' => $logid], '*', MUST_EXIST);

        if ($log->status === self::STATUS_ACTIVE) {
            $log->status = self::STATUS_CANCELLED;
            $log->cancelledby = $teacherid;
            $log->timecancelled = $now;
            $DB->update_record(settings_manager::TABLE_LOG, $log);
        }

        $activecount = self::get_active_violation_count((int) $log->attemptid);
        $transaction->allow_commit();

        return [
            'logid' => (int) $log->id,
            'attemptid' => (int) $log->attemptid,
            'quizid' => (int) $log->quizid,
            'status' => $log->status,
            'activecount' => $activecount,
            'timecancelled' => (int) $log->timecancelled,
        ];
    }

    /**
     * Delete all incident logs and attempt states for a quiz (retaining quiz settings).
     *
     * @param int $quizid
     * @return int Number of deleted log entries.
     */
    public static function purge_quiz_logs(int $quizid): int {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        $count = (int) $DB->count_records(settings_manager::TABLE_LOG, ['quizid' => $quizid]);
        $DB->delete_records(settings_manager::TABLE_LOG, ['quizid' => $quizid]);
        $DB->delete_records(settings_manager::TABLE_STATE, ['quizid' => $quizid]);
        $transaction->allow_commit();

        return $count;
    }

    /**
     * Delete all ExamGuardian records belonging to a specific attempt (called by attempt_deleted observer).
     *
     * @param int $attemptid
     * @return void
     */
    public static function delete_attempt_data(int $attemptid): void {
        global $DB;

        if ($attemptid <= 0) {
            return;
        }
        $DB->delete_records(settings_manager::TABLE_LOG, ['attemptid' => $attemptid]);
        $DB->delete_records(settings_manager::TABLE_STATE, ['attemptid' => $attemptid]);
    }

    /**
     * Fetch grouped summary rows (only attempts that have at least one incident) for the teacher report.
     *
     * @param int $quizid
     * @param stdClass $settings Effective quiz settings.
     * @param string $sort 'violations' or 'name'.
     * @param string $dir 'ASC' or 'DESC'.
     * @return array<int, array<string, mixed>>
     */
    public static function get_quiz_report_rows(
        int $quizid,
        stdClass $settings,
        string $sort = 'violations',
        string $dir = 'DESC'
    ): array {
        global $DB;

        $userfieldsapi = \core_user\fields::for_name();
        $studentnamesql = $userfieldsapi->get_sql('u', false, 'student_', '', false)->selects;
        $teachernamesql = $userfieldsapi->get_sql('tu', false, 'teacher_', '', false)->selects;

        $sql = "SELECT l.id,
                       l.quizid,
                       l.attemptid,
                       l.userid,
                       l.eventtype,
                       l.severity,
                       l.status,
                       l.duration,
                       l.justification,
                       l.cancelledby,
                       l.timecancelled,
                       l.timecreated,
                       qa.attempt AS attemptnumber,
                       qa.state AS attemptstate,
                       st.autoclosed,
                       {$studentnamesql},
                       {$teachernamesql}
                  FROM {" . settings_manager::TABLE_LOG . "} l
                  JOIN {user} u ON u.id = l.userid
             LEFT JOIN {quiz_attempts} qa ON qa.id = l.attemptid
             LEFT JOIN {" . settings_manager::TABLE_STATE . "} st ON st.attemptid = l.attemptid
             LEFT JOIN {user} tu ON tu.id = l.cancelledby AND l.cancelledby > 0
                 WHERE l.quizid = :quizid
              ORDER BY l.timecreated ASC, l.id ASC";

        $records = $DB->get_records_sql($sql, ['quizid' => $quizid]);
        if (empty($records)) {
            return [];
        }

        $maxwarnings = (int) $settings->maxwarnings;
        $grouped = [];

        foreach ($records as $rec) {
            $attid = (int) $rec->attemptid;
            if (!isset($grouped[$attid])) {
                $studentuser = self::extract_prefixed_user($rec, 'student_');
                $studentname = fullname($studentuser);
                $grouped[$attid] = [
                    'attemptid' => $attid,
                    'userid' => (int) $rec->userid,
                    'studentname' => $studentname,
                    'studentnamesort' => core_text::strtolower($studentname),
                    'attemptnumber' => !empty($rec->attemptnumber) ? (int) $rec->attemptnumber : 1,
                    'attemptstate' => (string) ($rec->attemptstate ?? ''),
                    'autoclosed' => !empty($rec->autoclosed),
                    'activecount' => 0,
                    'totalincidents' => 0,
                    'lastincidenttime' => 0,
                    'incidents' => [],
                ];
            }

            $grouped[$attid]['totalincidents']++;
            if ($rec->status === self::STATUS_ACTIVE) {
                $grouped[$attid]['activecount']++;
            }
            if ((int) $rec->timecreated > $grouped[$attid]['lastincidenttime']) {
                $grouped[$attid]['lastincidenttime'] = (int) $rec->timecreated;
            }

            $cancelledbyname = '';
            if ((int) $rec->cancelledby > 0) {
                $teacheruser = self::extract_prefixed_user($rec, 'teacher_');
                $cancelledbyname = fullname($teacheruser);
            } else if ($rec->status === self::STATUS_CANCELLED) {
                $cancelledbyname = get_string('cancelledby_anonymised', 'quizaccess_examguardian');
            }

            $grouped[$attid]['incidents'][] = [
                'id' => (int) $rec->id,
                'eventtype' => $rec->eventtype,
                'eventlabel' => self::get_event_label($rec->eventtype),
                'severity' => $rec->severity,
                'status' => $rec->status,
                'statuslabel' => self::get_status_label($rec->status),
                'isactive' => ($rec->status === self::STATUS_ACTIVE),
                'isgrace' => ($rec->status === self::STATUS_GRACE),
                'iscancelled' => ($rec->status === self::STATUS_CANCELLED),
                'isinfo' => ($rec->status === self::STATUS_INFO),
                'istechnical' => ($rec->status === self::STATUS_TECHNICAL),
                'duration' => $rec->duration !== null ? (int) $rec->duration : null,
                'durationformatted' => $rec->duration !== null
                    ? get_string('duration_seconds', 'quizaccess_examguardian', (int) $rec->duration)
                    : '—',
                'justification' => $rec->justification !== null ? (string) $rec->justification : '',
                'hasjustification' => ($rec->justification !== null && $rec->justification !== ''),
                'cancelledby' => $cancelledbyname,
                'timecancelled' => (int) $rec->timecancelled,
                'timecancelledformatted' => !empty($rec->timecancelled)
                    ? userdate((int) $rec->timecancelled, get_string('strftimedatetimeshort', 'langconfig'))
                    : '',
                'timecreated' => (int) $rec->timecreated,
                'timecreatedformatted' => userdate((int) $rec->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            ];
        }

        // Compute traffic-light severity indicators and formatted dates.
        foreach ($grouped as &$row) {
            $level = self::compute_traffic_light((int) $row['activecount'], $maxwarnings);
            $row['level'] = $level;
            $row['levelbadgeclass'] = match ($level) {
                'danger' => 'text-bg-danger',
                'warning' => 'text-bg-warning text-dark',
                default => 'text-bg-info text-white',
            };
            $row['levellabel'] = match ($level) {
                'danger' => get_string('level_limit_reached', 'quizaccess_examguardian'),
                'warning' => get_string('level_near_limit', 'quizaccess_examguardian'),
                default => get_string('level_low_info', 'quizaccess_examguardian'),
            };
            $row['maxwarnings'] = $maxwarnings;
            $row['haslimit'] = ($maxwarnings > 0);
            $row['lastincidentformatted'] = userdate(
                (int) $row['lastincidenttime'],
                get_string('strftimedatetimeshort', 'langconfig')
            );
            $row['attemptlabel'] = get_string('attempt_number', 'quizaccess_examguardian', $row['attemptnumber']);
        }
        unset($row);

        $rows = array_values($grouped);
        $dirmult = strtoupper($dir) === 'ASC' ? 1 : -1;

        usort($rows, static function (array $a, array $b) use ($sort, $dirmult): int {
            if ($sort === 'name') {
                $cmp = strcmp($a['studentnamesort'], $b['studentnamesort']);
                if ($cmp !== 0) {
                    return $cmp * $dirmult;
                }
                return ($b['activecount'] <=> $a['activecount']);
            }
            // Default sort: active violations, tie-breaking by total incidents then last incident time.
            $cmp = ($a['activecount'] <=> $b['activecount']);
            if ($cmp !== 0) {
                return $cmp * $dirmult;
            }
            $cmp = ($a['totalincidents'] <=> $b['totalincidents']);
            if ($cmp !== 0) {
                return $cmp * $dirmult;
            }
            return ($b['lastincidenttime'] <=> $a['lastincidenttime']);
        });

        return $rows;
    }

    /**
     * Compute accessible traffic-light indicator level for active violation count vs configured limit.
     *
     * @param int $activecount
     * @param int $maxwarnings
     * @return string 'danger', 'warning', or 'info'
     */
    public static function compute_traffic_light(int $activecount, int $maxwarnings): string {
        if ($maxwarnings <= 0) {
            return 'info';
        }
        if ($activecount >= $maxwarnings) {
            return 'danger';
        }
        if ($activecount > 0 && ($activecount >= ($maxwarnings - 1) || ($activecount / $maxwarnings) >= 0.6)) {
            return 'warning';
        }
        return 'info';
    }

    /**
     * Neutralise potential spreadsheet formula injection in CSV cell values.
     *
     * @param string|null $value
     * @return string
     */
    public static function sanitize_csv_cell(?string $value): string {
        if ($value === null || $value === '') {
            return '';
        }
        $first = substr($value, 0, 1);
        if (in_array($first, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }

    /**
     * Execute Moodle 5.3 authoritative attempt submission and grading (preserves all saved answers, never forces 0).
     *
     * @param quiz_attempt $attemptobj
     * @param int $timestamp
     * @return void
     */
    private static function finish_attempt_authoritatively(quiz_attempt $attemptobj, int $timestamp): void {
        $attemptobj->process_submit($timestamp, false, $timestamp, true);
        $attemptobj->process_grade_submission($timestamp);
    }

    /**
     * Insert an incident log record only if the attempt is below MAX_EVENTS_PER_ATTEMPT.
     *
     * @param int $quizid
     * @param int $attemptid
     * @param int $userid
     * @param string $eventtype
     * @param string $severity
     * @param string $status
     * @param int|null $duration
     * @param int $now
     * @return int Inserted log ID, or 0 if capped.
     */
    private static function insert_log_if_under_cap(
        int $quizid,
        int $attemptid,
        int $userid,
        string $eventtype,
        string $severity,
        string $status,
        ?int $duration,
        int $now
    ): int {
        global $DB;

        $existingcount = $DB->count_records(settings_manager::TABLE_LOG, ['attemptid' => $attemptid]);
        if ($existingcount >= self::MAX_EVENTS_PER_ATTEMPT) {
            return 0;
        }

        $log = new stdClass();
        $log->quizid = $quizid;
        $log->attemptid = $attemptid;
        $log->userid = $userid;
        $log->eventtype = $eventtype;
        $log->severity = $severity;
        $log->status = $status;
        $log->duration = $duration;
        $log->justification = null;
        $log->cancelledby = 0;
        $log->timecancelled = 0;
        $log->timecreated = $now;

        return (int) $DB->insert_record(settings_manager::TABLE_LOG, $log);
    }

    /**
     * Extract name fields with a SQL alias prefix into a user object compatible with fullname().
     *
     * @param stdClass $record
     * @param string $prefix
     * @return stdClass
     */
    private static function extract_prefixed_user(stdClass $record, string $prefix): stdClass {
        $user = new stdClass();
        foreach (\core_user\fields::get_name_fields() as $field) {
            $key = $prefix . $field;
            $user->$field = $record->$key ?? '';
        }
        return $user;
    }
}
