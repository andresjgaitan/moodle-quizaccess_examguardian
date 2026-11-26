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

use mod_quiz\form\preflight_check_form;
use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use quizaccess_examguardian\hook_callbacks;
use quizaccess_examguardian\incident_manager;
use quizaccess_examguardian\output\preflight_panel;
use quizaccess_examguardian\settings_manager;

/**
 * ExamGuardian quiz access rule implementation for Moodle 5.3 LTS.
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
     * @param quiz_settings $quizobj
     * @param int $timenow
     * @param stdClass $settings
     * @param bool $historicalonly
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
     * @param quiz_settings $quizobj
     * @param int $timenow
     * @param bool $canignoretimelimits
     * @return self|null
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
     * @return string[]
     */
    public function description(): array {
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
            $messages[] = html_writer::link($url, $label, ['class' => 'btn btn-outline-secondary btn-sm mt-1']);
        }

        return $messages;
    }

    /**
     * Require preflight commitment & automated checklist before starting or resuming an attempt.
     *
     * Stored per quiz ID in session (matching quizaccess_password) to prevent double preflight
     * when transitioning from startattempt.php (attemptid=null) into attempt.php (attemptid=N).
     * Teacher previews are never blocked.
     *
     * @param int|null $attemptid
     * @return bool
     */
    public function is_preflight_check_required($attemptid): bool {
        global $SESSION;

        if ($this->historicalonly || $this->quizobj->is_preview_user()) {
            return false;
        }

        return empty($SESSION->examguardian_preflight[$this->quiz->id]);
    }

    /**
     * Add preflight rules summary, automated technical checklist, and acknowledgement checkbox.
     *
     * @param preflight_check_form $quizform
     * @param MoodleQuickForm $mform
     * @param int|null $attemptid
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

        $mform->addElement('header', 'examguardianpreflighthdr', get_string('preflight_title', 'quizaccess_examguardian'));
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
     * @param array $data
     * @param array $files
     * @param array $errors
     * @param int|null $attemptid
     * @return array
     */
    public function validate_preflight_check($data, $files, $errors, $attemptid): array {
        if (empty($data['examguardian_ack'])) {
            $errors['examguardian_ack'] = get_string('preflight_ack_required', 'quizaccess_examguardian');
        }
        return $errors;
    }

    /**
     * Record that preflight was passed in the current PHP session and allow clean session reclaim if resuming.
     *
     * @param int|null $attemptid
     * @return void
     */
    public function notify_preflight_check_passed($attemptid): void {
        global $SESSION;

        if (!isset($SESSION->examguardian_preflight)) {
            $SESSION->examguardian_preflight = [];
        }
        $SESSION->examguardian_preflight[$this->quiz->id] = true;

        // If resuming an existing attempt after re-passing preflight, allow clean token claim.
        if (!empty($attemptid) && !empty($this->settings->logincidents)) {
            incident_manager::allow_session_reclaim((int) $attemptid);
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
     * @param moodle_page $page
     * @return void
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

        $context = $this->quizobj->get_context();

        // Lightweight student-only anti-copy/capture protection on review.php (no fullscreen, focus, heartbeat, or DB logs).
        if ($page->pagetype === 'mod-quiz-review') {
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
            ]);
            $page->requires->js_call_amd(
                'quizaccess_examguardian/monitor',
                'init',
                ['quizaccess-examguardian-monitor-data']
            );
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

        $logincidents = !empty($this->settings->logincidents);
        $activecount = $logincidents ? incident_manager::get_active_violation_count($attemptid) : 0;
        $graceused = $logincidents ? incident_manager::has_used_initial_grace($attemptid) : false;

        $config = [
            'attemptid' => $attemptid,
            'quizid' => (int) $this->quiz->id,
            'profilemode' => (string) $this->settings->profilemode,
            'isdeterrent' => ($this->settings->profilemode === settings_manager::MODE_DETERRENT),
            'logincidents' => $logincidents,
            'requirefullscreen' => !empty($this->settings->requirefullscreen) && ($attemptobj->get_num_pages() <= 1),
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
            'notifyteacher' => !empty($this->settings->notifyteacher),
            'activecount' => $activecount,
            'graceused' => $graceused,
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

        hook_callbacks::set_monitor_config($config);
        $page->requires->js_call_amd('quizaccess_examguardian/monitor', 'init', ['quizaccess-examguardian-monitor-data']);
    }

    /**
     * Add ExamGuardian configuration section into the standard Moodle quiz form (mod_quiz_mod_form).
     *
     * @param mod_quiz_mod_form $quizform
     * @param MoodleQuickForm $mform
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

        // Top-level collapsible section inside the Quiz settings form.
        $mform->addElement('header', 'examguardianhdr', get_string('section_header', 'quizaccess_examguardian'));

        // Introductory explanation paragraph.
        $mform->addElement(
            'html',
            html_writer::tag('p', get_string('section_intro', 'quizaccess_examguardian'), [
                'class' => 'text-muted small mb-3 quizaccess-examguardian-intro',
            ])
        );

        // Full-width master enable switch (checkbox on the left with clickable label + native ? help).
        $mform->addElement('html', '<div class="quizaccess-examguardian-fullwidth-check">');
        $mform->addElement(
            'advcheckbox',
            'examguardian_enabled',
            get_string('enabled', 'quizaccess_examguardian'),
            ''
        );
        $mform->addHelpButton('examguardian_enabled', 'enabled', 'quizaccess_examguardian');
        $mform->setDefault('examguardian_enabled', (int) $defaults->enabled);
        $mform->addElement('html', '</div>');

        // Hidden canonical mode tracker.
        $mform->addElement('hidden', 'examguardian_profilemode', $defaults->profilemode);
        $mform->setType('examguardian_profilemode', PARAM_ALPHA);

        // Wrapper controlled by JS when examguardian_enabled is toggled.
        $mform->addElement('html', '<div class="quizaccess-examguardian-settings-body" data-region="eg-settings-body">');

        // 3 Quick Mode cards + Customised badge.
        $modehtml = $OUTPUT->render_from_template('quizaccess_examguardian/form_mode_selector', [
            'modeintro' => get_string('mode_intro', 'quizaccess_examguardian'),
            'modes' => [
                [
                    'key' => settings_manager::MODE_DETERRENT,
                    'title' => get_string('mode_deterrent', 'quizaccess_examguardian'),
                    'subtitle' => get_string('mode_deterrent_short', 'quizaccess_examguardian'),
                    'help' => get_string('mode_deterrent_help', 'quizaccess_examguardian'),
                    'recommended' => false,
                ],
                [
                    'key' => settings_manager::MODE_BALANCED,
                    'title' => get_string('mode_balanced', 'quizaccess_examguardian'),
                    'subtitle' => get_string('mode_balanced_short', 'quizaccess_examguardian'),
                    'help' => get_string('mode_balanced_help', 'quizaccess_examguardian'),
                    'recommended' => true,
                    'recommendedlabel' => get_string('mode_recommended_badge', 'quizaccess_examguardian'),
                ],
                [
                    'key' => settings_manager::MODE_STRICT,
                    'title' => get_string('mode_strict', 'quizaccess_examguardian'),
                    'subtitle' => get_string('mode_strict_short', 'quizaccess_examguardian'),
                    'help' => get_string('mode_strict_help', 'quizaccess_examguardian'),
                    'recommended' => false,
                ],
            ],
            'custombadge' => get_string('mode_custom', 'quizaccess_examguardian'),
            'selectlabel' => get_string('mode_selector_label', 'quizaccess_examguardian'),
            'presetsjson' => json_encode(settings_manager::get_mode_presets(), JSON_UNESCAPED_UNICODE),
        ]);
        $mform->addElement('html', $modehtml);

        // Always-visible independent "Save incident log" checkbox (left checkbox + clickable label + native ? help).
        $mform->addElement('html', '<div class="quizaccess-examguardian-fullwidth-check">');
        $mform->addElement(
            'advcheckbox',
            'examguardian_logincidents',
            get_string('logincidents', 'quizaccess_examguardian'),
            ''
        );
        $mform->addHelpButton('examguardian_logincidents', 'logincidents', 'quizaccess_examguardian');
        $mform->setDefault('examguardian_logincidents', (int) $defaults->logincidents);
        $mform->addElement('html', '</div>');

        // Conditional warning when logincidents=0 and autoclose=1.
        $volatilewarn = html_writer::div(
            get_string('warning_volatile_autoclose', 'quizaccess_examguardian'),
            'alert alert-warning quizaccess-examguardian-volatile-alert d-none',
            ['data-region' => 'eg-volatile-warning', 'role' => 'alert']
        );
        $mform->addElement('html', $volatilewarn);

        // Fine-tuning Bootstrap 5 accordion (all 4 panels collapsed by default).
        $mform->addElement('html', '<div class="accordion quizaccess-examguardian-accordion my-3" id="eg-finetune-accordion">');

        // Accordion 1: Content protection (2-column grid on desktop).
        self::add_accordion_open($mform, 'eg-acc-content', get_string('group_content_prevention', 'quizaccess_examguardian'), true);
        self::add_bool_field($mform, 'detectrightclick', (int) $defaults->detectrightclick);
        self::add_bool_field($mform, 'detectselection', (int) $defaults->detectselection);
        self::add_bool_field($mform, 'detectpaste', (int) $defaults->detectpaste);
        self::add_bool_field($mform, 'detectcopycut', (int) $defaults->detectcopycut);
        self::add_bool_field($mform, 'detectprint', (int) $defaults->detectprint);
        self::add_bool_field($mform, 'detectprintscreen', (int) $defaults->detectprintscreen);
        self::add_bool_field($mform, 'detectdevtools', (int) $defaults->detectdevtools);
        self::add_bool_field($mform, 'detectoverlays', (int) $defaults->detectoverlays);
        self::add_bool_field($mform, 'detectagents', (int) $defaults->detectagents);
        $mform->disabledIf('examguardian_detectagents', 'examguardian_enabled', 'notchecked');
        self::add_accordion_close($mform, true);

        // Accordion 2: Exam environment (windows and fullscreen).
        // First 6 controls in 2-column desktop grid, followed by fullscreen full-width at the bottom.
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
        self::add_bool_field($mform, 'autoclose', (int) $defaults->autoclose);
        self::add_accordion_close($mform, true);

        // Accordion 4: Customisable messages (4 textareas pre-populated with editable default texts).
        self::add_accordion_open($mform, 'eg-acc-messages', get_string('group_custom_messages', 'quizaccess_examguardian'), false);
        self::add_textarea_field($mform, 'preflightmessage', settings_manager::get_default_message_text('preflightmessage'));
        self::add_textarea_field($mform, 'modalmessage', settings_manager::get_default_message_text('modalmessage'));
        self::add_textarea_field($mform, 'inactivitymessage', settings_manager::get_default_message_text('inactivitymessage'));
        self::add_textarea_field($mform, 'closedmessage', settings_manager::get_default_message_text('closedmessage'));
        self::add_accordion_close($mform, false);

        $mform->addElement('html', '</div>'); // Close accordion.

        // Honest technical limitations note rendered as 3 clean paragraphs.
        $mform->addElement(
            'html',
            html_writer::div(
                format_text(get_string('technical_honesty_note', 'quizaccess_examguardian'), FORMAT_MARKDOWN),
                'alert alert-info small quizaccess-examguardian-honesty-note mb-2'
            )
        );

        $mform->addElement('html', '</div>'); // Close eg-settings-body.

        // Initialise interactive mode presets & smart overwrite confirmation JS (payload passed via DOM data attribute).
        $PAGE->requires->js_call_amd(
            'quizaccess_examguardian/settings_form',
            'init',
            ['quizaccess-examguardian-mode-wrapper']
        );
    }

    /**
     * Validate numeric parameter bounds on quiz settings submission.
     *
     * @param array $errors
     * @param array $data
     * @param array $files
     * @param mod_quiz_mod_form $quizform
     * @return array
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

        return $errors;
    }

    /**
     * Save quiz settings when the quiz form is saved.
     *
     * @param stdClass $quiz
     * @return void
     */
    public static function save_settings($quiz): void {
        settings_manager::save_quiz_settings($quiz);
    }

    /**
     * Delete all ExamGuardian settings and logs when a quiz is deleted.
     *
     * @param stdClass $quiz
     * @return void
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
     * @param int $quizid
     * @return array<string, mixed>
     */
    public static function get_extra_settings($quizid): array {
        return settings_manager::get_prefixed_settings_for_quiz((int) $quizid);
    }

    /**
     * Helper to open a collapsed Bootstrap 5 accordion item inside mod_form.
     *
     * @param MoodleQuickForm $mform
     * @param string $id
     * @param string $title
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
        $html = '<div class="accordion-item">'
            . '<h3 class="accordion-header" id="' . $id . '-hdr">'
            . '<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" '
            . 'data-bs-target="#' . $id . '-body" aria-expanded="false" aria-controls="' . $id . '-body">'
            . $safetitle
            . '</button>'
            . '</h3>'
            . '<div id="' . $id . '-body" class="accordion-collapse collapse" aria-labelledby="' . $id . '-hdr">'
            . '<div class="accordion-body">';
        if ($usegrid) {
            $html .= '<div class="quizaccess-examguardian-grid2">';
        }
        $mform->addElement('html', $html);
    }

    /**
     * Helper to close a Bootstrap 5 accordion item inside mod_form.
     *
     * @param MoodleQuickForm $mform
     * @param bool $usegrid
     * @return void
     */
    private static function add_accordion_close(MoodleQuickForm $mform, bool $usegrid = false): void {
        $html = $usegrid ? '</div></div></div></div>' : '</div></div></div>';
        $mform->addElement('html', $html);
    }

    /**
     * Helper to add a boolean advcheckbox field with checkbox on the left, clean friendly label, and native ? help.
     *
     * @param MoodleQuickForm $mform
     * @param string $name
     * @param int $default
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
     * @param MoodleQuickForm $mform
     * @param string $name
     * @param int $default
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
     * @param MoodleQuickForm $mform
     * @param string $name
     * @param string $default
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
