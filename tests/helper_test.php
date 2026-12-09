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

namespace local_pg;

/**
 * Tests of the access helpers of local_pg.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(helper::class)]
final class helper_test extends \advanced_testcase {
    /**
     * Get the data generator of the plugin.
     * @return \local_pg_generator
     */
    protected function generator(): \local_pg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_pg');
    }

    /**
     * Requests of the bundled VvvebJs scripts are only accepted from the site itself.
     *
     * @param array $server the server vars of the request
     * @param bool $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('same_origin_provider')]
    public function test_is_same_origin_request(array $server, bool $expected): void {
        global $CFG;
        $this->resetAfterTest();
        $CFG->wwwroot = 'https://example.com/moodle';
        $this->assertSame($expected, helper::is_same_origin_request($server));
    }

    /**
     * Requests to check.
     * @return array
     */
    public static function same_origin_provider(): array {
        return [
            'fetch from the site'        => [['HTTP_SEC_FETCH_SITE' => 'same-origin', 'REQUEST_METHOD' => 'POST'], true],
            'typed in the address bar'   => [['HTTP_SEC_FETCH_SITE' => 'none', 'REQUEST_METHOD' => 'GET'], true],
            'post from another site'     => [['HTTP_SEC_FETCH_SITE' => 'cross-site', 'REQUEST_METHOD' => 'POST'], false],
            'post from a sibling domain' => [['HTTP_SEC_FETCH_SITE' => 'same-site', 'REQUEST_METHOD' => 'POST'], false],
            'origin of the site'         => [['HTTP_ORIGIN' => 'https://example.com', 'REQUEST_METHOD' => 'POST'], true],
            'origin of another site'     => [['HTTP_ORIGIN' => 'https://evil.example', 'REQUEST_METHOD' => 'POST'], false],
            'origin with another port'   => [['HTTP_ORIGIN' => 'https://example.com:8443', 'REQUEST_METHOD' => 'POST'], false],
            'no header, get'             => [['REQUEST_METHOD' => 'GET'], true],
            'no header, post'            => [['REQUEST_METHOD' => 'POST'], false],
        ];
    }

    /**
     * Files of a page follow the visibility of the page.
     */
    public function test_can_view_page_file_follows_page_visibility(): void {
        $this->resetAfterTest();
        $public = $this->generator()->create_page(['visible' => helper::PUBLIC]);
        $users = $this->generator()->create_page(['visible' => helper::REQUIRE_AUTH]);
        $draft = $this->generator()->create_page(['visible' => helper::UNPUBLISHED]);
        $area = helper::CONTENT_FILEAREA;

        $publicctx = context\page::instance($public->id);
        $usersctx = context\page::instance($users->id);
        $draftctx = context\page::instance($draft->id);

        // Visitor, not logged in.
        $this->setUser(null);
        $this->assertTrue(helper::can_view_page_file($publicctx, $area, $public->id));
        $this->assertFalse(helper::can_view_page_file($usersctx, $area, $users->id));
        $this->assertFalse(helper::can_view_page_file($draftctx, $area, $draft->id));

        // Guest.
        $this->setGuestUser();
        $this->assertFalse(helper::can_view_page_file($usersctx, $area, $users->id));

        // Authenticated user.
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertTrue(helper::can_view_page_file($usersctx, $area, $users->id));
        $this->assertFalse(helper::can_view_page_file($draftctx, $area, $draft->id));

        // Admin can see unpublished pages.
        $this->setAdminUser();
        $this->assertTrue(helper::can_view_page_file($draftctx, $area, $draft->id));
    }

    /**
     * Files outside a page context, or of a deleted page, are never served.
     */
    public function test_can_view_page_file_wrong_context(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->generator()->create_page();
        $context = context\page::instance($page->id);

        $this->assertFalse(helper::can_view_page_file(\core\context\system::instance(), helper::CONTENT_FILEAREA, 0));

        $DB->delete_records('local_pg_pages', ['id' => $page->id]);
        $this->assertFalse(helper::can_view_page_file($context, helper::CONTENT_FILEAREA, $page->id));
    }

    /**
     * Files of a hidden faq entry are only for the page editors.
     */
    public function test_can_view_page_file_hidden_faq(): void {
        $this->resetAfterTest();
        $page = $this->generator()->create_page(['shortname' => 'testfaq', 'visible' => helper::PUBLIC]);
        $context = context\page::instance($page->id);
        $shown = $this->generator()->create_faq(['visible' => 1]);
        $hidden = $this->generator()->create_faq(['visible' => 0]);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertTrue(helper::can_view_page_file($context, helper::FAQ_A_FILEAREA, $shown->id));
        $this->assertFalse(helper::can_view_page_file($context, helper::FAQ_A_FILEAREA, $hidden->id));
        $this->assertFalse(helper::can_view_page_file($context, helper::FAQ_Q_FILEAREA, $hidden->id + 100));

        $this->setAdminUser();
        $this->assertTrue(helper::can_view_page_file($context, helper::FAQ_Q_FILEAREA, $hidden->id));
    }
}
