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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Moodle app support for local_pg.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$addons = [
    'local_pg' => [
        'handlers' => [
            // The list of the pages the user may see: main menu (More).
            'pagesmenu' => [
                'delegate' => 'CoreMainMenuDelegate',
                'method' => 'mobile_pages',
                'init' => 'mobile_init_menu',
                'displaydata' => [
                    'title' => 'mobile_pages',
                    'icon' => 'fas-file-lines',
                    'class' => '',
                ],
                'priority' => 350,
            ],
            // Links to the pages (p.php, index.php and the router) open in the app.
            'links' => [
                'delegate' => '',
                'init' => 'mobile_init_links',
            ],
        ],
        'lang' => [
            ['pluginname', 'local_pg'],
            ['mobile_pages', 'local_pg'],
        ],
    ],
];
