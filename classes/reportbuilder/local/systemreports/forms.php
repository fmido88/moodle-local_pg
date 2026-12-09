<?php
// This file is part of Moodle - http://moodle.org/

namespace local_pg\reportbuilder\local\systemreports;

use core\lang_string;
use core\output\pix_icon;
use core\url;
use core_reportbuilder\local\report\action;
use core_reportbuilder\system_report;
use local_pg\reportbuilder\local\entities\collector_form;

/**
 * Collector forms report.
 *
 * @package    local_pg
 * @copyright 2026 Mohammad Farouk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class forms extends system_report {
    #[\Override]
    protected function can_view(): bool {
        return has_any_capability([
            'local/pg:createform', 'local/pg:editform', 'local/pg:deleteform',
        ], $this->get_context());
    }

    #[\Override]
    protected function initialise(): void {
        $entity = new collector_form();
        $table = $entity->get_table_alias('local_pg_collector_forms');
        $this->set_main_table('local_pg_collector_forms', $table);
        $this->add_base_fields("{$table}.id");
        $this->add_entity($entity);
        $name = $entity->get_entity_name();
        $this->add_columns_from_entity($name);
        $this->add_filters_from_entity($name);

        $edit = new action(
            new url('/local/pg/create_form.php', ['id' => ':id']),
            new pix_icon('i/edit', get_string('edit')), ['data-id' => ':id'],
            false, new lang_string('editform', 'local_pg')
        );
        $edit->add_callback(static fn(\stdClass $row): bool =>
            has_capability('local/pg:editform', \context_system::instance()));
        $this->add_action($edit);

        $delete = new action(
            new url('/local/pg/delete_form.php', ['id' => ':id']),
            new pix_icon('i/delete', get_string('delete')), ['data-id' => ':id'],
            false, new lang_string('deleteform', 'local_pg')
        );
        $delete->add_callback(static fn(\stdClass $row): bool =>
            has_capability('local/pg:deleteform', \context_system::instance()));
        $this->add_action($delete);
        $this->set_initial_sort_column("{$name}:id", SORT_DESC);
    }
}
