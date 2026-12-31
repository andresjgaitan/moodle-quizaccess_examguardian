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

use context;
use core_text;
use stdClass;

/**
 * Settings and profile mode manager for quizaccess_examguardian.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settings_manager {
    /** @var string Settings table name (23 chars <= 28). */
    public const TABLE_SETTINGS = 'quizaccess_examguardian';

    /** @var string Attempt state table name (27 chars <= 28). */
    public const TABLE_STATE = 'quizaccess_examguardian_att';

    /** @var string Incident log table name (27 chars <= 28). */
    public const TABLE_LOG = 'quizaccess_examguardian_log';

    /** @var string Deterrent / basic mode. */
    public const MODE_DETERRENT = 'deterrent';

    /** @var string Balanced / recommended mode. */
    public const MODE_BALANCED = 'balanced';

    /** @var string Strict / summative exam mode. */
    public const MODE_STRICT = 'strict';

    /** @var string Customised mode (manually edited). */
    public const MODE_CUSTOM = 'custom';

    /** @var int Default retention period in days for incident logs. */
    public const DEFAULT_RETENTION_DAYS = 180;

    /** @var int Maximum allowed retention period in days (10 years). */
    public const MAX_RETENTION_DAYS = 3650;

    /** @var int Maximum character length for customisable student-facing messages. */
    public const MAX_MESSAGE_LENGTH = 4000;

    /**
     * @var string[] All configurable fields stored per quiz (excluding id, quizid, usermodified, timemodified).
     *
     * Note: consolemessage is retained in schema and backup/restore for backwards compatibility;
     * the runtime browser console reuses preflightmessage unless a legacy consolemessage value exists.
     */
    public const SETTING_FIELDS = [
        'enabled',
        'profilemode',
        'logincidents',
        'retentiondays',
        'requirefullscreen',
        'detectfocus',
        'focusgrace',
        'detectcopycut',
        'detectpaste',
        'detectrightclick',
        'detectselection',
        'detectprint',
        'detectprintscreen',
        'detectdevtools',
        'detectoverlays',
        'detectagents',
        'detectinactivity',
        'inactivityseconds',
        'detectsession',
        'heartbeatinterval',
        'initialgrace',
        'maxwarnings',
        'autoclose',
        'notifyteacher',
        'preflightmessage',
        'modalmessage',
        'inactivitymessage',
        'closedmessage',
        'consolemessage',
    ];

    /** @var string[] Boolean fields stored as 0/1 integers. */
    public const BOOLEAN_FIELDS = [
        'enabled',
        'logincidents',
        'requirefullscreen',
        'detectfocus',
        'detectcopycut',
        'detectpaste',
        'detectrightclick',
        'detectselection',
        'detectprint',
        'detectprintscreen',
        'detectdevtools',
        'detectoverlays',
        'detectagents',
        'detectinactivity',
        'detectsession',
        'initialgrace',
        'autoclose',
        'notifyteacher',
    ];

    /**
     * @var string[] Text fields that default dynamically via get_string() when empty.
     *
     * Includes legacy consolemessage column preserved for schema backwards compatibility (QA-16).
     */
    public const MESSAGE_FIELDS = [
        'preflightmessage',
        'modalmessage',
        'inactivitymessage',
        'closedmessage',
        'consolemessage',
    ];

    /**
     * Return preset parameter maps for the three quick modes.
     *
     * Intentionally excludes retentiondays so switching quick modes never overwrites
     * a teacher's per-quiz retention period.
     *
     * @return array<string, array<string, int>> Preset field maps keyed by mode constant.
     */
    public static function get_mode_presets(): array {
        return [
            self::MODE_DETERRENT => [
                'logincidents' => 0,
                'requirefullscreen' => 0,
                'detectfocus' => 1,
                'focusgrace' => 10,
                'detectcopycut' => 1,
                'detectpaste' => 1,
                'detectrightclick' => 1,
                'detectselection' => 1,
                'detectprint' => 1,
                'detectprintscreen' => 1,
                'detectdevtools' => 1,
                'detectoverlays' => 0,
                'detectagents' => 0,
                'detectinactivity' => 0,
                'inactivityseconds' => 15,
                'detectsession' => 0,
                'heartbeatinterval' => 20,
                'initialgrace' => 0,
                'maxwarnings' => 0,
                'autoclose' => 0,
                'notifyteacher' => 0,
            ],
            self::MODE_BALANCED => [
                'logincidents' => 1,
                'requirefullscreen' => 1,
                'detectfocus' => 1,
                'focusgrace' => 5,
                'detectcopycut' => 1,
                'detectpaste' => 1,
                'detectrightclick' => 1,
                'detectselection' => 1,
                'detectprint' => 1,
                'detectprintscreen' => 1,
                'detectdevtools' => 1,
                'detectoverlays' => 0,
                'detectagents' => 1,
                'detectinactivity' => 1,
                'inactivityseconds' => 15,
                'detectsession' => 0,
                'heartbeatinterval' => 20,
                'initialgrace' => 1,
                'maxwarnings' => 5,
                'autoclose' => 0,
                'notifyteacher' => 1,
            ],
            self::MODE_STRICT => [
                'logincidents' => 1,
                'requirefullscreen' => 1,
                'detectfocus' => 1,
                'focusgrace' => 3,
                'detectcopycut' => 1,
                'detectpaste' => 1,
                'detectrightclick' => 1,
                'detectselection' => 1,
                'detectprint' => 1,
                'detectprintscreen' => 1,
                'detectdevtools' => 1,
                'detectoverlays' => 1,
                'detectagents' => 1,
                'detectinactivity' => 1,
                'inactivityseconds' => 15,
                'detectsession' => 1,
                'heartbeatinterval' => 20,
                'initialgrace' => 1,
                'maxwarnings' => 3,
                'autoclose' => 1,
                'notifyteacher' => 1,
            ],
        ];
    }

    /**
     * Return the site-wide default incident log retention period in days (0 = no automatic deletion).
     *
     * @return int Clamped retention period between 0 and MAX_RETENTION_DAYS.
     */
    public static function get_global_retention_days(): int {
        $configured = get_config('quizaccess_examguardian', 'retentiondays');
        if ($configured === false || $configured === null || $configured === '') {
            return self::DEFAULT_RETENTION_DAYS;
        }
        return self::clamp_int($configured, 0, self::MAX_RETENTION_DAYS);
    }

    /**
     * Return global site defaults configured in admin settings (falling back to Balanced preset).
     *
     * @return stdClass Default settings object with all configurable properties populated.
     */
    public static function get_global_defaults(): stdClass {
        $presets = self::get_mode_presets();
        $base = $presets[self::MODE_BALANCED];
        $config = get_config('quizaccess_examguardian');

        $defaults = new stdClass();
        $defaults->enabled = isset($config->default_enabled) ? (int) (bool) $config->default_enabled : 0;
        $defaults->profilemode = (!empty($config->default_profilemode) &&
            in_array($config->default_profilemode, [self::MODE_DETERRENT, self::MODE_BALANCED, self::MODE_STRICT], true))
            ? $config->default_profilemode
            : self::MODE_BALANCED;

        foreach ($base as $key => $fallback) {
            $cfgkey = 'default_' . $key;
            $defaults->$key = isset($config->$cfgkey) ? (int) $config->$cfgkey : $fallback;
        }

        $defaults->retentiondays = self::get_global_retention_days();

        foreach (self::MESSAGE_FIELDS as $field) {
            $cfgkey = 'default_' . $field;
            $defaults->$field = isset($config->$cfgkey) ? (string) $config->$cfgkey : '';
        }

        return $defaults;
    }

    /**
     * Load raw quiz settings record from DB if it exists.
     *
     * @param int $quizid Quiz instance ID.
     * @return stdClass|null Database record or null if not saved yet.
     * @throws \dml_exception If a database query error occurs.
     */
    public static function get_quiz_settings(int $quizid): ?stdClass {
        global $DB;

        if ($quizid <= 0) {
            return null;
        }

        $record = $DB->get_record(self::TABLE_SETTINGS, ['quizid' => $quizid]);
        return $record ?: null;
    }

    /**
     * Load effective typed settings for a quiz (merging DB record over global defaults).
     *
     * @param int $quizid Quiz instance ID.
     * @return stdClass Normalised effective settings object.
     * @throws \dml_exception If a database query error occurs.
     */
    public static function get_effective_settings(int $quizid): stdClass {
        $defaults = self::get_global_defaults();
        $record = self::get_quiz_settings($quizid);
        if (!$record) {
            $defaults->quizid = $quizid;
            return $defaults;
        }

        return self::normalise_record($record, $quizid);
    }

    /**
     * Return the default editable text for a customisable message field (site admin override or active language string).
     *
     * @param string $field One of MESSAGE_FIELDS.
     * @return string Default message text in current language or site admin override.
     */
    public static function get_default_message_text(string $field): string {
        $globalval = get_config('quizaccess_examguardian', 'default_' . $field);
        if (is_string($globalval) && trim($globalval) !== '') {
            return trim($globalval);
        }
        return get_string('default_' . $field, 'quizaccess_examguardian');
    }

    /**
     * Return the teacher-facing technical honesty note (site admin override or localised default).
     *
     * @param context|null $context Optional Moodle context for applying text filters (e.g. Multi-lang).
     * @return string Technical honesty note text.
     */
    public static function get_technical_honesty_note(?context $context = null): string {
        $globalval = get_config('quizaccess_examguardian', 'default_technicalnote');
        if (is_string($globalval) && trim($globalval) !== '') {
            $raw = trim($globalval);
            if ($context !== null) {
                $formatted = format_text($raw, FORMAT_PLAIN, [
                    'context' => $context,
                    'para' => false,
                    'noclean' => false,
                ]);
                return trim(strip_tags($formatted));
            }
            return $raw;
        }
        return get_string('technical_honesty_note', 'quizaccess_examguardian');
    }

    /**
     * Convert DB record to prefixed form array for quiz access_manager::get_extra_settings().
     *
     * Empty/null message fields are pre-populated with the editable default text in the teacher's current language.
     *
     * @param int $quizid Quiz instance ID.
     * @return array<string, mixed> Prefixed key-value pairs (examguardian_*) for mod_quiz_mod_form.
     * @throws \dml_exception If a database query error occurs.
     */
    public static function get_prefixed_settings_for_quiz(int $quizid): array {
        $record = self::get_quiz_settings($quizid);
        if (!$record) {
            return [];
        }

        $result = [];
        foreach (self::SETTING_FIELDS as $field) {
            if (!property_exists($record, $field)) {
                continue;
            }
            $val = $record->$field;
            if (in_array($field, self::MESSAGE_FIELDS, true) && ($val === null || trim((string) $val) === '')) {
                $val = self::get_default_message_text($field);
            }
            $result['examguardian_' . $field] = $val;
        }
        return $result;
    }

    /**
     * Save or update quiz settings submitted from mod_quiz_mod_form.
     *
     * The form has no ExamGuardian fields for people without the configure capability. A quiz they create gets the
     * site defaults if supervision is enabled by default, while an update never changes the stored settings.
     *
     * @param stdClass $quiz Submitted quiz form data containing quiz->id and examguardian_* fields.
     * @return void
     * @throws \dml_exception If a database read or write fails.
     */
    public static function save_quiz_settings(stdClass $quiz): void {
        global $DB, $USER;

        if (empty($quiz->id)) {
            return;
        }

        $defaults = self::get_global_defaults();
        if (!property_exists($quiz, 'examguardian_enabled')) {
            // Only quiz_add_instance() sets timecreated, so this is a new quiz saved without the fields.
            if (empty($quiz->timecreated) || empty($defaults->enabled)) {
                return;
            }
            $quiz = clone $quiz;
            $quiz->examguardian_enabled = 1;
        }

        $quizid = (int) $quiz->id;
        $existing = $DB->get_record(self::TABLE_SETTINGS, ['quizid' => $quizid]);

        $record = new stdClass();
        $record->quizid = $quizid;
        $record->enabled = !empty($quiz->examguardian_enabled) ? 1 : 0;

        foreach (self::SETTING_FIELDS as $field) {
            if ($field === 'enabled') {
                continue;
            }
            $record->$field = self::resolve_submitted_field_value($quiz, $field, $existing ?: null, $defaults);
        }

        // Enforce single-page layout requirement for requirefullscreen on save.
        $submittedqpp = isset($quiz->questionsperpage) ? (int) $quiz->questionsperpage : null;
        $issinglepage = ($submittedqpp !== null)
            ? ($submittedqpp === 0)
            : self::is_single_page_quiz($quizid);

        if ($submittedqpp !== null && $submittedqpp !== 0) {
            $record->requirefullscreen = 0;
        }

        $record = self::normalise_record($record, $quizid, $issinglepage);
        $record->usermodified = !empty($USER->id) ? (int) $USER->id : 0;
        $record->timemodified = time();

        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record(self::TABLE_SETTINGS, $record);
        } else {
            $DB->insert_record(self::TABLE_SETTINGS, $record);
        }
    }

    /**
     * Determine whether a quiz is configured as a single-page layout (questionsperpage = 0 and no slots on page > 1).
     *
     * @param int $quizid Quiz instance ID.
     * @param int|null $questionsperpage Optional override value (e.g. from submitted form data).
     * @return bool True if all questions are displayed on a single page.
     * @throws \dml_exception If a database query fails.
     */
    public static function is_single_page_quiz(int $quizid, ?int $questionsperpage = null): bool {
        global $DB;

        if ($questionsperpage === null && $quizid > 0) {
            $qpp = $DB->get_field('quiz', 'questionsperpage', ['id' => $quizid]);
            if ($qpp !== false) {
                $questionsperpage = (int) $qpp;
            }
        }

        if ($questionsperpage !== null && $questionsperpage !== 0) {
            return false;
        }

        if ($quizid > 0 && $DB->record_exists_select('quiz_slots', 'quizid = :quizid AND page > 1', ['quizid' => $quizid])) {
            return false;
        }

        return true;
    }

    /**
     * Delete all ExamGuardian settings, attempt states, and incident logs for a quiz.
     *
     * @param int $quizid Quiz instance ID.
     * @return void
     * @throws \dml_exception If a database deletion fails.
     */
    public static function delete_quiz_data(int $quizid): void {
        global $DB;

        if ($quizid <= 0) {
            return;
        }

        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records(self::TABLE_LOG, ['quizid' => $quizid]);
        $DB->delete_records(self::TABLE_STATE, ['quizid' => $quizid]);
        $DB->delete_records(self::TABLE_SETTINGS, ['quizid' => $quizid]);
        $transaction->allow_commit();
    }

    /**
     * Check whether any historical incident or state records exist for a quiz.
     *
     * @param int $quizid Quiz instance ID.
     * @return bool True if at least one log or attempt state row exists.
     * @throws \dml_exception If a database query fails.
     */
    public static function has_historical_data(int $quizid): bool {
        global $DB;

        if ($quizid <= 0) {
            return false;
        }

        return $DB->record_exists(self::TABLE_LOG, ['quizid' => $quizid]) ||
            $DB->record_exists(self::TABLE_STATE, ['quizid' => $quizid]);
    }

    /**
     * Normalise, sanitise, clamp, and detect profile mode for a settings object.
     *
     * @param stdClass $record Raw settings record (from DB, form submission, or backup restore).
     * @param int $quizid Quiz instance ID.
     * @param bool|null $singlepage Optional single-page flag (defaults to checking quiz layout when null).
     * @return stdClass Normalised settings record ready for storage or runtime use.
     * @throws \dml_exception If single-page layout lookup fails.
     */
    public static function normalise_record(stdClass $record, int $quizid, ?bool $singlepage = null): stdClass {
        $defaults = self::get_global_defaults();
        $out = new stdClass();
        $out->quizid = $quizid;

        foreach (self::BOOLEAN_FIELDS as $field) {
            $out->$field = isset($record->$field) ? (int) (bool) $record->$field : (int) $defaults->$field;
        }

        $out->focusgrace = self::clamp_int($record->focusgrace ?? $defaults->focusgrace, 0, 60);
        $out->inactivityseconds = self::clamp_int($record->inactivityseconds ?? $defaults->inactivityseconds, 5, 300);
        $out->heartbeatinterval = self::clamp_int($record->heartbeatinterval ?? $defaults->heartbeatinterval, 10, 60);
        $out->maxwarnings = self::clamp_int($record->maxwarnings ?? $defaults->maxwarnings, 0, 50);

        $rawretention = (isset($record->retentiondays) && $record->retentiondays !== '')
            ? $record->retentiondays
            : $defaults->retentiondays;
        $out->retentiondays = self::clamp_int($rawretention, 0, self::MAX_RETENTION_DAYS);

        foreach (self::MESSAGE_FIELDS as $field) {
            $raw = isset($record->$field) ? (string) $record->$field : '';
            $cleaned = trim(clean_param($raw, PARAM_TEXT));
            $cleaned = core_text::substr($cleaned, 0, self::MAX_MESSAGE_LENGTH);
            $out->$field = ($cleaned === '') ? null : $cleaned;
        }

        $validmodes = [self::MODE_DETERRENT, self::MODE_BALANCED, self::MODE_STRICT, self::MODE_CUSTOM];
        $submittedmode = isset($record->profilemode) && in_array($record->profilemode, $validmodes, true)
            ? $record->profilemode
            : self::MODE_BALANCED;

        $issingle = $singlepage ?? self::is_single_page_quiz($quizid);
        $out->profilemode = self::detect_matching_mode($out, $submittedmode, $issingle);

        return $out;
    }

    /**
     * Detect whether the settings match one of the canonical modes (ignoring independent logincidents and retentiondays).
     *
     * On multipage quizzes ($singlepage === false), requirefullscreen is compared against 0 so Balanced and Strict
     * remain recognised without falsely falling back to "custom".
     *
     * @param stdClass $settings Normalised quiz settings object.
     * @param string $submittedmode Preferred mode to check first.
     * @param bool $singlepage True when the quiz displays all questions on one page.
     * @return string Matched mode constant (deterrent, balanced, strict, or custom).
     */
    public static function detect_matching_mode(
        stdClass $settings,
        string $submittedmode = self::MODE_BALANCED,
        bool $singlepage = true
    ): string {
        $presets = self::get_mode_presets();

        $order = array_unique(array_filter([
            isset($presets[$submittedmode]) ? $submittedmode : null,
            self::MODE_DETERRENT,
            self::MODE_BALANCED,
            self::MODE_STRICT,
        ]));

        foreach ($order as $mode) {
            if (self::matches_mode_preset($settings, $presets[$mode], $singlepage)) {
                return $mode;
            }
        }

        return self::MODE_CUSTOM;
    }

    /**
     * Resolve a customisable message with fallback: quiz value -> global admin value -> dynamic get_string().
     *
     * @param stdClass $settings Effective quiz settings.
     * @param string $field Field name (preflightmessage, modalmessage, inactivitymessage, closedmessage, consolemessage).
     * @param string $defaultstringkey Language string key in quizaccess_examguardian.
     * @param context $context Module context for format_text (supports Multi-lang filter).
     * @param mixed $a Optional placeholder object/string for get_string().
     * @param bool $plaintext Whether to return stripped plain text (e.g. for browser console).
     * @return string Formatted message text safe for display.
     */
    public static function resolve_message(
        stdClass $settings,
        string $field,
        string $defaultstringkey,
        context $context,
        $a = null,
        bool $plaintext = false
    ): string {
        $raw = isset($settings->$field) ? trim((string) $settings->$field) : '';
        if ($raw === '') {
            $globalval = get_config('quizaccess_examguardian', 'default_' . $field);
            $raw = is_string($globalval) ? trim($globalval) : '';
        }

        if ($raw !== '') {
            $formatted = format_text($raw, FORMAT_PLAIN, [
                'context' => $context,
                'para' => false,
                'noclean' => false,
            ]);
            if ($plaintext) {
                return trim(html_to_text($formatted, 0, false));
            }
            return trim(strip_tags($formatted));
        }

        return get_string($defaultstringkey, 'quizaccess_examguardian', $a);
    }

    /**
     * Build a human-readable list of active rules for the preflight screen and modal reminder.
     *
     * @param stdClass $settings Effective quiz settings.
     * @return string[] List of localised rule summary strings.
     */
    public static function build_active_rules_summary(stdClass $settings): array {
        $items = [];

        $rulesmap = [
            'requirefullscreen' => 'rule_summary_fullscreen',
            'detectfocus' => 'rule_summary_focus',
        ];
        foreach ($rulesmap as $flag => $langkey) {
            if (!empty($settings->$flag)) {
                $items[] = get_string($langkey, 'quizaccess_examguardian');
            }
        }

        if (!empty($settings->detectcopycut) || !empty($settings->detectrightclick) || !empty($settings->detectselection)) {
            $items[] = get_string('rule_summary_content', 'quizaccess_examguardian');
        }

        $tailrules = [
            'detectpaste' => 'rule_summary_paste',
            'detectprint' => 'rule_summary_print',
            'detectprintscreen' => 'rule_summary_printscreen',
            'detectdevtools' => 'rule_summary_devtools',
            'detectoverlays' => 'rule_summary_overlays',
            'detectagents' => 'rule_summary_agents',
            'detectinactivity' => 'rule_summary_inactivity',
            'detectsession' => 'rule_summary_session',
        ];
        foreach ($tailrules as $flag => $langkey) {
            if (!empty($settings->$flag)) {
                $items[] = get_string($langkey, 'quizaccess_examguardian');
            }
        }

        return $items;
    }

    /**
     * Get the human-readable label for a profile mode.
     *
     * @param string $mode Profile mode identifier.
     * @return string Localised profile mode label.
     */
    public static function get_mode_label(string $mode): string {
        $map = [
            self::MODE_DETERRENT => 'mode_deterrent',
            self::MODE_BALANCED => 'mode_balanced',
            self::MODE_STRICT => 'mode_strict',
            self::MODE_CUSTOM => 'mode_custom',
        ];
        $key = $map[$mode] ?? 'mode_custom';
        return get_string($key, 'quizaccess_examguardian');
    }

    /**
     * Resolve a single submitted field value from quiz form data, existing DB record, or global defaults.
     *
     * Message fields equal to built-in or site defaults are stored as NULL to preserve dynamic en/es translation.
     *
     * @param stdClass $quiz Submitted quiz form data.
     * @param string $field Field name without prefix.
     * @param stdClass|null $existing Existing settings DB record if updating.
     * @param stdClass $defaults Global defaults object.
     * @return mixed Resolved field value ready for normalisation.
     */
    private static function resolve_submitted_field_value(
        stdClass $quiz,
        string $field,
        ?stdClass $existing,
        stdClass $defaults
    ) {
        $formkey = 'examguardian_' . $field;
        if (!property_exists($quiz, $formkey)) {
            if ($existing && property_exists($existing, $field)) {
                return $existing->$field;
            }
            return $defaults->$field;
        }

        $val = $quiz->$formkey;
        if (!in_array($field, self::MESSAGE_FIELDS, true)) {
            return $val;
        }

        $normalised = self::normalise_text_for_compare((string) $val);
        $defaulttext = self::normalise_text_for_compare(self::get_default_message_text($field));
        $langdefault = self::normalise_text_for_compare(get_string('default_' . $field, 'quizaccess_examguardian'));
        if ($normalised === '' || $normalised === $defaulttext || $normalised === $langdefault) {
            return null;
        }

        return $val;
    }

    /**
     * Check whether a normalised settings object matches a single preset map.
     *
     * @param stdClass $settings Normalised settings object.
     * @param array $preset Expected preset field values.
     * @param bool $singlepage Whether quiz layout is single-page.
     * @return bool True when every preset-controlled field matches.
     */
    private static function matches_mode_preset(stdClass $settings, array $preset, bool $singlepage): bool {
        foreach ($preset as $key => $expected) {
            if ($key === 'logincidents') {
                // Logging checkbox is an independent control always visible in any mode.
                continue;
            }
            $effectiveexpected = ($key === 'requirefullscreen' && !$singlepage) ? 0 : (int) $expected;
            if ((int) ($settings->$key ?? -1) !== $effectiveexpected) {
                return false;
            }
        }
        return true;
    }

    /**
     * Normalise line endings and whitespace when comparing submitted messages against default strings.
     *
     * @param string $text Input text.
     * @return string Trimmed text with normalised LF line endings.
     */
    private static function normalise_text_for_compare(string $text): string {
        return trim(str_replace(["\r\n", "\r"], "\n", $text));
    }

    /**
     * Clamp an integer value within [min, max].
     *
     * @param mixed $value Raw numeric value.
     * @param int $min Minimum allowed value (inclusive).
     * @param int $max Maximum allowed value (inclusive).
     * @return int Clamped integer value.
     */
    private static function clamp_int($value, int $min, int $max): int {
        $int = (int) $value;
        if ($int < $min) {
            return $min;
        }
        if ($int > $max) {
            return $max;
        }
        return $int;
    }
}
