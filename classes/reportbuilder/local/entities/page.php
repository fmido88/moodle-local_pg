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

namespace local_pg\reportbuilder\local\entities;

use core\lang_string;
use core_reportbuilder\local\filters\date;
use core_reportbuilder\local\filters\select;
use core_reportbuilder\local\filters\text;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use local_pg\helper;

/**
 * The pages of local_pg for reports.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page extends \core_reportbuilder\local\entities\base {
    /** @var string[] Possible forms of the page url. */
    public const BASE_URLS = [
        '/?/{shortname}',
        '/local/pg/index.php/{shortname}',
        '/local/pg/?/{shortname}',
        '/local/pg/p.php/{shortname}',
        '/local/pg/?page={id}',
        '/local/pg/index.php?page={id}',
        '/local/pg/p.php?page={id}',
    ];

    /** @var string[] The url of a page when the site rewrites urls. */
    public const REWRITE_URLS = [
        '/local/pg/{shortname}',
    ];

    #[\Override]
    protected function get_default_entity_title(): lang_string {
        return new lang_string('pageentity', 'local_pg');
    }

    #[\Override]
    protected function get_default_tables(): array {
        return ['local_pg_pages', 'user'];
    }

    /**
     * All urls a page can be opened with.
     *
     * @param int $id
     * @param string $shortname
     * @return string[]
     */
    public static function get_urls(int $id, string $shortname): array {
        global $CFG;

        $bases = self::BASE_URLS;
        array_unshift($bases, helper::get_router_base());
        if (helper::rewrite_enabled()) {
            $bases = [...self::REWRITE_URLS, ...$bases];
        }

        return array_map(
            fn(string $base): string => $CFG->wwwroot . str_replace(['{shortname}', '{id}'], [$shortname, $id], $base),
            $bases
        );
    }

    #[\Override]
    public function initialise(): self {
        $table = $this->get_table_alias('local_pg_pages');
        $user = $this->get_table_alias('user');
        $userjoin = "LEFT JOIN {user} {$user} ON {$user}.id = {$table}.usermodified";
        $entity = $this->get_entity_name();

        $this->add_column((new column('id', new lang_string('pageid', 'local_pg'), $entity))
            ->add_joins($this->get_joins())
            ->add_field("{$table}.id")
            ->set_type(column::TYPE_INTEGER)
            ->set_is_sortable(true));

        $this->add_column((new column('shortname', new lang_string('shortname', 'local_pg'), $entity))
            ->add_joins($this->get_joins())
            ->add_field("{$table}.shortname")
            ->set_type(column::TYPE_TEXT)
            ->set_is_sortable(true));

        $this->add_column((new column('title', new lang_string('title', 'local_pg'), $entity))
            ->add_joins($this->get_joins())
            ->add_field("{$table}.header")
            ->set_type(column::TYPE_TEXT)
            ->set_is_sortable(true)
            ->add_callback(static fn($value): string => format_string((string)$value)));

        $this->add_column((new column('urls', new lang_string('page_urls', 'local_pg'), $entity))
            ->add_joins($this->get_joins())
            ->add_fields("{$table}.id, {$table}.shortname")
            ->set_type(column::TYPE_TEXT)
            ->add_callback(static function ($value, \stdClass $row): string {
                $links = array_map(
                    fn(string $url): string => \html_writer::tag('li', \html_writer::link($url, $url)),
                    self::get_urls((int)$row->id, (string)$row->shortname)
                );
                return \html_writer::tag('ul', implode('', $links));
            }));

        $this->add_column((new column('visible', new lang_string('visible'), $entity))
            ->add_joins($this->get_joins())
            ->add_field("{$table}.visible")
            ->set_type(column::TYPE_INTEGER)
            ->set_is_sortable(true)
            ->add_callback(static fn($value): string => helper::get_visibility_options()[(int)$value] ?? ''));

        foreach (['pnav', 'snav'] as $field) {
            $this->add_column((new column($field, new lang_string($field, 'local_pg'), $entity))
                ->add_joins($this->get_joins())
                ->add_field("{$table}.{$field}")
                ->set_type(column::TYPE_BOOLEAN)
                ->set_is_sortable(true)
                ->add_callback(static fn($value): string => get_string(!empty($value) ? 'yes' : 'no')));
        }

        $this->add_column((new column('parent', new lang_string('parent', 'local_pg'), $entity))
            ->add_joins($this->get_joins())
            ->add_field("{$table}.parent")
            ->add_field("(SELECT parentpage.header FROM {local_pg_pages} parentpage WHERE parentpage.id = {$table}.parent)",
                'parentheader')
            ->set_type(column::TYPE_TEXT)
            ->add_callback(static function ($value, \stdClass $row): string {
                if (empty($row->parent)) {
                    return get_string('home');
                }
                return isset($row->parentheader) ? format_string($row->parentheader) : get_string('deleted', 'data');
            }));

        $this->add_column((new column('layout', new lang_string('layout', 'local_pg'), $entity))
            ->add_joins($this->get_joins())
            ->add_field("{$table}.layout")
            ->set_type(column::TYPE_TEXT)
            ->set_is_sortable(true)
            ->add_callback(static fn($value): string => helper::get_layout_options()[$value] ?? (string)$value));

        $namefields = \core_user\fields::get_name_fields();
        $this->add_column((new column('usermodified', new lang_string('usermodified', 'local_pg'), $entity))
            ->add_join($userjoin)
            ->add_fields(implode(', ', array_map(fn(string $field): string => "{$user}.{$field}", $namefields)))
            ->set_type(column::TYPE_TEXT)
            ->add_callback(static function ($value, \stdClass $row): string {
                return empty($row->firstname) && empty($row->lastname) ? '' : fullname($row);
            }));

        $dates = [
            'timemodified' => new lang_string('timemodified', 'data'),
            'timecreated'  => new lang_string('timecreated'),
        ];
        foreach ($dates as $field => $label) {
            $this->add_column((new column($field, $label, $entity))
                ->add_joins($this->get_joins())
                ->add_field("{$table}.{$field}")
                ->set_type(column::TYPE_TIMESTAMP)
                ->set_is_sortable(true)
                ->add_callback(static fn($value): string => $value ? userdate((int)$value) : ''));
        }

        $this->add_filter((new filter(text::class, 'shortname', new lang_string('shortname', 'local_pg'),
            $entity, "{$table}.shortname"))->add_joins($this->get_joins()));
        $this->add_filter((new filter(text::class, 'title', new lang_string('title', 'local_pg'),
            $entity, "{$table}.header"))->add_joins($this->get_joins()));
        $this->add_filter((new filter(select::class, 'visible', new lang_string('visible'),
            $entity, "{$table}.visible"))
            ->add_joins($this->get_joins())
            ->set_options_callback(static fn(): array => helper::get_visibility_options()));
        $this->add_filter((new filter(select::class, 'layout', new lang_string('layout', 'local_pg'),
            $entity, "{$table}.layout"))
            ->add_joins($this->get_joins())
            ->set_options_callback(static fn(): array => helper::get_layout_options()));
        $this->add_filter((new filter(date::class, 'timemodified', new lang_string('timemodified', 'data'),
            $entity, "{$table}.timemodified"))->add_joins($this->get_joins()));

        return $this;
    }
}
