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
 * Downloads the responsible AI decision log (EU AI Act Articles 12 and 26(6)) for site administrators.
 *
 * @package    mod_aiinteractivevideo
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/csvlib.class.php');

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/mod/aiinteractivevideo/ailog.php'));

$csv = new csv_export_writer();
$csv->set_filename('aiinteractivevideo-ai-decision-log-' . date('Ymd'));
$csv->add_data(['Time (UTC)', 'Action', 'Course id', 'Activity id', 'Activity', 'User id', 'User', 'Request id', 'Model',
    'Credits', 'AI interactions', 'Edited by a teacher', 'Review time (s)']);
$sql = "SELECT l.*, a.name AS activityname
          FROM {aiinteractivevideo_ailog} l
     LEFT JOIN {aiinteractivevideo} a ON a.id = l.aiinteractivevideoid
      ORDER BY l.timecreated DESC, l.id DESC";
$rs = $DB->get_recordset_sql($sql);
foreach ($rs as $row) {
    $user = $row->userid ? core_user::get_user((int)$row->userid) : null;
    $csv->add_data([
        gmdate('Y-m-d H:i:s', (int)$row->timecreated),
        $row->action,
        $row->courseid,
        $row->aiinteractivevideoid,
        $row->activityname === null ? '(deleted)' : format_string($row->activityname, true, ['context' => $context]),
        $row->userid,
        $user ? fullname($user) : '',
        $row->requestid,
        $row->model,
        $row->credits,
        $row->aicount,
        $row->editedcount,
        $row->reviewsecs,
    ]);
}
$rs->close();
$csv->download_file();
