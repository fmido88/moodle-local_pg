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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_pg\output;

use local_pg\helper;
use local_pg\serve;

/**
 * Moodle app output for local_pg: the list of pages, a page, and the handler of links to pages.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile {
    /** @var string[] Special pages that are not shown as content in the app, they open on the website. */
    public const WEB_ONLY = ['faq', 'support'];

    /**
     * Init of the main menu entry: only when the user sees at least one page.
     *
     * @param array $args Arguments from the app
     * @return array
     */
    public static function mobile_init_menu(array $args = []): array {
        if (!isloggedin() || isguestuser() || !self::get_pages()) {
            return ['disabled' => true];
        }
        return [];
    }

    /**
     * Init of the link handler: registers it in the app.
     *
     * @param array $args Arguments from the app
     * @return array
     */
    public static function mobile_init_links(array $args = []): array {
        return [
            'templates' => [],
            'javascript' => self::script('links.js', ['linkerror', 'pages']),
        ];
    }

    /**
     * The list of the pages the current user may see.
     *
     * @param array $args Arguments from the app
     * @return array
     */
    public static function mobile_pages(array $args = []): array {
        global $OUTPUT;

        $pages = self::get_pages();
        if (!$pages) {
            return self::error('mobile_nopages');
        }
        $html = $OUTPUT->render_from_template('local_pg/mobile_pages', [
            'pages' => $pages,
        ]);
        return self::page($html);
    }

    /**
     * One page. The page is found by "pageid", "shortname" or a "url" of the site that points to it.
     *
     * @param array $args Arguments from the app
     * @return array
     */
    public static function mobile_page(array $args = []): array {
        global $OUTPUT;

        $page = self::find_page($args);
        if (!$page) {
            return self::error('mobile_notfound');
        }
        if (!isloggedin() && $page->visible != helper::PUBLIC) {
            return self::error('mobile_nopermission');
        }
        if (!$page->is_visible()) {
            return self::error('mobile_nopermission');
        }

        $weburl = $page->get_page_url()->out(false);
        $html = '';
        $hasforms = false;
        if (!in_array($page->get_page_shortname(), self::WEB_ONLY)) {
            [$html, $hasforms] = self::prepare_html($page->get_formatted_content());
        } else {
            $hasforms = true;
        }

        $out = $OUTPUT->render_from_template('local_pg/mobile_page', [
            'title' => self::clean(format_string($page->header)),
            'hasforms' => $hasforms,
            'hascontent' => trim($html) !== '',
            'weburl' => $weburl,
        ]);
        return self::page($out, ['html' => $html, 'weburl' => $weburl]);
    }

    /**
     * The pages the current user may see, as items of the list: id, title, depth.
     *
     * @return array[]
     */
    public static function get_pages(): array {
        $rows = helper::get_menu_pages(helper::get_user_visibility());
        $byid = [];
        foreach ($rows as $row) {
            $byid[$row->id] = $row;
        }

        $items = [];
        foreach ($rows as $row) {
            if (in_array($row->shortname, self::WEB_ONLY)) {
                continue;
            }
            $page = new serve($row);
            if (!$page->is_visible()) {
                continue;
            }
            $depth = 0;
            $parent = (int) $row->parent;
            while ($parent && isset($byid[$parent]) && $depth < 5) {
                $depth++;
                $parent = (int) $byid[$parent]->parent;
            }
            $items[] = [
                'id' => (int) $row->id,
                'title' => self::clean(format_string($row->header)),
                'depth' => $depth,
                'indent' => $depth > 0,
            ];
        }
        return $items;
    }

    /**
     * Find the page of the arguments of the app.
     *
     * @param array $args pageid, shortname or url
     * @return serve|null
     */
    public static function find_page(array $args): ?serve {
        $id = (int) ($args['pageid'] ?? 0);
        $shortname = clean_param((string) ($args['shortname'] ?? ''), PARAM_ALPHANUMEXT);

        if (!$id && $shortname === '' && !empty($args['url'])) {
            $found = self::parse_url((string) $args['url']);
            $id = $found['id'];
            $shortname = $found['shortname'];
        }
        if (!$id && $shortname === '') {
            return null;
        }

        $page = $shortname !== '' ? serve::make(null, true, $shortname) : serve::make($id);
        return $page->page_exists() ? $page : null;
    }

    /**
     * Read the page of a link: p.php/shortname, index.php/shortname, ?id=, ?page=, ?shortname= and
     * the router path (/local_pg/shortname).
     *
     * @param string $url The link
     * @return array{id: int, shortname: string}
     */
    public static function parse_url(string $url): array {
        $result = ['id' => 0, 'shortname' => ''];
        $parts = parse_url($url);
        if (!$parts || empty($parts['path'])) {
            return $result;
        }
        $path = rawurldecode($parts['path']);
        $query = [];
        parse_str($parts['query'] ?? '', $query);

        if (preg_match('~/local/pg/(?:index|p)\.php/([A-Za-z0-9_-]+)~', $path, $matches)
                || preg_match('~/local_pg/([A-Za-z0-9_-]+)/?$~', $path, $matches)) {
            $result['shortname'] = $matches[1];
        } else if (preg_match('~/local/pg/(?:index|p)\.php$~', $path)) {
            $result['shortname'] = clean_param((string) ($query['shortname'] ?? ''), PARAM_ALPHANUMEXT);
            $result['id'] = (int) clean_param((string) ($query['id'] ?? $query['page'] ?? 0), PARAM_INT);
        }
        return $result;
    }

    /**
     * Prepare the html of a page for the app: scripts and forms do not work there.
     *
     * @param string $html Formatted content of the page
     * @return array [html, whether the page had forms]
     */
    public static function prepare_html(string $html): array {
        $html = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', '', $html);
        $hasforms = (bool) preg_match('~<form\b~i', $html);
        $html = preg_replace('~<form\b[^>]*>.*?</form>~is', '', $html);
        // Let each text block pick its own direction, so mixed Arabic/English text keeps its punctuation.
        $html = preg_replace('~<(p|h[1-6]|li|blockquote)(?![^>]*\bdir\s*=)(?=[\s>])~i', '<$1 dir="auto"', $html);
        return [$html, $hasforms];
    }

    /**
     * Build the standard return of a mobile method.
     *
     * @param string $html Rendered template
     * @param array $otherdata Values the template can bind to (CONTENT_OTHERDATA)
     * @param string $javascript JS code run by the page
     * @return array
     */
    protected static function page(string $html, array $otherdata = [], string $javascript = ''): array {
        return [
            'templates' => [['id' => 'main', 'html' => $html]],
            'javascript' => $javascript,
            'otherdata' => $otherdata,
            'files' => [],
        ];
    }

    /**
     * A page with only a message.
     *
     * @param string $stringid String id of this plugin
     * @return array
     */
    protected static function error(string $stringid): array {
        global $OUTPUT;
        $html = $OUTPUT->render_from_template('local_pg/mobile_error', [
            'message' => get_string($stringid, 'local_pg'),
        ]);
        return self::page($html);
    }

    /**
     * Remove the characters the app template engine could read as code.
     *
     * @param string $text Text from the database
     * @return string
     */
    protected static function clean(string $text): string {
        return trim(str_replace(['{', '}'], '', strip_tags($text)));
    }

    /**
     * Read a JS file of the mobile folder, preceded by the strings it needs.
     *
     * @param string $file File name in the mobile folder
     * @param string[] $stringids String ids, without the mobile_ prefix
     * @return string
     */
    protected static function script(string $file, array $stringids): string {
        global $CFG;
        $strings = [];
        foreach ($stringids as $id) {
            $strings[$id] = get_string('mobile_' . $id, 'local_pg');
        }
        $json = json_encode($strings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        $code = file_get_contents($CFG->dirroot . '/local/pg/mobile/' . $file);
        return "const PG_STRINGS = {$json};\n" . $code;
    }
}
