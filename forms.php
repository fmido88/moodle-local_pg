<?php
// This file is part of Moodle - http://moodle.org/

use local_pg\reportbuilder\local\systemreports\forms;

require('../../config.php');
require_login();
$context = context_system::instance();
if (!has_any_capability(['local/pg:createform', 'local/pg:editform', 'local/pg:deleteform'], $context)) {
    throw new required_capability_exception($context, 'local/pg:createform', 'nopermissions', '');
}
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/pg/forms.php'));
$PAGE->set_title(get_string('collectorforms', 'local_pg'));
$PAGE->set_heading(get_string('collectorforms', 'local_pg'));
$report = core_reportbuilder\system_report_factory::create(forms::class, $context);
echo $OUTPUT->header();
echo $report->output();
echo $OUTPUT->footer();
