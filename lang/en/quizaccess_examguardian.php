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
$string['examguardian:manageincidents'] = 'Cancel ExamGuardian incidents and purge incident logs';
$string['examguardian:receivenotifications'] = 'Receive ExamGuardian notifications when a student reaches the incident limit';
$string['examguardian:viewreports'] = 'View and export ExamGuardian incident reports';

// Message provider.
$string['messageprovider:limit_reached'] = 'Notification when a student reaches the ExamGuardian incident limit';

// Global administration settings.
$string['admin_default_mode_desc'] = 'Default quick mode preselected when creating a new quiz. Teachers can freely adjust every setting per quiz.';
$string['admin_defaults_desc'] = 'Values configured here serve solely as defaults for new quizzes. Teachers retain full freedom to modify any option in their own quizzes.';
$string['admin_defaults_heading'] = 'Default settings for new quizzes';
$string['admin_messages_bilingual_note'] = 'Leave any message blank to automatically use the built-in translated text in the student\'s active language (English / Spanish).';
$string['admin_retention_heading'] = 'Automatic data retention and cleanup (GDPR)';
$string['admin_retention_desc'] = 'Configure the maximum retention period for incident logs. Moodle\'s scheduled task will automatically delete records older than this period in batches.';
$string['retentiondays'] = 'Retain incident logs for (days)';
$string['retentiondays_help'] = 'Number of days after which incident logs and supervision states from finished attempts are automatically deleted. Set to 0 to disable automatic age-based cleanup (data is still deleted when the attempt or exam is deleted). Default: 180 days.';
$string['task_cleanup_incidents'] = 'Clean up expired ExamGuardian incident logs';

// Quiz settings form: header, intro, master switch, and modes (teacher facing).
$string['section_header'] = 'Exam incident detectors - academic integrity (ExamGuardian)';
$string['section_intro'] = 'In this section you can enable automatic detection features to help prevent cheating during the exam, such as detecting attempts to copy questions into an AI tool, switching tabs or windows, printing the quiz, or taking screenshots.';

$string['enabled'] = 'Enable exam incident detectors and academic integrity in this quiz';
$string['enabled_help'] = 'If you enable this option, the system will detect possible actions a student may perform to attempt to cheat during the exam.';

$string['mode_intro'] = 'Configure which detection methods you want to enable for this quiz. Choose one of the three preset modes below, or adjust each option manually.';
$string['mode_selector_label'] = 'Supervision mode';
$string['mode_recommended_badge'] = 'Recommended';
$string['mode_custom'] = 'Customised';

$string['mode_deterrent'] = 'Deterrent Mode';
$string['mode_deterrent_short'] = 'On-screen reminders only, no penalties';
$string['mode_deterrent_help'] = "This mode displays messages to the student when a cheating attempt is detected.\n\nSome advanced detectors are disabled.\n\nNo penalties are applied; it only displays messages.";

$string['mode_balanced'] = 'Balanced Mode';
$string['mode_balanced_short'] = 'Key detectors with margin and teacher alert if the limit is reached';
$string['mode_balanced_help'] = "This mode includes the main detectors and settings that give the student a courtesy margin.\n\nWhen the allowed incident limit is reached, the student can continue the exam, but an automatic notification is sent to the teacher.";

$string['mode_strict'] = 'Strict Mode';
$string['mode_strict_short'] = 'All detectors, teacher alert, and auto-submit if the limit is reached';
$string['mode_strict_help'] = "All detectors are active.\n\nIf the student reaches the maximum limit of cheating attempts, the teacher is notified and the attempt ends automatically submitting all answered questions.";

$string['overwrite_confirm_title'] = 'Replace customised settings?';
$string['overwrite_confirm_body'] = 'You have manually adjusted one or more ExamGuardian options. Switching modes will overwrite those custom values with the selected mode preset. Do you want to continue?';
$string['overwrite_confirm_yes'] = 'Apply mode';

$string['logincidents'] = 'Save log of incidents committed by students during an attempt.';
$string['logincidents_help'] = "Saves a minimal record of each incident (date and time, event type, time away, and any optional student note) so you can review it later in the teacher dashboard.\n\nIf disabled, notices still appear during the exam, but nothing is saved in Moodle and no report will be available.";
$string['warning_volatile_autoclose'] = 'Notice: Incident logging is currently disabled while auto-submit is enabled. Because no personal incident data is stored in the database, the incident counter works only within the current browser session and will not appear in the teacher report.';

