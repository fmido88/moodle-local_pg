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

namespace local_pg\route\controller;

use core\router\route;
use Psr\Http\Message\ResponseInterface;
/**
 * Class serve
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class serve {
    use \core\router\route_controller;

    #[route(
        path: '/{shortname}',
        pathtypes: [
            new \core\router\schema\parameters\path_parameter(
                name: 'shortname',
                type: \core\param::ALPHANUMEXT
            ),
        ]
    )]
    /**
     * Serving the page by router.
     * @param ResponseInterface $response
     * @param string $shortname
     * @return ResponseInterface
     */
    public function serve_page(
        ResponseInterface $response,
        string $shortname
    ) {
        $serve = \local_pg\serve::make(null, true, $shortname);
        $serve->is_visible(true); // Throw error if not available.
        ob_start();
        $serve->setup_the_page()
               ->print_content();
        $response->getBody()->write(ob_get_clean());
        return $response;
    }
}
