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

namespace local_pg\form;

/**
 * Tests of the collector forms shown inside pages.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(collector_builder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(create_collector::class)]
final class collector_builder_test extends \advanced_testcase {
    /** @var \stdClass The page holding the forms. */
    protected \stdClass $page;

    /** @var \core\context The context of the page. */
    protected \core\context $context;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->page = $this->generator()->create_page();
        $this->context = \local_pg\context\page::instance($this->page->id);
    }

    /**
     * Get the data generator of the plugin.
     * @return \local_pg_generator
     */
    protected function generator(): \local_pg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_pg');
    }

    /**
     * Create a collector form with one required text and one optional textarea.
     *
     * @param array $record
     * @return \stdClass
     */
    protected function create_form(array $record = []): \stdClass {
        return $this->generator()->create_collector_form($record + [
            'elementsjson' => json_encode([
                ['element' => 'text', 'name' => 'fullname', 'string' => 'Full name', 'required' => 1, 'sortorder' => 1],
                ['element' => 'textarea', 'name' => 'message', 'string' => 'Message', 'sortorder' => 2],
            ]),
        ]);
    }

    /**
     * Submit a collector form and save it.
     *
     * @param \stdClass $form
     * @param array $data
     * @return int|false
     */
    protected function submit(\stdClass $form, array $data): int|false {
        collector_builder::mock_submit($data + ['formid' => $form->id, 'contextid' => $this->context->id],
            [], 'post', 'local_pg_form_collector_builder_' . $form->id);
        $builder = new collector_builder(null, ['id' => $form->id, 'contextid' => $this->context->id]);
        return $builder->save_submission();
    }

    public function test_element_names(): void {
        $this->assertTrue(collector_builder::is_valid_element_name('phone2'));
        $this->assertTrue(collector_builder::is_valid_element_name('first-name_x'));
        $this->assertFalse(collector_builder::is_valid_element_name(''));
        $this->assertFalse(collector_builder::is_valid_element_name('2phone'));
        $this->assertFalse(collector_builder::is_valid_element_name('Phone'));
        $this->assertFalse(collector_builder::is_valid_element_name('a b'));
        foreach (collector_builder::RESERVED_NAMES as $name) {
            $this->assertFalse(collector_builder::is_valid_element_name($name), $name);
        }
    }

    public function test_contact_values(): void {
        $this->assertTrue(collector_builder::is_valid_contact('someone@example.com'));
        $this->assertTrue(collector_builder::is_valid_contact('+20 100 123 4567'));
        $this->assertTrue(collector_builder::is_valid_contact('(02) 2345-6789'));
        $this->assertFalse(collector_builder::is_valid_contact('call me'));
        $this->assertFalse(collector_builder::is_valid_contact('123'));
        $this->assertFalse(collector_builder::is_valid_contact('<b>x</b>@example'));
    }

    public function test_user_comes_from_the_session(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $form = $this->create_form();

        // A posted userid must not change who the answer belongs to.
        $id = $this->submit($form, ['fullname' => 'Sam', 'message' => 'Hi', 'userid' => $other->id]);

        $this->assertNotEmpty($id);
        $record = $DB->get_record('local_pg_collector_data', ['id' => $id], '*', MUST_EXIST);
        $this->assertEquals($user->id, $record->userid);
        $this->assertEquals($this->context->id, $record->contextid);
        $this->assertNull($record->contact);
        $this->assertSame(['fullname' => 'Sam', 'message' => 'Hi'], json_decode($record->collected_data, true));
    }

    public function test_anonymous_form_keeps_no_user(): void {
        global $DB;
        $this->setUser($this->getDataGenerator()->create_user());
        $form = $this->create_form(['anonymous' => 1]);

        $id = $this->submit($form, ['fullname' => 'Sam']);

        $this->assertEquals(0, $DB->get_field('local_pg_collector_data', 'userid', ['id' => $id]));
    }

    public function test_visitor_must_give_valid_contact(): void {
        global $DB;
        $this->setGuestUser();
        $form = $this->create_form();

        $this->assertFalse($this->submit($form, ['fullname' => 'Sam', 'contact' => 'not a contact']));
        $this->assertFalse($this->submit($form, ['fullname' => 'Sam']));
        $this->assertSame(0, $DB->count_records('local_pg_collector_data'));

        $id = $this->submit($form, ['fullname' => 'Sam', 'contact' => ' sam@example.com ']);
        $record = $DB->get_record('local_pg_collector_data', ['id' => $id], '*', MUST_EXIST);
        $this->assertEquals(0, $record->userid);
        $this->assertSame('sam@example.com', $record->contact);
    }

    public function test_required_field(): void {
        global $DB;
        $this->setAdminUser();
        $form = $this->create_form();

        $this->assertFalse($this->submit($form, ['message' => 'No name']));
        $this->assertSame(0, $DB->count_records('local_pg_collector_data'));
    }

    public function test_honeypot_drops_the_answer(): void {
        global $DB;
        $this->setAdminUser();
        $form = $this->create_form();

        $result = $this->submit($form, ['fullname' => 'Bot', collector_builder::HONEYPOT => 'http://spam.example']);

        $this->assertSame(0, $result);
        $this->assertSame(0, $DB->count_records('local_pg_collector_data'));
    }

    public function test_only_the_submitted_form_saves(): void {
        global $DB;
        $this->setAdminUser();
        $first = $this->create_form();
        $second = $this->create_form();

        collector_builder::mock_submit(['formid' => $first->id, 'fullname' => 'Sam'],
            [], 'post', 'local_pg_form_collector_builder_' . $first->id);
        $other = new collector_builder(null, ['id' => $second->id, 'contextid' => $this->context->id]);
        $this->assertFalse($other->save_submission());

        $builder = new collector_builder(null, ['id' => $first->id, 'contextid' => $this->context->id]);
        $this->assertNotFalse($builder->save_submission());
        $this->assertEquals([$first->id], $DB->get_fieldset('local_pg_collector_data', 'formid', []));
    }

    public function test_reserved_names_in_saved_forms_are_skipped(): void {
        global $DB;
        $this->setAdminUser();
        $form = $this->generator()->create_collector_form(['elementsjson' => json_encode([
            ['element' => 'text', 'name' => 'userid', 'string' => 'User'],
            ['element' => 'text', 'name' => 'city', 'string' => 'City'],
        ])]);

        $id = $this->submit($form, ['city' => 'Cairo']);
        $this->assertDebuggingCalled();

        $data = json_decode($DB->get_field('local_pg_collector_data', 'collected_data', ['id' => $id]), true);
        $this->assertSame(['city' => 'Cairo'], $data);
    }

    public function test_create_collector_validation(): void {
        $this->setAdminUser();
        $existing = $this->create_form();
        $mform = new create_collector();

        $base = [
            'id' => 0,
            'name' => 'newform',
            'label' => 'New',
            'elementsjson' => json_encode([['element' => 'text', 'name' => 'phone2', 'string' => 'Phone']]),
        ];
        $this->assertSame([], $mform->validation($base, []));

        $errors = $mform->validation(['name' => $existing->name] + $base, []);
        $this->assertArrayHasKey('name', $errors);

        // Editing a form keeps its own name.
        $errors = $mform->validation(['id' => $existing->id, 'name' => $existing->name] + $base, []);
        $this->assertArrayNotHasKey('name', $errors);

        $reserved = json_encode([['element' => 'text', 'name' => 'contact', 'string' => 'Contact']]);
        $errors = $mform->validation(['elementsjson' => $reserved] + $base, []);
        $this->assertArrayHasKey('newelementtype', $errors);
    }
}