// Fine-tuning accordion group headings.
$string['group_content_prevention'] = '1. Content protection';
$string['group_environment_focus'] = '2. Exam environment (windows and fullscreen)';
$string['group_limits_consequences'] = '3. Incident limits and consequences';
$string['group_custom_messages'] = '4. Customisable messages';

// Group 1 fields & help.
$string['detectrightclick'] = 'Block right-click menu';
$string['detectrightclick_help'] = "Prevents opening the browser context menu during the exam and shows a brief reminder.\n\nDoes not count as a major incident.";

$string['detectselection'] = 'Prevent selecting text or dragging content';
$string['detectselection_help'] = "Prevents the student from selecting question text or dragging images or other content into another window.\n\nDoes not apply to open writing or drag-and-drop questions.\n\nDoes not count as a major incident.";

$string['detectpaste'] = 'Prevent pasting text into open answers';
$string['detectpaste_help'] = "Prevents pasting external text into student answer fields and displays a brief reminder.\n\nDoes not count as a major incident.";

$string['detectcopycut'] = 'Detect copying or cutting (Ctrl+C / Ctrl+X)';
$string['detectcopycut_help'] = "Prevents the student from copying or cutting question content.\n\nDoes not apply to text inside writing answer fields.\n\nViolating this counts as a major incident.";

$string['detectprint'] = 'Block printing or saving the page';
$string['detectprint_help'] = "Hides exam content in print view and detects Ctrl+P or browser print/save requests.\n\nViolating this counts as a major incident.";

$string['detectprintscreen'] = 'Detect screenshots (PrintScreen)';
$string['detectprintscreen_help'] = "Immediately blurs exam questions and shows a warning modal when the PrintScreen key is pressed.\n\nNote: Operating system capture tools cannot be detected from a standard browser.\n\nThis option is recommended together with tab or window switch detection.\n\nViolating this counts as a major incident.";

$string['detectdevtools'] = 'Block code inspection tools';
$string['detectdevtools_help'] = "Blocks common browser inspection shortcuts (F12, Ctrl+Shift+I/J/C, Ctrl+U) and prints a polite academic integrity message inside the browser console.\n\nViolating this counts as a major incident.";

$string['detectoverlays'] = 'Detect floating extension panels (e.g. AI assistants)';
$string['detectoverlays_help'] = "Hides and flags large floating panels injected into the page by third-party browser extensions (such as AI assistants).\n\nDoes not collect extension names or page dumps.\n\nViolating this counts as a major incident.";

$string['detectagents'] = 'Detect automated browsers and AI agents';
$string['detectagents_help'] = "Detects technical signals of automated browsers (WebDriver, Playwright, Puppeteer, Selenium), autonomous browser AI agents, or tampering with exam functions during the attempt.\n\nDoes not collect device fingerprints, IP addresses, or lists of personal extensions.\n\nViolating this counts as a major incident.";

// Group 2 fields & help.
$string['requirefullscreen'] = 'Require fullscreen during the exam';
$string['requirefullscreen_help'] = "Only available when the exam Layout is set to show all questions on one page.\n\nPrompts the student to activate fullscreen upon entering the exam and maintain it throughout the entire attempt.\n\nViolating this counts as a major incident.";
$string['requirefullscreen_singlepage_note'] = 'Only available when the exam Layout is set to show all questions on one page.';

$string['detectfocus'] = 'Detect if the student switches window or tab';
$string['detectfocus_help'] = "This option requires the student to keep the exam window active.\n\nA student might try to use another application to take screenshots or look up information on the internet.\n\nViolating this counts as a major incident.";

$string['focusgrace'] = 'Courtesy time before showing notice (seconds)';
$string['focusgrace_help'] = "Time elapsed between detecting a tab switch and showing the message and saving the incident.\n\nThis margin may be helpful, for example, if the student dismisses an unexpected notification from another program.\n\nViolating this counts as a major incident.";

$string['detectinactivity'] = 'Detect prolonged inactivity';
$string['detectinactivity_help'] = "A student might be using another device to cheat, such as another computer to type questions or taking a photo with a mobile phone. This may indicate suspected cheating.\n\nThe system displays a friendly message.\n\nDoes not count as a major incident and is not saved in the incident log.";

