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
 * Visual page editor (VvvebJS).
 *
 * The editor is a full screen application with its own Bootstrap build, so it is printed
 * as its own document instead of inside the theme. The page itself is loaded from canvas.php.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

$id = required_param('id', PARAM_INT);
$lang = optional_param('lang', '', PARAM_LANG);

require_login();

$editor = new local_pg\editor\content($id, $lang);
$context = $editor->get_context();
require_capability('local/pg:edit', $context);
$page = $editor->get_page();

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/pg/design.php', ['id' => $id, 'lang' => $lang]));

$base = new moodle_url('/local/pg/vvvebjs/');
$version = get_config('local_pg', 'version');
$fileparams = ['id' => $id, 'lang' => $lang, 'sesskey' => sesskey()];

// The pages of the site the user can edit, for the pages list of the editor.
$pages = [];
$systemcontext = context_system::instance();
$canadd = has_capability('local/pg:add', $systemcontext);
foreach ($DB->get_records('local_pg_pages', null, 'path ASC, id ASC', 'id, shortname, header, layout', 0, 300) as $record) {
    $pagecontext = \local_pg\context\page::instance($record->id, IGNORE_MISSING);
    if (!$pagecontext || !has_capability('local/pg:edit', $pagecontext)) {
        continue;
    }
    $pages[] = [
        'id'        => (int)$record->id,
        'title'     => format_string($record->header),
        'current'   => (int)$record->id === $id,
        'editurl'   => (new moodle_url('/local/pg/design.php', ['id' => $record->id, 'lang' => $lang]))->out(false),
        'settingsurl' => (new moodle_url('/local/pg/edit.php', ['id' => $record->id]))->out(false),
        'viewurl'   => local_pg\serve::make($record->id, false)->get_page_url()->out(false),
        'deleteurl' => has_capability('local/pg:delete', $pagecontext)
            ? (new moodle_url('/local/pg/delete.php', ['id' => $record->id]))->out(false) : '',
    ];
}

$meta = $editor->get_meta();
$editlang = $lang ?: current_language();
$strman = get_string_manager();
$str = fn(string $identifier, string $component = 'local_pg') => get_string($identifier, $component);

