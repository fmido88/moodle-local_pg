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
 * Responses collected by the forms in one page.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_pg\reportbuilder\local\systemreports\responses;

require('../../config.php');
require_login();

$contextid = required_param('contextid', PARAM_INT);
$context = context::instance_by_id($contextid, MUST_EXIST);
require_capability('local/pg:viewresponses', $context);

$url = new moodle_url('/local/pg/responses.php', ['contextid' => $contextid]);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_title(get_string('collectorresponses', 'local_pg'));
$PAGE->set_heading(get_string('collectorresponses', 'local_pg'));

$action = optional_param('bulk', '', PARAM_ALPHA);
if ($action) {
    require_sesskey();
    $ids = optional_param_array('ids', [], PARAM_INT);
    $canmark = has_capability('local/pg:markresponded', $context);
    $candelete = has_capability('local/pg:deleteresponses', $context);
    foreach ($ids as $id) {
        // Only responses of this page, the capabilities were checked on its context.
        $params = ['id' => $id, 'contextid' => $contextid];
        if ($action === 'mark' && $canmark) {
            $DB->set_field('local_pg_collector_data', 'responded', 1, $params);
        } else if ($action === 'delete' && $candelete) {
            $DB->delete_records('local_pg_collector_data', $params);
        }
    }
    redirect($url);
}

$report = core_reportbuilder\system_report_factory::create(responses::class, $context);

echo $OUTPUT->header();

// The buttons sit in their own form: the report has forms of its own (filters), forms cannot nest.
// The ticked rows are copied into the form when it is sent.
$buttons = '';
if (has_capability('local/pg:markresponded', $context)) {
    $buttons .= html_writer::tag('button', get_string('markselectedresponded', 'local_pg'),
        ['type' => 'submit', 'name' => 'bulk', 'value' => 'mark', 'class' => 'btn btn-secondary me-2']);
}
if (has_capability('local/pg:deleteresponses', $context)) {
    $buttons .= html_writer::tag('button', get_string('deleteselectedresponses', 'local_pg'),
        ['type' => 'submit', 'name' => 'bulk', 'value' => 'delete', 'class' => 'btn btn-danger']);
}
if ($buttons !== '') {
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false),
        'id' => 'local-pg-responses-bulk', 'class' => 'mb-3']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo $buttons;
    echo html_writer::end_tag('form');
    $PAGE->requires->js_amd_inline(<<<'JS'
require(['core/notification', 'core/str'], function(Notification, Str) {
    const form = document.getElementById('local-pg-responses-bulk');
    form.addEventListener('submit', function(e) {
        const action = e.submitter ? e.submitter.value : '';
        form.querySelectorAll('input[name="ids[]"], input[name="bulk"]').forEach((input) => input.remove());
        const ticked = document.querySelectorAll('input[name="report-select-row[]"]:checked');
        if (!ticked.length) {
            e.preventDefault();
            return;
        }
        ticked.forEach((box) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = box.value;
            form.appendChild(input);
        });
        const bulk = document.createElement('input');
        bulk.type = 'hidden';
        bulk.name = 'bulk';
        bulk.value = action;
        form.appendChild(bulk);
        if (action === 'delete' && !form.dataset.confirmed) {
            e.preventDefault();
            Notification.deleteCancelPromise(
                Str.get_string('delete'),
                Str.get_string('deleteresponsesconfirm', 'local_pg', ticked.length)
            ).then(() => {
                form.dataset.confirmed = '1';
                // A plain submit() skips this listener, the hidden inputs are already in place.
                form.submit();
                return null;
            }).catch(() => null);
        }
    });
});
JS);
}

echo $report->output();
echo $OUTPUT->footer();
