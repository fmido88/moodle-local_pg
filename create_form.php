<?php

use core\clock;
use local_pg\form\create_collector;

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
 * Page to manage a collector form.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

$formid = optional_param('id', 0, PARAM_INT);

$url = new moodle_url('/local/pg/create_form.php', $formid ? ['id' => $formid] : []);
$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());

require_login();
require_capability($formid ? 'local/pg:editform' : 'local/pg:createform', context_system::instance());

$PAGE->set_heading($SITE->fullname);
$form = new create_collector();

if ($data = $form->get_data()) {
    $now = \core\di::get(clock::class)->time();
    $submittedid = (int)($data->id ?? $formid);
    if ($submittedid) {
        // The id comes from the posted data, editing needs its own permission.
        require_capability('local/pg:editform', context_system::instance());
    }
    $record = (object)[
        'name'          => $data->name,
        'label'         => $data->label,
        'submit_label'  => $data->submit_label ?? '',
        'fullwidth'     => !empty($data->fullwidth) ? 1 : 0,
        'requireslogin' => !empty($data->requireslogin) ? 1 : 0,
        'anonymous'     => !empty($data->anonymous) ? 1 : 0,
        'elementsjson'  => $data->elementsjson,
        'usermodified'  => $USER->id,
        'timemodified'  => $now,
    ];
    if ($submittedid) {
        $record->id = $submittedid;
        $DB->update_record('local_pg_collector_forms', $record);
    } else {
        $record->timecreated = $now;
        $DB->insert_record('local_pg_collector_forms', $record);
    }
    $redirect = $data->returnurl ?: '/local/pg/index.php';
    redirect(new moodle_url($redirect), get_string('formcreated', 'local_pg'));
}

if ($formid) {
    $record = $DB->get_record('local_pg_collector_forms', ['id' => $formid], '*', MUST_EXIST);
    $form->set_data($record);
}

echo $OUTPUT->header();
$form->display();
echo $OUTPUT->footer();
