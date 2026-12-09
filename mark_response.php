<?php
// This file is part of Moodle - http://moodle.org/

require('../../config.php');
require_login();

$id = required_param('id', PARAM_INT);
$response = $DB->get_record('local_pg_collector_data', ['id' => $id], '*', MUST_EXIST);
$context = context::instance_by_id($response->contextid, MUST_EXIST);
require_capability('local/pg:markresponded', $context);
require_sesskey();

$response->responded = 1;
$DB->update_record('local_pg_collector_data', $response);
redirect(new moodle_url('/local/pg/responses.php', ['contextid' => $response->contextid]),
    get_string('responsemarked', 'local_pg'));
