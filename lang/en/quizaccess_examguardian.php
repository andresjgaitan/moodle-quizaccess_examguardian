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

/**
 * English language strings for quizaccess_examguardian.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'ExamGuardian';

// Capabilities.
$string['examguardian:configure'] = 'Configure ExamGuardian settings on a quiz';
$string['examguardian:manageincidents'] = 'Cancel ExamGuardian violations and purge incident logs';
$string['examguardian:viewreports'] = 'View and export ExamGuardian incident reports';

// Global administration settings.
$string['admin_default_mode_desc'] = 'Default quick mode preselected when creating a new quiz. Teachers can freely adjust every setting per quiz.';
$string['admin_defaults_desc'] = 'Values configured here serve solely as defaults for new quizzes. Teachers retain full freedom to modify any option in their own quizzes.';
$string['admin_defaults_heading'] = 'Default settings for new quizzes';
$string['admin_messages_bilingual_note'] = 'Leave any message blank to automatically use the built-in translated text in the student\'s active language (English / Spanish).';

// Quiz settings form: modes, groups, and fields.
$string['enabled'] = 'Enable ExamGuardian';
$string['enabled_desc'] = 'Activate active browser supervision and pre-attempt rules for this quiz';
$string['enabled_help'] = 'Enables ExamGuardian supervision measures, the pre-attempt rules and technical checklist screen, and real-time student notices for this quiz.';

$string['mode_selector_label'] = 'Supervision mode';
$string['mode_recommended_badge'] = 'Recommended';
$string['mode_custom'] = 'Customised';

$string['mode_deterrent'] = 'Deterrent Mode';
$string['mode_deterrent_short'] = 'Gentle guidance without penalties';
$string['mode_deterrent_help'] = 'Designed for formative quizzes and self-assessment. Shows pre-attempt rules and real-time reminders without counting violations or closing the attempt. Incident logging is disabled by default but can be enabled if desired.';

$string['mode_balanced'] = 'Balanced Mode';
$string['mode_balanced_short'] = 'Active control with margin';
$string['mode_balanced_help'] = 'Recommended for midterms and continuous assessment. Requires fullscreen with guided multipage re-entry, applies a 5-second focus grace margin, initial educational grace, and tracks up to 5 violations without auto-closing by default.';

$string['mode_strict'] = 'Strict Mode';
$string['mode_strict_short'] = 'Auto-submit when limit is reached';
$string['mode_strict_help'] = 'Designed for summative exams. Requires fullscreen, applies a 3-second focus margin, and automatically submits the attempt preserving all saved answers (never forcing a 0 grade) once 3 active violations are reached.';

$string['overwrite_confirm_title'] = 'Replace customised settings?';
$string['overwrite_confirm_body'] = 'You have manually adjusted one or more ExamGuardian options. Switching modes will overwrite those custom values with the selected mode preset. Do you want to continue?';
$string['overwrite_confirm_yes'] = 'Apply mode';

$string['logincidents'] = 'Save incident log';
$string['logincidents_desc'] = 'Store minimal incident records in the database for teacher review';
$string['logincidents_help'] = 'When enabled, ExamGuardian stores minimal incident entries (timestamp, event type, duration, and optional justification) per attempt for the teacher dashboard. When disabled, ZERO personal incident data is written to the database and counting works strictly as a volatile in-browser count.';
$string['warning_volatile_autoclose'] = 'Notice: "Save incident log" is currently disabled while "Auto-submit on limit" is enabled. Because no personal incident data is stored in the database, the violation counter works only as a volatile count in the current browser session and will not appear in the teacher report.';

// Fine-tuning accordion group headings.
$string['group_content_prevention'] = '1. Content prevention measures';
$string['group_environment_focus'] = '2. Environment and focus control';
$string['group_limits_consequences'] = '3. Violation limits and consequences';
$string['group_custom_messages'] = '4. Customisable messages';

// Group 1 fields & help.
$string['detectrightclick'] = 'Block right-click menu';
$string['detectrightclick_desc'] = 'Disable the context menu during the quiz (minor notice, does not add violations)';
$string['detectrightclick_help'] = 'Prevents opening the browser context menu during the attempt. Triggers a brief reminder without adding a violation.';

$string['detectselection'] = 'Block text selection and dragging';
$string['detectselection_desc'] = 'Prevent selecting or dragging question text outside answer boxes and drag-and-drop questions (minor notice)';
$string['detectselection_help'] = 'Blocks selecting and dragging question statements while preserving full editing in student answer boxes (essay/short answer) and Moodle interactive drag-and-drop questions (ddwtos, ddimageortext, ddmarker, ordering). Never adds violations.';

$string['detectpaste'] = 'Block pasting in answers';
$string['detectpaste_desc'] = 'Prevent pasting external text into open answer fields (minor notice, does not add violations)';
$string['detectpaste_help'] = 'Blocks paste actions into student response boxes and displays a brief reminder without counting as a violation.';

$string['detectcopycut'] = 'Block Copy / Cut outside answer fields';
$string['detectcopycut_desc'] = 'Detect Ctrl+C / Ctrl+X outside student response inputs (major event)';
$string['detectcopycut_help'] = 'Blocks copying or cutting quiz statements (Ctrl+C / Ctrl+X). Editing inside student answer fields remains allowed. Counts as a major event outside Deterrent Mode.';

$string['detectprint'] = 'Block printing and saving as PDF';
$string['detectprint_desc'] = 'Hide exam content from print view and detect Ctrl+P / print attempts (major event)';
$string['detectprint_help'] = 'Applies anti-print CSS hiding questions if printing is triggered and detects Ctrl+P or browser print requests as a major event.';

$string['detectprintscreen'] = 'Detect PrintScreen key';
$string['detectprintscreen_desc'] = 'Immediately blur exam questions and warn when PrintScreen is pressed (major event)';
$string['detectprintscreen_help'] = 'Immediately blurs question content and displays a modal warning when the PrintScreen key is detected by the browser. Note: OS-level capture tools cannot be detected from a standard browser.';

$string['detectdevtools'] = 'Detect Developer Tools shortcuts and show console notice';
$string['detectdevtools_desc'] = 'Block F12 / inspection shortcuts and display a styled academic integrity notice in the browser console (major event)';
$string['detectdevtools_help'] = 'Blocks common inspection shortcuts (F12, Ctrl+Shift+I/J/C, Ctrl+U) and prints a polite academic integrity message inside the browser console.';

$string['detectoverlays'] = 'Detect injected floating extension panels';
$string['detectoverlays_desc'] = 'Watch for suspicious fixed overlays injected into the page DOM (major event)';
$string['detectoverlays_help'] = 'Uses a lightweight DOM heuristic to hide and flag large fixed panels injected by third-party browser extensions (such as floating AI assistants). Does not collect extension names or DOM dumps.';

// Group 2 fields & help.
$string['requirefullscreen'] = 'Require fullscreen mode';
$string['requirefullscreen_desc'] = 'Require fullscreen during the attempt with guided re-entry across quiz pages';
$string['requirefullscreen_help'] = 'Requires the student to enter fullscreen before starting and maintain it during the attempt. Navigating between pages of a multipage quiz offers a neutral one-click re-entry prompt without penalising the student.';

$string['detectfocus'] = 'Detect tab switch or window focus loss';
$string['detectfocus_desc'] = 'Warn when the student leaves the exam tab or window beyond the grace margin (major event)';
$string['detectfocus_help'] = 'Detects when the exam tab becomes hidden or loses window focus for longer than the configured grace seconds. Brief OS notifications shorter than the margin are ignored.';

$string['focusgrace'] = 'Focus loss grace margin (seconds)';
$string['focusgrace_help'] = 'Seconds allowed before a brief loss of focus (such as a system notification) counts as an incident. Allowed range: 0 to 60 seconds.';

$string['detectinactivity'] = 'Detect prolonged inactivity';
$string['detectinactivity_desc'] = 'Show a calm reminder when no keyboard, mouse, or scroll activity is detected (informative, does not add violations)';
$string['detectinactivity_help'] = 'Displays a reminder modal if no interaction occurs for the configured number of seconds. Never adds a countable violation; logged informatively if incident logging is enabled.';

$string['inactivityseconds'] = 'Inactivity threshold (seconds)';
$string['inactivityseconds_help'] = 'Seconds without user interaction before showing the inactivity reminder. Default: 15 seconds (range: 5 to 300 seconds).';

$string['detectsession'] = 'Detect simultaneous duplicate sessions';
$string['detectsession_desc'] = 'Verify on the server that only one active browser tab/session is accessing the attempt (major event)';
$string['detectsession_help'] = 'Uses a per-tab token validated on the server to detect if the same active attempt is opened simultaneously in two tabs or browsers. Requires incident logging to be enabled.';

$string['heartbeatinterval'] = 'Server heartbeat interval (seconds)';
$string['heartbeatinterval_help'] = 'Frequency of integrity heartbeats sent to the server (range: 10 to 60 seconds). Prolonged communication loss logs a technical alert for the teacher without ever expelling the student.';

// Group 3 fields & help.
$string['initialgrace'] = 'Educational initial grace';
$string['initialgrace_desc'] = 'First major detection warns and logs without deducting an opportunity';
$string['initialgrace_help'] = 'When enabled, the first major incident displays a clear warning and is recorded as "Initial grace" without incrementing the active violation count. Subsequent major events count normally.';

$string['maxwarnings'] = 'Maximum active violations';
$string['maxwarnings_help'] = 'Maximum number of active violations allowed per attempt (0 = unlimited). Counter belongs to each individual attempt and restarts at 0 on a new attempt.';

$string['autoclose'] = 'Auto-submit attempt when limit is reached';
$string['autoclose_desc'] = 'Automatically submit and grade saved answers on the server (never forces a 0 grade)';
$string['autoclose_help'] = 'When enabled and active violations reach the maximum limit, the server automatically submits the attempt grading all saved answers and redirects the student to the review page according to Moodle quiz review options. It never forces a 0 grade.';

// Group 4 fields & help.
$string['message_empty_placeholder'] = 'Leave blank to use automatic language default (EN/ES)';

$string['preflightmessage'] = 'Pre-attempt screen message';
$string['preflightmessage_help'] = 'Optional custom message shown before starting the attempt. Leave blank to automatically display the built-in message in the student\'s language. Supports Moodle Multi-lang filters.';

$string['modalmessage'] = 'Warning modal message';
$string['modalmessage_help'] = 'Optional custom text displayed inside major incident modals. Leave blank to automatically use the default calm message in the student\'s language.';

$string['inactivitymessage'] = 'Inactivity reminder message';
$string['inactivitymessage_help'] = 'Optional custom text displayed when prolonged inactivity is detected. Leave blank to use the default translated text.';

$string['consolemessage'] = 'Browser console message';
$string['consolemessage_help'] = 'Optional custom deterrent message printed inside the browser developer console. Leave blank to use the default translated text.';

$string['technical_honesty_note'] = 'Technical note: Browser-based detections are indicative deterrents designed to discourage opportunistic behaviour in standard desktop Chrome. They do not detect external devices or OS-level capture tools and do not replace invigilated environments or kiosk browsers such as Safe Exam Browser (SEB).';
$string['validation_range'] = 'Value must be between {$a->min} and {$a->max}.';

// Quiz view & navigation.
$string['nav_report'] = 'ExamGuardian';
$string['quiz_view_description'] = 'This quiz uses ExamGuardian supervision rules. Before starting, you will review the active conditions and complete a quick technical check.';
$string['view_report_link'] = 'View ExamGuardian incident dashboard';
$string['view_historical_report_link'] = 'View historical ExamGuardian incident data';

// Dynamic rule summary bullets (preflight & modal reminder).
$string['rule_summary_fullscreen'] = 'Maintain fullscreen mode throughout the attempt (guided re-entry across pages).';
$string['rule_summary_focus'] = 'Stay on the exam tab/window (grace margin: {$a} s for brief notifications).';
$string['rule_summary_content'] = 'Do not copy, cut, right-click, or extract question text (answer boxes and drag-and-drop questions work normally).';
$string['rule_summary_paste'] = 'Do not paste external text into open answer fields.';
$string['rule_summary_print_capture'] = 'Printing, saving as PDF, and screen capture keys are restricted.';
$string['rule_summary_devtools'] = 'Browser developer tools and inspection shortcuts are restricted.';
$string['rule_summary_overlays'] = 'Floating overlays injected by third-party extensions are restricted.';
$string['rule_summary_inactivity'] = 'An informative reminder appears after {$a} s of inactivity (does not count as a violation).';
$string['rule_summary_session'] = 'Only one active tab/session per attempt is allowed.';

// Default bilingual messages.
$string['default_preflightmessage'] = 'This assessment applies ExamGuardian academic integrity measures to ensure fair conditions for all students. Please review the active rules below before starting:';
$string['default_modalmessage'] = 'Please remain within the assessment environment and follow the active rules to continue your attempt normally.';
$string['default_inactivitymessage'] = 'Inactivity has been detected during this assessment that could be considered suspicious. Please resume your activity as soon as possible.';
$string['default_consolemessage'] = 'You are taking a supervised assessment in Moodle. Using browser developer tools during this quiz is discouraged by the course academic integrity rules and may be logged for teacher review.';

// Preflight screen.
$string['preflight_title'] = 'Supervision conditions — ExamGuardian';
$string['preflight_limit_none'] = 'Violations are not counted toward automatic submission in this quiz.';
$string['preflight_limit_warning_only'] = 'Configured reference limit: {$a} active notices (your attempt will not be automatically closed, but teachers can review incidents).';
$string['preflight_limit_autoclose'] = 'Configured limit: {$a} active notices. If this limit is reached, your attempt will be automatically submitted preserving all your saved answers.';
$string['preflight_initial_grace_note'] = 'Initial educational grace is enabled: your first notice warns you without deducting an opportunity.';
$string['preflight_privacy_logging_on'] = 'Data notice: If a supervised event occurs, only the timestamp, event type, time away (if applicable), and any optional note you submit are stored for teacher review. No device fingerprints, clipboard contents, or extension names are recorded. Records are automatically deleted if the attempt or quiz is removed.';
$string['preflight_privacy_logging_off'] = 'Data notice: Incident logging is disabled for this quiz. No personal incident records are stored in Moodle\'s database.';
$string['preflight_check_js'] = 'JavaScript and connection ready';
$string['preflight_check_focus'] = 'Exam window active in foreground';
$string['preflight_check_fullscreen'] = 'Fullscreen mode active';
$string['preflight_enable_fullscreen'] = 'Enable fullscreen';
$string['preflight_status_ok'] = 'Ready';
$string['preflight_status_pending'] = 'Pending';
$string['preflight_ack_checkbox'] = 'I have read and understood the supervision rules and data notice for this assessment.';
$string['preflight_ack_required'] = 'Please confirm that you have read the assessment conditions before starting.';
$string['noscript_warning'] = 'JavaScript is disabled or blocked in your browser. Please enable JavaScript and reload this page to take the supervised quiz.';
$string['preview_mode_badge'] = 'Teacher preview mode: ExamGuardian restrictions and logging are bypassed during preview.';

// Active attempt notices & modals.
$string['minor_notice_title'] = 'Action restricted';
$string['minor_nocount_badge'] = 'Reminder';
$string['minor_nocount_note'] = 'This reminder does not deduct any opportunities.';
$string['minor_msg_right_click'] = 'The right-click context menu is disabled during this assessment.';
$string['minor_msg_selection'] = 'Selecting or dragging question text is disabled during this assessment.';
$string['minor_msg_paste'] = 'Pasting external text into answer boxes is disabled during this assessment.';
$string['btn_understood'] = 'Understood';

$string['modal_title_warning'] = 'Supervision notice';
$string['modal_title_grace'] = 'First notice (initial grace)';
$string['modal_title_deterrent'] = 'Assessment rules reminder';
$string['modal_title_closed'] = 'Attempt submitted automatically';
$string['modal_title_inactivity'] = 'Inactivity reminder';
$string['modal_title_fullscreen_reentry'] = 'Fullscreen mode required';
$string['modal_title_network'] = 'Connection interruption detected';

$string['modal_badge_grace'] = 'Initial grace · 0 deducted';
$string['modal_badge_deterrent'] = 'Informative';
$string['modal_badge_closed'] = 'Limit reached';
$string['modal_badge_inactivity'] = 'Does not deduct';
$string['modal_badge_reentry'] = 'No penalty';
$string['modal_badge_network'] = 'Technical notice';
$string['modal_badge_counter'] = 'Notice {$a->current} of {$a->max}';

$string['modal_body_grace'] = 'We detected an event outside the assessment rules. This first notice does not deduct any opportunities. Click "Return to test" to continue.';
$string['modal_body_deterrent'] = 'Please remember to follow the assessment rules. This reminder does not penalise or close your attempt.';
$string['modal_body_remaining'] = 'Notice {$a->current} of {$a->max} recorded. You have {$a->remaining} remaining opportunity/opportunities before the attempt is automatically submitted preserving your saved answers.';
$string['modal_body_no_autoclose'] = 'Notice {$a->current} of {$a->max} recorded. Your attempt remains open and teachers can review this notice.';
$string['modal_body_closed'] = 'The configured limit of notices has been reached. Your attempt has been automatically submitted keeping all your saved answers. Click "Continue" to go to the attempt review page.';
$string['modal_body_reentry'] = 'To continue viewing this quiz page, please re-enter fullscreen mode. Changing pages does not count as a violation.';
$string['modal_body_network'] = 'We could not reach the Moodle server for a moment. Your attempt has NOT been closed—please check your internet connection and click "Return to test".';

$string['btn_return_test'] = 'Return to test';
$string['btn_continue_review'] = 'Continue';
$string['btn_reenter_fullscreen'] = 'Return to fullscreen';
$string['btn_submit_and_return'] = 'Send note and return to test';

$string['justification_link'] = 'Do you think this was an error?';
$string['justification_label'] = 'Optional brief note for your teacher';
$string['justification_placeholder'] = 'Briefly describe the technical or environment reason (e.g. system notification)...';
$string['justification_timer_note'] = 'The quiz timer keeps running while you write. You may return to the test now and speak with your teacher afterwards.';
$string['justification_art9_note'] = 'Describe only the technical or environmental reason. Do not include medical, health, or sensitive personal data; use official institutional channels if needed.';

// Event labels & statuses.
$string['event_focus_loss'] = 'Tab switch / focus loss';
$string['event_fullscreen_exit'] = 'Exited fullscreen mode';
$string['event_copy_cut'] = 'Copy / Cut outside answer fields';
$string['event_print'] = 'Print / Save as PDF attempt';
$string['event_printscreen'] = 'PrintScreen key detected';
$string['event_devtools'] = 'Developer tools shortcut';
$string['event_overlay'] = 'Floating external overlay detected';
$string['event_duplicate_session'] = 'Simultaneous duplicate session';
$string['event_inactivity'] = 'Prolonged inactivity';
$string['event_right_click'] = 'Right-click menu blocked';
$string['event_selection'] = 'Text selection / drag blocked';
$string['event_paste'] = 'Paste blocked';
$string['event_heartbeat_lost'] = 'Heartbeat / script interruption (technical alert)';

$string['status_active'] = 'Active';
$string['status_grace'] = 'Initial grace';
$string['status_cancelled'] = 'Cancelled by teacher';
$string['status_info'] = 'Informative';
$string['status_technical'] = 'Technical alert';

// Teacher incident dashboard.
$string['report_title'] = 'ExamGuardian incident dashboard';
$string['report_current_config'] = 'Current configuration';
$string['report_limit_label'] = 'Limit: {$a}';
$string['report_limit_none'] = 'No automatic limit';
$string['report_autoclose_on'] = 'Auto-submit ON';
$string['report_disabled_notice'] = 'ExamGuardian is currently disabled on this quiz. Historical incident records shown below remain available for review, CSV export, or deletion.';
$string['report_logging_off_notice'] = 'Incident logging is currently disabled on this quiz. Previously stored records remain visible below, while new attempts will not record incidents in the database.';
$string['report_empty'] = 'No incidents have been recorded for this quiz.';

$string['col_details'] = 'Details';
$string['col_student'] = 'Student';
$string['col_violations'] = 'Active violations';
$string['col_attempt'] = 'Attempt';
$string['col_last_incident'] = 'Last incident';
$string['col_datetime'] = 'Date and time';
$string['col_event'] = 'Detected event';
$string['col_duration'] = 'Time away';
$string['col_status'] = 'Status';
$string['col_justification'] = 'Student note';
$string['col_action'] = 'Action';
$string['col_cancelled_by'] = 'Cancelled by';

$string['level_limit_reached'] = 'Limit reached';
$string['level_near_limit'] = 'Near limit';
$string['level_low_info'] = 'Low / Informative';
$string['badge_autoclosed'] = 'Auto-submitted';
$string['attempt_number'] = 'Attempt {$a}';
$string['duration_seconds'] = '{$a} s';
$string['toggle_details'] = 'Toggle incident details';
$string['cancel_incident_btn'] = 'Cancel / discount violation';
$string['cancelledby_anonymised'] = 'Former teacher (anonymised)';

$string['export_csv'] = 'Export CSV';
$string['purge_all_data'] = 'Delete all incident data';
$string['purge_confirm_title'] = 'Delete all incident data?';
$string['purge_confirm_body'] = 'This will permanently delete all ExamGuardian incident records and supervision states stored for this quiz. Quiz settings will be preserved. This action cannot be undone.';
$string['purge_confirm_yes'] = 'Delete all data';

$string['autoclosenotenabled'] = 'Automatic attempt submission is not enabled for this quiz.';

// Moodle Privacy API metadata strings.
$string['privacy:metadata:quizaccess_examguardian'] = 'Stores ExamGuardian configuration per quiz, including the ID of the user who last modified the settings.';
$string['privacy:metadata:quizaccess_examguardian:quizid'] = 'The ID of the quiz.';
$string['privacy:metadata:quizaccess_examguardian:usermodified'] = 'The ID of the teacher who last modified the ExamGuardian quiz settings.';
$string['privacy:metadata:quizaccess_examguardian:timemodified'] = 'The time when the settings were last modified.';

$string['privacy:metadata:quizaccess_examguardian_att'] = 'Stores minimal technical supervision state per quiz attempt when incident logging is enabled.';
$string['privacy:metadata:quizaccess_examguardian_att:quizid'] = 'The ID of the quiz.';
$string['privacy:metadata:quizaccess_examguardian_att:attemptid'] = 'The ID of the quiz attempt.';
$string['privacy:metadata:quizaccess_examguardian_att:userid'] = 'The ID of the student taking the attempt.';
$string['privacy:metadata:quizaccess_examguardian_att:lastheartbeat'] = 'The timestamp of the last integrity heartbeat received.';
$string['privacy:metadata:quizaccess_examguardian_att:autoclosed'] = 'Whether the attempt was automatically submitted upon reaching the violation limit.';
$string['privacy:metadata:quizaccess_examguardian_att:timecreated'] = 'The time when attempt supervision started.';
$string['privacy:metadata:quizaccess_examguardian_att:timemodified'] = 'The time when supervision state was last updated.';

$string['privacy:metadata:quizaccess_examguardian_log'] = 'Stores minimal supervision incident records per quiz attempt when incident logging is enabled.';
$string['privacy:metadata:quizaccess_examguardian_log:quizid'] = 'The ID of the quiz.';
$string['privacy:metadata:quizaccess_examguardian_log:attemptid'] = 'The ID of the quiz attempt.';
$string['privacy:metadata:quizaccess_examguardian_log:userid'] = 'The ID of the student associated with the incident.';
$string['privacy:metadata:quizaccess_examguardian_log:eventtype'] = 'The categorised code of the detected supervision event.';
$string['privacy:metadata:quizaccess_examguardian_log:severity'] = 'The severity level of the event (minor, major, or technical).';
$string['privacy:metadata:quizaccess_examguardian_log:status'] = 'The status of the incident (active, initial grace, cancelled by teacher, informative, or technical alert).';
$string['privacy:metadata:quizaccess_examguardian_log:duration'] = 'Optional duration in seconds away from the exam or inactive.';
$string['privacy:metadata:quizaccess_examguardian_log:justification'] = 'Optional brief plain-text note submitted by the student (maximum 300 characters).';
$string['privacy:metadata:quizaccess_examguardian_log:cancelledby'] = 'The ID of the teacher who cancelled/discounted the violation (anonymised to 0 if the teacher account is deleted).';
$string['privacy:metadata:quizaccess_examguardian_log:timecancelled'] = 'The timestamp when a teacher cancelled the violation.';
$string['privacy:metadata:quizaccess_examguardian_log:timecreated'] = 'The exact timestamp when the incident was recorded.';
