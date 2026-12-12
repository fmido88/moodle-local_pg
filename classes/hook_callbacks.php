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

namespace local_pg;

use local_pg\output\footer;
use navigation_node;

/**
 * Class hook_callbacks.
 *
 * @package    local_pg
 * @copyright  2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Statically save allowance state.
     * @var bool
     */
    protected static bool $allowed;

    /**
     * Check if the the callbacks is allowed.
     * it is not allowed on updates or scripts.
     * @return bool
     */
    public static function is_callback_allowed() {
        global $DB;

        if (isset(self::$allowed)) {
            return self::$allowed;
        }

        if (AJAX_SCRIPT || CLI_SCRIPT || WS_SERVER || during_initial_install()) {
            self::$allowed = false;

            return self::$allowed;
        }

        $dbman = $DB->get_manager();

        if (!$dbman->table_exists('local_pg_pages')) {
            self::$allowed = false;

            return self::$allowed;
        }

        self::$allowed = true;

        return self::$allowed;
    }

    /**
     * Check slashed argument in home page to redirect to the required page.
     * @param  \core\hook\after_config $hook
     * @return void
     */
    public static function after_config(\core\hook\after_config $hook) {
        global $FULLME;

        if (!self::is_callback_allowed()) {
            return;
        }

        helper::write_htaccess();
        $current = new \moodle_url($FULLME);
        $home    = new \moodle_url('/');

        if ($current->compare($home, URL_MATCH_BASE) || $home->compare($current, URL_MATCH_BASE)) {
            $serve = serve::make();

            if ($serve->page_exists()) {
                $serve->serve();
            }
        }
    }

    /**
     * Extend primary navigation to add additional pages.
     * @param  \core\hook\navigation\primary_extend $hook
     * @return void
     */
    public static function primary_extend(\core\hook\navigation\primary_extend $hook) {
        if (!self::is_callback_allowed()) {
            return;
        }

        self::add_to_navigation($hook->get_primaryview());
    }

    /**
     * Extend secondary navigation to add additional pages.
     * @param  \core\hook\navigation\secondary_extend $hook
     * @return void
     */
    public static function secondary_extend(\core\hook\navigation\secondary_extend $hook) {
        global $PAGE;

        if (!self::is_callback_allowed()) {
            return;
        }

        $view = $hook->get_secondaryview();
        self::add_to_navigation($view);

        if ($PAGE->user_is_editing() && has_any_capability(['moodle/site:config', 'local/pg:add'], \context_system::instance())) {
            $view->add(
                get_string('addpage', 'local_pg'),
                new \moodle_url('/local/pg/edit.php'),
                navigation_node::NODETYPE_LEAF,
                null,
                'addpage'
            );
        }
    }

    /**
     * Add pages to navigation.
     * @param  \navigation_node $view
     * @param  mixed            $all
     * @return void
     */
    public static function add_to_navigation(navigation_node $view, $all = false) {
        if (!self::is_callback_allowed()) {
            return;
        }

        $pages = [];
        foreach (helper::get_menu_pages(helper::get_user_visibility()) as $page) {
            if (!$all) {
                if ($view instanceof \core\navigation\views\primary && empty($page->pnav)) {
                    continue;
                } else if ($view instanceof \core\navigation\views\secondary && empty($page->snav)) {
                    continue;
                }
            }
            $pages[$page->id] = $page;
        }

        $currentspotted = false;
        // phpcs:ignore moodle.Commenting.InlineComment.DocBlock
        /** @var array[navigation_node] */
        $nodes = [];

        foreach ($pages as $k => $page) {
            $serve = new serve($page, false);

            if (!$serve->is_visible()) {
                unset($pages[$k]);
                continue;
            }

            if (empty($page->parent)) {
                $nodes[$page->id] = $view->add(
                    $serve->get_title(),
                    $serve->get_page_url(),
                    navigation_node::TYPE_CUSTOM,
                    null,
                    'page-' . $serve->get_page_shortname()
                );

                if (!$currentspotted && self::is_current($page)) {
                    $currentspotted = true;
                    $nodes[$page->id]->make_active();
                }
                unset($pages[$k]);
            }
        }

        foreach ($pages as $k => $page) {
            if (isset($nodes[$page->parent])) {
                $serve = new serve($page, false);
                if (!$serve->is_visible()) {
                    continue;
                }
                $node  = $nodes[$page->parent]->add(
                    $serve->get_title(),
                    $serve->get_page_url(),
                    navigation_node::TYPE_CUSTOM,
                    null,
                    'page-' . $page->shortname
                );

                if (!$currentspotted && self::is_current($page)) {
                    $currentspotted = true;
                    $node->make_active();
                }
                unset($pages[$k]);
            }
        }
    }

    /**
     * Add pages links to footer, when enabled in the plugin settings.
     * @param  \core\hook\output\before_standard_footer_html_generation $hook
     * @return void
     */
    public static function add_to_footer(\core\hook\output\before_standard_footer_html_generation $hook): void {
        global $PAGE;

        if (!self::is_callback_allowed() || !get_config('local_pg', 'footerlinks')) {
            return;
        }

        $widget = new footer();
        if (!$widget->has_pages()) {
            return;
        }
        $renderer = $PAGE->get_renderer('local_pg');
        $hook->add_html($renderer->render($widget));
    }

    /**
     * Check if the page is the one being viewed.
     * @param  \stdClass $page {id, shortname}
     * @param  ?string   $fullme the current url, $FULLME by default
     * @return bool
     */
    public static function is_current(\stdClass $page, ?string $fullme = null): bool {
        global $FULLME;

        $current = new \moodle_url($fullme ?? $FULLME ?? '/');
        $path    = rtrim(str_replace('\\', '/', $current->get_path()), '/');
        $base    = rtrim((new \moodle_url('/'))->get_path(), '/');

        // The slash argument of index.php or p.php, or the routed url /local_pg/{shortname}.
        $patterns = ['/local/pg/index.php/', '/local/pg/p.php/', '/local_pg/', '/r.php/local_pg/'];
        foreach ($patterns as $pattern) {
            $prefix = $base . $pattern;
            if (str_starts_with($path, $prefix)) {
                $args = explode('/', substr($path, \strlen($prefix)));
                return end($args) === $page->shortname;
            }
        }

        if ($path === $base . '/local/pg/index.php' || $path === $base . '/local/pg/p.php') {
            if (($shortname = $current->get_param('shortname')) !== null) {
                return $shortname === $page->shortname;
            }
            $id = $current->get_param('id') ?? $current->get_param('page');
            return $id !== null && (int)$id === (int)$page->id;
        }

        return false;
    }
}
