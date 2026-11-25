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
 * External functions and web services for quizaccess_examguardian.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'quizaccess_examguardian_sync' => [
        'classname' => \quizaccess_examguardian\external\sync::class,
        'description' => 'Synchronise attempt heartbeat, verify single session, log incidents, and enforce auto-close.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'quizaccess_examguardian_submit_justification' => [
        'classname' => \quizaccess_examguardian\external\submit_justification::class,
        'description' => 'Submit a brief student justification for an existing ExamGuardian incident.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'quizaccess_examguardian_finish_attempt' => [
        'classname' => \quizaccess_examguardian\external\finish_attempt::class,
        'description' => 'Authoritatively finish an attempt when incident logging is disabled and auto-close limit is reached.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'quizaccess_examguardian_cancel_incident' => [
        'classname' => \quizaccess_examguardian\external\cancel_incident::class,
        'description' => 'Mark an incident as cancelled by a teacher without deleting the audit trail.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'quizaccess_examguardian_purge_quiz_logs' => [
        'classname' => \quizaccess_examguardian\external\purge_quiz_logs::class,
        'description' => 'Delete all stored ExamGuardian incident and state records for a quiz.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
];
