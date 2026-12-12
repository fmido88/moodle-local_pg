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
use core_course_list_element;

/**
 * Cards of the courses of a category, or of the whole site.
 *
 * Only courses the visitor can see are listed (core_course_category checks the visibility).
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class courses extends base {
    #[\Override]
    public static function get_name(): string {
        return 'courses';
    }

    #[\Override]
    public static function get_params_definition(): array {
        return [
            'category' => [
                'type'    => PARAM_INT,
                'default' => 0,
                'label'   => get_string('category'),
                'options' => [0 => get_string('blockallcategories', 'local_pg')] + core_course_category::make_categories_list(),
            ],
            'sort' => [
                'type'    => PARAM_ALPHA,
                'default' => 'newest',
                'label'   => get_string('sortby'),
                'options' => [
                    'newest' => get_string('blocksortnewest', 'local_pg'),
                    'name'   => get_string('blocksortname', 'local_pg'),
                    'order'  => get_string('blocksortorder', 'local_pg'),
                ],
            ],
            'limit' => [
                'type'    => PARAM_INT,
                'default' => 6,
                'label'   => get_string('blocklimit', 'local_pg'),
                'min'     => 1,
                'max'     => 48,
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
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');

        $category = $params['category']
            ? core_course_category::get($params['category'], IGNORE_MISSING)
            : core_course_category::top();
        if (!$category) {
            return '';
        }

        $sort = match ($params['sort']) {
            'name'  => ['fullname' => 1],
            'order' => ['sortorder' => 1],
            // The course list has no timecreated, ids follow the creation order.
            default => ['id' => -1],
        };
        $list = $category->get_courses([
            'recursive' => true,
            'sort'      => $sort,
            'limit'     => $params['limit'],
            'summary'   => true,
        ]);

        $courses = [];
        foreach ($list as $course) {
            $courses[] = self::export_course($course, $output);
        }
        if (!$courses) {
            return '';
        }

        return $output->render_from_template('local_pg/block_courses', [
            'courses' => $courses,
            'columns' => $params['columns'],
        ]);
    }

    /**
     * The data of a course card.
     * @param core_course_list_element $course
     * @param renderer_base $output
     * @return array
     */
    protected static function export_course(core_course_list_element $course, renderer_base $output): array {
        $context = \core\context\course::instance($course->id);
        $image = \core_course\external\course_summary_exporter::get_course_image($course);
        if (!$image) {
            $image = $output->get_generated_image_for_id($course->id);
        }

        $summary = '';
        if ($course->has_summary()) {
            $text = file_rewrite_pluginfile_urls($course->summary, 'pluginfile.php', $context->id, 'course', 'summary', null);
            $text = format_text($text, $course->summaryformat, ['context' => $context]);
            $summary = shorten_text(trim(html_to_text($text, 0, false)), 140);
        }

        return [
            'id'       => $course->id,
            'name'     => format_string($course->get_formatted_name(), true, ['context' => $context]),
            'url'      => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'image'    => $image,
            'summary'  => $summary,
            'category' => core_course_category::get($course->category, IGNORE_MISSING)?->get_formatted_name() ?? '',
        ];
    }
}
