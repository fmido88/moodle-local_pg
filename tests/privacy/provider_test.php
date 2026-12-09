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

namespace local_pg\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_pg\context\page;

/**
 * Tests of the privacy provider of local_pg: the collector responses.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass first user */
    protected \stdClass $user1;
    /** @var \stdClass second user */
    protected \stdClass $user2;
    /** @var \core\context context of the first page */
    protected \core\context $context1;
    /** @var \core\context context of the second page */
    protected \core\context $context2;

    /**
     * Two users answered a form on two pages, and a visitor answered once.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        /** @var \local_pg_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('local_pg');
        $this->user1 = $this->getDataGenerator()->create_user();
        $this->user2 = $this->getDataGenerator()->create_user();
        $this->context1 = page::instance($generator->create_page()->id);
        $this->context2 = page::instance($generator->create_page()->id);
        $form = $generator->create_collector_form(['label' => 'Contact us']);

        $answer = fn ($userid, $context, $data) => $generator->create_collector_response([
            'formid' => $form->id, 'contextid' => $context->id, 'userid' => $userid, 'collected_data' => $data,
        ]);
        $answer($this->user1->id, $this->context1, ['message' => 'Hello from user 1']);
        $answer($this->user1->id, $this->context2, ['message' => 'Second page']);
        $answer($this->user2->id, $this->context1, ['message' => 'Hello from user 2']);
        $answer(0, $this->context1, ['message' => 'From a visitor']);
    }

    /**
     * The contexts of a user are the ones where they answered.
     */
    public function test_get_contexts_for_userid(): void {
        $contexts = provider::get_contexts_for_userid($this->user1->id)->get_contextids();
        sort($contexts);
        $expected = [$this->context1->id, $this->context2->id];
        sort($expected);
        $this->assertSame(array_map('intval', $expected), array_map('intval', $contexts));
        $this->assertSame([(int)$this->context1->id],
            array_map('intval', provider::get_contexts_for_userid($this->user2->id)->get_contextids()));
    }

    /**
     * The users of a context are the logged in users who answered there.
     */
    public function test_get_users_in_context(): void {
        $userlist = new userlist($this->context1, 'local_pg');
        provider::get_users_in_context($userlist);
        $userids = $userlist->get_userids();
        sort($userids);
        $this->assertEquals([$this->user1->id, $this->user2->id], $userids);
    }

    /**
     * The export holds the answers of the user only.
     */
    public function test_export_user_data(): void {
        $this->export_context_data_for_user($this->user1->id, $this->context1, 'local_pg');
        $writer = writer::with_context($this->context1);
        $this->assertTrue($writer->has_any_data());
        $data = $writer->get_data([get_string('pluginname', 'local_pg'), get_string('privacy:path:responses', 'local_pg')]);
        $this->assertCount(1, $data->responses);
        $this->assertSame('Hello from user 1', $data->responses[0]->data['message']);
        $this->assertSame('Contact us', $data->responses[0]->form);
    }

    /**
     * Deleting a user removes their answers in the approved contexts only.
     */
    public function test_delete_data_for_user(): void {
        global $DB;
        $contextlist = new approved_contextlist($this->user1, 'local_pg', [$this->context1->id]);
        provider::delete_data_for_user($contextlist);

        $this->assertFalse($DB->record_exists('local_pg_collector_data',
            ['userid' => $this->user1->id, 'contextid' => $this->context1->id]));
        $this->assertTrue($DB->record_exists('local_pg_collector_data',
            ['userid' => $this->user1->id, 'contextid' => $this->context2->id]));
        $this->assertTrue($DB->record_exists('local_pg_collector_data', ['userid' => $this->user2->id]));
    }

    /**
     * Deleting several users of a context keeps the others.
     */
    public function test_delete_data_for_users(): void {
        global $DB;
        provider::delete_data_for_users(new approved_userlist($this->context1, 'local_pg', [$this->user2->id]));
        $this->assertFalse($DB->record_exists('local_pg_collector_data', ['userid' => $this->user2->id]));
        $this->assertEquals(2, $DB->count_records('local_pg_collector_data', ['contextid' => $this->context1->id]));
    }

    /**
     * Deleting a whole context removes every answer there.
     */
    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;
        provider::delete_data_for_all_users_in_context($this->context1);
        $this->assertEquals(0, $DB->count_records('local_pg_collector_data', ['contextid' => $this->context1->id]));
        $this->assertEquals(1, $DB->count_records('local_pg_collector_data', ['contextid' => $this->context2->id]));
    }
}
