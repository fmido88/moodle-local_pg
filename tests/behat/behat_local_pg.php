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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Behat steps of local_pg.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_pg extends behat_base {
    /**
     * Open a page made with local_pg by its short name.
     *
     * @Given /^I open the local_pg page "(?P<shortname_string>[^"]*)"$/
     * @param string $shortname
     */
    public function i_open_the_local_pg_page(string $shortname): void {
        $this->execute('behat_general::i_visit', ['/local/pg/index.php?shortname=' . urlencode($shortname)]);
    }

    /**
     * Open a url of the plugin that is expected to be refused, check the message and leave the page.
     * (Behat fails any step that ends on an error page, so the check and the exit happen in one step.)
     *
     * @Then /^trying to open "(?P<path_string>[^"]*)" of local_pg shows "(?P<text_string>[^"]*)"$/
     * @param string $path the path under /local/pg/, like create_form.php or index.php?shortname=draft
     * @param string $text
     */
    public function trying_to_open_shows(string $path, string $text): void {
        $this->getSession()->visit($this->locate_path('/local/pg/' . ltrim($path, '/')));
        $content = $this->getSession()->getPage()->getText();
        $this->getSession()->visit($this->locate_path('/'));
        if (strpos($content, $text) === false) {
            throw new \Exception("Text '$text' not found on the page, found: " . substr($content, 0, 300));
        }
    }
}
