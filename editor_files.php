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
 * Media library of the visual editor: list and upload the page files.
 *
 * Answers in the format the VvvebJS media modal expects.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

require_once('../../config.php');

$id = required_param('id', PARAM_INT);
$lang = optional_param('lang', '', PARAM_LANG);
$action = required_param('action', PARAM_ALPHA);

require_login();
require_sesskey();

$editor = new local_pg\editor\content($id, $lang);
require_capability('local/pg:edit', $editor->get_context());

if ($action === 'upload') {
    if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES['file']['tmp_name'])) {
        http_response_code(400);
        echo get_string('uploadproblem', 'error');
        die;
    }
    try {
        $file = $editor->store_file($_FILES['file']['tmp_name'], $_FILES['file']['name']);
    } catch (moodle_exception $e) {
        http_response_code(400);
        echo $e->getMessage();
        die;
    }
    // The modal only wants the name, it adds the folder url itself.
    header('Content-Type: text/plain; charset=utf-8');
    echo $file->get_filename();
    die;
}

if ($action === 'scan') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'name'  => '',
        'type'  => 'folder',
        'path'  => '',
        'items' => $editor->list_files(),
    ]);
    die;
}

http_response_code(400);
