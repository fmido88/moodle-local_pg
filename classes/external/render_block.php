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
use local_pg\blocks\manager;
use local_pg\context\page as page_context;

/**
 * Render a Moodle block for the page editor canvas.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class render_block extends external_api {
    /**
     * Parameters.
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'pageid' => new external_value(PARAM_INT, 'The page being edited'),
            'name'   => new external_value(PARAM_ALPHANUMEXT, 'The block name'),
            'params' => new external_value(PARAM_RAW, 'The block parameters as json', VALUE_DEFAULT, '{}'),
        ]);
    }

    /**
     * Render.
     * @param int $pageid
     * @param string $name
     * @param string $params
     * @return array
     */
    public static function execute(int $pageid, string $name, string $params = '{}'): array {
        global $PAGE;

        $params = self::validate_parameters(self::execute_parameters(), compact('pageid', 'name', 'params'));
        $context = page_context::instance($params['pageid']);
        self::validate_context($context);
        require_capability('local/pg:edit', $context);

        $raw = json_decode($params['params'], true);
        $html = manager::render_block($params['name'], is_array($raw) ? $raw : [], true, $PAGE->get_renderer('core'));

        return ['html' => $html];
    }

    /**
     * Returns.
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'html' => new external_value(PARAM_RAW, 'The html of the block'),
        ]);
    }
}