$string['inactivityseconds'] = 'Inactivity time (seconds)';
$string['inactivityseconds_help'] = "Seconds without user interaction before showing the inactivity reminder.\n\nDefault: 15 seconds (range: 5 to 300 seconds).";

$string['detectsession'] = 'Prevent opening the exam in multiple tabs, windows, or devices at once';
$string['detectsession_help'] = "Verifies on the server that the student does not open the same exam attempt in multiple tabs, windows, or devices at once.\n\nRequires incident logging to be enabled.\n\nViolating this counts as a major incident.";

$string['heartbeatinterval'] = 'Periodic connection check (seconds)';
$string['heartbeatinterval_help'] = "Frequency of integrity connection checks sent to the server (range: 10 to 60 seconds).\n\nProlonged disconnection logs a technical alert for the teacher without ever expelling the student.";

// Group 3 fields & help.
$string['initialgrace'] = 'First incident without penalty';
$string['initialgrace_help'] = "The first message shown when an incident is detected does not count toward the incident total.\n\nIt works as a grace warning.";

$string['maxwarnings'] = 'Maximum incidents allowed';
$string['maxwarnings_help'] = "Maximum number of active incidents allowed per attempt (0 = unlimited).\n\nThe counter belongs to each individual attempt and restarts at 0 on a new attempt.";

$string['notifyteacher'] = 'Notify the teacher when the allowed incident limit is reached';
$string['notifyteacher_help'] = "Sends a single automatic notification to the course teachers (in Moodle and/or by email according to their preferences) when a student reaches the allowed incident limit in an attempt.\n\nThe alert includes a direct link to the incident dashboard without exposing sensitive data.";

$string['autoclose'] = 'Auto-submit exam when the allowed incident limit is reached';
$string['autoclose_help'] = "When enabled and active incidents reach the maximum limit, the server automatically submits the attempt grading all saved answers and redirects to the review page according to Moodle quiz settings.\n\nIt never forces a 0 grade.\n\nIf this option is disabled, the student will be able to finish the exam normally.";

// Group 4 fields & help (4 editable messages).
$string['preflightmessage'] = 'Pre-attempt screen message';
$string['preflightmessage_help'] = "Message shown before starting the attempt (also reused in the browser console).\n\nLeave unchanged (or blank) to automatically display the default text in each student's language (English / Spanish). Supports Moodle Multi-lang filters.";

$string['modalmessage'] = 'Incident warning modal message';
$string['modalmessage_help'] = "Text displayed inside major incident modals.\n\nLeave unchanged (or blank) to automatically use the default message in each student's language.";

$string['inactivitymessage'] = 'Inactivity reminder message';
$string['inactivitymessage_help'] = "Text displayed when prolonged inactivity is detected.\n\nLeave unchanged (or blank) to automatically use the default text in each student's language.";

$string['closedmessage'] = 'Message when incident limit is reached';
$string['closedmessage_help'] = "Text displayed when the maximum incident limit is reached and the attempt is submitted automatically.\n\nLeave unchanged (or blank) to automatically use the default text in each student's language.";

$string['consolemessage'] = 'Browser console message';
$string['consolemessage_help'] = "Academic integrity notice printed inside the browser developer console.";

$string['technical_honesty_note'] = "Technical note: Browser-based detections are indicative safeguards designed for modern desktop browsers (Chrome, Edge, Firefox, etc.). Support on mobile devices and tablets may be partial (for example, fullscreen mode is not supported on iPhone/iOS).\n\nThey cannot detect external devices or operating system capture tools and do not replace invigilated environments or kiosk browsers such as Safe Exam Browser (SEB).\n\nThis plugin does not record the screen, nor does it capture microphone audio or camera video.";
$string['validation_range'] = 'Value must be between {$a->min} and {$a->max}.';

// Quiz view & navigation (student-facing text kept strictly neutral without plugin brand).
$string['nav_report'] = 'ExamGuardian';
$string['quiz_view_description'] = 'This exam applies supervision rules. Before starting, you will review the active conditions and complete a brief automatic check.';
$string['view_report_link'] = 'View ExamGuardian incident dashboard';
$string['view_historical_report_link'] = 'View historical ExamGuardian incident data';

