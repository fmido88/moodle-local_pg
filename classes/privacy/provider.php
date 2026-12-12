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

namespace local_pg\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider.
 *
 * Collector form responses are personal data and are exported and deleted per user.
 * The usermodified columns of pages, faq and forms only record the last editor of
 * site content, so they are declared but the content itself is kept.
 *
 * @package    local_pg
 * @copyright  2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider {
    /**
     * Returns meta data about this system.
     *
     * @param  collection $collection The initialised collection to add items to.
     * @return collection A listing of user data stored through this system.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'local_pg_pages',
            [
                'usermodified' => 'privacy:metadata:local_pg_pages:usermodified',
            ],
            'privacy:metadata:local_pg_pages'
        );

        $collection->add_database_table(
            'local_pg_faq',
            [
                'usermodified' => 'privacy:metadata:local_pg_faq:usermodified',
            ],
            'privacy:metadata:local_pg_faq'
        );

        $collection->add_database_table(
            'local_pg_collector_forms',
            [
                'usermodified' => 'privacy:metadata:local_pg_collector_forms:usermodified',
            ],
            'privacy:metadata:local_pg_collector_forms'
        );

        $collection->add_database_table(
            'local_pg_templates',
            [
                'usermodified' => 'privacy:metadata:local_pg_templates:usermodified',
            ],
            'privacy:metadata:local_pg_templates'
        );

        $collection->add_database_table(
            'local_pg_collector_data',
            [
                'userid'         => 'privacy:metadata:local_pg_collector_data:userid',
                'contact'        => 'privacy:metadata:local_pg_collector_data:contact',
                'collected_data' => 'privacy:metadata:local_pg_collector_data:collected_data',
                'responded'      => 'privacy:metadata:local_pg_collector_data:responded',
                'timecreated'    => 'privacy:metadata:local_pg_collector_data:timecreated',
            ],
            'privacy:metadata:local_pg_collector_data'
        );

        return $collection;
    }

    /**
     * Get the contexts where the user submitted collector forms.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT DISTINCT ctx.id
                  FROM {local_pg_collector_data} cd
                  JOIN {context} ctx ON ctx.id = cd.contextid
                 WHERE cd.userid = :userid";
        $contextlist->add_from_sql($sql, ['userid' => $userid]);
        return $contextlist;
    }

    /**
     * Get the users who submitted collector forms in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $sql = "SELECT cd.userid
                  FROM {local_pg_collector_data} cd
                 WHERE cd.contextid = :contextid AND cd.userid > 0";
        $userlist->add_from_sql('userid', $sql, ['contextid' => $userlist->get_context()->id]);
    }

    /**
     * Export the user's collector responses.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            $sql = "SELECT cd.id, cd.contact, cd.collected_data, cd.responded, cd.timecreated,
                           f.name AS formname, f.label AS formlabel
                      FROM {local_pg_collector_data} cd
                 LEFT JOIN {local_pg_collector_forms} f ON f.id = cd.formid
                     WHERE cd.userid = :userid AND cd.contextid = :contextid
                  ORDER BY cd.timecreated, cd.id";
            $records = $DB->get_records_sql($sql, ['userid' => $userid, 'contextid' => $context->id]);
            if (!$records) {
                continue;
            }

            $responses = [];
            foreach ($records as $record) {
                $responses[] = (object)[
                    'form'        => format_string($record->formlabel ?: ($record->formname ?? '')),
                    'contact'     => $record->contact,
                    'data'        => json_decode($record->collected_data ?? '', true) ?? $record->collected_data,
                    'responded'   => transform::yesno($record->responded),
                    'timecreated' => transform::datetime($record->timecreated),
                ];
            }

            writer::with_context($context)->export_data(
                [get_string('pluginname', 'local_pg'), get_string('privacy:path:responses', 'local_pg')],
                (object)['responses' => $responses]
            );
        }
    }

    /**
     * Delete all collector responses in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        $DB->delete_records('local_pg_collector_data', ['contextid' => $context->id]);
    }

    /**
     * Delete the user's collector responses in the approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contextids() as $contextid) {
            $DB->delete_records('local_pg_collector_data', ['userid' => $userid, 'contextid' => $contextid]);
        }
    }

    /**
     * Delete the collector responses of several users in one context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['contextid'] = $userlist->get_context()->id;
        $DB->delete_records_select('local_pg_collector_data', "contextid = :contextid AND userid {$insql}", $params);
    }
}
