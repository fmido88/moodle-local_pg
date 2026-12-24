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

namespace local_pg\output;

use local_pg\helper;

/**
 * Tests of the Moodle app support: the list of pages, a page and the links to pages.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(mobile::class)]
final class mobile_test extends \advanced_testcase {
    /**
     * Get the data generator of the plugin.
     * @return \local_pg_generator
     */
    protected function generator(): \local_pg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_pg');
    }

    /**
     * The first template html of a mobile result.
     * @param array $result
     * @return string
     */
    protected function html(array $result): string {
        return $result['templates'][0]['html'];
    }

    /**
     * The list holds the pages the user may see, with children indented, and no hidden or special page.
     */
    public function test_pages_list_by_visibility(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $top = $this->generator()->create_page(['shortname' => 'top', 'header' => 'Top page']);
        $this->generator()->create_page(['shortname' => 'child', 'header' => 'Child page', 'parent' => $top->id]);
        $this->generator()->create_page(['shortname' => 'secret', 'header' => 'Secret page', 'visible' => helper::UNPUBLISHED]);
        $this->generator()->create_page(['shortname' => 'faq', 'header' => 'FAQ page']);

        $pages = mobile::get_pages();
        $titles = array_column($pages, 'title');
        $this->assertContains('Top page', $titles);
        $this->assertContains('Child page', $titles);
        $this->assertNotContains('Secret page', $titles);
        $this->assertNotContains('FAQ page', $titles);

        $depths = array_column($pages, 'depth', 'title');
        $this->assertSame(0, $depths['Top page']);
        $this->assertSame(1, $depths['Child page']);

        $html = $this->html(mobile::mobile_pages());
        $this->assertStringContainsString('core-site-plugins-new-content', $html);
        $this->assertStringContainsString("[args]=\"{pageid: {$top->id} }\"", $html);
        $this->assertStringNotContainsString('Secret page', $html);
    }

    /**
     * A page for signed in users only is not listed for a guest, and the menu entry is off.
     */
    public function test_guest_sees_only_guest_pages(): void {
        $this->resetAfterTest();
        $this->generator()->create_page(['shortname' => 'members', 'header' => 'Members page', 'visible' => helper::REQUIRE_AUTH]);
        $this->generator()->create_page(['shortname' => 'forguests', 'header' => 'Guest page', 'visible' => helper::ALLOW_GUEST]);

        $this->setGuestUser();
        $titles = array_column(mobile::get_pages(), 'title');
        $this->assertContains('Guest page', $titles);
        $this->assertNotContains('Members page', $titles);
        $this->assertSame(['disabled' => true], mobile::mobile_init_menu());

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertContains('Members page', array_column(mobile::get_pages(), 'title'));
        $this->assertSame([], mobile::mobile_init_menu());
    }

    /**
     * Without pages there is no menu entry and the list says so.
     */
    public function test_no_pages(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame(['disabled' => true], mobile::mobile_init_menu());
        $this->assertStringContainsString(get_string('mobile_nopages', 'local_pg'), $this->html(mobile::mobile_pages()));
    }

    /**
     * A page returns its content in the other data, never in the template, with scripts and forms removed.
     */
    public function test_page_content(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $page = $this->generator()->create_page([
            'shortname' => 'about',
            'header' => 'About {{us}}',
            'content' => '<p>Hello {{ x }} world</p><script>alert(1)</script><form action="x"><input name="a"></form>',
        ]);

        $result = mobile::mobile_page(['pageid' => $page->id]);
        $html = $this->html($result);
        $this->assertStringContainsString('About us', $html);
        $this->assertStringNotContainsString('Hello', $html);
        $this->assertStringContainsString('CONTENT_OTHERDATA.html', $html);
        $this->assertStringContainsString(get_string('mobile_formsonweb', 'local_pg'), $html);
        $this->assertStringContainsString(get_string('mobile_openonweb', 'local_pg'), $html);

        $this->assertStringContainsString('Hello', $result['otherdata']['html']);
        $this->assertStringNotContainsString('<script', $result['otherdata']['html']);
        $this->assertStringNotContainsString('<form', $result['otherdata']['html']);
        $this->assertStringContainsString('/local/pg/p.php/about', $result['otherdata']['weburl']);

        // The same page by its shortname and by a link.
        $this->assertSame($result['otherdata'], mobile::mobile_page(['shortname' => 'about'])['otherdata']);
        $this->assertSame($result['otherdata'], mobile::mobile_page(['url' => $result['otherdata']['weburl']])['otherdata']);
    }

    /**
     * A page the user cannot see or that does not exist gives a message, never its content.
     */
    public function test_page_access(): void {
        // The request url fallback of the page serving reads the server software, which the command line does not set.
        $_SERVER['SERVER_SOFTWARE'] ??= 'phpunit';
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $hidden = $this->generator()->create_page(['shortname' => 'hidden', 'content' => '<p>Top secret</p>', 'visible' => helper::UNPUBLISHED]);
        $members = $this->generator()->create_page(['shortname' => 'members', 'content' => '<p>Members only</p>', 'visible' => helper::REQUIRE_AUTH]);

        $result = mobile::mobile_page(['pageid' => $hidden->id]);
        $this->assertStringContainsString(get_string('mobile_nopermission', 'local_pg'), $this->html($result));
        $this->assertEmpty($result['otherdata']);

        $this->assertStringContainsString(get_string('mobile_notfound', 'local_pg'), $this->html(mobile::mobile_page(['pageid' => 99999])));
        $this->assertStringContainsString(get_string('mobile_notfound', 'local_pg'), $this->html(mobile::mobile_page([])));
        $this->assertStringContainsString(get_string('mobile_notfound', 'local_pg'), $this->html(mobile::mobile_page(['shortname' => 'nope'])));

        $this->setGuestUser();
        $result = mobile::mobile_page(['pageid' => $members->id]);
        $this->assertStringContainsString(get_string('mobile_nopermission', 'local_pg'), $this->html($result));
        $this->assertEmpty($result['otherdata']);

        // A user who may view hidden pages sees them.
        $this->setAdminUser();
        $this->assertStringContainsString('Top secret', mobile::mobile_page(['pageid' => $hidden->id])['otherdata']['html']);
    }

    /**
     * The special pages open on the website.
     */
    public function test_special_pages_open_on_web(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->generator()->create_page(['shortname' => 'faq', 'content' => '<p>Faq</p>']);
        $result = mobile::mobile_page(['shortname' => 'faq']);
        $this->assertStringNotContainsString('CONTENT_OTHERDATA.html', $this->html($result));
        $this->assertStringContainsString(get_string('mobile_openonweb', 'local_pg'), $this->html($result));
    }

    /**
     * The links of every form of a page url are read.
     */
    public function test_parse_url(): void {
        global $CFG;
        $base = $CFG->wwwroot;
        $this->assertSame(['id' => 0, 'shortname' => 'about'], mobile::parse_url("$base/local/pg/p.php/about"));
        $this->assertSame(['id' => 0, 'shortname' => 'about-us_2'], mobile::parse_url("$base/local/pg/index.php/about-us_2?x=1"));
        $this->assertSame(['id' => 7, 'shortname' => ''], mobile::parse_url("$base/local/pg/index.php?id=7"));
        $this->assertSame(['id' => 7, 'shortname' => ''], mobile::parse_url("$base/local/pg/p.php?page=7"));
        $this->assertSame(['id' => 0, 'shortname' => 'about'], mobile::parse_url("$base/local/pg/p.php?shortname=about"));
        $this->assertSame(['id' => 0, 'shortname' => 'about'], mobile::parse_url("$base/r.php/local_pg/about"));
        $this->assertSame(['id' => 0, 'shortname' => 'about'], mobile::parse_url("$base/local_pg/about/"));
        // The app gives the links without the address of the site.
        $this->assertSame(['id' => 0, 'shortname' => 'test'], mobile::parse_url('/local/pg/p.php/test'));
        $this->assertSame(['id' => 4, 'shortname' => ''], mobile::parse_url('/local/pg/index.php?id=4'));
        $this->assertSame(['id' => 0, 'shortname' => 'test'], mobile::parse_url('/local_pg/test'));
        $this->assertSame(['id' => 0, 'shortname' => 'test'], mobile::parse_url('/r.php/local_pg/test'));
        // Not a page: the editor and bad input.
        $this->assertSame(['id' => 0, 'shortname' => ''], mobile::parse_url("$base/local/pg/edit.php?id=3"));
        $this->assertSame(['id' => 0, 'shortname' => ''], mobile::parse_url('not a url'));
        $this->assertSame(['id' => 0, 'shortname' => ''], mobile::parse_url(''));
    }

    /**
     * Scripts and styles are dropped and forms are reported.
     */
    public function test_prepare_html(): void {
        [$html, $forms] = mobile::prepare_html('<p>A</p><style>p{}</style><SCRIPT type="x">1</SCRIPT>');
        $this->assertSame('<p dir="auto">A</p>', $html);
        $this->assertFalse($forms);

        [$html, $forms] = mobile::prepare_html("<div>B</div><form>\n<input></form><p>C</p>");
        $this->assertSame('<div>B</div><p dir="auto">C</p>', $html);
        $this->assertTrue($forms);

        // Blocks keep an explicit direction, and others get an automatic one.
        [$html] = mobile::prepare_html('<p dir="rtl">A</p><h2 class="x">B</h2><pre>C</pre>');
        $this->assertSame('<p dir="rtl">A</p><h2 dir="auto" class="x">B</h2><pre>C</pre>', $html);
    }

    /**
     * The link handler script has its strings, and its pattern matches the links of the pages.
     */
    public function test_links_init(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $init = mobile::mobile_init_links();
        $this->assertSame([], $init['templates']);
        $this->assertStringContainsString('const PG_STRINGS = ', $init['javascript']);
        $this->assertStringContainsString('registerHandler(new PgLinkHandler())', $init['javascript']);
        $this->assertStringContainsString(get_string('mobile_linkerror', 'local_pg'), $init['javascript']);
        // A page opened from a link gets a title in the top bar.
        $this->assertStringContainsString('title: PG_STRINGS.pages', $init['javascript']);
        $this->assertStringContainsString(json_encode(get_string('mobile_pages', 'local_pg')), $init['javascript']);
    }

    /**
     * The mobile add-on is declared, and the app gets the same result through the web service it uses.
     */
    public function test_app_web_service(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $page = $this->generator()->create_page(['shortname' => 'viaws', 'content' => '<p>Through the service</p>']);

        $addons = [];
        require($CFG->dirroot . '/local/pg/db/mobile.php');
        $this->assertArrayHasKey('local_pg', $addons);
        $handlers = $addons['local_pg']['handlers'];
        $this->assertSame('CoreMainMenuDelegate', $handlers['pagesmenu']['delegate']);
        $this->assertTrue(method_exists(mobile::class, $handlers['pagesmenu']['method']));
        $this->assertTrue(method_exists(mobile::class, $handlers['pagesmenu']['init']));
        $this->assertTrue(method_exists(mobile::class, $handlers['links']['init']));

        $content = \core_external\external_api::clean_returnvalue(
            \tool_mobile\external::get_content_returns(),
            \tool_mobile\external::get_content('local_pg', 'mobile_page', [['name' => 'pageid', 'value' => $page->id]])
        );
        $this->assertStringContainsString('Through the service', json_encode($content['otherdata']));
        $this->assertNotEmpty($content['templates']);
    }
}