$config = [
    'wwwroot'   => $CFG->wwwroot,
    'sesskey'   => sesskey(),
    'pageid'    => $id,
    'lang'      => $lang,
    'dir'       => $strman->get_string('thisdirection', 'langconfig', null, $editlang),
    'title'     => format_string($meta['title']),
    'sitename'  => format_string(get_site()->shortname),
    'meta'      => $meta,
    'blocks'    => local_pg\blocks\manager::export_for_editor(),
    'seoavailable' => local_pg\external\analyse_draft::is_available(),
    'page'      => [
        'shortname' => $page->shortname,
        'header'    => format_string($page->header),
        'layout'    => $page->layout,
        'css'       => (string)$page->css,
        'js'        => (string)$page->js,
        // The css, js and layout belong to the page, not to a language.
        'cansettings' => $lang === '',
    ],
    'layouts'   => local_pg\helper::get_layout_options(),
    'pages'     => $pages,
    'addurl'    => $canadd ? (new moodle_url('/local/pg/edit.php'))->out(false) : '',
    'previewurl' => (new moodle_url('/local/pg/preview.php'))->out(false),
    'templates' => local_pg\templates::can_use($context) ? local_pg\templates::export_for_editor() : [],
    'canmanagetemplates' => local_pg\templates::can_manage(),
    'canvasurl' => (new moodle_url('/local/pg/canvas.php', ['id' => $id, 'lang' => $lang]))->out(false),
    'pageurl'   => local_pg\serve::make($id, false)->get_page_url()->out(false),
    'returnurl' => (new moodle_url('/local/pg/edit.php', ['id' => $id]))->out(false),
    'mediapath' => $editor->get_files_baseurl(),
    'scanurl'   => (new moodle_url('/local/pg/editor_files.php', $fileparams + ['action' => 'scan']))->out(false),
    'uploadurl' => (new moodle_url('/local/pg/editor_files.php', $fileparams + ['action' => 'upload']))->out(false),
    'strings'   => [
        'saved'      => get_string('editorsaved', 'local_pg'),
        'savefailed' => get_string('editorsavefailed', 'local_pg'),
        'save'       => get_string('save'),
        'close'      => get_string('closebuttontitle'),
        'back'       => $str('editorback'),
        'addpage'    => $str('addpage'),
        'pages'      => $str('pages'),
        'edit'       => get_string('edit'),
        'view'       => get_string('view'),
        'delete'     => get_string('delete'),
        'preview'    => get_string('preview'),
        'layout'     => $str('editorlayout'),
        'layouthelp' => $str('editorlayouthelp'),
        'advanced'   => $str('editoradvanced'),
        'advancedhelp' => $str('editoradvancedhelp'),
        'pagesettings' => $str('editorpagesettings'),
        'css'        => $str('css'),
        'js'         => $str('js'),
        'unsaved'    => $str('editorunsaved'),
        'default'    => get_string('default'),
        'none'       => get_string('none'),
        'all'        => get_string('all'),
        'top'        => $str('editortop'),
        'bottom'     => $str('editorbottom'),
        'start'      => $str('editorstart'),
        'center'     => $str('editorcenter'),
        'end'        => $str('editorend'),
        'hidden'     => $str('editorhidden'),
        'bootstrap'  => $str('editorbootstrap'),
        'breakpoint' => $str('editorbreakpoint'),
        'allsizes'   => $str('editorallsizes'),
        'padding'    => $str('editorpadding'),
        'paddingx'   => $str('editorpaddingx'),
        'paddingy'   => $str('editorpaddingy'),
        'margintop'  => $str('editormargintop'),
        'marginbottom' => $str('editormarginbottom'),
        'display'    => $str('editordisplay'),
        'textalign'  => $str('editortextalign'),
        'textcolour' => $str('editortextcolour'),
        'background' => $str('editorbackground'),
        'fontsize'   => $str('editorfontsize'),
        'fontweight' => $str('editorfontweight'),
        'border'     => $str('editorborder'),
        'bordercolour' => $str('editorbordercolour'),
        'rounded'    => $str('editorrounded'),
        'shadow'     => $str('editorshadow'),
        'width'      => $str('editorwidth'),
        'seo'        => $str('editorseo'),
        'metatitle'  => $str('metatitle'),
        'metadescription' => $str('metadescription'),
        'metakeywords' => $str('metakeywords'),
        'metakeywordshelp' => $str('metakeywords_help'),
        'metaimage'  => $str('metaimage'),
        'metaimagehelp' => $str('metaimage_help'),
        'serppreview' => $str('serppreview'),
        'socialpreview' => $str('socialpreview'),
        'noimage'    => $str('noshareimage'),
        'seoscore'   => $str('seoscore'),
        'seogroup_seo' => $str('seogroup_seo'),
        'seogroup_aeo' => $str('seogroup_aeo'),
        'seogroup_geo' => $str('seogroup_geo'),
        'analyse'    => $str('seoanalyse'),
        'characters' => $str('charactercount'),
        'titlerange' => $str('titlerange'),
        'descriptionrange' => $str('descriptionrange'),
        'wordcount'  => $str('wordcount'),
        'focuskeyword' => $str('focuskeyword'),
        'saveastemplate' => $str('saveastemplate'),
        'templatename' => $str('templatename'),
        'templatetype' => $str('templatetype'),
        'templatetype_page' => $str('templatetype_page'),
        'templatetype_section' => $str('templatetype_section'),
        'templatetype_block' => $str('templatetype_block'),
        'templatereplace' => $str('templatereplace'),
        'templatesaved' => $str('templatesaved'),
        'templatebuiltin' => $str('templatebuiltin'),
        'savedtemplates' => $str('savedtemplates'),
    ],
];

$html = file_get_contents(__DIR__ . '/vvvebjs/editor.html');
$html = str_replace('<base href="">', '<base href="' . s($base->out(false)) . '">', $html);
$html = str_replace('<title>VvvebJs</title>', '<title>' . s(get_string('visualeditor', 'local_pg') . ': ' . $config['title']) . '</title>', $html);
$html = str_replace('<html lang="en"', '<html lang="' . s(current_language()) . '"', $html);

$scripts = [
    'js/popper.min.js',
    'js/bootstrap.min.js',
    'libs/builder/builder.js',
    'libs/builder/undo.js',
    'libs/builder/inputs.js',
    'libs/media/media.js',
    'libs/builder/plugin-media.js',
    'libs/coloris/coloris.js',
    'libs/builder/plugin-coloris.js',
    'libs/builder/components-common.js',
    'local_pg_components.js',
    'libs/builder/components-html.js',
    'libs/builder/components-bootstrap5.js',
    'libs/autocomplete/autocomplete.js',
    'local_pg_seo.js',
    'local_pg_templates.js',
    'local_pg_page.js',
    'local_pg.js',
];

$out = html_writer::empty_tag('link', ['rel' => 'stylesheet', 'href' => 'libs/media/media.css?v=' . $version]);
$out .= html_writer::empty_tag('link', ['rel' => 'stylesheet', 'href' => 'libs/coloris/coloris.min.css?v=' . $version]);
$out .= html_writer::script('window.localPgEditor = ' . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP) . ';'
    . 'window.mediaPath = localPgEditor.mediapath;'
    . 'var mediaScanUrl = localPgEditor.scanurl, uploadUrl = localPgEditor.uploadurl;');
foreach ($scripts as $script) {
    $out .= html_writer::script('', $script . '?v=' . $version);
}

@header('Content-Type: text/html; charset=utf-8');
echo $html, $out, '</body></html>';
