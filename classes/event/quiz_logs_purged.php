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

namespace quizaccess_examguardian\event;

use coding_exception;
use core\event\base;
use moodle_url;

/**
 * Event triggered when a teacher purges all stored ExamGuardian incident data for a quiz.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quiz_logs_purged extends base {

    /**
     * Initialise required event metadata.
     *
     * @return void
     */
    protected function init(): void {
        $this->data['crud'] = 'd';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
    }

    /**
     * Return localised event name for Moodle standard log reports.
     *
     * @return string Localised event name.
     */
    public static function get_name(): string {
        return get_string('event_log_quiz_logs_purged', 'quizaccess_examguardian');
    }

    /**
     * Return non-localised audit description of the purge operation.
     *
     * @return string Human-readable event description.
     */
    public function get_description(): string {
        $quizid = (int) ($this->other['quizid'] ?? 0);
        $deletedcount = (int) ($this->other['deletedcount'] ?? 0);
        return "The user with id '{$this->userid}' purged {$deletedcount} ExamGuardian incident record(s) " .
            "for quiz id '{$quizid}' (course module id '{$this->contextinstanceid}').";
    }

    /**
     * Return URL pointing to the quiz ExamGuardian incident dashboard.
     *
     * @return moodle_url Dashboard URL.
     */
    public function get_url(): moodle_url {
        return new moodle_url('/mod/quiz/accessrule/examguardian/report.php', [
            'id' => $this->contextinstanceid,
        ]);
    }

    /**
     * Validate required event payload fields.
     *
     * @return void
     * @throws coding_exception If required properties are missing.
     */
    protected function validate_data(): void {
        parent::validate_data();

        if (!isset($this->other['quizid'])) {
            throw new coding_exception('The \'quizid\' value must be set in other.');
        }
        if (!isset($this->other['deletedcount'])) {
            throw new coding_exception('The \'deletedcount\' value must be set in other.');
        }
    }
}
