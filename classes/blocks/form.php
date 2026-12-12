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

namespace local_pg\blocks;

use core\output\renderer_base;
use local_pg\mustache\collectorform;

/**
 * A collector form, the same as the {{#collectorform}}id{{/collectorform}} helper.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class form extends base {
    #[\Override]
    public static function get_name(): string {
        return 'form';
    }

    #[\Override]
    public static function get_params_definition(): array {
        global $DB;
        $forms = $DB->get_records_menu('local_pg_collector_forms', null, 'label ASC, id ASC', 'id, label');
        return [
            'formid' => [
                'type'    => PARAM_INT,
                'default' => 0,
                'label'   => get_string('blockform', 'local_pg'),
                'options' => [0 => get_string('choosedots')] + array_map('format_string', $forms),
            ],
        ];
    }

    #[\Override]
    public static function render(array $params, renderer_base $output, bool $editing = false): string {
        if (empty($params['formid'])) {
            return '';
        }
        return (new collectorform())->render_form($params['formid'], $editing);
    }
}
