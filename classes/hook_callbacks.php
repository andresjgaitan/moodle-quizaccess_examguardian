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

use core\hook\navigation\secondary_extend;
use core\hook\output\before_standard_top_of_body_html_generation;
use html_writer;
use moodle_url;
use navigation_node;

/**
 * Hook callbacks for quizaccess_examguardian.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {

    /** @var array<string, mixed>|null Per-request monitor configuration payload passed safely via DOM data attribute. */
    private static ?array $monitorconfig = null;

    /** @var bool Whether to display a discreet non-blocking teacher preview banner on the current request. */
    private static bool $showpreviewnotice = false;

    /**
     * Store monitor configuration for the current attempt page request (consumed once in before_top_of_body_html).
     *
     * Avoids exceeding Moodle's 1024-byte argument limit in js_call_amd() and avoids exposing global JS state on window.
     *
     * @param array<string, mixed> $config Monitor configuration array serialised to data-config.
     * @return void
     */
    public static function set_monitor_config(array $config): void {
        self::$monitorconfig = $config;
    }

    /**
     * Flag that a discreet teacher preview notice should be displayed at top of body on the current request.
     *
     * @param bool $show True to show the preview notice banner.
     * @return void
     */
    public static function set_preview_notice(bool $show): void {
        self::$showpreviewnotice = $show;
    }

    /**
     * Inject the ExamGuardian incident report tab into the quiz secondary navigation.
     *
     * Visible to teachers/managers with viewreports capability whenever ExamGuardian is enabled
     * on the quiz OR historical incident records still exist for the quiz.
     *
     * @param secondary_extend $hook Moodle secondary navigation hook instance.
     * @return void
     * @throws \dml_exception If checking quiz settings or historical data fails.
     */
    public static function extend_secondary_navigation(secondary_extend $hook): void {
        global $PAGE;

        $cm = $PAGE->cm;
        if (!$cm || $cm->modname !== 'quiz') {
            return;
        }

        $context = $cm->context;
        if (!has_capability('quizaccess/examguardian:viewreports', $context)) {
            return;
        }

        $quizid = (int) $cm->instance;
        $settings = settings_manager::get_quiz_settings($quizid);
        $enabled = $settings && !empty($settings->enabled);

        if (!$enabled && !settings_manager::has_historical_data($quizid)) {
            return;
        }

        $secondary = $hook->get_secondaryview();
        $url = new moodle_url('/mod/quiz/accessrule/examguardian/report.php', ['id' => $cm->id]);

        $node = navigation_node::create(
            get_string('nav_report', 'quizaccess_examguardian'),
            $url,
            navigation_node::TYPE_CUSTOM,
            null,
            'quizaccess_examguardian_report'
        );

        $secondary->add_node($node);
    }

    /**
     * Render the hidden monitor configuration container, <noscript> warning, localised print-disabled notice,
     * or teacher preview banner at top of body.
     *
     * @param before_standard_top_of_body_html_generation $hook Top-of-body output hook instance.
     * @return void
     */
    public static function before_top_of_body_html(before_standard_top_of_body_html_generation $hook): void {
        if (self::$showpreviewnotice) {
            self::$showpreviewnotice = false;
            $banner = html_writer::div(
                get_string('preview_mode_notice', 'quizaccess_examguardian'),
                'alert alert-info quizaccess-examguardian-preview-banner mb-0 rounded-0 text-center small',
                ['role' => 'status']
            );
            $hook->add_html($banner);
            return;
        }

        if (self::$monitorconfig === null) {
            return;
        }

        $config = self::$monitorconfig;
        self::$monitorconfig = null;

        $json = json_encode($config, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return;
        }

        $noscript = '<noscript>' . html_writer::div(
            get_string('noscript_warning', 'quizaccess_examguardian'),
            'alert alert-danger m-3',
            ['role' => 'alert']
        ) . '</noscript>';

        $printnotice = '';
        if (!empty($config['detectprint']) || !empty($config['reviewonly'])) {
            // Localised print-only notice replacing hardcoded English CSS content (ACC-12 / QA-05).
            $printnotice = html_writer::div(
                get_string('print_disabled_notice', 'quizaccess_examguardian'),
                'd-none d-print-block quizaccess-examguardian-print-notice',
                ['role' => 'note']
            );
        }

        $datael = html_writer::div('', '', [
            'id' => 'quizaccess-examguardian-monitor-data',
            'hidden' => 'hidden',
            'data-config' => $json,
        ]);

        $hook->add_html($noscript . $printnotice . $datael);
    }
}