// Dynamic rule summary bullets (student-facing, brand-free).
$string['rule_summary_fullscreen'] = 'Upon entering the exam, you will be asked to activate fullscreen mode with one click and keep it active throughout the entire attempt.';
$string['rule_summary_focus'] = 'Stay on the exam tab and window. Opening another application or switching windows during the exam will count as a major incident.';
$string['rule_summary_content'] = 'Do not copy, cut, open the context menu, or drag question statements.';
$string['rule_summary_paste'] = 'Do not paste external text into open answer fields.';
$string['rule_summary_print'] = 'Do not print or save the page.';
$string['rule_summary_printscreen'] = 'Do not take screenshots.';
$string['rule_summary_devtools'] = 'Do not use browser code inspection tools.';
$string['rule_summary_overlays'] = 'Do not use external extensions such as AI assistants.';
$string['rule_summary_agents'] = 'Do not use automated browsers or autonomous AI agents to complete the exam.';
$string['rule_summary_inactivity'] = 'Inactivity detectors are active; stay active during the exam.';
$string['rule_summary_session'] = 'Do not open the exam in multiple tabs, windows, or devices at once.';

// Default bilingual messages (student-facing, strictly brand-free).
$string['default_preflightmessage'] = "Important: this exam includes techniques to detect potential cheating and ensure fair conditions for all students.\n\nBy taking this exam, you commit to acting with honesty and professional integrity, completing the work on your own without resorting to unauthorised assistance.\n\nReview the active rules before starting:";
$string['default_modalmessage'] = 'Please remain within the exam environment and follow the active rules to continue your attempt normally.';
$string['default_inactivitymessage'] = 'Inactivity has been detected during this exam that could be considered suspicious. Please resume your activity as soon as possible.';
$string['default_closedmessage'] = "The limit of detected academic integrity incidents for this exam has been reached.\n\nYour attempt has been automatically submitted keeping all your saved answers.\n\nClick \"Continue\" to go to the attempt review page.";
$string['default_consolemessage'] = "Important: this exam includes techniques to detect potential cheating and ensure fair conditions for all students.\n\nBy taking this exam, you commit to acting with honesty and professional integrity, completing the work on your own without resorting to unauthorised assistance.";
$string['console_warning_title'] = 'Exam Supervision Notice';

// Preflight screen (student-facing, brand-free except teacher-only preview badge).
$string['preflight_title'] = 'Exam supervision conditions';
$string['preflight_attention_title'] = 'Attention:';
$string['preflight_limit_none'] = 'Incidents do not accumulate penalties or close the attempt automatically in this exam.';
$string['preflight_limit_warning_only'] = 'If you commit {$a} of the incidents listed above, you may continue the exam, but it will be flagged for teacher review.';
$string['preflight_limit_autoclose'] = 'If you commit {$a} of the incidents listed above, your exam attempt will be automatically submitted, keeping all your saved answers.';
$string['preflight_initial_grace_note'] = 'First incident without penalty is enabled: your first detected incident warns you without counting toward the limit.';
$string['preflight_privacy_logging_on'] = 'Privacy notice: Detected incidents will be saved with the date and time, the event type, and the time away (if applicable). No device fingerprints or device data are stored.';
$string['preflight_privacy_logging_off'] = 'Privacy notice: Incident logging is disabled for this exam. No personal incident records are stored in Moodle\'s database.';
$string['preflight_check_js'] = 'JavaScript and connection ready';
$string['preflight_check_focus'] = 'Exam window active in foreground';
$string['preflight_check_agents'] = 'Standard browser without automation or AI agents';
$string['preflight_status_ok'] = 'Ready';
$string['preflight_status_failed'] = 'Inactive';
$string['preflight_status_pending'] = 'Pending';
$string['preflight_ack_checkbox'] = 'I have read and understood the exam supervision rules and privacy notice for this exam.';
$string['preflight_ack_required'] = 'Please confirm that you have read the exam conditions before starting.';
$string['noscript_warning'] = 'JavaScript is disabled or blocked in your browser. Please enable JavaScript and reload this page to take this supervised exam.';
$string['preview_mode_badge'] = 'Teacher preview mode: ExamGuardian restrictions and logging are bypassed during preview.';
$string['preview_mode_notice'] = 'Teacher preview mode: ExamGuardian restrictions and incident logging are disabled for your role during preview. To test student blocks and modals, log in with a student account.';

