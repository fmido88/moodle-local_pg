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

namespace local_pg;

use local_pg\editor\content;
use local_pg\output\footer;

/**
 * Tests of the page paths, the menus and their cache.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(helper::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(footer::class)]
final class navigation_test extends \advanced_testcase {
    /**
     * Get the data generator of the plugin.
     * @return \local_pg_generator
     */
    protected function generator(): \local_pg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_pg');
    }

    /**
     * The path of a page goes up all its ancestors, and stops on a loop of parents.
     */
    public function test_format_page_path(): void {
        global $DB;
        $this->resetAfterTest();
        $top = $this->generator()->create_page(['shortname' => 'top']);
        $middle = $this->generator()->create_page(['shortname' => 'middle', 'parent' => $top->id]);
        $leaf = $this->generator()->create_page(['shortname' => 'leaf', 'parent' => $middle->id]);

        $data = (object)['id' => $leaf->id, 'shortname' => 'leaf', 'parent' => $middle->id];
        $this->assertSame('\\top\\middle\\leaf', helper::format_page_path($data));
        $this->assertSame('\\top\\middle\\leaf', $data->path);

        // A page made the parent of its own ancestor: no endless loop.
        $DB->set_field('local_pg_pages', 'parent', $leaf->id, ['id' => $top->id]);
        $data = (object)['id' => $leaf->id, 'shortname' => 'leaf', 'parent' => $middle->id];
        $this->assertSame('\\top\\middle\\leaf', helper::format_page_path($data));

        helper::fix_pages_paths();
        $this->assertSame('\\middle\\leaf\\top', $DB->get_field('local_pg_pages', 'path', ['id' => $top->id]));
    }

    /**
     * Provider of urls for test_is_current.
     * @return array[]
     */
    public static function current_urls_provider(): array {
        return [
            'slash argument of p.php'    => ['/local/pg/p.php/about', true],
            'slash argument of index'    => ['/local/pg/index.php/parent/about', true],
            'routed url'                 => ['/local_pg/about', true],
            'routed url without rewrite' => ['/r.php/local_pg/about', true],
            'id parameter'               => ['/local/pg/index.php?id={id}', true],
            'page parameter'             => ['/local/pg/p.php?page={id}', true],
            'shortname parameter'        => ['/local/pg/index.php?shortname=about', true],
            'another shortname'          => ['/local/pg/index.php?shortname=contact', false],
            'another page'               => ['/local/pg/p.php/contact', false],
            'another id'                 => ['/local/pg/index.php?id=999999', false],
            'a course'                   => ['/course/view.php?id={id}', false],
            'the same name elsewhere'    => ['/mod/page/about', false],
        ];
    }

    /**
     * A menu item is active only on its own page.
     *
     * @param string $path
     * @param bool $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('current_urls_provider')]
    public function test_is_current(string $path, bool $expected): void {
        global $CFG;
        $this->resetAfterTest();
        $page = $this->generator()->create_page(['shortname' => 'about']);
        $url = $CFG->wwwroot . str_replace('{id}', $page->id, $path);
        $this->assertSame($expected, hook_callbacks::is_current($page, $url));
    }

    /**
     * The menu pages are read once, then from the cache until a page changes.
     */
    public function test_menu_pages_cache(): void {
        global $DB;
        $this->resetAfterTest();
        $page = $this->generator()->create_page(['shortname' => 'about', 'header' => 'About us']);
        $this->generator()->create_page(['shortname' => 'members', 'visible' => helper::REQUIRE_AUTH]);
        $this->generator()->create_page(['shortname' => 'draft', 'visible' => helper::UNPUBLISHED]);

        $pages = helper::get_menu_pages(helper::PUBLIC);
        $this->assertSame(['about'], array_column($pages, 'shortname'));
        $this->assertCount(2, helper::get_menu_pages(helper::REQUIRE_AUTH));

        // Cached: a direct change of the database is not seen.
        $DB->set_field('local_pg_pages', 'header', 'Changed', ['id' => $page->id]);
        $reads = $DB->perf_get_reads();
        $this->assertSame('About us', helper::get_menu_pages(helper::PUBLIC)[0]->header);
        $this->assertSame($reads, $DB->perf_get_reads());

        // Saving from the editor purges it, for every user.
        (new content($page->id))->save_meta(['title' => 'About the school']);
        $this->assertSame('About the school', helper::get_menu_pages(helper::PUBLIC)[0]->header);
    }

    /**
     * The menu shows the title of the current language.
     */
    public function test_menu_pages_translated_title(): void {
        global $DB;
        $this->resetAfterTest();
        $page = $this->generator()->create_page(['shortname' => 'about', 'header' => 'About us']);
        $DB->insert_record('local_pg_langs', (object)[
            'pageid' => $page->id, 'lang' => 'en', 'header' => 'About us (en)',
            'timecreated' => time(), 'timemodified' => time(),
        ]);
        helper::purge_caches('about');

        $rows = helper::get_menu_pages(helper::PUBLIC);
        $this->assertSame('About us (en)', $rows[0]->header);
        $this->assertSame('About us (en)', (new serve($rows[0], false))->get_title());
    }

    /**
     * The page cache is shared: a save from one user is seen by another one.
     */
    public function test_page_cache_shared_between_users(): void {
        $this->resetAfterTest();
        // A session cache would keep the old page for the other users.
        $this->assertInstanceOf(\cache_application::class, \cache::make('local_pg', 'pages'));
        $page = $this->generator()->create_page(['shortname' => 'about', 'content' => '<p>Old</p>']);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertStringContainsString('Old', serve::make($page->id)->get_formatted_content());

        $this->setAdminUser();
        (new content($page->id))->save('<p>New</p>');

        // Another request of another user.
        $this->setUser($this->getDataGenerator()->create_user());
        $this->reset_serve_statics();
        $this->assertStringContainsString('New', serve::make($page->id)->get_formatted_content());
    }

    /**
     * A url naming no page does not fill the cache.
     */
    public function test_missing_page_not_cached(): void {
        $this->resetAfterTest();
        // The command line has no web server, and the request url fallback of serve asks for it.
        $_SERVER['SERVER_SOFTWARE'] ??= 'phpunit';
        $serve = serve::make(null, false, 'nosuchpage');
        $this->assertFalse($serve->page_exists());
        $this->assertFalse(\cache::make('local_pg', 'pages')->get('nosuchpage'));
    }

    /**
     * The footer lists visible pages with their children, and skips children of hidden pages.
     */
    public function test_footer(): void {
        global $PAGE;
        $this->resetAfterTest();
        $about = $this->generator()->create_page(['shortname' => 'about', 'header' => 'About']);
        $this->generator()->create_page(['shortname' => 'team', 'header' => 'Team', 'parent' => $about->id]);
        $hidden = $this->generator()->create_page(['shortname' => 'hidden', 'visible' => helper::UNPUBLISHED]);
        $this->generator()->create_page(['shortname' => 'orphan', 'header' => 'Orphan', 'parent' => $hidden->id]);

        $footer = new footer();
        $this->assertTrue($footer->has_pages());
        $context = $footer->export_for_template($PAGE->get_renderer('core'));
        $this->assertCount(1, $context['pages']);
        $this->assertSame('About', $context['pages'][0]['name']);
        $this->assertSame(['Team'], array_column($context['pages'][0]['children'], 'name'));
    }

    /**
     * The footer links are added only when enabled.
     */
    public function test_footer_hook_setting(): void {
        $this->resetAfterTest();
        $this->generator()->create_page(['shortname' => 'about', 'header' => 'About']);
        $this->set_callbacks_allowed();

        $hook = new \core\hook\output\before_standard_footer_html_generation(
            $GLOBALS['PAGE']->get_renderer('core')
        );
        hook_callbacks::add_to_footer($hook);
        $this->assertSame('', $hook->get_output());

        set_config('footerlinks', 1, 'local_pg');
        hook_callbacks::add_to_footer($hook);
        $this->assertStringContainsString('About', $hook->get_output());
    }

    /**
     * The callbacks are off for CLI scripts, turn them on for the test.
     */
    protected function set_callbacks_allowed(): void {
        $property = new \ReflectionProperty(hook_callbacks::class, 'allowed');
        $property->setValue(null, true);
    }

    /**
     * Forget the pages kept in memory, like a new request.
     */
    protected function reset_serve_statics(): void {
        $property = new \ReflectionProperty(serve::class, 'cached');
        $property->setValue(null, []);
    }

    #[\Override]
    protected function tearDown(): void {
        $property = new \ReflectionProperty(hook_callbacks::class, 'allowed');
        $property->setValue(null, false);
        $this->reset_serve_statics();
        parent::tearDown();
    }
}
