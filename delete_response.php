<?php
// This file is part of Moodle - http://moodle.org/

require('../../config.php');
require_login();

$id = required_param('id', PARAM_INT);
$response = $DB->get_record('local_pg_collector_data', ['id' => $id], '*', MUST_EXIST);
$context = context::instance_by_id($response->contextid, MUST_EXIST);
require_capability('local/pg:deleteresponses', $context);
require_sesskey();

$returnurl = new moodle_url('/local/pg/responses.php', ['contextid' => $response->contextid]);
if (!optional_param('confirm', 0, PARAM_BOOL)) {
    $PAGE->set_url(new moodle_url('/local/pg/delete_response.php', ['id' => $id]));
    $PAGE->set_context($context);
    $PAGE->set_title(get_string('delete'));
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('deleteresponseconfirm', 'local_pg'),
        new moodle_url('/local/pg/delete_response.php', ['id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]),
        $returnurl
    );
    echo $OUTPUT->footer();
    die;
}

$DB->delete_records('local_pg_collector_data', ['id' => $id]);
\local_pg\event\response_deleted::create([
    'objectid' => $id,
    'context'  => $context,
    'other'    => ['formid' => (int)$response->formid],
])->trigger();
redirect($returnurl, get_string('responsedeleted', 'local_pg'));
