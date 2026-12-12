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

/**
 * Copies the local_pg files an html links to into the file area that stores the html.
 *
 * Content moves between pages, language variants and templates, each one has its own
 * file area. A link to the files of another area breaks when that area is deleted and
 * may not be visible to the visitors of the page, so the files are copied with the html.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class files {
    /** @var string[] The file areas holding content files. */
    public const AREAS = [helper::CONTENT_FILEAREA, helper::CUSTOMLANG_FILEAREA, templates::FILEAREA];

    /**
     * Copy the files of other areas into the target area and link the html to the copies.
     *
     * Files the current user cannot see are left as they are.
     *
     * @param string $html
     * @param int $contextid the target context
     * @param string $area the target file area
     * @param int $itemid the target item id
     * @return string the html with links to the target area
     */
    public static function import(string $html, int $contextid, string $area, int $itemid): string {
        global $CFG, $USER;

        if (!str_contains($html, '/local_pg/')) {
            return $html;
        }

        $fs = get_file_storage();
        $base = preg_quote($CFG->wwwroot . '/pluginfile.php', '~');
        $areas = implode('|', self::AREAS);
        $pattern = '~' . $base . '(/|\?file=/)(\d+)/local_pg/(' . $areas . ')/(\d+)/([^"\'\s?#<>()]+)~';

        return preg_replace_callback($pattern, function(array $matches) use ($fs, $contextid, $area, $itemid, $USER) {
            [$link, $separator, $fromcontextid, $fromarea, $fromitemid, $encodedname] = $matches;
            $fromcontextid = (int)$fromcontextid;
            $fromitemid = (int)$fromitemid;
            if ($fromcontextid === $contextid && $fromarea === $area && $fromitemid === $itemid) {
                return $link;
            }

            $filename = rawurldecode($encodedname);
            $file = $fs->get_file($fromcontextid, 'local_pg', $fromarea, $fromitemid, '/', $filename);
            if (!$file || !self::can_copy($fromcontextid, $fromarea, $fromitemid)) {
                return $link;
            }

            $existing = $fs->get_file($contextid, 'local_pg', $area, $itemid, '/', $filename);
            if (!$existing || $existing->get_contenthash() !== $file->get_contenthash()) {
                if ($existing) {
                    $filename = $fs->get_unused_filename($contextid, 'local_pg', $area, $itemid, '/', $filename);
                }
                $fs->create_file_from_storedfile([
                    'contextid' => $contextid,
                    'filearea'  => $area,
                    'itemid'    => $itemid,
                    'filepath'  => '/',
                    'filename'  => $filename,
                    'userid'    => $USER->id ?: null,
                ], $file);
            }

            return \moodle_url::make_pluginfile_url($contextid, 'local_pg', $area, $itemid, '/', $filename)->out(false);
        }, $html) ?? $html;
    }

    /**
     * Can the current user copy the files of an area.
     * @param int $contextid
     * @param string $area
     * @param int $itemid
     * @return bool
     */
    protected static function can_copy(int $contextid, string $area, int $itemid): bool {
        $context = \core\context::instance_by_id($contextid, IGNORE_MISSING);
        if (!$context) {
            return false;
        }
        if ($area === templates::FILEAREA) {
            return templates::can_use();
        }
        return helper::can_view_page_file($context, $area, $itemid);
    }
}
