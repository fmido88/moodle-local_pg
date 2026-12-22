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

/**
 * Tests of the meta data of pages given to theme_seo.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(serve::class)]
final class serve_meta_test extends \advanced_testcase {
    /**
     * Get the data generator of the plugin.
     * @return \local_pg_generator
     */
    protected function generator(): \local_pg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_pg');
    }

    /**
     * The meta data of the page, replaced by the ones of the current language.
     */
    public function test_get_meta(): void {
        global $DB;
        $this->resetAfterTest();
        $page = $this->generator()->create_page([
            'metadescription' => 'Main description',
            'metakeywords'    => 'school, learning',
            'metaimage'       => '@@PLUGINFILE@@/share.png',
        ]);

        $meta = serve::make($page->id)->get_meta();
        $this->assertSame('Main description', $meta['description']);
        $this->assertSame(['school', 'learning'], $meta['keywords']);
        $this->assertStringEndsWith('/local_pg/pagecontent/' . $page->id . '/share.png', $meta['image']);
        $this->assertStringStartsWith('http', $meta['image']);

        // The translation of the current language replaces only the texts it has.
        $DB->insert_record('local_pg_langs', (object)[
            'pageid' => $page->id, 'lang' => 'en', 'metakeywords' => 'teaching',
            'timecreated' => time(), 'timemodified' => time(),
        ]);
        $meta = (new serve($page->id))->get_meta();
        $this->assertSame('Main description', $meta['description']);
        $this->assertSame(['teaching'], $meta['keywords']);
    }

    /**
     * A page without meta data has empty ones.
     */
    public function test_get_meta_empty(): void {
        $this->resetAfterTest();
        // The command line has no web server, and the request url fallback of serve asks for it.
        $_SERVER['SERVER_SOFTWARE'] ??= 'phpunit';
        $page = $this->generator()->create_page();
        $this->assertSame(['description' => '', 'keywords' => [], 'image' => null], (new serve($page->id))->get_meta());
        $this->assertSame(['description' => '', 'keywords' => [], 'image' => null],
            serve::make(null, false, 'nosuchpage')->get_meta());
    }

    /**
     * Keywords are split on commas, Arabic commas and lines.
     */
    public function test_split_keywords(): void {
        $this->assertSame(['a b', 'c', 'د', 'e'], helper::split_keywords(" a  b, c،د\ne ,, c"));
        $this->assertSame([], helper::split_keywords(' , '));
    }
}
