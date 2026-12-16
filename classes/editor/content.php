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

use context;
use local_pg\context\page as page_context;
use local_pg\helper;
use stdClass;
use stored_file;

/**
 * Reads and writes page contents for the visual editor.
 *
 * The editor works on the raw stored HTML (no filters, no mustache rendering),
 * with @@PLUGINFILE@@ links turned into real urls so images show in the canvas,
 * and turned back when saving.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content {
    /** @var int The page id. */
    protected int $pageid;

    /** @var string The language of the variant being edited, empty for the main content. */
    protected string $lang;

    /** @var stdClass The page record. */
    protected stdClass $page;

    /** @var page_context The page context. */
    protected page_context $context;

    /**
     * Constructor.
     * @param int $pageid
     * @param string $lang the language variant, empty for the main content
     */
    public function __construct(int $pageid, string $lang = '') {
        global $DB;
        $this->page = $DB->get_record('local_pg_pages', ['id' => $pageid], '*', MUST_EXIST);
        $this->pageid = $pageid;
        $this->lang = $lang;
        $this->context = page_context::instance($pageid);
    }

    /**
     * The page context.
     * @return page_context
     */
    public function get_context(): page_context {
        return $this->context;
    }

    /**
     * The page record.
     * @return stdClass
     */
    public function get_page(): stdClass {
        return $this->page;
    }

    /**
     * The language being edited.
     * @return string
     */
    public function get_lang(): string {
        return $this->lang;
    }

    /**
     * The language record of the variant being edited.
     * @param bool $create create an empty one if missing
     * @return stdClass|null
     */
    public function get_lang_record(bool $create = false): ?stdClass {
        global $DB;
        if ($this->lang === '') {
            return null;
        }
        $record = $DB->get_record('local_pg_langs', ['pageid' => $this->pageid, 'lang' => $this->lang]);
        if (!$record && $create) {
            $now = time();
            $record = (object)[
                'pageid'        => $this->pageid,
                'lang'          => $this->lang,
                'header'        => null,
                'content'       => null,
                'contentformat' => FORMAT_HTML,
                'timecreated'   => $now,
                'timemodified'  => $now,
            ];
            $record->id = $DB->insert_record('local_pg_langs', $record);
        }
        return $record ?: null;
    }

    /**
     * The file area and item id where this variant keeps its files.
     * @param bool $create create the language record if missing
     * @return array{0: string, 1: int}
     */
    public function get_file_area(bool $create = false): array {
        if ($this->lang === '') {
            return [helper::CONTENT_FILEAREA, $this->pageid];
        }
        $record = $this->get_lang_record($create);
        return [helper::CUSTOMLANG_FILEAREA, $record ? (int)$record->id : 0];
    }

    /**
     * The raw HTML to load in the editor, with file links usable in the browser.
     *
     * A language variant without its own content starts from the main content.
     * @return string
     */
    public function get_editable_html(): string {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $html = (string)$this->page->content;
        [$area, $itemid] = [helper::CONTENT_FILEAREA, $this->pageid];
        if ($record = $this->get_lang_record()) {
            if (!empty($record->content)) {
                $html = $record->content;
                [$area, $itemid] = [helper::CUSTOMLANG_FILEAREA, (int)$record->id];
            }
        }
        return file_rewrite_pluginfile_urls($html, 'pluginfile.php', $this->context->id, 'local_pg', $area, $itemid);
    }

    /**
     * Save the HTML coming from the editor.
     * @param string $html
     * @return void
     */
    public function save(string $html): void {
        global $CFG, $DB, $USER;
        require_once($CFG->libdir . '/filelib.php');

        [$area, $itemid] = $this->get_file_area(true);
        if ($this->lang !== '') {
            $html = $this->copy_main_files($html, $itemid);
        }
        // Content inserted from templates or other pages keeps working once they change.
        $html = \local_pg\files::import($html, $this->context->id, $area, $itemid);
        $html = file_rewrite_pluginfile_urls(
            trim($html),
            'pluginfile.php',
            $this->context->id,
            'local_pg',
            $area,
            $itemid,
            ['reverse' => true]
        );

        $now = time();
        if ($this->lang === '') {
            $DB->update_record('local_pg_pages', (object)[
                'id'            => $this->pageid,
                'content'       => $html,
                'contentformat' => FORMAT_HTML,
                'usermodified'  => $USER->id,
                'timemodified'  => $now,
            ]);
            $this->page->content = $html;
            $this->page->contentformat = FORMAT_HTML;
        } else {
            $DB->update_record('local_pg_langs', (object)[
                'id'            => $itemid,
                'content'       => $html,
                'contentformat' => FORMAT_HTML,
                'timemodified'  => $now,
            ]);
            // The page itself changed too, for the sitemap and caches.
            $DB->set_field('local_pg_pages', 'timemodified', $now, ['id' => $this->pageid]);
        }

        helper::purge_caches($this->page->shortname);
    }

    /**
     * Save the settings of the page the visual editor can change: layout, css and js.
     *
     * They belong to the page, not to a language, so they are ignored when a language variant is edited.
     *
     * @param array $settings any of layout, css and js
     * @return void
     * @throws \moodle_exception when the layout is unknown or the css or js is not valid
     */
    public function save_settings(array $settings): void {
        global $DB, $USER;

        if ($this->lang !== '') {
            return;
        }

        $changes = [];
        if (isset($settings['layout']) && $settings['layout'] !== '') {
            if (!array_key_exists($settings['layout'], helper::get_layout_options())) {
                throw new \moodle_exception('invalidlayout', 'local_pg', '', s($settings['layout']));
            }
            $changes['layout'] = $settings['layout'];
        }
        if (array_key_exists('css', $settings) && $settings['css'] !== null) {
            if (!helper::validate_css($settings['css'])) {
                throw new \moodle_exception('invalidcss', 'local_pg');
            }
            $changes['css'] = $settings['css'];
        }
        if (array_key_exists('js', $settings) && $settings['js'] !== null) {
            if (!helper::validate_js($settings['js'])) {
                throw new \moodle_exception('invalidjs', 'local_pg');
            }
            $changes['js'] = $settings['js'];
        }
        if (!$changes) {
            return;
        }

        $changes += ['id' => $this->pageid, 'usermodified' => $USER->id, 'timemodified' => time()];
        $DB->update_record('local_pg_pages', (object)$changes);
        foreach ($changes as $field => $value) {
            $this->page->$field = $value;
        }

        helper::purge_caches($this->page->shortname);
    }

    /**
     * Copy the files of the main content used by a language variant into the variant area.
     *
     * A variant starts from the main content, its links point to the main file area,
     * they are rewritten to the variant area so @@PLUGINFILE@@ works for both.
     *
     * @param string $html
     * @param int $langid the language record id
     * @return string the html with the links to the variant area
     */
    protected function copy_main_files(string $html, int $langid): string {
        $fs = get_file_storage();
        $mainbase = \moodle_url::make_pluginfile_url(
            $this->context->id, 'local_pg', helper::CONTENT_FILEAREA, $this->pageid, '/', ''
        )->out(false);
        $langbase = \moodle_url::make_pluginfile_url(
            $this->context->id, 'local_pg', helper::CUSTOMLANG_FILEAREA, $langid, '/', ''
        )->out(false);

        $pattern = '~' . preg_quote($mainbase, '~') . '([^"\'\s?#<>()]+)~';
        return preg_replace_callback($pattern, function(array $matches) use ($fs, $langbase, $langid) {
            $filename = rawurldecode($matches[1]);
            $main = $fs->get_file($this->context->id, 'local_pg', helper::CONTENT_FILEAREA, $this->pageid, '/', $filename);
            if (!$main) {
                return $matches[0];
            }
            if (!$fs->file_exists($this->context->id, 'local_pg', helper::CUSTOMLANG_FILEAREA, $langid, '/', $filename)) {
                $fs->create_file_from_storedfile(['filearea' => helper::CUSTOMLANG_FILEAREA, 'itemid' => $langid], $main);
            }
            return $langbase . $matches[1];
        }, $html);
    }

    /**
     * The meta data of the variant being edited, as written by the author.
     *
     * @return array{title: string, description: string, keywords: string, image: string} the image as an url
     */
    public function get_meta(): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $meta = [
            'title'       => (string)$this->page->header,
            'description' => (string)($this->page->metadescription ?? ''),
            'keywords'    => (string)($this->page->metakeywords ?? ''),
            'image'       => '',
        ];
        if ($record = $this->get_lang_record()) {
            foreach (['title' => 'header', 'description' => 'metadescription', 'keywords' => 'metakeywords'] as $key => $field) {
                if (trim((string)($record->$field ?? '')) !== '') {
                    $meta[$key] = (string)$record->$field;
                }
            }
        }
        if (!empty($this->page->metaimage)) {
            $meta['image'] = file_rewrite_pluginfile_urls(
                $this->page->metaimage,
                'pluginfile.php',
                $this->context->id,
                'local_pg',
                helper::CONTENT_FILEAREA,
                $this->pageid
            );
        }
        return $meta;
    }

    /**
     * Save the meta data of the variant being edited.
     *
     * The title, description and keywords belong to the language variant, the image to the page.
     * An empty title of a variant falls back to the main one.
     *
     * @param array{title?: string, description?: string, keywords?: string, image?: string} $meta
     * @return void
     */
    public function save_meta(array $meta): void {
        global $DB, $USER;

        $clean = fn(string $text) => trim(preg_replace('/\s+/u', ' ', $text));
        $now = time();
        $changes = [];

        if (array_key_exists('description', $meta)) {
            $value = $clean((string)$meta['description']);
            $changes['metadescription'] = $value === '' ? null : $value;
        }
        if (array_key_exists('keywords', $meta)) {
            $value = implode(', ', helper::split_keywords((string)$meta['keywords']));
            $changes['metakeywords'] = $value === '' ? null : \core_text::substr($value, 0, 1333);
        }
        if (array_key_exists('title', $meta)) {
            $value = $clean((string)$meta['title']);
            if ($value !== '') {
                $changes['header'] = \core_text::substr($value, 0, 1333);
            } else if ($this->lang !== '') {
                $changes['header'] = null;
            }
        }

        $pagechanges = [];
        if (array_key_exists('image', $meta)) {
            $pagechanges['metaimage'] = $this->normalise_image((string)$meta['image']);
        }

        if ($this->lang === '') {
            $pagechanges += $changes;
        } else if ($changes) {
            $record = $this->get_lang_record(true);
            $DB->update_record('local_pg_langs', (object)(['id' => $record->id, 'timemodified' => $now] + $changes));
        }

        $pagechanges += ['id' => $this->pageid, 'usermodified' => $USER->id, 'timemodified' => $now];
        $DB->update_record('local_pg_pages', (object)$pagechanges);
        foreach ($pagechanges as $field => $value) {
            $this->page->$field = $value;
        }

        helper::purge_caches($this->page->shortname);
    }

    /**
     * Store a share image url: files of the page as @@PLUGINFILE@@ links, other urls as they are.
     * @param string $image
     * @return string|null
     */
    protected function normalise_image(string $image): ?string {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $image = trim($image);
        if ($image === '') {
            return null;
        }
        $image = file_rewrite_pluginfile_urls(
            $image,
            'pluginfile.php',
            $this->context->id,
            'local_pg',
            helper::CONTENT_FILEAREA,
            $this->pageid,
            ['reverse' => true]
        );
        if (!str_starts_with($image, '@@PLUGINFILE@@/')) {
            $image = clean_param($image, PARAM_URL);
            if ($image === '' || !preg_match('~^https?://~i', $image)) {
                throw new \moodle_exception('invalidshareimage', 'local_pg');
            }
        }
        return \core_text::substr($image, 0, 1333);
    }

    /**
     * Store an uploaded file in the page file area.
     *
     * @param string $filepath the temporary file
     * @param string $filename the original name
     * @return stored_file
     */
    public function store_file(string $filepath, string $filename): stored_file {
        global $CFG, $USER;
        require_once($CFG->libdir . '/filelib.php');

        $filename = clean_param($filename, PARAM_FILE);
        if ($filename === '') {
            throw new \moodle_exception('invalidfilename', 'local_pg');
        }
        $mimetype = mimeinfo('type', $filename);
        if (!file_mimetype_in_typegroup($mimetype, ['web_image', 'web_video', 'web_audio', 'document'])) {
            throw new \moodle_exception('invalidfiletype', 'local_pg', '', $filename);
        }
        $maxbytes = get_max_upload_file_size();
        if (filesize($filepath) > $maxbytes) {
            throw new \moodle_exception('maxbytes', 'error');
        }
        // Big pictures slow the page down: resize them (and convert them to webp when the site wants it).
        $filename = \local_pg\images::optimise($filepath, $filename);

        [$area, $itemid] = $this->get_file_area(true);
        $fs = get_file_storage();
        $filename = $this->unique_filename($fs, $area, $itemid, $filename);

        return $fs->create_file_from_pathname([
            'contextid' => $this->context->id,
            'component' => 'local_pg',
            'filearea'  => $area,
            'itemid'    => $itemid,
            'filepath'  => '/',
            'filename'  => $filename,
            'userid'    => $USER->id,
        ], $filepath);
    }

    /**
     * The files of the variant being edited, as the media library lists them.
     * @return array[]
     */
    public function list_files(): array {
        [$area, $itemid] = $this->get_file_area();
        $files = [];
        $stored = get_file_storage()->get_area_files($this->context->id, 'local_pg', $area, $itemid, 'filename', false);
        foreach ($stored as $file) {
            $files[] = [
                'name' => $file->get_filename(),
                'type' => 'file',
                'path' => '/' . rawurlencode($file->get_filename()),
                'size' => (int)$file->get_filesize(),
            ];
        }
        return $files;
    }

    /**
     * The url of the folder holding the variant files, file names are added to it.
     * @return string
     */
    public function get_files_baseurl(): string {
        [$area, $itemid] = $this->get_file_area(true);
        $url = \moodle_url::make_pluginfile_url($this->context->id, 'local_pg', $area, $itemid, '/', '');
        return rtrim($url->out(false), '/');
    }

    /**
     * The browser url of a stored file.
     * @param stored_file $file
     * @return string
     */
    public static function file_url(stored_file $file): string {
        return \moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            $file->get_component(),
            $file->get_filearea(),
            $file->get_itemid(),
            $file->get_filepath(),
            $file->get_filename()
        )->out(false);
    }

    /**
     * Avoid overwriting a file with the same name.
     * @param \file_storage $fs
     * @param string $area
     * @param int $itemid
     * @param string $filename
     * @return string
     */
    protected function unique_filename(\file_storage $fs, string $area, int $itemid, string $filename): string {
        if (!$fs->file_exists($this->context->id, 'local_pg', $area, $itemid, '/', $filename)) {
            return $filename;
        }
        return $fs->get_unused_filename($this->context->id, 'local_pg', $area, $itemid, '/', $filename);
    }
}
