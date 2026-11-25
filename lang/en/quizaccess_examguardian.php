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

// Capabilities (admin/teacher facing).
$string['examguardian:configure'] = 'Configure ExamGuardian settings on a quiz';
$string['examguardian:manageincidents'] = 'Cancel ExamGuardian violations and purge incident logs';
$string['examguardian:viewreports'] = 'View and export ExamGuardian incident reports';

// Global administration settings.
$string['admin_default_mode_desc'] = 'Default quick mode preselected when creating a new quiz. Teachers can freely adjust every setting per quiz.';
$string['admin_defaults_desc'] = 'Values configured here serve solely as defaults for new quizzes. Teachers retain full freedom to modify any option in their own quizzes.';
$string['admin_defaults_heading'] = 'Default settings for new quizzes';
$string['admin_messages_bilingual_note'] = 'Leave any message blank to automatically use the built-in translated text in the student\'s active language (English / Spanish).';

// Quiz settings form: header, intro, master switch, and modes (teacher facing).
$string['section_header'] = 'Anti-cheating detectors (ExamGuardian)';
$string['section_intro'] = 'In this section you can enable supervision features that make cheating harder during this exam, such as detecting attempts to copy question text into an AI tool, switching tabs or windows to look up information, printing the quiz, taking a screenshot, etc.';

$string['enabled'] = 'Enable anti-cheating features in this quiz';
$string['enabled_help'] = 'If you enable this option, the system will detect possible actions a student may perform to attempt to cheat during the exam.';

$string['mode_intro'] = 'Configure which detection methods you want to enable for this quiz. Choose one of the three preset modes below, or adjust each option manually.';
$string['mode_selector_label'] = 'Supervision mode';
$string['mode_recommended_badge'] = 'Recommended';
$string['mode_custom'] = 'Customised';

$string['mode_deterrent'] = 'Deterrent Mode';
$string['mode_deterrent_short'] = 'Reminders only, no penalties';
$string['mode_deterrent_help'] = "This mode displays messages to the student when a cheating attempt is detected.\n\nSome advanced detectors are disabled.\n\nNo penalties are applied; it only displays messages.";

$string['mode_balanced'] = 'Balanced Mode';
$string['mode_balanced_short'] = 'Key detectors with margin';
$string['mode_balanced_help'] = "This mode includes advanced detectors and settings that give the student a courtesy margin before any penalties apply.";

$string['mode_strict'] = 'Strict Mode';
$string['mode_strict_short'] = 'All detectors enabled';
$string['mode_strict_help'] = "All detectors are active.\n\nIf the student reaches the maximum limit of cheating attempts, the attempt ends automatically submitting all answered questions.";

$string['overwrite_confirm_title'] = 'Replace customised settings?';
$string['overwrite_confirm_body'] = 'You have manually adjusted one or more ExamGuardian options. Switching modes will overwrite those custom values with the selected mode preset. Do you want to continue?';
$string['overwrite_confirm_yes'] = 'Apply mode';

$string['logincidents'] = 'Save log of incidents committed by students during an attempt.';
$string['logincidents_help'] = "Saves a minimal record of each incident (date and time, event type, time away, and any optional student note) so you can review it later in the teacher dashboard.\n\nIf disabled, notices still appear during the quiz, but nothing is saved in Moodle and no report will be available.";
$string['warning_volatile_autoclose'] = 'Notice: Incident logging is currently disabled while auto-submit is enabled. Because no personal incident data is stored in the database, the warning counter works only within the current browser session and will not appear in the teacher report.';

// Fine-tuning accordion group headings.
$string['group_content_prevention'] = '1. Content protection';
$string['group_environment_focus'] = '2. Exam environment and focus';
$string['group_limits_consequences'] = '3. Warning limits and consequences';
$string['group_custom_messages'] = '4. Customisable messages';

// Group 1 fields & help.
$string['detectrightclick'] = 'Block right-click menu';
$string['detectrightclick_help'] = "Prevents opening the browser context menu during the exam and shows a brief reminder.\n\nDoes not count as a major incident.";

$string['detectselection'] = 'Prevent selecting text or dragging content';
$string['detectselection_help'] = "Prevents the student from selecting question text or dragging images or other content into another window.\n\nDoes not apply to open writing or drag-and-drop questions.\n\nDoes not count as a major incident.";

$string['detectpaste'] = 'Prevent pasting text into open answers';
$string['detectpaste_help'] = "Prevents pasting external text into student answer fields and displays a brief reminder.\n\nDoes not count as a major incident.";

