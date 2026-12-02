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

defined('MOODLE_INTERNAL') || die();

use mod_quiz\form\preflight_check_form;
use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use quizaccess_examguardian\hook_callbacks;
use quizaccess_examguardian\incident_manager;
use quizaccess_examguardian\output\preflight_panel;
use quizaccess_examguardian\settings_manager;

/**
 * ExamGuardian quiz access rule implementation for Moodle 4.5 LTS - 5.3 LTS.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quizaccess_examguardian extends access_rule_base {

    /** @var stdClass Effective quiz settings for ExamGuardian. */
    private stdClass $settings;

    /** @var bool True when ExamGuardian is disabled but historical logs exist for teacher access. */
    private bool $historicalonly;

    /**
     * Constructor.
     *
     * @param quiz_settings $quizobj Quiz settings wrapper object.
     * @param int $timenow Current Unix timestamp.
     * @param stdClass $settings Effective normalised ExamGuardian settings.
     * @param bool $historicalonly True when instantiated solely to keep historical reports accessible.
     */
    public function __construct(
        quiz_settings $quizobj,
        int $timenow,
        stdClass $settings,
        bool $historicalonly = false
    ) {
        parent::__construct($quizobj, $timenow);
        $this->settings = $settings;
        $this->historicalonly = $historicalonly;
    }

    /**
     * Instantiate rule if enabled on the quiz, or in historical-only mode for teachers when stored logs exist.
     *
     * @param quiz_settings $quizobj Quiz settings wrapper object.
     * @param int $timenow Current Unix timestamp.
     * @param bool $canignoretimelimits Whether user can ignore time limits.
     * @return self|null Rule instance or null when inactive.
     * @throws \dml_exception If database lookup fails.
     */
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        $quizid = (int) $quizobj->get_quizid();
        $raw = settings_manager::get_quiz_settings($quizid);
        $enabled = $raw && !empty($raw->enabled);

        if ($enabled) {
            return new self($quizobj, (int) $timenow, settings_manager::get_effective_settings($quizid), false);
        }

        // Keep quick report link accessible on quiz view page if historical incident data exists.
        if (has_capability('quizaccess/examguardian:viewreports', $quizobj->get_context()) &&
            settings_manager::has_historical_data($quizid)
        ) {
            return new self($quizobj, (int) $timenow, settings_manager::get_effective_settings($quizid), true);
        }

        return null;
    }

    /**
     * Brief summary shown on the quiz view page, plus quick access link to the teacher incident report.
     *
     * @return string[] Array of HTML messages for quiz view page.
     */
    public function description(): array {
        global $OUTPUT;

        $messages = [];
        $context = $this->quizobj->get_context();
        $canviewreports = has_capability('quizaccess/examguardian:viewreports', $context);

        if (!$this->historicalonly) {
            $messages[] = get_string('quiz_view_description', 'quizaccess_examguardian');
        }

        if ($canviewreports) {
            $url = new moodle_url('/mod/quiz/accessrule/examguardian/report.php', [
                'id' => $this->quizobj->get_cmid(),
            ]);
            $label = $this->historicalonly
                ? get_string('view_historical_report_link', 'quizaccess_examguardian')
                : get_string('view_report_link', 'quizaccess_examguardian');
            $icon = $OUTPUT->render_from_template('quizaccess_examguardian/icon_guardian', []);
            $messages[] = html_writer::link(
                $url,
                $icon . html_writer::span(s($label)),
                ['class' => 'btn btn-primary btn-sm mt-1 quizaccess-examguardian-report-btn']
            );
        }

        return $messages;
    }

    /**
     * Require preflight commitment & automated checklist before starting or resuming an attempt.
     *
     * Bound per quiz and attempt ID in PHP session (SEC-07): transitioning from startattempt.php
     * (attemptid=null) to attempt.php (attemptid=N) promotes the pending authorisation once to N
     * so students never see a double preflight, while switching to another attempt requires preflight again.
     * Teacher previews are never blocked.
     *
     * @param int|null $attemptid Current attempt ID or null when starting a new attempt.
     * @return bool True when preflight check must be presented.
     */
    public function is_preflight_check_required($attemptid): bool {
        global $SESSION;

        if ($this->historicalonly || $this->quizobj->is_preview_user()) {
            return false;
        }

        $entry = $SESSION->examguardian_preflight[$this->quiz->id] ?? null;
        if (!is_array($entry)) {
            return true;
        }

        $targetid = !empty($attemptid) ? (int) $attemptid : 0;
        if ($targetid === 0) {
            return empty($entry['pending']);
        }

        if (!empty($entry['pending']) && (int) ($entry['attemptid'] ?? 0) === 0) {
            // Bind the just-passed preflight check to the newly created attempt ID.
            $SESSION->examguardian_preflight[$this->quiz->id] = [
                'pending' => false,
                'attemptid' => $targetid,
            ];
            return false;
        }

        return ((int) ($entry['attemptid'] ?? 0) !== $targetid);
    }

    /**
     * Add preflight rules summary, automated technical checklist, and acknowledgement checkbox.
     *
     * @param preflight_check_form $quizform Moodle preflight form wrapper.
     * @param MoodleQuickForm $mform Underlying QuickForm instance.
     * @param int|null $attemptid Attempt ID being resumed or null for a new attempt.
     * @return void
     */
    public function add_preflight_check_form_fields(
        preflight_check_form $quizform,
        MoodleQuickForm $mform,
        $attemptid
    ): void {
        global $OUTPUT, $PAGE;

        $panel = new preflight_panel(
            $this->settings,
            $this->quizobj->get_context(),
            $this->quizobj->is_preview_user()
        );
        $html = $OUTPUT->render_from_template(
            'quizaccess_examguardian/preflight_checklist',
            $panel->export_for_template($OUTPUT)
        );

        $mform->addElement('html', $html);
        $mform->addElement(
            'checkbox',
            'examguardian_ack',
            '',
            get_string('preflight_ack_checkbox', 'quizaccess_examguardian')
        );

        $PAGE->requires->js_call_amd('quizaccess_examguardian/preflight', 'init', []);
    }

    /**
     * Validate that the student acknowledged reading the assessment conditions.
     *
     * @param array<string, mixed> $data Submitted form values.
     * @param array<string, mixed> $files Submitted files.
     * @param array<string, string> $errors Existing validation errors.
     * @param int|null $attemptid Attempt ID or null.
     * @return array<string, string> Updated validation error map.
     */
    public function validate_preflight_check($data, $files, $errors, $attemptid): array {
        if (empty($data['examguardian_ack'])) {
            $errors['examguardian_ack'] = get_string('preflight_ack_required', 'quizaccess_examguardian');
        }
        return $errors;
    }

    /**
     * Record that preflight was passed for this attempt in the current PHP session and allow clean session reclaim.
     *
     * @param int|null $attemptid Attempt ID or null when starting a new attempt.
     * @return void
     * @throws \dml_exception If session reclaim update fails.
     */
    public function notify_preflight_check_passed($attemptid): void {
        global $SESSION;

        if (!isset($SESSION->examguardian_preflight)) {
            $SESSION->examguardian_preflight = [];
        }

        $targetid = !empty($attemptid) ? (int) $attemptid : 0;
        $SESSION->examguardian_preflight[$this->quiz->id] = [
            'pending' => ($targetid === 0),
            'attemptid' => $targetid,
        ];

        // If resuming an existing attempt after re-passing preflight, allow clean token claim.
        if ($targetid > 0 && !empty($this->settings->logincidents)) {
            incident_manager::allow_session_reclaim($targetid);
        }
    }

    /**
     * Clear preflight session flag once attempt completes so a future new attempt shows preflight again.
     *
     * @return void
     */
    public function current_attempt_finished(): void {
        global $SESSION;

        if (!empty($SESSION->examguardian_preflight[$this->quiz->id])) {
            unset($SESSION->examguardian_preflight[$this->quiz->id]);
        }
    }

    /**
     * Initialise active client supervision during in-progress attempts (attempt.php) or
     * lightweight copy/capture protection for students on the review & feedback page (review.php).
     *
     * Never activates on summary.php or startattempt.php, and never blocks teachers/admins or previews.
     *
     * @param moodle_page $page Current Moodle page instance.
     * @return void
     * @throws \dml_exception If attempt violation lookup fails.
     */
    public function setup_attempt_page($page): void {
        global $USER;

        if ($this->historicalonly) {
            return;
        }

        if ($page->pagetype !== 'mod-quiz-attempt' && $page->pagetype !== 'mod-quiz-review') {
            return;
        }

        $attemptid = optional_param('attempt', 0, PARAM_INT);
        if ($attemptid <= 0) {
            return;
        }

        try {
            $attemptobj = quiz_attempt::create($attemptid);
        } catch (\Throwable $e) {
            return;
        }

        if ($page->pagetype === 'mod-quiz-review') {
            $this->setup_review_page($page, $attemptobj, $attemptid);
            return;
        }

        // Teacher preview on attempt.php: show discreet non-blocking banner, no restrictions or logging.
        if ($attemptobj->is_preview()) {
            hook_callbacks::set_preview_notice(true);
            return;
        }

        if ($attemptobj->get_state() !== quiz_attempt::IN_PROGRESS ||
            (int) $attemptobj->get_userid() !== (int) $USER->id
        ) {
            return;
        }

        if (!empty($this->settings->detectprint)) {
            $page->add_body_class('quizaccess-examguardian-noprint');
        }
        if (!empty($this->settings->detectselection)) {
            $page->add_body_class('quizaccess-examguardian-noselect');
        }

        $config = $this->build_attempt_monitor_config($attemptobj, $attemptid);
        hook_callbacks::set_monitor_config($config);
        $page->requires->js_call_amd('quizaccess_examguardian/monitor', 'init', ['quizaccess-examguardian-monitor-data']);
    }

    /**
     * Add ExamGuardian configuration section into the standard Moodle quiz form (mod_quiz_mod_form).
     *
     * @param mod_quiz_mod_form $quizform Moodle quiz settings form wrapper.
     * @param MoodleQuickForm $mform Underlying QuickForm instance.
     * @return void
     */
    public static function add_settings_form_fields(
        mod_quiz_mod_form $quizform,
        MoodleQuickForm $mform
    ): void {
        global $OUTPUT, $PAGE;

        $context = $quizform->get_context();
        if (!has_capability('quizaccess/examguardian:configure', $context)) {
            return;
        }

        $defaults = settings_manager::get_global_defaults();

        $mform->addElement('header', 'examguardianhdr', get_string('section_header', 'quizaccess_examguardian'));
        $mform->addElement(
            'html',
            html_writer::tag('p', get_string('section_intro', 'quizaccess_examguardian'), [
                'class' => 'text-muted small mb-3 quizaccess-examguardian-intro',
            ])
        );

        // Master enable switch.
        $mform->addElement('html', '<div class="quizaccess-examguardian-fullwidth-check">');
        $mform->addElement('advcheckbox', 'examguardian_enabled', get_string('enabled', 'quizaccess_examguardian'), '');
        $mform->addHelpButton('examguardian_enabled', 'enabled', 'quizaccess_examguardian');
        $mform->setDefault('examguardian_enabled', (int) $defaults->enabled);
        $mform->addElement('html', '</div>');

        $mform->addElement('hidden', 'examguardian_profilemode', $defaults->profilemode);
        $mform->setType('examguardian_profilemode', PARAM_ALPHA);

        // Wrapper controlled by JS when examguardian_enabled is toggled.
        $mform->addElement('html', '<div class="quizaccess-examguardian-settings-body" data-region="eg-settings-body">');

        $modehtml = $OUTPUT->render_from_template(
            'quizaccess_examguardian/form_mode_selector',
            self::build_mode_selector_context()
        );
        $mform->addElement('html', $modehtml);

        // Always-visible independent "Save incident log" checkbox.
        $mform->addElement('html', '<div class="quizaccess-examguardian-fullwidth-check">');
        $mform->addElement('advcheckbox', 'examguardian_logincidents', get_string('logincidents', 'quizaccess_examguardian'), '');
        $mform->addHelpButton('examguardian_logincidents', 'logincidents', 'quizaccess_examguardian');
        $mform->setDefault('examguardian_logincidents', (int) $defaults->logincidents);
        $mform->addElement('html', '</div>');

        self::add_retention_field($mform, (int) $defaults->retentiondays);

        // Conditional warning when logincidents=0 and autoclose=1.
        $volatilewarn = html_writer::div(
            get_string('warning_volatile_autoclose', 'quizaccess_examguardian'),
            'alert alert-warning quizaccess-examguardian-volatile-alert d-none',
            ['data-region' => 'eg-volatile-warning', 'role' => 'alert']
        );
        $mform->addElement('html', $volatilewarn);

        self::add_finetune_accordions($mform, $defaults);

        // Honest technical limitations note rendered with explicit module context (SEC-14).
        $mform->addElement(
            'html',
            html_writer::div(
                format_text(
                    settings_manager::get_technical_honesty_note($context),
                    FORMAT_MARKDOWN,
                    ['context' => $context]
                ),
                'alert alert-info small quizaccess-examguardian-honesty-note mb-2'
            )
        );

        $mform->addElement('html', '</div>'); // Close eg-settings-body.

        $PAGE->requires->js_call_amd(
            'quizaccess_examguardian/settings_form',
            'init',
            ['quizaccess-examguardian-mode-wrapper']
        );
    }

    /**
     * Validate numeric parameter bounds on quiz settings submission.
     *
     * @param array<string, string> $errors Existing validation errors.
     * @param array<string, mixed> $data Submitted form values.
     * @param array<string, mixed> $files Submitted files.
     * @param mod_quiz_mod_form $quizform Quiz form wrapper instance.
     * @return array<string, string> Updated validation error map.
     */
    public static function validate_settings_form_fields(
        array $errors,
        array $data,
        $files,
        mod_quiz_mod_form $quizform
    ): array {
        if (empty($data['examguardian_enabled'])) {
            return $errors;
        }

        $bounds = [
            'examguardian_focusgrace' => [0, 60],
            'examguardian_inactivityseconds' => [5, 300],
            'examguardian_heartbeatinterval' => [10, 60],
            'examguardian_maxwarnings' => [0, 50],
        ];

        foreach ($bounds as $field => [$min, $max]) {
            if (!isset($data[$field]) || !is_numeric($data[$field])) {
                $errors[$field] = get_string('validation_range', 'quizaccess_examguardian', ['min' => $min, 'max' => $max]);
                continue;
            }
            $val = (int) $data[$field];
            if ($val < $min || $val > $max) {
                $errors[$field] = get_string('validation_range', 'quizaccess_examguardian', ['min' => $min, 'max' => $max]);
            }
        }

        // Validate per-quiz retention days when incident logging is enabled (or explicitly submitted).
        $loggingactive = !array_key_exists('examguardian_logincidents', $data) || !empty($data['examguardian_logincidents']);
        if ($loggingactive && array_key_exists('examguardian_retentiondays', $data)) {
            $raw = $data['examguardian_retentiondays'];
            $maxretention = settings_manager::MAX_RETENTION_DAYS;
            if ($raw === '' || !is_numeric($raw) || (int) $raw < 0 || (int) $raw > $maxretention) {
                $errors['examguardian_retentiondays_group'] = get_string(
                    'validation_range',
                    'quizaccess_examguardian',
                    ['min' => 0, 'max' => $maxretention]
                );
            }
        }

        return $errors;
    }

    /**
     * Save quiz settings when the quiz form is saved.
     *
     * @param stdClass $quiz Submitted quiz form data.
     * @return void
     * @throws \dml_exception If database save fails.
     */
    public static function save_settings($quiz): void {
        settings_manager::save_quiz_settings($quiz);
    }

    /**
     * Delete all ExamGuardian settings and logs when a quiz is deleted.
     *
     * @param stdClass $quiz Deleted quiz object containing quiz->id.
     * @return void
     * @throws \dml_exception If database deletion fails.
     */
    public static function delete_settings($quiz): void {
        if (!empty($quiz->id)) {
            settings_manager::delete_quiz_data((int) $quiz->id);
        }
    }

    /**
     * Load extra settings for the quiz into $quiz->examguardian_* (returns empty array if none saved yet,
     * allowing mod_form to apply site admin defaults cleanly).
     *
     * @param int $quizid Quiz instance ID.
     * @return array<string, mixed> Prefixed quiz settings map.
     * @throws \dml_exception If database query fails.
     */
    public static function get_extra_settings($quizid): array {
        return settings_manager::get_prefixed_settings_for_quiz((int) $quizid);
    }

    /**
     * Apply lightweight student-only anti-copy/capture protection on review.php (zero DB writes).
     *
     * @param moodle_page $page Current Moodle review page.
     * @param quiz_attempt $attemptobj Reviewed quiz attempt object.
     * @param int $attemptid Quiz attempt ID.
     * @return void
     */
    private function setup_review_page(moodle_page $page, quiz_attempt $attemptobj, int $attemptid): void {
        global $USER;

        $context = $this->quizobj->get_context();
        if ($attemptobj->is_preview() ||
            (int) $attemptobj->get_userid() !== (int) $USER->id ||
            has_capability('quizaccess/examguardian:viewreports', $context) ||
            has_capability('mod/quiz:viewreports', $context)
        ) {
            return;
        }

        $page->add_body_class('quizaccess-examguardian-noprint');
        $page->add_body_class('quizaccess-examguardian-noselect');

        hook_callbacks::set_monitor_config([
            'reviewonly' => true,
            'attemptid' => $attemptid,
            'quizid' => (int) $this->quiz->id,
            'soundurl' => $this->get_alert_sound_url(),
        ]);
        $page->requires->js_call_amd(
            'quizaccess_examguardian/monitor',
            'init',
            ['quizaccess-examguardian-monitor-data']
        );
    }

    /**
     * Build the runtime monitor configuration array for an active student attempt page.
     *
     * @param quiz_attempt $attemptobj In-progress student attempt object.
     * @param int $attemptid Quiz attempt ID.
     * @return array<string, mixed> Serialisable monitor configuration payload.
     * @throws \dml_exception If reading current violation counts fails.
     */
    private function build_attempt_monitor_config(quiz_attempt $attemptobj, int $attemptid): array {
        $context = $this->quizobj->get_context();
        $logincidents = !empty($this->settings->logincidents);

        $issinglepage = ($attemptobj->get_num_pages() <= 1);

        return [
            'attemptid' => $attemptid,
            'quizid' => (int) $this->quiz->id,
            'profilemode' => (string) $this->settings->profilemode,
            'isdeterrent' => ($this->settings->profilemode === settings_manager::MODE_DETERRENT),
            'logincidents' => $logincidents,
            'singlepage' => $issinglepage,
            'requirefullscreen' => !empty($this->settings->requirefullscreen) && $issinglepage,
            'soundurl' => $this->get_alert_sound_url(),
            'detectfocus' => !empty($this->settings->detectfocus),
            'focusgrace' => (int) $this->settings->focusgrace,
            'detectcopycut' => !empty($this->settings->detectcopycut),
            'detectpaste' => !empty($this->settings->detectpaste),
            'detectrightclick' => !empty($this->settings->detectrightclick),
            'detectselection' => !empty($this->settings->detectselection),
            'detectprint' => !empty($this->settings->detectprint),
            'detectprintscreen' => !empty($this->settings->detectprintscreen),
            'detectdevtools' => !empty($this->settings->detectdevtools),
            'detectoverlays' => !empty($this->settings->detectoverlays),
            'detectagents' => !empty($this->settings->detectagents),
            'detectinactivity' => !empty($this->settings->detectinactivity),
            'inactivityseconds' => (int) $this->settings->inactivityseconds,
            'detectsession' => !empty($this->settings->detectsession),
            'heartbeatinterval' => (int) $this->settings->heartbeatinterval,
            'initialgrace' => !empty($this->settings->initialgrace),
            'maxwarnings' => (int) $this->settings->maxwarnings,
            'autoclose' => !empty($this->settings->autoclose),
            'notifyteacher' => !empty($this->settings->notifyteacher) && $logincidents,
            'activecount' => $logincidents ? incident_manager::get_active_violation_count($attemptid) : 0,
            'graceused' => $logincidents ? incident_manager::has_used_initial_grace($attemptid) : false,
            'reviewurl' => $attemptobj->review_url()->out(false),
            'messages' => [
                'modal' => settings_manager::resolve_message(
                    $this->settings,
                    'modalmessage',
                    'default_modalmessage',
                    $context
                ),
                'inactivity' => settings_manager::resolve_message(
                    $this->settings,
                    'inactivitymessage',
                    'default_inactivitymessage',
                    $context
                ),
                'closed' => settings_manager::resolve_message(
                    $this->settings,
                    'closedmessage',
                    'default_closedmessage',
                    $context
                ),
                'console' => settings_manager::resolve_message(
                    $this->settings,
                    'preflightmessage',
                    'default_consolemessage',
                    $context,
                    null,
                    true
                ),
                'consoleTitle' => get_string('console_warning_title', 'quizaccess_examguardian'),
            ],
        ];
    }

    /**
     * Resolve the alert sound URL when global playsound is enabled (defaults to enabled when unset).
     *
     * @return string Absolute URL to media/noup.mp3, or empty string when disabled globally.
     */
    private function get_alert_sound_url(): string {
        $enabled = get_config('quizaccess_examguardian', 'playsound');
        if ($enabled !== false && (string) $enabled === '0') {
            return '';
        }
        return (new moodle_url('/mod/quiz/accessrule/examguardian/media/noup.mp3'))->out(false);
    }

    /**
     * Build Mustache context for the 3 quick supervision mode cards.
     *
     * @return array<string, mixed> Template data for form_mode_selector.mustache.
     */
    private static function build_mode_selector_context(): array {
        return [
            'modeintro' => get_string('mode_intro', 'quizaccess_examguardian'),
            'modes' => [
                [
                    'key' => settings_manager::MODE_DETERRENT,
                    'title' => get_string('mode_deterrent', 'quizaccess_examguardian'),
                    'subtitle' => get_string('mode_deterrent_short', 'quizaccess_examguardian'),
                    'help' => get_string('mode_deterrent_help', 'quizaccess_examguardian'),
                    'helparialabel' => get_string(
                        'mode_help_aria',
                        'quizaccess_examguardian',
                        get_string('mode_deterrent', 'quizaccess_examguardian')
                    ),
                    'recommended' => false,
                ],
                [
                    'key' => settings_manager::MODE_BALANCED,
                    'title' => get_string('mode_balanced', 'quizaccess_examguardian'),
                    'subtitle' => get_string('mode_balanced_short', 'quizaccess_examguardian'),
                    'help' => get_string('mode_balanced_help', 'quizaccess_examguardian'),
                    'helparialabel' => get_string(
                        'mode_help_aria',
                        'quizaccess_examguardian',
                        get_string('mode_balanced', 'quizaccess_examguardian')
                    ),
                    'recommended' => true,
                    'recommendedlabel' => get_string('mode_recommended_badge', 'quizaccess_examguardian'),
                ],
                [
                    'key' => settings_manager::MODE_STRICT,
                    'title' => get_string('mode_strict', 'quizaccess_examguardian'),
                    'subtitle' => get_string('mode_strict_short', 'quizaccess_examguardian'),
                    'help' => get_string('mode_strict_help', 'quizaccess_examguardian'),
                    'helparialabel' => get_string(
                        'mode_help_aria',
                        'quizaccess_examguardian',
                        get_string('mode_strict', 'quizaccess_examguardian')
                    ),
                    'recommended' => false,
                ],
            ],
            'custombadge' => get_string('mode_custom', 'quizaccess_examguardian'),
            'selectlabel' => get_string('mode_selector_label', 'quizaccess_examguardian'),
            'presetsjson' => json_encode(settings_manager::get_mode_presets(), JSON_UNESCAPED_UNICODE),
        ];
    }

    /**
     * Add the inline per-quiz incident log retention days group below logincidents.
     *
     * @param MoodleQuickForm $mform Target quiz form.
     * @param int $defaultdays Default retention days inherited from site settings.
     * @return void
     */
    private static function add_retention_field(MoodleQuickForm $mform, int $defaultdays): void {
        $mform->addElement('html', '<div class="quizaccess-examguardian-retention-row" data-region="eg-retention-row">');
        $retentiongroup = [
            $mform->createElement(
                'text',
                'examguardian_retentiondays',
                get_string('retentiondays_quiz', 'quizaccess_examguardian'),
                [
                    'size' => 5,
                    'class' => 'quizaccess-examguardian-retention-input',
                    'aria-describedby' => 'examguardian_retentiondays_suffix',
                ]
            ),
            $mform->createElement(
                'static',
                'examguardian_retentiondays_suffix',
                '',
                html_writer::span(
                    get_string('retentiondays_suffix', 'quizaccess_examguardian'),
                    'text-muted small quizaccess-examguardian-retention-suffix',
                    ['id' => 'examguardian_retentiondays_suffix']
                )
            ),
        ];
        $mform->addGroup(
            $retentiongroup,
            'examguardian_retentiondays_group',
            get_string('retentiondays_quiz', 'quizaccess_examguardian'),
            [' '],
            false
        );
        $mform->setType('examguardian_retentiondays', PARAM_INT);
        $mform->setDefault('examguardian_retentiondays', $defaultdays);
        $mform->addHelpButton('examguardian_retentiondays_group', 'retentiondays_quiz', 'quizaccess_examguardian');
        $mform->hideIf('examguardian_retentiondays_group', 'examguardian_logincidents', 'notchecked');
        $mform->addElement('html', '</div>');
    }

    /**
     * Add the 4 collapsed fine-tuning accordion panels inside mod_quiz_mod_form.
     *
     * @param MoodleQuickForm $mform Target quiz form.
     * @param stdClass $defaults Global defaults object.
     * @return void
     */
    private static function add_finetune_accordions(MoodleQuickForm $mform, stdClass $defaults): void {
        $mform->addElement('html', '<div class="accordion quizaccess-examguardian-accordion my-3" id="eg-finetune-accordion">');

        // Accordion 1: Content protection (2-column grid on desktop).
        self::add_accordion_open($mform, 'eg-acc-content', get_string('group_content_prevention', 'quizaccess_examguardian'), true);
        foreach ([
            'detectrightclick',
            'detectselection',
            'detectpaste',
            'detectcopycut',
            'detectprint',
            'detectprintscreen',
            'detectdevtools',
            'detectoverlays',
            'detectagents',
        ] as $field) {
            self::add_bool_field($mform, $field, (int) $defaults->$field);
        }
        $mform->disabledIf('examguardian_detectagents', 'examguardian_enabled', 'notchecked');
        self::add_accordion_close($mform, true);

        // Accordion 2: Exam environment (windows and fullscreen).
        self::add_accordion_open($mform, 'eg-acc-env', get_string('group_environment_focus', 'quizaccess_examguardian'), true);
        self::add_bool_field($mform, 'detectfocus', (int) $defaults->detectfocus);
        self::add_int_field($mform, 'focusgrace', (int) $defaults->focusgrace);
        self::add_bool_field($mform, 'detectinactivity', (int) $defaults->detectinactivity);
        self::add_int_field($mform, 'inactivityseconds', (int) $defaults->inactivityseconds);
        self::add_bool_field($mform, 'detectsession', (int) $defaults->detectsession);
        self::add_int_field($mform, 'heartbeatinterval', (int) $defaults->heartbeatinterval);
        $mform->addElement('html', '</div><div class="quizaccess-examguardian-fullwidth-check mt-2 pt-2 border-top">');
        self::add_bool_field($mform, 'requirefullscreen', (int) $defaults->requirefullscreen);
        $mform->addElement(
            'html',
            '<div id="examguardian_requirefullscreen_note" class="small text-muted quizaccess-examguardian-fullscreen-note">'
            . s(get_string('requirefullscreen_singlepage_note', 'quizaccess_examguardian'))
            . '</div>'
        );
        $mform->addElement('html', '</div>');
        self::add_accordion_close($mform, false);

        // Accordion 3: Incident limits and consequences (2-column grid on desktop).
        self::add_accordion_open($mform, 'eg-acc-limits', get_string('group_limits_consequences', 'quizaccess_examguardian'), true);
        self::add_bool_field($mform, 'initialgrace', (int) $defaults->initialgrace);
        self::add_int_field($mform, 'maxwarnings', (int) $defaults->maxwarnings);
        self::add_bool_field($mform, 'notifyteacher', (int) $defaults->notifyteacher);
        $mform->disabledIf('examguardian_notifyteacher', 'examguardian_logincidents', 'notchecked');
        self::add_bool_field($mform, 'autoclose', (int) $defaults->autoclose);
        self::add_accordion_close($mform, true);

        // Accordion 4: Customisable messages (3 textareas pre-populated with editable default texts).
        self::add_accordion_open($mform, 'eg-acc-messages', get_string('group_custom_messages', 'quizaccess_examguardian'), false);
        foreach (['preflightmessage', 'modalmessage', 'closedmessage'] as $msgfield) {
            self::add_textarea_field($mform, $msgfield, settings_manager::get_default_message_text($msgfield));
        }
        $mform->addElement(
            'html',
            html_writer::div(
                get_string('custom_messages_lang_note', 'quizaccess_examguardian'),
                'alert alert-secondary small mt-2 mb-0 quizaccess-examguardian-lang-note',
                ['role' => 'note']
            )
        );
        self::add_accordion_close($mform, false);

        $mform->addElement('html', '</div>');
    }

    /**
     * Helper to open a collapsed accordion item inside mod_form compatible with both Bootstrap 4 (4.5 LTS) and 5 (5.3 LTS).
     *
     * @param MoodleQuickForm $mform Target quiz form.
     * @param string $id Unique HTML ID prefix for the accordion panel.
     * @param string $title Localised accordion panel heading.
     * @param bool $usegrid Whether to wrap inner controls in a 2-column desktop grid.
     * @return void
     */
    private static function add_accordion_open(
        MoodleQuickForm $mform,
        string $id,
        string $title,
        bool $usegrid = false
    ): void {
        $safetitle = s($title);
        $html = '<div class="accordion-item quizaccess-examguardian-accordion-item">'
            . '<h3 class="accordion-header quizaccess-examguardian-accordion-header" id="' . $id . '-hdr">'
            . '<button class="accordion-button collapsed quizaccess-examguardian-accordion-btn" type="button" '
            . 'data-action="eg-accordion-toggle" data-target="#' . $id . '-body" '
            . 'aria-expanded="false" aria-controls="' . $id . '-body">'
            . $safetitle
            . '</button>'
            . '</h3>'
            . '<div id="' . $id . '-body" class="accordion-collapse collapse quizaccess-examguardian-accordion-panel" '
            . 'aria-labelledby="' . $id . '-hdr" hidden="hidden">'
            . '<div class="accordion-body quizaccess-examguardian-accordion-body">';
        if ($usegrid) {
            $html .= '<div class="quizaccess-examguardian-grid2">';
        }
        $mform->addElement('html', $html);
    }

    /**
     * Helper to close an accordion item inside mod_form.
     *
     * @param MoodleQuickForm $mform Target quiz form.
     * @param bool $usegrid Whether an inner 2-column grid wrapper was opened.
     * @return void
     */
    private static function add_accordion_close(MoodleQuickForm $mform, bool $usegrid = false): void {
        $html = $usegrid ? '</div></div></div></div>' : '</div></div></div>';
        $mform->addElement('html', $html);
    }

    /**
     * Helper to add a boolean advcheckbox field with checkbox on the left, clean friendly label, and native ? help.
     *
     * @param MoodleQuickForm $mform Target quiz form.
     * @param string $name Setting field name without examguardian_ prefix.
     * @param int $default Default 0/1 value.
     * @return void
     */
    private static function add_bool_field(MoodleQuickForm $mform, string $name, int $default): void {
        $elname = 'examguardian_' . $name;
        $mform->addElement(
            'advcheckbox',
            $elname,
            get_string($name, 'quizaccess_examguardian'),
            ''
        );
        $mform->addHelpButton($elname, $name, 'quizaccess_examguardian');
        $mform->setDefault($elname, $default);
    }

    /**
     * Helper to add an integer text field with native help button.
     *
     * @param MoodleQuickForm $mform Target quiz form.
     * @param string $name Setting field name without examguardian_ prefix.
     * @param int $default Default integer value.
     * @return void
     */
    private static function add_int_field(MoodleQuickForm $mform, string $name, int $default): void {
        $elname = 'examguardian_' . $name;
        $mform->addElement('text', $elname, get_string($name, 'quizaccess_examguardian'), ['size' => 5]);
        $mform->setType($elname, PARAM_INT);
        $mform->addHelpButton($elname, $name, 'quizaccess_examguardian');
        $mform->setDefault($elname, $default);
    }

    /**
     * Helper to add a customisable message textarea pre-filled with editable default text and native ? help.
     *
     * @param MoodleQuickForm $mform Target quiz form.
     * @param string $name Message field name without examguardian_ prefix.
     * @param string $default Default editable text.
     * @return void
     */
    private static function add_textarea_field(MoodleQuickForm $mform, string $name, string $default): void {
        $elname = 'examguardian_' . $name;
        $mform->addElement(
            'textarea',
            $elname,
            get_string($name, 'quizaccess_examguardian'),
            ['rows' => 3, 'cols' => 60]
        );
        $mform->setType($elname, PARAM_TEXT);
        $mform->addHelpButton($elname, $name, 'quizaccess_examguardian');
        $mform->setDefault($elname, $default);
    }
}
