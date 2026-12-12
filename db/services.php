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
 * External functions and service declaration for Pages.
 *
 * Documentation: {@link https://moodledev.io/docs/apis/subsystems/external/description}
 *
 * @package    local_pg
 * @category   webservice
 * @copyright  2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_pg_get_lang_content' => [
        'classname'  => local_pg\external\langs::class,
        'methodname' => 'get_content',
        'type'       => 'read',
        'ajax'       => true,
    ],
    'local_pg_get_forms_list' => [
        'classname'  => local_pg\external\collector_forms::class,
        'methodname' => 'get_forms_list',
        'type'       => 'read',
        'ajax'       => true,
    ],
    'local_pg_save_content' => [
        'classname'    => local_pg\external\save_content::class,
        'description'  => 'Save the page content from the visual editor.',
        'type'         => 'write',
        'ajax'         => true,
        'capabilities' => 'local/pg:edit',
    ],
    'local_pg_render_block' => [
        'classname'    => local_pg\external\render_block::class,
        'description'  => 'Render a Moodle block of a page for the visual editor.',
        'type'         => 'read',
        'ajax'         => true,
        'capabilities' => 'local/pg:edit',
    ],
    'local_pg_analyse_draft' => [
        'classname'    => local_pg\external\analyse_draft::class,
        'description'  => 'SEO score of the unsaved content of the visual editor.',
        'type'         => 'read',
        'ajax'         => true,
        'capabilities' => 'local/pg:edit',
    ],
    'local_pg_save_template' => [
        'classname'    => local_pg\external\save_template::class,
        'description'  => 'Save a page, a section or a block of the visual editor as a template.',
        'type'         => 'write',
        'ajax'         => true,
        'capabilities' => 'local/pg:managetemplates',
    ],
];

$services = [
];
