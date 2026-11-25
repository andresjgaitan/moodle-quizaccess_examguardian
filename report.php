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
 * Teacher incident dashboard and CSV export page for quizaccess_examguardian.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../config.php');

use quizaccess_examguardian\incident_manager;
use quizaccess_examguardian\output\report_page;
use quizaccess_examguardian\settings_manager;

$cmid = required_param('id', PARAM_INT);
$sort = optional_param('sort', 'violations', PARAM_ALPHA);
$dir = optional_param('dir', 'DESC', PARAM_ALPHA);
$download = optional_param('download', '', PARAM_ALPHA);

$cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$quiz = $DB->get_record('quiz', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('quizaccess/examguardian:viewreports', $context);

$settings = settings_manager::get_effective_settings((int) $quiz->id);
$canmanage = has_capability('quizaccess/examguardian:manageincidents', $context);

// Handle CSV download with strict anti-CSV-injection sanitisation.
if ($download === 'csv') {
    $rows = incident_manager::get_quiz_report_rows((int) $quiz->id, $settings, $sort, $dir);

    $columns = [
        'student' => get_string('col_student', 'quizaccess_examguardian'),
        'attempt' => get_string('col_attempt', 'quizaccess_examguardian'),
        'active_violations' => get_string('col_violations', 'quizaccess_examguardian'),
        'datetime' => get_string('col_datetime', 'quizaccess_examguardian'),
        'event' => get_string('col_event', 'quizaccess_examguardian'),
        'duration' => get_string('col_duration', 'quizaccess_examguardian'),
        'status' => get_string('col_status', 'quizaccess_examguardian'),
        'justification' => get_string('col_justification', 'quizaccess_examguardian'),
        'cancelled_by' => get_string('col_cancelled_by', 'quizaccess_examguardian'),
    ];

    $csvrows = [];
    foreach ($rows as $row) {
        foreach ($row['incidents'] as $inc) {
            $csvrows[] = [
                'student' => incident_manager::sanitize_csv_cell($row['studentname']),
                'attempt' => (string) $row['attemptnumber'],
                'active_violations' => (string) $row['activecount'],
                'datetime' => incident_manager::sanitize_csv_cell($inc['timecreatedformatted']),
                'event' => incident_manager::sanitize_csv_cell($inc['eventlabel']),
                'duration' => $inc['duration'] !== null ? (string) $inc['duration'] : '',
                'status' => incident_manager::sanitize_csv_cell($inc['statuslabel']),
                'justification' => incident_manager::sanitize_csv_cell($inc['justification']),
                'cancelled_by' => incident_manager::sanitize_csv_cell($inc['cancelledby']),
            ];
        }
    }

    $filename = clean_filename('examguardian_' . $quiz->name . '_' . userdate(time(), '%Y%m%d_%H%M'));
    \core\dataformat::download_data($filename, 'csv', $columns, $csvrows);
    exit;
}

$pageurl = new moodle_url('/mod/quiz/accessrule/examguardian/report.php', [
    'id' => $cm->id,
    'sort' => $sort,
    'dir' => $dir,
]);

$PAGE->set_url($pageurl);
$PAGE->set_title(format_string($quiz->name) . ' — ' . get_string('report_title', 'quizaccess_examguardian'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');

if ($secondary = $PAGE->secondarynav) {
    if ($node = $secondary->find('quizaccess_examguardian_report', navigation_node::TYPE_CUSTOM)) {
        $node->make_active();
    }
}

$report = new report_page((int) $cm->id, (int) $quiz->id, $settings, $canmanage, $sort, $dir);

$PAGE->requires->js_call_amd('quizaccess_examguardian/report', 'init', [[
    'cmid' => (int) $cm->id,
    'maxwarnings' => (int) $settings->maxwarnings,
]]);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('quizaccess_examguardian/report_dashboard', $report->export_for_template($OUTPUT));
echo $OUTPUT->footer();