$string['detectcopycut'] = 'Detect copying or cutting (Ctrl+C / Ctrl+X)';
$string['detectcopycut_help'] = "Prevents the student from copying or cutting question content.\n\nDoes not apply to text inside writing answer fields.\n\nCounts as a major incident.";

$string['detectprint'] = 'Block printing or saving the page';
$string['detectprint_help'] = "Hides exam content in print view and detects Ctrl+P or browser print/save requests.\n\nCounts as a major incident.";

$string['detectprintscreen'] = 'Detect screenshots (PrintScreen)';
$string['detectprintscreen_help'] = "Immediately blurs exam questions and shows a warning modal when the PrintScreen key is pressed.\n\nNote: Operating system capture tools cannot be detected from a standard browser.\n\nThis option is recommended together with tab or window switch detection.\n\nCounts as a major incident.";

$string['detectdevtools'] = 'Block code inspection tools';
$string['detectdevtools_help'] = "Blocks common browser inspection shortcuts (F12, Ctrl+Shift+I/J/C, Ctrl+U) and prints a polite academic integrity message inside the browser console.\n\nCounts as a major incident.";

$string['detectoverlays'] = 'Detect floating extension panels (e.g. AI assistants)';
$string['detectoverlays_help'] = "Hides and flags large floating panels injected into the page by third-party browser extensions (such as AI assistants).\n\nDoes not collect extension names or page dumps.\n\nCounts as a major incident.";

// Group 2 fields & help.
$string['requirefullscreen'] = 'Require fullscreen during the exam';
$string['requirefullscreen_help'] = "Prompts the student to enter fullscreen upon opening the exam and maintain it during the attempt.\n\nNavigating between pages offers a neutral one-click re-entry prompt without penalty.\n\nCounts as a major incident.";

$string['detectfocus'] = 'Detect tab or window switching';
$string['detectfocus_help'] = "Detects when the student switches tabs or leaves the exam window for longer than the configured courtesy margin.\n\nBrief system notifications shorter than the margin are ignored.\n\nCounts as a major incident.";

$string['focusgrace'] = 'Courtesy margin (seconds)';
$string['focusgrace_help'] = "Seconds allowed before a brief loss of focus (such as an operating system notification) counts as an incident.\n\nAllowed range: 0 to 60 seconds.";

$string['detectinactivity'] = 'Detect prolonged inactivity';
$string['detectinactivity_help'] = "Shows a calm reminder if no keyboard, mouse, or scroll activity occurs for the configured time.\n\nRecorded informatively if incident logging is enabled.\n\nDoes not count as a major incident.";

$string['inactivityseconds'] = 'Inactivity time (seconds)';
$string['inactivityseconds_help'] = "Seconds without user interaction before showing the inactivity reminder.\n\nDefault: 15 seconds (range: 5 to 300 seconds).";

$string['detectsession'] = 'Prevent opening the exam in multiple tabs or devices at once';
$string['detectsession_help'] = "Verifies on the server that only one active browser tab or session is accessing the same attempt simultaneously.\n\nRequires incident logging to be enabled.\n\nCounts as a major incident.";

$string['heartbeatinterval'] = 'Periodic connection check (seconds)';
$string['heartbeatinterval_help'] = "Frequency of integrity connection checks sent to the server (range: 10 to 60 seconds).\n\nProlonged disconnection logs a technical alert for the teacher without ever expelling the student.";

// Group 3 fields & help.
$string['initialgrace'] = 'First notice without penalty';
$string['initialgrace_help'] = "When enabled, the first major notice warns the student and is recorded as \"Initial grace\" without counting toward the warning limit.\n\nSubsequent major notices count normally.";

$string['maxwarnings'] = 'Maximum warnings allowed';
$string['maxwarnings_help'] = "Maximum number of active notices allowed per attempt (0 = unlimited).\n\nThe counter belongs to each individual attempt and restarts at 0 on a new attempt.";

$string['autoclose'] = 'Auto-submit exam when limit is reached';
$string['autoclose_help'] = "When enabled and active notices reach the maximum limit, the server automatically submits the attempt grading all saved answers and redirects to the review page according to Moodle quiz settings.\n\nIt never forces a 0 grade.";

// Group 4 fields & help (5 editable messages).
$string['preflightmessage'] = 'Pre-attempt screen message';
$string['preflightmessage_help'] = "Message shown before starting the attempt.\n\nLeave unchanged (or blank) to automatically display the default text in each student's language (English / Spanish). Supports Moodle Multi-lang filters.";

$string['modalmessage'] = 'Warning modal message';
$string['modalmessage_help'] = "Text displayed inside major incident modals.\n\nLeave unchanged (or blank) to automatically use the default message in each student's language.";

