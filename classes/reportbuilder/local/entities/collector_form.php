<?php
// This file is part of Moodle - http://moodle.org/

namespace local_pg\reportbuilder\local\entities;

use core\lang_string;
use core_reportbuilder\local\filters\text;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;

/**
 * Collector form entity.
 *
 * @package    local_pg
 * @copyright 2026 Mohammad Farouk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class collector_form extends \core_reportbuilder\local\entities\base {
    #[\Override]
    protected function get_default_entity_title(): lang_string {
        return new lang_string('collectorformentity', 'local_pg');
    }

    #[\Override]
    protected function get_default_tables(): array {
        return ['local_pg_collector_forms'];
    }

    #[\Override]
    public function initialise(): self {
        $table = $this->get_table_alias('local_pg_collector_forms');
        $columns = [
            'id' => [column::TYPE_INTEGER, false],
            'name' => [column::TYPE_TEXT, true],
            'label' => [column::TYPE_TEXT, true],
            'submit_label' => [column::TYPE_TEXT, true],
            'requireslogin' => [column::TYPE_BOOLEAN, true],
            'anonymous' => [column::TYPE_BOOLEAN, true],
            'timecreated' => [column::TYPE_TIMESTAMP, true],
            'timemodified' => [column::TYPE_TIMESTAMP, true],
        ];

        foreach ($columns as $field => [$type, $sortable]) {
            $this->add_column((new column($field, new lang_string($field, 'local_pg'), $this->get_entity_name()))
                ->add_field("{$table}.{$field}")
                ->add_joins($this->get_joins())
                ->set_type($type)
                ->set_is_sortable($sortable));
        }

        $this->add_column((new column('responses', new lang_string('responses', 'local_pg'), $this->get_entity_name()))
            ->add_field("(SELECT COUNT(1) FROM {local_pg_collector_data} responsecount WHERE responsecount.formid = {$table}.id)", 'responses')
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->set_is_sortable(true));

        $this->add_filter((new filter(text::class, 'name', new lang_string('form_name', 'local_pg'),
            $this->get_entity_name(), "{$table}.name"))->add_joins($this->get_joins()));
        $this->add_filter((new filter(text::class, 'label', new lang_string('form_label', 'local_pg'),
            $this->get_entity_name(), "{$table}.label"))->add_joins($this->get_joins()));

        return $this;
    }
}
