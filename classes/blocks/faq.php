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

/**
 * The questions and answers of the FAQ page.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class faq extends base {
    #[\Override]
    public static function get_name(): string {
        return 'faq';
    }

    #[\Override]
    public static function get_params_definition(): array {
        return [];
    }

    #[\Override]
    public static function render(array $params, renderer_base $output, bool $editing = false): string {
        global $PAGE;
        $faq = new \local_pg\output\faq();
        if (!$faq->get_questions_count()) {
            return '';
        }
        return $PAGE->get_renderer('local_pg')->render($faq);
    }
}
