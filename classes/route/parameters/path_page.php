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

namespace local_pg\route\parameters;

use core\router\schema\referenced_object;

/**
 * Class path_page
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class path_page  extends \core\router\schema\parameters\path_parameter implements
    referenced_object
{
    /**
     * Create an instance of a new path parameter.
     *
     * @param string $name the shortname of the page.
     * @param mixed ...$extra Additional parameters for the parameter
     */
    public function __construct($name = 'shortname', ...$extra) {
        $extra['name'] = $name;
        $extra['type'] = \core\param::ALPHANUMEXT;
        parent::__construct(...$extra);
    }
}
