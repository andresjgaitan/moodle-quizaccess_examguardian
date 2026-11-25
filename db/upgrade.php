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

/**
 * Execute quizaccess_examguardian upgrade steps from the given old version.
 *
 * @param int $oldversion
 * @return bool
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

    return true;
}
