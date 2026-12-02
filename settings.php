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
 * Global administration default settings for quizaccess_examguardian.
 *
 * All values configured here act solely as defaults for new quizzes; teachers retain full freedom per quiz.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use quizaccess_examguardian\settings_manager;

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $presets = settings_manager::get_mode_presets();
    $balanced = $presets[settings_manager::MODE_BALANCED];

    $settings->add(new admin_setting_heading(
        'quizaccess_examguardian/generalheading',
        get_string('admin_defaults_heading', 'quizaccess_examguardian'),
        get_string('admin_defaults_desc', 'quizaccess_examguardian')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_examguardian/default_enabled',
        get_string('enabled', 'quizaccess_examguardian'),
        get_string('enabled_help', 'quizaccess_examguardian'),
        0
    ));

    $settings->add(new admin_setting_configselect(
        'quizaccess_examguardian/default_profilemode',
        get_string('mode_selector_label', 'quizaccess_examguardian'),
        get_string('admin_default_mode_desc', 'quizaccess_examguardian'),
        settings_manager::MODE_BALANCED,
        [
            settings_manager::MODE_DETERRENT => get_string('mode_deterrent', 'quizaccess_examguardian'),
            settings_manager::MODE_BALANCED => get_string('mode_balanced', 'quizaccess_examguardian'),
            settings_manager::MODE_STRICT => get_string('mode_strict', 'quizaccess_examguardian'),
        ]
    ));

    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_examguardian/default_logincidents',
        get_string('logincidents', 'quizaccess_examguardian'),
        get_string('logincidents_help', 'quizaccess_examguardian'),
        $balanced['logincidents']
    ));

    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_examguardian/playsound',
        get_string('playsound', 'quizaccess_examguardian'),
        get_string('playsound_help', 'quizaccess_examguardian'),
        1
    ));

    // Content prevention defaults.
    $settings->add(new admin_setting_heading(
        'quizaccess_examguardian/contentheading',
        get_string('group_content_prevention', 'quizaccess_examguardian'),
        ''
    ));

    $contentbools = [
        'detectrightclick',
        'detectselection',
        'detectpaste',
        'detectcopycut',
        'detectprint',
        'detectprintscreen',
        'detectdevtools',
        'detectoverlays',
        'detectagents',
    ];
    foreach ($contentbools as $key) {
        $settings->add(new admin_setting_configcheckbox(
            'quizaccess_examguardian/default_' . $key,
            get_string($key, 'quizaccess_examguardian'),
            get_string($key . '_help', 'quizaccess_examguardian'),
            $balanced[$key]
        ));
    }

    // Environment & focus defaults.
    $settings->add(new admin_setting_heading(
        'quizaccess_examguardian/envheading',
        get_string('group_environment_focus', 'quizaccess_examguardian'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_examguardian/default_requirefullscreen',
        get_string('requirefullscreen', 'quizaccess_examguardian'),
        get_string('requirefullscreen_help', 'quizaccess_examguardian'),
        $balanced['requirefullscreen']
    ));

    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_examguardian/default_detectfocus',
        get_string('detectfocus', 'quizaccess_examguardian'),
        get_string('detectfocus_help', 'quizaccess_examguardian'),
        $balanced['detectfocus']
    ));

    $settings->add(new admin_setting_configtext(
        'quizaccess_examguardian/default_focusgrace',
        get_string('focusgrace', 'quizaccess_examguardian'),
        get_string('focusgrace_help', 'quizaccess_examguardian'),
        (string) $balanced['focusgrace'],
        '/^(0|[1-9]|[1-5][0-9]|60)$/'
    ));

    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_examguardian/default_detectinactivity',
        get_string('detectinactivity', 'quizaccess_examguardian'),
        get_string('detectinactivity_help', 'quizaccess_examguardian'),
        $balanced['detectinactivity']
    ));

    $settings->add(new admin_setting_configtext(
        'quizaccess_examguardian/default_inactivityseconds',
        get_string('inactivityseconds', 'quizaccess_examguardian'),
        get_string('inactivityseconds_help', 'quizaccess_examguardian'),
        (string) $balanced['inactivityseconds'],
        '/^([5-9]|[1-9][0-9]|[12][0-9]{2}|300)$/'
    ));

    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_examguardian/default_detectsession',
        get_string('detectsession', 'quizaccess_examguardian'),
        get_string('detectsession_help', 'quizaccess_examguardian'),
        $balanced['detectsession']
    ));

    $settings->add(new admin_setting_configtext(
        'quizaccess_examguardian/default_heartbeatinterval',
        get_string('heartbeatinterval', 'quizaccess_examguardian'),
        get_string('heartbeatinterval_help', 'quizaccess_examguardian'),
        (string) $balanced['heartbeatinterval'],
        '/^([1-5][0-9]|60)$/'
    ));

    // Violation limits & consequences defaults.
    $settings->add(new admin_setting_heading(
        'quizaccess_examguardian/limitsheading',
        get_string('group_limits_consequences', 'quizaccess_examguardian'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_examguardian/default_initialgrace',
        get_string('initialgrace', 'quizaccess_examguardian'),
        get_string('initialgrace_help', 'quizaccess_examguardian'),
        $balanced['initialgrace']
    ));

    $settings->add(new admin_setting_configtext(
        'quizaccess_examguardian/default_maxwarnings',
        get_string('maxwarnings', 'quizaccess_examguardian'),
        get_string('maxwarnings_help', 'quizaccess_examguardian'),
        (string) $balanced['maxwarnings'],
        '/^(0|[1-9]|[1-4][0-9]|50)$/'
    ));

    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_examguardian/default_notifyteacher',
        get_string('notifyteacher', 'quizaccess_examguardian'),
        get_string('notifyteacher_help', 'quizaccess_examguardian'),
        $balanced['notifyteacher']
    ));

    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_examguardian/default_autoclose',
        get_string('autoclose', 'quizaccess_examguardian'),
        get_string('autoclose_help', 'quizaccess_examguardian'),
        $balanced['autoclose']
    ));

    // Customisable default messages (empty = dynamic get_string() in en/es).
    $settings->add(new admin_setting_heading(
        'quizaccess_examguardian/messagesheading',
        get_string('group_custom_messages', 'quizaccess_examguardian'),
        get_string('admin_messages_bilingual_note', 'quizaccess_examguardian')
    ));

    foreach (['preflightmessage', 'modalmessage', 'closedmessage'] as $msgfield) {
        $settings->add(new admin_setting_configtextarea(
            'quizaccess_examguardian/default_' . $msgfield,
            get_string($msgfield, 'quizaccess_examguardian'),
            get_string($msgfield . '_help', 'quizaccess_examguardian'),
            '',
            PARAM_TEXT
        ));
    }

    $settings->add(new admin_setting_configtextarea(
        'quizaccess_examguardian/default_technicalnote',
        get_string('technicalnote', 'quizaccess_examguardian'),
        get_string('technicalnote_help', 'quizaccess_examguardian'),
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_description(
        'quizaccess_examguardian/messageslangnote',
        '',
        html_writer::div(
            get_string('custom_messages_lang_note', 'quizaccess_examguardian'),
            'alert alert-secondary small mt-2 mb-0'
        )
    ));

    // GDPR automatic data retention & cleanup settings.
    $settings->add(new admin_setting_heading(
        'quizaccess_examguardian/retentionheading',
        get_string('admin_retention_heading', 'quizaccess_examguardian'),
        get_string('admin_retention_desc', 'quizaccess_examguardian')
    ));

    $settings->add(new admin_setting_configtext(
        'quizaccess_examguardian/retentiondays',
        get_string('retentiondays', 'quizaccess_examguardian'),
        get_string('retentiondays_help', 'quizaccess_examguardian'),
        '180',
        '/^(0|[1-9][0-9]{0,2}|[12][0-9]{3}|3[0-5][0-9]{2}|36[0-4][0-9]|3650)$/'
    ));
}
