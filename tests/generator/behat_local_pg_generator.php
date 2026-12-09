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

/**
 * Behat data generator of local_pg.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_pg_generator extends behat_generator_base {
    /**
     * The entities that can be created: "the following "local_pg > pages" exist".
     *
     * The visible column takes public, guests, users or unpublished.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'pages' => [
                'singular'      => 'page',
                'datagenerator' => 'page',
                'required'      => ['shortname'],
            ],
            'collector forms' => [
                'singular'      => 'collector form',
                'datagenerator' => 'collector_form',
                'required'      => ['name'],
            ],
        ];
    }

    /**
     * Build the elements of a collector form from a short list.
     *
     * The elements column is a comma separated list of "type name Label words",
     * a name ending with * is required: "text fullname* Full name, textarea message Message".
     *
     * @param array $data
     * @return array
     */
    protected function preprocess_collector_form(array $data): array {
        if (isset($data['elements'])) {
            $elements = [];
            foreach (array_filter(array_map('trim', explode(',', $data['elements']))) as $index => $spec) {
                [$type, $name, $label] = array_pad(preg_split('/\s+/', $spec, 3), 3, '');
                $required = str_ends_with($name, '*');
                $name = rtrim($name, '*');
                $elements[] = [
                    'element'   => $type,
                    'name'      => $name,
                    'string'    => $label ?: $name,
                    'required'  => $required ? 1 : 0,
                    'sortorder' => $index + 1,
                ];
            }
            $data['elementsjson'] = json_encode($elements);
            unset($data['elements']);
        }
        return $data;
    }

    /**
     * Turn the visibility name into the helper constant.
     *
     * @param array $data
     * @return array
     */
    protected function preprocess_page(array $data): array {
        global $DB;
        // Collector forms by name: [collector:contactus] becomes the block of that form.
        if (isset($data['content'])) {
            $data['content'] = preg_replace_callback('/\[collector:([a-z0-9_-]+)\]/', static function (array $match) use ($DB) {
                $id = $DB->get_field('local_pg_collector_forms', 'id', ['name' => $match[1]], MUST_EXIST);
                return '{{#collectorform}}' . $id . '{{/collectorform}}';
            }, $data['content']);
        }

        if (isset($data['visible']) && !is_numeric($data['visible'])) {
            $data['visible'] = match ($data['visible']) {
                'public'      => \local_pg\helper::PUBLIC,
                'guests'      => \local_pg\helper::ALLOW_GUEST,
                'users'       => \local_pg\helper::REQUIRE_AUTH,
                'unpublished' => \local_pg\helper::UNPUBLISHED,
            };
        }
        return $data;
    }
}
