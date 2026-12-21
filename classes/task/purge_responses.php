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

namespace local_pg\task;

/**
 * Deletes the form responses older than the retention period set by the admin.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class purge_responses extends \core\task\scheduled_task {
    #[\Override]
    public function get_name() {
        return get_string('purgeresponsestask', 'local_pg');
    }

    #[\Override]
    public function execute() {
        self::purge((int)get_config('local_pg', 'responseretention'));
    }

    /**
     * Delete the responses older than the given number of days.
     *
     * @param int $days Retention in days, 0 keeps everything.
     * @return int Number of responses deleted.
     */
    public static function purge(int $days): int {
        global $DB;
        if ($days <= 0) {
            return 0;
        }
        $limit = time() - ($days * DAYSECS);
        $count = $DB->count_records_select('local_pg_collector_data', 'timecreated < :limit', ['limit' => $limit]);
        if ($count) {
            $DB->delete_records_select('local_pg_collector_data', 'timecreated < :limit', ['limit' => $limit]);
        }
        return $count;
    }
}
