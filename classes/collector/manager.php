<?php
// This file is part of Moodle - http://moodle.org/

namespace local_pg\collector;

use core\clock;

/**
 * Collector form persistence operations.
 *
 * @package    local_pg
 * @copyright 2026 Mohammad Farouk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /**
     * Delete a collector form, its responses, and its page blocks.
     *
     * @param int $formid
     * @return array{responses:int,pages:array}
     */
    public static function delete_form(int $formid): array {
        global $DB;

        $form = $DB->get_record('local_pg_collector_forms', ['id' => $formid], '*', MUST_EXIST);
        $blockpattern = '/\{\{#collectorform\}\}\s*' . preg_quote((string)$formid, '/')
            . '\s*\{\{\/collectorform\}\}/';
        $affectedpages = [];

        foreach ($DB->get_records_select(
            'local_pg_pages',
            $DB->sql_like('content', ':blockpattern', false),
            ['blockpattern' => "%{{#collectorform}}{$formid}{{/collectorform}}%"],
            '',
            'id, shortname, content'
        ) as $page) {
            $page->content = preg_replace($blockpattern, '', $page->content);
            $page->timemodified = \core\di::get(clock::class)->time();
            $DB->update_record('local_pg_pages', $page);
            $affectedpages[$page->id] = $page->shortname;
        }

        foreach ($DB->get_records_select(
            'local_pg_langs',
            $DB->sql_like('content', ':blockpattern', false),
            ['blockpattern' => "%{{#collectorform}}{$formid}{{/collectorform}}%"],
            '',
            'id, pageid, content'
        ) as $translation) {
            $translation->content = preg_replace($blockpattern, '', $translation->content);
            $translation->timemodified = \core\di::get(clock::class)->time();
            $DB->update_record('local_pg_langs', $translation);
            $page = $DB->get_record('local_pg_pages', ['id' => $translation->pageid], 'id, shortname');
            if ($page) {
                $affectedpages[$page->id] = $page->shortname;
            }
        }

        $responses = $DB->count_records('local_pg_collector_data', ['formid' => $formid]);
        $DB->delete_records('local_pg_collector_data', ['formid' => $formid]);
        $DB->delete_records('local_pg_collector_forms', ['id' => $formid]);

        if ($affectedpages) {
            \local_pg\helper::purge_caches(...array_values($affectedpages));
        }

        return ['responses' => $responses, 'pages' => array_values($affectedpages)];
    }
}
