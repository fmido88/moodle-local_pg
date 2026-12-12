<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Data generator of local_pg.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_pg_generator extends component_generator_base {
    /** @var int number of pages created, for unique short names */
    protected int $pagecount = 0;

    /** @var int number of forms created, for unique names */
    protected int $formcount = 0;

    /**
     * Reset the counters between tests.
     */
    public function reset() {
        $this->pagecount = 0;
        $this->formcount = 0;
    }

    /**
     * Create a page.
     *
     * @param array|stdClass $record fields of local_pg_pages, visible is one of the helper constants
     * @return stdClass the page record
     */
    public function create_page(array|stdClass $record = []): stdClass {
        global $DB, $USER;
        $record = (array)$record;
        $this->pagecount++;
        $now = time();

        $page = (object)($record + [
            'shortname'     => 'testpage' . $this->pagecount,
            'header'        => 'Test page ' . $this->pagecount,
            'layout'        => 'frontpage',
            'content'       => '<p>Content of test page ' . $this->pagecount . '</p>',
            'contentformat' => FORMAT_HTML,
            'css'           => '',
            'js'            => '',
            'visible'       => \local_pg\helper::PUBLIC,
            'pnav'          => 0,
            'snav'          => 0,
            'parent'        => 0,
            'usermodified'  => $USER->id ?? 0,
            'timecreated'   => $now,
            'timemodified'  => $now,
        ]);
        $page->path ??= '/' . $page->shortname;

        $page->id = $DB->insert_record('local_pg_pages', $page);
        // Create the page context now, like the edit form does.
        \local_pg\context\page::instance($page->id);
        \local_pg\helper::purge_caches($page->shortname);

        return $page;
    }

    /**
     * Create a faq entry.
     *
     * @param array|stdClass $record fields of local_pg_faq
     * @return stdClass
     */
    public function create_faq(array|stdClass $record = []): stdClass {
        global $DB;
        $now = time();
        $faq = (object)((array)$record + [
            'question'       => 'A question?',
            'questionformat' => FORMAT_HTML,
            'answer'         => 'An answer.',
            'answerformat'   => FORMAT_HTML,
            'sortorder'      => 0,
            'visible'        => 1,
            'usermodified'   => 0,
            'timecreated'    => $now,
            'timemodified'   => $now,
        ]);
        $faq->id = $DB->insert_record('local_pg_faq', $faq);
        return $faq;
    }

    /**
     * Create a collector form.
     *
     * @param array|stdClass $record fields of local_pg_collector_forms
     * @return stdClass
     */
    public function create_collector_form(array|stdClass $record = []): stdClass {
        global $DB;
        $this->formcount++;
        $now = time();
        $form = (object)((array)$record + [
            'name'          => 'testform' . $this->formcount,
            'label'         => 'Test form ' . $this->formcount,
            'submit_label'  => '',
            'fullwidth'     => 0,
            'requireslogin' => 0,
            'anonymous'     => 0,
            'elementsjson'  => '[]',
            'usermodified'  => 0,
            'timecreated'   => $now,
            'timemodified'  => $now,
        ]);
        $form->id = $DB->insert_record('local_pg_collector_forms', $form);
        return $form;
    }

    /**
     * Create a response to a collector form.
     *
     * @param array|stdClass $record fields of local_pg_collector_data, formid and contextid are required
     * @return stdClass
     */
    public function create_collector_response(array|stdClass $record): stdClass {
        global $DB;
        $record = (array)$record;
        if (isset($record['collected_data']) && is_array($record['collected_data'])) {
            $record['collected_data'] = json_encode($record['collected_data']);
        }
        $response = (object)($record + [
            'userid'         => 0,
            'contact'        => null,
            'collected_data' => '{}',
            'responded'      => 0,
            'timecreated'    => time(),
        ]);
        $response->id = $DB->insert_record('local_pg_collector_data', $response);
        return $response;
    }
}
