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

/**
 * Plugin administration pages are defined here.
 *
 * @package     local_pg
 * @category    admin
 * @copyright   2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$pagesurl = new moodle_url('/local/pg/pages_admin.php');
$ADMIN->add('reports', new admin_externalpage('local_pg_pages', get_string('pages', 'local_pg'), $pagesurl, 'local/pg:viewhidden'));
$ADMIN->add('appearance', new admin_externalpage('local_pg_templates', get_string('templates', 'local_pg'),
    new moodle_url('/local/pg/templates.php'), 'local/pg:managetemplates'));

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_pg', get_string('pluginname', 'local_pg'));
    $settings->add(new admin_setting_configcheckbox(
        'local_pg/footerlinks',
        get_string('footerlinks', 'local_pg'),
        get_string('footerlinks_desc', 'local_pg'),
        0
    ));
    $settings->add(new admin_setting_configtext(
        'local_pg/maximagewidth',
        get_string('maximagewidth', 'local_pg'),
        get_string('maximagewidth_desc', 'local_pg'),
        \local_pg\images::DEFAULT_MAX_WIDTH,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_pg/imagewebp',
        get_string('imagewebp', 'local_pg'),
        get_string('imagewebp_desc', 'local_pg'),
        0
    ));
    $settings->add(new admin_setting_configtext(
        'local_pg/imagequality',
        get_string('imagequality', 'local_pg'),
        get_string('imagequality_desc', 'local_pg'),
        \local_pg\images::DEFAULT_QUALITY,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configtext(
        'local_pg/responseretention',
        get_string('responseretention', 'local_pg'),
        get_string('responseretention_desc', 'local_pg'),
        0,
        PARAM_INT
    ));
    $ADMIN->add('localplugins', $settings);
}
