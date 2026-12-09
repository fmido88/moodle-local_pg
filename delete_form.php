<?php
// This file is part of Moodle - http://moodle.org/

use local_pg\collector\manager;

require('../../config.php');
require_login();

$formid = required_param('id', PARAM_INT);
$context = context_system::instance();
require_capability('local/pg:deleteform', $context);

$form = $DB->get_record('local_pg_collector_forms', ['id' => $formid], '*', MUST_EXIST);
$confirmed = optional_param('confirm', 0, PARAM_BOOL);
if ($confirmed) {
    require_sesskey();
}
$url = new moodle_url('/local/pg/delete_form.php', ['id' => $formid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('deletecollector', 'local_pg'));
$PAGE->set_heading(get_string('deletecollector', 'local_pg'));

if ($confirmed) {
    $summary = manager::delete_form($formid);
    $message = get_string('collectordeleted', 'local_pg', $summary['responses']);
    if (!empty($summary['pages'])) {
        $message .= ' ' . get_string('collectorblocksremoved', 'local_pg', implode(', ', $summary['pages']));
    }
    redirect(new moodle_url('/local/pg/index.php'), $message);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('deletecollector', 'local_pg'));
echo $OUTPUT->confirm(
    get_string('confirmdeletecollector', 'local_pg', $form->name),
    new single_button(new moodle_url($url, ['confirm' => 1, 'sesskey' => sesskey()]), get_string('delete'), 'post'),
    new single_button(new moodle_url('/local/pg/index.php'), get_string('cancel'), 'get')
);
echo $OUTPUT->footer();
