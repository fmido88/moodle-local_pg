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

namespace local_pg\editor;

use local_pg\helper;

/**
 * Tests of the content storage of the visual editor.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(content::class)]
final class content_test extends \advanced_testcase {
    /**
     * Get the data generator of the plugin.
     * @return \local_pg_generator
     */
    protected function generator(): \local_pg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_pg');
    }

    /**
     * Store a file in a page file area.
     * @param content $editor
     * @param string $name
     * @return \stored_file
     */
    protected function add_file(content $editor, string $name = 'photo.png'): \stored_file {
        global $CFG;
        $path = make_request_directory() . '/upload';
        copy($CFG->dirroot . '/lib/tests/fixtures/gd-logo.png', $path);
        return $editor->store_file($path, $name);
    }

    /**
     * The editor gets the stored HTML with usable file urls, and saving turns them back.
     */
    public function test_file_urls_round_trip(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->generator()->create_page(['content' => '<p>Hello {{sitename}}</p>']);
        $editor = new content($page->id);

        $file = $this->add_file($editor);
        $url = content::file_url($file);
        $this->assertStringContainsString('/local_pg/' . helper::CONTENT_FILEAREA . '/' . $page->id . '/photo.png', $url);

        $editor->save('<p>Hello {{sitename}}</p><img src="' . $url . '" alt="">');
        $record = $DB->get_record('local_pg_pages', ['id' => $page->id]);
        $this->assertSame('<p>Hello {{sitename}}</p><img src="@@PLUGINFILE@@/photo.png" alt="">', $record->content);
        $this->assertEquals(FORMAT_HTML, $record->contentformat);

        // Placeholders are kept as typed, the image is usable again.
        $html = (new content($page->id))->get_editable_html();
        $this->assertStringContainsString('{{sitename}}', $html);
        $this->assertStringContainsString($url, $html);
    }

    /**
     * Saving a language variant keeps the main content and creates the language record.
     */
    public function test_save_language_variant(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->generator()->create_page(['content' => '<p>English</p>']);

        $editor = new content($page->id, 'ar');
        // A new variant starts from the main content.
        $this->assertSame('<p>English</p>', $editor->get_editable_html());

        $file = $this->add_file($editor, 'arabic.png');
        $this->assertSame(helper::CUSTOMLANG_FILEAREA, $file->get_filearea());
        $editor->save('<p dir="rtl">عربي</p><img src="' . content::file_url($file) . '">');

        $lang = $DB->get_record('local_pg_langs', ['pageid' => $page->id, 'lang' => 'ar'], '*', MUST_EXIST);
        $this->assertEquals($lang->id, $file->get_itemid());
        $this->assertSame('<p dir="rtl">عربي</p><img src="@@PLUGINFILE@@/arabic.png">', $lang->content);
        $this->assertSame('<p>English</p>', $DB->get_field('local_pg_pages', 'content', ['id' => $page->id]));
        $this->assertStringContainsString('عربي', (new content($page->id, 'ar'))->get_editable_html());
    }

    /**
     * Saving drops the cached page so visitors get the new content.
     */
    public function test_save_purges_cache(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->generator()->create_page();
        $cache = \cache::make('local_pg', 'pages');
        $cache->set($page->shortname, 'cached');

        (new content($page->id))->save('<p>New</p>');
        $this->assertFalse($cache->get($page->shortname));
    }

    /**
     * Only web files are accepted, and names do not overwrite each other.
     */
    public function test_store_file(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->generator()->create_page();
        $editor = new content($page->id);

        $first = $this->add_file($editor, 'same.png');
        $second = $this->add_file($editor, 'same.png');
        $this->assertNotSame($first->get_filename(), $second->get_filename());
        $this->assertEqualsCanonicalizing(
            ['/' . $first->get_filename(), '/' . rawurlencode($second->get_filename())],
            array_column($editor->list_files(), 'path')
        );

        $this->expectException(\moodle_exception::class);
        $this->add_file($editor, 'script.php');
    }

    /**
     * A language variant started from the main content gets its own copies of the images.
     */
    public function test_language_variant_copies_main_files(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->generator()->create_page();
        $main = new content($page->id);
        $file = $this->add_file($main, 'photo.png');
        $main->save('<p><img src="@@PLUGINFILE@@/photo.png" alt=""></p>');

        // The variant opens with the main content and its urls.
        $variant = new content($page->id, 'en');
        $html = $variant->get_editable_html();
        $this->assertStringContainsString('/pagecontent/' . $page->id . '/photo.png', $html);
        $variant->save($html);

        $record = $DB->get_record('local_pg_langs', ['pageid' => $page->id, 'lang' => 'en']);
        $this->assertSame('<p><img src="@@PLUGINFILE@@/photo.png" alt=""></p>', $record->content);
        $copy = get_file_storage()->get_file($file->get_contextid(), 'local_pg', helper::CUSTOMLANG_FILEAREA,
            $record->id, '/', 'photo.png');
        $this->assertNotFalse($copy);
        $this->assertSame($file->get_contenthash(), $copy->get_contenthash());
    }

    /**
     * The title, description and keywords belong to the variant, the share image to the page.
     */
    public function test_meta(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->generator()->create_page(['header' => 'About']);
        $main = new content($page->id);
        $this->add_file($main, 'share.png');
        $imageurl = $main->get_files_baseurl() . '/share.png';

        $main->save_meta([
            'title'       => ' About   us ',
            'description' => "Learn\nabout us",
            'keywords'    => 'school, learning ,, school',
            'image'       => $imageurl,
        ]);
        $record = $DB->get_record('local_pg_pages', ['id' => $page->id]);
        $this->assertSame('About us', $record->header);
        $this->assertSame('Learn about us', $record->metadescription);
        $this->assertSame('school, learning', $record->metakeywords);
        $this->assertSame('@@PLUGINFILE@@/share.png', $record->metaimage);
        $this->assertSame($imageurl, (new content($page->id))->get_meta()['image']);

        // An Arabic variant has its own texts, the image of the page and an empty title falls back.
        $variant = new content($page->id, 'en');
        $variant->save_meta(['title' => '', 'description' => 'وصف الصفحة', 'keywords' => 'مدرسة، تعليم']);
        $meta = (new content($page->id, 'en'))->get_meta();
        $this->assertSame('About us', $meta['title']);
        $this->assertSame('وصف الصفحة', $meta['description']);
        $this->assertSame('مدرسة, تعليم', $meta['keywords']);
        $this->assertSame($imageurl, $meta['image']);
        $this->assertSame('Learn about us', $DB->get_field('local_pg_pages', 'metadescription', ['id' => $page->id]));

        // Clearing a text removes it.
        $main->save_meta(['description' => '', 'image' => '']);
        $record = $DB->get_record('local_pg_pages', ['id' => $page->id]);
        $this->assertNull($record->metadescription);
        $this->assertNull($record->metaimage);
    }

    /**
     * The share image is a file of the page or a web address.
     */
    public function test_meta_invalid_image(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->generator()->create_page();

        (new content($page->id))->save_meta(['image' => 'https://cdn.example.com/share.jpg']);
        $this->assertSame('https://cdn.example.com/share.jpg', (new content($page->id))->get_meta()['image']);

        $this->expectException(\moodle_exception::class);
        (new content($page->id))->save_meta(['image' => 'javascript:alert(1)']);
    }
}
