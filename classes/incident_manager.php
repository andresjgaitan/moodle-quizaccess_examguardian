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

use cache;
use context_module;
use core\lock\lock_config;
use core_text;
use mod_quiz\quiz_attempt;
use moodle_exception;
use quizaccess_examguardian\event\attempt_autoclosed;
use quizaccess_examguardian\event\incident_cancelled;
use quizaccess_examguardian\event\quiz_logs_purged;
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

    /** @var string[] Whitelist of valid incident statuses. */
    public const ALLOWED_STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_GRACE,
        self::STATUS_CANCELLED,
        self::STATUS_INFO,
        self::STATUS_TECHNICAL,
    ];

    /** @var int Server-side debounce window in seconds for duplicate rapid events of same type. */
    public const DEBOUNCE_SECONDS = 2;

    /** @var int Hard cap of logged events per attempt to mitigate AJAX flooding/DoS. */
    public const MAX_EVENTS_PER_ATTEMPT = 200;

    /** @var int Maximum character length of student justification text. */
    public const MAX_JUSTIFICATION_LENGTH = 300;

    /** @var int Seconds after attempt completion during which a student may still submit an initial justification. */
    public const JUSTIFICATION_POST_FINISH_WINDOW = 900;

    /** @var int Lock acquisition timeout in seconds when serialising concurrent sync requests per attempt. */
    public const ATTEMPT_LOCK_TIMEOUT = 5;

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
        'inactivity' => self::SEVERITY_MAJOR,
        'right_click' => self::SEVERITY_MINOR,
        'selection' => self::SEVERITY_MINOR,
        'paste' => self::SEVERITY_MINOR,
        'heartbeat_lost' => self::SEVERITY_TECHNICAL,
    ];

    /** @var array<string, string|null> Map of event types to their governing boolean setting key (null = server/always). */
    public const EVENT_SETTING_MAP = [
        'focus_loss' => 'detectfocus',
        'fullscreen_exit' => 'requirefullscreen',
        'copy_cut' => 'detectcopycut',
        'print' => 'detectprint',
        'printscreen' => 'detectprintscreen',
        'devtools' => 'detectdevtools',
        'overlay' => 'detectoverlays',
        'automation_agent' => 'detectagents',
        'duplicate_session' => 'detectsession',
        'inactivity' => 'detectinactivity',
        'right_click' => 'detectrightclick',
        'selection' => 'detectselection',
        'paste' => 'detectpaste',
        'heartbeat_lost' => null,
    ];

    /**
     * Validate whether an event type code is in the strict whitelist.
     *
     * @param string $eventtype Candidate event type code.
     * @return bool True when the event type is recognised.
     */
    public static function is_valid_event_type(string $eventtype): bool {
        return array_key_exists($eventtype, self::EVENT_SEVERITY_MAP);
    }

    /**
     * Check whether a whitelisted event type is currently enabled by the quiz settings.
     *
     * @param string $eventtype Whitelisted event type code.
     * @param stdClass $settings Effective quiz settings.
     * @return bool True when the corresponding rule is active (or technical server-only).
     */
    public static function is_event_enabled_for_settings(string $eventtype, stdClass $settings): bool {
        if (!self::is_valid_event_type($eventtype)) {
            return false;
        }
        $flag = self::EVENT_SETTING_MAP[$eventtype] ?? null;
        if ($flag === null) {
            return true;
        }
        return !empty($settings->$flag);
    }

    /**
     * Return severity for a valid event type.
     *
     * @param string $eventtype Event type code.
     * @return string Canonical severity constant.
     */
    public static function get_event_severity(string $eventtype): string {
        return self::EVENT_SEVERITY_MAP[$eventtype] ?? self::SEVERITY_MINOR;
    }

    /**
     * Get translated display name for an event type.
     *
     * @param string $eventtype Event type code.
     * @return string Localised event display label.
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
     * @param string $status Status code.
     * @return string Localised status display label.
     */
    public static function get_status_label(string $status): string {
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            return s($status);
        }
        return get_string('status_' . $status, 'quizaccess_examguardian');
    }

    /**
     * Count active (non-cancelled, non-grace, non-info) violations for a given attempt.
     *
     * @param int $attemptid Quiz attempt ID.
     * @return int Active violation count.
     * @throws \dml_exception If database count query fails.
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
     * @param int $attemptid Quiz attempt ID.
     * @return bool True if initial grace was already used.
     * @throws \dml_exception If database query fails.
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
     * Preserves lastheartbeat so prolonged disconnection gaps remain auditable as heartbeat_lost.
     *
     * @param int $attemptid Quiz attempt ID.
     * @return void
     * @throws \dml_exception If database read or update fails.
     */
    public static function allow_session_reclaim(int $attemptid): void {
        global $DB;

        if ($attemptid <= 0) {
            return;
        }
        $state = $DB->get_record(settings_manager::TABLE_STATE, ['attemptid' => $attemptid]);
        if ($state) {
            $state->sessiontoken = '';
            $state->timemodified = time();
            $DB->update_record(settings_manager::TABLE_STATE, $state);
        }
    }

    /**
     * Synchronise attempt heartbeat, check duplicate concurrent session, optionally record an event,
     * and enforce authoritative server-side auto-close when the limit is reached.
     *
     * Strictly performs ZERO database writes and ZERO teacher notifications when $settings->logincidents is disabled.
     * Serialised per attemptid via Moodle Lock API to prevent race conditions under concurrent AJAX calls.
     *
     * @param quiz_attempt $attemptobj Active quiz attempt object.
     * @param stdClass $settings Effective quiz settings.
     * @param string $tabtoken Per-tab browser token (hex/alnum <= 64 chars).
     * @param string|null $eventtype Optional whitelisted event code.
     * @param int|null $duration Optional duration in seconds (focus loss or inactivity).
     * @param int|null $now Optional timestamp override (for unit tests).
     * @param bool $isinit True on initial page load so a legitimately resumed tab claims ownership cleanly.
     * @return array<string, mixed> Sync state payload returned to the browser monitor.
     * @throws moodle_exception If eventtype is invalid or attempt lock acquisition times out.
     * @throws \dml_exception If database read or write fails.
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

        // GDPR rule (GDPR-07): when logincidents is OFF, write ZERO rows and send ZERO notifications.
        if (empty($settings->logincidents)) {
            return self::build_empty_sync_response($maxwarnings);
        }

        if ($eventtype !== null && $eventtype !== '' && !self::is_valid_event_type($eventtype)) {
            throw new moodle_exception('invalidparameter', 'debug');
        }

        // Ignore client-supplied events whose corresponding rule is disabled on this quiz (SEC-14).
        if ($eventtype !== null && $eventtype !== '' && !self::is_event_enabled_for_settings($eventtype, $settings)) {
            $eventtype = null;
        }

        $cleantoken = self::normalise_tab_token($tabtoken);

        $lockfactory = lock_config::get_lock_factory('quizaccess_examguardian');
        $lock = $lockfactory->get_lock('attempt_' . $attemptid, self::ATTEMPT_LOCK_TIMEOUT);
        if (!$lock) {
            throw new moodle_exception('locktimeout', 'error');
        }

        $finished = false;
        $reviewurl = '';
        $shouldnotify = false;

        try {
            $transaction = $DB->start_delegated_transaction();

            [$state, $duplicatesession] = self::upsert_attempt_state(
                $quizid,
                $attemptid,
                $userid,
                $settings,
                $cleantoken,
                $eventtype,
                $now,
                $isinit
            );

            $logid = 0;
            $recordedstatus = '';
            if ($eventtype !== null && $eventtype !== '') {
                [$logid, $recordedstatus] = self::record_attempt_event(
                    $state,
                    $settings,
                    $eventtype,
                    $duration,
                    $isdeterrent,
                    $now
                );
            }

            $activecount = self::get_active_violation_count($attemptid);
            $graceused = self::has_used_initial_grace($attemptid);

            // Authoritative server-side auto-close when threshold is reached (never forces 0).
            if ($autoclose && $activecount >= $maxwarnings && $attemptobj->get_state() === quiz_attempt::IN_PROGRESS) {
                self::finish_attempt_authoritatively($attemptobj, $now);
                $state->autoclosed = 1;
                $state->timemodified = $now;
                $DB->update_record(settings_manager::TABLE_STATE, $state);
                $finished = true;
                $reviewurl = $attemptobj->review_url()->out(false);
            }

            // Mark teacher notification flag atomically inside transaction (strictly 1 notification per attempt).
            if ($notifyteacher && $activecount >= $maxwarnings && empty($state->teachernotified)) {
                $state->teachernotified = 1;
                $state->timemodified = $now;
                $DB->update_record(settings_manager::TABLE_STATE, $state);
                $shouldnotify = true;
            }

            $transaction->allow_commit();
        } finally {
            $lock->release();
        }

        // Dispatch native audit event and Moodle Message API notification outside transaction and lock.
        if ($finished) {
            self::trigger_attempt_autoclosed_event($attemptobj, $activecount, $maxwarnings, true);
        }
        if ($shouldnotify) {
            self::notify_teachers_limit_reached($attemptobj, $activecount, $maxwarnings, $finished);
        }

        return [
            'ok' => true,
            'logging' => true,
            'logid' => $logid,
            'status' => $recordedstatus,
            'activecount' => $activecount,
            'maxwarnings' => $maxwarnings,
            'remaining' => $maxwarnings > 0 ? max(0, $maxwarnings - $activecount) : -1,
            'graceused' => $graceused,
            'duplicatesession' => $duplicatesession,
            'finished' => $finished,
            'reviewurl' => $reviewurl,
        ];
    }

    /**
     * Authoritatively finish an attempt when incident logging is disabled (logincidents = 0) and autoclose = 1.
     *
     * Rejects calls whenever incident logging is enabled (SEC-04), writes ZERO records to ExamGuardian
     * tables, sends ZERO teacher notifications (GDPR-07), and logs a Moodle audit event on auto-close.
     *
     * @param quiz_attempt $attemptobj Active quiz attempt object.
     * @param stdClass $settings Effective quiz settings.
     * @param int|null $now Optional timestamp override (for unit tests).
     * @return array<string, mixed> Result array with finished flag and reviewurl.
     * @throws moodle_exception If logging is enabled, auto-close is disabled, or lock acquisition times out.
     */
    public static function finish_attempt_without_logging(
        quiz_attempt $attemptobj,
        stdClass $settings,
        ?int $now = null
    ): array {
        $now = $now ?? time();

        // Strictly reject volatile finish when logging is active so students cannot forge premature closures (SEC-04).
        if (!empty($settings->logincidents)) {
            throw new moodle_exception('nopermissions', 'error', '', 'finish attempt without logging');
        }

        if (
            empty($settings->enabled) || empty($settings->autoclose) ||
            $settings->profilemode === settings_manager::MODE_DETERRENT ||
            (int) $settings->maxwarnings <= 0
        ) {
            throw new moodle_exception('autoclosenotenabled', 'quizaccess_examguardian');
        }

        $attemptid = (int) $attemptobj->get_attemptid();
        $lockfactory = lock_config::get_lock_factory('quizaccess_examguardian');
        $lock = $lockfactory->get_lock('attempt_' . $attemptid, self::ATTEMPT_LOCK_TIMEOUT);
        if (!$lock) {
            throw new moodle_exception('locktimeout', 'error');
        }

        $didclose = false;
        try {
            if ($attemptobj->get_state() === quiz_attempt::IN_PROGRESS) {
                self::finish_attempt_authoritatively($attemptobj, $now);
                $didclose = true;
            }
        } finally {
            $lock->release();
        }

        if ($didclose) {
            $maxwarnings = (int) $settings->maxwarnings;
            self::trigger_attempt_autoclosed_event($attemptobj, $maxwarnings, $maxwarnings, false);
        }

        return [
            'finished' => true,
            'reviewurl' => $attemptobj->review_url()->out(false),
        ];
    }

    /**
     * Atomically mark an attempt as notified in the MUC application cache (used for volatile anti-spam).
     *
     * Returns true on the first call for a given attempt ID and false on subsequent calls within the TTL.
     *
     * @param int $attemptid Quiz attempt ID.
     * @return bool True if this call claimed the notification slot; false if already marked.
     */
    public static function mark_volatile_notification_sent(int $attemptid): bool {
        if ($attemptid <= 0) {
            return false;
        }
        $cache = cache::make('quizaccess_examguardian', 'volatile_notifications');
        $key = 'notified_' . $attemptid;
        if ($cache->get($key)) {
            return false;
        }
        $cache->set($key, 1);
        return true;
    }

    /**
     * Notify immediate enrolled course teachers when a student reaches the incident limit.
     *
     * Enforces strict confidentiality (SEC-02 / GDPR-02 / GDPR-07):
     * - Never notifies when incident logging is disabled.
     * - Targets only actively enrolled users with receivenotifications (never site/category managers).
     * - When the student belongs to one or more groups, notifies only enrolled teachers sharing those groups.
     * - Always excludes site administrators and the student themselves.
     * - Never includes student justification text in notification payloads.
     *
     * @param quiz_attempt $attemptobj Quiz attempt object.
     * @param int $activecount Current active violation count.
     * @param int $maxwarnings Configured maximum violation threshold.
     * @param bool $autoclosed Whether the attempt was automatically submitted.
     * @return void
     * @throws \dml_exception If settings or user queries fail.
     */
    public static function notify_teachers_limit_reached(
        quiz_attempt $attemptobj,
        int $activecount,
        int $maxwarnings,
        bool $autoclosed
    ): void {
        $settings = settings_manager::get_effective_settings((int) $attemptobj->get_quizid());
        if (empty($settings->logincidents)) {
            return;
        }

        $recipients = self::get_immediate_teacher_recipients($attemptobj);
        if (empty($recipients)) {
            return;
        }

        $userid = (int) $attemptobj->get_userid();
        $student = \core_user::get_user($userid);
        if (!$student) {
            return;
        }

        $context = $attemptobj->get_context();
        $studentname = fullname($student);
        $quizname = format_string($attemptobj->get_quiz_name(), true, ['context' => $context]);
        $attemptnumber = (int) $attemptobj->get_attempt_number();
        $reporturl = new \moodle_url('/mod/quiz/accessrule/examguardian/report.php', [
            'id' => $attemptobj->get_cmid(),
        ]);
        $noreply = \core_user::get_noreply_user();
        $stringman = get_string_manager();

        foreach ($recipients as $recipient) {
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

            $message = new \core\message\message();
            $message->component = 'quizaccess_examguardian';
            $message->name = 'limit_reached';
            $message->userfrom = $noreply;
            $message->userto = $recipient;
            $message->subject = $stringman->get_string('notification_limit_subject', 'quizaccess_examguardian', $a, $lang);
            $message->fullmessage = $stringman->get_string('notification_limit_body', 'quizaccess_examguardian', $a, $lang);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = text_to_html($message->fullmessage, false, false, true);
            $message->smallmessage = $stringman->get_string('notification_limit_small', 'quizaccess_examguardian', $a, $lang);
            $message->notification = 1;
            $message->contexturl = $reporturl;
            $message->contexturlname = $stringman->get_string(
                'notification_contexturlname',
                'quizaccess_examguardian',
                null,
                $lang
            );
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
     * Enforces single-write immutability (SEC-08): rejects edits when the incident is cancelled,
     * already has a saved justification, or the attempt finished more than 15 minutes ago.
     *
     * @param int $logid Incident log ID.
     * @param int $userid Student user ID.
     * @param string $justification Student plain-text explanation (truncated to 300 chars).
     * @param int|null $now Optional reference timestamp (for unit tests).
     * @return stdClass Updated log record.
     * @throws moodle_exception If the log is not owned by the user or is no longer editable.
     * @throws \dml_exception If database read or update fails.
     */
    public static function submit_justification(
        int $logid,
        int $userid,
        string $justification,
        ?int $now = null
    ): stdClass {
        global $DB;

        $now = $now ?? time();
        $log = $DB->get_record(settings_manager::TABLE_LOG, ['id' => $logid]);
        if (!$log || (int) $log->userid !== $userid) {
            throw new moodle_exception('nopermissions', 'error', '', 'submit justification');
        }

        // Prevent post-hoc tampering: cancelled incidents and already-submitted justifications are immutable.
        if (
            $log->status === self::STATUS_CANCELLED ||
            ($log->justification !== null && trim((string) $log->justification) !== '')
        ) {
            throw new moodle_exception('nopermissions', 'error', '', 'submit justification');
        }

        $attempt = $DB->get_record('quiz_attempts', ['id' => (int) $log->attemptid], 'id, state, timefinish');
        if ($attempt && $attempt->state !== quiz_attempt::IN_PROGRESS) {
            $finishedat = (int) $attempt->timefinish;
            if ($finishedat <= 0 || ($now - $finishedat) > self::JUSTIFICATION_POST_FINISH_WINDOW) {
                throw new moodle_exception('nopermissions', 'error', '', 'submit justification');
            }
        }

        $clean = trim(clean_param($justification, PARAM_TEXT));
        $clean = core_text::substr($clean, 0, self::MAX_JUSTIFICATION_LENGTH);

        $log->justification = $clean === '' ? null : $clean;
        $DB->update_record(settings_manager::TABLE_LOG, $log);

        return $log;
    }

    /**
     * Mark an active incident as cancelled by a teacher without deleting the record,
     * and trigger a native Moodle audit event upon commit.
     *
     * @param int $logid Incident log ID.
     * @param int $teacherid Teacher user ID performing the cancellation.
     * @param int|null $now Optional reference timestamp (for unit tests).
     * @return array<string, mixed> Updated cancellation summary payload.
     * @throws \dml_exception If the log record does not exist or database update fails.
     */
    public static function cancel_incident(int $logid, int $teacherid, ?int $now = null): array {
        global $DB;

        $now = $now ?? time();
        $transaction = $DB->start_delegated_transaction();

        $log = $DB->get_record(settings_manager::TABLE_LOG, ['id' => $logid], '*', MUST_EXIST);
        $changed = false;

        if ($log->status === self::STATUS_ACTIVE) {
            $log->status = self::STATUS_CANCELLED;
            $log->cancelledby = $teacherid;
            $log->timecancelled = $now;
            $DB->update_record(settings_manager::TABLE_LOG, $log);
            $changed = true;
        }

        $activecount = self::get_active_violation_count((int) $log->attemptid);
        $transaction->allow_commit();

        if ($changed) {
            $cm = get_coursemodule_from_instance('quiz', (int) $log->quizid, 0, false, IGNORE_MISSING);
            if ($cm) {
                $event = incident_cancelled::create([
                    'objectid' => (int) $log->id,
                    'context' => context_module::instance($cm->id),
                    'userid' => $teacherid,
                    'relateduserid' => (int) $log->userid,
                    'other' => [
                        'attemptid' => (int) $log->attemptid,
                        'quizid' => (int) $log->quizid,
                        'eventtype' => (string) $log->eventtype,
                    ],
                ]);
                $event->trigger();
            }
        }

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
     * Delete all incident logs and attempt states for a quiz (retaining quiz settings),
     * and trigger a native Moodle audit event upon commit.
     *
     * @param int $quizid Quiz instance ID.
     * @param int|null $actorid Optional user ID triggering the purge (defaults to current $USER).
     * @return int Number of deleted log entries.
     * @throws \dml_exception If database deletion fails.
     */
    public static function purge_quiz_logs(int $quizid, ?int $actorid = null): int {
        global $DB, $USER;

        $transaction = $DB->start_delegated_transaction();
        $count = (int) $DB->count_records(settings_manager::TABLE_LOG, ['quizid' => $quizid]);
        $DB->delete_records(settings_manager::TABLE_LOG, ['quizid' => $quizid]);
        $DB->delete_records(settings_manager::TABLE_STATE, ['quizid' => $quizid]);
        $transaction->allow_commit();

        $cm = get_coursemodule_from_instance('quiz', $quizid, 0, false, IGNORE_MISSING);
        if ($cm) {
            $event = quiz_logs_purged::create([
                'context' => context_module::instance($cm->id),
                'userid' => $actorid ?? (int) ($USER->id ?? 0),
                'other' => [
                    'quizid' => $quizid,
                    'deletedcount' => $count,
                ],
            ]);
            $event->trigger();
        }

        return $count;
    }

    /**
     * Delete all ExamGuardian records belonging to a specific attempt (called by attempt_deleted observer).
     *
     * @param int $attemptid Quiz attempt ID.
     * @return void
     * @throws \dml_exception If database deletion fails.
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
     * Resolve the list of group IDs a teacher is permitted to inspect for a quiz activity.
     *
     * Returns null when no group filter applies (NOGROUPS or all participants selected with accessallgroups),
     * an empty array when the teacher is in SEPARATEGROUPS with no permitted group,
     * or a non-empty array of permitted group IDs.
     *
     * @param stdClass $course Course record.
     * @param stdClass $cm Course module record.
     * @param context_module $context Quiz module context.
     * @param int $userid Inspecting teacher user ID.
     * @param int $selectedgroup Active selected group ID from the Moodle group selector (0 = all allowed).
     * @return int[]|null Allowed group IDs, empty array if none permitted, or null for unrestricted access.
     */
    public static function get_allowed_group_ids(
        stdClass $course,
        stdClass $cm,
        context_module $context,
        int $userid,
        int $selectedgroup = 0
    ): ?array {
        $groupmode = groups_get_activity_groupmode($cm, $course);
        if ($groupmode == NOGROUPS) {
            return null;
        }

        $accessall = has_capability('moodle/site:accessallgroups', $context, $userid);
        if ($groupmode == SEPARATEGROUPS && !$accessall) {
            $usergroups = groups_get_all_groups($course->id, $userid, $cm->groupingid);
            $allowed = array_map('intval', array_keys($usergroups));
            if (empty($allowed)) {
                return [];
            }
            if ($selectedgroup > 0) {
                return in_array($selectedgroup, $allowed, true) ? [$selectedgroup] : [];
            }
            return $allowed;
        }

        if ($selectedgroup > 0) {
            return [$selectedgroup];
        }

        return null;
    }

    /**
     * Determine whether a teacher can access/manage a specific student under the activity's group mode.
     *
     * @param stdClass $course Course record.
     * @param stdClass $cm Course module record.
     * @param context_module $context Quiz module context.
     * @param int $teacherid Teacher user ID.
     * @param int $studentid Student user ID.
     * @return bool True when access is allowed under the quiz group mode.
     */
    public static function can_teacher_access_student(
        stdClass $course,
        stdClass $cm,
        context_module $context,
        int $teacherid,
        int $studentid
    ): bool {
        $groupmode = groups_get_activity_groupmode($cm, $course);
        if ($groupmode != SEPARATEGROUPS || has_capability('moodle/site:accessallgroups', $context, $teacherid)) {
            return true;
        }

        $teachergroups = groups_get_all_groups($course->id, $teacherid, $cm->groupingid);
        if (empty($teachergroups)) {
            return false;
        }
        $studentgroups = groups_get_all_groups($course->id, $studentid, $cm->groupingid);
        if (empty($studentgroups)) {
            return false;
        }

        return !empty(array_intersect(array_keys($teachergroups), array_keys($studentgroups)));
    }

    /**
     * Fetch grouped summary rows (only attempts that have at least one incident) for the teacher report.
     *
     * Supports strict Separate Groups isolation via $allowedgroupids and whitelists $sort/$dir parameters.
     *
     * @param int $quizid Quiz instance ID.
     * @param stdClass $settings Effective quiz settings.
     * @param string $sort Sort key ('violations' or 'name').
     * @param string $dir Sort direction ('ASC' or 'DESC').
     * @param int[]|null $allowedgroupids Optional permitted group IDs (null = all, [] = none).
     * @param int[]|null $attemptids Optional attempt IDs to load (null = all attempts of the quiz).
     * @return array<int, array<string, mixed>> Grouped and sorted report rows.
     * @throws \dml_exception If database query fails.
     */
    public static function get_quiz_report_rows(
        int $quizid,
        stdClass $settings,
        string $sort = 'violations',
        string $dir = 'DESC',
        ?array $allowedgroupids = null,
        ?array $attemptids = null
    ): array {
        global $DB;

        $sort = in_array($sort, ['violations', 'name'], true) ? $sort : 'violations';
        $dir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';

        if ($allowedgroupids === [] || $attemptids === []) {
            return [];
        }

        [$groupsql, $params] = self::get_report_group_filter($allowedgroupids);
        $params['quizid'] = $quizid;
        $attemptsql = '';
        if ($attemptids !== null) {
            [$insql, $inparams] = $DB->get_in_or_equal($attemptids, SQL_PARAMS_NAMED, 'attid');
            $attemptsql = " AND l.attemptid {$insql}";
            $params += $inparams;
        }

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
                 WHERE l.quizid = :quizid{$groupsql}{$attemptsql}
              ORDER BY l.timecreated ASC, l.id ASC";

        $records = $DB->get_records_sql($sql, $params);
        if (empty($records)) {
            return [];
        }

        $grouped = self::group_report_records($records);
        $rows = self::apply_report_indicators($grouped, (int) $settings->maxwarnings);

        return self::sort_report_rows($rows, $sort, $dir);
    }

    /**
     * Load one page of the teacher report together with the totals of all attempts.
     *
     * The attempts are counted and sorted without their incidents, which are only loaded for the requested page.
     *
     * @param int $quizid Quiz instance ID.
     * @param stdClass $settings Effective quiz settings.
     * @param string $sort Sort key ('violations' or 'name').
     * @param string $dir Sort direction ('ASC' or 'DESC').
     * @param int[]|null $allowedgroupids Optional permitted group IDs (null = all, [] = none).
     * @param int $page Page number starting at 0; the last page is used if it is too high.
     * @param int $perpage Attempts per page.
     * @return array<string, mixed> Keys rows, page, attemptscount and totalincidents.
     * @throws \dml_exception If a database query fails.
     */
    public static function get_quiz_report_page(
        int $quizid,
        stdClass $settings,
        string $sort,
        string $dir,
        ?array $allowedgroupids,
        int $page,
        int $perpage
    ): array {
        global $DB;

        $summary = [];
        if ($allowedgroupids !== []) {
            [$groupsql, $params] = self::get_report_group_filter($allowedgroupids);
            $params['quizid'] = $quizid;
            $params['activestatus'] = self::STATUS_ACTIVE;
            $namesql = \core_user\fields::for_name()->get_sql('u', false, 'student_', '', false)->selects;
            $sql = "SELECT s.attemptid, s.activecount, s.totalincidents, s.lastincidenttime, {$namesql}
                      FROM (
                            SELECT l.attemptid,
                                   l.userid,
                                   SUM(CASE WHEN l.status = :activestatus THEN 1 ELSE 0 END) AS activecount,
                                   COUNT(l.id) AS totalincidents,
                                   MAX(l.timecreated) AS lastincidenttime
                              FROM {" . settings_manager::TABLE_LOG . "} l
                             WHERE l.quizid = :quizid{$groupsql}
                          GROUP BY l.attemptid, l.userid
                           ) s
                      JOIN {user} u ON u.id = s.userid
                  ORDER BY s.attemptid";
            foreach ($DB->get_records_sql($sql, $params) as $rec) {
                $summary[] = [
                    'attemptid' => (int) $rec->attemptid,
                    'studentnamesort' => core_text::strtolower(fullname(self::extract_prefixed_user($rec, 'student_'))),
                    'activecount' => (int) $rec->activecount,
                    'totalincidents' => (int) $rec->totalincidents,
                    'lastincidenttime' => (int) $rec->lastincidenttime,
                ];
            }
        }

        $attemptscount = count($summary);
        $perpage = max(1, $perpage);
        $page = max(0, min($page, (int) ceil($attemptscount / $perpage) - 1));
        $attemptids = array_column(
            array_slice(self::sort_report_rows($summary, $sort, $dir), $page * $perpage, $perpage),
            'attemptid'
        );

        return [
            'rows' => self::get_quiz_report_rows($quizid, $settings, $sort, $dir, $allowedgroupids, $attemptids),
            'page' => $page,
            'attemptscount' => $attemptscount,
            'totalincidents' => array_sum(array_column($summary, 'totalincidents')),
        ];
    }

    /**
     * Build the SQL condition that limits incident rows (alias l) to students of the permitted groups.
     *
     * @param int[]|null $allowedgroupids Permitted group IDs (null = no restriction).
     * @return array{string, array<string, int>} SQL starting with AND, or an empty string, and its parameters.
     * @throws \dml_exception If the condition cannot be built.
     */
    private static function get_report_group_filter(?array $allowedgroupids): array {
        global $DB;

        if ($allowedgroupids === null) {
            return ['', []];
        }

        $groupids = array_values(array_unique(array_map('intval', $allowedgroupids)));
        [$insql, $params] = $DB->get_in_or_equal($groupids, SQL_PARAMS_NAMED, 'gid');
        $sql = " AND EXISTS (
                     SELECT 1
                       FROM {groups_members} gm
                      WHERE gm.userid = l.userid
                        AND gm.groupid {$insql}
                 )";

        return [$sql, $params];
    }

    /**
     * Compute accessible traffic-light indicator level for active violation count vs configured limit.
     *
     * @param int $activecount Active countable violation count.
     * @param int $maxwarnings Configured maximum violation threshold (0 = unlimited).
     * @return string Indicator level ('danger', 'warning', or 'info').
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
     * Neutralise potential spreadsheet formula injection in CSV cell values (SEC-09).
     *
     * Protects against leading whitespace/control characters, pipe characters, and multi-line formulas.
     *
     * @param string|null $value Raw cell text value.
     * @return string Sanitised cell value safe for CSV export.
     */
    public static function sanitize_csv_cell(?string $value): string {
        if ($value === null || $value === '') {
            return '';
        }

        // Neutralise internal lines that start with formula trigger characters after a line break.
        $sanitised = preg_replace('/(\r\n|\r|\n)([ \t]*)([=+\-@|])/', "$1$2'$3", $value);
        $sanitised = $sanitised ?? $value;

        $trimmed = ltrim($sanitised, " \t\r\n\0\x0B");
        $first = substr($sanitised, 0, 1);
        $trimmedfirst = substr($trimmed, 0, 1);
        $danger = ['=', '+', '-', '@', '|'];

        if (
            in_array($first, ['=', '+', '-', '@', '|', "\t", "\r", "\n"], true) ||
            in_array($trimmedfirst, $danger, true)
        ) {
            return "'" . $sanitised;
        }
        return $sanitised;
    }

    /**
     * Build the neutral sync payload returned when incident logging is disabled.
     *
     * @param int $maxwarnings Configured maximum warnings.
     * @return array<string, mixed> Empty sync response array.
     */
    private static function build_empty_sync_response(int $maxwarnings): array {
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

    /**
     * Sanitise and bound a client-supplied per-tab token.
     *
     * @param string $tabtoken Raw browser tab token.
     * @return string Clean alphanumeric/underscore/hyphen token (1..64 chars).
     */
    private static function normalise_tab_token(string $tabtoken): string {
        $clean = substr((string) preg_replace('/[^a-zA-Z0-9_-]/', '', $tabtoken), 0, 64);
        if ($clean === '') {
            $clean = bin2hex(random_bytes(16));
        }
        return $clean;
    }

    /**
     * Insert or update the per-attempt supervision state, detecting heartbeat gaps and simultaneous duplicate sessions.
     *
     * @param int $quizid Quiz instance ID.
     * @param int $attemptid Quiz attempt ID.
     * @param int $userid Student user ID.
     * @param stdClass $settings Effective quiz settings.
     * @param string $cleantoken Sanitised per-tab token.
     * @param string|null $eventtype Reference to optional event type (populated with duplicate_session when detected).
     * @param int $now Current Unix timestamp.
     * @param bool $isinit True when called on initial attempt page load.
     * @return array{0: stdClass, 1: bool} Tuple of [state record, duplicate session detected flag].
     * @throws \dml_exception If database read, insert, or update fails.
     */
    private static function upsert_attempt_state(
        int $quizid,
        int $attemptid,
        int $userid,
        stdClass $settings,
        string $cleantoken,
        ?string &$eventtype,
        int $now,
        bool $isinit
    ): array {
        global $DB;

        $state = $DB->get_record(settings_manager::TABLE_STATE, ['attemptid' => $attemptid]);
        if (!$state) {
            $state = new stdClass();
            $state->attemptid = $attemptid;
            $state->quizid = $quizid;
            $state->userid = $userid;
            $state->sessiontoken = $cleantoken;
            $state->lastheartbeat = $now;
            $state->lasteventtime = 0;
            $state->autoclosed = 0;
            $state->teachernotified = 0;
            $state->timecreated = $now;
            $state->timemodified = $now;
            $state->id = $DB->insert_record(settings_manager::TABLE_STATE, $state);
            return [$state, false];
        }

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
        $duplicatesession = false;
        $activewindow = max(25, ((int) $settings->heartbeatinterval) * 2 + 10);
        if ($isinit) {
            $state->sessiontoken = $cleantoken;
        } else if (
            !empty($settings->detectsession) &&
            $state->sessiontoken !== '' &&
            $state->sessiontoken !== $cleantoken &&
            $state->lastheartbeat > 0 &&
            $heartbeatgap <= $activewindow
        ) {
            $duplicatesession = true;
            if ($eventtype === null || $eventtype === '') {
                $eventtype = 'duplicate_session';
            }
        } else if ($state->sessiontoken === '' || $heartbeatgap > $activewindow) {
            $state->sessiontoken = $cleantoken;
        }

        $state->lastheartbeat = $now;
        $state->timemodified = $now;
        $DB->update_record(settings_manager::TABLE_STATE, $state);

        return [$state, $duplicatesession];
    }

    /**
     * Record a debounced attempt event in the incident log and update state->lasteventtime.
     *
     * @param stdClass $state Attempt supervision state record.
     * @param stdClass $settings Effective quiz settings.
     * @param string $eventtype Whitelisted event type code.
     * @param int|null $duration Optional duration in seconds.
     * @param bool $isdeterrent Whether Deterrent mode is active.
     * @param int $now Current Unix timestamp.
     * @return array{0: int, 1: string} Tuple of [inserted log ID or 0, recorded status or empty string].
     * @throws \dml_exception If database query or insert fails.
     */
    private static function record_attempt_event(
        stdClass $state,
        stdClass $settings,
        string $eventtype,
        ?int $duration,
        bool $isdeterrent,
        int $now
    ): array {
        global $DB;

        $attemptid = (int) $state->attemptid;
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
        if ($recentduplicate) {
            return [0, ''];
        }

        $severity = self::get_event_severity($eventtype);
        $status = self::resolve_event_status($attemptid, $severity, $settings, $isdeterrent);
        $cleanduration = ($duration !== null && $duration > 0) ? min($duration, 86400) : null;

        $logid = self::insert_log_if_under_cap(
            (int) $state->quizid,
            $attemptid,
            (int) $state->userid,
            $eventtype,
            $severity,
            $status,
            $cleanduration,
            $now
        );

        if ($logid > 0) {
            $state->lasteventtime = $now;
            $state->timemodified = $now;
            $DB->update_record(settings_manager::TABLE_STATE, $state);
        }

        return [$logid, $status];
    }

    /**
     * Resolve the initial status for a newly detected event based on severity, mode, and initial grace.
     *
     * @param int $attemptid Quiz attempt ID.
     * @param string $severity Event severity constant.
     * @param stdClass $settings Effective quiz settings.
     * @param bool $isdeterrent Whether Deterrent mode is active.
     * @return string Resolved incident status constant.
     * @throws \dml_exception If initial grace lookup fails.
     */
    private static function resolve_event_status(
        int $attemptid,
        string $severity,
        stdClass $settings,
        bool $isdeterrent
    ): string {
        if ($severity === self::SEVERITY_TECHNICAL) {
            return self::STATUS_TECHNICAL;
        }
        if ($severity === self::SEVERITY_MINOR || $isdeterrent) {
            return self::STATUS_INFO;
        }
        if (!empty($settings->initialgrace) && !self::has_used_initial_grace($attemptid)) {
            return self::STATUS_GRACE;
        }
        return self::STATUS_ACTIVE;
    }

    /**
     * Trigger the native Moodle attempt_autoclosed audit event.
     *
     * @param quiz_attempt $attemptobj Quiz attempt object.
     * @param int $activecount Active incident count at closure.
     * @param int $maxwarnings Configured maximum violation threshold.
     * @param bool $logging Whether database incident logging was active.
     * @return void
     */
    private static function trigger_attempt_autoclosed_event(
        quiz_attempt $attemptobj,
        int $activecount,
        int $maxwarnings,
        bool $logging
    ): void {
        $event = attempt_autoclosed::create([
            'context' => $attemptobj->get_context(),
            'relateduserid' => (int) $attemptobj->get_userid(),
            'other' => [
                'attemptid' => (int) $attemptobj->get_attemptid(),
                'quizid' => (int) $attemptobj->get_quizid(),
                'activecount' => $activecount,
                'maxwarnings' => $maxwarnings,
                'logging' => $logging,
            ],
        ]);
        $event->trigger();
    }

    /**
     * Resolve immediate enrolled course teachers authorised to receive notifications for a student's attempt.
     *
     * Strictly filters to actively enrolled course users with receivenotifications (never inherited site/category
     * managers), restricts to teachers sharing the student's group(s) when the student belongs to any group,
     * and excludes site administrators and the student themselves.
     *
     * @param quiz_attempt $attemptobj Quiz attempt object.
     * @return array<int, stdClass> Deduplicated map of user ID => user record.
     */
    private static function get_immediate_teacher_recipients(quiz_attempt $attemptobj): array {
        $context = $attemptobj->get_context();
        $courseid = (int) $attemptobj->get_courseid();
        $userid = (int) $attemptobj->get_userid();
        $cm = $attemptobj->get_cm();
        $groupingid = !empty($cm->groupingid) ? (int) $cm->groupingid : 0;

        $studentgroups = groups_get_all_groups($courseid, $userid, $groupingid);
        $rawrecipients = [];

        if (!empty($studentgroups)) {
            foreach (array_keys($studentgroups) as $groupid) {
                $groupusers = get_enrolled_users(
                    $context,
                    'quizaccess/examguardian:receivenotifications',
                    (int) $groupid,
                    'u.*',
                    null,
                    0,
                    0,
                    true
                );
                foreach ($groupusers as $u) {
                    $rawrecipients[(int) $u->id] = $u;
                }
            }
        } else {
            $courseusers = get_enrolled_users(
                $context,
                'quizaccess/examguardian:receivenotifications',
                0,
                'u.*',
                null,
                0,
                0,
                true
            );
            foreach ($courseusers as $u) {
                $rawrecipients[(int) $u->id] = $u;
            }
        }

        $filtered = [];
        foreach ($rawrecipients as $rid => $recipient) {
            if ($rid === $userid || is_siteadmin($recipient)) {
                continue;
            }
            $filtered[$rid] = $recipient;
        }

        return $filtered;
    }

    /**
     * Group raw SQL incident records by attempt ID and format each nested incident entry.
     *
     * @param array $records Raw incident log rows joined with user and attempt data.
     * @return array Grouped rows keyed by attempt ID.
     */
    private static function group_report_records(array $records): array {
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

            $grouped[$attid]['incidents'][] = self::format_report_incident($rec);
        }

        return $grouped;
    }

    /**
     * Format a single raw SQL incident record for display in the teacher report and CSV export.
     *
     * @param stdClass $rec Joined incident log record.
     * @return array<string, mixed> Formatted incident data array.
     */
    private static function format_report_incident(stdClass $rec): array {
        $cancelledbyname = '';
        if ((int) $rec->cancelledby > 0) {
            $teacheruser = self::extract_prefixed_user($rec, 'teacher_');
            $cancelledbyname = fullname($teacheruser);
        } else if ($rec->status === self::STATUS_CANCELLED) {
            $cancelledbyname = get_string('cancelledby_anonymised', 'quizaccess_examguardian');
        }

        $datefmt = get_string('strftimedatetimeshort', 'langconfig');
        return [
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
            'timecancelledformatted' => !empty($rec->timecancelled) ? userdate((int) $rec->timecancelled, $datefmt) : '',
            'timecreated' => (int) $rec->timecreated,
            'timecreatedformatted' => userdate((int) $rec->timecreated, $datefmt),
        ];
    }

    /**
     * Compute traffic-light indicators, badge classes, and formatted dates for grouped report rows.
     *
     * @param array $grouped Grouped attempt rows.
     * @param int $maxwarnings Configured maximum violation threshold.
     * @return array Indexed list of enriched report rows.
     */
    private static function apply_report_indicators(array $grouped, int $maxwarnings): array {
        $datefmt = get_string('strftimedatetimeshort', 'langconfig');
        $rows = [];

        foreach ($grouped as $row) {
            $level = self::compute_traffic_light((int) $row['activecount'], $maxwarnings);
            $row['level'] = $level;
            $row['levelbadgeclass'] = match ($level) {
                'danger' => 'quizaccess-examguardian-badge-danger',
                'warning' => 'quizaccess-examguardian-badge-warning',
                default => 'quizaccess-examguardian-badge-info',
            };
            $row['levellabel'] = match ($level) {
                'danger' => get_string('level_limit_reached', 'quizaccess_examguardian'),
                'warning' => get_string('level_near_limit', 'quizaccess_examguardian'),
                default => get_string('level_low_info', 'quizaccess_examguardian'),
            };
            $row['maxwarnings'] = $maxwarnings;
            $row['haslimit'] = ($maxwarnings > 0);
            $row['lastincidentformatted'] = userdate((int) $row['lastincidenttime'], $datefmt);
            $row['attemptlabel'] = get_string('attempt_number', 'quizaccess_examguardian', $row['attemptnumber']);
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Sort enriched teacher report rows by name or active violation count.
     *
     * @param array $rows Report rows.
     * @param string $sort Validated sort key ('violations' or 'name').
     * @param string $dir Validated sort direction ('ASC' or 'DESC').
     * @return array Sorted report rows.
     */
    private static function sort_report_rows(array $rows, string $sort, string $dir): array {
        $dirmult = ($dir === 'ASC') ? 1 : -1;

        usort($rows, static function (array $a, array $b) use ($sort, $dirmult): int {
            if ($sort === 'name') {
                $cmp = strcmp($a['studentnamesort'], $b['studentnamesort']);
                return $cmp !== 0 ? ($cmp * $dirmult) : ($b['activecount'] <=> $a['activecount']);
            }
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
     * Execute authoritative attempt submission and grading (Moodle 4.5 LTS - 5.3 LTS compatible).
     *
     * Preserves all saved student answers and grades normally — never forces a zero grade.
     *
     * @param quiz_attempt $attemptobj Active quiz attempt object.
     * @param int $timestamp Submission timestamp.
     * @return void
     */
    private static function finish_attempt_authoritatively(quiz_attempt $attemptobj, int $timestamp): void {
        if (method_exists($attemptobj, 'process_submit')) {
            // Moodle 5.0+ split submission and grading API.
            $attemptobj->process_submit($timestamp, false, $timestamp, true);
            $attemptobj->process_grade_submission($timestamp);
        } else {
            // Moodle 4.5 LTS unified submission and grading API.
            $attemptobj->process_finish($timestamp, false);
        }
    }

    /**
     * Insert an incident log record only if the attempt is below MAX_EVENTS_PER_ATTEMPT.
     *
     * @param int $quizid Quiz instance ID.
     * @param int $attemptid Quiz attempt ID.
     * @param int $userid Student user ID.
     * @param string $eventtype Whitelisted event type code.
     * @param string $severity Event severity constant.
     * @param string $status Event status constant.
     * @param int|null $duration Optional duration in seconds.
     * @param int $now Event creation Unix timestamp.
     * @return int Inserted log ID, or 0 if the per-attempt cap was reached.
     * @throws \dml_exception If database count or insert fails.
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
     * @param stdClass $record SQL row containing prefixed user name columns.
     * @param string $prefix Column alias prefix (e.g. 'student_' or 'teacher_').
     * @return stdClass Minimal user object for fullname().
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
