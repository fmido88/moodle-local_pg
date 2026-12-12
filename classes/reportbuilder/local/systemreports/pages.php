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

namespace local_pg\reportbuilder\local\systemreports;

use core\lang_string;
use core\output\pix_icon;
use core\url;
use core_reportbuilder\local\report\action;
use core_reportbuilder\system_report;
use local_pg\context\page as page_context;
use local_pg\reportbuilder\local\entities\page;

/**
 * The pages report of the plugin, with the edit and delete actions allowed for each page.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pages extends system_report {
    #[\Override]
    protected function can_view(): bool {
        return has_capability('local/pg:viewhidden', $this->get_context());
    }

    #[\Override]
    protected function initialise(): void {
        $entity = new page();
        $table = $entity->get_table_alias('local_pg_pages');
        $this->set_main_table('local_pg_pages', $table);
        $this->add_base_fields("{$table}.id");
        $this->add_entity($entity);

        $name = $entity->get_entity_name();
        $this->add_columns_from_entity($name);
        $this->add_filters_from_entity($name);

        $edit = new action(
            new url('/local/pg/edit.php', ['id' => ':id']),
            new pix_icon('t/edit', get_string('edit')), [],
            false, new lang_string('edit')
        );
        $edit->add_callback(static fn(\stdClass $row): bool =>
            has_capability('local/pg:edit', page_context::instance($row->id, IGNORE_MISSING) ?: \context_system::instance()));
        $this->add_action($edit);

        $delete = new action(
            new url('/local/pg/delete.php', ['id' => ':id']),
            new pix_icon('t/delete', get_string('delete')), [],
            false, new lang_string('delete')
        );
        $delete->add_callback(static fn(\stdClass $row): bool =>
            has_capability('local/pg:delete', page_context::instance($row->id, IGNORE_MISSING) ?: \context_system::instance()));
        $this->add_action($delete);

        $this->set_initial_sort_column("{$name}:id", SORT_ASC);
    }
}
