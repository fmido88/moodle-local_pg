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

namespace local_pg\external;

use core_external\external_api;
use local_pg\helper;

/**
 * Access checks of the web services of local_pg.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(langs::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(collector_forms::class)]
final class access_test extends \core_external\tests\externallib_testcase {
    /**
     * Get the data generator of the plugin.
     * @return \local_pg_generator
     */
    protected function generator(): \local_pg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_pg');
    }

    /**
     * A logged in user cannot read the raw content of an unpublished page.
     */
    public function test_get_content_requires_edit(): void {
        $this->resetAfterTest();
        $page = $this->generator()->create_page(['visible' => helper::UNPUBLISHED, 'content' => '<p>Secret draft</p>']);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\core\exception\required_capability_exception::class);
        langs::get_content($page->id, '');
    }

    /**
     * Page editors get the content of the page to edit.
     */
    public function test_get_content_for_editor(): void {
        $this->resetAfterTest();
        $page = $this->generator()->create_page(['visible' => helper::UNPUBLISHED, 'content' => '<p>Secret draft</p>']);

        $this->setAdminUser();
        $result = external_api::clean_returnvalue(langs::get_content_returns(), langs::get_content($page->id, ''));
        $this->assertSame($page->header, $result['header']);
        $this->assertStringContainsString('Secret draft', $result['content_editor']['text']);
    }

    /**
     * Only page editors can list the collector forms, with or without a page.
     */
    public function test_get_forms_list_requires_capability(): void {
        $this->resetAfterTest();
        $page = $this->generator()->create_page();
        $form = $this->generator()->create_collector_form(['name' => 'contactus', 'label' => 'Contact us']);

        $this->setAdminUser();
        $forms = external_api::clean_returnvalue(collector_forms::get_forms_list_returns(),
            collector_forms::get_forms_list($page->id));
        $this->assertSame(['contactus'], array_column($forms, 'name'));
        $forms = external_api::clean_returnvalue(collector_forms::get_forms_list_returns(),
            collector_forms::get_forms_list(0));
        $this->assertCount(1, $forms);

        $this->setUser($this->getDataGenerator()->create_user());
        try {
            collector_forms::get_forms_list($page->id);
            $this->fail('A user without local/pg:edit listed the forms.');
        } catch (\core\exception\required_capability_exception $e) {
            // The message names the capability by its string: local/pg:edit is "Edit page".
            $this->assertStringContainsString(get_string('pg:edit', 'local_pg'), $e->getMessage());
        }
        $this->expectException(\core\exception\required_capability_exception::class);
        collector_forms::get_forms_list(0);
    }
}
