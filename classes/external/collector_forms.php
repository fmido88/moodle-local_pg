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

namespace local_pg\external;

use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Class collector_forms
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class collector_forms extends external_api {
    public static function get_forms_list_parameters() {
        return new external_function_parameters([
            'pageid' => new external_value(PARAM_INT, 'The page id', VALUE_DEFAULT, 0),
        ]);
    }
    public static function get_forms_list(int $pageid = 0) {
        global $DB;
        ['pageid' => $pageid] = self::validate_parameters(self::get_forms_list_parameters(), compact('pageid'));
        if ($pageid) {
            $context = \local_pg\context\page::instance($pageid);
        } else {
            $context = context_system::instance();
        }
        self::validate_context($context);
        // Only page editors insert collector forms into pages.
        require_capability($pageid ? 'local/pg:edit' : 'local/pg:add', $context);

        return $DB->get_records('local_pg_collector_forms', null, '', 'id, name, label');
    }
    public static function get_forms_list_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT),
                'name' => new external_value(PARAM_TEXT),
                'label' => new external_value(PARAM_TEXT),
            ])
        );
    }
}
