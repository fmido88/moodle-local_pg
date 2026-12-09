<?php
// This file is part of Moodle - http://moodle.org/

namespace local_pg\reportbuilder\local\entities;

use core\lang_string;
use core_reportbuilder\local\filters\date;
use core_reportbuilder\local\filters\number;
use core_reportbuilder\local\filters\text;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;

/**
 * Collector response entity.
 *
 * @package    local_pg
 * @copyright 2026 Mohammad Farouk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class response extends \core_reportbuilder\local\entities\base {
    #[\Override]
    protected function get_default_entity_title(): lang_string {
        return new lang_string('responseentity', 'local_pg');
    }

    #[\Override]
    protected function get_default_tables(): array {
        return ['local_pg_collector_data'];
    }

    #[\Override]
    public function initialise(): self {
        global $DB;
        $table = $this->get_table_alias('local_pg_collector_data');
        $fields = [
            'id' => [column::TYPE_INTEGER, false],
            'formid' => [column::TYPE_INTEGER, true],
            'contextid' => [column::TYPE_INTEGER, true],
            'userid' => [column::TYPE_INTEGER, true],
            'contact' => [column::TYPE_TEXT, true],
            'responded' => [column::TYPE_BOOLEAN, true],
            'timecreated' => [column::TYPE_TIMESTAMP, true],
            'collected_data' => [column::TYPE_LONGTEXT, false],
        ];

        foreach ($fields as $field => [$type, $sortable]) {
            $column = (new column($field, new lang_string($field, 'local_pg'), $this->get_entity_name()))
                ->add_field("{$table}.{$field}")
                ->add_joins($this->get_joins())
                ->set_type($type)
                ->set_is_sortable($sortable);
            if ($type === column::TYPE_TEXT || $type === column::TYPE_LONGTEXT) {
                // Visitors typed these values, never output them as html.
                $column->add_callback(static fn ($value) => s((string)$value));
            }
            $this->add_column($column);
        }

        $pagejoin = "JOIN {context} collectorcontext
            ON collectorcontext.id = {$table}.contextid
            AND collectorcontext.contextlevel = " . \local_pg\context\page::LEVEL . "
            JOIN {local_pg_pages} collectorpage
            ON collectorpage.id = collectorcontext.instanceid";
        $this->add_column((new column('page', new lang_string('page', 'local_pg'), $this->get_entity_name()))
            ->add_field('collectorpage.shortname')
            ->add_join($pagejoin)
            ->set_type(column::TYPE_TEXT)
            ->set_is_sortable(true));

        $dynamicfields = [];
        foreach ($DB->get_records('local_pg_collector_forms', null, '', 'elementsjson') as $form) {
            $elements = json_decode($form->elementsjson, true);
            if (!is_array($elements)) {
                continue;
            }
            foreach ($elements as $element) {
                $name = $element['name'] ?? '';
                if (($element['element'] ?? '') !== 'static' && collector_builder::is_valid_element_name($name)) {
                    $dynamicfields[$name] = format_string($element['string'] ?? $name);
                }
            }
        }
        foreach ($dynamicfields as $name => $label) {
            $fieldalias = 'collector_' . preg_replace('/[^a-z0-9_]/', '_', $name);
            $this->add_column((new column($fieldalias, $label, $this->get_entity_name()))
                ->add_field("{$table}.collected_data", $fieldalias)
                ->add_joins($this->get_joins())
                ->set_type(column::TYPE_TEXT)
                ->set_is_sortable(false)
                ->add_callback(function ($value) use ($name) {
                    $data = json_decode((string)$value, true);
                    $value = $data[$name] ?? '';
                    return s(is_array($value) ? implode(', ', $value) : (string)$value);
                }));
        }

        $this->add_filter((new filter(text::class, 'contact', new lang_string('contact', 'local_pg'),
            $this->get_entity_name(), "{$table}.contact"))->add_joins($this->get_joins()));
        $this->add_filter((new filter(number::class, 'formid', new lang_string('formid', 'local_pg'),
            $this->get_entity_name(), "{$table}.formid"))->add_joins($this->get_joins()));
        $this->add_filter((new filter(number::class, 'userid', new lang_string('userid', 'local_pg'),
            $this->get_entity_name(), "{$table}.userid"))->add_joins($this->get_joins()));
        $this->add_filter((new filter(number::class, 'responded', new lang_string('responded', 'local_pg'),
            $this->get_entity_name(), "{$table}.responded"))->add_joins($this->get_joins()));
        $this->add_filter((new filter(date::class, 'timecreated', new lang_string('timecreated', 'local_pg'),
            $this->get_entity_name(), "{$table}.timecreated"))->add_joins($this->get_joins()));
        $this->add_filter((new filter(text::class, 'page', new lang_string('page', 'local_pg'),
            $this->get_entity_name(), 'collectorpage.shortname'))
            ->add_join($pagejoin));

        return $this;
    }
}
