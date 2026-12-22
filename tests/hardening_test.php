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

use local_pg\form\collector_builder;

/**
 * Tests of the limits of the collector forms, the deletion of pages, the css of pages and the access of the router.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(helper::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(collector_builder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(serve::class)]
final class hardening_test extends \advanced_testcase {
    /**
     * The data generator of the plugin.
     * @return \local_pg_generator
     */
    protected function generator(): \local_pg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_pg');
    }

    /**
     * Create a page with a form with one text and one textarea.
     *
     * @return array{\stdClass, \stdClass, \core\context} page, form and context of the page
     */
    protected function page_with_form(): array {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $page = $this->generator()->create_page();
        $form = $this->generator()->create_collector_form([
            'elementsjson' => json_encode([
                ['element' => 'text', 'name' => 'fullname', 'string' => 'Full name', 'sortorder' => 1],
                ['element' => 'textarea', 'name' => 'message', 'string' => 'Message', 'sortorder' => 2],
            ]),
        ]);
        return [$page, $form, \local_pg\context\page::instance($page->id)];
    }

    /**
     * Submit the form.
     *
     * @param \stdClass $form
     * @param \core\context $context
     * @param array $data
     * @return int|false
     */
    protected function submit(\stdClass $form, \core\context $context, array $data): int|false {
        collector_builder::mock_submit($data + ['formid' => $form->id, 'contextid' => $context->id],
            [], 'post', 'local_pg_form_collector_builder_' . $form->id);
        return (new collector_builder(null, ['id' => $form->id, 'contextid' => $context->id]))->save_submission();
    }

    /**
     * A text that is too long is refused, one of the right size is kept.
     */
    public function test_long_answers_are_refused(): void {
        global $DB;
        [, $form, $context] = $this->page_with_form();

        $this->assertFalse($this->submit($form, $context, ['fullname' => str_repeat('a', collector_builder::MAX_TEXT + 1)]));
        $this->assertFalse($this->submit($form, $context, ['message' => str_repeat('a', collector_builder::MAX_TEXTAREA + 1)]));
        $this->assertSame(0, $DB->count_records('local_pg_collector_data'));

        $this->assertNotFalse($this->submit($form, $context, ['fullname' => str_repeat('a', collector_builder::MAX_TEXT)]));
        $this->assertSame(1, $DB->count_records('local_pg_collector_data'));
    }

    /**
     * One visitor cannot fill the table: the sixth answer in ten minutes is refused, and the event is triggered.
     */
    public function test_one_visitor_is_limited_and_the_event_is_triggered(): void {
        global $DB;
        [, $form, $context] = $this->page_with_form();
        $sink = $this->redirectEvents();

        for ($i = 0; $i < collector_builder::MAX_PER_SESSION; $i++) {
            $this->assertNotFalse($this->submit($form, $context, ['fullname' => "Visitor $i"]));
        }
        $events = array_filter($sink->get_events(), static fn($e) => $e instanceof event\response_submitted);
        $this->assertCount(collector_builder::MAX_PER_SESSION, $events);

        $this->assertFalse($this->submit($form, $context, ['fullname' => 'One more']));
        $this->assertSame(collector_builder::MAX_PER_SESSION, $DB->count_records('local_pg_collector_data'));
        $this->assertDebuggingNotCalled();
    }

    /**
     * Deleting a page deletes the responses to its forms and moves the pages below it up.
     */
    public function test_delete_page_removes_the_responses(): void {
        global $DB;
        [$page, $form, $context] = $this->page_with_form();
        $child = $this->generator()->create_page(['parent' => $page->id]);
        $other = $this->generator()->create_page();
        $othercontext = \local_pg\context\page::instance($other->id);
        $this->setAdminUser();

        $this->assertNotFalse($this->submit($form, $context, ['fullname' => 'Kept for the page']));
        $DB->insert_record('local_pg_collector_data', (object)[
            'userid' => 0, 'contact' => null, 'formid' => $form->id, 'contextid' => $othercontext->id,
            'collected_data' => '{}', 'responded' => 0, 'timecreated' => time(),
        ]);

        $sink = $this->redirectEvents();
        helper::delete_page($page);

        $this->assertFalse($DB->record_exists('local_pg_pages', ['id' => $page->id]));
        $this->assertSame(0, $DB->count_records('local_pg_collector_data', ['contextid' => $context->id]));
        $this->assertSame(1, $DB->count_records('local_pg_collector_data', ['contextid' => $othercontext->id]));
        $this->assertEquals(0, $DB->get_field('local_pg_pages', 'parent', ['id' => $child->id]));
        $events = array_filter($sink->get_events(), static fn($e) => $e instanceof event\page_deleted);
        $this->assertCount(1, $events);
    }

    /**
     * The css of a page cannot leave its rule, and is kept when the minifier gives up.
     */
    public function test_css_of_the_page(): void {
        $this->resetAfterTest();
        $good = $this->generator()->create_page(['css' => "p { color: red; }\n  a { color: blue; }"]);
        $css = serve::make($good->id)->get_minified_css();
        $this->assertStringStartsWith('.local-pg-' . $good->shortname . '{', $css);
        $this->assertStringContainsString('color:red', $css);

        $bad = $this->generator()->create_page(['css' => 'p { color: red; } } body { display: none; } .x {']);
        $this->assertSame('', serve::make($bad->id)->get_minified_css());
    }

    /**
     * The router shows the same access rules as index.php: a page for members is not shown to a visitor.
     */
    public function test_access_of_a_page_for_members(): void {
        $this->resetAfterTest();
        $page = $this->generator()->create_page(['visible' => helper::REQUIRE_AUTH]);
        $serve = serve::make(null, true, $page->shortname);
        $this->assertTrue($serve->page_exists());

        $this->setUser(0);
        $this->expectException(\required_capability_exception::class);
        $serve->check_access();
    }

    /**
     * A page that does not exist is not found by the router, with no hint about hidden ones.
     */
    public function test_unknown_page_is_not_found(): void {
        $this->resetAfterTest();
        // The command line has no web server, and the request url fallback of serve asks for it.
        $_SERVER['SERVER_SOFTWARE'] ??= 'phpunit';
        $this->setUser(0);
        $this->expectException(\core\exception\not_found_exception::class);
        (new route\controller\serve())->serve_page(new \GuzzleHttp\Psr7\Response(), 'no_such_page');
    }

    /**
     * Responses older than the retention are deleted, newer ones and "keep for ever" are left.
     */
    public function test_old_responses_are_purged(): void {
        global $DB;
        $this->resetAfterTest();
        $context = \local_pg\context\page::instance($this->generator()->create_page()->id);
        foreach ([40, 5] as $days) {
            $DB->insert_record("local_pg_collector_data", (object)[
                "contextid" => $context->id, "formid" => 1, "userid" => 0, "collected_data" => "{}",
                "responded" => 0, "timecreated" => time() - $days * DAYSECS,
            ]);
        }
        $this->assertSame(0, \local_pg\task\purge_responses::purge(0));
        $this->assertSame(1, \local_pg\task\purge_responses::purge(30));
        $this->assertSame(1, $DB->count_records("local_pg_collector_data", ["contextid" => $context->id]));
    }
}
