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
 * Plugin upgrade steps are defined here.
 *
 * @package     local_pg
 * @category    upgrade
 * @copyright   2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Execute local_pg upgrade from the given old version.
 * @package     local_pg
 * @param  int  $oldversion
 * @return bool
 */
function xmldb_local_pg_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    // For further information please read {@link https://docs.moodle.org/dev/Upgrade_API}.
    //
    // You will also have to create the db/install.xml file by using the XMLDB Editor.
    // Documentation for the XMLDB Editor can be found at {@link https://docs.moodle.org/dev/XMLDB_editor}.
    if ($oldversion < 2025020200) {
        // Define table local_pg_langs to be created.
        $table = new xmldb_table('local_pg_langs');

        // Adding fields to table local_pg_langs.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('pageid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('lang', XMLDB_TYPE_CHAR, '25', null, XMLDB_NOTNULL, null, null);
        $table->add_field('header', XMLDB_TYPE_CHAR, '1333', null, null, null, null);
        $table->add_field('content', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('contentformat', XMLDB_TYPE_INTEGER, '1', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table local_pg_langs.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('page', XMLDB_KEY_FOREIGN, ['pageid'], 'local_pg_pages', ['id']);
        $table->add_key('page-lang', XMLDB_KEY_UNIQUE, ['pageid', 'lang']);

        // Conditionally launch create table for local_pg_langs.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Page savepoint reached.
        upgrade_plugin_savepoint(true, 2025020200, 'local', 'pg');
    }

    if ($oldversion < 2026090800) {

        // Define table local_pg_collector_forms to be created.
        $table = new xmldb_table('local_pg_collector_forms');

        // Adding fields to table local_pg_collector_forms.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('label', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('submit_label', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('fullwidth', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('requireslogin', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('anonymous', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('elementsjson', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table local_pg_collector_forms.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_key('fname', XMLDB_KEY_UNIQUE, ['name']);

        // Conditionally launch create table for local_pg_collector_forms.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        // Define table local_pg_collector_data to be created.
        $table = new xmldb_table('local_pg_collector_data');

        // Adding fields to table local_pg_collector_data.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('contact', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('formid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('contextid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('collected_data', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('responded', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table local_pg_collector_data.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('cfuserid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('cformid', XMLDB_KEY_FOREIGN, ['formid'], 'local_pg_collector_forms', ['id']);
        $table->add_key('cfcontextid', XMLDB_KEY_FOREIGN, ['contextid'], 'context', ['id']);

        // Conditionally launch create table for local_pg_collector_data.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Pg savepoint reached.
        upgrade_plugin_savepoint(true, 2026090800, 'local', 'pg');
    }

    if ($oldversion < 2026121100) {
        // Page meta fields for search engines and social shares.
        $fields = [
            'local_pg_pages' => [
                new xmldb_field('metadescription', XMLDB_TYPE_TEXT, null, null, null, null, null, 'path'),
                new xmldb_field('metakeywords', XMLDB_TYPE_CHAR, '1333', null, null, null, null, 'metadescription'),
                new xmldb_field('metaimage', XMLDB_TYPE_CHAR, '1333', null, null, null, null, 'metakeywords'),
            ],
            'local_pg_langs' => [
                new xmldb_field('metadescription', XMLDB_TYPE_TEXT, null, null, null, null, null, 'contentformat'),
                new xmldb_field('metakeywords', XMLDB_TYPE_CHAR, '1333', null, null, null, null, 'metadescription'),
            ],
        ];
        foreach ($fields as $tablename => $tablefields) {
            $table = new xmldb_table($tablename);
            foreach ($tablefields as $field) {
                if (!$dbman->field_exists($table, $field)) {
                    $dbman->add_field($table, $field);
                }
            }
        }

        upgrade_plugin_savepoint(true, 2026121100, 'local', 'pg');
    }

    if ($oldversion < 2026121200) {
        // Saved pages, sections and blocks to reuse in other pages.
        $table = new xmldb_table('local_pg_templates');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('type', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('content', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('css', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('tusermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('typename', XMLDB_INDEX_UNIQUE, ['type', 'name']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026121200, 'local', 'pg');
    }
    return true;
}