$string['inactivitymessage'] = 'Inactivity reminder message';
$string['inactivitymessage_help'] = "Text displayed when prolonged inactivity is detected.\n\nLeave unchanged (or blank) to automatically use the default text in each student's language.";

$string['closedmessage'] = 'Message when warning limit is reached';
$string['closedmessage_help'] = "Text displayed when the maximum warning limit is reached and the attempt is submitted automatically.\n\nLeave unchanged (or blank) to automatically use the default text in each student's language.";

$string['consolemessage'] = 'Browser console message';
$string['consolemessage_help'] = "Polite academic integrity notice printed inside the browser developer console.\n\nLeave unchanged (or blank) to automatically use the default text in each student's language.";

$string['technical_honesty_note'] = 'Technical note: Browser-based detections are indicative safeguards designed for modern desktop browsers (Chrome, Edge, Firefox, etc.). Support on mobile devices and tablets may be partial (for example, fullscreen mode is not supported on iPhone/iOS). They cannot detect external devices or operating system capture tools and do not replace invigilated environments or kiosk browsers such as Safe Exam Browser (SEB). This plugin does not record the screen, nor does it capture microphone audio or camera video.';
$string['validation_range'] = 'Value must be between {$a->min} and {$a->max}.';

// Quiz view & navigation (student-facing text kept strictly neutral without plugin brand).
$string['nav_report'] = 'ExamGuardian';
$string['quiz_view_description'] = 'This quiz applies exam supervision rules. Before starting, you will review the active conditions and complete a brief automatic check.';
$string['view_report_link'] = 'View ExamGuardian incident dashboard';
$string['view_historical_report_link'] = 'View historical ExamGuardian incident data';

// Dynamic rule summary bullets (student-facing, brand-free).
$string['rule_summary_fullscreen'] = 'Upon entering the exam, you will be asked to activate fullscreen mode with one click and keep it active (guided re-entry across pages without penalty).';
$string['rule_summary_focus'] = 'Stay on the exam tab and window (courtesy margin: {$a} s for brief notifications).';
$string['rule_summary_content'] = 'Do not copy, cut, right-click, or drag question text (answer boxes and drag-and-drop questions work normally).';
$string['rule_summary_paste'] = 'Do not paste external text into open answer fields.';
$string['rule_summary_print_capture'] = 'Printing, saving as PDF, and screen capture keys are restricted.';
$string['rule_summary_devtools'] = 'Browser code inspection tools and shortcuts are restricted.';
$string['rule_summary_overlays'] = 'Floating panels injected by third-party extensions are restricted.';
$string['rule_summary_inactivity'] = 'An informative reminder appears after {$a} s of inactivity (does not count as a violation).';
$string['rule_summary_session'] = 'Only one active browser tab or session per attempt is allowed.';

// Default bilingual messages (student-facing, strictly brand-free).
$string['default_preflightmessage'] = 'This assessment uses exam supervision measures to ensure fair conditions for all students. Please review the active rules below before starting:';
$string['default_modalmessage'] = 'Please remain within the exam environment and follow the active rules to continue your attempt normally.';
$string['default_inactivitymessage'] = 'Inactivity has been detected during this assessment that could be considered suspicious. Please resume your activity as soon as possible.';
$string['default_closedmessage'] = 'The maximum number of notices configured for this exam has been reached. Your attempt has been automatically submitted keeping all your saved answers. Click "Continue" to go to the attempt review page.';
$string['default_consolemessage'] = 'You are taking a supervised assessment in Moodle. Using browser developer tools during this quiz is discouraged by the course academic integrity rules and may be logged for teacher review.';
$string['console_warning_title'] = 'Exam Supervision Notice';

