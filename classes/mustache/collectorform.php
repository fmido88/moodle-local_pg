<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_pg\mustache;

use core\output\notification;
use html_writer;
use local_pg\form\collector_builder;

defined('MOODLE_INTERNAL') || die();

/**
 * Render a collector form from a Mustache block.
 *
 * @package    local_pg
 * @copyright 2026 Mohammad Farouk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class collectorform {
    /**
     * Render the collector form identified by the block body.
     *
     * @param string $source
     * @param \Mustache\LambdaHelper|\Mustache_LambdaHelper $lambdahelper Moodle 5.0 passes the old class name, newer
     *        versions the namespaced one, so the argument cannot carry a type.
     * @return string
     */
    public function cform(string $source, $lambdahelper): string {
        return $this->render_form(clean_param(trim($source), PARAM_INT));
    }

    /**
     * Render a collector form and handle its submission.
     *
     * @param int $formid
     * @param bool $preview only show the form, for the page editor
     * @return string
     */
    public function render_form(int $formid, bool $preview = false): string {
        global $DB, $OUTPUT, $PAGE;

        if (!$formid) {
            return '';
        }

        try {
            if ($preview) {
                $form = new collector_builder('#', ['id' => $formid, 'contextid' => $PAGE->context->id]);
                return html_writer::div($form->render(), 'local-pg-collector-form');
            }

            $requireslogin = $DB->get_field('local_pg_collector_forms', 'requireslogin', ['id' => $formid]);
            if ($requireslogin === false) {
                return '';
            }

            if ($requireslogin && !collector_builder::is_logged_in()) {
                $login = html_writer::link(get_login_url(), get_string('login'), ['class' => 'btn btn-primary ms-2']);
                $notice = $OUTPUT->notification(
                    get_string('collectorloginrequired', 'local_pg') . $login,
                    notification::NOTIFY_INFO,
                    false
                );
                return html_writer::div($notice, 'local-pg-collector-form');
            }

            // A string, not the url object: moodleform would drop the slash argument of p.php/{shortname}.
            $form = new collector_builder($PAGE->url->out(false), [
                'id'        => $formid,
                'contextid' => $PAGE->context->id,
            ]);

            if ($form->save_submission() !== false) {
                // Post/redirect/get: a refresh must not send the answers again.
                redirect(
                    $PAGE->url,
                    get_string('collectorsubmitted', 'local_pg'),
                    null,
                    notification::NOTIFY_SUCCESS
                );
            }

            return html_writer::div($form->render(), 'local-pg-collector-form');
        } catch (\dml_exception | \coding_exception $exception) {
            debugging($exception->getMessage(), DEBUG_DEVELOPER);
            return '';
        }
    }
}