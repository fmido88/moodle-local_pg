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

namespace local_pg\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use html_writer;
use local_pg\blocks\manager;
use local_pg\editor\content;
use local_pg\helper;

/**
 * Live SEO score of the page being edited, with the analyzer of theme_seo.
 *
 * Only the checks about the texts of the page are run on the unsaved content,
 * nothing is stored: the full analysis of the saved page is in the SEO report of theme_seo.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class analyse_draft extends external_api {
    /** The checks that make sense on a draft, the others need the published page. */
    public const CHECKS = [
        'title_length', 'description_length',
        'focus_keyword', 'keyword_in_title', 'keyword_in_description', 'keyword_in_intro',
        'keyword_density', 'keyword_in_headings', 'secondary_keywords',
        'content_length', 'headings', 'heading_order', 'readability', 'images_alt', 'links',
        // Answer engines and generative engines.
        'aeo_question_headings', 'aeo_direct_answers', 'aeo_answer_first', 'aeo_definition', 'aeo_concise',
        'aeo_lists_tables', 'geo_citations', 'geo_evidence', 'geo_chunks',
    ];

    /**
     * Whether the analyzer of theme_seo is available.
     * @return bool
     */
    public static function is_available(): bool {
        return class_exists(\theme_seo\analysis\analyzer::class) && class_exists(\theme_seo\analysis\page::class)
            && method_exists(\theme_seo\analysis\page::class, 'from_html')
            && method_exists(\theme_seo\analysis\analyzer::class, 'scores');
    }

    /**
     * Parameters.
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'pageid'      => new external_value(PARAM_INT, 'The page id'),
            'lang'        => new external_value(PARAM_LANG, 'The language variant, empty for the main content', VALUE_DEFAULT, ''),
            'content'     => new external_value(PARAM_RAW, 'The HTML of the content area'),
            'title'       => new external_value(PARAM_TEXT, 'The page title', VALUE_DEFAULT, ''),
            'description' => new external_value(PARAM_TEXT, 'The meta description', VALUE_DEFAULT, ''),
            'keywords'    => new external_value(PARAM_TEXT, 'Keywords separated by commas', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Analyse.
     * @param int $pageid
     * @param string $lang
     * @param string $content
     * @param string $title
     * @param string $description
     * @param string $keywords
     * @return array
     */
    public static function execute(int $pageid, string $lang, string $content, string $title = '',
            string $description = '', string $keywords = ''): array {
        global $PAGE;

        $params = self::validate_parameters(self::execute_parameters(),
            compact('pageid', 'lang', 'content', 'title', 'description', 'keywords'));

        $editor = new content($params['pageid'], $params['lang']);
        self::validate_context($editor->get_context());
        require_capability('local/pg:edit', $editor->get_context());

        if (!self::is_available()) {
            return ['available' => false, 'score' => 0, 'scorelevel' => 'poor', 'keyword' => '', 'wordcount' => 0,
                'title' => '', 'description' => '', 'url' => '', 'scores' => [], 'results' => []];
        }

        $lang = $params['lang'] ?: current_language();
        if ($params['lang'] !== '') {
            force_current_language($params['lang']);
        }

        $page = \local_pg\serve::make($params['pageid'], false);
        $url = $page->get_page_url()->out(false);
        $html = self::compose($params, $lang, $url, $PAGE->get_renderer('core'));

        $analysis = \theme_seo\analysis\page::from_html($html, $url);
        $analysis->code = 200;

        $results = [];
        foreach (\theme_seo\analysis\analyzer::get_checks() as $check) {
            // Only the checks of a draft run: the others need the published page, and some read the site.
            if (in_array($check->get_name(), self::CHECKS)) {
                $results[] = $check->run($analysis);
            }
        }
        $score = \theme_seo\analysis\analyzer::score($results);
        $scores = [];
        foreach (\theme_seo\analysis\analyzer::scores($results) as $group => $groupscore) {
            $scores[] = [
                'group'      => $group,
                'hasscore'   => $groupscore !== null,
                'score'      => (int)$groupscore,
                'scorelevel' => \theme_seo\analysis\analyzer::score_level((int)$groupscore),
            ];
        }

        $export = [];
        foreach ($results as $result) {
            $export[] = [
                'check'  => $result['check'],
                'group'  => $result['group'],
                'status' => $result['status'],
                'text'   => \theme_seo\analysis\analyzer::get_result_text($result),
            ];
        }

        return [
            'available'   => true,
            'score'       => $score,
            'scorelevel'  => \theme_seo\analysis\analyzer::score_level($score),
            'keyword'     => $analysis->get_focus_keyword(),
            'wordcount'   => $analysis->count_words(),
            'scores'      => $scores,
            'title'       => $analysis->title,
            'description' => $analysis->description,
            'url'         => $url,
            'results'     => $export,
        ];
    }

    /**
     * The document as the published page would be, for the analyzer.
     *
     * @param array $params
     * @param string $lang
     * @param string $url
     * @param \core\output\renderer_base $output
     * @return string
     */
    public static function compose(array $params, string $lang, string $url, \core\output\renderer_base $output): string {
        // The title as Moodle shows it, with the site name.
        $moodlepage = new \moodle_page();
        $moodlepage->set_title($params['title']);
        $title = $moodlepage->title;

        // The description the page would get: the one written, else the start of the content.
        $description = trim($params['description']);
        // Preview mode: no form handling inside a web service.
        $body = manager::render_placeholders($params['content'], true, $output);
        if ($description === '') {
            $description = shorten_text(trim(preg_replace('/\s+/u', ' ', html_to_text($body, 0, false))), 160);
        }
        $keywords = implode(', ', helper::split_keywords($params['keywords']));
        $dir = get_string_manager()->get_string('thisdirection', 'langconfig', null, $lang);

        $head = html_writer::tag('title', $title)
            . html_writer::empty_tag('meta', ['name' => 'description', 'content' => $description])
            . ($keywords !== '' ? html_writer::empty_tag('meta', ['name' => 'keywords', 'content' => $keywords]) : '')
            . html_writer::empty_tag('link', ['rel' => 'canonical', 'href' => $url]);

        return '<!DOCTYPE html>' . html_writer::tag('html',
            html_writer::tag('head', $head)
            . html_writer::tag('body', html_writer::tag('div', $body, ['id' => 'region-main'])),
            ['lang' => str_replace('_', '-', $lang), 'dir' => $dir]
        );
    }

    /**
     * Returns.
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'available'   => new external_value(PARAM_BOOL, 'Whether theme_seo can analyse pages'),
            'score'       => new external_value(PARAM_INT, 'Score 0-100'),
            'scorelevel'  => new external_value(PARAM_ALPHA, 'good, average or poor'),
            'keyword'     => new external_value(PARAM_TEXT, 'Focus keyword'),
            'wordcount'   => new external_value(PARAM_INT, 'Words of the content'),
            'title'       => new external_value(PARAM_TEXT, 'Title as search engines see it'),
            'description' => new external_value(PARAM_TEXT, 'Description as search engines see it'),
            'url'         => new external_value(PARAM_URL, 'The page url'),
            'scores'      => new external_multiple_structure(new external_single_structure([
                'group'      => new external_value(PARAM_ALPHA, 'seo, aeo or geo'),
                'hasscore'   => new external_value(PARAM_BOOL, 'The group has a score'),
                'score'      => new external_value(PARAM_INT, 'Score 0-100'),
                'scorelevel' => new external_value(PARAM_ALPHA, 'good, average or poor'),
            ])),
            'results'     => new external_multiple_structure(new external_single_structure([
                'check'  => new external_value(PARAM_ALPHANUMEXT, 'Check name'),
                'group'  => new external_value(PARAM_ALPHA, 'seo, aeo or geo'),
                'status' => new external_value(PARAM_ALPHA, 'good, warning, problem or info'),
                'text'   => new external_value(PARAM_TEXT, 'Explanation'),
            ])),
        ]);
    }
}