// Preflight screen (student-facing, brand-free except teacher-only preview badge).
$string['preflight_title'] = 'Exam supervision conditions';
$string['preflight_limit_none'] = 'Notices do not accumulate penalties or close the attempt automatically in this quiz.';
$string['preflight_limit_warning_only'] = 'Configured reference limit: {$a} active notices (your attempt will not be automatically closed, but teachers can review incidents).';
$string['preflight_limit_autoclose'] = 'Configured limit: {$a} active notices. If this limit is reached, your attempt will be automatically submitted preserving all your saved answers.';
$string['preflight_initial_grace_note'] = 'First notice without penalty is enabled: your first notice warns you without counting toward the limit.';
$string['preflight_privacy_logging_on'] = 'Data notice: If a supervised event occurs, only the date and time, event type, time away (if applicable), and any optional brief note you submit are stored for teacher review. No device fingerprints, clipboard contents, or extension names are recorded. Records are automatically deleted if the attempt or quiz is removed.';
$string['preflight_privacy_logging_off'] = 'Data notice: Incident logging is disabled for this quiz. No personal incident records are stored in Moodle\'s database.';
$string['preflight_check_js'] = 'JavaScript and connection ready';
$string['preflight_check_focus'] = 'Exam window active in foreground';
$string['preflight_status_ok'] = 'Ready';
$string['preflight_status_pending'] = 'Pending';
$string['preflight_ack_checkbox'] = 'I have read and understood the exam supervision rules and data notice for this assessment.';
$string['preflight_ack_required'] = 'Please confirm that you have read the assessment conditions before starting.';
$string['noscript_warning'] = 'JavaScript is disabled or blocked in your browser. Please enable JavaScript and reload this page to take this supervised quiz.';
$string['preview_mode_badge'] = 'Teacher preview mode: ExamGuardian restrictions and logging are bypassed during preview.';
$string['preview_mode_notice'] = 'Teacher preview mode: ExamGuardian restrictions and incident logging are disabled for your role during preview. To test student blocks and modals, log in with a student account.';

// Active attempt & review notices and modals (student-facing, strictly brand-free).
$string['minor_notice_title'] = 'Action restricted';
$string['minor_nocount_badge'] = 'Reminder';
$string['minor_nocount_note'] = 'This reminder does not deduct any opportunities.';
$string['minor_msg_right_click'] = 'The right-click context menu is disabled during this assessment.';
$string['minor_msg_selection'] = 'Selecting or dragging question text is disabled during this assessment.';
$string['minor_msg_paste'] = 'Pasting external text into answer boxes is disabled during this assessment.';
$string['review_copy_blocked'] = 'You cannot copy this information.';
$string['btn_understood'] = 'Understood';

$string['modal_title_warning'] = 'Supervision notice';
$string['modal_title_grace'] = 'First notice (no penalty)';
$string['modal_title_deterrent'] = 'Assessment rules reminder';
$string['modal_title_closed'] = 'Attempt submitted automatically';
$string['modal_title_inactivity'] = 'Inactivity reminder';
$string['modal_title_fullscreen_reentry'] = 'Fullscreen mode required';
$string['modal_title_network'] = 'Connection interruption detected';

$string['modal_badge_grace'] = 'First notice · 0 deducted';
$string['modal_badge_deterrent'] = 'Informative';
$string['modal_badge_closed'] = 'Limit reached';
$string['modal_badge_inactivity'] = 'Does not deduct';
$string['modal_badge_reentry'] = 'No penalty';
$string['modal_badge_network'] = 'Technical notice';
$string['modal_badge_counter'] = 'Notice {$a->current} of {$a->max}';

$string['modal_body_grace'] = 'We detected an event outside the assessment rules. This first notice does not count toward the limit. Click "Return to test" to continue.';
$string['modal_body_deterrent'] = 'Please remember to follow the assessment rules. This reminder does not penalise or close your attempt.';
$string['modal_body_remaining'] = 'Notice {$a->current} of {$a->max} recorded. You have {$a->remaining} remaining opportunity/opportunities before the attempt is automatically submitted preserving your saved answers.';
$string['modal_body_no_autoclose'] = 'Notice {$a->current} of {$a->max} recorded. Your attempt remains open and teachers can review this notice.';
$string['modal_body_closed'] = 'The maximum number of notices configured for this exam has been reached. Your attempt has been automatically submitted keeping all your saved answers. Click "Continue" to go to the attempt review page.';
$string['modal_body_reentry'] = 'To view the exam questions, please activate fullscreen mode. Starting or changing pages does not count as a violation.';
$string['modal_body_network'] = 'We could not reach the Moodle server for a moment. Your attempt has NOT been closed—please check your internet connection and click "Return to test".';

$string['btn_return_test'] = 'Return to test';
$string['btn_continue_review'] = 'Continue';
$string['btn_enter_fullscreen_continue'] = 'Enable fullscreen and continue';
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
$string['event_print'] = 'Print / Save page attempt';
$string['event_printscreen'] = 'PrintScreen key detected';
$string['event_devtools'] = 'Code inspection shortcut';
$string['event_overlay'] = 'Floating external overlay detected';
$string['event_duplicate_session'] = 'Simultaneous duplicate session';
$string['event_inactivity'] = 'Prolonged inactivity';
$string['event_right_click'] = 'Right-click menu blocked';
$string['event_selection'] = 'Text selection / drag blocked';
$string['event_paste'] = 'Paste blocked';
$string['event_heartbeat_lost'] = 'Connection / script interruption (technical alert)';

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
