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

namespace quizaccess_examguardian\output;

use context;
use moodle_url;
use quizaccess_examguardian\settings_manager;
use renderable;
use renderer_base;
use stdClass;
use templatable;

/**
 * Renderable preflight commitment and automated technical checklist panel.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preflight_panel implements renderable, templatable {
    /** @var stdClass Effective quiz settings. */
    private stdClass $settings;

    /** @var context Quiz module context. */
    private context $context;

    /** @var bool Whether current user is previewing as teacher. */
    private bool $ispreview;

    /**
     * Constructor.
     *
     * @param stdClass $settings Effective quiz settings.
     * @param context $context Quiz module context.
     * @param bool $ispreview True when the user is previewing the quiz as teacher.
     */
    public function __construct(stdClass $settings, context $context, bool $ispreview = false) {
        $this->settings = $settings;
        $this->context = $context;
        $this->ispreview = $ispreview;
    }

    /**
     * Export data for Mustache template preflight_checklist.mustache.
     *
     * Includes dynamic GDPR Article 13 retention notice based on quiz retentiondays and
     * automatically links the configured Moodle site privacy policy when available (GDPR-04).
     *
     * @param renderer_base $output Active Moodle renderer.
     * @return stdClass Template context object.
     * @throws \dml_exception If single-page layout lookup fails.
     */
    public function export_for_template(renderer_base $output): stdClass {
        $isdeterrent = ($this->settings->profilemode === settings_manager::MODE_DETERRENT);
        $maxwarnings = (int) $this->settings->maxwarnings;
        $autoclose = !empty($this->settings->autoclose) && !$isdeterrent && $maxwarnings > 0;
        $logincidents = !empty($this->settings->logincidents);

        $intro = settings_manager::resolve_message(
            $this->settings,
            'preflightmessage',
            'default_preflightmessage',
            $this->context
        );

        $rulesettings = clone $this->settings;
        if (
            !empty($rulesettings->requirefullscreen) &&
            !settings_manager::is_single_page_quiz((int) ($rulesettings->quizid ?? 0))
        ) {
            $rulesettings->requirefullscreen = 0;
        }

        $rules = [];
        foreach (settings_manager::build_active_rules_summary($rulesettings) as $text) {
            $rules[] = ['text' => $text];
        }

        $privacynote = $this->resolve_privacy_notice($logincidents);
        $sitepolicyurl = $this->resolve_site_policy_url();

        if ($isdeterrent || $maxwarnings <= 0) {
            $limitnote = get_string('preflight_limit_none', 'quizaccess_examguardian');
        } else if ($autoclose) {
            $limitnote = get_string('preflight_limit_autoclose', 'quizaccess_examguardian', $maxwarnings);
        } else {
            $limitnote = get_string('preflight_limit_warning_only', 'quizaccess_examguardian', $maxwarnings);
        }

        $checkjslabel = get_string('preflight_check_js', 'quizaccess_examguardian');
        $checkfocuslabel = get_string('preflight_check_focus', 'quizaccess_examguardian');
        $checkagentslabel = get_string('preflight_check_agents', 'quizaccess_examguardian');

        return (object) [
            'ispreview' => $this->ispreview,
            'title' => get_string('preflight_title', 'quizaccess_examguardian'),
            'intromessage' => $intro,
            'introparagraphs' => $this->split_intro_paragraphs($intro),
            'rules_heading' => get_string('preflight_rules_heading', 'quizaccess_examguardian'),
            'hasrules' => !empty($rules),
            'rules' => $rules,
            'attention_title' => get_string('preflight_attention_title', 'quizaccess_examguardian'),
            'limitnote' => $limitnote,
            'initialgrace' => !empty($this->settings->initialgrace) && !$isdeterrent,
            'initialgracenote' => get_string('preflight_initial_grace_note', 'quizaccess_examguardian'),
            'privacynote' => $privacynote,
            'hassitepolicy' => ($sitepolicyurl !== ''),
            'sitepolicyurl' => $sitepolicyurl,
            'sitepolicylabel' => get_string('preflight_site_policy_link', 'quizaccess_examguardian'),
            'checks_heading' => get_string('preflight_checks_heading', 'quizaccess_examguardian'),
            'check_js_label' => $checkjslabel,
            'check_js_help' => get_string('preflight_check_js_help', 'quizaccess_examguardian'),
            'check_js_help_aria' => get_string('mode_help_aria', 'quizaccess_examguardian', $checkjslabel),
            'check_focus_label' => $checkfocuslabel,
            'check_focus_help' => get_string('preflight_check_focus_help', 'quizaccess_examguardian'),
            'check_focus_help_aria' => get_string('mode_help_aria', 'quizaccess_examguardian', $checkfocuslabel),
            'checkagents' => !empty($this->settings->detectagents),
            'check_agents_label' => $checkagentslabel,
            'check_agents_help' => get_string('preflight_check_agents_help', 'quizaccess_examguardian'),
            'check_agents_help_aria' => get_string('mode_help_aria', 'quizaccess_examguardian', $checkagentslabel),
            'status_pending' => get_string('preflight_status_pending', 'quizaccess_examguardian'),
            'noscript_warning' => get_string('noscript_warning', 'quizaccess_examguardian'),
            'preview_badge' => get_string('preview_mode_badge', 'quizaccess_examguardian'),
        ];
    }

    /**
     * Split the preflight introduction into compact paragraphs, separating leading
     * "Importante:" / "Important:" prefixes onto their own bold line.
     *
     * @param string $intro Plain-text preflight introduction message.
     * @return array<int, array<string, mixed>> Paragraph context items for Mustache.
     */
    private function split_intro_paragraphs(string $intro): array {
        $trimmed = trim($intro);
        if ($trimmed === '') {
            return [];
        }

        $parts = preg_split('/\R{2,}/', $trimmed);
        if (!is_array($parts)) {
            $parts = [$trimmed];
        }

        $paragraphs = [];
        foreach ($parts as $part) {
            $text = trim($part);
            if ($text === '') {
                continue;
            }
            if (preg_match('/^(Importante:|Important:)\s*(.*)$/su', $text, $matches) === 1) {
                $paragraphs[] = [
                    'hasleadheading' => true,
                    'leadheading' => $matches[1],
                    'text' => $matches[2],
                ];
            } else {
                $paragraphs[] = [
                    'hasleadheading' => false,
                    'leadheading' => '',
                    'text' => $text,
                ];
            }
        }

        return $paragraphs;
    }

    /**
     * Build the dynamic GDPR Article 13 privacy notice tailored to logging and retention settings.
     *
     * @param bool $logincidents Whether incident logging is enabled for this quiz.
     * @return string Localised privacy notice text.
     */
    private function resolve_privacy_notice(bool $logincidents): string {
        if (!$logincidents) {
            return get_string('preflight_privacy_logging_off', 'quizaccess_examguardian');
        }

        $retentiondays = isset($this->settings->retentiondays)
            ? (int) $this->settings->retentiondays
            : settings_manager::get_global_retention_days();

        if ($retentiondays > 0) {
            return get_string('preflight_privacy_logging_on_days', 'quizaccess_examguardian', $retentiondays);
        }

        return get_string('preflight_privacy_logging_on_nodel', 'quizaccess_examguardian');
    }

    /**
     * Detect whether the Moodle site has a configured privacy policy URL via core_privacy sitepolicy manager.
     *
     * @return string Absolute policy URL if configured, or empty string.
     */
    private function resolve_site_policy_url(): string {
        if (!class_exists('\core_privacy\local\sitepolicy\manager')) {
            return '';
        }

        try {
            $manager = new \core_privacy\local\sitepolicy\manager();
            $url = $manager->get_redirect_url(false);
            if ($url instanceof moodle_url) {
                return $url->out(false);
            }
            if (is_string($url) && trim($url) !== '') {
                return trim($url);
            }
        } catch (\Throwable $e) {
            return '';
        }

        return '';
    }
}
