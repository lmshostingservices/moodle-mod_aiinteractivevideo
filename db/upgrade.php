<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Upgrade steps for mod_aiinteractivevideo.
 *
 * @package    mod_aiinteractivevideo
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Run database migrations from the installed version to this release.
 *
 * @param int $oldversion Installed plugin version.
 * @return bool True on successful upgrade.
 */
function xmldb_aiinteractivevideo_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026102700) {
        // Where the video comes from: a YouTube link (all existing activities) or an uploaded MP4 file.
        $table = new xmldb_table('aiinteractivevideo');
        $field = new xmldb_field('videosource', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'youtube', 'introformat');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026102700, 'aiinteractivevideo');
    }

    if ($oldversion < 2026111100) {
        // Video engagement: which seconds of the video each attempt really played.
        $table = new xmldb_table('aiinteractivevideo_attempt');
        $field = new xmldb_field('watchedranges', XMLDB_TYPE_TEXT, null, null, null, null, null, 'activetime');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('watchedsecs', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'watchedranges');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Older attempts only know the furthest point reached: count everything up to it as watched.
        $rs = $DB->get_recordset_select('aiinteractivevideo_attempt', 'maxwatched > 0', null, '', 'id, maxwatched');
        foreach ($rs as $a) {
            $end = (int)floor((float)$a->maxwatched);
            if ($end > 0) {
                $DB->update_record('aiinteractivevideo_attempt', (object)['id' => $a->id,
                    'watchedranges' => '0-' . $end, 'watchedsecs' => $end]);
            }
        }
        $rs->close();
        upgrade_mod_savepoint(true, 2026111100, 'aiinteractivevideo');
    }

    if ($oldversion < 2026112800) {
        // Responsible AI (EU AI Act): review before publishing, provenance of each interaction and a decision log.
        $table = new xmldb_table('aiinteractivevideo');
        $fields = [
            new xmldb_field('reviewstatus', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'genstatus'),
            new xmldb_field('reviewedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'reviewstatus'),
            new xmldb_field('timereviewed', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'reviewedby'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        $field = new xmldb_field('accent', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'blue', 'leaderboard');
        $dbman->change_field_default($table, $field);

        $table = new xmldb_table('aiinteractivevideo_section');
        $fields = [
            new xmldb_field('aiorigin', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'feedbackwrong'),
            new xmldb_field('airequestid', XMLDB_TYPE_CHAR, '64', null, null, null, null, 'aiorigin'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        // Interactions that already exist were made by LMS Labs AI (the only generator since 1.0) and have been live:
        // mark them as AI drafts that a person has already published.
        $DB->set_field('aiinteractivevideo_section', 'aiorigin', 1);

        $table = new xmldb_table('aiinteractivevideo_ailog');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('aiinteractivevideoid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('action', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL);
            $table->add_field('requestid', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL);
            $table->add_field('model', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL);
            $table->add_field('credits', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('aicount', XMLDB_TYPE_INTEGER, '6', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('editedcount', XMLDB_TYPE_INTEGER, '6', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('reviewsecs', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('aiinteractivevideoid', XMLDB_KEY_FOREIGN, ['aiinteractivevideoid'], 'aiinteractivevideo', ['id']);
            $table->add_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
            $table->add_index('timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);
            $dbman->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026112800, 'aiinteractivevideo');
    }

    return true;
}
