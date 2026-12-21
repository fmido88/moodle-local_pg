<?php
// This file is part of Moodle - http://moodle.org/

namespace local_pg\reportbuilder\local\systemreports;

use core\lang_string;
use core\output\pix_icon;
use core\url;
use core_reportbuilder\local\report\action;
use core_reportbuilder\system_report;
use local_pg\reportbuilder\local\entities\response;

/**
 * Collector responses report.
 *
 * @package    local_pg
 * @copyright 2026 Mohammad Farouk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class responses extends system_report {
    #[\Override]
    protected function can_view(): bool {
        return has_capability('local/pg:viewresponses', $this->get_context());
    }

    #[\Override]
    protected function initialise(): void {
        $entity = new response();
        $table = $entity->get_table_alias('local_pg_collector_data');
        $this->set_main_table('local_pg_collector_data', $table);
        $this->add_base_fields("{$table}.id, {$table}.contextid, {$table}.responded");
        $this->add_base_condition_sql("{$table}.contextid = :contextid", ['contextid' => $this->get_context()->id]);
        $this->add_entity($entity);
        $name = $entity->get_entity_name();
        $this->add_columns_from_entity($name);
        $this->add_filters_from_entity($name);
        $this->set_checkbox_toggleall(function (\stdClass $row): ?array {
            return [$row->id, get_string('selectitem')];
        });

        $mark = new action(
            new url('/local/pg/mark_response.php', ['id' => ':id', 'sesskey' => sesskey()]),
            new pix_icon('i/completion-manual-enabled', get_string('markresponded', 'local_pg')),
            ['data-id' => ':id'], false, new lang_string('markresponded', 'local_pg')
        );
        $mark->add_callback(fn(\stdClass $row): bool =>
            has_capability('local/pg:markresponded', $this->get_context()) && empty($row->responded));
        $this->add_action($mark);

        $delete = new action(
            new url('/local/pg/delete_response.php', ['id' => ':id', 'sesskey' => sesskey()]),
            new pix_icon('i/delete', get_string('delete')), ['data-id' => ':id'],
            false, new lang_string('delete', 'core')
        );
        $delete->add_callback(fn(\stdClass $row): bool =>
            has_capability('local/pg:deleteresponses', $this->get_context()));
        $this->add_action($delete);
        $this->set_downloadable(true, 'responses');
        $this->set_initial_sort_column("{$name}:timecreated", SORT_DESC);
    }
}
