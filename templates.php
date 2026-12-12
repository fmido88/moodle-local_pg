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
 * Manage the saved templates: rename and delete.
 *
 * Templates are saved from the visual editor.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_pg\templates;

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

admin_externalpage_setup('local_pg_templates');
$context = context_system::instance();
require_capability('local/pg:managetemplates', $context);

$baseurl = new moodle_url('/local/pg/templates.php');

if ($action === 'delete' && $id) {
    $template = templates::get($id);
    if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
        templates::delete($id);
        redirect($baseurl, get_string('templatedeleted', 'local_pg'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('confirmtemplatedelete', 'local_pg', format_string($template->name)),
        new moodle_url($baseurl, ['action' => 'delete', 'id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]),
        $baseurl
    );
    echo $OUTPUT->footer();
    die;
}

if ($action === 'rename' && $id) {
    $template = templates::get($id);
    $form = new local_pg\form\template_rename(new moodle_url($baseurl, ['action' => 'rename', 'id' => $id]));
    $form->set_data(['id' => $id, 'name' => $template->name]);
    if ($form->is_cancelled()) {
        redirect($baseurl);
    }
    if ($data = $form->get_data()) {
        templates::rename($id, $data->name);
        redirect($baseurl);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('renametemplate', 'local_pg'));
    $form->display();
    echo $OUTPUT->footer();
    die;
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('templates', 'local_pg'));

$records = templates::get_saved();
if (!$records) {
    echo $OUTPUT->notification(get_string('nosavedtemplates', 'local_pg'), 'info', false);
} else {
    $userids = array_filter(array_unique(array_column($records, 'usermodified')));
    $users = $userids ? $DB->get_records_list('user', 'id', $userids, '', 'id,' . implode(',', \core_user\fields::get_name_fields())) : [];
    $table = new html_table();
    $table->head = [
        get_string('templatename', 'local_pg'),
        get_string('templatetype', 'local_pg'),
        get_string('usermodified', 'local_pg'),
        get_string('lastmodified'),
        get_string('actions'),
    ];
    $table->attributes['class'] = 'generaltable local-pg-templates';
    foreach ($records as $record) {
        $user = $users[$record->usermodified] ?? null;
        $actions = $OUTPUT->action_icon(
            new moodle_url($baseurl, ['action' => 'rename', 'id' => $record->id]),
            new pix_icon('i/edit', get_string('renametemplate', 'local_pg'))
        ) . $OUTPUT->action_icon(
            new moodle_url($baseurl, ['action' => 'delete', 'id' => $record->id]),
            new pix_icon('t/delete', get_string('delete'))
        );
        $table->data[] = [
            format_string($record->name),
            get_string('templatetype_' . $record->type, 'local_pg'),
            $user ? fullname($user) : '-',
            userdate($record->timemodified),
            $actions,
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
