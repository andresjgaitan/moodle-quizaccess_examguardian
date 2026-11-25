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

use moodle_url;
use quizaccess_examguardian\incident_manager;
use quizaccess_examguardian\settings_manager;
use renderable;
use renderer_base;
use stdClass;
use templatable;

/**
 * Renderable teacher incident dashboard page.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_page implements renderable, templatable {

    /** @var int Course module ID. */
    private int $cmid;

    /** @var int Quiz ID. */
    private int $quizid;

    /** @var stdClass Effective quiz settings. */
    private stdClass $settings;

    /** @var bool Whether teacher can cancel/purge incidents. */
    private bool $canmanage;

    /** @var string Sort field ('violations' or 'name'). */
    private string $sort;

    /** @var string Sort direction ('ASC' or 'DESC'). */
    private string $dir;

    /**
     * Constructor.
     *
     * @param int $cmid
     * @param int $quizid
     * @param stdClass $settings
     * @param bool $canmanage
     * @param string $sort
     * @param string $dir
     */
    public function __construct(
        int $cmid,
        int $quizid,
        stdClass $settings,
        bool $canmanage,
        string $sort = 'violations',
        string $dir = 'DESC'
    ) {
        $this->cmid = $cmid;
        $this->quizid = $quizid;
        $this->settings = $settings;
        $this->canmanage = $canmanage;
        $this->sort = in_array($sort, ['violations', 'name'], true) ? $sort : 'violations';
        $this->dir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';
    }

    /**
     * Export data for templates/report_dashboard.mustache.
     *
     * @param renderer_base $output
     * @return stdClass
     */
    public function export_for_template(renderer_base $output): stdClass {
        $rows = incident_manager::get_quiz_report_rows($this->quizid, $this->settings, $this->sort, $this->dir);
        $hasrows = !empty($rows);

        $nextnamedir = ($this->sort === 'name' && $this->dir === 'ASC') ? 'DESC' : 'ASC';
        $nextvioladir = ($this->sort === 'violations' && $this->dir === 'DESC') ? 'ASC' : 'DESC';

        $sortnameurl = (new moodle_url('/mod/quiz/accessrule/examguardian/report.php', [
            'id' => $this->cmid,
            'sort' => 'name',
            'dir' => $nextnamedir,
        ]))->out(false);

        $sortviolationsurl = (new moodle_url('/mod/quiz/accessrule/examguardian/report.php', [
            'id' => $this->cmid,
            'sort' => 'violations',
            'dir' => $nextvioladir,
        ]))->out(false);

        $csvurl = (new moodle_url('/mod/quiz/accessrule/examguardian/report.php', [
            'id' => $this->cmid,
            'download' => 'csv',
        ]))->out(false);

        $maxwarnings = (int) $this->settings->maxwarnings;
        $mode = settings_manager::get_mode_label((string) $this->settings->profilemode);

        $totalincidents = 0;
        foreach ($rows as $r) {
            $totalincidents += (int) $r['totalincidents'];
        }

        return (object) [
            'cmid' => $this->cmid,
            'enabled' => !empty($this->settings->enabled),
            'loggingenabled' => !empty($this->settings->logincidents),
            'modelabel' => $mode,
            'maxwarnings' => $maxwarnings,
            'haslimit' => ($maxwarnings > 0),
            'autoclose' => !empty($this->settings->autoclose),
            'canmanage' => $this->canmanage,
            'hasrows' => $hasrows,
            'rows' => $rows,
            'attemptscount' => count($rows),
            'totalincidents' => $totalincidents,
            'csvurl' => $csvurl,
            'sortnameurl' => $sortnameurl,
            'sortviolationsurl' => $sortviolationsurl,
            'sortbyname' => ($this->sort === 'name'),
            'sortbyviolations' => ($this->sort === 'violations'),
            'ariasortname' => $this->sort === 'name'
                ? ($this->dir === 'ASC' ? 'ascending' : 'descending')
                : 'none',
            'ariasortviolations' => $this->sort === 'violations'
                ? ($this->dir === 'ASC' ? 'ascending' : 'descending')
                : 'none',
            'isasc' => ($this->dir === 'ASC'),
        ];
    }
}
