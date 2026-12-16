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

/**
 * The page as it looks on the site, loaded inside the visual editor.
 *
 * Everything around the content (header, navigation, blocks, footer) comes from the
 * page's own layout and the site theme. Only the content wrapper is editable.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

$id = required_param('id', PARAM_INT);
$lang = optional_param('lang', '', PARAM_LANG);
$layout = optional_param('layout', '', PARAM_ALPHANUMEXT);

require_login();

$editor = new local_pg\editor\content($id, $lang);
$context = $editor->get_context();
require_capability('local/pg:edit', $context);
$page = $editor->get_page();

if ($lang !== '') {
    // Show the page in the language being edited, so right-to-left languages render as such.
    force_current_language($lang);
}

$serve = local_pg\serve::make($id, false);
$title = $serve->load_current_lang_content(true)->get_title();

$PAGE->set_context($context);
// The editor can try another layout before it is saved.
if ($layout === '' || !array_key_exists($layout, local_pg\helper::get_layout_options())) {
    $layout = $page->layout;
}
$PAGE->set_url(new moodle_url('/local/pg/canvas.php', ['id' => $id, 'lang' => $lang, 'layout' => $layout]));
$PAGE->set_pagelayout($layout);
$PAGE->set_title($title);
$PAGE->set_heading($title);
$PAGE->add_body_class('local-pg-' . $page->shortname);
$PAGE->add_body_class('local-pg-canvas');
$PAGE->set_cacheable(false);

echo $OUTPUT->header();

// Links and forms must not take the canvas away from the page. Runs before any other script.
echo html_writer::script(<<<JS
    document.addEventListener('click', function(e) {
        if (e.target.closest && e.target.closest('a[href], button[type=submit], input[type=submit]')) {
            e.preventDefault();
        }
    }, true);
    document.addEventListener('submit', function(e) {
        e.preventDefault();
    }, true);
JS);

// An empty page still needs room to drop components into.
// The SEO panel of theme_seo is not part of the page.
// Blocks are filled by the server, their inside is not editable: a click selects the block.
echo html_writer::tag('style', '#local-pg-editable{min-height:50vh}.theme-seo-manager-container{display:none!important}'
    . '#local-pg-editable [data-local-pg-block]{min-height:3rem;outline:1px dashed var(--bs-secondary,#6c757d);outline-offset:2px}'
    . '#local-pg-editable [data-local-pg-block]>*{pointer-events:none;user-select:none}');
// The css of the page, the editor replaces it while the css is edited (advanced editing).
echo html_writer::tag('style', $serve->get_minified_css(), ['id' => 'local-pg-page-css']);

// The same box the real page is shown in, so the theme styles it the same way.
echo $OUTPUT->box_start(
    'generalbox local-pg local-pg-editable local-pg-' . $page->shortname,
    'local-pg-editable',
    ['lang' => current_language(), 'dir' => get_string('thisdirection', 'langconfig')]
);
echo local_pg\blocks\manager::render_placeholders($editor->get_editable_html(), true);
echo $OUTPUT->box_end();

echo $OUTPUT->footer();