// Active attempt & review notices and modals (student-facing, strictly brand-free).
$string['minor_notice_title'] = 'Action restricted';
$string['minor_nocount_badge'] = 'Reminder';
$string['minor_nocount_note'] = 'This reminder does not count as an incident.';
$string['minor_msg_right_click'] = 'The right-click context menu is disabled during this exam.';
$string['minor_msg_selection'] = 'Selecting text or dragging content is disabled during this exam.';
$string['minor_msg_paste'] = 'Pasting external text into answer boxes is disabled during this exam.';
$string['review_copy_blocked'] = 'You cannot copy this information.';
$string['btn_understood'] = 'Understood';

$string['modal_title_warning'] = 'Incident detected';
$string['modal_title_grace'] = 'First incident (grace warning)';
$string['modal_title_deterrent'] = 'Exam rules reminder';
$string['modal_title_closed'] = 'Attempt submitted automatically — incident limit reached';
$string['modal_title_inactivity'] = 'Inactivity reminder';
$string['modal_title_fullscreen_reentry'] = 'Fullscreen mode required';
$string['modal_title_network'] = 'Connection interruption detected';

$string['modal_badge_grace'] = 'Grace warning · 0 counted';
$string['modal_badge_deterrent'] = 'Informative';
$string['modal_badge_closed'] = 'Limit reached';
$string['modal_badge_inactivity'] = 'Does not count';
$string['modal_badge_reentry'] = 'No penalty';
$string['modal_badge_network'] = 'Technical notice';
$string['modal_badge_counter'] = 'Incident {$a->current} of {$a->max}';
$string['modal_badge_limit_exceeded'] = 'Maximum incidents';

$string['modal_body_grace'] = 'We detected an action outside the exam rules. This first incident works as a grace warning and does not count toward the limit. Click "Return to exam" to continue.';
$string['modal_body_deterrent'] = 'Please remember to follow the exam rules. This reminder does not penalise or close your attempt.';
$string['modal_body_remaining'] = 'Incident {$a->current} of {$a->max} recorded. You have {$a->remaining} remaining opportunity/opportunities before the attempt is automatically submitted preserving your saved answers.';
$string['modal_body_no_autoclose'] = 'Incident {$a->current} of {$a->max} recorded. Your attempt remains open and teachers can review this incident.';
$string['modal_body_limit_reached_no_autoclose'] = 'You have reached the maximum number of allowed incidents. Your attempt remains open, and the teacher will be able to review the recorded incidents to make a decision about your exam.';
$string['modal_body_closed'] = "The limit of detected academic integrity incidents for this exam has been reached.\n\nYour attempt has been automatically submitted keeping all your saved answers.\n\nClick \"Continue\" to go to the attempt review page.";
$string['modal_body_reentry'] = 'To view the exam questions, please activate fullscreen mode. Starting the exam or changing pages does not count as an incident.';
$string['modal_body_network'] = 'We could not reach the Moodle server for a moment. Your attempt has NOT been closed—please check your internet connection and click "Return to exam".';

$string['btn_return_test'] = 'Return to exam';
$string['btn_continue_review'] = 'Continue';
$string['btn_enter_fullscreen_continue'] = 'Enable fullscreen and continue';
$string['btn_submit_and_return'] = 'Submit justification and return to exam';

$string['justification_link'] = 'Do you think this was an error?';
$string['justification_label'] = 'Optional brief note for your teacher';
$string['justification_placeholder'] = 'Briefly describe the technical or environment reason (e.g. system notification)...';
$string['justification_timer_note'] = 'If the exam has a timer, time will continue running while you write. You can return to the exam now and discuss it with your teacher later if you prefer.';
$string['justification_art9_note'] = 'Describe only the technical or environmental reason. Do not include medical, health, or sensitive personal data; use official institutional channels if needed.';

// Event labels & statuses.
$string['event_focus_loss'] = 'Tab switch / focus loss';
$string['event_fullscreen_exit'] = 'Exited fullscreen mode';
$string['event_copy_cut'] = 'Copy / Cut outside answer fields';
$string['event_print'] = 'Print / Save page attempt';
$string['event_printscreen'] = 'PrintScreen key detected';
$string['event_devtools'] = 'Code inspection shortcut';
$string['event_overlay'] = 'Floating external overlay detected';
$string['event_automation_agent'] = 'Automated browser or AI agent detected';
$string['event_duplicate_session'] = 'Simultaneous duplicate session';
$string['event_inactivity'] = 'Prolonged inactivity';
$string['event_right_click'] = 'Right-click menu blocked';
$string['event_selection'] = 'Text selection / drag blocked';
$string['event_paste'] = 'Paste blocked';
$string['event_heartbeat_lost'] = 'Connection / script interruption (technical alert)';

