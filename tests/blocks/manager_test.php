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

namespace local_pg\blocks;

use local_pg\serve;

/**
 * Tests of the Moodle blocks of pages.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(base::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(courses::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(categories::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(form::class)]
final class manager_test extends \advanced_testcase {
    /**
     * Get the data generator of the plugin.
     * @return \local_pg_generator
     */
    protected function generator(): \local_pg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_pg');
    }

    /**
     * The placeholder attributes are read with either quote style.
     */
    public function test_parse_attributes(): void {
        $this->assertSame(['courses', ['limit' => 3]],
            manager::parse_attributes(' class="x" data-local-pg-block="courses" data-local-pg-params=\'{"limit":3}\''));
        $this->assertSame(['courses', ['limit' => 3]],
            manager::parse_attributes(' data-local-pg-block="courses" data-local-pg-params="{&quot;limit&quot;:3}"'));
        $this->assertSame(['faq', []], manager::parse_attributes(' data-local-pg-block="faq" data-local-pg-params="broken"'));
        $this->assertSame([null, []], manager::parse_attributes(' class="card"'));
    }

    /**
     * Parameters are cleaned with their definition.
     */
    public function test_clean_params(): void {
        $this->resetAfterTest();
        $params = courses::clean_params(['limit' => '500', 'sort' => 'evil', 'columns' => 9, 'category' => 'x', 'extra' => 1]);
        $this->assertSame(['category' => 0, 'sort' => 'newest', 'limit' => 48, 'columns' => 3], $params);
        $this->assertSame(1, courses::clean_params(['limit' => -2])['limit']);
    }

    /**
     * Only empty placeholders are filled, the rest of the content is kept as it is.
     */
    public function test_render_placeholders(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category(['name' => 'Science']);
        $this->getDataGenerator()->create_course(['fullname' => 'Physics 101', 'category' => $category->id]);
        $this->setUser($this->getDataGenerator()->create_user());

        $html = '<h2>Our courses</h2><div class="my-3" data-local-pg-block="courses" data-local-pg-params=\'{"category":'
            . $category->id . '}\'></div><div class="x"><p>Keep me</p></div>'
            . '<div data-local-pg-block="nosuchblock"></div>';
        $rendered = manager::render_placeholders($html);

        $this->assertStringContainsString('<h2>Our courses</h2>', $rendered);
        $this->assertStringContainsString('<div class="x"><p>Keep me</p></div>', $rendered);
        $this->assertStringContainsString('<div class="my-3" data-local-pg-block="courses"', $rendered);
        $this->assertStringContainsString('Physics 101', $rendered);
        // An unknown block renders nothing for visitors, a notice in the editor.
        $this->assertStringContainsString('<div data-local-pg-block="nosuchblock"></div>', $rendered);
        $this->assertStringContainsString('nosuchblock', manager::render_placeholders('<div data-local-pg-block="nosuchblock"></div>', true));

        $this->assertSame('<p>No blocks</p>', manager::render_placeholders('<p>No blocks</p>'));

        // As a classic html editor may save it.
        $this->assertStringContainsString('Physics 101', manager::render_placeholders(
            '<div data-local-pg-block="courses" data-local-pg-params="{&quot;category&quot;:' . $category->id . '}">&nbsp;<br></div>'));
    }

    /**
     * The courses block lists only the courses the visitor can see.
     */
    public function test_courses_visibility(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $this->getDataGenerator()->create_course(['fullname' => 'Visible course', 'category' => $category->id]);
        $this->getDataGenerator()->create_course(['fullname' => 'Hidden course', 'category' => $category->id, 'visible' => 0]);
        $params = ['category' => $category->id];

        $this->setUser($this->getDataGenerator()->create_user());
        $html = manager::render_block('courses', $params);
        $this->assertStringContainsString('Visible course', $html);
        $this->assertStringNotContainsString('Hidden course', $html);

        $this->setAdminUser();
        $this->assertStringContainsString('Hidden course', manager::render_block('courses', $params));
    }

    /**
     * The courses block sorts and limits the list.
     */
    public function test_courses_sort_and_limit(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        foreach (['Bravo', 'Alpha', 'Charlie'] as $name) {
            $this->getDataGenerator()->create_course(['fullname' => $name, 'category' => $category->id]);
        }

        $html = manager::render_block('courses', ['category' => $category->id, 'sort' => 'name', 'limit' => 2]);
        $this->assertStringContainsString('Alpha', $html);
        $this->assertStringContainsString('Bravo', $html);
        $this->assertStringNotContainsString('Charlie', $html);
        $this->assertLessThan(strpos($html, 'Bravo'), strpos($html, 'Alpha'));
    }

    /**
     * The categories block lists the sub categories with their courses count.
     */
    public function test_categories(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $parent = $this->getDataGenerator()->create_category(['name' => 'Faculty']);
        $child = $this->getDataGenerator()->create_category(['name' => 'Chemistry', 'parent' => $parent->id]);
        $this->getDataGenerator()->create_course(['category' => $child->id]);

        $html = manager::render_block('categories', ['parent' => $parent->id]);
        $this->assertStringContainsString('Chemistry', $html);
        $this->assertStringContainsString('1 courses', $html);
        $this->assertStringContainsString('categoryid=' . $child->id, $html);
        $this->assertSame('', manager::render_block('categories', ['parent' => $child->id]));
    }

    /**
     * The form block shows a collector form.
     */
    public function test_form_block(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->generator()->create_page();
        $PAGE->set_context(\local_pg\context\page::instance($page->id));
        $PAGE->set_url('/local/pg/p.php/' . $page->shortname);
        $form = $this->generator()->create_collector_form(['label' => 'Contact us']);

        $this->assertArrayHasKey($form->id, form::get_params_definition()['formid']['options']);
        $html = manager::render_block('form', ['formid' => $form->id], true);
        $this->assertStringContainsString('local-pg-collector-form', $html);
        $this->assertSame('', manager::render_block('form', ['formid' => 0]));
    }

    /**
     * A page renders its blocks for visitors.
     */
    public function test_page_renders_blocks(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $this->getDataGenerator()->create_course(['fullname' => 'Algebra', 'category' => $category->id]);
        // The visitor must be allowed to list the courses (logged-out visitors depend on the site roles).
        $this->setUser($this->getDataGenerator()->create_user());
        $page = $this->generator()->create_page([
            'content' => '<p>Intro</p><div data-local-pg-block="courses" data-local-pg-params=\'{"category":'
                . $category->id . '}\'></div>',
        ]);

        $html = serve::make($page->id)->get_formatted_content();
        $this->assertStringContainsString('Intro', $html);
        $this->assertStringContainsString('Algebra', $html);
    }

    /**
     * The editor gets every block with its parameters.
     */
    public function test_export_for_editor(): void {
        $this->resetAfterTest();
        $blocks = manager::export_for_editor();
        $this->assertSame(array_keys(manager::BLOCKS), array_column($blocks, 'name'));
        $courses = $blocks[0];
        $this->assertSame(['category', 'sort', 'limit', 'columns'], array_column($courses['params'], 'key'));
        $this->assertSame('number', $courses['params'][2]['type']);
        $this->assertSame('select', $courses['params'][1]['type']);
    }
}
