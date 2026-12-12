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

namespace local_pg\external;

use core_external\external_api;

/**
 * Tests of the save web service of the visual editor.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(save_content::class)]
final class save_content_test extends \core_external\tests\externallib_testcase {
    /**
     * Get the data generator of the plugin.
     * @return \local_pg_generator
     */
    protected function generator(): \local_pg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_pg');
    }

    /**
     * Users without the edit capability cannot save.
     */
    public function test_requires_edit_capability(): void {
        global $DB;
        $this->resetAfterTest();
        $page = $this->generator()->create_page(['content' => '<p>Original</p>']);

        $this->setUser($this->getDataGenerator()->create_user());
        try {
            save_content::execute($page->id, '', '<p>Hacked</p>');
            $this->fail('Saved without the capability');
        } catch (\core\exception\required_capability_exception $e) {
            $this->assertSame('<p>Original</p>', $DB->get_field('local_pg_pages', 'content', ['id' => $page->id]));
        }
    }

    /**
     * A user given the capability in the page context can save it.
     */
    public function test_page_editor_saves(): void {
        global $DB;
        $this->resetAfterTest();
        $page = $this->generator()->create_page();
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        $context = \local_pg\context\page::instance($page->id);
        assign_capability('local/pg:edit', CAP_ALLOW, $roleid, $context->id);
        role_assign($roleid, $user->id, $context->id);

        $this->setUser($user);
        $result = external_api::clean_returnvalue(save_content::execute_returns(),
            save_content::execute($page->id, '', '<div class="alert alert-danger">Saved</div>'));
        $this->assertTrue($result['saved']);
        $this->assertSame('<div class="alert alert-danger">Saved</div>',
            $DB->get_field('local_pg_pages', 'content', ['id' => $page->id]));
        $this->assertEquals($user->id, $DB->get_field('local_pg_pages', 'usermodified', ['id' => $page->id]));
    }

    /**
     * An unknown language is refused instead of overwriting the main content.
     */
    public function test_invalid_language(): void {
        global $DB;
        $this->resetAfterTest();
        $page = $this->generator()->create_page(['content' => '<p>Original</p>']);

        $this->setAdminUser();
        try {
            save_content::execute($page->id, 'xx_notalang', '<p>Other</p>');
            $this->fail('Unknown language accepted');
        } catch (\core_external\restricted_context_exception | \invalid_parameter_exception $e) {
            $this->assertSame('<p>Original</p>', $DB->get_field('local_pg_pages', 'content', ['id' => $page->id]));
        }
        $this->assertFalse($DB->record_exists('local_pg_langs', ['pageid' => $page->id]));
    }
}
