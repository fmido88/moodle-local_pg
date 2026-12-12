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
 * A Moodle block of a page: dynamic content rendered by the server where its placeholder is.
 *
 * The content stores only the placeholder
 * <div data-local-pg-block="name" data-local-pg-params="{json}"></div>,
 * see {@see manager::render_placeholders()}.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base {
    /**
     * The name used in the placeholder.
     * @return string
     */
    abstract public static function get_name(): string;

    /**
     * The name shown in the editor.
     * @return string
     */
    public static function get_title(): string {
        return get_string('block_' . static::get_name(), 'local_pg');
    }

    /**
     * The parameters of the block.
     *
     * @return array[] key => [type: PARAM_*, default: mixed, label: string, options?: array value => text]
     */
    abstract public static function get_params_definition(): array;

    /**
     * Clean raw parameters (from the placeholder or the editor) with their definition.
     *
     * Unknown keys are dropped, missing or invalid ones take the default.
     *
     * @param array $raw
     * @return array
     */
    public static function clean_params(array $raw): array {
        $params = [];
        foreach (static::get_params_definition() as $key => $definition) {
            $value = $definition['default'];
            if (isset($raw[$key]) && is_scalar($raw[$key])) {
                $value = clean_param((string)$raw[$key], $definition['type']);
                if (isset($definition['options']) && !array_key_exists($value, $definition['options'])) {
                    $value = $definition['default'];
                }
            }
            if (isset($definition['min']) && $value < $definition['min']) {
                $value = $definition['min'];
            }
            if (isset($definition['max']) && $value > $definition['max']) {
                $value = $definition['max'];
            }
            $params[$key] = $value;
        }
        return $params;
    }

    /**
     * Render the block.
     *
     * @param array $params cleaned parameters
     * @param renderer_base $output
     * @param bool $editing rendered in the page editor: no form handling, no redirects
     * @return string
     */
    abstract public static function render(array $params, renderer_base $output, bool $editing = false): string;
}
