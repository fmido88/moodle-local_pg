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

/**
 * TODO describe file preview
 *
 * @package    local_pg
 * @copyright  2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
use local_pg\context\page;
use local_pg\helper;
use local_pg\preview;

require('../../config.php');

require_login();

// The draft content is rendered without cleaning: only a post of the editor itself, with its sesskey, is accepted.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    throw new \core\exception\moodle_exception('invalidrequest', 'error');
}
require_sesskey();

$id = optional_param('id', null, PARAM_INT);
if ($id) {
    $context = page::instance($id, IGNORE_MISSING);
}

if (empty($context)) {
    $context = context_system::instance();
    require_capability('local/pg:add', $context);
} else {
    require_capability('local/pg:edit', $context);
}

// A new page has no id, and may have no name or content yet: preview what is there.
$params = [
    'shortname'     => optional_param('shortname', 'preview', PARAM_ALPHANUMEXT) ?: 'preview',
    'header'        => optional_param('header', '', PARAM_TEXT),
    'content'       => optional_param('content', '', PARAM_RAW_TRIMMED),
    'contentformat' => optional_param('contentformat', FORMAT_HTML, PARAM_INT),
    'css'           => optional_param('css', '', PARAM_RAW),
    'js'            => optional_param('js', '', PARAM_RAW),
    'layout'        => optional_param('layout', 'standard', PARAM_ALPHA) ?: 'standard',
];

// A new page started from a template: its editor is hidden, so the template is the content.
$template = optional_param('template', '', PARAM_RAW_TRIMMED);
if ($template !== '' && !$id) {
    if (!\local_pg\templates::can_use()) {
        throw new \core\exception\moodle_exception('nopermissions', 'error', '', get_string('templates', 'local_pg'));
    }
    if ($resolved = \local_pg\templates::resolve($template)) {
        $params['content'] = $resolved['html'];
        $params['contentformat'] = FORMAT_HTML;
        if (trim($params['css']) === '' && !empty($resolved['css'])) {
            $params['css'] = $resolved['css'];
        }
    }
}

if (!empty($params['css']) && !helper::validate_css($params['css'])) {
    die('Not a valid css code.');
}

if (!empty($params['js']) && !helper::validate_js($params['js'])) {
    die('Not a valid js code.');
}

$PAGE->set_url(new moodle_url('/local/pg/preview.php', $id ? ['id' => $id] : []));
$PAGE->set_cacheable(false);
$PAGE->set_context(context_system::instance());

$preview = new preview($params);

$PAGE->set_heading($preview->get_title());
$PAGE->set_pagelayout($params['layout']);


echo $OUTPUT->header();

echo $preview->out();

echo $OUTPUT->footer();
