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

use core_external\external_api;

/**
 * Tests of the page templates.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(templates::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(files::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(external\save_template::class)]
final class templates_test extends \advanced_testcase {
    /**
     * The generator of local_pg.
     * @return \local_pg_generator
     */
    protected function generator(): \local_pg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_pg');
    }

    /**
     * Store a file in the content area of a page.
     * @param int $pageid
     * @param string $filename
     * @param string $content
     * @return string the url of the file
     */
    protected function page_file(int $pageid, string $filename, string $content = 'image'): string {
        $context = context\page::instance($pageid);
        $file = get_file_storage()->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'local_pg',
            'filearea'  => helper::CONTENT_FILEAREA,
            'itemid'    => $pageid,
            'filepath'  => '/',
            'filename'  => $filename,
        ], $content);
        return editor\content::file_url($file);
    }

    /**
     * A template of the same type and name is replaced, other types are separate.
     */
    public function test_save_replaces_same_name(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $first = templates::save('Banner', templates::SECTION, '<section><h2>One</h2></section>');
        $second = templates::save('Banner', templates::SECTION, '<section><h2>Two</h2></section>');
        $block = templates::save('Banner', templates::BLOCK, '<div>Block</div>');

        $this->assertEquals($first->id, $second->id);
        $this->assertNotEquals($first->id, $block->id);
        $this->assertSame('<section><h2>Two</h2></section>', $DB->get_field('local_pg_templates', 'content', ['id' => $first->id]));
        $this->assertCount(2, templates::get_saved());
        $this->assertCount(1, templates::get_saved(templates::BLOCK));
    }

    /**
     * Invalid names and types are refused.
     */
    public function test_save_validation(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        try {
            templates::save('  ', templates::SECTION, '<p>x</p>');
            $this->fail('An empty name must be refused');
        } catch (\moodle_exception $e) {
            $this->assertSame('templatenamerequired', $e->errorcode);
        }
        try {
            templates::save('Name', 'script', '<p>x</p>');
            $this->fail('An unknown type must be refused');
        } catch (\moodle_exception $e) {
            $this->assertSame('invalidtemplatetype', $e->errorcode);
        }
        $this->expectExceptionMessage(get_string('templateempty', 'local_pg'));
        templates::save('Name', templates::SECTION, '   ');
    }

    /**
     * The files of the page a template is saved from are copied to the template.
     */
    public function test_save_copies_page_files(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->generator()->create_page();
        $url = $this->page_file($page->id, 'team photo.png');

        $record = templates::save('Team', templates::SECTION, '<section><img src="' . $url . '" alt=""></section>');

        $this->assertStringContainsString('src="@@PLUGINFILE@@/team%20photo.png"', $record->content);
        $fs = get_file_storage();
        $systemid = \context_system::instance()->id;
        $this->assertTrue($fs->file_exists($systemid, 'local_pg', templates::FILEAREA, $record->id, '/', 'team photo.png'));
        $this->assertStringContainsString('/local_pg/template/' . $record->id . '/team%20photo.png', templates::get_html($record));

        // Saving it again without the image drops the file, deleting the template drops the rest.
        $url2 = $this->page_file($page->id, 'logo.png', 'logo');
        $record = templates::save('Team', templates::SECTION, '<section><img src="' . $url2 . '" alt=""></section>');
        $this->assertFalse($fs->file_exists($systemid, 'local_pg', templates::FILEAREA, $record->id, '/', 'team photo.png'));
        $this->assertTrue($fs->file_exists($systemid, 'local_pg', templates::FILEAREA, $record->id, '/', 'logo.png'));

        templates::delete($record->id);
        $this->assertEmpty($fs->get_area_files($systemid, 'local_pg', templates::FILEAREA, $record->id, 'id', false));
        $this->assertEmpty(templates::get_saved());
    }

    /**
     * A page saved with a template keeps its own copy of the template files.
     */
    public function test_page_copies_template_files(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $source = $this->generator()->create_page();
        $url = $this->page_file($source->id, 'hero.jpg');
        $record = templates::save('Hero', templates::SECTION, '<section><img src="' . $url . '" alt=""></section>');

        $target = $this->generator()->create_page();
        $editor = new editor\content($target->id);
        $editor->save('<p>Intro</p>' . templates::get_html($record));

        $content = $DB->get_field('local_pg_pages', 'content', ['id' => $target->id]);
        $this->assertStringContainsString('src="@@PLUGINFILE@@/hero.jpg"', $content);
        $context = context\page::instance($target->id);
        $this->assertTrue(get_file_storage()->file_exists($context->id, 'local_pg', helper::CONTENT_FILEAREA,
            $target->id, '/', 'hero.jpg'));

        // The page still works when the template is gone.
        templates::delete($record->id);
        $this->assertStringContainsString('/local_pg/pagecontent/' . $target->id . '/hero.jpg', $editor->get_editable_html());
    }

    /**
     * Files of pages the user cannot see are not copied.
     */
    public function test_import_skips_hidden_files(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $hidden = $this->generator()->create_page(['visible' => helper::UNPUBLISHED]);
        $url = $this->page_file($hidden->id, 'secret.png');
        $target = $this->generator()->create_page();
        $targetcontext = context\page::instance($target->id);

        $this->setUser($this->getDataGenerator()->create_user());
        $html = files::import('<img src="' . $url . '">', $targetcontext->id, helper::CONTENT_FILEAREA, $target->id);

        $this->assertSame('<img src="' . $url . '">', $html);
        $this->assertFalse(get_file_storage()->file_exists($targetcontext->id, 'local_pg', helper::CONTENT_FILEAREA,
            $target->id, '/', 'secret.png'));
    }

    /**
     * Built-in templates are read from the samples folder with their strings.
     */
    public function test_builtin(): void {
        $this->resetAfterTest();

        $builtin = templates::get_builtin();
        $keys = array_column($builtin, 'key');
        $this->assertContains('section_hero', $keys);
        $this->assertContains('page_landing', $keys);
        foreach ($builtin as $template) {
            $this->assertStringNotContainsString('[[str:', $template['html']);
        }
        $hero = $builtin[array_search('section_hero', $keys)];
        $this->assertSame(get_string('builtin_hero', 'local_pg'), $hero['name']);
        $this->assertStringContainsString(get_string('builtin_herotitle', 'local_pg'), $hero['html']);

        $this->assertCount(0, array_filter(templates::get_builtin(templates::PAGE), fn($t) => $t['type'] !== templates::PAGE));
        $landing = templates::resolve('builtin:page_landing');
        $this->assertStringContainsString('data-local-pg-block="courses"', $landing['html']);
        $this->assertNull(templates::resolve('builtin:nothing'));
        $this->assertNull(templates::resolve('../config'));
    }

    /**
     * Every string token of every built-in template has a language string, and every template a name.
     */
    public function test_builtin_strings_exist(): void {
        global $CFG;
        $this->resetAfterTest();

        $strings = get_string_manager();
        $files = glob($CFG->dirroot . '/local/pg/samples/*.html');
        $this->assertGreaterThanOrEqual(10, count($files));
        foreach ($files as $file) {
            preg_match_all('~\[\[str:([a-z0-9_]+)\]\]~', file_get_contents($file), $matches);
            foreach ($matches[1] as $identifier) {
                $this->assertTrue($strings->string_exists('builtin_' . $identifier, 'local_pg'),
                    basename($file) . ' uses a missing string ' . $identifier);
            }
            $key = preg_replace('~^[a-z]+_~', '', basename($file, '.html'));
            $this->assertTrue($strings->string_exists('builtin_' . $key, 'local_pg'), basename($file) . ' has no name');
        }
    }

    /**
     * The preview of a page that does not exist yet needs no page id or context.
     */
    public function test_preview_of_new_page(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $preview = new \local_pg\preview([
            'shortname' => 'draft', 'header' => 'My <b>draft</b>', 'content' => '<p>Hello</p>',
            'contentformat' => FORMAT_HTML, 'css' => '', 'js' => '', 'layout' => 'standard',
        ]);
        $this->assertStringContainsString('My', $preview->get_title());
        $this->assertStringContainsString('<p>Hello</p>', $preview->get_formatted_content());
    }

    /**
     * Page options list the built-in and saved page templates, the editor gets all.
     */
    public function test_options_and_export(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = templates::save('My page', templates::PAGE, '<section><p>Mine</p></section>', '.x{color:red}');
        templates::save('My block', templates::BLOCK, '<div>Block</div>');

        $options = templates::get_page_options();
        $this->assertArrayHasKey('builtin:page_about', $options);
        $this->assertSame('My page', $options[(string)$page->id]);
        $this->assertCount(count(templates::get_builtin(templates::PAGE)) + 1, $options);

        $resolved = templates::resolve((string)$page->id);
        $this->assertSame('<section><p>Mine</p></section>', $resolved['html']);
        $this->assertSame('.x{color:red}', $resolved['css']);

        $ids = array_column(templates::export_for_editor(), 'id');
        $this->assertContains('saved_' . $page->id, $ids);
        $this->assertContains('builtin_section_hero', $ids);
    }

    /**
     * Rename refuses a name used by another template of the same type.
     */
    public function test_rename(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $one = templates::save('One', templates::SECTION, '<p>1</p>');
        templates::save('Two', templates::SECTION, '<p>2</p>');

        templates::rename($one->id, 'First');
        $this->assertSame('First', templates::get($one->id)->name);

        $this->expectException(\moodle_exception::class);
        templates::rename($one->id, 'Two');
    }

    /**
     * Only template managers can save from the editor.
     */
    public function test_save_template_service(): void {
        $this->resetAfterTest();

        $this->setAdminUser();
        $result = external_api::clean_returnvalue(
            external\save_template::execute_returns(),
            external\save_template::execute('Quote', 'block', '<blockquote>Learn</blockquote>')
        );
        $this->assertSame('block', $result['type']);
        $this->assertSame('Quote', $result['name']);
        $this->assertFalse($result['builtin']);

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertFalse(templates::can_use());
        $this->expectException(\required_capability_exception::class);
        external\save_template::execute('Quote', 'block', '<blockquote>Again</blockquote>');
    }
}
