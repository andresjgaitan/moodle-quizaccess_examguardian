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
 * Backup instructions for the quizaccess_examguardian subplugin.
 *
 * @package    quizaccess_examguardian
 * @category   backup
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/backup_mod_quiz_access_subplugin.class.php');

/**
 * Backup class for quizaccess_examguardian settings and attempt incident data.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_quizaccess_examguardian_subplugin extends backup_mod_quiz_access_subplugin {

    /**
     * Define backup structure for per-quiz ExamGuardian settings.
     *
     * @return backup_subplugin_element Subplugin XML structure element for quiz settings.
     */
    protected function define_quiz_subplugin_structure() {
        $subplugin = $this->get_subplugin_element();
        $subpluginwrapper = new backup_nested_element($this->get_recommended_name());

        $settings = new backup_nested_element(
            'quizaccess_examguardian',
            null,
            \quizaccess_examguardian\settings_manager::SETTING_FIELDS
        );

        $subplugin->add_child($subpluginwrapper);
        $subpluginwrapper->add_child($settings);

        $settings->set_source_table(
            \quizaccess_examguardian\settings_manager::TABLE_SETTINGS,
            ['quizid' => backup::VAR_ACTIVITYID]
        );

        return $subplugin;
    }

    /**
     * Define backup structure for per-attempt supervision state and incident logs (when userinfo is included).
     *
     * @return backup_subplugin_element Subplugin XML structure element for attempt data.
     */
    protected function define_attempt_subplugin_structure() {
        $subplugin = $this->get_subplugin_element();
        $subpluginwrapper = new backup_nested_element($this->get_recommended_name());

        $state = new backup_nested_element('quizaccess_examguardian_att', ['id'], [
            'userid',
            'lastheartbeat',
            'lasteventtime',
            'autoclosed',
            'teachernotified',
            'timecreated',
            'timemodified',
        ]);

        $logs = new backup_nested_element('quizaccess_examguardian_logs');
        $log = new backup_nested_element('quizaccess_examguardian_log', ['id'], [
            'userid',
            'eventtype',
            'severity',
            'status',
            'duration',
            'justification',
            'cancelledby',
            'timecancelled',
            'timecreated',
        ]);

        $subplugin->add_child($subpluginwrapper);
        $subpluginwrapper->add_child($state);
        $subpluginwrapper->add_child($logs);
        $logs->add_child($log);

        $state->set_source_table(
            \quizaccess_examguardian\settings_manager::TABLE_STATE,
            ['attemptid' => backup::VAR_PARENTID]
        );
        $log->set_source_table(
            \quizaccess_examguardian\settings_manager::TABLE_LOG,
            ['attemptid' => backup::VAR_PARENTID]
        );

        $state->annotate_ids('user', 'userid');
        $log->annotate_ids('user', 'userid');
        $log->annotate_ids('user', 'cancelledby');

        return $subplugin;
    }
}
