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
    /** @var int Number of attempts shown on one page. */
    public const ATTEMPTS_PER_PAGE = 25;

    /** @var int Course module ID. */
    private int $cmid;

    /** @var int Quiz ID. */
    private int $quizid;

    /** @var stdClass Effective quiz settings. */
    private stdClass $settings;

    /** @var bool Whether teacher can cancel individual incidents. */
    private bool $canmanage;

    /** @var bool Whether teacher can export CSV reports. */
    private bool $canexport;

    /** @var bool Whether teacher can purge all stored incident data for this quiz. */
    private bool $canpurge;

    /** @var string Sort field ('violations' or 'name'). */
    private string $sort;

    /** @var string Sort direction ('ASC' or 'DESC'). */
    private string $dir;

    /** @var int[]|null Optional allowed group IDs for Separate Groups filtering. */
    private ?array $allowedgroupids;

    /** @var int Active selected group ID (0 = all allowed). */
    private int $activegroup;

    /** @var int Requested page number, starting at 0. */
    private int $page;

    /**
     * Constructor.
     *
     * @param int $cmid Quiz course module ID.
     * @param int $quizid Quiz instance ID.
     * @param stdClass $settings Effective quiz settings.
     * @param bool $canmanage Whether the viewer has manageincidents capability.
     * @param string $sort Active sort column ('violations' or 'name').
     * @param string $dir Active sort direction ('ASC' or 'DESC').
     * @param bool $canexport Whether the viewer has exportreports capability.
     * @param bool $canpurge Whether the viewer has purgelogs capability (and accessallgroups in Separate Groups).
     * @param int[]|null $allowedgroupids Permitted group IDs (null = unrestricted, [] = none).
     * @param int $activegroup Currently selected group ID for preserving URL state.
     * @param int $page Requested page number, starting at 0.
     */
    public function __construct(
        int $cmid,
        int $quizid,
        stdClass $settings,
        bool $canmanage,
        string $sort = 'violations',
        string $dir = 'DESC',
        bool $canexport = false,
        bool $canpurge = false,
        ?array $allowedgroupids = null,
        int $activegroup = 0,
        int $page = 0
    ) {
        $this->cmid = $cmid;
        $this->quizid = $quizid;
        $this->settings = $settings;
        $this->canmanage = $canmanage;
        $this->canexport = $canexport;
        $this->canpurge = $canpurge;
        $this->sort = in_array($sort, ['violations', 'name'], true) ? $sort : 'violations';
        $this->dir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';
        $this->allowedgroupids = $allowedgroupids;
        $this->activegroup = $activegroup;
        $this->page = $page;
    }

    /**
     * Export data for templates/report_dashboard.mustache.
     *
     * @param renderer_base $output Active Moodle renderer.
     * @return stdClass Template context object.
     * @throws \dml_exception If loading incident rows fails.
     */
    public function export_for_template(renderer_base $output): stdClass {
        $report = incident_manager::get_quiz_report_page(
            $this->quizid,
            $this->settings,
            $this->sort,
            $this->dir,
            $this->allowedgroupids,
            $this->page,
            self::ATTEMPTS_PER_PAGE
        );
        $rows = $report['rows'];
        $hasrows = !empty($rows);

        $nextnamedir = ($this->sort === 'name' && $this->dir === 'ASC') ? 'DESC' : 'ASC';
        $nextvioladir = ($this->sort === 'violations' && $this->dir === 'DESC') ? 'ASC' : 'DESC';

        $baseparams = ['id' => $this->cmid];
        if ($this->activegroup > 0) {
            $baseparams['group'] = $this->activegroup;
        }

        $sortnameurl = (new moodle_url(
            '/mod/quiz/accessrule/examguardian/report.php',
            array_merge($baseparams, ['sort' => 'name', 'dir' => $nextnamedir])
        ))->out(false);

        $sortviolationsurl = (new moodle_url(
            '/mod/quiz/accessrule/examguardian/report.php',
            array_merge($baseparams, ['sort' => 'violations', 'dir' => $nextvioladir])
        ))->out(false);

        $csvurl = (new moodle_url(
            '/mod/quiz/accessrule/examguardian/report.php',
            array_merge($baseparams, ['download' => 'csv'])
        ))->out(false);

        $pagingbar = new \paging_bar(
            $report['attemptscount'],
            $report['page'],
            self::ATTEMPTS_PER_PAGE,
            new moodle_url(
                '/mod/quiz/accessrule/examguardian/report.php',
                array_merge($baseparams, ['sort' => $this->sort, 'dir' => $this->dir])
            )
        );

        $maxwarnings = (int) $this->settings->maxwarnings;
        $retentiondays = isset($this->settings->retentiondays)
            ? (int) $this->settings->retentiondays
            : settings_manager::get_global_retention_days();
        $mode = settings_manager::get_mode_label((string) $this->settings->profilemode);

        // Split technical honesty note into clean paragraphs for consistent rendering across form & report (QA-17).
        $modcontext = $this->cmid > 0 ? \context_module::instance($this->cmid, IGNORE_MISSING) : null;
        $rawparagraphs = preg_split(
            '/\R{2,}/',
            trim(settings_manager::get_technical_honesty_note($modcontext ?: null))
        );
        $honestyparagraphs = [];
        foreach ((array) $rawparagraphs as $paragraph) {
            $trimmed = trim($paragraph);
            if ($trimmed !== '') {
                $honestyparagraphs[] = ['text' => $trimmed];
            }
        }

        return (object) [
            'cmid' => $this->cmid,
            'enabled' => !empty($this->settings->enabled),
            'loggingenabled' => !empty($this->settings->logincidents),
            'modelabel' => $mode,
            'maxwarnings' => $maxwarnings,
            'haslimit' => ($maxwarnings > 0),
            'hasautoretention' => ($retentiondays > 0),
            'retentiondays' => $retentiondays,
            'autoclose' => !empty($this->settings->autoclose),
            'canmanage' => $this->canmanage,
            'canexport' => $this->canexport,
            'canpurge' => $this->canpurge,
            'hasrows' => $hasrows,
            'rows' => $rows,
            'attemptscount' => $report['attemptscount'],
            'totalincidents' => $report['totalincidents'],
            'pagination' => $pagingbar->export_for_template($output),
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
            'honestyparagraphs' => $honestyparagraphs,
        ];
    }
}