$string['status_active'] = 'Active';
$string['status_grace'] = 'Grace warning';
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
$string['col_violations'] = 'Active incidents';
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
$string['cancel_incident_btn'] = 'Cancel / discount incident';
$string['cancelledby_anonymised'] = 'Former teacher (anonymised)';

$string['export_csv'] = 'Export CSV';
$string['purge_all_data'] = 'Delete all incident data';
$string['purge_confirm_title'] = 'Delete all incident data?';
$string['purge_confirm_body'] = 'This will permanently delete all ExamGuardian incident records and supervision states stored for this quiz. Quiz settings will be preserved. This action cannot be undone.';
$string['purge_confirm_yes'] = 'Delete all data';

$string['autoclosenotenabled'] = 'Automatic attempt submission is not enabled for this quiz.';

// Teacher notifications (Moodle Message API — GDPR minimised, never includes student justification text).
$string['notification_limit_subject'] = 'ExamGuardian: Incident limit reached in "{$a->quizname}"';
$string['notification_limit_small'] = '{$a->studentname} reached {$a->activecount}/{$a->maxwarnings} incidents in "{$a->quizname}" (Attempt {$a->attemptnumber}).';
$string['notification_limit_body'] = "Hello,\n\nStudent {\$a->studentname} has reached the configured incident limit ({\$a->activecount} / {\$a->maxwarnings}) in the exam \"{\$a->quizname}\" (Attempt {\$a->attemptnumber}).\n\nAttempt status: {\$a->status}\n\nReview the incident dashboard here:\n{\$a->reporturl}";
$string['notification_contexturlname'] = 'Open ExamGuardian incident dashboard';
$string['notification_status_autoclosed'] = 'Submitted automatically';
$string['notification_status_inprogress'] = 'Still in progress (student may finish normally)';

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
$string['privacy:metadata:quizaccess_examguardian_att:autoclosed'] = 'Whether the attempt was automatically submitted upon reaching the incident limit.';
$string['privacy:metadata:quizaccess_examguardian_att:teachernotified'] = 'Whether course teachers have already been notified that the incident limit was reached on this attempt.';
$string['privacy:metadata:quizaccess_examguardian_att:timecreated'] = 'The time when attempt supervision started.';
$string['privacy:metadata:quizaccess_examguardian_att:timemodified'] = 'The time when supervision state was last updated.';

$string['privacy:metadata:quizaccess_examguardian_log'] = 'Stores minimal supervision incident records per quiz attempt when incident logging is enabled.';
$string['privacy:metadata:quizaccess_examguardian_log:quizid'] = 'The ID of the quiz.';
$string['privacy:metadata:quizaccess_examguardian_log:attemptid'] = 'The ID of the quiz attempt.';
$string['privacy:metadata:quizaccess_examguardian_log:userid'] = 'The ID of the student associated with the incident.';
$string['privacy:metadata:quizaccess_examguardian_log:eventtype'] = 'The categorised code of the detected supervision event.';
$string['privacy:metadata:quizaccess_examguardian_log:severity'] = 'The severity level of the event (minor, major, or technical).';
$string['privacy:metadata:quizaccess_examguardian_log:status'] = 'The status of the incident (active, grace warning, cancelled by teacher, informative, or technical alert).';
$string['privacy:metadata:quizaccess_examguardian_log:duration'] = 'Optional duration in seconds away from the exam.';
$string['privacy:metadata:quizaccess_examguardian_log:justification'] = 'Optional brief plain-text note submitted by the student (maximum 300 characters).';
$string['privacy:metadata:quizaccess_examguardian_log:cancelledby'] = 'The ID of the teacher who cancelled/discounted the incident (anonymised to 0 if the teacher account is deleted).';
$string['privacy:metadata:quizaccess_examguardian_log:timecancelled'] = 'The timestamp when a teacher cancelled the incident.';
$string['privacy:metadata:quizaccess_examguardian_log:timecreated'] = 'The exact timestamp when the incident was recorded.';
