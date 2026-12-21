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

use cacheable_object;
use core\exception\coding_exception;
use core\exception\required_capability_exception;
use core\output\bootstrap_renderer;
use core\output\renderer_base;
use core_text;
use html_writer;
use local_pg\mustache\mustache;
use moodle_page;
use \core\url;
use single_button;
use stdClass;

/**
 * Class serve.
 *
 * @package    local_pg
 * @copyright  2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class serve implements cacheable_object {
    /**
     * Slashed arguments from the current page url.
     * @var array
     */
    protected array $args;

    /**
     * Page shortname.
     * @var string
     */
    protected string $shortname;

    /**
     * Page header (title).
     * @var string
     */
    protected string $header;

    /**
     * Page content (html).
     * @var string
     */
    protected string $content;

    /**
     * If this page should be displayed in the primary navigation.
     * @var bool
     */
    protected bool $pnav;

    /**
     * If this page should be displayed in the secondary navigation.
     * @var bool
     */
    protected bool $snav;

    /**
     * The page content after formatted and replacing placeholders for files and strings.
     * @var string
     */
    protected string $formattedcontent;

    /**
     * Page id.
     * @var int
     */
    protected int $id;

    /**
     * If the multilang loaded or not.
     * @var bool
     */
    protected bool $multilangloaded = false;
    /**
     * Multilang record id.
     * @var int
     */
    protected int $langid;
    /**
     * Page creation time.
     * @var int
     */
    protected int $timecreated;

    /**
     * Page last modified time.
     * @var int
     */
    protected int $timemodified;

    /**
     * Page content format usually HTML_FORMAT.
     * @var int
     */
    protected int $contentformat;

    /**
     * Page css style code.
     * @var string
     */
    protected string $css;

    /**
     * The css code after minification.
     * @var string
     */
    protected string $minifiedcss;

    /**
     * Page js code.
     * @var string
     */
    protected string $js;

    /**
     * The js code after minification.
     * @var string
     */
    protected string $minifiedjs;

    /**
     * The page exists or not.
     * @var bool
     */
    protected bool $exist;

    /**
     * Page visibility.
     * @var int
     */
    protected int $visible;

    /**
     * Page parent id.
     * @var int
     */
    protected int $parent;

    /**
     * Page layout.
     * @var string
     */
    protected string $layout;

    /**
     * Page context.
     * @var context\page
     */
    public context\page $context;

    /**
     * The moodle page usually the global $PAGE.
     * @var moodle_page
     */
    protected moodle_page $page;
    /**
     * The output renderer
     * @var \core\output\core_renderer
     */
    protected renderer_base $output;
    /**
     * Page url.
     * @var url
     */
    public url $url;

    /**
     * Extra content to be displayed after the main content.
     * @var string
     */
    public string $after = '';

    /**
     * Extra content to be displayed before the main content.
     * @var string
     */
    public string $pre = '';

    /**
     * The meta data of the page in the current language, see get_meta().
     * @var array|null
     */
    protected ?array $meta = null;

    /**
     * array of cached instances.
     * @var self[]
     */
    protected static $cached = [];
    /**
     * prepare to serve the page by check the slashed arguments and page existence.
     * @param \stdClass|int|null $page
     * @param bool               $loadcontent
     */
    public function __construct(int|stdClass|null $page = null, bool $loadcontent = true) {
        if (is_number($page) && $page > 0) {
            global $DB;
            $fields = '*';

            if (!$loadcontent) {
                $fields = 'id, shortname, header, pnav, snav, visible, parent, layout, path';
            }

            $page = $DB->get_record('local_pg_pages', ['id' => $page], $fields);
        }

        if (empty($page)) {
            $this->construct_from_args();

            return;
        }

        if (is_object($page)) {
            foreach ($page as $key => $value) {
                if (property_exists($this, $key)) {
                    // Text columns (css, js...) may be null in the database.
                    if ($value === null) {
                        $type = (new \ReflectionProperty($this, $key))->getType();
                        if ($type instanceof \ReflectionNamedType && !$type->allowsNull() && $type->getName() === 'string') {
                            $value = '';
                        }
                    }
                    $this->$key = $value;
                }
            }

            if (!isset($this->exist)) {
                $this->exist = true;
            }

            if (empty($this->args)) {
                $this->args = [$page->shortname];
            }

            return;
        }

        $this->exist = false;
        $this->args  = [];
    }

    /**
     * Magic getter
     * @param string $name
     */
    public function __get($name) {
        if ($name == 'title') {
            $name = 'header';
        }

        if (property_exists($this, $name)) {
            return $this->$name;
        }

        debugging('Property ' . $name . ' does not exist in class ' . self::class, DEBUG_DEVELOPER);
        return null;
    }

    /**
     * Set page.
     * @param moodle_page $page
     * @return void
     */
    public function set_page(moodle_page $page) {
        $this->page =& $page;
    }

    /**
     * Set output.
     * @param \core\output\core_renderer $output
     * @return void
     */
    public function set_renderer(renderer_base $output) {
        $this->output = $output;
    }
 
    /**
     * Return the instance of the current moodle page.
     * @return moodle_page
     */
    protected function get_moodle_page(): moodle_page {
        global $PAGE;
        if (!isset($this->page)) {
            $this->page =& $PAGE;
        }

        return $this->page;
    }

    /**
     * Get the output renderer.
     * @return \core\output\core_renderer
     */
    protected function get_output_renderer(): renderer_base {
        global $OUTPUT;
        if (!isset($this->page)) {
            $this->get_moodle_page();
        }

        if (!isset($this->output)) {
            $this->output = ($OUTPUT instanceof renderer_base) ? $OUTPUT : $this->page->get_renderer('core');
        }

        return $this->output;
    }
    /**
     * Get page shortname from slashed args.
     * @return array
     */
    protected static function get_args() {
        global $CFG;
        $fullme = qualified_me();
        $base = (new url('/local/pg/'))->get_path();
        if (strpos($fullme, $base) !== false) {
            $url = new url($fullme);
            $path = str_replace('\\', '/', $url->get_path());
            $path = substr($path, core_text::strlen($base));
            $args = explode('/', $path);
            $args = array_filter($args);
            if (!empty($args)) {
                return clean_param_array($args, PARAM_ALPHANUMEXT);
            }
        }

        require_once($CFG->libdir . '/configonlylib.php');
        $args = min_get_slash_argument();

        if (!empty($args)) {
            $args = explode('/', $args);
        } else {
            $args = [];

            if (!empty($_GET)) {
                foreach ($_GET as $key => $value) {
                    if ($value === '') {
                        $args = [...$args, ...explode('/', $key)];
                    } else {
                        if (stristr($key, '?')) {
                            $tosearch = explode('?', $key);
                        } else if (stristr($key, '&')) {
                            $tosearch = explode('&', $key);
                        }

                        if (!empty($tosearch)) {
                            $args = [...$args, ...explode('/', $tosearch[0])];
                            $_GET[$tosearch[1]] = $value;
                        }
                    }
                }
            }
        }

        foreach ($args as $key => $value) {
            $args[$key] = clean_param($value, PARAM_ALPHANUMEXT);

            if (empty($args[$key])) {
                unset($args[$key]);
            }
        }

        return array_values($args);
    }

    /**
     * Complete the construction of the class from the slashed arguments.
     * @return void
     */
    protected function construct_from_args() {
        $this->args  = array_values(self::get_args());
        $this->exist = $this->page_exists();
    }

    /**
     * Forget the instances made during this request, after a page changed.
     */
    public static function reset_static_cache(): void {
        static::$cached = [];
    }

    /**
     * Make an instance of this class.
     * @param  ?int  $pageid
     * @param  bool  $loadcontent load the page content, js, css or not
     * @param ?string $shortname if the shortname specified the id of the page will be ignored
     *                           in case if it is not existed in the cache.
     * @return serve
     */
    public static function make(?int $pageid = null, bool $loadcontent = true, ?string $shortname = null): self {
        global $DB;

        if ($pageid && !$shortname) {
            foreach (static::$cached as $page) {
                if (isset($page->id) && $page->id == $pageid) {
                    return $page;
                }
            }

            $shortname = $DB->get_field('local_pg_pages', 'shortname', ['id' => $pageid]);
        }

        if (empty($shortname)) {
            $args = self::get_args();

            $shortname = array_pop($args) ?? null;

            // Todo: get the page by its path.
            $path = "/{$shortname}";
            while ($parent = array_pop($args)) {
                $path = "/{$parent}{$path}";
            }
        }

        if ($shortname && isset(static::$cached[$shortname])) {
            return static::$cached[$shortname];
        }

        if (empty($shortname)) {
            // Page not exists.
            return new self();
        }

        $cache = \cache::make('local_pg', 'pages');
        $page  = $cache->get($shortname);

        if ($page) {
            if ($page instanceof self) {
                $page->load_current_lang_content(!$loadcontent);
                static::$cached[$shortname] = $page;
                return $page;
            }

            $instance = new self($page, $loadcontent);
            $instance->load_current_lang_content(!$loadcontent);

            return $instance;
        }

        // A page asked by its shortname (the router) is found in the database, not from the url of the request.
        if (!$pageid && !empty($shortname)) {
            $pageid = (int)$DB->get_field('local_pg_pages', 'id', ['shortname' => $shortname]);
        }

        $instance = new self($pageid ?: null, $loadcontent);

        // The cache is shared, a url naming no page must not fill it.
        if ($instance->page_exists()) {
            $cache->set($shortname, $instance);
        }

        $instance->load_current_lang_content(!$loadcontent);

        static::$cached[$shortname] = $instance;

        return $instance;
    }

    /**
     * Prepare the class object to be saved in cache.
     * @return stdClass
     */
    public function prepare_to_cache() {
        $data        = new stdClass();
        $data->args  = $this->args;
        $data->exist = $this->page_exists();

        if (!$data->exist) {
            return $data;
        }

        foreach ($this as $key => $value) {
            if (isset($data->$key)) {
                continue;
            }

            if ($key == 'url') {
                continue;
            }

            if (\is_object($value) || \is_array($value)) {
                continue;
            }

            $data->$key = $value;
        }

        return $data;
    }

    /**
     * Wake the class from cache.
     * @param  object $data
     * @return serve
     */
    public static function wake_from_cache($data) {
        return new self($data);
    }

    /**
     * Check if the page is visible to the current user.
     *
     * @param  bool $strict if true, throw exception if the page is not visible.
     * @throws required_capability_exception
     * @return bool
     */
    public function is_visible(bool $strict = false): bool {
        global $CFG;
        if (!isset($this->visible)) {
            // Should not happen.
            debugging('Page visibility is not set.', DEBUG_DEVELOPER);
            return false;
        }

        if ($this->get_page_shortname() === 'support') {
            if (!isset($CFG->supportavailability)
             || $CFG->supportavailability == CONTACT_SUPPORT_DISABLED
             || ($CFG->supportavailability == CONTACT_SUPPORT_AUTHENTICATED
                 && (!isloggedin() || isguestuser()))
            ) {
                return false;
            }
        }

        $visible = match($this->visible) {
            helper::PUBLIC       => true,
            helper::ALLOW_GUEST  => isloggedin(),
            helper::REQUIRE_AUTH => isloggedin() && !isguestuser(),
            helper::UNPUBLISHED  => has_capability('local/pg:viewhidden', $this->get_page_context()),
            default              => debugging("Incorrect page visibility const {$this->visible}.", DEBUG_DEVELOPER) && false,
        };

        if ($visible || !$strict) {
            return $visible;
        }

        throw new required_capability_exception($this->get_page_context(), 'local/pg:viewhidden', 'nopermissions', '');
    }

    /**
     * Set the page url.
     *
     * @param url $url
     */
    public function set_page_url(url $url): static {
        $this->url = $url;
        return $this;
    }

    /**
     * Get the page url.
     *
     * @return url
     */
    public function get_page_url(): url {
        if (isset($this->url)) {
            return $this->url;
        }

        $this->url = new url('/local/pg/p.php/' . $this->get_page_shortname());

        return $this->url;
    }

    /**
     * Get a routed url like https://example.com/local_pg/{shortname} if routing configured '$CFG->routerconfigured'
     * or https://example.com/r.php/local_pg/{shortname} if not configured.
     *
     * @throws coding_exception
     * @return url
     */
    public function get_routed_url(): url {
        if (!$this->page_exists()) {
            throw new coding_exception("Cannot get a routed url for non-existence page, should check existence first");
        }
        return \core\router\util::get_path_for_callable(
            callable: [\local_pg\route\controller\serve::class, 'serve_page'],
            params: ['shortname' => $this->get_page_shortname()],
        );
    }

    /**
     * Get a short link for the page.
     *
     * @throws coding_exception
     * @return url
     */
    public function get_shortlink() {
        global $DB;
        if (!$this->page_exists()) {
            throw new coding_exception("Cannot create a shortlink for non-existence page, should check existence first");
        }

        $params = [
            'component'  => 'local_pg',
            'userid'     => 0,
            'linktype'   => 'view',
            'identifier' => $this->id,
        ];

        // Get already existed shortlink if existed.
        $links = $DB->get_records('shortlink', $params, 'id DESC');
        if ($links) {
            return \core\router\util::get_path_for_callable(
                callable: [\core\route\shortlink::class, 'handle_public_shortlink'],
                params: ['shortcode' => reset($links)->shortcode],
            );
        }

        return \core\di::get(\core\shortlink::class)->create_shortlink(
            component: 'local_pg',
            linktype: 'view',
            identifier: $this->id,
            userid: 0,
            minlength: 2,
            maxlength: 5,
        );
    }
    /**
     * Get the page shortname.
     *
     * @return string|null
     */
    public function get_page_shortname(): ?string {
        if (isset($this->shortname)) {
            return $this->shortname;
        }

        if (empty($this->args)) {
            return null;
        }

        return end($this->args);
    }

    /**
     * Check if the page exists.
     *
     * @return bool
     */
    public function page_exists(): bool {
        global $DB, $ME;
        if (isset($this->exist)) {
            return $this->exist;
        }

        if (empty($this->args)) {

            if ($path = stristr((string) $ME, '/local/pg/')) {
                if (!$id = optional_param('id', null, PARAM_INT)) {
                    $id = optional_param('page', null, PARAM_INT);
                }

                if ($id) {
                    $page = $DB->get_record('local_pg_pages', ['id' => $id]);

                    if ($page) {
                        $this->args = [$page->shortname];
                    }
                } else {
                    $args = core_text::substr($path, core_text::strlen('/local/pg/'));
                    $this->args = array_values(array_filter(explode('/', $args)));
                }

                if (empty($this->args)) {
                    return false;
                }
            }
        }

        if (empty($page) && ($shortname = $this->get_page_shortname())) {
            $page = $DB->get_record('local_pg_pages', ['shortname' => $shortname]);
        }

        if (!empty($page)) {
            foreach ($page as $key => $value) {
                if (property_exists($this, $key)) {
                    $this->$key = $value;
                }
            }

            return true;
        }

        return false;
    }

    /**
     * Get the page title.
     *
     * @return string
     */
    public function get_title(): string {
        if (!$this->multilangloaded) {
            $this->load_current_lang_content(true);
        }
        return format_string($this->header, true, ['context' => $this->get_page_context()]);
    }

    /**
     * The meta data set for the page, in the current language when translated.
     *
     * Used by theme_seo for the description, keywords and share image tags.
     *
     * @return array{description: string, keywords: string[], image: ?string} plain texts and an absolute image url
     */
    public function get_meta(): array {
        global $DB;

        if ($this->meta !== null) {
            return $this->meta;
        }

        $meta = ['description' => '', 'keywords' => [], 'image' => null];
        if (!$this->page_exists() || empty($this->id)) {
            return $this->meta = $meta;
        }

        $record = $DB->get_record('local_pg_pages', ['id' => $this->id], 'id, metadescription, metakeywords, metaimage');
        if (!$record) {
            return $this->meta = $meta;
        }

        $description = (string)$record->metadescription;
        $keywords    = (string)$record->metakeywords;

        // A translation replaces each text it has.
        $lang = current_language();
        $langs = array_unique([...get_string_manager()->get_language_dependencies($lang), $lang]);
        [$langin, $params] = $DB->get_in_or_equal($langs, SQL_PARAMS_NAMED);
        $translations = $DB->get_records_select(
            'local_pg_langs',
            "pageid = :pageid AND lang $langin",
            ['pageid' => $this->id] + $params,
            'id ASC',
            'id, lang, metadescription, metakeywords'
        );
        // Dependencies first, then the exact language.
        uasort($translations, fn($a, $b) => ($a->lang === $lang) <=> ($b->lang === $lang));
        foreach ($translations as $translation) {
            if (trim((string)$translation->metadescription) !== '') {
                $description = $translation->metadescription;
            }
            if (trim((string)$translation->metakeywords) !== '') {
                $keywords = $translation->metakeywords;
            }
        }

        $meta['description'] = trim(preg_replace('/\s+/u', ' ', $description));
        $meta['keywords'] = helper::split_keywords($keywords);

        $image = trim((string)$record->metaimage);
        if ($image !== '') {
            global $CFG;
            require_once($CFG->libdir . '/filelib.php');
            $image = file_rewrite_pluginfile_urls(
                $image,
                'pluginfile.php',
                $this->get_page_context()->id,
                'local_pg',
                helper::CONTENT_FILEAREA,
                $this->id
            );
            try {
                $meta['image'] = (new url($image))->out(false);
            } catch (\moodle_exception $e) {
                debugging("Invalid share image of page {$this->id}: {$e->getMessage()}", DEBUG_DEVELOPER);
            }
        }

        return $this->meta = $meta;
    }

    /**
     * Load the content, css, js from the database.
     * @return static
     */
    protected function load_content(): static {
        global $DB;
        $page = $DB->get_record('local_pg_pages', ['id' => $this->id]);

        if ($page) {
            $this->content       = $page->content;
            $this->contentformat = $page->contentformat;
            $this->css           = $page->css;
            $this->js            = $page->js;
        }
        return $this->load_current_lang_content();
    }

    /**
     * Load content according to the current language.
     * @param bool $titleonly if to only load the title without the content
     * @return static
     */
    public function load_current_lang_content(bool $titleonly = false): static {
        global $DB;
        if (!$this->page_exists()) {
            return $this;
        }

        $lang = current_language();
        $strman = get_string_manager();

        $parents = [];
        if (method_exists($strman, 'get_language_dependencies')) {
            $parents = $strman->get_language_dependencies($lang);
        }

        $langs = array_unique([...$parents, $lang]);
        [$langin, $langparams] = $DB->get_in_or_equal($langs, SQL_PARAMS_NAMED);

        $fields = 'id, header, lang';
        $notnullconditions = 'pl.header IS NOT NULL';
        if (!$titleonly) {
            $fields .= ', content';
            $notnullconditions .= ' OR pl.content IS NOT NULL';
        }

        $sql = "SELECT $fields
                FROM {local_pg_langs} pl
                WHERE pl.lang $langin
                  AND pl.pageid = :pageid
                  AND ($notnullconditions)
                  ORDER BY pl.header DESC, pl.id DESC";
        $params = ['pageid' => $this->id] + $langparams;
        $result = $DB->get_records_sql($sql, $params);

        $contentfound = false;
        $headerfound = false;
        foreach ($result as $row) {
            if (!empty($row->header) && (!$headerfound || $row->lang == $lang)) {
                $headerfound = true;
                $this->header = $row->header;
            }

            if (!empty($row->content) && (!$contentfound || $row->lang == $lang)) {
                $contentfound = true;
                $this->content = $row->content;
                $this->langid = $row->id;
                unset($this->formattedcontent);
            }
        }
        $this->multilangloaded = true;

        return $this;
    }
    /**
     * Get the page content.
     *
     * @return string
     */
    public function get_formatted_content() :string {
        global $CFG;

        if (isset($this->formattedcontent)) {
            return $this->pre . $this->formattedcontent . $this->after;
        }

        require_once($CFG->libdir . '/filelib.php');

        if (!isset($this->content)) {
            $this->load_content();
        }

        $this->set_page_context();

        $content = file_rewrite_pluginfile_urls(
            $this->content,
            'pluginfile.php',
            $this->get_page_context()->id,
            'local_pg',
            empty($this->langid) ? helper::CONTENT_FILEAREA : helper::CUSTOMLANG_FILEAREA,
            empty($this->langid) ? $this->id : $this->langid
        );
        self::render_content($content);

        $options = ['context' => $this->get_page_context(), 'noclean' => true];
        $this->formattedcontent = images::add_lazy_loading(blocks\manager::render_placeholders(
            format_text($content, $this->contentformat, $options),
            false,
            $this->get_output_renderer()
        ));

        return $this->pre . $this->formattedcontent . $this->after;
    }

    /**
     * Render the contents as if it is from a mustache file to replace strings, userdate and others.
     * @param  string $content
     * @param  array  $context
     * @return void
     */
    public static function render_content(string &$content, array $context = []): void {
        global $USER, $SITE;
        $mustache = mustache::get_mustache();

        $context = [
            'sitename'     => format_string($SITE->fullname),
            'userfullname' => @fullname($USER) ?? get_string('guest'),
        ] + $context;
        $content = $mustache->render($content, $context);
    }

    /**
     * Get the records of the children pages.
     * @return stdClass[]
     */
    public function get_children_pages(): array {
        global $DB;
        $sort     = 'path ASC, id ASC';
        $fields   = 'id, shortname, header, visible';
        $children = $DB->get_records('local_pg_pages', ['parent' => $this->id], $sort, $fields);

        return $children;
    }

    /**
     * Get the parent page record.
     * @return ?stdClass
     */
    public function get_parent_page(): ?stdClass {
        global $DB;

        if (empty($this->parent)) {
            return null;
        }

        return $DB->get_record('local_pg_pages', ['id' => $this->parent], 'id, shortname, header, path, visible');
    }

    /**
     * Get the minified css code.
     *
     * @return string
     */
    public function get_minified_css(): string {
        if (isset($this->minifiedcss)) {
            return $this->minifiedcss;
        }

        if (!isset($this->css)) {
            $this->load_content();
        }

        try {
            $minifier = new \core_minify();
            $css      = (string)$this->css;
            // A closing brace without its opening one would end the rule of the page and style the whole site.
            $depth = 0;
            $balanced = true;
            foreach (str_split($css) as $char) {
                if ($char === '{') {
                    $depth++;
                } else if ($char === '}' && --$depth < 0) {
                    $balanced = false;
                    break;
                }
            }
            if (!$balanced || $depth !== 0) {
                throw new \invalid_parameter_exception('Unbalanced braces in the css of the page');
            }
            $css      = '.local-pg-' . $this->get_page_shortname() . '{' . $css . '}';
            $out      = $minifier->css($css);

            // The minifier gave up: keep the css as it is.
            if ($out === '' || strlen($out) > strlen($css)) {
                $out = $css;
            }
        } catch (\Throwable $e) {
            $out = '';
        }
        $this->minifiedcss = $out;

        return $out;
    }

    /**
     * Get the minified js code.
     *
     * @return string
     */
    public function get_minified_js(): string {
        if (isset($this->minifiedjs)) {
            return $this->minifiedjs;
        }

        if (!isset($this->js)) {
            $this->load_content();
        }

        try {
            $minifier = new \core_minify();
            $out      = $minifier->js($this->js);

            if (strlen($out) > strlen($this->js)) {
                $out = '';
            }
        } catch (\Throwable $e) {
            $out = '';
        }
        $this->minifiedjs = $out;

        return $out;
    }

    /**
     * Get the page context.
     *
     * @return context\page
     */
    public function get_page_context(): context\page {
        if (!isset($this->context)) {
            $this->context = context\page::instance($this->id, MUST_EXIST);
        }

        return $this->context;
    }

    /**
     * Inject the js into the page.
     * @return static
     */
    protected function inject_js(): static {
        $this->get_moodle_page();
        $mpage = $this->page;
        $js = $this->get_minified_js();

        if (!empty($js)) {
            $mpage->requires->js_init_code($js, true);
        }
        return $this;
    }

    /**
     * Inject the css code into the header of the page.
     * @return static
     */
    protected function inject_css(): static {
        $this->get_moodle_page();
        $mpage = $this->page;
        $css = $this->get_minified_css();

        if (!empty($css)) {
            $cssjson = json_encode($css, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
            $injector = <<<JS
                var style = document.createElement('style');
                style.textContent = {$cssjson};
                document.head.appendChild(style);
            JS;
            $mpage->requires->js_init_code($injector, false);
        }
        return $this;
    }

    /**
     * Set a pre-content to be displayed before the page main content.
     * @param  string $pre
     * @param  bool   $format either to format the pre content or add it raw.
     * @return static
     */
    public function set_pre_content(string $pre, bool $format = false): static {
        $this->pre = $format ? format_text($pre, FORMAT_MOODLE, ['context' => $this->get_page_context()]) : $pre;
        return $this;
    }

    /**
     * Set extra content to be displayed after the page main contents.
     * @param  string $after
     * @param  bool   $format either to format the after content or add it raw.
     * @return static
     */
    public function set_after_content(string $after, bool $format = false): static {
        $this->after = $format ? format_text($after, FORMAT_MOODLE, ['context' => $this->get_page_context()]) : $after;

        return $this;
    }

    /**
     * Render the content of the page in a html box
     * without tempering the $PAGE or sending headers...
     * @return string
     */
    public function out_content_only(): string {

        if (!$this->is_visible()) {
            return '';
        }

        $output = $this->get_output_renderer();

        $this->inject_js();
        $this->inject_css();

        $out = $output->heading($this->get_title(), 4);
        $out .= $this->get_formatted_content();

        foreach ($this->get_children_pages() as $child) {
            $serve = new self($child, false);

            if ($serve->is_visible()) {
                $url = $serve->get_page_url();
                $out .= html_writer::empty_tag('hr');
                $out .= html_writer::link($url, $output->heading($serve->get_title(), 5));
            }
        }

        return $output->box($out, 'generalbox local-pg local-pg-' . $this->get_page_shortname());
    }

    /**
     * Set the context to this page context.
     * @return static
     */
    public function set_page_context(): static {
        $this->get_moodle_page();
        $this->page->set_context($this->get_page_context());
        return $this;
    }

    /**
     * Prepare the page by setting up title, heading, url
     * context and required js and css.
     * @return serve
     */
    public function setup_the_page(): static {
        $this->get_moodle_page();
        $mpage = $this->page;
        $mpage->add_body_class('local-pg-' . $this->get_page_shortname());

        $this->set_page_context();
        $mpage->set_url($this->get_page_url());

        $mpage->set_pagelayout($this->layout);

        $mpage->set_title($this->get_title());
        $mpage->set_heading($this->get_title());

        $thisnode = $mpage->navigation->find('page-' . $this->get_page_shortname(), null);
        // Pages hidden from navigation (unpublished ones for example) have no node.
        if ($thisnode) {
            $thisnode->make_active();
            $thisnode->action = null;
        }

        $mpage->has_navbar();
        $mpage->navbar->ignore_active();

        if ($parent = $this->get_parent_page()) {
            $parentnode = $mpage->navbar->add(
                $parent->header,
                new url('/local/pg/index.php/' . $parent->shortname),
                \navbar::TYPE_CUSTOM,
                $parent->shortname,
                'page-' . $parent->shortname
            );
        } else {
            $parentnode = &$mpage->navbar;
        }

        $parentnode->add(
            $this->get_title(),
            $this->get_page_url(),
            \navbar::TYPE_CUSTOM,
            $this->get_page_shortname(),
            'page-' . $this->get_page_shortname()
        )->make_active();

        if ($this->pnav) {
            while ($active = $mpage->primarynav->find_active_node()) {
                $active->make_inactive();
            }

            $mpage->primarynav->find('page-' . $this->get_page_shortname(), null)?->make_active();
        }

        $this->inject_js();
        $this->inject_css();

        return $this;
    }

    /**
     * Print the whole page content including header and footer.
     * @return void
     */
    public function print_content(): void {
        $this->get_moodle_page();
        $mpage = $this->page;

        $output = $this->get_output_renderer();

        // Build the content before any output, so blocks inside it (like collector forms)
        // can still redirect after handling a submission.
        $content = $this->get_formatted_content();

        echo $output->header();

        if ($mpage->user_is_editing()) {
            $hasbuttons = false;

            if (has_capability('local/pg:add', \context_system::instance())) {
                $editurl = new url('/local/pg/edit.php');
                echo $output->single_button(
                    $editurl,
                    get_string('addpage', 'local_pg'),
                    'get',
                    ['type' => single_button::BUTTON_INFO]
                );
                $hasbuttons = true;
            }

            if (has_capability('local/pg:edit', $this->get_page_context())) {
                $editurl = new url('/local/pg/edit.php', ['id' => $this->id]);
                echo $output->single_button(
                    $editurl,
                    get_string('editpage', 'local_pg'),
                    'get',
                    ['type' => single_button::BUTTON_WARNING]
                );
                $designurl = new url('/local/pg/design.php', ['id' => $this->id]);
                if (!empty($this->langid)) {
                    $designurl->param('lang', current_language());
                }
                echo $output->single_button(
                    $designurl,
                    get_string('visualeditor', 'local_pg'),
                    'get',
                    ['type' => single_button::BUTTON_PRIMARY]
                );
                $hasbuttons = true;
            }

            if (has_capability('local/pg:delete', $this->get_page_context())) {
                $deleteurl = new url('/local/pg/delete.php', ['id' => $this->id]);
                echo $output->single_button(
                    $deleteurl,
                    get_string('deletepage', 'local_pg'),
                    'get',
                    ['type' => single_button::BUTTON_DANGER]
                );
                $hasbuttons = true;
            }

            if (has_capability('moodle/role:assign', $this->get_page_context())) {
                $params = ['contextid' => $this->get_page_context()->id, 'returnurl' => $this->get_page_url()];
                $contextname = $this->get_page_context()->get_context_name();
                echo html_writer::empty_tag('br');
                echo html_writer::link(
                    new url('/admin/roles/assign.php', $params),
                    get_string('assignrolesin', 'core_role', $contextname)
                );
            }

            if (has_capability('moodle/role:review', $this->get_page_context())) {
                $params ??= ['contextid' => $this->get_page_context()->id, 'returnurl' => $this->get_page_url()];
                echo html_writer::empty_tag('br');
                echo html_writer::link(
                                       new url('/admin/roles/permissions.php', $params),
                                       get_string('permissions', 'core_role')
                                    );
            }

            if ($hasbuttons) {
                echo html_writer::empty_tag('hr');
            }
        }

        echo $content;

        foreach ($this->get_children_pages() as $child) {
            $serve = new self($child, false);

            if ($serve->is_visible()) {
                $url = $serve->get_page_url();
                echo html_writer::empty_tag('hr');
                echo html_writer::link($url, $output->heading($serve->get_title(), 4));
            }
        }
        echo $output->footer();
    }

    /**
     * Same as print content but with return.
     * @return bool|string
     */
    public function out(): string {
        ob_start();
        $this->print_content();
        return ob_get_clean();
    }

    /**
     * Serve the page.
     */
    public function serve(): void {
        $this->check_access();

        $this->setup_the_page()->print_content();

        die;
    }

    /**
     * Use the routed address as the address of the page, so a page served by the router is one page for
     * search engines and not a copy of the page of index.php.
     *
     * @return static
     */
    public function use_routed_url(): static {
        $this->url = $this->get_routed_url();
        return $this;
    }

    /**
     * Everything to check before the page is shown: the pages that have an address of their own, the login of
     * guests and the visibility.
     *
     * Shared by index.php and the router.
     *
     * @return void
     * @throws required_capability_exception when the user cannot see the page
     */
    public function check_access(): void {
        global $CFG;

        if ($this->get_page_shortname() === 'faq') {
            $fullme = (new url(qualified_me()))->out_omit_querystring();

            if (!stristr($fullme, $CFG->wwwroot . '/local/pg/faq.php')) {
                redirect(new url('/local/pg/faq.php'));
            }
        }

        if ($this->get_page_shortname() === 'support') {
            $fullme = (new url(qualified_me()))->out_omit_querystring();

            if (!stristr($fullme, $CFG->wwwroot . '/local/pg/support.php')) {
                redirect(new url('/local/pg/support.php'));
            }
        }

        // A site that logs guests in automatically does it for visitors and bots of the pages that are not public
        // too, like any Moodle page that needs a login: the guest user sees the pages for guests, and is sent
        // to the login page by the others.
        if (!isloggedin() && $this->visible != helper::PUBLIC && !empty($CFG->autologinguests)) {
            require_login(null, true);
        }

        // Throw exception if page is not visible to the current user.
        $this->is_visible(true);
    }
}
