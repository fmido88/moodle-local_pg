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
use local_pg\templates;

/**
 * Save a page, a section or a block of the visual editor as a template.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_template extends external_api {
    /**
     * Parameters.
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            // Raw: tags are stripped by templates::save(), PARAM_TEXT would refuse the whole name.
            'name'    => new external_value(PARAM_RAW, 'The template name, a template of the same type and name is replaced'),
            'type'    => new external_value(PARAM_ALPHA, 'page, section or block'),
            'content' => new external_value(PARAM_RAW, 'The html, without rendered Moodle blocks'),
        ]);
    }

    /**
     * Save.
     * @param string $name
     * @param string $type
     * @param string $content
     * @return array
     */
    public static function execute(string $name, string $type, string $content): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('name', 'type', 'content'));

        $context = \core\context\system::instance();
        self::validate_context($context);
        require_capability('local/pg:managetemplates', $context);

        $record = templates::save($params['name'], $params['type'], $params['content']);
        return templates::export_record($record);
    }

    /**
     * Returns.
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id'      => new external_value(PARAM_ALPHANUMEXT, 'The template id in the editor'),
            'type'    => new external_value(PARAM_ALPHA, 'page, section or block'),
            'name'    => new external_value(PARAM_TEXT, 'The template name'),
            'html'    => new external_value(PARAM_RAW, 'The html with file urls'),
            'builtin' => new external_value(PARAM_BOOL, 'Built-in template'),
        ]);
    }
}
