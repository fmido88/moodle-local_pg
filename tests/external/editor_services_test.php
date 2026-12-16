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
 * Tests of the web services of the visual editor: blocks, live SEO and meta data.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(render_block::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(analyse_draft::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(save_content::class)]
final class editor_services_test extends \advanced_testcase {
    /**
     * Get the data generator of the plugin.
     * @return \local_pg_generator
     */
    protected function generator(): \local_pg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_pg');
    }

    /**
     * A user who can edit the page sees blocks rendered, others are refused.
     */
    public function test_render_block(): void {
        $this->resetAfterTest();
        $page = $this->generator()->create_page();
        $category = $this->getDataGenerator()->create_category();
        $this->getDataGenerator()->create_course(['fullname' => 'Geometry', 'category' => $category->id]);

        $this->setAdminUser();
        $result = external_api::clean_returnvalue(render_block::execute_returns(),
            render_block::execute($page->id, 'courses', json_encode(['category' => $category->id])));
        $this->assertStringContainsString('Geometry', $result['html']);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        render_block::execute($page->id, 'courses', '{}');
    }

    /**
     * The draft is scored with the keyword, title and description of the editor, nothing is stored.
     */
    public function test_analyse_draft(): void {
        global $DB;
        if (!analyse_draft::is_available()) {
            $this->markTestSkipped('theme_seo is not installed.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->generator()->create_page();

        $text = str_repeat('<p>Physics lessons explain motion and energy with simple experiments for every student. </p>', 40);
        $result = external_api::clean_returnvalue(analyse_draft::execute_returns(), analyse_draft::execute(
            $page->id, '', '<h2>Physics lessons</h2>' . $text,
            'Physics lessons', 'Physics lessons for students: motion, energy and experiments explained simply.', 'physics, motion'
        ));

        $this->assertTrue($result['available']);
        $this->assertSame('physics', $result['keyword']);
        $this->assertGreaterThan(300, $result['wordcount']);
        $this->assertStringStartsWith('Physics lessons', $result['title']);
        $this->assertGreaterThan(0, $result['score']);
        $checks = array_column($result['results'], 'status', 'check');
        $this->assertSame('good', $checks['keyword_in_title']);
        // The checks of the answer and generative engines run on the draft, but those that need the site do not.
        $this->assertArrayHasKey('aeo_question_headings', $checks);
        $this->assertArrayHasKey('geo_chunks', $checks);
        $this->assertArrayNotHasKey('geo_ai_crawlers', $checks);
        $scores = array_column($result['scores'], null, 'group');
        $this->assertSame(['seo', 'aeo', 'geo'], array_keys($scores));
        $this->assertTrue($scores['aeo']['hasscore']);
        $this->assertSame($result['score'], $scores['seo']['score']);
        $this->assertSame('aeo', array_column($result['results'], 'group', 'check')['aeo_question_headings']);
        $this->assertArrayNotHasKey('performance', $checks);
        $this->assertSame(0, $DB->count_records('theme_seo_analysis'));

        // Without keywords there is no focus keyword.
        $result = analyse_draft::execute($page->id, '', '<p>Short</p>');
        $this->assertSame('', $result['keyword']);
        $this->assertLessThan(50, $result['score']);
    }

    /**
     * Analysing needs the edit capability of the page.
     */
    public function test_analyse_draft_capability(): void {
        $this->resetAfterTest();
        $page = $this->generator()->create_page();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        analyse_draft::execute($page->id, '', '<p>Text</p>');
    }

    /**
     * Saving with meta data saves both.
     */
    public function test_save_content_with_meta(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->generator()->create_page();

        $result = save_content::execute($page->id, '', '<p>New</p>', ['description' => 'A page about us', 'keywords' => 'about']);
        $this->assertTrue($result['saved']);
        $record = $DB->get_record('local_pg_pages', ['id' => $page->id]);
        $this->assertSame('<p>New</p>', $record->content);
        $this->assertSame('A page about us', $record->metadescription);
        $this->assertSame('about', $record->metakeywords);
        // Not given: unchanged.
        $this->assertSame($page->header, $record->header);

        save_content::execute($page->id, '', '<p>Newer</p>');
        $this->assertSame('A page about us', $DB->get_field('local_pg_pages', 'metadescription', ['id' => $page->id]));
    }
}
