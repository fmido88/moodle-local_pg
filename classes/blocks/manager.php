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
 * Finds the block placeholders of a page content and renders them.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** @var string[] name => class of the available blocks */
    public const BLOCKS = [
        'courses'    => courses::class,
        'categories' => categories::class,
        'form'       => form::class,
        'faq'        => faq::class,
    ];

    /**
     * An empty placeholder div of a block: the whole opening tag with its attributes, then the closing tag.
     * The editor empties the placeholders before saving, a classic html editor may leave a space or a line break.
     */
    protected const PLACEHOLDER = '~<div\b(?=[^>]*\sdata-local-pg-block\s*=)([^>]*)>(?:\s|&nbsp;|&#160;|\x{00A0}|<br\s*/?>)*</div>~iu';

    /**
     * The class of a block.
     * @param string $name
     * @return string|null class name extending base
     */
    public static function get_block(string $name): ?string {
        return self::BLOCKS[$name] ?? null;
    }

    /**
     * Whether the html has block placeholders.
     * @param string $html
     * @return bool
     */
    public static function has_placeholders(string $html): bool {
        return stripos($html, 'data-local-pg-block') !== false;
    }

    /**
     * Fill the block placeholders of the html.
     *
     * @param string $html
     * @param bool $editing for the page editor canvas
     * @param renderer_base|null $output
     * @return string
     */
    public static function render_placeholders(string $html, bool $editing = false, ?renderer_base $output = null): string {
        if (!self::has_placeholders($html)) {
            return $html;
        }
        $output ??= self::default_output();

        return preg_replace_callback(self::PLACEHOLDER, function(array $matches) use ($editing, $output) {
            [$name, $params] = self::parse_attributes($matches[1]);
            if ($name === null) {
                return $matches[0];
            }
            return '<div' . $matches[1] . '>' . self::render_block($name, $params, $editing, $output) . '</div>';
        }, $html) ?? $html;
    }

    /**
     * The renderer to use when none is given.
     *
     * Until the page starts output, $OUTPUT is only a bootstrap proxy (not a renderer_base),
     * for example when content is rendered before the header or from CLI and tests.
     *
     * @return renderer_base
     */
    private static function default_output(): renderer_base {
        global $OUTPUT, $PAGE;
        return $OUTPUT instanceof renderer_base ? $OUTPUT : $PAGE->get_renderer('core');
    }

    /**
     * Read the block name and raw parameters from the attributes of a placeholder.
     * @param string $attributes
     * @return array{0: ?string, 1: array}
     */
    public static function parse_attributes(string $attributes): array {
        if (!preg_match('~\sdata-local-pg-block\s*=\s*(["\'])([a-z0-9_]+)\1~i', $attributes, $name)) {
            return [null, []];
        }
        $params = [];
        if (preg_match('~\sdata-local-pg-params\s*=\s*(["\'])(.*?)\1~is', $attributes, $json)) {
            $decoded = json_decode(html_entity_decode($json[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
            if (is_array($decoded)) {
                $params = $decoded;
            }
        }
        return [strtolower($name[2]), $params];
    }

    /**
     * Render one block, an unknown or failing block renders nothing (or a notice in the editor).
     *
     * @param string $name
     * @param array $rawparams
     * @param bool $editing
     * @param renderer_base|null $output
     * @return string
     */
    public static function render_block(string $name, array $rawparams, bool $editing = false,
            ?renderer_base $output = null): string {
        $output ??= self::default_output();

        $class = self::get_block($name);
        if (!$class) {
            return $editing ? $output->notification(get_string('blockunknown', 'local_pg', s($name)), 'warning', false) : '';
        }

        try {
            $html = $class::render($class::clean_params($rawparams), $output, $editing);
        } catch (\Throwable $e) {
            // A broken block must not break the whole page.
            debugging("local_pg block {$name}: " . $e->getMessage(), DEBUG_DEVELOPER);
            $html = '';
        }

        if ($html === '' && $editing) {
            $html = $output->notification(get_string('blockempty', 'local_pg', $class::get_title()), 'info', false);
        }
        return $html;
    }

    /**
     * The blocks for the editor.
     * @return array[] [name, title, params: [[key, label, type: select|number, default, options: [[value, text]]]]]
     */
    public static function export_for_editor(): array {
        $blocks = [];
        foreach (self::BLOCKS as $name => $class) {
            $params = [];
            foreach ($class::get_params_definition() as $key => $definition) {
                $param = [
                    'key'     => $key,
                    'label'   => $definition['label'],
                    'type'    => isset($definition['options']) ? 'select' : 'number',
                    'default' => $definition['default'],
                    'min'     => $definition['min'] ?? null,
                    'max'     => $definition['max'] ?? null,
                    'options' => [],
                ];
                foreach ($definition['options'] ?? [] as $value => $text) {
                    $param['options'][] = ['value' => (string)$value, 'text' => $text];
                }
                $params[] = $param;
            }
            $blocks[] = ['name' => $name, 'title' => $class::get_title(), 'params' => $params];
        }
        return $blocks;
    }
}
