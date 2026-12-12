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
use core_course_category;

/**
 * Cards of the sub categories of a category, with their number of courses.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class categories extends base {
    #[\Override]
    public static function get_name(): string {
        return 'categories';
    }

    #[\Override]
    public static function get_params_definition(): array {
        return [
            'parent' => [
                'type'    => PARAM_INT,
                'default' => 0,
                'label'   => get_string('parentcategory'),
                'options' => [0 => get_string('top')] + core_course_category::make_categories_list(),
            ],
            'columns' => [
                'type'    => PARAM_INT,
                'default' => 3,
                'label'   => get_string('blockcolumns', 'local_pg'),
                'options' => [1 => 1, 2 => 2, 3 => 3, 4 => 4],
            ],
        ];
    }

    #[\Override]
    public static function render(array $params, renderer_base $output, bool $editing = false): string {
        $parent = $params['parent']
            ? core_course_category::get($params['parent'], IGNORE_MISSING)
            : core_course_category::top();
        if (!$parent) {
            return '';
        }

        $categories = [];
        foreach ($parent->get_children() as $category) {
            $categories[] = [
                'id'          => $category->id,
                'name'        => $category->get_formatted_name(),
                'url'         => (new \moodle_url('/course/index.php', ['categoryid' => $category->id]))->out(false),
                'coursecount' => $category->get_courses_count(['recursive' => true]),
            ];
        }
        if (!$categories) {
            return '';
        }

        return $output->render_from_template('local_pg/block_categories', [
            'categories' => $categories,
            'columns'    => $params['columns'],
        ]);
    }
}
