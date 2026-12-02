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
 * Upgrade steps for quizaccess_examguardian.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Execute quizaccess_examguardian upgrade steps from the given old version.
 *
 * @param int $oldversion Previous installed plugin version timestamp.
 * @return bool Always true when all upgrade steps succeed.
 * @throws ddl_exception If a schema modification fails.
 * @throws dml_exception If a database read or write fails.
 */
function xmldb_quizaccess_examguardian_upgrade($oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026112501) {
        $table = new xmldb_table('quizaccess_examguardian');
        $field = new xmldb_field('closedmessage', XMLDB_TYPE_TEXT, null, null, null, null, null, 'inactivitymessage');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026112501, 'quizaccess', 'examguardian');
    }

    if ($oldversion < 2026112502) {
        $settingstable = new xmldb_table('quizaccess_examguardian');
        $notifyfield = new xmldb_field('notifyteacher', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'autoclose');
        if (!$dbman->field_exists($settingstable, $notifyfield)) {
            $dbman->add_field($settingstable, $notifyfield);
        }

        $statetable = new xmldb_table('quizaccess_examguardian_att');
        $notifiedfield = new xmldb_field('teachernotified', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'autoclosed');
        if (!$dbman->field_exists($statetable, $notifiedfield)) {
            $dbman->add_field($statetable, $notifiedfield);
        }

        upgrade_plugin_savepoint(true, 2026112502, 'quizaccess', 'examguardian');
    }

    if ($oldversion < 2026112601) {
        $table = new xmldb_table('quizaccess_examguardian');
        $field = new xmldb_field('detectagents', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'detectoverlays');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
            $DB->set_field('quizaccess_examguardian', 'detectagents', 0, ['profilemode' => 'deterrent']);
        }

        upgrade_plugin_savepoint(true, 2026112601, 'quizaccess', 'examguardian');
    }

    if ($oldversion < 2026112602) {
        $table = new xmldb_table('quizaccess_examguardian');
        $field = new xmldb_field('retentiondays', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '180', 'logincidents');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);

            // Inherit the current site-wide retention setting for all pre-existing quizzes.
            $globalretention = get_config('quizaccess_examguardian', 'retentiondays');
            if ($globalretention !== false && $globalretention !== null && $globalretention !== '') {
                $inherited = max(0, min(3650, (int) $globalretention));
                if ($inherited !== 180) {
                    $DB->set_field('quizaccess_examguardian', 'retentiondays', $inherited);
                }
            }
        }

        upgrade_plugin_savepoint(true, 2026112602, 'quizaccess', 'examguardian');
    }

    return true;
}
