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

use core\context\system as context_system;
use stdClass;

/**
 * Templates: whole pages, sections and blocks to reuse in other pages.
 *
 * Built-in templates are html files in local/pg/samples named {type}_{key}.html, their
 * [[str:identifier]] tokens are replaced by the local_pg string "builtin_{identifier}".
 * Saved templates are stored in local_pg_templates with their files in the system context.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class templates {
    /** @var string A whole page. */
    public const PAGE = 'page';
    /** @var string A section of a page. */
    public const SECTION = 'section';
    /** @var string A smaller element. */
    public const BLOCK = 'block';
    /** @var string[] All types. */
    public const TYPES = [self::PAGE, self::SECTION, self::BLOCK];
    /** @var string The file area of saved templates, in the system context. */
    public const FILEAREA = 'template';

    /**
     * Can the current user use the templates (and see their files).
     *
     * @param \core\context|null $context the page being edited, the system context by default
     * @return bool
     */
    public static function can_use(?\core\context $context = null): bool {
        if (!isloggedin() || isguestuser()) {
            return false;
        }
        $system = context_system::instance();
        return has_capability('local/pg:managetemplates', $system)
            || has_capability('local/pg:add', $system)
            || has_capability('local/pg:edit', $context ?? $system);
    }

    /**
     * Can the current user save, rename and delete templates.
     * @return bool
     */
    public static function can_manage(): bool {
        return has_capability('local/pg:managetemplates', context_system::instance());
    }

    /**
     * The saved templates.
     * @param string|null $type only this type
     * @return stdClass[]
     */
    public static function get_saved(?string $type = null): array {
        global $DB;
        return $DB->get_records('local_pg_templates', $type ? ['type' => $type] : [], 'type, name');
    }

    /**
     * A saved template.
     * @param int $id
     * @return stdClass
     */
    public static function get(int $id): stdClass {
        global $DB;
        return $DB->get_record('local_pg_templates', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Save a template, a template of the same type and name is replaced.
     *
     * @param string $name
     * @param string $type one of self::TYPES
     * @param string $html the html as shown in the editor, with real file urls
     * @param string|null $css
     * @return stdClass the record
     */
    public static function save(string $name, string $type, string $html, ?string $css = null): stdClass {
        global $CFG, $DB, $USER;
        require_once($CFG->libdir . '/filelib.php');

        $name = self::clean_name($name);
        self::validate_type($type);
        $html = trim($html);
        if ($html === '') {
            throw new \moodle_exception('templateempty', 'local_pg');
        }

        $now = time();
        $record = $DB->get_record('local_pg_templates', ['type' => $type, 'name' => $name]);
        if (!$record) {
            $record = (object)[
                'name'        => $name,
                'type'        => $type,
                'content'     => '',
                'timecreated' => $now,
            ];
            $record->usermodified = $USER->id;
            $record->timemodified = $now;
            $record->id = $DB->insert_record('local_pg_templates', $record);
        }

        $contextid = context_system::instance()->id;
        $html = files::import($html, $contextid, self::FILEAREA, $record->id);
        $record->content = file_rewrite_pluginfile_urls(
            $html, 'pluginfile.php', $contextid, 'local_pg', self::FILEAREA, $record->id, ['reverse' => true]
        );
        $record->css = ($css !== null && trim($css) !== '') ? $css : null;
        $record->usermodified = $USER->id;
        $record->timemodified = $now;
        $DB->update_record('local_pg_templates', $record);
        self::delete_unused_files($record);

        return $record;
    }

    /**
     * Rename a template.
     * @param int $id
     * @param string $name
     * @return void
     */
    public static function rename(int $id, string $name): void {
        global $DB, $USER;
        $record = self::get($id);
        $name = self::clean_name($name);
        if ($name === $record->name) {
            return;
        }
        if ($DB->record_exists('local_pg_templates', ['type' => $record->type, 'name' => $name])) {
            throw new \moodle_exception('templateexists', 'local_pg', '', s($name));
        }
        $DB->update_record('local_pg_templates', (object)[
            'id' => $id,
            'name' => $name,
            'usermodified' => $USER->id,
            'timemodified' => time(),
        ]);
    }

    /**
     * Delete a template and its files.
     * @param int $id
     * @return void
     */
    public static function delete(int $id): void {
        global $DB;
        get_file_storage()->delete_area_files(context_system::instance()->id, 'local_pg', self::FILEAREA, $id);
        $DB->delete_records('local_pg_templates', ['id' => $id]);
    }

    /**
     * The html of a saved template with real file urls.
     * @param stdClass $record
     * @return string
     */
    public static function get_html(stdClass $record): string {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        return file_rewrite_pluginfile_urls(
            $record->content, 'pluginfile.php', context_system::instance()->id, 'local_pg', self::FILEAREA, $record->id
        );
    }

    /**
     * The built-in templates.
     * @param string|null $type only this type
     * @return array[] each with key, type, name and html
     */
    public static function get_builtin(?string $type = null): array {
        global $CFG;
        $templates = [];
        foreach (glob($CFG->dirroot . '/local/pg/samples/*.html') ?: [] as $file) {
            if (!preg_match('~/(page|section|block)_([a-z0-9]+)\.html$~', str_replace('\\', '/', $file), $matches)) {
                continue;
            }
            if ($type !== null && $matches[1] !== $type) {
                continue;
            }
            $templates[] = [
                'key'  => $matches[1] . '_' . $matches[2],
                'type' => $matches[1],
                'name' => get_string('builtin_' . $matches[2], 'local_pg'),
                'html' => self::localise((string)file_get_contents($file)),
            ];
        }
        return $templates;
    }

    /**
     * The html of a template given as "builtin:{key}" or a saved template id.
     *
     * @param string $reference
     * @return array{html: string, css: ?string}|null
     */
    public static function resolve(string $reference): ?array {
        if (str_starts_with($reference, 'builtin:')) {
            $key = substr($reference, 8);
            foreach (self::get_builtin() as $template) {
                if ($template['key'] === $key) {
                    return ['html' => $template['html'], 'css' => null];
                }
            }
            return null;
        }
        if (!ctype_digit($reference)) {
            return null;
        }
        global $DB;
        $record = $DB->get_record('local_pg_templates', ['id' => (int)$reference]);
        return $record ? ['html' => self::get_html($record), 'css' => $record->css] : null;
    }

    /**
     * The page templates to start a new page from, for a select element.
     * @return array reference => name
     */
    public static function get_page_options(): array {
        $options = [];
        foreach (self::get_builtin(self::PAGE) as $template) {
            $options['builtin:' . $template['key']] = $template['name'];
        }
        foreach (self::get_saved(self::PAGE) as $record) {
            $options[(string)$record->id] = format_string($record->name);
        }
        return $options;
    }

    /**
     * All templates for the visual editor.
     * @return array[] each with id, type, name, html and builtin
     */
    public static function export_for_editor(): array {
        $templates = [];
        foreach (self::get_builtin() as $template) {
            $templates[] = [
                'id'      => 'builtin_' . $template['key'],
                'type'    => $template['type'],
                'name'    => $template['name'],
                'html'    => $template['html'],
                'builtin' => true,
            ];
        }
        foreach (self::get_saved() as $record) {
            $templates[] = self::export_record($record);
        }
        return $templates;
    }

    /**
     * A saved template for the visual editor.
     * @param stdClass $record
     * @return array
     */
    public static function export_record(stdClass $record): array {
        return [
            'id'      => 'saved_' . $record->id,
            'type'    => $record->type,
            'name'    => format_string($record->name),
            'html'    => self::get_html($record),
            'builtin' => false,
        ];
    }

    /**
     * Replace the string tokens of a built-in template.
     * @param string $html
     * @return string
     */
    protected static function localise(string $html): string {
        return preg_replace_callback('~\[\[str:([a-z0-9_]+)\]\]~', function(array $matches) {
            $identifier = 'builtin_' . $matches[1];
            if (!get_string_manager()->string_exists($identifier, 'local_pg')) {
                return '';
            }
            return s(get_string($identifier, 'local_pg'));
        }, $html) ?? $html;
    }

    /**
     * Delete the files the template does not link to anymore.
     * @param stdClass $record
     * @return void
     */
    protected static function delete_unused_files(stdClass $record): void {
        preg_match_all('~@@PLUGINFILE@@/([^"\'\s?#<>()]+)~', $record->content . ' ' . $record->css, $matches);
        $used = array_flip(array_map('rawurldecode', $matches[1]));

        $files = get_file_storage()->get_area_files(
            context_system::instance()->id, 'local_pg', self::FILEAREA, $record->id, 'filename', false
        );
        foreach ($files as $file) {
            if (!isset($used[$file->get_filename()])) {
                $file->delete();
            }
        }
    }

    /**
     * A template name: plain text, no longer than the column.
     * @param string $name
     * @return string
     */
    protected static function clean_name(string $name): string {
        $name = trim(clean_param($name, PARAM_TEXT));
        if ($name === '') {
            throw new \moodle_exception('templatenamerequired', 'local_pg');
        }
        return \core_text::substr($name, 0, 255);
    }

    /**
     * Check a template type.
     * @param string $type
     * @return void
     */
    protected static function validate_type(string $type): void {
        if (!in_array($type, self::TYPES, true)) {
            throw new \moodle_exception('invalidtemplatetype', 'local_pg', '', s($type));
        }
    }
}
