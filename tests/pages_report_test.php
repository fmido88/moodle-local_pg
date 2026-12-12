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

namespace local_pg;

use local_pg\reportbuilder\local\entities\page;
use local_pg\reportbuilder\local\systemreports\pages;

/**
 * Tests of the pages report.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(pages::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(page::class)]
final class pages_report_test extends \advanced_testcase {
    /**
     * Every url a page can be opened with is listed.
     */
    public function test_urls(): void {
        global $CFG;
        $this->resetAfterTest();

        $urls = page::get_urls(7, 'about');
        $this->assertContains($CFG->wwwroot . '/local/pg/p.php/about', $urls);
        $this->assertContains($CFG->wwwroot . '/local/pg/p.php?page=7', $urls);
        $this->assertGreaterThanOrEqual(count(page::BASE_URLS), count($urls));
    }

    /**
     * The report shows the pages of the site, with their parent and the actions of the user.
     */
    public function test_report_output(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        global $PAGE;
        $PAGE->set_url('/local/pg/pages_admin.php');

        $generator = $this->getDataGenerator()->get_plugin_generator('local_pg');
        $parent = $generator->create_page(['shortname' => 'parentpage', 'header' => 'Parent header']);
        $generator->create_page(['shortname' => 'childpage', 'header' => 'Child header', 'parent' => $parent->id]);

        $report = \core_reportbuilder\system_report_factory::create(pages::class, \context_system::instance());
        $html = $report->output();

        $this->assertStringContainsString('parentpage', $html);
        $this->assertStringContainsString('Child header', $html);
        $this->assertStringContainsString('edit.php?id=' . $parent->id, $html);
    }

    /**
     * A user who cannot see hidden pages cannot open the report.
     */
    public function test_report_requires_capability(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\core_reportbuilder\exception\report_access_exception::class);
        \core_reportbuilder\system_report_factory::create(pages::class, \context_system::instance());
    }
}
