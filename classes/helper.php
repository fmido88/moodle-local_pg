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

use moodle_url;
use stdClass;

/**
 * Class helper.
 *
 * @package    local_pg
 * @copyright  2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class helper {
    /**
     * If the page still draft.
     * @var int
     */
    public const UNPUBLISHED = 8;

    /**
     * If the page is public.
     * @var int
     */
    public const PUBLIC = 1;

    /**
     * If the page require login and allowed to guests.
     * @var int
     */
    public const ALLOW_GUEST = 2;

    /**
     * If the page require authenticated user.
     * @var int
     */
    public const REQUIRE_AUTH = 4;

    /**
     * Page content file area
     * @var string
     */
    public const CONTENT_FILEAREA = 'pagecontent';
    /**
     * Page content in custom lang file area.
     * @var string
     */
    public const CUSTOMLANG_FILEAREA = 'pagecontentlang';
    /**
     * FAQ Questions file area.
     * @var string
     */
    public const FAQ_Q_FILEAREA = 'questions';
    /**
     * FAQ Answers filearea.
     * @var string
     */
    public const FAQ_A_FILEAREA = 'answers';
    /**
     * Cached visibility strings.
     * @var string[]
     */
    protected static $visibilitystrings;

    /**
     * Cached layout options.
     * @var string[]
     */
    protected static $layoutstrings;

    /**
     * Delete a page with its translations and the responses to its forms.
     *
     * The pages below it move up to its parent.
     *
     * @param \stdClass $page the record of the page
     * @return void
     */
    public static function delete_page(\stdClass $page): void {
        global $DB, $USER;

        $context = \local_pg\context\page::instance($page->id);

        // The event first: it needs the context.
        \local_pg\event\page_deleted::create([
            'objectid' => $page->id,
            'context'  => $context,
            'other'    => ['shortname' => $page->shortname],
        ])->trigger();

        // The responses belong to the context of the page, the privacy provider finds them there only.
        $DB->delete_records('local_pg_collector_data', ['contextid' => $context->id]);
        $DB->delete_records('local_pg_pages', ['id' => $page->id]);
        $DB->delete_records('local_pg_langs', ['pageid' => $page->id]);

        foreach ($DB->get_records('local_pg_pages', ['parent' => $page->id]) as $child) {
            $child->parent = $page->parent;
            $child->timemodified = time();
            $child->usermodified = $USER->id;
            $DB->update_record('local_pg_pages', $child);
        }

        $context->delete();

        self::purge_caches($page->shortname);
    }

    /**
     * Purge the cached data of pages after any of them changed.
     *
     * The cache of pages is shared by every user, so every writer of local_pg_pages
     * or local_pg_langs must call this.
     *
     * @param string|null ...$shortnames shortnames of the changed pages, the old one too after a rename
     * @return void
     */
    public static function purge_caches(?string ...$shortnames): void {
        $cache = \cache::make('local_pg', 'pages');
        foreach (array_unique(array_filter($shortnames)) as $shortname) {
            $cache->delete($shortname);
        }
        \cache::make('local_pg', 'navigation')->purge();
        serve::reset_static_cache();

        // The meta tags computed by theme_seo from the page.
        if (class_exists(\theme_seo\seo::class) && method_exists(\theme_seo\seo::class, 'purge_cache')) {
            \theme_seo\seo::purge_cache();
        }
    }

    /**
     * Split keywords written by an editor, separated by commas (Arabic ones too) or new lines.
     * @param string $keywords
     * @return string[] trimmed and unique, in the same order
     */
    public static function split_keywords(string $keywords): array {
        $parts = preg_split('/[,\x{060C}\n]+/u', $keywords);
        $parts = array_map(fn($part) => trim(preg_replace('/\s+/u', ' ', $part)), $parts);
        return array_values(array_unique(array_filter($parts, fn($part) => $part !== '')));
    }

    /**
     * The pages that may be shown to a user with this visibility level, for menus.
     *
     * Read from the cache, the caller still has to check {@see serve::is_visible()}.
     * The header is already the one of the current language, so the rows can be passed
     * to {@see serve} without loading the translations again.
     *
     * @param int $visibility one of PUBLIC, ALLOW_GUEST or REQUIRE_AUTH
     * @return stdClass[] {id, parent, shortname, header, path, visible, pnav, snav, layout, multilangloaded}
     *                    sorted by parent and path
     */
    public static function get_menu_pages(int $visibility): array {
        global $DB;
        $lang  = current_language();
        $cache = \cache::make('local_pg', 'navigation');
        $key   = 'v' . $visibility . '_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $lang);
        $rows  = $cache->get($key);

        if ($rows === false) {
            $pages = $DB->get_records_select(
                'local_pg_pages',
                'visible <= :visibility',
                ['visibility' => $visibility],
                'parent ASC, path ASC, id ASC',
                'id, parent, shortname, header, path, visible, pnav, snav, layout'
            );

            if ($pages) {
                // The same choice as serve::load_current_lang_content(): the exact language first.
                $strman = get_string_manager();
                $langs  = array_unique([...$strman->get_language_dependencies($lang), $lang]);
                [$langin, $params] = $DB->get_in_or_equal($langs, SQL_PARAMS_NAMED);
                $translations = $DB->get_records_select(
                    'local_pg_langs',
                    "lang $langin AND header IS NOT NULL",
                    $params,
                    'id DESC',
                    'id, pageid, lang, header'
                );
                $exact = [];
                foreach ($translations as $translation) {
                    if (trim((string)$translation->header) === '' || !isset($pages[$translation->pageid])
                            || isset($exact[$translation->pageid])) {
                        continue;
                    }
                    $pages[$translation->pageid]->header = $translation->header;
                    if ($translation->lang === $lang) {
                        $exact[$translation->pageid] = true;
                    }
                }
            }

            $rows = [];
            foreach ($pages as $page) {
                $page->multilangloaded = true;
                $rows[] = (array)$page;
            }
            $cache->set($key, $rows);
        }

        return array_map(fn($row) => (object)$row, $rows);
    }

    /**
     * The visibility level of the current user.
     * @return int
     */
    public static function get_user_visibility(): int {
        if (!isloggedin()) {
            return self::PUBLIC;
        }
        return isguestuser() ? self::ALLOW_GUEST : self::REQUIRE_AUTH;
    }

    /**
     * Get the visibility options.
     * @return string[]
     */
    public static function get_visibility_options() {
        if (isset(self::$visibilitystrings)) {
            return self::$visibilitystrings;
        }
        self::$visibilitystrings = [
            self::UNPUBLISHED   => get_string('unpublished', 'local_pg'),
            self::PUBLIC        => get_string('public', 'local_pg'),
            self::ALLOW_GUEST   => get_string('allowguest', 'local_pg'),
            self::REQUIRE_AUTH  => get_string('requireauth', 'local_pg'),
        ];

        return self::$visibilitystrings;
    }

    /**
     * Get the html editor options.
     * @return array{context: null, maxbytes: int, maxfiles: int, noclean: bool, subdirs: bool}
     */
    public static function get_editor_options() {
        global $CFG;
        require_once($CFG->libdir . '/formslib.php');

        return [
            'subdirs'   => false,
            'maxfiles'  => EDITOR_UNLIMITED_FILES,
            'maxbytes'  => get_max_upload_file_size(),
            'context'   => null,
            'noclean'   => true,
        ];
    }

    /**
     * Get pages layout options in moodle.
     * @return string[]
     */
    public static function get_layout_options() {
        if (isset(self::$layoutstrings)) {
            return self::$layoutstrings;
        }
        global $PAGE;
        $layouts             = $PAGE->theme->layouts;
        $strman              = get_string_manager();
        self::$layoutstrings = [];

        foreach ($layouts as $layout => $ignore) {
            $name = $layout;

            if ($strman->string_exists($layout, 'moodle')) {
                $name = get_string($layout);
            }
            self::$layoutstrings[$layout] = $name;
        }

        return self::$layoutstrings;
    }

    /**
     * Get pages as options to be parent page.
     * Now we just use first level pages that could be acted as parent.
     * @return string[]
     */
    public static function get_pages_options() {
        global $DB;
        $sort    = 'shortname ASC, path ASC, id ASC';
        $fields  = 'id, shortname, path, header';

        // We only use the 0 level pages as parents.
        // Todo: allow more nesting.
        $pages   = $DB->get_records('local_pg_pages', ['parent' => 0], $sort, $fields);
        $options = [
            0 => get_string('home'),
        ];

        foreach ($pages as $page) {
            // The stored path already ends with the shortname.
            if (empty($page->path)) {
                $page->path = '/' . $page->shortname;
            }
            $options[$page->id] = '(' . $page->path . ') ' . $page->header;
        }

        return $options;
    }

    /**
     * Format the page path as \parent\page if it has a parent
     * or \page if no parent exist.
     *
     * @param  stdClass $data {shortname:string, parent:int}
     * @return string
     */
    public static function format_page_path(stdClass &$data) {
        global $DB;
        $path     = "\\{$data->shortname}";
        $parentid = (int)($data->parent ?? 0);
        // Guard against a page being its own ancestor.
        $visited  = empty($data->id) ? [] : [(int)$data->id => true];

        while ($parentid && !isset($visited[$parentid])
                && ($parent = $DB->get_record('local_pg_pages', ['id' => $parentid], 'id, shortname, parent'))) {
            $visited[$parentid] = true;
            $path     = "\\{$parent->shortname}" . $path;
            $parentid = (int)$parent->parent;
        }

        $data->path = $path;

        return $path;
    }

    /**
     * Fix pages paths.
     * This is used to fix the path of all pages in the system.
     * It will update the path of each page based on its parent and shortname.
     */
    public static function fix_pages_paths() {
        global $DB;
        $tr    = $DB->start_delegated_transaction();
        $pages = $DB->get_records('local_pg_pages', null, '', 'id, parent, shortname, path');

        foreach ($pages as $page) {
            $oldpath = (string)$page->path;
            $newpath = self::format_page_path($page);

            if ($oldpath != $newpath) {
                $DB->update_record('local_pg_pages', $page);
            }
        }
        $tr->allow_commit();
        self::purge_caches(...array_column($pages, 'shortname'));
    }

    /**
     * Validate a css code.
     * @param  string $css
     * @return bool
     */
    public static function validate_css($css) {
        if (empty($css)) {
            return true;
        }

        $css = trim($css);

        $scss = new \core_scss();

        try {
            $scss->compile($css);
        } catch (\ScssPhp\ScssPhp\Exception\ParserException $e) {
            return false;
        } catch (\ScssPhp\ScssPhp\Exception\CompilerException $e) {
            // Silently ignore this - it could be a scss variable defined from somewhere
            // else which we are not examining here.
            return true;
        }

        return true;
    }

    /**
     * Validate a js code.
     * This is not sufficient for validation, so another frontend method used in the edit form.
     * @param  string $js
     * @return bool
     */
    public static function validate_js($js) {
        if (empty($js)) {
            return true;
        }

        $js  = trim($js);
        $min = new \core_minify();

        try {
            $out = $min->js($js);

            if (strlen($out) > strlen($js)) {
                return false;
            }
        } catch (\Throwable $e) {
            return false;
        }

        return true;
    }

    /**
     * Get the page record belongs to support page.
     * @return \stdClass
     */
    public static function get_support_page_record() {
        global $DB, $USER;

        $fields  = 'id, shortname, header, layout, visible, pnav, snav';
        $support = $DB->get_record('local_pg_pages', ['shortname' => 'support'], $fields);

        if (!$support) {
            $support                = new \stdClass();
            $support->shortname     = 'support';
            $support->header        = get_string('contactsitesupport', 'admin');
            $support->content       = '';
            $support->contentformat = FORMAT_HTML;
            $support->parent        = 0;
            $support->css           = '';
            $support->js            = '';
            $support->timecreated   = time();
            $support->timemodified  = time();
            $support->usermodified  = $USER->id;
            $support->layout        = 'standard';
            $support->visible       = self::PUBLIC;
            $support->pnav          = 0;
            $support->snav          = 0;
            $support->id            = $DB->insert_record('local_pg_pages', $support);
            self::purge_caches($support->shortname);
        }

        return $support;
    }

    /**
     * Update the htaccess file.
     * @param bool $force Set true to force update.
     * @return void
     */
    public static function write_htaccess(bool $force = false) {

        $version = get_config('local_pg', 'version');
        $updated = get_config('local_pg', 'htaccess_updated');

        if (!$force && $updated && $version <= $updated) {
            return;
        }
        // Get the relative web path to your plugin directory.
        $serveurl = (new moodle_url('/local/pg/index.php'))->get_path();
        $slashedserveurl = addcslashes($serveurl, '.\\');
        $htaccesspath = __DIR__ . '/../.htaccess';

        $htaccesscontent = <<<HTACCESS
        # This file was generated by the Moodle PG plugin.
        # It is recommended to not edit this file manually.
        # Version {$version}
        <IfModule mod_rewrite.c>
            RewriteEngine On
            DirectoryIndex index.php
            RewriteBase /

            # 1. Allow actual existing files and directories to load normally (CSS, JS, Images)
            RewriteCond %{REQUEST_FILENAME} !-f
            RewriteCond %{REQUEST_FILENAME} !-d

            # 2. Prevent an infinite loop if the server is already looking at r.php
            RewriteCond %{REQUEST_URI} !^{$slashedserveurl}

            # 3. Rewrite all other requests to Moodle's new front controller
            RewriteRule ^(.*)$ {$serveurl}/$1 [L,QSA]
        </IfModule>

        # If mod_rewrite is disabled, use ErrorDocument as a fallback
        <IfModule !mod_rewrite.c>
            FallbackResource {$serveurl}
            ErrorDocument 404 {$serveurl}
        </IfModule>
        HTACCESS;

        // Write to .htaccess file.
        @file_put_contents($htaccesspath, $htaccesscontent);
        set_config('htaccess_updated', $version, 'local_pg');
    }

    /**
     * Check if rewriting rules are available in apache server.
     * @return bool
     */
    public static function rewrite_enabled(): bool {
        $htaccesspath = __DIR__ . '/../.htaccess';
        $serversoftware = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
        return stristr($serversoftware, 'apache') && file_exists($htaccesspath);
    }

    /**
     * Get the base relative url for the router.
     * @return string
     */
    public static function get_router_base(): string {
        global $CFG;
        $enabled = !empty($CFG->routerconfigured) && $CFG->routerconfigured == true;
        $routerbase = (new moodle_url('/r.php'))->out(false);
        if ($enabled) {
            $routerbase = substr($routerbase, 0, -6);
        }
        $routerbase = substr($routerbase, \strlen((new moodle_url('/'))->out()));
        return "{$routerbase}/local_pg/{shortname}";
    }

    /**
     * Whether the current user may download a file stored in a page context.
     *
     * @param \core\context $context the context the file is stored in
     * @param string $filearea
     * @param int $itemid
     * @return bool
     */
    public static function can_view_page_file(\core\context $context, string $filearea, int $itemid): bool {
        global $DB;

        if ($context->contextlevel != context\page::LEVEL) {
            return false;
        }

        // Load the record directly: serve::make() falls back to parsing the request url when the id is unknown.
        $page = $DB->get_record('local_pg_pages', ['id' => $context->instanceid],
            'id, shortname, header, pnav, snav, visible, parent, layout, path');
        if (!$page || !(new serve($page, false))->is_visible()) {
            return false;
        }

        // Hidden FAQ entries keep their files private to the page editors.
        if (\in_array($filearea, [self::FAQ_A_FILEAREA, self::FAQ_Q_FILEAREA])) {
            $visible = $DB->get_field('local_pg_faq', 'visible', ['id' => $itemid]);
            if ($visible === false) {
                return false;
            }
            if (!$visible && !has_capability('local/pg:edit', $context)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check that a request comes from this site.
     *
     * The bundled VvvebJs scripts post without a sesskey, so they are protected against
     * cross site requests by the browser's Sec-Fetch-Site and Origin headers instead.
     *
     * @param array|null $server the server vars, defaults to $_SERVER
     * @return bool
     */
    public static function is_same_origin_request(?array $server = null): bool {
        global $CFG;
        $server ??= $_SERVER;

        $fetchsite = strtolower($server['HTTP_SEC_FETCH_SITE'] ?? '');
        if ($fetchsite !== '') {
            return \in_array($fetchsite, ['same-origin', 'none']);
        }

        $origin = $server['HTTP_ORIGIN'] ?? '';
        if ($origin !== '') {
            $site = parse_url($CFG->wwwroot);
            $siteorigin = strtolower($site['scheme'] . '://' . $site['host'] . (isset($site['port']) ? ':' . $site['port'] : ''));
            return strtolower(rtrim($origin, '/')) === $siteorigin;
        }

        // Old browsers send neither header: only allow safe methods then.
        $method = strtoupper($server['REQUEST_METHOD'] ?? 'GET');
        return \in_array($method, ['GET', 'HEAD']);
    }

    /**
     * Stop the request unless it comes from this site.
     *
     * @return void
     */
    public static function require_same_origin_request(): void {
        if (!self::is_same_origin_request()) {
            throw new \core\exception\moodle_exception('invalidsesskey', 'error');
        }
    }
}
