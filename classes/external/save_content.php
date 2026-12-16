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
use core_external\external_single_structure;
use core_external\external_value;
use local_pg\editor\content;

/**
 * Save the page content coming from the visual editor.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_content extends external_api {
    /**
     * Parameters.
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'pageid'  => new external_value(PARAM_INT, 'The page id'),
            'lang'    => new external_value(PARAM_LANG, 'The language variant, empty for the main content', VALUE_DEFAULT, ''),
            'content' => new external_value(PARAM_RAW, 'The HTML of the content area'),
            'meta'    => new external_single_structure([
                'title'       => new external_value(PARAM_TEXT, 'The page title in this language', VALUE_OPTIONAL),
                'description' => new external_value(PARAM_TEXT, 'The meta description', VALUE_OPTIONAL),
                'keywords'    => new external_value(PARAM_TEXT, 'Keywords separated by commas', VALUE_OPTIONAL),
                'image'       => new external_value(PARAM_URL, 'The share image url', VALUE_OPTIONAL),
            ], 'Meta data of the page, only the given ones are saved', VALUE_DEFAULT, []),
            'settings' => new external_single_structure([
                'layout' => new external_value(PARAM_ALPHANUMEXT, 'The layout of the page', VALUE_OPTIONAL),
                'css'    => new external_value(PARAM_RAW, 'The css of the page', VALUE_OPTIONAL),
                'js'     => new external_value(PARAM_RAW, 'The javascript of the page', VALUE_OPTIONAL),
            ], 'Settings of the page, only the given ones are saved (ignored for a language variant)', VALUE_DEFAULT, []),
        ]);
    }

    /**
     * Save.
     * @param int $pageid
     * @param string $lang
     * @param string $content
     * @param array $meta
     * @param array $settings
     * @return array
     */
    public static function execute(int $pageid, string $lang, string $content, array $meta = [], array $settings = []): array {
        $params = self::validate_parameters(
            self::execute_parameters(),
            compact('pageid', 'lang', 'content', 'meta', 'settings')
        );

        $editor = new content($params['pageid'], $params['lang']);
        self::validate_context($editor->get_context());
        require_capability('local/pg:edit', $editor->get_context());

        // Invalid css, js or layout are refused before anything is saved.
        if (!empty($params['settings'])) {
            $editor->save_settings($params['settings']);
        }
        $editor->save($params['content']);
        if (!empty($params['meta'])) {
            $editor->save_meta($params['meta']);
        }

        return ['saved' => true];
    }

    /**
     * Returns.
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'saved' => new external_value(PARAM_BOOL, 'Whether the content was saved'),
        ]);
    }
}
