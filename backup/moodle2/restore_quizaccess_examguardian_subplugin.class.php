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
 * Restore instructions for the quizaccess_examguardian subplugin.
 *
 * @package    quizaccess_examguardian
 * @category   backup
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/restore_mod_quiz_access_subplugin.class.php');

/**
 * Restore class for quizaccess_examguardian settings and attempt incident data.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_quizaccess_examguardian_subplugin extends restore_mod_quiz_access_subplugin {

    /**
     * Define restore XML paths for quiz-level ExamGuardian settings.
     *
     * @return restore_path_element[] List of XML restore path definitions.
     */
    protected function define_quiz_subplugin_structure() {
        $paths = [];
        $path = $this->get_pathfor('/quizaccess_examguardian');
        $paths[] = new restore_path_element('quizaccess_examguardian', $path);
        return $paths;
    }

    /**
     * Define restore XML paths for attempt-level state and incident logs.
     *
     * @return restore_path_element[] List of XML restore path definitions for attempt records.
     */
    protected function define_attempt_subplugin_structure() {
        $paths = [];
        $paths[] = new restore_path_element(
            'quizaccess_examguardian_att',
            $this->get_pathfor('/quizaccess_examguardian_att')
        );
        $paths[] = new restore_path_element(
            'quizaccess_examguardian_log',
            $this->get_pathfor('/quizaccess_examguardian_logs/quizaccess_examguardian_log')
        );
        return $paths;
    }

    /**
     * Process restored quiz-level ExamGuardian settings.
     *
     * Older backups without newer fields (such as retentiondays) automatically fall back
     * to current site defaults inside settings_manager::normalise_record().
     *
     * @param array|stdClass $data Raw restored XML element data.
     * @return void
     * @throws dml_exception If database insert or update fails.
     */
    public function process_quizaccess_examguardian($data): void {
        global $DB, $USER;

        $data = (object) $data;
        $quizid = (int) $this->get_new_parentid('quiz');
        if ($quizid <= 0) {
            return;
        }

        if (!property_exists($data, 'retentiondays') || $data->retentiondays === '' || $data->retentiondays === null) {
            $data->retentiondays = \quizaccess_examguardian\settings_manager::get_global_retention_days();
        }

        $record = \quizaccess_examguardian\settings_manager::normalise_record($data, $quizid);
        $record->usermodified = !empty($USER->id) ? (int) $USER->id : 0;
        $record->timemodified = time();

        $existing = $DB->get_record(\quizaccess_examguardian\settings_manager::TABLE_SETTINGS, ['quizid' => $quizid]);
        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record(\quizaccess_examguardian\settings_manager::TABLE_SETTINGS, $record);
        } else {
            $DB->insert_record(\quizaccess_examguardian\settings_manager::TABLE_SETTINGS, $record);
        }
    }

    /**
     * Process restored attempt supervision state.
     *
     * @param array|stdClass $data Raw restored XML element data for attempt supervision state.
     * @return void
     * @throws dml_exception If database insert fails.
     */
    public function process_quizaccess_examguardian_att($data): void {
        global $DB;

        $data = (object) $data;
        $attemptid = (int) $this->get_new_parentid('quiz_attempt');
        $quizid = (int) $this->get_new_parentid('quiz');
        $userid = (int) $this->get_mappingid('user', $data->userid);

        if ($attemptid <= 0 || $quizid <= 0 || $userid <= 0) {
            return;
        }

        $record = new stdClass();
        $record->attemptid = $attemptid;
        $record->quizid = $quizid;
        $record->userid = $userid;
        $record->sessiontoken = '';
        $record->lastheartbeat = !empty($data->lastheartbeat) ? $this->apply_date_offset($data->lastheartbeat) : 0;
        $record->lasteventtime = !empty($data->lasteventtime) ? $this->apply_date_offset($data->lasteventtime) : 0;
        $record->autoclosed = !empty($data->autoclosed) ? 1 : 0;
        $record->teachernotified = !empty($data->teachernotified) ? 1 : 0;
        $record->timecreated = !empty($data->timecreated) ? $this->apply_date_offset($data->timecreated) : time();
        $record->timemodified = !empty($data->timemodified) ? $this->apply_date_offset($data->timemodified) : time();

        if (!$DB->record_exists(\quizaccess_examguardian\settings_manager::TABLE_STATE, ['attemptid' => $attemptid])) {
            $DB->insert_record(\quizaccess_examguardian\settings_manager::TABLE_STATE, $record);
        }
    }

    /**
     * Process restored attempt incident log entry with strict whitelist and range validation.
     *
     * @param array|stdClass $data Raw restored XML element data for a single incident log entry.
     * @return void
     * @throws dml_exception If database insert fails.
     */
    public function process_quizaccess_examguardian_log($data): void {
        global $DB;

        $data = (object) $data;
        $attemptid = (int) $this->get_new_parentid('quiz_attempt');
        $quizid = (int) $this->get_new_parentid('quiz');
        $userid = (int) $this->get_mappingid('user', $data->userid);

        if ($attemptid <= 0 || $quizid <= 0 || $userid <= 0) {
            return;
        }

        $eventtype = (string) ($data->eventtype ?? '');
        if (!\quizaccess_examguardian\incident_manager::is_valid_event_type($eventtype)) {
            return;
        }

        $rawstatus = (string) ($data->status ?? \quizaccess_examguardian\incident_manager::STATUS_INFO);
        $status = in_array($rawstatus, \quizaccess_examguardian\incident_manager::ALLOWED_STATUSES, true)
            ? $rawstatus
            : \quizaccess_examguardian\incident_manager::STATUS_INFO;

        $duration = null;
        if (isset($data->duration) && $data->duration !== '' && is_numeric($data->duration)) {
            $duration = max(0, min(86400, (int) $data->duration));
        }

        $cancelledby = 0;
        if (!empty($data->cancelledby)) {
            $mapped = $this->get_mappingid('user', $data->cancelledby);
            $cancelledby = $mapped ? (int) $mapped : 0;
        }

        $record = new stdClass();
        $record->quizid = $quizid;
        $record->attemptid = $attemptid;
        $record->userid = $userid;
        $record->eventtype = $eventtype;
        $record->severity = \quizaccess_examguardian\incident_manager::get_event_severity($eventtype);
        $record->status = $status;
        $record->duration = $duration;
        $record->justification = isset($data->justification) && $data->justification !== ''
            ? \core_text::substr(clean_param((string) $data->justification, PARAM_TEXT), 0, 300)
            : null;
        $record->cancelledby = $cancelledby;
        $record->timecancelled = !empty($data->timecancelled) ? $this->apply_date_offset($data->timecancelled) : 0;
        $record->timecreated = !empty($data->timecreated) ? $this->apply_date_offset($data->timecreated) : time();

        $DB->insert_record(\quizaccess_examguardian\settings_manager::TABLE_LOG, $record);
    }
}
